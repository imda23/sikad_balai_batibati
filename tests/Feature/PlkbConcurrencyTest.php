<?php

namespace Tests\Feature;

use App\Models\DesaKelurahan;
use App\Models\PenugasanPlkb;
use App\Models\Plkb;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Process\InputStream;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class PlkbConcurrencyTest extends TestCase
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
            'duplicate create' => ['assign', 'assign', false, 0, 2, 1, true, 1],
            'cancel then replace' => ['cancel', 'assign', true, 0, 0, 2, true, 2],
            'replace checked before cancel' => ['assign', 'cancel', true, 2, 0, 1, true, 1],
            'deactivate then assign' => ['deactivate', 'assign', false, 0, 2, 0, false, 1],
            'assign then deactivate' => ['assign', 'deactivate', false, 0, 2, 1, true, 1],
        ];
    }

    #[DataProvider('operations')]
    public function test_two_mysql_processes_follow_serial_domain_order(string $firstAction, string $secondAction, bool $existing, int $firstExit, int $secondExit, int $records, bool $active, int $audits): void
    {
        $village = DesaKelurahan::factory()->create();
        $plkb = Plkb::factory()->create();
        $assignment = $existing ? PenugasanPlkb::factory()->create(['plkb_id' => $plkb->id, 'desa_kelurahan_kode' => $village->kode]) : null;
        $firstInput = new InputStream;
        $secondInput = new InputStream;
        $first = $this->worker($firstAction, $plkb->id, $assignment?->id, $village, 'hold', $firstInput);
        $second = $this->worker($secondAction, $plkb->id, $assignment?->id, $village, 'plain', $secondInput);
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
                $waiting = DB::selectOne('SELECT COUNT(*) AS waiting FROM performance_schema.data_lock_waits AS w JOIN performance_schema.data_locks AS l ON w.REQUESTING_ENGINE_LOCK_ID = l.ENGINE_LOCK_ID AND w.ENGINE = l.ENGINE WHERE l.OBJECT_SCHEMA = DATABASE() AND l.OBJECT_NAME = ?', ['plkb'])->waiting;
                if ((int) $waiting > 0) {
                    break;
                }
                usleep(20000);
            } while (microtime(true) < $until);
            $this->assertGreaterThan(0, (int) $waiting, 'Second process must wait on PLKB parent.');
            $firstInput->write("commit\n");
            $firstInput->close();
            $first->wait();
            $second->wait();
            $this->assertSame($firstExit, $first->getExitCode(), $first->getOutput().$first->getErrorOutput());
            $this->assertSame($secondExit, $second->getExitCode(), $second->getOutput().$second->getErrorOutput());
            $this->assertDatabaseCount('penugasan_plkb', $records);
            $this->assertDatabaseCount('audit_logs', $audits);
            $this->assertSame($active, $plkb->fresh()->status_aktif);
            $this->assertLessThanOrEqual(1, PenugasanPlkb::active()->count());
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

    private function worker(string $action, int $plkb, ?int $assignment, DesaKelurahan $village, string $mode, InputStream $input): Process
    {
        $actor = User::factory()->create(['status_aktif' => true, 'wajib_ganti_password' => false]);
        $connection = config('database.connections.mysql');

        return new Process([PHP_BINARY, base_path('tests/Fixtures/plkb_worker.php'), (string) $actor->id, $action, (string) $plkb, (string) $assignment, $village->kode, $village->kecamatan_kode, $mode], base_path(), [
            'APP_ENV' => 'testing', 'APP_DEBUG' => 'false', 'DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'db_sikad_balai_testing',
            'DB_HOST' => (string) $connection['host'], 'DB_PORT' => (string) $connection['port'], 'DB_USERNAME' => (string) $connection['username'], 'DB_PASSWORD' => (string) $connection['password'], 'DB_URL' => '', 'SESSION_DRIVER' => 'array',
        ], $input, 120);
    }
}
