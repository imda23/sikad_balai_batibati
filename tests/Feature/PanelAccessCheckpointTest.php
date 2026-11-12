<?php

namespace Tests\Feature;

use App\Models\User;
use Filament\Facades\Filament;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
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

        $this->actingAs($user, 'web')->get($path)->assertForbidden();

        $this->assertSame($active, $user->fresh()->status_aktif);
        $this->assertSame($role, $user->fresh()->role);
    }

    /** @return array<string, array{string, bool, string, bool, string}> */
    public static function deniedRequests(): array
    {
        $cases = [];
        foreach (['local', 'testing'] as $environment) {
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

        $this->actingAs($user, 'web')->get($path)->assertOk();
    }

    /** @return array<string, array{string, string, string}> */
    public static function allowedRequests(): array
    {
        return [
            'local admin' => ['admin', '/admin', 'local'],
            'local kader without assignments' => ['kader', '/kader', 'local'],
            'testing admin' => ['admin', '/admin', 'testing'],
            'testing kader without assignments' => ['kader', '/kader', 'testing'],
        ];
    }

    public function test_both_panels_use_the_same_web_session_guard(): void
    {
        $this->assertSame('web', Filament::getPanel('admin')->getAuthGuard());
        $this->assertSame('web', Filament::getPanel('kader')->getAuthGuard());
        $this->assertSame('session', config('auth.guards.web.driver'));
        $this->assertSame(User::class, config('auth.providers.users.model'));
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

    public function test_livewire_refresh_is_denied_after_account_deactivation(): void
    {
        $user = $this->account('admin', true);
        config(['app.env' => 'local']);
        $response = $this->actingAs($user, 'web')->get('/admin')->assertOk();
        preg_match_all('/wire:snapshot="([^"]+)"/', $response->getContent(), $matches);
        $this->assertNotEmpty($matches[1]);
        $snapshot = html_entity_decode($matches[1][0], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $state = json_decode($snapshot, true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('admin', trim($state['memo']['path'], '/'));
        DB::table('users')->where('id', $user->id)->update(['status_aktif' => false]);

        $this->postJson(Livewire::getUpdateUri(), ['components' => [[
            'snapshot' => $snapshot, 'updates' => [], 'calls' => [['method' => '$refresh', 'params' => []]],
        ]]], ['X-Livewire' => 'true'])->assertForbidden();

        $this->assertFalse($user->fresh()->status_aktif);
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
