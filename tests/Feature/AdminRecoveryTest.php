<?php

namespace Tests\Feature;

use App\Actions\RecoverAdmin;
use App\InitialAdminCredentials;
use App\Models\AuditLog;
use App\Models\User;
use App\PasswordChangeFailure;
use App\ProvisioningTerminal;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Session\DatabaseSessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminRecoveryTest extends TestCase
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

    public function test_recovery_commits_audit_and_new_credentials_with_forced_change(): void
    {
        $old = Str::random(32);
        $admin = User::factory()->create(['status_aktif' => true, 'wajib_ganti_password' => false, 'password' => Hash::make($old)]);
        $other = User::factory()->create(['status_aktif' => true]);
        $otherHash = $other->password;
        $admin->forceFill([
            'app_authentication_secret' => 'SYNTHETIC-SECRET',
            'app_authentication_recovery_codes' => ['SYNTHETIC-CODE'],
        ])->saveOrFail();
        $credentials = app(RecoverAdmin::class)->handle($admin->username, 'SYNTHETIC-APPROVAL-01', true);
        $this->assertNotNull($credentials);
        $temporary = $credentials->consumeTemporaryPassword();
        $this->assertTrue(Hash::check($temporary, $admin->fresh()->password));
        $this->assertFalse(Hash::check($old, $admin->fresh()->password));
        $this->assertTrue($admin->fresh()->wajib_ganti_password);
        $this->assertNull($admin->fresh()->app_authentication_secret);
        $this->assertNull($admin->fresh()->app_authentication_recovery_codes);
        $this->assertTrue(hash_equals($otherHash, $other->fresh()->password));
        $audit = AuditLog::sole();
        $this->assertSame('system:recovery', $audit->actor_username_snapshot);
        $this->assertSame('account.emergency_recovered', $audit->aksi);
        $raw = json_encode($audit->toArray(), JSON_THROW_ON_ERROR);
        $this->assertFalse(str_contains($raw, $temporary));
        $this->assertFalse(str_contains($raw, $old));
    }

    public function test_without_offline_authorization_nothing_changes(): void
    {
        $admin = User::factory()->create(['status_aktif' => true]);
        $hash = $admin->password;
        try {
            app(RecoverAdmin::class)->handle($admin->username, 'SYNTHETIC-APPROVAL-01');
        } catch (\DomainException) {
            $this->assertTrue(hash_equals($hash, $admin->fresh()->password));
            $this->assertDatabaseCount('audit_logs', 0);

            return;
        }
        $this->fail('Offline authorization must be required.');
    }

    public function test_audit_veto_rolls_back_password_and_forced_flag(): void
    {
        $admin = User::factory()->create(['status_aktif' => true, 'wajib_ganti_password' => false]);
        $hash = $admin->password;
        AuditLog::creating(static fn (): bool => false);
        try {
            app(RecoverAdmin::class)->handle($admin->username, 'SYNTHETIC-APPROVAL-01', true);
        } catch (PasswordChangeFailure $failure) {
            $this->assertFalse($failure->mayHaveCommitted);
            $this->assertNull($failure->getPrevious());
            $this->assertTrue(hash_equals($hash, $admin->fresh()->password));
            $this->assertFalse($admin->fresh()->wajib_ganti_password);
            $this->assertDatabaseCount('audit_logs', 0);

            return;
        }
        $this->fail('Audit veto must abort recovery.');
    }

    public function test_invalid_targets_and_references_are_rejected_without_audit(): void
    {
        $admin = User::factory()->create(['status_aktif' => true]);
        $inactive = User::factory()->create(['status_aktif' => false]);
        $kader = User::factory()->forKader()->create(['status_aktif' => true]);
        foreach ([[$admin->username, ''], [$inactive->username, 'SYNTHETIC-01'], [$kader->username, 'SYNTHETIC-01'], ['missing_admin', 'SYNTHETIC-01']] as [$username, $reference]) {
            try {
                app(RecoverAdmin::class)->handle($username, $reference, true);
            } catch (\DomainException) {
                $this->assertDatabaseCount('audit_logs', 0);

                continue;
            }
            $this->fail('Recovery must reject invalid target or approval reference.');
        }
    }

    public function test_old_sessions_are_denied_even_when_storage_cleanup_fails_and_other_admin_is_unaffected(): void
    {
        config(['session.driver' => 'database', 'session.connection' => null]);
        $admin = User::factory()->create(['status_aktif' => true, 'wajib_ganti_password' => false]);
        $other = User::factory()->create(['status_aktif' => true, 'wajib_ganti_password' => false]);
        $oldSession = $this->device($admin);
        $otherSession = $this->device($other);
        $this->assertTrue($this->app['auth']->guard('web')->guest());
        config(['session.connection' => 'synthetic_unavailable_storage']);
        app(RecoverAdmin::class)->handle($admin->username, 'SYNTHETIC-01', true);
        $this->assertTrue(DB::table('sessions')->where('id', $oldSession)->exists());
        config(['session.connection' => null]);
        $this->requestDevice($oldSession, '/admin')->assertUnauthorized();
        $this->requestDevice($oldSession, '/admin/ubah-password')->assertUnauthorized();
        $this->requestDevice($otherSession, '/admin')->assertOk();
        $freshSession = $this->device($admin->fresh());
        $this->requestDevice($freshSession, '/admin')->assertRedirect(route('filament.admin.pages.ubah-password'));
        $this->requestDevice($freshSession, '/admin/ubah-password')->assertOk();
    }

    public function test_command_rejects_noninteractive_execution(): void
    {
        $this->artisan('balai:recover-admin', ['username' => 'synthetic_admin', '--no-interaction' => true])->assertFailed();
        $this->assertDatabaseCount('audit_logs', 0);
    }

    private function device(User $user): string
    {
        $guard = $this->app['auth']->guard('web');
        $guard->setUser($user);
        $store = new Store('recovery_device', new DatabaseSessionHandler(DB::connection(), 'sessions', 120, $this->app), serialization: 'json');
        $store->start();
        $store->put(['auth_activity_web' => now()->getTimestamp(), $guard->getName() => $user->id, 'password_hash_web' => $guard->hashPasswordForCookie($user->password)]);
        $store->save();
        $guard->forgetUser();

        return $store->getId();
    }

    private function requestDevice(string $id, string $path): TestResponse
    {
        $this->app['auth']->forgetGuards();
        $this->app->forgetInstance('auth.driver');
        $this->app['session']->forgetDrivers();
        $this->app->forgetInstance('session.store');
        $this->withCredentials();
        $this->withCookie(config('session.cookie'), $id);

        return $this->getJson($path);
    }

    public function test_offline_confirmation_cannot_be_skipped_in_interactive_command(): void
    {
        $admin = User::factory()->create(['status_aktif' => true]);
        $hash = $admin->password;
        $terminal = \Mockery::mock(ProvisioningTerminal::class);
        $terminal->shouldReceive('isInteractive')->once()->andReturn(true);
        $terminal->shouldNotReceive('present');
        $this->app->instance(ProvisioningTerminal::class, $terminal);
        $this->artisan('balai:recover-admin', ['username' => $admin->username])
            ->expectsConfirmation('Pulihkan Admin ini pada target ini?', 'yes')
            ->expectsQuestion('Rujukan persetujuan tertulis offline (ID dokumen, bukan nama atau password)', 'SYNTHETIC-01')
            ->expectsConfirmation('Persetujuan tertulis Pimpinan Balai untuk Admin dan target ini sudah diperiksa?', 'no')->assertFailed();
        $this->assertTrue(hash_equals($hash, $admin->fresh()->password));
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_interactive_handoff_occurs_only_after_audit_and_account_commit(): void
    {
        $admin = User::factory()->create(['status_aktif' => true]);
        $terminal = \Mockery::mock(ProvisioningTerminal::class);
        $terminal->shouldReceive('isInteractive')->once()->andReturn(true);
        $terminal->shouldReceive('present')->once()->withArgs(function (InitialAdminCredentials $credentials) use ($admin): bool {
            $this->assertSame(0, DB::connection()->transactionLevel());
            $this->assertDatabaseCount('audit_logs', 1);

            return Hash::check($credentials->consumeTemporaryPassword(), $admin->fresh()->password);
        });
        $this->app->instance(ProvisioningTerminal::class, $terminal);
        $this->artisan('balai:recover-admin', ['username' => $admin->username])
            ->expectsConfirmation('Pulihkan Admin ini pada target ini?', 'yes')
            ->expectsQuestion('Rujukan persetujuan tertulis offline (ID dokumen, bukan nama atau password)', 'SYNTHETIC-01')
            ->expectsConfirmation('Persetujuan tertulis Pimpinan Balai untuk Admin dan target ini sudah diperiksa?', 'yes')->assertSuccessful();
    }

    public function test_audit_failure_preserves_old_sessions_and_login(): void
    {
        config(['session.driver' => 'database']);
        $admin = User::factory()->create(['status_aktif' => true, 'wajib_ganti_password' => false]);
        $id = $this->device($admin);
        AuditLog::creating(static fn (): bool => false);
        try {
            app(RecoverAdmin::class)->handle($admin->username, 'SYNTHETIC-01', true);
            $this->fail('Audit veto must reject recovery.');
        } catch (PasswordChangeFailure) {
            $this->assertTrue(DB::table('sessions')->where('id', $id)->exists());
        }
        $this->requestDevice($id, '/admin')->assertOk();
    }

    /** @return array<string, array{string, string}> */
    public static function protectedPages(): array
    {
        return ['dashboard' => ['/admin', 'dashboard'], 'password' => ['/admin/ubah-password', 'changepassword']];
    }

    #[DataProvider('protectedPages')]
    public function test_stale_livewire_request_is_rejected_after_recovery(string $path, string $component): void
    {
        config(['session.driver' => 'database']);
        $admin = User::factory()->create(['status_aktif' => true, 'wajib_ganti_password' => false]);
        $id = $this->device($admin);
        $response = $this->requestDevice($id, $path)->assertOk();
        preg_match_all('/wire:snapshot="([^"]+)"/', $response->getContent(), $matches);
        $snapshot = null;
        foreach ($matches[1] as $encoded) {
            $candidate = html_entity_decode($encoded, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $data = json_decode($candidate, true, flags: JSON_THROW_ON_ERROR);
            if (str_ends_with(preg_replace('/[^a-z]/', '', strtolower($data['memo']['name'])), $component)) {
                $snapshot = $candidate;
                break;
            }
        }
        $this->assertTrue(is_string($snapshot));
        $this->app['auth']->forgetGuards();
        $this->app->forgetInstance('auth.driver');
        $this->app['session']->forgetDrivers();
        $this->app->forgetInstance('session.store');
        $this->assertTrue($this->app['auth']->guard('web')->guest());
        config(['session.connection' => 'synthetic_unavailable_storage']);
        app(RecoverAdmin::class)->handle($admin->username, 'SYNTHETIC-01', true);
        config(['session.connection' => null]);
        $this->assertTrue(DB::table('sessions')->where('id', $id)->exists());
        $this->withCookie(config('session.cookie'), $id);
        $this->postJson(Livewire::getUpdateUri(), ['components' => [[
            'snapshot' => $snapshot, 'updates' => [], 'calls' => [['method' => '$refresh', 'params' => []]],
        ]]], ['X-Livewire' => 'true'])->assertUnauthorized();
    }

    public function test_old_password_login_fails_and_temporary_login_requires_change(): void
    {
        config(['session.driver' => 'database']);
        $old = Str::random(32);
        $admin = User::factory()->create(['status_aktif' => true, 'wajib_ganti_password' => false, 'password' => Hash::make($old)]);
        $credentials = app(RecoverAdmin::class)->handle($admin->username, 'SYNTHETIC-01', true);
        $temporary = $credentials->consumeTemporaryPassword();
        $this->loginAttempt($admin->username, $old);
        $this->assertTrue(auth('web')->guest());
        $this->loginAttempt($admin->username, $temporary);
        $this->assertSame($admin->id, auth('web')->id());
        $this->withCookie(config('session.cookie'), $this->app['session.store']->getId());
        $this->get('/admin')->assertRedirect(route('filament.admin.pages.ubah-password'));
        $this->get('/admin/ubah-password')->assertOk();
    }

    private function loginAttempt(string $username, string $password): void
    {
        $this->app['auth']->forgetGuards();
        $this->app->forgetInstance('auth.driver');
        $this->app['session']->forgetDrivers();
        $this->app->forgetInstance('session.store');
        $this->defaultCookies = [];
        $response = $this->get('/admin/login')->assertOk();
        $this->withCookie(config('session.cookie'), $this->app['session.store']->getId());
        preg_match_all('/wire:snapshot="([^"]+)"/', $response->getContent(), $matches);
        $snapshot = null;
        foreach ($matches[1] as $encoded) {
            $candidate = html_entity_decode($encoded, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $data = json_decode($candidate, true, flags: JSON_THROW_ON_ERROR);
            if (str_ends_with(strtolower($data['memo']['name']), 'login')) {
                $snapshot = $candidate;
                break;
            }
        }
        $this->assertTrue(is_string($snapshot));
        $result = $this->postJson(Livewire::getUpdateUri(), ['components' => [[
            'snapshot' => $snapshot, 'updates' => ['data.username' => $username, 'data.password' => $password],
            'calls' => [['method' => 'authenticate', 'params' => []]],
        ]]], ['X-Livewire' => 'true'])->assertOk();
        $this->assertFalse(str_contains($result->getContent(), $password));
    }

    public function test_service_rejects_web_execution_and_authenticated_principal(): void
    {
        $admin = User::factory()->create(['status_aktif' => true]);
        $hash = $admin->password;
        $web = \Mockery::mock(Application::class);
        $web->shouldReceive('runningInConsole')->once()->andReturn(false);
        $action = new RecoverAdmin($this->app['auth'], $this->app['db'], $this->app['config'], $web);
        try {
            $action->handle($admin->username, 'SYNTHETIC-01', true);
            $this->fail('Web execution must be rejected.');
        } catch (\DomainException) {
            $this->assertTrue(hash_equals($hash, $admin->fresh()->password));
        }
        $this->actingAs($admin);
        $this->expectException(\DomainException::class);
        app(RecoverAdmin::class)->handle($admin->username, 'SYNTHETIC-01', true);
    }

    public function test_document_reference_with_slashes_is_preserved_exactly(): void
    {
        $admin = User::factory()->create(['status_aktif' => true]);
        app(RecoverAdmin::class)->handle($admin->username, '001/BA/2026', true);
        $this->assertTrue(str_contains(AuditLog::sole()->alasan, '001/BA/2026'));
    }

    public function test_reference_that_would_be_redacted_is_rejected_before_mutation(): void
    {
        $admin = User::factory()->create(['status_aktif' => true]);
        $hash = $admin->password;
        try {
            app(RecoverAdmin::class)->handle($admin->username, 'REF-123456', true);
        } catch (\DomainException) {
            $this->assertTrue(hash_equals($hash, $admin->fresh()->password));
            $this->assertDatabaseCount('audit_logs', 0);

            return;
        }
        $this->fail('A reference must not silently lose audit traceability.');
    }

    public function test_failed_handoff_reports_committed_recovery_without_revealing_credentials(): void
    {
        $admin = User::factory()->create(['status_aktif' => true, 'wajib_ganti_password' => false]);
        $terminal = \Mockery::mock(ProvisioningTerminal::class);
        $terminal->shouldReceive('isInteractive')->once()->andReturn(true);
        $terminal->shouldReceive('present')->once()->andThrow(new \RuntimeException('synthetic_handoff_failure'));
        $this->app->instance(ProvisioningTerminal::class, $terminal);
        $this->artisan('balai:recover-admin', ['username' => $admin->username])
            ->expectsConfirmation('Pulihkan Admin ini pada target ini?', 'yes')
            ->expectsQuestion('Rujukan persetujuan tertulis offline (ID dokumen, bukan nama atau password)', 'SYNTHETIC-01')
            ->expectsConfirmation('Persetujuan tertulis Pimpinan Balai untuk Admin dan target ini sudah diperiksa?', 'yes')
            ->expectsOutput('Akun mungkin sudah tersimpan; penyerahan credential belum selesai. Gunakan prosedur pemulihan resmi.')
            ->assertFailed();
        $this->assertTrue($admin->fresh()->wajib_ganti_password);
        $this->assertDatabaseCount('audit_logs', 1);
    }

    public function test_logging_failure_after_commit_is_not_reported_as_rollback(): void
    {
        config(['session.driver' => 'database', 'session.connection' => null]);
        $this->assertTrue($this->app['auth']->guard('web')->guest());
        config(['session.connection' => 'synthetic_unavailable_storage']);
        $admin = User::factory()->create(['status_aktif' => true, 'wajib_ganti_password' => false]);
        $hash = $admin->password;
        Log::shouldReceive('warning')->once()->andThrow(new \RuntimeException('synthetic_logger_failure'));
        try {
            app(RecoverAdmin::class)->handle($admin->username, 'SYNTHETIC-01', true);
        } catch (PasswordChangeFailure $failure) {
            $this->assertTrue($failure->mayHaveCommitted);
            $this->assertNull($failure->getPrevious());
            $this->assertFalse(hash_equals($hash, $admin->fresh()->password));
            $this->assertDatabaseCount('audit_logs', 1);

            return;
        }
        $this->fail('Postcommit failure must identify that recovery has committed.');
    }
}
