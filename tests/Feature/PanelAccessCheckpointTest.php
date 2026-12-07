<?php

namespace Tests\Feature;

use App\Models\Kader;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Auth\SessionGuard;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PanelAccessCheckpointTest extends TestCase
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

    #[DataProvider('deniedRequests')]
    public function test_http_denies_cross_panel_inactive_and_disabled_kader_access(string $role, bool $active, string $path, bool $flag, string $environment): void
    {
        $user = $this->account($role, $active);
        config(['app.env' => $environment, 'balai.kader_panel_enabled' => $flag]);

        $this->authenticate($user)->get($path)->assertForbidden();

        $this->assertSame($active, $user->fresh()->status_aktif);
        $this->assertSame($role, $user->fresh()->role);
    }

    /** @return array<string, array{string, bool, string, bool, string}> */
    public static function deniedRequests(): array
    {
        $cases = [];
        foreach (['local', 'testing', 'production'] as $environment) {
            $cases[$environment.' kader to admin'] = ['kader', true, '/admin', true, $environment];
            $cases[$environment.' admin to kader'] = ['admin', true, '/kader', true, $environment];
            $cases[$environment.' inactive admin'] = ['admin', false, '/admin', true, $environment];
            $cases[$environment.' inactive kader'] = ['kader', false, '/kader', true, $environment];
            $cases[$environment.' kader flag switched off after boot'] = ['kader', true, '/kader', false, $environment];
        }

        return $cases;
    }

    #[DataProvider('allowedRequests')]
    public function test_http_allows_active_accounts_only_on_their_own_panel(string $role, string $path, string $environment): void
    {
        $user = $this->account($role, true);
        config(['app.env' => $environment]);

        $this->authenticate($user)->get($path)->assertOk();
    }

    /** @return array<string, array{string, string, string}> */
    public static function allowedRequests(): array
    {
        return [
            'local admin' => ['admin', '/admin', 'local'],
            'local kader without assignments' => ['kader', '/kader', 'local'],
            'testing admin' => ['admin', '/admin', 'testing'],
            'testing kader without assignments' => ['kader', '/kader', 'testing'],
            'production admin' => ['admin', '/admin', 'production'],
            'production kader without assignments' => ['kader', '/kader', 'production'],
        ];
    }

    public function test_both_panels_use_the_same_web_session_guard(): void
    {
        $this->assertSame('web', Filament::getPanel('admin')->getAuthGuard());
        $this->assertSame('web', Filament::getPanel('kader')->getAuthGuard());
        $this->assertSame('session-only', config('auth.guards.web.driver'));
        $this->assertInstanceOf(SessionGuard::class, $this->app['auth']->guard('web'));
        $this->assertSame(User::class, config('auth.providers.users.model'));
    }

    #[DataProvider('roles')]
    public function test_livewire_rejects_updates_without_a_csrf_token(string $role): void
    {
        $this->authenticate($this->account($role, true));
        $snapshot = $this->dashboardSnapshot('/'.$role);
        $token = str()->random(40);
        $this->withSession(['_token' => $token]);

        $this->app->instance(PreventRequestForgery::class, new class($this->app, $this->app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });

        $this->refreshSnapshot($snapshot)->assertStatus(419);
        $this->withHeader('X-CSRF-TOKEN', $token)->refreshSnapshot($snapshot)->assertOk();
    }

    public function test_panel_access_rejects_unknown_panel_and_unsaved_accounts(): void
    {
        $stored = $this->account('admin', true);
        $unsaved = User::factory()->make(['status_aktif' => true]);
        $this->assertInstanceOf(FilamentUser::class, $stored);
        $this->assertInstanceOf(FilamentUser::class, $unsaved);

        $this->assertFalse($stored->canAccessPanel(Panel::make()->id('unknown')));
        $this->assertFalse($unsaved->canAccessPanel(Filament::getPanel('admin')));
    }

    public function test_panel_access_uses_current_database_status_instead_of_stale_instance(): void
    {
        $user = $this->account('admin', true);
        DB::table('users')->where('id', $user->id)->update(['status_aktif' => false]);
        $this->assertInstanceOf(FilamentUser::class, $user);

        $this->assertFalse($user->canAccessPanel(Filament::getPanel('admin')));
        $this->assertTrue($user->status_aktif);
        $this->assertFalse($user->fresh()->status_aktif);
    }

    public function test_in_memory_role_forgery_does_not_grant_admin_access(): void
    {
        $user = $this->account('kader', true);
        $user->forceFill(['role' => 'admin', 'kader_id' => null]);
        $this->assertInstanceOf(FilamentUser::class, $user);

        $this->assertFalse($user->canAccessPanel(Filament::getPanel('admin')));
        $this->assertSame('kader', $user->fresh()->role);
    }

    #[DataProvider('roles')]
    public function test_livewire_refresh_is_denied_after_account_deactivation(string $role): void
    {
        $user = $this->account($role, true);
        config(['app.env' => 'local']);
        $this->authenticate($user);
        $snapshot = $this->dashboardSnapshot('/'.$role);
        DB::table('users')->where('id', $user->id)->update(['status_aktif' => false]);

        $this->refreshSnapshot($snapshot)->assertForbidden();

        $this->assertFalse($user->fresh()->status_aktif);
    }

    #[DataProvider('roles')]
    public function test_current_database_role_revokes_old_panel_access_on_http_and_livewire(string $role): void
    {
        $user = $this->account($role, true);
        config(['app.env' => 'local']);
        $this->authenticate($user);
        $snapshot = $this->dashboardSnapshot('/'.$role);
        $newRole = $role === 'admin' ? 'kader' : 'admin';
        $kaderId = $newRole === 'kader' ? Kader::factory()->create()->id : null;
        DB::table('users')->where('id', $user->id)->update(['role' => $newRole, 'kader_id' => $kaderId]);

        $this->assertFalse($user->canAccessPanel(Filament::getPanel($role)));
        $this->assertTrue($user->canAccessPanel(Filament::getPanel($newRole)));
        $this->get('/'.$role)->assertForbidden();
        $this->refreshSnapshot($snapshot)->assertForbidden();

        $this->assertSame($role, $user->role);
        $this->assertSame($newRole, $user->fresh()->role);
        $this->assertSame($kaderId, $user->fresh()->kader_id);
    }

    #[DataProvider('roles')]
    public function test_livewire_refresh_is_allowed_for_an_account_that_still_has_access(string $role): void
    {
        $user = $this->account($role, true);
        config(['app.env' => 'local']);
        $this->authenticate($user);
        $snapshot = $this->dashboardSnapshot('/'.$role);

        $this->refreshSnapshot($snapshot)->assertOk();

        $this->assertTrue($user->fresh()->status_aktif);
    }

    public function test_livewire_kader_snapshot_is_denied_when_flag_is_switched_off(): void
    {
        $user = $this->account('kader', true);
        config(['app.env' => 'local']);
        $this->authenticate($user);
        $snapshot = $this->dashboardSnapshot('/kader');
        config(['balai.kader_panel_enabled' => false]);

        $this->refreshSnapshot($snapshot)->assertForbidden();

        $this->assertTrue($user->fresh()->status_aktif);
    }

    public function test_livewire_admin_snapshot_does_not_grant_access_to_a_kader_account(): void
    {
        $admin = $this->account('admin', true);
        $kader = $this->account('kader', true);
        config(['app.env' => 'local']);
        $this->authenticate($admin);
        $snapshot = $this->dashboardSnapshot('/admin');
        $this->authenticate($kader);

        $this->refreshSnapshot($snapshot)->assertForbidden();

        $this->assertSame('kader', $kader->fresh()->role);
    }

    #[DataProvider('roles')]
    public function test_deleted_database_account_is_denied_even_when_instance_still_exists(string $role): void
    {
        $user = $this->account($role, true);
        DB::table('users')->where('id', $user->id)->delete();
        $this->assertInstanceOf(FilamentUser::class, $user);

        $this->assertFalse($user->canAccessPanel(Filament::getPanel($role)));
        $this->assertTrue($user->exists);
    }

    public function test_mutated_principal_id_cannot_impersonate_an_admin_account(): void
    {
        $kader = $this->account('kader', true);
        $admin = $this->account('admin', true);
        $originalId = $kader->id;
        $kader->forceFill(['id' => $admin->id]);
        $this->assertInstanceOf(FilamentUser::class, $kader);

        $this->assertFalse($kader->canAccessPanel(Filament::getPanel('admin')));
        $this->assertDatabaseHas('users', ['id' => $originalId, 'role' => 'kader']);
    }

    public function test_in_memory_kader_identity_does_not_grant_kader_access_to_admin(): void
    {
        $admin = $this->account('admin', true);
        $kader = $this->account('kader', true);
        $admin->forceFill(['role' => 'kader', 'kader_id' => $kader->kader_id]);
        $this->assertInstanceOf(FilamentUser::class, $admin);

        $this->assertFalse($admin->canAccessPanel(Filament::getPanel('kader')));
        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_admin_remains_allowed_when_kader_flag_is_off(): void
    {
        $admin = $this->account('admin', true);
        config(['balai.kader_panel_enabled' => false]);

        $this->authenticate($admin)->get('/admin')->assertOk();
    }

    #[DataProvider('invalidFlags')]
    public function test_kader_panel_flag_requires_boolean_true(mixed $flag): void
    {
        $kader = $this->account('kader', true);
        config(['balai.kader_panel_enabled' => $flag]);
        $this->assertInstanceOf(FilamentUser::class, $kader);

        $this->assertFalse($kader->canAccessPanel(Filament::getPanel('kader')));
    }

    /** @return array<string, array{mixed}> */
    public static function invalidFlags(): array
    {
        return ['string true' => ['true'], 'integer one' => [1], 'null' => [null]];
    }

    /** @return array<string, array{string}> */
    public static function roles(): array
    {
        return ['admin' => ['admin'], 'kader' => ['kader']];
    }

    private function dashboardSnapshot(string $path): string
    {
        $response = $this->get($path)->assertOk();
        preg_match_all('/wire:snapshot="([^"]+)"/', $response->getContent(), $matches);
        $this->assertNotEmpty($matches[1]);
        $snapshot = null;
        foreach ($matches[1] as $encoded) {
            $candidate = html_entity_decode($encoded, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $state = json_decode($candidate, true, flags: JSON_THROW_ON_ERROR);
            if (str_ends_with(preg_replace('/[^a-z0-9]/', '', strtolower($state['memo']['name'])), 'dashboard')) {
                $snapshot = $candidate;
                break;
            }
        }
        $this->assertNotNull($snapshot);
        $state = json_decode($snapshot, true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(trim($path, '/'), trim($state['memo']['path'], '/'));

        return $snapshot;
    }

    private function refreshSnapshot(string $snapshot): TestResponse
    {
        return $this->postJson(Livewire::getUpdateUri(), ['components' => [[
            'snapshot' => $snapshot, 'updates' => [], 'calls' => [['method' => '$refresh', 'params' => []]],
        ]]], ['X-Livewire' => 'true']);
    }

    private function authenticate(User $user): static
    {
        $stamp = $this->app['auth']->guard('web')->hashPasswordForCookie($user->getAuthPassword());

        return $this->actingAs($user, 'web')->withSession(['auth_activity_web' => now()->getTimestamp(), 'password_hash_web' => $stamp]);
    }

    private function account(string $role, bool $active): User
    {
        $factory = User::factory();
        if ($role === 'kader') {
            $factory = $factory->forKader();
        }

        return $factory->create(['status_aktif' => $active, 'wajib_ganti_password' => false]);
    }
}
