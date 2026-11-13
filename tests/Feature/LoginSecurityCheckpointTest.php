<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LoginSecurityCheckpointTest extends TestCase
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
        config(['session.driver' => 'database', 'session.lottery' => [0, 100]]);
        $this->resetClient();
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
    public function test_login_form_uses_username_without_email_or_remember_me(string $role): void
    {
        $response = $this->get('/'.$role.'/login')->assertOk();
        $this->assertTrue(str_contains($response->getContent(), 'data.username'), 'Username input is required.');
        $response->assertDontSee('data.email', false)->assertDontSee('data.remember', false);
        $this->get('/'.$role.'/password-reset/request')->assertNotFound();
    }

    #[DataProvider('roles')]
    public function test_username_login_normalizes_without_trimming_password(string $role): void
    {
        [$user, $password] = $this->account($role);
        $snapshot = $this->snapshot($this->get('/'.$role.'/login')->assertOk(), 'login');
        $oldId = $this->app['session.store']->getId();

        $response = $this->callComponent($snapshot, [
            'data.username' => ' '.strtoupper($user->username).' ', 'data.password' => $password,
        ], 'authenticate')->assertOk();

        $this->assertAuthenticatedAs($user, 'web');
        $this->assertFalse(hash_equals($oldId, $this->app['session.store']->getId()));
        $this->assertTrue($user->fresh()->remember_token === null, 'Login must not issue a remember token.');
        $response->assertJsonPath('components.0.effects.redirect', url('/'.$role));
        $this->assertFalse(str_contains($response->getContent(), $password), 'Response must not echo the password.');
        $this->resetClient($this->app['session.store']->getId());
        $this->getJson('/'.$role)->assertOk();
    }

    #[DataProvider('roles')]
    public function test_email_payload_cannot_authenticate_even_with_correct_password(string $role): void
    {
        [$user, $password] = $this->account($role);
        $snapshot = $this->snapshot($this->get('/'.$role.'/login')->assertOk(), 'login');

        $this->callComponent($snapshot, ['data.email' => $user->email, 'data.password' => $password], 'authenticate')->assertOk();

        $this->assertGuest('web');
        $this->assertTrue($user->fresh()->remember_token === null, 'Login must not issue a remember token.');
    }

    #[DataProvider('deniedLogins')]
    public function test_denied_login_returns_the_same_generic_error_without_a_session(string $role, string $kind): void
    {
        [$user, $password] = $this->account($kind === 'cross panel' ? ($role === 'admin' ? 'kader' : 'admin') : $role);
        if ($kind === 'inactive') {
            $user->forceFill(['status_aktif' => false])->save();
        }
        $username = match ($kind) {
            'unknown' => 'unknown_synthetic',
            'invalid' => 'invalid@example.test',
            'too long' => str_repeat('a', 31),
            default => $user->username,
        };
        $snapshot = $this->snapshot($this->get('/'.$role.'/login')->assertOk(), 'login');

        $response = $this->callComponent($snapshot, ['data.username' => $username,
            'data.password' => $kind === 'wrong password' ? Str::random(40) : $password], 'authenticate')->assertOk();

        $state = json_decode($response->json('components.0.snapshot'), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame([__('filament-panels::auth/pages/login.messages.failed')], $state['memo']['errors']['data.username'] ?? null);
        $this->assertGuest('web');
        $this->assertTrue($user->fresh()->remember_token === null, 'Rejected login must not issue a token.');
    }

    #[DataProvider('roles')]
    public function test_forged_remember_parameter_never_issues_a_token_or_cookie(string $role): void
    {
        [$user, $password] = $this->account($role);
        $cookieName = $this->app['auth']->guard('web')->getRecallerName();
        $snapshot = $this->snapshot($this->get('/'.$role.'/login')->assertOk(), 'login');

        $response = $this->callComponent($snapshot, [
            'data.username' => $user->username, 'data.email' => $user->email,
            'data.password' => $password, 'data.remember' => true,
        ], 'authenticate')->assertOk();

        $this->assertTrue($user->fresh()->remember_token === null, 'Login must not issue a remember token.');
        $response->assertCookieMissing($cookieName);
    }

    #[DataProvider('roles')]
    public function test_valid_legacy_recaller_cookie_cannot_restore_authentication(string $role): void
    {
        [$user] = $this->account($role);
        $token = Str::random(60);
        $user->forceFill(['remember_token' => $token])->save();
        $guard = $this->app['auth']->guard('web');
        $recaller = $user->id.'|'.$token.'|'.$user->password;
        $this->resetClient();
        $this->withCookie($guard->getRecallerName(), $recaller);

        $this->getJson('/'.$role)->assertUnauthorized();

        $this->assertGuest('web');
    }

    #[DataProvider('roles')]
    public function test_recaller_cookie_does_not_authenticate_on_the_login_page(string $role): void
    {
        [$user] = $this->account($role);
        $token = Str::random(60);
        $user->forceFill(['remember_token' => $token])->save();
        $cookieName = $this->app['auth']->guard('web')->getRecallerName();
        $this->resetClient();
        $this->withCookie($cookieName, $user->id.'|'.$token.'|'.$user->password);

        $this->get('/'.$role.'/login')->assertOk();

        $this->assertGuest('web');
    }

    #[DataProvider('idleBoundaries')]
    public function test_idle_session_requires_credentials_at_thirty_minutes(string $role, int $seconds): void
    {
        $this->freezeTime();
        [$user] = $this->account($role);
        $id = $this->storeSession($user);
        $this->travel($seconds)->seconds();
        $this->resetClient($id);

        $this->getJson('/'.$role)->assertUnauthorized();

        $this->assertGuest('web');
    }

    #[DataProvider('roles')]
    public function test_activity_before_idle_limit_renews_the_current_session(string $role): void
    {
        $this->freezeTime();
        [$user] = $this->account($role);
        $id = $this->storeSession($user);
        $this->travel(1799)->seconds();
        $this->resetClient($id);
        $this->getJson('/'.$role)->assertOk();
        $this->travel(1799)->seconds();
        $this->resetClient($id);

        $this->getJson('/'.$role)->assertOk();
    }

    #[DataProvider('roles')]
    public function test_idle_timeout_rejects_signed_livewire_replay(string $role): void
    {
        $this->freezeTime();
        [$user] = $this->account($role);
        $id = $this->storeSession($user);
        $snapshot = $this->snapshot($this->get('/'.$role)->assertOk(), 'dashboard');
        $this->travel(1800)->seconds();
        $this->resetClient($id);

        $this->callComponent($snapshot)->assertUnauthorized();

        $this->assertGuest('web');
    }

    #[DataProvider('roles')]
    public function test_observed_inactive_session_cannot_return_after_reactivation(string $role): void
    {
        [$user] = $this->account($role);
        $id = $this->storeSession($user);
        $user->forceFill(['status_aktif' => false])->save();
        $this->resetClient($id);
        $this->getJson('/'.$role)->assertForbidden();
        $user->forceFill(['status_aktif' => true])->save();
        $this->resetClient($id);

        $this->getJson('/'.$role)->assertUnauthorized();

        $this->assertGuest('web');
    }

    #[DataProvider('roles')]
    public function test_logout_invalidates_session_and_rejects_dashboard_replay(string $role): void
    {
        [$user] = $this->account($role);
        $id = $this->storeSession($user);
        $snapshot = $this->snapshot($this->get('/'.$role)->assertOk(), 'dashboard');
        $this->post('/'.$role.'/logout')->assertRedirect('/'.$role.'/login');
        $this->resetClient($id);

        $this->callComponent($snapshot)->assertUnauthorized();
        $this->getJson('/'.$role)->assertUnauthorized();
        $this->assertGuest('web');
    }

    /** @return array<string, array{string}> */
    public static function roles(): array
    {
        return ['admin' => ['admin'], 'kader' => ['kader']];
    }

    /** @return array<string, array{string, int}> */
    public static function idleBoundaries(): array
    {
        return ['admin exact' => ['admin', 1800], 'admin after' => ['admin', 1801],
            'kader exact' => ['kader', 1800], 'kader after' => ['kader', 1801]];
    }

    /** @return array<string, array{string, string}> */
    public static function deniedLogins(): array
    {
        $cases = [];
        foreach (['admin', 'kader'] as $role) {
            foreach (['wrong password', 'unknown', 'inactive', 'cross panel', 'invalid', 'too long'] as $kind) {
                $cases[$role.' '.$kind] = [$role, $kind];
            }
        }

        return $cases;
    }

    /** @return array{User, string} */
    private function account(string $role): array
    {
        $password = ' '.Str::random(24).' ';
        $factory = $role === 'kader' ? User::factory()->forKader() : User::factory();
        $user = $factory->create(['status_aktif' => true, 'wajib_ganti_password' => false,
            'email' => Str::random(12).'@example.test', 'password' => Hash::make($password)]);

        return [$user, $password];
    }

    private function storeSession(User $user): string
    {
        $store = $this->app['session.store'];
        $store->start();
        $this->app['request']->setLaravelSession($store);
        $this->app['auth']->guard('web')->login($user);
        $store->save();
        $id = $store->getId();
        $this->assertTrue(DB::table('sessions')->where('id', $id)->where('user_id', $user->id)->exists());
        $this->resetClient($id);

        return $id;
    }

    private function resetClient(?string $id = null): void
    {
        $this->app['auth']->forgetGuards();
        $this->app->forgetInstance('auth.driver');
        $this->app['session']->forgetDrivers();
        $this->app->forgetInstance('session.store');
        $this->defaultCookies = [];
        $this->withCredentials();
        if ($id !== null) {
            $this->withCookie(config('session.cookie'), $id);
        }
    }

    private function snapshot(TestResponse $response, string $suffix): string
    {
        preg_match_all('/wire:snapshot="([^"]+)"/', $response->getContent(), $matches);
        foreach ($matches[1] as $encoded) {
            $snapshot = html_entity_decode($encoded, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $state = json_decode($snapshot, true, flags: JSON_THROW_ON_ERROR);
            if (str_ends_with(strtolower($state['memo']['name']), $suffix)) {
                return $snapshot;
            }
        }
        $this->fail('Expected root component snapshot was not found.');
    }

    /** @param array<string, mixed> $updates */
    private function callComponent(string $snapshot, array $updates = [], ?string $method = null): TestResponse
    {
        return $this->postJson(Livewire::getUpdateUri(), ['components' => [[
            'snapshot' => $snapshot, 'updates' => $updates,
            'calls' => $method === null ? [] : [['path' => '', 'method' => $method, 'params' => []]],
        ]]], ['X-Livewire' => 'true']);
    }
}
