<?php

namespace Tests\Feature;

use App\Models\DesaKelurahan;
use App\Models\Rw;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Process\InputStream;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class LocalAreaConcurrencyTest extends TestCase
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

    /** @return array<string, array{string}> */
    public static function areas(): array
    {
        return ['RW' => ['rw'], 'RT' => ['rt']];
    }

    #[DataProvider('areas')]
    public function test_equivalent_numbers_in_two_mysql_processes_create_exactly_one_record(string $kind): void
    {
        $desa = DesaKelurahan::factory()->create();
        $parent = $kind === 'rw' ? $desa->kode : (string) Rw::factory()->for($desa, 'desaKelurahan')->create()->id;
        $firstInput = new InputStream;
        $secondInput = new InputStream;
        $first = $this->worker($kind, $parent, $desa->kecamatan_kode, 'hold', $firstInput);
        $second = $this->worker($kind, $parent, $desa->kecamatan_kode, 'plain', $secondInput);
        try {
            $first->start();
            $second->start();
            $this->assertTrue($first->waitUntil(static fn (string $type, string $buffer): bool => str_contains($buffer, "READY\n")), $first->getOutput());
            $this->assertTrue($second->waitUntil(static fn (string $type, string $buffer): bool => str_contains($buffer, "READY\n")), $second->getOutput());
            $firstInput->write("go\n");
            $this->assertTrue($first->waitUntil(static fn (string $type, string $buffer): bool => str_contains($buffer, "LOCKED\n")), $first->getOutput());
            $secondInput->write("go\n");
            $secondInput->close();
            $this->assertTrue($second->waitUntil(static fn (string $type, string $buffer): bool => str_contains($buffer, "BEGIN\n")), $second->getOutput());
            $table = $kind === 'rw' ? 'desa_kelurahan' : 'rw';
            $until = microtime(true) + 12;
            do {
                $waiting = DB::selectOne('SELECT COUNT(*) AS waiting FROM performance_schema.data_lock_waits AS w JOIN performance_schema.data_locks AS l ON w.REQUESTING_ENGINE_LOCK_ID = l.ENGINE_LOCK_ID AND w.ENGINE = l.ENGINE WHERE l.OBJECT_SCHEMA = DATABASE() AND l.OBJECT_NAME = ?', [$table])->waiting;
                if ((int) $waiting > 0) {
                    break;
                }
                usleep(20000);
            } while (microtime(true) < $until);
            $this->assertGreaterThan(0, (int) $waiting, 'Second process must wait on the parent row lock.');
            $firstInput->write("commit\n");
            $firstInput->close();
            $first->wait();
            $second->wait();
            $this->assertSame(0, $first->getExitCode(), $first->getOutput().$first->getErrorOutput());
            $this->assertSame(2, $second->getExitCode(), $second->getOutput().$second->getErrorOutput());
            $this->assertDatabaseCount($kind, 1);
            $this->assertDatabaseCount('audit_logs', 1);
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

    private function worker(string $kind, string $parent, string $kecamatan, string $mode, InputStream $input): Process
    {
        $actor = User::factory()->create(['status_aktif' => true, 'wajib_ganti_password' => false]);
        $connection = config('database.connections.mysql');

        return new Process([PHP_BINARY, base_path('tests/Fixtures/local_area_worker.php'), (string) $actor->id, $kind, $parent, $kecamatan, $mode], base_path(), [
            'APP_ENV' => 'testing', 'APP_DEBUG' => 'false', 'DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'db_sikad_balai_testing',
            'DB_HOST' => (string) $connection['host'], 'DB_PORT' => (string) $connection['port'], 'DB_USERNAME' => (string) $connection['username'], 'DB_PASSWORD' => (string) $connection['password'], 'DB_URL' => '', 'SESSION_DRIVER' => 'array',
        ], $input, 120);
    }
}
