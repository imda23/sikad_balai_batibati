<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Process\InputStream;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class PasswordConcurrencyTest extends TestCase
{
    use DatabaseTruncation;

    protected function beforeTruncatingDatabase(): void
    {
        $this->assertTrue($this->app->environment('testing'));
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('db_sikad_balai_testing', DB::selectOne('SELECT DATABASE() AS name')->name);
    }

    /** @return list<string> */
    protected function connectionsToTruncate(): array
    {
        return ['mysql'];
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

    #[DataProvider('roles')]
    public function test_two_mysql_processes_cannot_change_the_same_credential_twice(string $role): void
    {
        $password = Str::random(40);
        $factory = $role === 'kader' ? User::factory()->forKader() : User::factory();
        $account = $factory->create(['status_aktif' => true, 'wajib_ganti_password' => false, 'password' => Hash::make($password)]);
        $originalHash = $account->password;
        $firstInput = new InputStream;
        $secondInput = new InputStream;
        $first = $this->worker($account->id, $password, 'hold', $firstInput);
        $second = $this->worker($account->id, $password, 'plain', $secondInput);
        try {
            $first->start();
            $second->start();
            $this->assertTrue($first->waitUntil(static fn (string $type, string $buffer): bool => str_contains($buffer, "READY\n")));
            $this->assertTrue($second->waitUntil(static fn (string $type, string $buffer): bool => str_contains($buffer, "READY\n")));
            $firstInput->write("go\n");
            $this->assertTrue($first->waitUntil(static fn (string $type, string $buffer): bool => str_contains($buffer, "LOCKED\n")));
            $secondInput->write("go\n");
            $secondInput->close();
            $this->assertTrue($second->waitUntil(static fn (string $type, string $buffer): bool => str_contains($buffer, "BEGIN\n")));
            $this->assertUserLockWait();
            $this->assertTrue($second->isRunning());
            $this->assertTrue(hash_equals($originalHash, $account->fresh()->password));
            $firstInput->write("commit\n");
            $firstInput->close();
            $first->wait();
            $second->wait();
            $this->assertSame(0, $first->getExitCode());
            $this->assertSame(1, $second->getExitCode());
            $this->assertSame(['status' => 'changed'], $this->resultPayload($first));
            $this->assertSame(['status' => 'refused', 'reason' => 'revoked'], $this->resultPayload($second));
            $this->assertSame('', $first->getErrorOutput());
            $this->assertSame('', $second->getErrorOutput());
            $this->assertDatabaseCount('audit_logs', 1);
            $this->assertSame('account.password_changed', DB::table('audit_logs')->value('aksi'));
            $this->assertFalse(hash_equals($originalHash, $account->fresh()->password));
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

    private function assertUserLockWait(): void
    {
        $until = microtime(true) + 12;
        do {
            $count = DB::selectOne("SELECT COUNT(*) AS waiting FROM performance_schema.data_lock_waits AS w JOIN performance_schema.data_locks AS l ON w.REQUESTING_ENGINE_LOCK_ID = l.ENGINE_LOCK_ID AND w.ENGINE = l.ENGINE WHERE l.OBJECT_SCHEMA = DATABASE() AND l.OBJECT_NAME = 'users'")->waiting;
            if ((int) $count > 0) {
                $this->assertTrue(true);

                return;
            }
            usleep(20000);
        } while (microtime(true) < $until);

        $this->fail('The second MySQL process never waited for the held User row lock.');
    }

    private function worker(int $userId, #[\SensitiveParameter] string $password, string $mode, InputStream $input): Process
    {
        $connection = config('database.connections.mysql');
        $environment = [
            'APP_ENV' => 'testing', 'APP_DEBUG' => 'false', 'DB_CONNECTION' => 'mysql',
            'DB_HOST' => (string) $connection['host'], 'DB_PORT' => (string) $connection['port'],
            'DB_DATABASE' => 'db_sikad_balai_testing', 'DB_USERNAME' => (string) $connection['username'],
            'DB_PASSWORD' => (string) $connection['password'], 'DB_URL' => '', 'SESSION_DRIVER' => 'database',
            'KADER_PANEL_ENABLED' => 'true', 'ARGON_MEMORY' => '1024', 'ARGON_TIME' => '1', 'ARGON_THREADS' => '1',
            'SYNTHETIC_CURRENT_PASSWORD' => $password,
        ];

        return new Process([PHP_BINARY, base_path('tests/Fixtures/password_worker.php'), (string) $userId, $mode], base_path(), $environment, $input, 40);
    }

    /** @return array<string, string> */
    private function resultPayload(Process $process): array
    {
        $lines = explode("\n", trim($process->getOutput()));

        return json_decode(end($lines), true, flags: JSON_THROW_ON_ERROR);
    }

    /** @return array<string, array{string}> */
    public static function roles(): array
    {
        return ['admin' => ['admin'], 'kader' => ['kader']];
    }
}
