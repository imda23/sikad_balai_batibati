<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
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
        $this->actingAs($account, 'web')->withSession(['password_hash_web' => null]);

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
        $this->actingAs($account, 'web')->withSession(['password_hash_web' => $stamp]);
    }

    private function dashboardSnapshot(string $role): string
    {
        $response = $this->get('/'.$role)->assertOk();
        preg_match_all('/wire:snapshot="([^"]+)"/', $response->getContent(), $matches);
        $this->assertNotEmpty($matches[1]);
        $snapshot = html_entity_decode($matches[1][0], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $state = json_decode($snapshot, true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame($role, trim($state['memo']['path'], '/'));

        return $snapshot;
    }

    private function refreshSnapshot(string $snapshot): TestResponse
    {
        return $this->postJson(Livewire::getUpdateUri(), ['components' => [[
            'snapshot' => $snapshot, 'updates' => [], 'calls' => [['method' => '$refresh', 'params' => []]],
        ]]], ['X-Livewire' => 'true']);
    }
}
