<?php

namespace Tests\Feature;

use App\Filament\Admin\Pages\DataWilayah;
use App\Filament\Admin\Resources\DesaKelurahans\Pages\ListDesaKelurahans;
use App\Filament\Admin\Resources\KabupatenKotas\Pages\ListKabupatenKotas;
use App\Filament\Admin\Resources\Kecamatans\Pages\ListKecamatans;
use App\Filament\Admin\Resources\Provinsis\Pages\ListProvinsis;
use App\Filament\Admin\Resources\Rts\Pages\CreateRt;
use App\Filament\Admin\Resources\Rts\Pages\EditRt;
use App\Filament\Admin\Resources\Rts\Pages\ListRts;
use App\Filament\Admin\Resources\Rws\Pages\CreateRw;
use App\Filament\Admin\Resources\Rws\Pages\EditRw;
use App\Filament\Admin\Resources\Rws\Pages\ListRws;
use App\Models\DesaKelurahan;
use App\Models\Kecamatan;
use App\Models\Rt;
use App\Models\Rw;
use App\Models\User;
use App\SessionOnlyGuard;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class LocalAreaPageTest extends TestCase
{
    use DatabaseTruncation;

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

    private function signIn(?DesaKelurahan $desa = null): DesaKelurahan
    {
        $user = User::factory()->create(['status_aktif' => true, 'wajib_ganti_password' => false]);
        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->withSession([SessionOnlyGuard::ACTIVITY_KEY => now()->getTimestamp(), 'password_hash_web' => auth()->guard('web')->hashPasswordForCookie($user->password)]);
        $desa ??= DesaKelurahan::factory()->create();
        config(['balai.kecamatan_kode' => $desa->kecamatan_kode]);

        return $desa;
    }

    public function test_admin_full_page_create_edit_duplicate_validation_and_delete(): void
    {
        $desa = $this->signIn();
        $this->get('/admin/rws/create')->assertOk()->assertSee('Tambah RW')->assertSee('Simpan dan tambah lagi');
        $wilayahUrl = DataWilayah::getUrl(['desa' => $desa->kode]);
        Livewire::test(CreateRw::class)->fillForm(['desa_kelurahan_kode' => $desa->kode, 'nomor_rw' => '001', 'status_aktif' => true])->call('create')->assertHasNoFormErrors()->assertRedirect($wilayahUrl);
        $rw = Rw::sole();
        $this->assertSame('001', $rw->nomor_rw);
        Livewire::test(CreateRw::class)->fillForm(['desa_kelurahan_kode' => $desa->kode, 'nomor_rw' => '1', 'status_aktif' => true])->call('create')->assertHasFormErrors(['nomor_rw']);
        Livewire::test(CreateRt::class)->fillForm(['rw_id' => $rw->id, 'nomor_rt' => '01', 'status_aktif' => true])->call('create')->assertHasNoFormErrors()->assertRedirect($wilayahUrl);
        $rt = Rt::sole();
        Livewire::test(EditRw::class, ['record' => $rw->id])->fillForm(['status_aktif' => false])->call('save')->assertHasNoFormErrors();
        $this->assertFalse($rw->fresh()->status_aktif);
        $this->assertTrue($rt->fresh()->status_aktif);
        Livewire::test(EditRt::class, ['record' => $rt->id])->callAction('delete')->assertRedirect();
        $this->assertModelMissing($rt);
    }

    public function test_used_parent_manipulation_is_rejected_by_livewire(): void
    {
        $desa = $this->signIn();
        $other = DesaKelurahan::factory()->for($desa->kecamatan, 'kecamatan')->create();
        $rw = Rw::factory()->for($desa, 'desaKelurahan')->create();
        Rt::factory()->for($rw, 'rw')->create();
        Livewire::test(EditRw::class, ['record' => $rw->id])->set('data.desa_kelurahan_kode', $other->kode)->call('save');
        $this->assertSame($desa->kode, $rw->fresh()->desa_kelurahan_kode);
        Livewire::test(EditRw::class, ['record' => $rw->id])->assertActionHidden('delete');
    }

    public function test_data_wilayah_picker_restores_switches_and_clears_the_selected_village(): void
    {
        $village = DesaKelurahan::factory()->inBatiBati()->create();
        $this->signIn($village);
        $otherVillage = DesaKelurahan::factory()->for($village->kecamatan)->create();
        $outsideDistrict = Kecamatan::factory()->for($village->kecamatan->kabupatenKota)->state(['kode' => '63.01.06']);
        $outsideVillage = DesaKelurahan::factory()->for($outsideDistrict)->create();
        $rw = Rw::factory()->for($village, 'desaKelurahan')->create(['nomor_rw' => '007']);
        Rw::factory()->for($otherVillage, 'desaKelurahan')->create(['nomor_rw' => '009']);
        $rt = Rt::factory()->for($rw)->create(['nomor_rt' => '03']);
        Rw::factory()->for($outsideVillage, 'desaKelurahan')->create(['nomor_rw' => '008']);

        Livewire::withQueryParams(['desa' => $village->kode])->test(DataWilayah::class)
            ->assertSee('Kabupaten/Kota')
            ->assertSee('63 - Kalimantan Selatan')
            ->assertSee('01 - Tanah Laut')
            ->assertSee('05 - Bati-Bati')
            ->assertSee('Cari...')
            ->assertDontSeeHtml('<select')
            ->assertDontSeeHtml('id="cari-desa"')
            ->assertSet('desa', $village->kode)
            ->assertSee('Kelola RW 007')
            ->assertSee('RT '.$rt->nomor_rt)
            ->assertDontSee('Kelola RW 009')
            ->set('desa', $otherVillage->kode)
            ->assertSee('Kelola RW 009')
            ->assertDontSee('Kelola RW 007')
            ->set('desa', null)
            ->assertDontSee('Tambah RW')
            ->set('desa', $outsideVillage->kode)
            ->assertDontSee('Tambah RW')
            ->assertDontSee('Kelola RW 008');
    }

    public function test_search_status_filter_pagination_and_national_read_only(): void
    {
        $desa = $this->signIn();
        $active = Rw::factory()->for($desa, 'desaKelurahan')->create(['nomor_rw' => '001', 'status_aktif' => true]);
        $inactive = Rw::factory()->for($desa, 'desaKelurahan')->create(['nomor_rw' => '002', 'status_aktif' => false]);
        Livewire::test(ListRws::class)->assertCanSeeTableRecords([$active, $inactive])->searchTable('001')->assertCanSeeTableRecords([$active])->assertCanNotSeeTableRecords([$inactive]);
        Livewire::test(ListRws::class)->filterTable('status_aktif', false)->assertCanSeeTableRecords([$inactive])->assertCanNotSeeTableRecords([$active])->assertTableBulkActionDoesNotExist('delete');
        Livewire::test(ListDesaKelurahans::class)->assertCanSeeTableRecords([$desa])->assertActionDoesNotExist('create')->assertTableActionDoesNotExist('edit')->assertTableActionDoesNotExist('delete');
        $this->get('/admin/desa-kelurahans/create')->assertNotFound();
    }

    public function test_rw_search_matches_village_and_stale_inactive_parent_is_rejected(): void
    {
        $desa = $this->signIn();
        $rw = Rw::factory()->for($desa, 'desaKelurahan')->create(['nomor_rw' => '007']);
        $page = Livewire::test(CreateRt::class);
        $page->assertFormFieldExists('rw_id', function (Select $field) use ($rw, $desa): bool {
            $results = $field->getSearchResults($desa->nama);
            $this->assertArrayHasKey($rw->id, $results);
            $this->assertStringContainsString($desa->nama, $results[$rw->id]);

            return true;
        });
        $page->fillForm(['rw_id' => $rw->id, 'nomor_rt' => '01', 'status_aktif' => true]);
        $rw->update(['status_aktif' => false]);
        $page->call('create')->assertHasFormErrors(['rw_id']);
        $this->assertDatabaseCount('rt', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_rw_pagination_is_stable_and_all_national_resources_are_read_only(): void
    {
        $desa = $this->signIn();
        $records = collect(range(1, 26))->map(fn (int $number): Rw => Rw::factory()->for($desa, 'desaKelurahan')->create(['nomor_rw' => str_pad((string) $number, 3, '0', STR_PAD_LEFT)]));
        Livewire::test(ListRws::class)->assertCanSeeTableRecords($records->take(25), inOrder: true)->assertCanNotSeeTableRecords($records->skip(25))
            ->call('gotoPage', 2)->assertCanSeeTableRecords($records->skip(25))->assertCanNotSeeTableRecords($records->take(25));
        foreach ([ListProvinsis::class, ListKabupatenKotas::class, ListKecamatans::class, ListDesaKelurahans::class] as $page) {
            Livewire::test($page)->assertSuccessful()->assertActionDoesNotExist('create')->assertTableActionDoesNotExist('edit')->assertTableActionDoesNotExist('delete')->assertTableBulkActionDoesNotExist('delete');
        }
    }

    public function test_guest_kader_disabled_and_forced_admin_cannot_access(): void
    {
        $this->get('/admin/rws')->assertRedirect(route('filament.admin.auth.login'));
        config(['balai.kader_panel_enabled' => true]);
        $kader = User::factory()->forKader()->create(['status_aktif' => true, 'wajib_ganti_password' => false]);
        $this->actingAs($kader);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        foreach ([ListRws::class, CreateRw::class, ListRts::class, CreateRt::class, ListDesaKelurahans::class] as $page) {
            Livewire::test($page)->assertForbidden();
        }
        $this->get('/admin/rws')->assertForbidden();
        $this->actingAs($kader);
        $this->get('/admin/rts/create')->assertForbidden();
        $this->assertDatabaseCount('rw', 0);
    }
}
