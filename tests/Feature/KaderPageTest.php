<?php

namespace Tests\Feature;

use App\Filament\Admin\Resources\Kaders\Pages\CreateKader;
use App\Filament\Admin\Resources\Kaders\Pages\EditKader;
use App\Filament\Admin\Resources\Kaders\Pages\ListKaders;
use App\Filament\Admin\Resources\PenugasanKaderWilayahs\Pages\CreatePenugasanKaderWilayah;
use App\Filament\Admin\Resources\PenugasanKaderWilayahs\Pages\ListPenugasanKaderWilayahs;
use App\KaderService;
use App\Models\AuditLog;
use App\Models\DesaKelurahan;
use App\Models\Kader;
use App\Models\Kecamatan;
use App\Models\PenugasanKaderWilayah;
use App\Models\Rw;
use App\Models\User;
use App\SessionOnlyGuard;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class KaderPageTest extends TestCase
{
    use DatabaseTruncation;

    protected function setUp(): void
    {
        parent::setUp();
        config(['audit.hmac_key' => 'base64:'.base64_encode(str_repeat('s', 32)), 'audit.key_version' => 'synthetic-v1']);
    }

    protected function beforeTruncatingDatabase(): void
    {
        $this->assertTrue($this->app->environment('testing'));
        $this->assertSame('db_sikad_balai_testing', DB::selectOne('SELECT DATABASE() AS name')->name);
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

    private function signIn(): DesaKelurahan
    {
        $user = User::factory()->create(['status_aktif' => true, 'wajib_ganti_password' => false]);
        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->withSession([SessionOnlyGuard::ACTIVITY_KEY => now()->getTimestamp(), 'password_hash_web' => auth()->guard('web')->hashPasswordForCookie($user->password)]);
        $village = DesaKelurahan::factory()->inBatiBati()->create();
        config(['balai.kecamatan_kode' => $village->kecamatan_kode]);

        return $village;
    }

    public function test_full_page_identity_assignment_end_cancel_and_history(): void
    {
        $village = $this->signIn();
        $this->get('/admin/kaders/create')->assertOk()->assertSee('Tambah Kader')->assertSee('Simpan dan tambah lagi')->assertDontSee('Create Kader');
        $data = array_replace(array_fill_keys(array_keys(KaderService::rules()), null), Kader::factory()->for($village, 'desaKelurahanDomisili')->raw());
        unset($data['provinsi_domisili_kode'], $data['kabupaten_kota_domisili_kode'], $data['kecamatan_domisili_kode']);
        Livewire::test(CreateKader::class)->fillForm($data)
            ->assertSee($village->kecamatan->nama)->call('create')->assertHasNoFormErrors();
        $identity = Kader::sole();
        $this->assertSame($village->kecamatan_kode, $identity->kecamatan_domisili_kode);
        $this->assertSame($village->kecamatan->kabupaten_kota_kode, $identity->kabupaten_kota_domisili_kode);
        $this->assertSame($village->kecamatan->kabupatenKota->provinsi_kode, $identity->provinsi_domisili_kode);
        Livewire::test(EditKader::class, ['record' => $identity->id])->fillForm(['nama_lengkap' => 'Petugas Sintetis Ubah'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('Petugas Sintetis Ubah', $identity->fresh()->nama_lengkap);
        Livewire::test(ListKaders::class)->assertCanSeeTableRecords([$identity])->assertDontSee($identity->nik);
        Livewire::test(CreatePenugasanKaderWilayah::class)->fillForm(['jenis_penugasan' => 'PPKBD', 'kader_id' => $identity->id, 'desa_kelurahan_kode' => $village->kode, 'tanggal_mulai' => '2025-01-01', 'alasan' => 'Riwayat'])->call('create')->assertHasNoFormErrors();
        $assignment = PenugasanKaderWilayah::sole();
        Livewire::test(ListPenugasanKaderWilayahs::class)->callAction(TestAction::make('end')->table($assignment), ['tanggal_berakhir' => '2025-01-31', 'alasan_berakhir' => 'Selesai'])->assertHasNoActionErrors();
        $this->assertSame('2025-01-31', $assignment->fresh()->tanggal_berakhir->toDateString());
        Livewire::test(ListPenugasanKaderWilayahs::class)->assertSee('31 Januari 2025');
        Livewire::test(ListPenugasanKaderWilayahs::class)->callAction(TestAction::make('cancel')->table($assignment), ['alasan_pembatalan' => 'Entri salah'])->assertHasNoActionErrors();
        $this->assertNotNull($assignment->fresh()->dibatalkan_at);
        Livewire::test(ListPenugasanKaderWilayahs::class)->assertSee('Dibatalkan')->assertCanSeeTableRecords([$assignment]);
    }

    public function test_domicile_requires_a_local_village_for_new_or_changed_addresses(): void
    {
        $localVillage = $this->signIn();
        $outsideDistrict = Kecamatan::factory()
            ->for($localVillage->kecamatan->kabupatenKota)
            ->create(['kode' => '63.01.06']);
        $oldVillage = DesaKelurahan::factory()->for($outsideDistrict)->create();
        $identity = Kader::factory()->for($oldVillage, 'desaKelurahanDomisili')->create();
        $data = Kader::factory()->for($localVillage, 'desaKelurahanDomisili')->raw();

        foreach ([$oldVillage->kode, 'tidak-terdaftar'] as $code) {
            Livewire::test(CreateKader::class)->fillForm(array_replace($data, ['desa_kelurahan_domisili_kode' => $code]))
                ->call('create')->assertHasFormErrors(['desa_kelurahan_domisili_kode']);
        }
        $this->assertDatabaseCount('kader', 1);

        Livewire::test(EditKader::class, ['record' => $identity->id])->assertSee($oldVillage->kecamatan->nama)
            ->fillForm(['nama_lengkap' => 'Nama Baru'])->call('save')->assertHasNoFormErrors();
        $this->assertSame($oldVillage->kode, $identity->fresh()->desa_kelurahan_domisili_kode);

        Livewire::test(EditKader::class, ['record' => $identity->id])
            ->fillForm(['desa_kelurahan_domisili_kode' => $localVillage->kode])->call('save')->assertHasNoFormErrors();
        $this->assertSame($localVillage->kode, $identity->fresh()->desa_kelurahan_domisili_kode);
    }

    public function test_livewire_validation_and_role_denials(): void
    {
        $village = $this->signIn();
        Livewire::test(CreateKader::class)->fillForm(['nama_lengkap' => ''])->call('create')->assertHasFormErrors(['nik', 'nama_lengkap']);
        $identity = Kader::factory()->create();
        Livewire::test(CreatePenugasanKaderWilayah::class)->fillForm(['jenis_penugasan' => 'PPKBD', 'kader_id' => $identity->id, 'desa_kelurahan_kode' => $village->kode, 'tanggal_mulai' => '2099-01-01'])->call('create')->assertHasFormErrors(['tanggal_mulai']);
        $this->assertDatabaseCount('penugasan_kader_wilayah', 0);
        $kader = User::factory()->create(['role' => 'kader', 'kader_id' => Kader::factory(), 'status_aktif' => true, 'wajib_ganti_password' => false]);
        config(['balai.kader_panel_enabled' => true]);
        $this->actingAs($kader);
        $this->withSession(['password_hash_web' => auth()->guard('web')->hashPasswordForCookie($kader->password)]);
        $this->get('/admin/kaders')->assertForbidden();
        Livewire::test(CreateKader::class)->assertForbidden();
        Livewire::test(CreatePenugasanKaderWilayah::class)->assertForbidden();
    }

    public function test_replacement_transfer_correction_and_same_date_feedback_through_livewire(): void
    {
        $village = $this->signIn();
        $first = Kader::factory()->create();
        $second = Kader::factory()->create();
        $old = PenugasanKaderWilayah::factory()->create(['kader_id' => $first->id, 'desa_kelurahan_kode' => $village->kode]);
        Livewire::test(ListPenugasanKaderWilayahs::class)->callAction(TestAction::make('replace')->table($old), ['kader_id' => $second->id, 'tanggal_mulai' => '2025-01-01', 'alasan' => 'Pergantian'])->assertHasActionErrors(['tanggal_mulai']);
        $this->assertNull($old->fresh()->tanggal_berakhir);
        Livewire::test(ListPenugasanKaderWilayahs::class)->callAction(TestAction::make('replace')->table($old), ['kader_id' => $second->id, 'tanggal_mulai' => '2025-02-01', 'alasan' => 'Pergantian'])->assertHasNoActionErrors()->assertNotified('Penugasan diperbarui');
        $this->assertSame('2025-01-31', $old->fresh()->tanggal_berakhir->toDateString());
        $next = PenugasanKaderWilayah::active()->sole();
        $rw = Rw::factory()->create(['desa_kelurahan_kode' => $village->kode]);
        Livewire::test(ListPenugasanKaderWilayahs::class)->callAction(TestAction::make('transfer')->table($next), ['jenis_penugasan' => 'SUB_PPKBD', 'rw_id' => $rw->id, 'tanggal_mulai' => '2025-03-01', 'alasan' => 'Pindah tugas'])->assertHasNoActionErrors();
        $last = PenugasanKaderWilayah::active()->sole();
        $this->assertSame($second->id, $last->kader_id);
        $this->assertSame($rw->id, $last->rw_id);
        $this->assertSame('2025-02-28', $next->fresh()->tanggal_berakhir->toDateString());
        Livewire::test(ListPenugasanKaderWilayahs::class)->callAction(TestAction::make('correct')->table($last), ['tanggal_mulai' => '2025-03-02', 'alasan' => 'Koreksi dokumen'])->assertHasNoActionErrors();
        $this->assertSame('2025-03-02', $last->fresh()->tanggal_mulai->toDateString());
        foreach (['update', 'delete', 'restore'] as $ability) {
            $this->assertFalse(Gate::allows($ability, $old));
        }
        $this->get('/admin/penugasan-kader-wilayahs/'.$old->id.'/edit')->assertNotFound();
    }

    public function test_a_mounted_admin_component_cannot_cancel_after_actor_changes_to_kader(): void
    {
        $village = $this->signIn();
        $record = PenugasanKaderWilayah::factory()->create(['desa_kelurahan_kode' => $village->kode]);
        $component = Livewire::test(ListPenugasanKaderWilayahs::class)->mountAction(TestAction::make('cancel')->table($record))->setActionData(['alasan_pembatalan' => 'Permintaan dipalsukan']);
        $this->actingAs(User::factory()->forKader()->create(['wajib_ganti_password' => false]));
        config(['balai.kader_panel_enabled' => true]);
        $component->call('callMountedAction')->assertForbidden();
        $this->assertNull($record->fresh()->dibatalkan_at);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_already_mounted_cancel_reports_a_concurrent_cancellation(): void
    {
        $village = $this->signIn();
        $record = PenugasanKaderWilayah::factory()->create(['desa_kelurahan_kode' => $village->kode]);
        $component = Livewire::test(ListPenugasanKaderWilayahs::class)->mountAction(TestAction::make('cancel')->table($record))->fillForm(['alasan_pembatalan' => 'Entri keliru']);
        app(KaderService::class)->cancel($record->id, 'Dibatalkan lebih dahulu');
        $component->callMountedAction()->assertNotified('Penugasan tidak dapat diperbarui');
        $this->assertSame('Dibatalkan lebih dahulu', $record->fresh()->alasan_pembatalan);
        $this->assertSame(1, AuditLog::count());
    }
}
