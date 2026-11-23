<?php

namespace Tests\Feature;

use App\Filament\Admin\Resources\KeanggotaanPoktans\Pages\CreateKeanggotaanPoktan;
use App\Filament\Admin\Resources\KeanggotaanPoktans\Pages\ListKeanggotaanPoktans;
use App\Filament\Admin\Resources\KelompokKegiatans\KelompokKegiatanResource;
use App\Filament\Admin\Resources\KelompokKegiatans\Pages\CreateKelompokKegiatan;
use App\Filament\Admin\Resources\KelompokKegiatans\Pages\EditKelompokKegiatan;
use App\Filament\Admin\Resources\KelompokKegiatans\Pages\ListKelompokKegiatans;
use App\Models\DesaKelurahan;
use App\Models\Kader;
use App\Models\KeanggotaanPoktan;
use App\Models\KelompokKegiatan;
use App\Models\User;
use App\PoktanService;
use App\SessionOnlyGuard;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class PoktanPageTest extends TestCase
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

    public function test_five_submenus_create_edit_isolate_kind_and_warn_on_similar_name(): void
    {
        $village = $this->signIn();
        foreach (PoktanService::KINDS as $kind) {
            $resource = $kind === 'BKB' ? KelompokKegiatanResource::class : 'App\\Filament\\Admin\\Resources\\KelompokKegiatans\\'.str_replace('-', '', ucfirst(strtolower($kind))).'Resource';
            $create = $resource::getPages()['create']->getPage();
            $list = $resource::getPages()['index']->getPage();
            $this->get($resource::getUrl('create'))->assertOk();
            $data = KelompokKegiatan::factory()->raw(['desa_kelurahan_kode' => $village->kode]);
            unset($data['jenis_kelompok']);
            Livewire::test($create)->fillForm($data)->call('create')->assertHasNoFormErrors();
            $record = KelompokKegiatan::where('kode_kelompok', $data['kode_kelompok'])->sole();
            $this->assertSame($kind, $record->jenis_kelompok);
            Livewire::test($list)->assertCanSeeTableRecords([$record])->assertCanNotSeeTableRecords(KelompokKegiatan::where('jenis_kelompok', '!=', $kind)->get());
        }
        $group = KelompokKegiatan::where('jenis_kelompok', 'BKB')->sole();
        Livewire::test(EditKelompokKegiatan::class, ['record' => $group->id])->fillForm(['kode_kelompok' => '000099', 'alasan' => 'Koreksi'])->call('save')->assertHasNoFormErrors();
        Livewire::test(CreateKelompokKegiatan::class)->fillForm(['nama_kelompok' => $group->nama_kelompok, 'desa_kelurahan_kode' => $village->kode])->assertSee('Nama serupa');
        $other = KelompokKegiatan::where('jenis_kelompok', 'BKR')->sole();
        $this->get(KelompokKegiatanResource::getUrl('edit', ['record' => $other]))->assertNotFound();
        Livewire::test(CreateKelompokKegiatan::class)
            ->fillForm(array_replace($data, ['kode_kelompok' => 'SINTETIS-SAMA-01', 'nama_kelompok' => $group->nama_kelompok]))
            ->assertSee('Nama serupa')
            ->call('create')
            ->assertHasNoFormErrors();
        $this->assertSame(2, KelompokKegiatan::where('jenis_kelompok', 'BKB')->where('nama_kelompok', $group->nama_kelompok)->count());
    }

    public function test_full_page_membership_transfer_correct_end_cancel_and_history_feedback(): void
    {
        $village = $this->signIn();
        $kader = Kader::factory()->create();
        $group = KelompokKegiatan::factory()->create(['desa_kelurahan_kode' => $village->kode]);
        $other = KelompokKegiatan::factory()->create(['desa_kelurahan_kode' => $village->kode]);
        Livewire::test(CreateKeanggotaanPoktan::class)->fillForm(['kader_id' => $kader->id, 'kelompok_kegiatan_id' => $group->id, 'tanggal_mulai' => '2025-01-01', 'alasan' => 'Riwayat'])->call('create')->assertHasNoFormErrors();
        $record = KeanggotaanPoktan::sole();
        Livewire::test(ListKeanggotaanPoktans::class)->callAction(TestAction::make('transfer')->table($record), ['kelompok_kegiatan_id' => $other->id, 'tanggal_mulai' => '2025-02-01', 'alasan' => 'Pindah'])->assertHasNoActionErrors()->assertNotified('Keanggotaan diperbarui');
        $new = KeanggotaanPoktan::active()->sole();
        Livewire::test(ListKeanggotaanPoktans::class)->callAction(TestAction::make('correct')->table($new), ['tanggal_mulai' => '2025-01-31', 'alasan' => 'Koreksi'])->assertHasActionErrors(['tanggal_mulai']);
        Livewire::test(ListKeanggotaanPoktans::class)->callAction(TestAction::make('end')->table($new), ['tanggal_berakhir' => '2025-02-28', 'alasan_berakhir' => 'Selesai'])->assertHasNoActionErrors();
        Livewire::test(ListKeanggotaanPoktans::class)->callAction(TestAction::make('cancel')->table($new), ['alasan_pembatalan' => 'Keliru'])->assertHasNoActionErrors();
        Livewire::test(ListKeanggotaanPoktans::class)->assertSee('Dibatalkan')->assertSee('1 Januari 2025')->assertDontSee($kader->nik);
        $this->assertNotNull($new->fresh()->dibatalkan_at);
    }

    public function test_kader_cannot_access_http_or_livewire_admin_pages(): void
    {
        $this->signIn();
        $this->actingAs(User::factory()->forKader()->create(['wajib_ganti_password' => false]));
        $this->get('/admin/kelompok-kegiatans')->assertForbidden();
        Livewire::test(ListKelompokKegiatans::class)->assertForbidden();
        Livewire::test(ListKeanggotaanPoktans::class)->assertForbidden();
    }

    public function test_forged_kind_is_ignored_and_stale_mounted_actions_recheck_authority_and_state(): void
    {
        $village = $this->signIn();
        $data = KelompokKegiatan::factory()->raw(['desa_kelurahan_kode' => $village->kode]);
        unset($data['jenis_kelompok']);
        Livewire::test(CreateKelompokKegiatan::class)->fillForm($data)->set('data.jenis_kelompok', 'BKR')->call('create')->assertHasNoFormErrors();
        $group = KelompokKegiatan::sole();
        $this->assertSame('BKB', $group->jenis_kelompok);
        $record = KeanggotaanPoktan::factory()->create(['kelompok_kegiatan_id' => $group->id]);
        $component = Livewire::test(ListKeanggotaanPoktans::class)->mountAction(TestAction::make('cancel')->table($record))->fillForm(['alasan_pembatalan' => 'Entri keliru']);
        app(PoktanService::class)->cancel($record->id, 'Dibatalkan dahulu');
        $component->callMountedAction()->assertNotified('Keanggotaan tidak dapat diperbarui');
        $this->assertSame('Dibatalkan dahulu', $record->fresh()->alasan_pembatalan);
        foreach (['update', 'delete', 'restore'] as $ability) {
            $this->assertFalse(Gate::allows($ability, $record));
        }
        $this->get('/admin/keanggotaan-poktans/'.$record->id.'/edit')->assertNotFound();
        $replacement = KeanggotaanPoktan::factory()->create(['kelompok_kegiatan_id' => $group->id]);
        $component = Livewire::test(ListKeanggotaanPoktans::class)->mountAction(TestAction::make('cancel')->table($replacement))->setActionData(['alasan_pembatalan' => 'Dipalsukan']);
        $this->actingAs(User::factory()->forKader()->create(['wajib_ganti_password' => false]));
        config(['balai.kader_panel_enabled' => true]);
        $component->call('callMountedAction')->assertForbidden();
        $this->assertNull($replacement->fresh()->dibatalkan_at);
    }
}
