<?php

namespace Tests\Feature;

use App\Filament\Admin\Resources\AuditLogs\Pages\ListAuditLogs;
use App\Models\AuditLog;
use App\Models\User;
use App\SessionOnlyGuard;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class AuditLogPageTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertTrue($this->app->environment('testing'));
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('db_sikad_balai_testing', DB::selectOne('SELECT DATABASE() AS name')->name);
    }

    public function test_admin_can_read_audit_snapshots_with_stable_pagination(): void
    {
        $this->signIn();
        $records = AuditLog::factory()->count(26)->create(['created_at' => '2026-11-03 09:15:00']);
        $older = AuditLog::factory()->create(['created_at' => '2026-11-02 09:15:00']);

        $this->get('/admin/audit-logs')->assertOk()->assertSee('Audit Log');
        Livewire::test(ListAuditLogs::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords($records->reverse()->take(25), inOrder: true)
            ->assertCanNotSeeTableRecords($records->take(1))
            ->assertCanNotSeeTableRecords([$older])
            ->assertSee('3 November 2026 09:15:00')
            ->assertSee('system:synthetic')
            ->call('gotoPage', 2)
            ->assertCanSeeTableRecords($records->take(1))
            ->assertCanSeeTableRecords([$records->first(), $older], inOrder: true)
            ->assertCanNotSeeTableRecords($records->skip(1));
    }

    public function test_admin_can_combine_action_filter_and_metadata_search(): void
    {
        $this->signIn();
        $match = AuditLog::factory()->create(['aksi' => 'kader.updated', 'id_entitas' => 'fixture-101']);
        $otherAction = AuditLog::factory()->create(['aksi' => 'kader.created', 'id_entitas' => 'fixture-101']);
        $otherEntity = AuditLog::factory()->create(['aksi' => 'kader.updated', 'id_entitas' => 'fixture-202']);

        Livewire::test(ListAuditLogs::class)
            ->searchTable('Data Kader diperbarui')
            ->assertCanSeeTableRecords([$match, $otherEntity])
            ->assertCanNotSeeTableRecords([$otherAction])
            ->assertSee('Data Kader diperbarui')
            ->searchTable('fixture-101')
            ->assertCanSeeTableRecords([$match, $otherAction])
            ->assertCanNotSeeTableRecords([$otherEntity])
            ->filterTable('aksi', 'kader.updated')
            ->assertCanSeeTableRecords([$match])
            ->assertCanNotSeeTableRecords([$otherAction, $otherEntity]);
    }

    public function test_audit_list_displays_masked_reason_without_exposing_full_nik(): void
    {
        $this->signIn();
        $nik = '0000001234560001';
        $markup = '<b>Catatan sintetis</b>';
        AuditLog::factory()->create(['alasan' => 'Koreksi NIK '.$nik.' '.$markup]);

        Livewire::test(ListAuditLogs::class)
            ->assertSee('******0001')
            ->assertSee($markup)
            ->assertDontSee($markup, escape: false)
            ->assertDontSee($nik);
        $this->get('/admin/audit-logs')
            ->assertOk()
            ->assertSee('******0001')
            ->assertSee($markup)
            ->assertDontSee($markup, escape: false)
            ->assertDontSee($nik);
    }

    public function test_guest_and_kader_cannot_access_the_admin_audit_list(): void
    {
        $this->get('/admin/audit-logs')->assertRedirect(route('filament.admin.auth.login'));
        config(['balai.kader_panel_enabled' => true]);
        $kader = User::factory()->forKader()->create(['status_aktif' => true, 'wajib_ganti_password' => false]);
        $this->actingAs($kader);

        $this->get('/admin/audit-logs')->assertForbidden();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(ListAuditLogs::class)->assertForbidden();
        $this->get('/kader/audit-logs')->assertNotFound();
    }

    public function test_audit_list_has_no_mutation_actions_or_routes(): void
    {
        $this->signIn();
        $record = AuditLog::factory()->create();

        Livewire::test(ListAuditLogs::class)
            ->assertActionDoesNotExist('create')
            ->assertTableActionDoesNotExist('edit')
            ->assertTableActionDoesNotExist('delete')
            ->assertTableBulkActionDoesNotExist('delete');
        $this->get('/admin/audit-logs/create')->assertNotFound();
        $this->get('/admin/audit-logs/'.$record->id.'/edit')->assertNotFound();
        $this->assertDatabaseCount('audit_logs', 1);
    }

    public function test_empty_audit_list_is_readable_and_forced_change_still_applies(): void
    {
        $user = $this->signIn();
        $this->get('/admin/audit-logs')->assertOk()->assertSee('Belum ada Audit Log');
        DB::table('users')->where('id', $user->id)->update(['wajib_ganti_password' => true]);

        $this->get('/admin/audit-logs')->assertRedirect(route('filament.admin.pages.ubah-password'));
    }

    public function test_deactivated_admin_cannot_read_the_audit_list(): void
    {
        $user = $this->signIn();
        DB::table('users')->where('id', $user->id)->update(['status_aktif' => false]);

        Livewire::test(ListAuditLogs::class)->assertForbidden();
        $this->get('/admin/audit-logs')->assertForbidden();
    }

    private function signIn(): User
    {
        $user = User::factory()->create(['status_aktif' => true, 'wajib_ganti_password' => false]);
        $this->actingAs($user);
        config(['balai.admin_two_factor_enabled' => false]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->withSession([
            SessionOnlyGuard::ACTIVITY_KEY => now()->getTimestamp(),
            SessionOnlyGuard::VERSION_KEY => $user->session_version,
            'password_hash_web' => auth()->guard('web')->hashPasswordForCookie($user->password),
        ]);

        return $user;
    }
}
