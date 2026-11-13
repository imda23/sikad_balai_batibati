<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Events\CurrentDeviceLogout;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class PasswordSecurityCheckpointTest extends TestCase
{
    use LazilyRefreshDatabase;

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
    }

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertTrue($this->app->environment('testing'));
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('db_sikad_balai_testing', DB::selectOne('SELECT DATABASE() AS name')->name);
    }

    #[DataProvider('roles')]
    public function test_forced_change_blocks_dashboard_on_http(string $role): void
    {
        $account = $this->account($role, true);
        $this->authenticateWithPasswordStamp($account);

        $this->get('/'.$role)->assertRedirect('/'.$role.'/ubah-password');
        $this->assertTrue($account->fresh()->wajib_ganti_password);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    #[DataProvider('roles')]
    public function test_forced_change_from_database_blocks_an_already_open_livewire_page(string $role): void
    {
        $account = $this->account($role, false);
        $this->authenticateWithPasswordStamp($account);
        $snapshot = $this->dashboardSnapshot($role);
        DB::table('users')->where('id', $account->id)->update(['wajib_ganti_password' => true]);
        $this->assertFalse($account->wajib_ganti_password);

        $response = $this->refreshSnapshot($snapshot);

        if ($response->isRedirection()) {
            $response->assertRedirect('/'.$role.'/ubah-password');
        } else {
            $response->assertOk()->assertJsonPath('components.0.effects.redirect', url('/'.$role.'/ubah-password'));
        }
        $this->assertDatabaseCount('audit_logs', 0);
    }

    #[DataProvider('roles')]
    public function test_authenticated_session_without_a_credential_stamp_requires_login(string $role): void
    {
        $account = $this->account($role, false);
        $this->actingAs($account, 'web')->withSession(['auth_activity_web' => now()->getTimestamp(), 'password_hash_web' => null]);

        $this->getJson('/'.$role)->assertUnauthorized();
    }

    #[DataProvider('roles')]
    public function test_changed_database_password_revokes_a_stale_principal_on_http(string $role): void
    {
        $account = $this->account($role, false);
        $this->authenticateWithPasswordStamp($account);
        $this->get('/'.$role)->assertOk();
        DB::table('users')->where('id', $account->id)->update(['password' => Hash::make(Str::random(40))]);

        $this->getJson('/'.$role)->assertUnauthorized();
    }

    #[DataProvider('roles')]
    public function test_changed_database_password_revokes_an_existing_livewire_snapshot(string $role): void
    {
        $account = $this->account($role, false);
        $this->authenticateWithPasswordStamp($account);
        $snapshot = $this->dashboardSnapshot($role);
        DB::table('users')->where('id', $account->id)->update(['password' => Hash::make(Str::random(40))]);

        $this->refreshSnapshot($snapshot)->assertUnauthorized();
    }

    #[DataProvider('roles')]
    public function test_forced_user_can_reach_the_password_page_without_entering_a_redirect_loop(string $role): void
    {
        $account = $this->account($role, true);
        $this->authenticateWithPasswordStamp($account);

        $this->get('/'.$role.'/ubah-password')->assertOk();
    }

    #[DataProvider('roles')]
    public function test_normal_account_with_a_current_session_remains_allowed(string $role): void
    {
        $account = $this->account($role, false);
        $this->authenticateWithPasswordStamp($account);

        $this->get('/'.$role)->assertOk();
    }

    #[DataProvider('roles')]
    public function test_guest_can_still_reach_login(string $role): void
    {
        $this->get('/'.$role.'/login')->assertOk();
    }

    #[DataProvider('invalidStampScenarios')]
    public function test_invalid_or_raw_password_stamp_does_not_authenticate(string $role, string $kind): void
    {
        $account = $this->account($role, false);
        $stamp = match ($kind) {
            'raw hash' => $account->getAuthPassword(),
            'array' => ['invalid'],
            'different credential' => $this->app['auth']->guard('web')->hashPasswordForCookie(Hash::make(Str::random(40))),
            'empty' => '',
        };
        $this->actingAs($account, 'web')->withSession(['auth_activity_web' => now()->getTimestamp(), 'password_hash_web' => $stamp]);

        $this->getJson('/'.$role)->assertUnauthorized();
    }

    #[DataProvider('roles')]
    public function test_missing_stamp_redirects_browser_to_the_correct_panel_login(string $role): void
    {
        $account = $this->account($role, false);
        $this->actingAs($account, 'web')->withSession(['auth_activity_web' => now()->getTimestamp(), 'password_hash_web' => null]);

        $this->get('/'.$role)->assertRedirect('/'.$role.'/login');
    }

    #[DataProvider('roles')]
    public function test_livewire_cannot_adopt_a_missing_stamp(string $role): void
    {
        $account = $this->account($role, false);
        $this->authenticateWithPasswordStamp($account);
        $snapshot = $this->dashboardSnapshot($role);
        $this->withSession(['auth_activity_web' => now()->getTimestamp(), 'password_hash_web' => null]);

        $this->refreshSnapshot($snapshot)->assertUnauthorized();
    }

    #[DataProvider('roles')]
    public function test_forced_account_can_still_log_out(string $role): void
    {
        $account = $this->account($role, true);
        $this->authenticateWithPasswordStamp($account);

        $this->post('/'.$role.'/logout')->assertRedirect('/'.$role.'/login');
        $this->assertGuest('web');
        $this->assertTrue($account->fresh()->wajib_ganti_password);
    }

    #[DataProvider('roles')]
    public function test_session_created_by_the_real_guard_can_access_the_panel(string $role): void
    {
        $account = $this->account($role, false);
        $this->get('/'.$role.'/login')->assertOk();
        $this->app['auth']->guard('web')->login($account);

        $this->get('/'.$role)->assertOk();
    }

    #[DataProvider('roles')]
    public function test_revoked_session_remains_unauthenticated_when_logout_listener_fails(string $role): void
    {
        $account = $this->account($role, false);
        $this->authenticateWithPasswordStamp($account);
        $this->withSession(['auth_activity_web' => now()->getTimestamp(), 'password_hash_web' => 'invalid']);
        $canary = bin2hex(random_bytes(20));
        Event::listen(CurrentDeviceLogout::class, static function (CurrentDeviceLogout $event) use ($canary): never {
            throw new RuntimeException($canary);
        });

        $response = $this->getJson('/'.$role)->assertUnauthorized();

        $this->assertFalse(str_contains($response->getContent(), $canary));
        $this->assertGuest('web');
    }

    #[DataProvider('roles')]
    public function test_query_parameters_cannot_bypass_forced_routing(string $role): void
    {
        $account = $this->account($role, true);
        $this->authenticateWithPasswordStamp($account);

        $this->get('/'.$role.'?wajib_ganti_password=0&route=ubah-password&redirect=ubah-password')
            ->assertRedirect('/'.$role.'/ubah-password');
    }

    #[DataProvider('roles')]
    public function test_password_page_denies_a_different_panel_role(string $role): void
    {
        $account = $this->account($role, false);
        $this->authenticateWithPasswordStamp($account);
        $otherPanel = $role === 'admin' ? 'kader' : 'admin';

        $this->get('/'.$otherPanel.'/ubah-password')->assertForbidden();
    }

    #[DataProvider('roles')]
    public function test_password_page_denies_inactive_accounts(string $role): void
    {
        $account = $this->account($role, true);
        $this->authenticateWithPasswordStamp($account);
        DB::table('users')->where('id', $account->id)->update(['status_aktif' => false]);

        $this->get('/'.$role.'/ubah-password')->assertForbidden();
    }

    public function test_disabled_kader_flag_denies_the_password_page_and_livewire(): void
    {
        $account = $this->account('kader', true);
        $this->authenticateWithPasswordStamp($account);
        $response = $this->get('/kader/ubah-password')->assertOk();
        $snapshot = $this->componentSnapshot($response, 'changepassword');
        config(['balai.kader_panel_enabled' => false]);

        $this->get('/kader/ubah-password')->assertForbidden();
        $this->refreshSnapshot($snapshot)->assertForbidden();
    }

    #[DataProvider('roles')]
    public function test_session_storage_failure_does_not_restore_a_revoked_session(string $role): void
    {
        $account = $this->account($role, false);
        $this->authenticateWithPasswordStamp($account);
        $this->withSession(['auth_activity_web' => now()->getTimestamp(), 'password_hash_web' => 'invalid']);
        $session = $this->app['session.store'];
        $originalHandler = $session->getHandler();
        $canary = bin2hex(random_bytes(20));
        $failingHandler = Mockery::mock($originalHandler);
        $failingHandler->shouldReceive('destroy')->once()->andThrow(new RuntimeException($canary));
        $session->setHandler($failingHandler);
        try {
            $response = $this->getJson('/'.$role)->assertUnauthorized();
            $this->assertFalse(str_contains($response->getContent(), $canary));
            $this->assertGuest('web');
        } finally {
            $session->setHandler($originalHandler);
        }
    }

    #[DataProvider('bundleOrders')]
    public function test_password_page_in_a_bundle_cannot_allow_a_forced_dashboard_refresh(string $role, bool $passwordFirst): void
    {
        $account = $this->account($role, false);
        $this->authenticateWithPasswordStamp($account);
        $dashboard = $this->dashboardSnapshot($role);
        $response = $this->get('/'.$role.'/ubah-password')->assertOk();
        $password = $this->componentSnapshot($response, 'changepassword');
        DB::table('users')->where('id', $account->id)->update(['wajib_ganti_password' => true]);
        $snapshots = $passwordFirst ? [$password, $dashboard] : [$dashboard, $password];
        $components = array_map(static fn (string $snapshot): array => [
            'snapshot' => $snapshot, 'updates' => [], 'calls' => [['method' => '$refresh', 'params' => []]],
        ], $snapshots);

        $this->postJson(Livewire::getUpdateUri(), ['components' => $components], ['X-Livewire' => 'true'])
            ->assertRedirect('/'.$role.'/ubah-password');
        $this->assertTrue($account->fresh()->wajib_ganti_password);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    /** @return array<string, array{string, bool}> */
    public static function bundleOrders(): array
    {
        return [
            'admin password first' => ['admin', true], 'admin dashboard first' => ['admin', false],
            'kader password first' => ['kader', true], 'kader dashboard first' => ['kader', false],
        ];
    }

    /** @return array<string, array{string, string}> */
    public static function invalidStampScenarios(): array
    {
        $cases = [];
        foreach (['admin', 'kader'] as $role) {
            foreach (['raw hash', 'array', 'different credential', 'empty'] as $kind) {
                $cases[$role.' '.$kind] = [$role, $kind];
            }
        }

        return $cases;
    }

    /** @return array<string, array{string}> */
    public static function roles(): array
    {
        return ['admin' => ['admin'], 'kader' => ['kader']];
    }

    private function account(string $role, bool $forced): User
    {
        $factory = User::factory();
        if ($role === 'kader') {
            $factory = $factory->forKader();
        }

        return $factory->create(['status_aktif' => true, 'wajib_ganti_password' => $forced]);
    }

    private function authenticateWithPasswordStamp(User $account): void
    {
        $stamp = $this->app['auth']->guard('web')->hashPasswordForCookie($account->getAuthPassword());
        $this->actingAs($account, 'web')->withSession(['auth_activity_web' => now()->getTimestamp(), 'password_hash_web' => $stamp]);
    }

    private function dashboardSnapshot(string $role): string
    {
        $response = $this->get('/'.$role)->assertOk();
        $snapshot = $this->componentSnapshot($response, 'dashboard');
        $state = json_decode($snapshot, true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame($role, trim($state['memo']['path'], '/'));

        return $snapshot;
    }

    private function componentSnapshot(TestResponse $response, string $suffix): string
    {
        preg_match_all('/wire:snapshot="([^"]+)"/', $response->getContent(), $matches);
        $this->assertNotEmpty($matches[1]);
        foreach ($matches[1] as $encoded) {
            $snapshot = html_entity_decode($encoded, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $state = json_decode($snapshot, true, flags: JSON_THROW_ON_ERROR);
            if (str_ends_with(preg_replace('/[^a-z0-9]/', '', strtolower($state['memo']['name'])), $suffix)) {
                return $snapshot;
            }
        }

        $this->fail('The expected root component snapshot was not found.');
    }

    private function refreshSnapshot(string $snapshot): TestResponse
    {
        return $this->postJson(Livewire::getUpdateUri(), ['components' => [[
            'snapshot' => $snapshot, 'updates' => [], 'calls' => [['method' => '$refresh', 'params' => []]],
        ]]], ['X-Livewire' => 'true']);
    }
}
