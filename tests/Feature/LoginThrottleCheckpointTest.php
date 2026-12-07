<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LoginThrottleCheckpointTest extends TestCase
{
    use DatabaseTruncation;

    protected function setUp(): void
    {
        $previous = $_SERVER['KADER_PANEL_ENABLED'] ?? null;
        $_SERVER['KADER_PANEL_ENABLED'] = 'true';
        parent::setUp();
        $this->beforeApplicationDestroyed(static function () use ($previous): void {
            if ($previous === null) {
                unset($_SERVER['KADER_PANEL_ENABLED']);
            } else {
                $_SERVER['KADER_PANEL_ENABLED'] = $previous;
            }
        });
        config(['cache.default' => 'database', 'cache.limiter' => 'database',
            'cache.stores.database.connection' => 'mysql', 'cache.stores.database.lock_connection' => 'mysql',
            'session.driver' => 'database', 'session.lottery' => [0, 100]]);
        $this->freezeTime();
    }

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
            $this->travelBack();
            if (isset($this->app)) {
                $this->beforeTruncatingDatabase();
                $this->truncateTablesForAllConnections();
            }
        } finally {
            parent::tearDown();
        }
    }

    #[DataProvider('roles')]
    public function test_identity_limit_follows_the_username_across_different_ips(string $role): void
    {
        [$user, $password] = $this->account($role);
        $this->failIdentity($role, $user->username, 5);

        $this->attempt($role, $user->username, $password, '192.0.2.99');

        $this->assertGuest('web');
    }

    #[DataProvider('roles')]
    public function test_normalized_identity_is_shared_between_both_panels(string $role): void
    {
        [$user, $password] = $this->account($role);
        for ($index = 0; $index < 5; $index++) {
            $panel = $index % 2 === 0 ? 'admin' : 'kader';
            $name = $index % 2 === 0 ? strtoupper($user->username) : ' '.$user->username.' ';
            $this->attempt($panel, $name, Str::random(40), '192.0.2.'.($index + 1));
            $this->assertGuest('web');
        }

        $this->attempt($role, $user->username, $password, '192.0.2.99');

        $this->assertGuest('web');
    }

    #[DataProvider('cooldownBoundaries')]
    public function test_identity_cooldown_has_an_exact_fixed_expiry(string $role, int $seconds, bool $blocked): void
    {
        [$user, $password] = $this->account($role);
        $this->failIdentity($role, $user->username, 5);
        $this->travel($seconds)->seconds();

        $this->attempt($role, $user->username, $password, '192.0.2.99');

        if ($blocked) {
            $this->assertGuest('web');
        } else {
            $this->assertAuthenticatedAs($user);
        }
    }

    public function test_threshold_near_window_end_starts_a_full_new_cooldown(): void
    {
        [$user, $password] = $this->account('admin');
        $this->failIdentity('admin', $user->username, 4);
        $this->travel(899)->seconds();
        $this->attempt('kader', strtoupper($user->username), Str::random(40), '192.0.2.50');
        $this->travel(1)->seconds();

        $this->attempt('admin', $user->username, $password, '192.0.2.99');

        $this->assertGuest('web');
    }

    public function test_subthreshold_window_expires_without_sliding_on_later_failures(): void
    {
        [$user, $password] = $this->account('admin');
        $this->failIdentity('admin', $user->username, 3);
        $this->travel(899)->seconds();
        $this->attempt('admin', $user->username, Str::random(40), '192.0.2.50');
        $this->travel(1)->seconds();
        $this->failIdentity('admin', $user->username, 4);

        $this->attempt('admin', $user->username, $password, '192.0.2.99');

        $this->assertAuthenticatedAs($user);
    }

    public function test_attempt_during_cooldown_does_not_extend_its_end(): void
    {
        [$user, $password] = $this->account('admin');
        $this->failIdentity('admin', $user->username, 5);
        $this->travel(600)->seconds();
        $this->attempt('kader', $user->username, Str::random(40), '192.0.2.50');
        $this->travel(300)->seconds();

        $this->attempt('admin', $user->username, $password, '192.0.2.99');

        $this->assertAuthenticatedAs($user);
    }

    public function test_successful_logins_are_not_counted_as_failures(): void
    {
        [$user, $password] = $this->account('admin');
        for ($index = 0; $index < 6; $index++) {
            $this->attempt('admin', $user->username, $password, '198.51.100.10');
            $this->assertAuthenticatedAs($user);
        }
    }

    #[DataProvider('ipInputs')]
    public function test_ip_limit_includes_unknown_and_invalid_usernames(string $kind): void
    {
        [$user, $password] = $this->account('admin');
        for ($index = 0; $index < 30; $index++) {
            $name = $kind === 'invalid' ? ['invalid'] : 'unknown_'.$index;
            $this->attempt($index % 2 === 0 ? 'admin' : 'kader', $name, Str::random(40), '198.51.100.10');
            $this->assertGuest('web');
        }
        $this->travel(61)->seconds();

        $this->attempt('admin', $user->username, $password, '198.51.100.10');

        $this->assertGuest('web');
    }

    public function test_success_resets_identity_without_resetting_the_ip_window(): void
    {
        [$user, $password] = $this->account('admin');
        for ($index = 0; $index < 29; $index++) {
            $this->attempt('admin', 'unknown_'.$index, Str::random(40), '198.51.100.10');
        }
        $this->travel(61)->seconds();
        $this->attempt('admin', $user->username, $password, '198.51.100.10');
        $this->assertAuthenticatedAs($user);
        $this->attempt('admin', 'last_unknown', Str::random(40), '198.51.100.10');

        $this->attempt('admin', $user->username, $password, '198.51.100.10');

        $this->assertGuest('web');
    }

    public function test_identity_threshold_comes_from_configuration(): void
    {
        config(['balai.login_throttle.identity_attempts' => 2]);
        [$user, $password] = $this->account('admin');
        $this->failIdentity('admin', $user->username, 2);

        $this->attempt('admin', $user->username, $password, '192.0.2.99');

        $this->assertGuest('web');
    }

    public function test_forged_forwarded_header_cannot_split_the_server_ip_counter(): void
    {
        config(['balai.login_throttle.ip_attempts' => 2]);
        [$user, $password] = $this->account('admin');
        $this->attempt('admin', 'unknown_one', Str::random(40), '198.51.100.10', ['X-Forwarded-For' => '203.0.113.1']);
        $this->attempt('kader', 'unknown_two', Str::random(40), '198.51.100.10', ['X-Forwarded-For' => '203.0.113.2']);

        $this->attempt('admin', $user->username, $password, '198.51.100.10', ['X-Forwarded-For' => '203.0.113.3']);

        $this->assertGuest('web');
    }

    public function test_forged_authenticate_arguments_are_counted_without_authenticating(): void
    {
        config(['balai.login_throttle.ip_attempts' => 2]);
        [$user, $password] = $this->account('admin');
        $this->attempt('admin', $user->username, $password, '198.51.100.10', [], ['forged']);
        $this->attempt('admin', $user->username, $password, '198.51.100.10', [], ['forged']);

        $this->attempt('admin', $user->username, $password, '198.51.100.10');

        $this->assertGuest('web');
    }

    public function test_cache_clear_failure_after_persisted_login_revokes_the_session(): void
    {
        [$user, $password] = $this->account('admin');
        $manager = $this->app['cache'];
        $original = $manager->store('database');
        $identityKey = 'login-throttle:v1:identity:'.hash_hmac('sha256', $user->username, config('app.key'));
        $state = ['count' => 4, 'window_ends_at' => now()->getTimestamp() + 900, 'blocked_until' => null];
        $original->put($identityKey, $state, 900);
        $cleared = false;
        $repository = Mockery::mock($original);
        $repository->shouldReceive('forget')->andReturnUsing(static function () use (&$cleared): bool {
            $cleared = true;

            return false;
        });
        $proxy = Mockery::mock($manager);
        $proxy->shouldReceive('store')->andReturnUsing(static fn (?string $name = null): mixed => $name === 'database' ? $repository : $manager->store($name));
        Cache::swap($proxy);

        $this->attempt('admin', $user->username, $password, '198.51.100.10');

        $this->assertTrue($cleared, 'Persisted successful authentication must reach the failing cache clear.');
        $this->assertGuest('web');
        $this->assertSame($state, $original->get($identityKey));
        $this->assertSame(0, DB::table('sessions')->where('user_id', $user->id)->count());
    }

    private function failIdentity(string $role, string $username, int $count): void
    {
        for ($index = 0; $index < $count; $index++) {
            $this->attempt($role, $username, Str::random(40), '192.0.2.'.($index + 1));
            $this->assertGuest('web');
        }
    }

    /** @param array<string, string> $headers
     * @param  list<mixed>  $arguments
     */
    private function attempt(string $role, mixed $username, string $password, string $ip, array $headers = [], array $arguments = []): void
    {
        Livewire::flushState();
        $this->app['auth']->forgetGuards();
        $this->app->forgetInstance('auth.driver');
        $this->app['session']->forgetDrivers();
        $this->app->forgetInstance('session.store');
        $this->defaultCookies = [];
        $this->withCredentials()->withServerVariables(['REMOTE_ADDR' => $ip]);
        $response = $this->get('/'.$role.'/login')->assertOk();
        $this->withCookie(config('session.cookie'), $this->app['session.store']->getId());
        preg_match_all('/wire:snapshot="([^"]+)"/', $response->getContent(), $matches);
        $snapshot = null;
        foreach ($matches[1] as $encoded) {
            $candidate = html_entity_decode($encoded, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $state = json_decode($candidate, true, flags: JSON_THROW_ON_ERROR);
            if (str_ends_with(strtolower($state['memo']['name']), 'login')) {
                $snapshot = $candidate;
                break;
            }
        }
        $this->assertTrue(is_string($snapshot), 'The real login root snapshot is required.');
        $result = $this->postJson(Livewire::getUpdateUri(), ['components' => [[
            'snapshot' => $snapshot, 'updates' => ['data.username' => $username, 'data.password' => $password],
            'calls' => [['method' => 'authenticate', 'params' => $arguments]],
        ]]], ['X-Livewire' => 'true', ...$headers])->assertOk();
        $this->assertFalse(str_contains($result->getContent(), $password), 'Responses must not echo passwords.');
    }

    /** @return array{User, string} */
    private function account(string $role): array
    {
        $password = Str::random(40);
        $factory = $role === 'kader' ? User::factory()->forKader() : User::factory();

        return [$factory->create(['status_aktif' => true, 'wajib_ganti_password' => false,
            'password' => Hash::make($password)]), $password];
    }

    /** @return array<string, array{string}> */
    public static function roles(): array
    {
        return ['admin' => ['admin'], 'kader' => ['kader']];
    }

    /** @return array<string, array{string, int, bool}> */
    public static function cooldownBoundaries(): array
    {
        $cases = [];
        foreach (['admin', 'kader'] as $role) {
            foreach ([899, 900, 901] as $seconds) {
                $cases[$role.' '.$seconds] = [$role, $seconds, $seconds < 900];
            }
        }

        return $cases;
    }

    /** @return array<string, array{string}> */
    public static function ipInputs(): array
    {
        return ['unknown' => ['unknown'], 'invalid typed input' => ['invalid']];
    }
}
