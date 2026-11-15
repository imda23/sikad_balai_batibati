<?php

namespace Tests\Feature;

use App\Filament\Admin\Resources\PenugasanPlkbs\Pages\CreatePenugasanPlkb;
use App\Filament\Admin\Resources\PenugasanPlkbs\Pages\ListPenugasanPlkbs;
use App\Filament\Admin\Resources\Plkbs\Pages\CreatePlkb;
use App\Filament\Admin\Resources\Plkbs\Pages\EditPlkb;
use App\Filament\Admin\Resources\Plkbs\Pages\ListPlkbs;
use App\Models\DesaKelurahan;
use App\Models\Kader;
use App\Models\PenugasanPlkb;
use App\Models\Plkb;
use App\Models\User;
use App\SessionOnlyGuard;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class PlkbPageTest extends TestCase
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
        $village = DesaKelurahan::factory()->create();
        config(['balai.kecamatan_kode' => $village->kecamatan_kode]);

        return $village;
    }

    public function test_full_page_identity_assignment_end_cancel_and_history(): void
    {
        $village = $this->signIn();
        $this->get('/admin/plkbs/create')->assertOk();
        $data = Plkb::factory()->raw();
        Livewire::test(CreatePlkb::class)->fillForm($data)->call('create')->assertHasNoFormErrors();
        $plkb = Plkb::sole();
        Livewire::test(EditPlkb::class, ['record' => $plkb->id])->fillForm(['nama_lengkap' => 'Petugas Sintetis Ubah'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('Petugas Sintetis Ubah', $plkb->fresh()->nama_lengkap);
        Livewire::test(ListPlkbs::class)->assertCanSeeTableRecords([$plkb])->assertDontSee($plkb->nik);
        Livewire::test(CreatePenugasanPlkb::class)->fillForm(['plkb_id' => $plkb->id, 'desa_kelurahan_kode' => $village->kode, 'tanggal_mulai' => '2025-01-01', 'alasan' => 'Riwayat'])->call('create')->assertHasNoFormErrors();
        $assignment = PenugasanPlkb::sole();
        Livewire::test(ListPenugasanPlkbs::class)->callAction(TestAction::make('end')->table($assignment), ['tanggal_berakhir' => '2025-01-31', 'alasan_berakhir' => 'Selesai'])->assertHasNoActionErrors();
        $this->assertSame('2025-01-31', $assignment->fresh()->tanggal_berakhir->toDateString());
        Livewire::test(ListPenugasanPlkbs::class)->assertSee('31 Januari 2025');
        Livewire::test(ListPenugasanPlkbs::class)->callAction(TestAction::make('cancel')->table($assignment), ['alasan_pembatalan' => 'Entri salah'])->assertHasNoActionErrors();
        $this->assertNotNull($assignment->fresh()->dibatalkan_at);
        Livewire::test(ListPenugasanPlkbs::class)->assertSee('Dibatalkan')->assertCanSeeTableRecords([$assignment]);
    }

    public function test_livewire_validation_and_role_denials(): void
    {
        $village = $this->signIn();
        Livewire::test(CreatePlkb::class)->fillForm(['nama_lengkap' => ''])->call('create')->assertHasFormErrors(['nik', 'nama_lengkap']);
        $plkb = Plkb::factory()->create();
        Livewire::test(CreatePenugasanPlkb::class)->fillForm(['plkb_id' => $plkb->id, 'desa_kelurahan_kode' => $village->kode, 'tanggal_mulai' => '2099-01-01'])->call('create')->assertHasFormErrors(['tanggal_mulai']);
        $this->assertDatabaseCount('penugasan_plkb', 0);
        $kader = User::factory()->create(['role' => 'kader', 'kader_id' => Kader::factory(), 'status_aktif' => true, 'wajib_ganti_password' => false]);
        config(['balai.kader_panel_enabled' => true]);
        $this->actingAs($kader);
        $this->withSession(['password_hash_web' => auth()->guard('web')->hashPasswordForCookie($kader->password)]);
        $this->get('/admin/plkbs')->assertForbidden();
        Livewire::test(CreatePlkb::class)->assertForbidden();
        Livewire::test(CreatePenugasanPlkb::class)->assertForbidden();
    }
}
