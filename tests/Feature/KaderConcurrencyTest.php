<?php

namespace Tests\Feature;

use App\Models\DesaKelurahan;
use App\Models\Kader;
use App\Models\PenugasanKaderWilayah;
use App\Models\Rw;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Process\InputStream;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class KaderConcurrencyTest extends TestCase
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
            'duplicate create' => ['assign', 'assign', false, 0, 2, 1, 1],
            'cancel then replace' => ['cancel', 'assign', true, 0, 0, 2, 2],
            'replace checked before cancel' => ['assign', 'cancel', true, 2, 0, 1, 1],
            'different Kader same village' => ['assign', 'assign', false, 0, 2, 1, 1, 'target'],
            'same Kader different villages' => ['assign', 'assign', false, 0, 2, 1, 1, 'kader'],
            'different Kader same RW' => ['assign', 'assign', false, 0, 2, 1, 1, 'target', true],
        ];
    }

    #[DataProvider('operations')]
    public function test_two_mysql_processes_follow_serial_domain_order(string $firstAction, string $secondAction, bool $existing, int $firstExit, int $secondExit, int $records, int $audits, string $conflict = 'same', bool $sub = false): void
    {
        $village = DesaKelurahan::factory()->create();
        $kader = Kader::factory()->create();
        $assignment = $existing ? PenugasanKaderWilayah::factory()->create(['kader_id' => $kader->id, 'desa_kelurahan_kode' => $village->kode]) : null;
        $peer = $conflict === 'target' ? Kader::factory()->create() : $kader;
        $peerVillage = $conflict === 'kader' ? DesaKelurahan::factory()->for($village->kecamatan, 'kecamatan')->create() : $village;
        $rw = $sub ? Rw::factory()->create(['desa_kelurahan_kode' => $village->kode]) : null;
        $lockTable = $conflict === 'target' ? 'desa_kelurahan' : 'kader';
        $firstInput = new InputStream;
        $secondInput = new InputStream;
        $first = $this->worker($firstAction, $kader->id, $assignment?->id, $village, 'hold', $firstInput, $lockTable, $rw?->id);
        $second = $this->worker($secondAction, $peer->id, $assignment?->id, $peerVillage, 'plain', $secondInput, $lockTable, $rw?->id);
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
            $this->assertGreaterThan(0, (int) $waiting, 'Second process must wait on the shared parent.');
            $firstInput->write("commit\n");
            $firstInput->close();
            $first->wait();
            $second->wait();
            $this->assertSame($firstExit, $first->getExitCode(), $first->getOutput().$first->getErrorOutput());
            $this->assertSame($secondExit, $second->getExitCode(), $second->getOutput().$second->getErrorOutput());
            $this->assertDatabaseCount('penugasan_kader_wilayah', $records);
            $this->assertDatabaseCount('audit_logs', $audits);
            $this->assertLessThanOrEqual(1, PenugasanKaderWilayah::active()->count());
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

    private function worker(string $action, int $kader, ?int $assignment, DesaKelurahan $village, string $mode, InputStream $input, string $lockTable, ?int $rw): Process
    {
        $actor = User::factory()->create(['status_aktif' => true, 'wajib_ganti_password' => false]);
        $connection = config('database.connections.mysql');

        return new Process([PHP_BINARY, base_path('tests/Fixtures/kader_worker.php'), (string) $actor->id, $action, (string) $kader, (string) $assignment, $village->kode, $village->kecamatan_kode, $mode, $lockTable, (string) $rw], base_path(), [
            'APP_ENV' => 'testing', 'APP_DEBUG' => 'false', 'DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'db_sikad_balai_testing',
            'DB_HOST' => (string) $connection['host'], 'DB_PORT' => (string) $connection['port'], 'DB_USERNAME' => (string) $connection['username'], 'DB_PASSWORD' => (string) $connection['password'], 'DB_URL' => '', 'SESSION_DRIVER' => 'array',
        ], $input, 120);
    }
}
