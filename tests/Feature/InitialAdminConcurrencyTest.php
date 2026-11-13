<?php

namespace Tests\Feature;

use App\Actions\ProvisionInitialAdmin;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Process\InputStream;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class InitialAdminConcurrencyTest extends TestCase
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

    #[DataProvider('workerOrders')]
    public function test_two_overlapping_mysql_workers_create_exactly_one_initial_admin(string $firstUsername, string $secondUsername): void
    {
        $this->assertTrue(method_exists(ProvisionInitialAdmin::class, 'handle'), 'Initial Admin action behavior is not implemented.');
        $firstInput = new InputStream;
        $secondInput = new InputStream;
        $first = $this->worker($firstUsername, 'hold', $firstInput);
        $second = $this->worker($secondUsername, 'plain', $secondInput);
        try {
            $first->start();
            $second->start();
            $this->assertTrue($first->waitUntil(static fn (string $type, string $buffer): bool => str_contains($buffer, "READY\n")));
            $this->assertTrue($second->waitUntil(static fn (string $type, string $buffer): bool => str_contains($buffer, "READY\n")));
            $firstInput->write("go\n");
            $this->assertTrue($first->waitUntil(static fn (string $type, string $buffer): bool => str_contains($buffer, "LOCKED\n")));
            $this->assertSame(0, DB::table('users')->count());
            $secondInput->write("go\n");
            $secondInput->close();
            $second->wait();
            $this->assertSame(1, $second->getExitCode());
            $this->assertSame(['status' => 'refused', 'reason' => 'busy', 'type' => 'DomainException'], $this->readWorkerResult($second));
            $firstInput->write("commit\n");
            $firstInput->close();
            $first->wait();
            $this->assertSame(0, $first->getExitCode());
            $this->assertSame('created', $this->readWorkerResult($first)['status']);
            $this->assertSame(1, DB::table('users')->where('role', 'admin')->count());
            $this->assertSame(1, DB::table('audit_logs')->count());
            $this->assertSame($firstUsername, DB::table('users')->value('username'));
            $this->assertSame('', $first->getErrorOutput());
            $this->assertSame('', $second->getErrorOutput());
            $name = ProvisionInitialAdmin::lockName(DB::connection()->getDatabaseName());
            $this->assertNull(DB::selectOne('SELECT IS_USED_LOCK(?) AS owner', [$name])->owner);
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

    /** @return array<string, array{string, string}> */
    public static function workerOrders(): array
    {
        return ['a holds first' => ['synthetic.a', 'synthetic.b'], 'b holds first' => ['synthetic.b', 'synthetic.a']];
    }

    private function worker(string $username, string $mode, InputStream $input): Process
    {
        $connection = config('database.connections.mysql');
        $environment = [
            'APP_ENV' => 'testing', 'APP_DEBUG' => 'false', 'DB_CONNECTION' => 'mysql',
            'DB_HOST' => (string) $connection['host'], 'DB_PORT' => (string) $connection['port'],
            'DB_DATABASE' => 'db_sikad_balai_testing', 'DB_USERNAME' => (string) $connection['username'],
            'DB_PASSWORD' => (string) $connection['password'], 'DB_URL' => '', 'BCRYPT_ROUNDS' => '4',
            'ARGON_MEMORY' => '1024', 'ARGON_TIME' => '1', 'ARGON_THREADS' => '1',
        ];

        return new Process([PHP_BINARY, base_path('tests/Fixtures/initial_admin_worker.php'), $username, $mode], base_path(), $environment, $input, 30);
    }

    /** @return array<string, mixed> */
    private function readWorkerResult(Process $process): array
    {
        $lines = explode("\n", trim($process->getOutput()));

        return json_decode(end($lines), true, flags: JSON_THROW_ON_ERROR);
    }
}
