<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Process\InputStream;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class LoginThrottleConcurrencyTest extends TestCase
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

    #[DataProvider('dimensions')]
    public function test_two_mysql_workers_cannot_enter_authentication_after_the_other_reaches_threshold(string $kind, int $count): void
    {
        config(['cache.stores.database.connection' => 'mysql', 'cache.stores.database.lock_connection' => 'mysql']);
        $value = $kind === 'identity' ? 'synthetic_user' : '192.0.2.10';
        $key = 'login-throttle:v1:'.$kind.':'.hash_hmac('sha256', $value, config('app.key'));
        Cache::store('database')->put($key, ['count' => $count, 'window_ends_at' => now()->getTimestamp() + 900, 'blocked_until' => null], 900);
        $firstInput = new InputStream;
        $secondInput = new InputStream;
        $first = $this->worker('hold', $kind, $firstInput);
        $second = $this->worker('compete', $kind, $secondInput);
        try {
            $first->start();
            $this->assertTrue($first->waitUntil(static fn (string $type, string $buffer): bool => str_contains($buffer, "READY\n")));
            $firstInput->write("go\n");
            $this->assertTrue($first->waitUntil(static fn (string $type, string $buffer): bool => str_contains($buffer, "INSIDE\n")), 'First worker must enter the callback while holding shared locks.');
            $this->assertSame(2, DB::table('cache_locks')->count());
            $second->start();
            $this->assertTrue($second->waitUntil(static fn (string $type, string $buffer): bool => str_contains($buffer, "READY\n")));
            $secondInput->write("go\n");
            $this->assertTrue($second->waitUntil(static fn (string $type, string $buffer): bool => str_contains($buffer, "WAITING\n")));
            $this->assertFalse(str_contains($second->getOutput(), "INSIDE\n"));
            $firstInput->write("release\n");
            $firstInput->close();
            $first->wait();
            $secondInput->close();
            $second->wait();
            $this->assertSame(0, $first->getExitCode());
            $this->assertSame(0, $second->getExitCode());
            $this->assertSame('', $first->getErrorOutput());
            $this->assertSame('', $second->getErrorOutput());
            $this->assertTrue(str_contains($first->getOutput(), "FAILED_CREDENTIAL\n"));
            $this->assertTrue(str_contains($second->getOutput(), "BLOCKED\n"));
            $this->assertFalse(str_contains($second->getOutput(), "INSIDE\n"));
            $state = Cache::store('database')->get($key);
            $this->assertSame($count + 1, $state['count']);
            $this->assertIsInt($state['blocked_until']);
            $this->assertSame(0, DB::table('cache_locks')->count());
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

    /** @return array<string, array{string, int}> */
    public static function dimensions(): array
    {
        return ['identity 4 to 5' => ['identity', 4], 'IP 29 to 30' => ['ip', 29]];
    }

    private function worker(string $mode, string $kind, InputStream $input): Process
    {
        $connection = config('database.connections.mysql');

        return new Process([PHP_BINARY, base_path('tests/Fixtures/login_throttle_worker.php'), $mode, $kind], base_path(), [
            'APP_ENV' => 'testing', 'APP_DEBUG' => 'false', 'APP_KEY' => config('app.key'), 'APP_NAME' => config('app.name'),
            'CACHE_PREFIX' => config('cache.prefix'), 'DB_CONNECTION' => 'mysql', 'DB_HOST' => (string) $connection['host'],
            'DB_PORT' => (string) $connection['port'], 'DB_DATABASE' => 'db_sikad_balai_testing',
            'DB_USERNAME' => (string) $connection['username'], 'DB_PASSWORD' => (string) $connection['password'], 'DB_URL' => '',
        ], $input, 40);
    }
}
