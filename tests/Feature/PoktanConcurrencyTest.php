<?php

namespace Tests\Feature;

use App\Models\Kader;
use App\Models\KeanggotaanPoktan;
use App\Models\KelompokKegiatan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Process\InputStream;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class PoktanConcurrencyTest extends TestCase
{
    use DatabaseTruncation;

    protected function beforeTruncatingDatabase(): void
    {
        $this->assertTrue($this->app->environment('testing'));
        $this->assertSame('db_sikad_balai_testing', DB::selectOne('SELECT DATABASE() AS name')->name);
    }

    protected function tearDown(): void
    {
        try {
            if (isset($this->app)) {
                $this->beforeTruncatingDatabase();
                $this->truncateTablesForAllConnections();
            }
        } finally {
            parent::tearDown();
        }
    }

    public static function operations(): array
    {
        return [
            'duplicate membership' => ['assign', 'assign', false, 0, 2, 1, 1],
            'cancel commits first' => ['cancel', 'assign', true, 0, 0, 2, 2],
            'replacement checked first' => ['assign', 'cancel', true, 2, 0, 1, 1],
            'deactivate then assign' => ['deactivate', 'assign', false, 0, 2, 0, 1, 'group'],
            'assign then deactivate' => ['assign', 'deactivate', false, 0, 2, 1, 1, 'group'],
            'assignment commits before imported deactivation with older snapshot' => ['assign', 'importDeactivate', false, 0, 2, 1, 1, 'group'],
            'target deactivated before transfer acquires group' => ['deactivateTarget', 'transfer', true, 0, 2, 1, 1, 'group'],
            'group deactivated before correction acquires group' => ['deactivate', 'reopen', true, 0, 2, 1, 1, 'group'],
            'double transfer' => ['transfer', 'transfer', true, 0, 2, 2, 2],
            'transfer then cancellation' => ['transfer', 'cancel', true, 0, 0, 2, 3],
            'cancellation then transfer' => ['cancel', 'transfer', true, 0, 2, 1, 1],
            'same Kader different groups' => ['assign', 'assign', false, 0, 2, 1, 1, 'kader'],
        ];
    }

    #[DataProvider('operations')]
    public function test_two_mysql_processes_follow_serial_domain_order(string $firstAction, string $secondAction, bool $existing, int $firstExit, int $secondExit, int $records, int $audits, string $conflict = 'same'): void
    {
        $group = KelompokKegiatan::factory()->create();
        $kader = Kader::factory()->create();
        $assignment = $existing ? KeanggotaanPoktan::factory()->create(['kader_id' => $kader->id, 'kelompok_kegiatan_id' => $group->id]) : null;
        if ($secondAction === 'reopen') {
            $assignment->update(['tanggal_berakhir' => '2025-01-31', 'alasan_berakhir' => 'Selesai']);
        }
        $peer = $kader;
        $peerGroup = $conflict === 'kader' ? KelompokKegiatan::factory()->create(['desa_kelurahan_kode' => $group->desa_kelurahan_kode]) : $group;
        $targetGroup = in_array('transfer', [$firstAction, $secondAction], true) ? KelompokKegiatan::factory()->create(['desa_kelurahan_kode' => $group->desa_kelurahan_kode]) : null;
        $lockTable = $conflict === 'group' ? 'kelompok_kegiatan' : 'kader';
        $firstInput = new InputStream;
        $secondInput = new InputStream;
        $first = $this->worker($firstAction, $kader->id, $assignment?->id, $group, 'hold', $firstInput, $lockTable, $targetGroup?->id);
        $second = $this->worker($secondAction, $peer->id, $assignment?->id, $peerGroup, 'plain', $secondInput, $lockTable, $targetGroup?->id);
        try {
            $first->start();
            $second->start();
            $this->assertTrue($first->waitUntil(fn (string $type, string $buffer): bool => str_contains($buffer, "READY\n")), $first->getOutput());
            $this->assertTrue($second->waitUntil(fn (string $type, string $buffer): bool => str_contains($buffer, "READY\n")), $second->getOutput());
            $firstInput->write("go\n");
            $this->assertTrue($first->waitUntil(fn (string $type, string $buffer): bool => str_contains($buffer, "LOCKED\n")), $first->getOutput());
            $secondInput->write("go\n");
            $secondInput->close();
            $this->assertTrue($second->waitUntil(fn (string $type, string $buffer): bool => str_contains($buffer, "BEGIN\n")), $second->getOutput());
            $until = microtime(true) + 12;
            do {
                $waiting = DB::selectOne('SELECT COUNT(*) AS waiting FROM performance_schema.data_lock_waits AS w JOIN performance_schema.data_locks AS l ON w.REQUESTING_ENGINE_LOCK_ID = l.ENGINE_LOCK_ID AND w.ENGINE = l.ENGINE WHERE l.OBJECT_SCHEMA = DATABASE() AND l.OBJECT_NAME = ?', [$lockTable])->waiting;
                if ((int) $waiting > 0) {
                    break;
                }
                usleep(20000);
            } while (microtime(true) < $until);
            $this->assertGreaterThan(0, (int) $waiting, 'Second process must wait on the shared Kader or group.');
            $firstInput->write("commit\n");
            $firstInput->close();
            $first->wait();
            $second->wait();
            $this->assertSame($firstExit, $first->getExitCode(), $first->getOutput().$first->getErrorOutput());
            $this->assertSame($secondExit, $second->getExitCode(), $second->getOutput().$second->getErrorOutput());
            $this->assertDatabaseCount('keanggotaan_poktan', $records);
            $this->assertDatabaseCount('audit_logs', $audits);
            $this->assertLessThanOrEqual(1, KeanggotaanPoktan::active()->count());
            if ($assignment !== null && ($firstAction === 'cancel' || $secondAction === 'cancel')) {
                $this->assertNotNull($assignment->fresh()->dibatalkan_at);
                $this->assertSame('2025-01-01', $assignment->fresh()->tanggal_mulai->toDateString());
            }
        } finally {
            $firstInput->close();
            $secondInput->close();
            if ($first->isRunning()) {
                $first->stop(1);
            }
            if ($second->isRunning()) {
                $second->stop(1);
            }
        }
    }

    private function worker(string $action, int $kader, ?int $assignment, KelompokKegiatan $group, string $mode, InputStream $input, string $lockTable, ?int $targetGroup): Process
    {
        $actor = User::factory()->create(['status_aktif' => true, 'wajib_ganti_password' => false]);
        $connection = config('database.connections.mysql');

        return new Process([PHP_BINARY, base_path('tests/Fixtures/poktan_worker.php'), (string) $actor->id, $action, (string) $kader, (string) $assignment, (string) $group->id, $group->desaKelurahan->kecamatan_kode, $mode, $lockTable, (string) $targetGroup], base_path(), [
            'APP_ENV' => 'testing', 'APP_DEBUG' => 'false', 'DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'db_sikad_balai_testing',
            'DB_HOST' => (string) $connection['host'], 'DB_PORT' => (string) $connection['port'], 'DB_USERNAME' => (string) $connection['username'], 'DB_PASSWORD' => (string) $connection['password'], 'DB_URL' => '', 'SESSION_DRIVER' => 'array',
        ], $input, 120);
    }
}
