<?php

namespace Tests\Feature;

use App\LoginThrottle;
use App\LoginThrottleFailure;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LoginThrottleStateTest extends TestCase
{
    use DatabaseTruncation;

    protected function setUp(): void
    {
        parent::setUp();
        config(['cache.stores.database.connection' => 'mysql', 'cache.stores.database.lock_connection' => 'mysql']);
        $this->freezeTime();
    }

    protected function beforeTruncatingDatabase(): void
    {
        $this->assertTrue($this->app->environment('testing'));
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('db_sikad_balai_testing', DB::selectOne('SELECT DATABASE() AS name')->name);
    }

    protected function tearDown(): void
    {
        try {
            $this->travelBack();
            if (isset($this->app)) {
                $this->beforeTruncatingDatabase();
                $this->truncateTablesForAllConnections();
            }
        } finally {
            parent::tearDown();
        }
    }

    /** @return list<string> */
    protected function connectionsToTruncate(): array
    {
        return ['mysql'];
    }

    public function test_failure_stores_only_counts_and_fixed_timestamps_under_hmac_keys(): void
    {
        $now = now()->getTimestamp();
        $this->failure(' Synthetic_User ', '192.0.2.10');
        $this->travel(100)->seconds();
        $this->failure('SYNTHETIC_USER', '192.0.2.10');

        $this->assertSame(['count' => 2, 'window_ends_at' => $now + 900, 'blocked_until' => null], $this->state('identity', 'synthetic_user'));
        $this->assertSame(['count' => 2, 'window_ends_at' => $now + 900, 'blocked_until' => null], $this->state('ip', '192.0.2.10'));
        foreach (DB::table('cache')->get(['key', 'value']) as $row) {
            $this->assertFalse(str_contains($row->key.$row->value, 'synthetic_user'));
            $this->assertFalse(str_contains($row->key.$row->value, '192.0.2.10'));
        }
    }

    public function test_success_clears_only_identity_state_and_not_the_ip_window(): void
    {
        $this->failure('synthetic_user', '192.0.2.10');
        $ip = $this->state('ip', '192.0.2.10');

        $this->assertTrue($this->service()->handle('synthetic_user', '192.0.2.10', static fn (): bool => true));

        $this->assertNull($this->state('identity', 'synthetic_user'));
        $this->assertSame($ip, $this->state('ip', '192.0.2.10'));
    }

    #[DataProvider('invalidSettings')]
    public function test_invalid_config_never_calls_authentication(string $setting, mixed $value): void
    {
        config(['balai.login_throttle.'.$setting => $value]);
        $called = false;
        try {
            $this->service()->handle('synthetic_user', '192.0.2.10', static function () use (&$called): bool {
                $called = true;

                return true;
            });
        } catch (LoginThrottleFailure $exception) {
            $this->assertFalse($called);
            $this->assertNull($exception->getPrevious());

            return;
        }
        $this->fail('Invalid limiter configuration must fail closed.');
    }

    /** @return array<string, array{string, mixed}> */
    public static function invalidSettings(): array
    {
        return ['zero identity' => ['identity_attempts', 0], 'array IP' => ['ip_attempts', []],
            'negative window' => ['window_seconds', -1], 'string cooldown' => ['cooldown_seconds', '900']];
    }

    public function test_corrupt_state_refuses_authentication(): void
    {
        Cache::store('database')->put($this->key('ip', '192.0.2.10'), ['count' => 'corrupt'], 900);
        $called = false;
        try {
            $this->service()->handle('synthetic_user', '192.0.2.10', static function () use (&$called): bool {
                $called = true;

                return true;
            });
        } catch (LoginThrottleFailure) {
            $this->assertFalse($called);

            return;
        }
        $this->fail('Corrupt shared limiter state must fail closed.');
    }

    public function test_expired_lock_lease_cannot_return_a_success(): void
    {
        $called = false;
        try {
            $this->service()->handle('synthetic_user', '192.0.2.10', function () use (&$called): bool {
                $called = true;
                $this->travel(31)->seconds();

                return true;
            });
        } catch (LoginThrottleFailure) {
            $this->assertTrue($called);

            return;
        }
        $this->fail('An expired lock owner cannot complete authentication.');
    }

    public function test_silent_second_cache_write_failure_rolls_back_both_counters(): void
    {
        $original = Cache::store('database');
        $repository = Mockery::mock($original);
        $repository->shouldReceive('put')->andReturnUsing(static function (string $key, mixed $value, int $ttl) use ($original): bool {
            return str_contains($key, ':ip:') ? false : $original->put($key, $value, $ttl);
        });
        Cache::shouldReceive('store')->with('database')->andReturn($repository);
        $called = false;
        try {
            $this->service()->handle('synthetic_user', '192.0.2.10', static function () use (&$called): never {
                $called = true;
                throw ValidationException::withMessages(['data.username' => 'Login gagal.']);
            });
        } catch (LoginThrottleFailure $exception) {
            $this->assertTrue($called);
            $this->assertNull($exception->getPrevious());
            $this->assertNull($original->get($this->key('identity', 'synthetic_user')));
            $this->assertNull($original->get($this->key('ip', '192.0.2.10')));

            return;
        }
        $this->fail('Cache write false must fail closed and roll back partial counters.');
    }

    public function test_outer_transaction_is_rejected_before_authentication(): void
    {
        DB::beginTransaction();
        $called = false;
        try {
            try {
                $this->service()->handle('synthetic_user', '192.0.2.10', static function () use (&$called): bool {
                    $called = true;

                    return true;
                });
            } catch (LoginThrottleFailure) {
                $this->assertFalse($called);

                return;
            }
            $this->fail('An outer transaction must not postpone counter persistence.');
        } finally {
            DB::rollBack();
        }
    }

    public function test_separate_lock_connection_with_an_outer_transaction_is_rejected(): void
    {
        config(['database.connections.throttle_locks' => config('database.connections.mysql'),
            'cache.stores.database.lock_connection' => 'throttle_locks']);
        Cache::purge('database');
        $connection = DB::connection('throttle_locks');
        $connection->beginTransaction();
        $called = false;
        try {
            $this->assertSame($connection, Cache::store('database')->getStore()->getLockConnection());
            try {
                $this->service()->handle('synthetic_user', '192.0.2.10', static function () use (&$called): bool {
                    $called = true;

                    return true;
                });
            } catch (LoginThrottleFailure) {
                $this->assertFalse($called);

                return;
            }
            $this->fail('Uncommitted shared locks must not be used for authentication.');
        } finally {
            $connection->rollBack();
            DB::purge('throttle_locks');
        }
    }

    public function test_cache_read_exception_is_sanitized_before_authentication(): void
    {
        $original = Cache::store('database');
        $repository = Mockery::mock($original);
        $repository->shouldReceive('get')->andThrow(new \RuntimeException('Synthetic private cache detail.'));
        Cache::shouldReceive('store')->with('database')->andReturn($repository);
        $called = false;
        try {
            $this->service()->handle('synthetic_user', '192.0.2.10', static function () use (&$called): bool {
                $called = true;

                return true;
            });
        } catch (LoginThrottleFailure $exception) {
            $this->assertFalse($called);
            $this->assertNull($exception->getPrevious());
            $this->assertFalse(str_contains($exception->getMessage(), 'private cache detail'));

            return;
        }
        $this->fail('A broken shared cache must never permit authentication.');
    }

    #[DataProvider('silentFailures')]
    public function test_silent_cache_clear_or_lock_release_cannot_report_success(string $kind): void
    {
        $original = Cache::store('database');
        $repository = Mockery::mock($original);
        if ($kind === 'forget') {
            $repository->shouldReceive('forget')->andReturn(false);
        } else {
            $repository->shouldReceive('lock')->andReturnUsing(static function (string $key, int $seconds) use ($original): mixed {
                $lock = Mockery::mock($original->lock($key, $seconds));
                $lock->shouldReceive('release')->andReturn(false);

                return $lock;
            });
        }
        Cache::shouldReceive('store')->with('database')->andReturn($repository);
        $called = false;
        try {
            $this->service()->handle('synthetic_user', '192.0.2.10', static function () use (&$called): bool {
                $called = true;

                return true;
            });
        } catch (LoginThrottleFailure) {
            $this->assertTrue($called);

            return;
        }
        $this->fail('A silent cache or lock failure cannot report successful authentication.');
    }

    /** @return array<string, array{string}> */
    public static function silentFailures(): array
    {
        return ['forget false' => ['forget'], 'release false' => ['release']];
    }

    public function test_reconnect_during_first_cache_write_cannot_commit_partial_counters(): void
    {
        $original = Cache::store('database');
        $repository = Mockery::mock($original);
        $reconnected = false;
        $repository->shouldReceive('put')->andReturnUsing(static function (string $key, mixed $value, int $ttl) use ($original, &$reconnected): bool {
            if (str_contains($key, ':ip:')) {
                return false;
            }
            $reconnected = true;
            $connection = $original->getStore()->getConnection();
            $connection->disconnect();
            $connection->reconnect();

            return $original->put($key, $value, $ttl);
        });
        Cache::shouldReceive('store')->with('database')->andReturn($repository);
        try {
            $this->service()->handle('synthetic_user', '192.0.2.10', static function (): never {
                throw ValidationException::withMessages(['data.username' => 'Login gagal.']);
            });
        } catch (LoginThrottleFailure) {
            $this->assertTrue($reconnected, 'The reconnect callback must be exercised.');
            $this->assertNull($original->get($this->key('identity', 'synthetic_user')));
            $this->assertNull($original->get($this->key('ip', '192.0.2.10')));

            return;
        }
        $this->fail('A callback reconnect must not split the two counter writes.');
    }

    public function test_ending_ip_cooldown_does_not_clear_a_later_identity_cooldown(): void
    {
        $now = now()->getTimestamp();
        $identity = ['count' => 5, 'window_ends_at' => $now + 900, 'blocked_until' => $now + 1000];
        Cache::store('database')->put($this->key('identity', 'synthetic_user'), $identity, 1000);
        Cache::store('database')->put($this->key('ip', '192.0.2.10'),
            ['count' => 30, 'window_ends_at' => $now + 900, 'blocked_until' => $now + 900], 900);
        $this->travel(900)->seconds();
        $called = false;
        try {
            $this->service()->handle('synthetic_user', '192.0.2.10', static function () use (&$called): bool {
                $called = true;

                return true;
            });
        } catch (LoginThrottleFailure) {
            $this->assertFalse($called);
            $this->assertSame($identity, $this->state('identity', 'synthetic_user'));
            $this->travel(100)->seconds();
            $this->assertTrue($this->service()->handle('synthetic_user', '192.0.2.10', static fn (): bool => true));

            return;
        }
        $this->fail('The identity cooldown must remain independent.');
    }

    public function test_different_cooldowns_expire_independently_without_resetting_the_other_key(): void
    {
        config(['balai.login_throttle.identity_attempts' => 2, 'balai.login_throttle.ip_attempts' => 3]);
        $this->failure('synthetic_user', '192.0.2.10');
        $this->failure('synthetic_user', '192.0.2.10');
        $this->travel(100)->seconds();
        $this->failure('another_user', '192.0.2.10');
        $ipState = $this->state('ip', '192.0.2.10');
        $this->travel(800)->seconds();
        $called = false;
        try {
            $this->service()->handle('synthetic_user', '192.0.2.10', static function () use (&$called): bool {
                $called = true;

                return true;
            });
        } catch (LoginThrottleFailure) {
            $this->assertFalse($called);
            $this->assertSame($ipState, $this->state('ip', '192.0.2.10'));
            $this->travel(100)->seconds();
            $this->assertTrue($this->service()->handle('synthetic_user', '192.0.2.10', static fn (): bool => true));

            return;
        }
        $this->fail('The remaining IP cooldown must still prevent authentication.');
    }

    private function failure(string $username, string $ip): void
    {
        $called = false;
        try {
            $this->service()->handle($username, $ip, static function () use (&$called): never {
                $called = true;
                throw ValidationException::withMessages(['data.username' => 'Login gagal.']);
            });
        } catch (ValidationException) {
            $this->assertTrue($called, 'The failure callback must actually be reached.');

            return;
        }
        $this->fail('A failed credential check must not be swallowed or treated as success.');
    }

    private function service(): LoginThrottle
    {
        return $this->app->make(LoginThrottle::class);
    }

    private function key(string $kind, string $value): string
    {
        return 'login-throttle:v1:'.$kind.':'.hash_hmac('sha256', $value, config('app.key'));
    }

    private function state(string $kind, string $value): mixed
    {
        return Cache::store('database')->get($this->key($kind, $value));
    }
}
