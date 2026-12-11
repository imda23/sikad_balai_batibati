<?php

namespace Tests\Feature;

use App\Actions\RecoverAdmin;
use App\Filament\Admin\Pages\ChangePassword;
use App\Filament\AdminAppAuthentication;
use App\Filament\AdminTwoFactorSetup;
use App\Models\User;
use App\SessionOnlyGuard;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Facades\Filament;
use Illuminate\Auth\Events\Login as LoginEvent;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Symfony\Component\Process\Process;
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

    public function test_pending_admin_challenge_is_rejected_after_offline_recovery(): void
    {
        [$admin, $password] = $this->account('admin');
        $provider = AppAuthentication::make()->recoverable();
        Filament::getPanel('admin')->multiFactorAuthentication([$provider]);
        $admin->saveAppAuthenticationSecret($provider->generateSecret());

        $login = $this->snapshot($this->get('/admin/login')->assertOk(), 'login');
        $challenge = $this->callComponent($login, [
            'data.username' => $admin->username,
            'data.password' => $password,
        ], 'authenticate')->assertOk();
        $pending = $challenge->json('components.0.snapshot');
        $state = json_decode($pending, true, flags: JSON_THROW_ON_ERROR)['data'];
        $this->assertNotEmpty($state['userUndertakingMultiFactorAuthentication']);
        $this->assertNotEmpty($state['challengePasswordStamp']);
        $challenge->assertDontSee($password, false);
        $this->assertGuest('web');

        $temporary = app(RecoverAdmin::class)->handle($admin->username, 'SYNTHETIC-MFA-RESET', true)->consumeTemporaryPassword();
        $response = $this->callComponent($pending, [
            'data.multiFactor.passwordConfirmation' => $temporary,
        ], 'authenticate')->assertOk();
        $response->assertDontSee($temporary, false);
        $this->assertGuest('web');
        $state = json_decode($response->json('components.0.snapshot'), true, flags: JSON_THROW_ON_ERROR)['data'];
        $this->assertNull($state['userUndertakingMultiFactorAuthentication']);
    }

    public function test_admin_can_sign_in_with_a_recovery_code_only_once(): void
    {
        [$admin, $password] = $this->account('admin');
        $provider = AdminAppAuthentication::make()->recoverable();
        Filament::getPanel('admin')->multiFactorAuthentication([$provider]);
        $admin->saveAppAuthenticationSecret($provider->generateSecret());
        $recoveryCode = $provider->generateRecoveryCodes()[0];
        $provider->saveRecoveryCodes($admin, [$recoveryCode]);

        foreach ([true, false] as $firstUse) {
            $this->resetClient();
            $login = $this->snapshot($this->get('/admin/login')->assertOk(), 'login');
            $challenge = $this->callComponent($login, [
                'data.username' => $admin->username,
                'data.password' => $password,
            ], 'authenticate')->assertOk();
            $this->assertGuest('web');
            $response = $this->callComponent($challenge->json('components.0.snapshot'), [
                'data.multiFactor.passwordConfirmation' => $password,
                'data.multiFactor.app.useRecoveryCode' => true,
                'data.multiFactor.app.recoveryCode' => $recoveryCode,
            ], 'authenticate')->assertOk()->assertDontSee($password, false)->assertDontSee($recoveryCode, false);

            if ($firstUse) {
                $this->assertAuthenticatedAs($admin, 'web');
                $response->assertJsonPath('components.0.effects.redirect', url('/admin'));
            } else {
                $this->assertGuest('web');
            }
        }
    }

    public function test_admin_can_submit_a_valid_authenticator_code_after_confirming_password(): void
    {
        [$admin, $password] = $this->account('admin');
        $provider = AdminAppAuthentication::make()->recoverable();
        Filament::getPanel('admin')->multiFactorAuthentication([$provider]);
        $admin->saveAppAuthenticationSecret($provider->generateSecret());

        $login = $this->snapshot($this->get('/admin/login')->assertOk(), 'login');
        $challenge = $this->callComponent($login, [
            'data.username' => $admin->username,
            'data.password' => $password,
        ], 'authenticate')->assertOk();
        $this->assertGuest('web');

        $this->callComponent($challenge->json('components.0.snapshot'), [
            'data.multiFactor' => [
                'passwordConfirmation' => $password,
                'app' => ['useRecoveryCode' => false, 'code' => $provider->getCurrentCode($admin)],
            ],
        ], 'authenticate')->assertOk()->assertJsonPath('components.0.effects.redirect', url('/admin'));
        $this->assertAuthenticatedAs($admin, 'web');
        $this->resetClient($this->app['session.store']->getId());
        $this->get('/admin')->assertOk();
    }

    public function test_admin_must_enroll_before_opening_the_dashboard_when_two_factor_is_enabled(): void
    {
        if (config('balai.admin_two_factor_enabled') !== true) {
            $this->markTestSkipped('Run with BALAI_ADMIN_TWO_FACTOR_ENABLED=true.');
        }

        [$admin] = $this->account('admin');
        $provider = AppAuthentication::make()->recoverable();
        $admin->saveAppAuthenticationSecret($provider->generateSecret());
        $provider->saveRecoveryCodes($admin, $provider->generateRecoveryCodes());
        $temporary = app(RecoverAdmin::class)->handle($admin->username, 'SYNTHETIC-MFA-ENROLLMENT', true)->consumeTemporaryPassword();
        $login = $this->snapshot($this->get('/admin/login')->assertOk(), 'login');
        $this->callComponent($login, [
            'data.username' => $admin->username,
            'data.password' => $temporary,
        ], 'authenticate')->assertOk();
        $this->assertAuthenticatedAs($admin, 'web');
        $this->resetClient($this->app['session.store']->getId());

        $setup = route('filament.admin.auth.multi-factor-authentication.set-up-required');
        $passwordPage = route('filament.admin.pages.ubah-password');
        $this->get('/admin')->assertRedirect($passwordPage);
        $this->get($setup)->assertRedirect($passwordPage);
        $password = Str::random(32);
        $passwordSnapshot = $this->snapshot($this->get($passwordPage)->assertOk(), strtolower(Livewire::new(ChangePassword::class)->getName()));
        $this->callComponent($passwordSnapshot, [
            'data.current_password' => $temporary,
            'data.password' => $password,
            'data.password_confirmation' => $password,
        ], 'save')->assertOk();
        $this->resetClient($this->app['session.store']->getId());
        $this->assertFalse($admin->fresh()->wajib_ganti_password);
        $this->get('/admin')->assertRedirect($setup);
        $enrollingSession = $this->app['session.store']->getId();
        $this->resetClient();
        $passwordOnlySession = $this->storeSession($admin->fresh());
        $this->get('/admin')->assertRedirect($setup);
        $this->resetClient($enrollingSession);

        $previousCodes = null;
        foreach ([false, true] as $replacing) {
            $snapshot = $this->snapshot(
                $this->get($setup)->assertOk()->assertSee('Siapkan aplikasi autentikator'),
                strtolower(Livewire::new(AdminTwoFactorSetup::class)->getName()),
            );
            $secret = decrypt(session()->get('admin-two-factor-setup.secret'));
            $code = $provider->getCurrentCode($admin, $secret);
            $response = $this->callComponent($snapshot, ['password' => $password, 'code' => $code], 'registerAuthenticator')
                ->assertOk()->assertDontSee($password, false);
            $state = json_decode($response->json('components.0.snapshot'), true, flags: JSON_THROW_ON_ERROR)['data'];
            $this->assertNull($state['password']);
            $this->assertNull($state['code']);
            $this->assertArrayNotHasKey('newRecoveryCodes', $state);
            $admin->refresh();
            $this->assertSame($secret, $admin->getAppAuthenticationSecret());
            if ($replacing) {
                $this->assertNotSame($previousCodes, $admin->getAppAuthenticationRecoveryCodes());
            }
            $previousCodes = $admin->getAppAuthenticationRecoveryCodes();
            $this->assertCount(8, $previousCodes);
            $this->get('/admin')->assertOk();
        }
        $this->resetClient($passwordOnlySession);
        $this->get('/admin')->assertRedirect('/admin/login');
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

    #[DataProvider('usernameBoundaries')]
    public function test_username_login_accepts_both_length_boundaries(string $role, int $length): void
    {
        [$user, $password] = $this->account($role);
        $user->forceFill(['username' => str_repeat('a', $length)])->save();
        $snapshot = $this->snapshot($this->get('/'.$role.'/login')->assertOk(), 'login');

        $this->callComponent($snapshot, ['data.username' => ' '.strtoupper($user->username).' ',
            'data.password' => $password], 'authenticate')->assertOk();

        $this->assertAuthenticatedAs($user);
        $this->assertSame($length, strlen($user->fresh()->username));
    }

    #[DataProvider('roles')]
    public function test_overlong_username_is_not_truncated_to_a_real_thirty_character_account(string $role): void
    {
        [$user, $password] = $this->account($role);
        $user->forceFill(['username' => str_repeat('a', 30)])->save();
        $snapshot = $this->snapshot($this->get('/'.$role.'/login')->assertOk(), 'login');

        $this->callComponent($snapshot, ['data.username' => $user->username.'b', 'data.password' => $password], 'authenticate')->assertOk();

        $this->assertGuest('web');
        $this->assertSame(str_repeat('a', 30), $user->fresh()->username);
    }

    /** @return array<string, array{string, int}> */
    public static function usernameBoundaries(): array
    {
        return ['admin minimum' => ['admin', 3], 'admin maximum' => ['admin', 30],
            'kader minimum' => ['kader', 3], 'kader maximum' => ['kader', 30]];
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
            'short' => 'ab',
            'empty' => '',
            'username array' => ['invalid'],
            default => $user->username,
        };
        $snapshot = $this->snapshot($this->get('/'.$role.'/login')->assertOk(), 'login');

        $response = $this->callComponent($snapshot, ['data.username' => $username,
            'data.password' => match ($kind) {
                'wrong password' => Str::random(40),
                'password array' => ['invalid'],
                default => $password,
            }], 'authenticate')->assertOk();

        $state = json_decode($response->json('components.0.snapshot'), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(['Tidak dapat masuk. Periksa username dan password, lalu coba lagi.'], $state['memo']['errors']['data.login'] ?? null);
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

    public function test_guard_ignores_remember_true_even_outside_the_form(): void
    {
        [$user] = $this->account('admin');
        $store = $this->app['session.store'];
        $store->start();
        $this->app['request']->setLaravelSession($store);
        $guard = $this->app['auth']->guard('web');

        $guard->login($user, true);

        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->fresh()->remember_token === null, 'Guard must not issue remember tokens.');
        $this->assertFalse($this->app['cookie']->hasQueued($guard->getRecallerName()));
    }

    #[DataProvider('writeFailures')]
    public function test_failed_login_session_persistence_does_not_report_success(bool $throws): void
    {
        [$user, $password] = $this->account('admin');
        $snapshot = $this->snapshot($this->get('/admin/login')->assertOk(), 'login');
        $reached = false;
        Event::listen(LoginEvent::class, function () use ($throws, &$reached): void {
            $store = $this->app['session.store'];
            $handler = Mockery::mock($store->getHandler());
            $handler->shouldReceive('write')->andReturnUsing(static function () use ($throws, &$reached): bool {
                $reached = true;
                if ($throws) {
                    throw new RuntimeException('Synthetic session storage failure.');
                }

                return false;
            });
            $store->setHandler($handler);
        });

        $response = $this->callComponent($snapshot, ['data.username' => $user->username, 'data.password' => $password], 'authenticate')->assertOk();

        $this->assertTrue($reached, 'Login must reach the failing session writer.');
        $this->assertGuest('web');
        $this->assertNull($response->json('components.0.effects.redirect'));
        $this->assertFalse(str_contains($response->getContent(), $password), 'Failed login must not echo the password.');
    }

    /** @return array<string, array{bool}> */
    public static function writeFailures(): array
    {
        return ['write false' => [false], 'write throws' => [true]];
    }

    #[DataProvider('roles')]
    public function test_password_is_cleared_from_update_only_snapshot(string $role): void
    {
        $password = Str::random(40);
        $snapshot = $this->snapshot($this->get('/'.$role.'/login')->assertOk(), 'login');

        $response = $this->callComponent($snapshot, ['data.password' => $password])->assertOk();

        $this->assertFalse(str_contains($response->getContent(), $password), 'Snapshot must not retain the password.');
        $this->assertGuest('web');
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

    #[DataProvider('cookieModes')]
    public function test_recaller_cookie_does_not_authenticate_on_the_login_page(string $role, bool $hmac): void
    {
        [$user] = $this->account($role);
        $token = Str::random(60);
        $user->forceFill(['remember_token' => $token])->save();
        $guard = $this->app['auth']->guard('web');
        $cookieName = $guard->getRecallerName();
        $stamp = $hmac ? $guard->hashPasswordForCookie($user->password) : $user->password;
        $this->resetClient();
        $this->withCookie($cookieName, $user->id.'|'.$token.'|'.$stamp);

        $this->get('/'.$role.'/login')->assertOk();

        $this->assertGuest('web');
    }

    /** @return array<string, array{string, bool}> */
    public static function cookieModes(): array
    {
        return ['admin raw' => ['admin', false], 'admin HMAC' => ['admin', true],
            'kader raw' => ['kader', false], 'kader HMAC' => ['kader', true]];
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

    #[DataProvider('invalidActivity')]
    public function test_missing_invalid_or_future_activity_cannot_be_adopted(mixed $activity): void
    {
        $this->freezeTime();
        [$user] = $this->account('admin');
        $id = $this->storeSession($user);
        $store = $this->app['session.store'];
        $store->setId($id);
        $store->start();
        $this->assertSame((string) $user->id, (string) $store->get($this->app['auth']->guard('web')->getName()));
        if ($activity === null) {
            $store->forget(SessionOnlyGuard::ACTIVITY_KEY);
        } else {
            $store->put(SessionOnlyGuard::ACTIVITY_KEY, $activity === 'future' ? now()->addMinute()->getTimestamp() : $activity);
        }
        $store->save();
        $this->resetClient($store->getId());

        $this->getJson('/admin')->assertUnauthorized();

        $this->assertGuest('web');
    }

    /** @return array<string, array{mixed}> */
    public static function invalidActivity(): array
    {
        return ['missing' => [null], 'array' => [[]], 'string' => ['123'], 'zero' => [0], 'future' => ['future']];
    }

    public function test_inactive_account_revokes_other_devices_without_touching_another_account(): void
    {
        [$user] = $this->account('admin');
        $first = $this->storeSession($user);
        $second = $this->storeSession($user);
        [$other] = $this->account('admin');
        $otherId = $this->storeSession($other);
        $user->forceFill(['status_aktif' => false])->save();
        $this->resetClient($first);
        $this->getJson('/admin')->assertForbidden();
        $user->forceFill(['status_aktif' => true])->save();
        $this->resetClient($second);

        $this->getJson('/admin')->assertUnauthorized();

        $this->resetClient($otherId);
        $this->getJson('/admin')->assertOk();
    }

    public function test_inactive_payload_is_revoked_when_physical_deletion_fails(): void
    {
        [$user] = $this->account('admin');
        $first = $this->storeSession($user);
        $second = $this->storeSession($user);
        $reached = false;
        DB::connection()->beforeExecuting(static function (string $query) use (&$reached): void {
            if (str_starts_with(strtolower($query), 'delete from `sessions`')) {
                $reached = true;
                throw new RuntimeException('Synthetic session deletion failure.');
            }
        });
        $user->forceFill(['status_aktif' => false])->save();
        $this->resetClient($first);
        $this->getJson('/admin')->assertForbidden();
        $user->forceFill(['status_aktif' => true])->save();
        $this->resetClient($second);

        $this->getJson('/admin')->assertUnauthorized();

        $this->assertTrue($reached, 'The physical cleanup failure must be exercised.');
        $this->assertTrue(DB::table('sessions')->where('id', $second)->exists());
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
    public function test_expired_forced_password_form_cannot_change_credentials(string $role): void
    {
        $this->freezeTime();
        [$user, $password] = $this->account($role);
        $user->forceFill(['wajib_ganti_password' => true])->save();
        $id = $this->storeSession($user);
        $this->get('/'.$role)->assertRedirect('/'.$role.'/ubah-password');
        $snapshot = $this->snapshot($this->get('/'.$role.'/ubah-password')->assertOk(), 'changepassword');
        $originalHash = $user->password;
        $newPassword = Str::random(40);
        $this->travel(1800)->seconds();
        $this->resetClient($id);

        $this->callComponent($snapshot, ['data.current_password' => $password,
            'data.password' => $newPassword, 'data.password_confirmation' => $newPassword], 'save')->assertUnauthorized();

        $this->assertTrue(hash_equals($originalHash, $user->fresh()->password));
        $this->assertTrue($user->fresh()->wajib_ganti_password);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    #[DataProvider('roles')]
    public function test_kader_flag_switched_off_after_login_form_load_rejects_authentication(string $role): void
    {
        [$user, $password] = $this->account($role);
        $snapshot = $this->snapshot($this->get('/'.$role.'/login')->assertOk(), 'login');
        config(['balai.kader_panel_enabled' => false]);

        $response = $this->callComponent($snapshot, ['data.username' => $user->username, 'data.password' => $password], 'authenticate')->assertOk();

        if ($role === 'kader') {
            $this->assertGuest('web');
            $this->assertNull($response->json('components.0.effects.redirect'));
        } else {
            $this->assertAuthenticatedAs($user);
        }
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

    public function test_logout_clears_a_legacy_remember_token_instead_of_issuing_a_new_one(): void
    {
        [$user] = $this->account('admin');
        $user->forceFill(['remember_token' => Str::random(60)])->save();
        $this->storeSession($user);

        $this->post('/admin/logout')->assertRedirect('/admin/login');

        $this->assertTrue($user->fresh()->remember_token === null, 'Logout must revoke a legacy token without creating a replacement.');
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
            foreach (['wrong password', 'unknown', 'inactive', 'cross panel', 'invalid', 'too long', 'short', 'empty', 'username array', 'password array'] as $kind) {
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

    public function test_browser_admin_can_enroll_an_authenticator(): void
    {
        $chrome = 'C:/Program Files/Google/Chrome/Application/chrome.exe';
        if (getenv('SIKAD_ADMIN_MFA_BROWSER_CHECK') !== '1' || ! is_file($chrome)) {
            $this->markTestSkipped('Run with SIKAD_ADMIN_MFA_BROWSER_CHECK=1 and local Chrome.');
        }

        [$admin, $password] = $this->account('admin');
        $connection = config('database.connections.mysql');
        $testCode = '';
        if (getenv('SIKAD_ADMIN_MFA_SIGN_IN_CHECK') === '1') {
            $provider = AdminAppAuthentication::make();
            $admin->saveAppAuthenticationSecret($provider->generateSecret());
            $testCode = $provider->getCurrentCode($admin);
        }
        $listener = stream_socket_server('tcp://127.0.0.1:0');
        $this->assertNotFalse($listener);
        $address = stream_socket_get_name($listener, false);
        fclose($listener);
        $this->assertIsString($address);
        $url = 'http://'.$address;
        $port = substr(strrchr($address, ':'), 1);
        $server = new Process([PHP_BINARY, 'artisan', 'serve', '--env=testing', '--host=127.0.0.1', '--port='.$port, '--tries=1', '--no-reload', '--no-interaction'], base_path(), [
            'APP_ENV' => 'testing', 'APP_DEBUG' => 'false', 'APP_URL' => $url,
            'DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'db_sikad_balai_testing', 'DB_HOST' => (string) $connection['host'],
            'DB_PORT' => (string) $connection['port'], 'DB_USERNAME' => (string) $connection['username'],
            'DB_PASSWORD' => (string) $connection['password'], 'DB_URL' => '', 'SESSION_DRIVER' => 'database',
            'CACHE_STORE' => 'database', 'BALAI_ADMIN_TWO_FACTOR_ENABLED' => 'true',
        ], null, 180);
        $browser = new Process(['node', base_path('tests/Fixtures/kader_browser.mjs'), $chrome, $url, 'mfa'], base_path(), [
            'SIKAD_BROWSER_USERNAME' => $admin->username, 'SIKAD_BROWSER_PASSWORD' => $password,
            'SIKAD_BROWSER_MFA_TEST_CODE' => $testCode,
        ], null, 120);

        try {
            $server->start();
            $deadline = microtime(true) + 30;
            do {
                $socket = @stream_socket_client('tcp://'.$address, $error, $message, 0.25);
                if ($socket !== false) {
                    fclose($socket);
                    break;
                }
                usleep(100_000);
            } while ($server->isRunning() && microtime(true) < $deadline);
            $this->assertNotFalse($socket);
            $browser->run();
            $this->assertSame(0, $browser->getExitCode(), $browser->getErrorOutput().' Enrollment persisted: '.(blank($admin->fresh()->getAppAuthenticationSecret()) ? 'no' : 'yes'));
            if ($testCode === '') {
                $this->assertCount(8, $admin->fresh()->getAppAuthenticationRecoveryCodes());
            } else {
                $this->assertStringContainsString('TOTP sign-in verified.', $browser->getOutput());
            }
        } finally {
            $browser->stop(1);
            $server->stop(1);
        }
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
