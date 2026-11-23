<?php

namespace Tests\Feature;

use App\Filament\Admin\Resources\Registers\BklRegisterResource;
use App\Filament\Admin\Resources\Registers\BkrRegisterResource;
use App\Filament\Admin\Resources\Registers\Pages\ListRegisters;
use App\Filament\Admin\Resources\Registers\PikrRegisterResource;
use App\Filament\Admin\Resources\Registers\RegisterResource;
use App\Filament\Admin\Resources\Registers\UppkaRegisterResource;
use App\Filament\Admin\Widgets\ActiveTerritoryAssignments;
use App\Filament\Admin\Widgets\AdminStatistics;
use App\Filament\Admin\Widgets\GroupChart;
use App\Filament\Admin\Widgets\LatestGroups;
use App\Filament\Admin\Widgets\LatestKaders;
use App\Models\Kader;
use App\Models\KeanggotaanPoktan;
use App\Models\KelompokKegiatan;
use App\Models\PenugasanKaderWilayah;
use App\Models\Plkb;
use App\Models\User;
use App\PoktanService;
use App\SessionOnlyGuard;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class AdminRegisterDashboardTest extends TestCase
{
    use DatabaseTruncation;

    protected function beforeTruncatingDatabase(): void
    {
        $this->assertSame('db_sikad_balai_testing', DB::selectOne('SELECT DATABASE() AS name')->name);
    }

    public function test_admin_master_data_groups_kader_links_in_order(): void
    {
        config(['balai.kader_panel_enabled' => true]);

        $user = User::factory()->create(['status_aktif' => true, 'wajib_ganti_password' => false]);
        $stamp = auth()->guard('web')->hashPasswordForCookie($user->getAuthPassword());
        $this->actingAs($user, 'web')->withSession([
            'auth_activity_web' => now()->getTimestamp(),
            'password_hash_web' => $stamp,
        ]);

        $this->get(route('filament.admin.resources.kaders.index'))
            ->assertOk()
            ->assertSeeInOrder(['Master Data', 'Data Wilayah', 'PLKB', 'Penugasan PLKB', 'sikad-kader-navigation', '<details', 'Data Kader', 'Kader Poktan', 'Kader PPKBD/Sub-PPKBD', '</details>', 'Manajemen Akun'], false)
            ->assertSee(route('filament.admin.resources.keanggotaan-poktans.index'))
            ->assertSee(route('filament.admin.resources.penugasan-kader-wilayahs.index'))
            ->assertSeeInOrder(['Kartu Pendaftaran', 'BKB', 'BKR', 'BKL', 'UPPKA', 'PIK-R', '</details>', 'Register', 'BKB', 'BKR', 'BKL', 'UPPKA', 'PIK-R', '</details>'], false)
            ->assertSee(route('filament.admin.resources.kelompok-kegiatans.index'))
            ->assertSee(route('filament.admin.resources.registers.index'))
            ->assertSee('Tambah Kader');
    }

    public function test_register_filters_and_read_only(): void
    {
        $this->actingAs(User::factory()->create(['status_aktif' => true, 'wajib_ganti_password' => false]));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $active = KeanggotaanPoktan::factory()->for(KelompokKegiatan::factory()->state(['jenis_kelompok' => 'BKB']), 'kelompokKegiatan')->create();
        $ended = KeanggotaanPoktan::factory()->for(KelompokKegiatan::factory()->state(['jenis_kelompok' => 'BKB']), 'kelompokKegiatan')->ended()->create();
        $cancelled = KeanggotaanPoktan::factory()->for(KelompokKegiatan::factory()->state(['jenis_kelompok' => 'BKB']), 'kelompokKegiatan')->cancelled()->create();
        Livewire::test(ListRegisters::class)->assertCanSeeTableRecords([$active])->assertCanNotSeeTableRecords([$ended, $cancelled])
            ->filterTable('status', 'semua')->assertCanSeeTableRecords([$active, $ended])->assertCanNotSeeTableRecords([$cancelled])
            ->filterTable('status', 'berakhir')->assertCanSeeTableRecords([$ended])->assertCanNotSeeTableRecords([$active, $cancelled])
            ->resetTableFilters()->assertCanSeeTableRecords([$active])->assertCanNotSeeTableRecords([$ended, $cancelled])
            ->assertTableActionDoesNotExist('delete')->assertTableActionDoesNotExist('edit');
        $this->assertFalse(RegisterResource::canCreate());
        $this->assertFalse(RegisterResource::canEdit($active));
        $this->assertFalse(RegisterResource::canDelete($active));
    }

    public function test_kader_cannot_access_register_or_aggregates(): void
    {
        config(['balai.kader_panel_enabled' => true]);
        $this->actingAs(User::factory()->forKader()->create(['status_aktif' => true]));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->assertFalse(RegisterResource::canViewAny());
        $this->assertFalse(AdminStatistics::canView());
        Livewire::test(ListRegisters::class)->assertForbidden();
        $user = auth()->user();
        $this->withSession([SessionOnlyGuard::ACTIVITY_KEY => now()->getTimestamp(), 'password_hash_web' => auth()->guard('web')->hashPasswordForCookie($user->password)]);
        $this->get(RegisterResource::getUrl())->assertForbidden();
        $this->get('/admin')->assertForbidden();
    }

    public function test_dashboard_values_chart_and_widget_access(): void
    {
        $this->actingAs(User::factory()->create(['status_aktif' => true, 'wajib_ganti_password' => false]));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $group = KelompokKegiatan::factory()->create(['jenis_kelompok' => 'BKB', 'status_aktif' => true]);
        KelompokKegiatan::factory()->create(['jenis_kelompok' => 'BKB', 'status_aktif' => false]);
        Plkb::factory()->create(['status_aktif' => true]);
        Plkb::factory()->create(['status_aktif' => false]);
        PenugasanKaderWilayah::factory()->create();
        PenugasanKaderWilayah::factory()->subPpkbd()->create();
        PenugasanKaderWilayah::factory()->ended()->create();
        PenugasanKaderWilayah::factory()->cancelled()->create();
        User::factory()->forKader()->create(['status_aktif' => true]);
        User::factory()->forKader()->create(['status_aktif' => false]);
        $widget = Livewire::test(AdminStatistics::class);
        $stats = (new \ReflectionMethod(AdminStatistics::class, 'getStats'))->invoke($widget->instance());
        $this->assertSame([6, 1, 1, 1], array_map(fn ($stat) => $stat->getValue(), $stats));
        $assignments = Livewire::test(ActiveTerritoryAssignments::class);
        $assignmentStats = (new \ReflectionMethod($assignments->instance(), 'getStats'))->invoke($assignments->instance());
        $this->assertSame([1, 1], array_map(fn ($stat) => $stat->getValue(), $assignmentStats));
        $chart = Livewire::test(GroupChart::class);
        $data = (new \ReflectionMethod($chart->instance(), 'getData'))->invoke($chart->instance());
        $this->assertSame([1, 0, 0, 0, 0], $data['datasets'][0]['data']);
        Livewire::test(LatestGroups::class)->assertCanSeeTableRecords([$group]);
        config(['balai.kader_panel_enabled' => true]);
        foreach ([AdminStatistics::class, GroupChart::class, LatestGroups::class, LatestKaders::class, ActiveTerritoryAssignments::class] as $class) {
            $this->actingAs(User::factory()->forKader()->create(['status_aktif' => true]));
            Livewire::test($class)->assertForbidden();
        }
    }

    public function test_register_orders_masks_and_isolates_kind_without_mutation(): void
    {
        $user = User::factory()->create(['status_aktif' => true, 'wajib_ganti_password' => false]);
        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $z = KeanggotaanPoktan::factory()->for(KelompokKegiatan::factory()->state(['jenis_kelompok' => 'BKB']), 'kelompokKegiatan')->create(['kader_id' => Kader::factory()->create(['nama_lengkap' => 'Zeta'])->id]);
        $a = KeanggotaanPoktan::factory()->for(KelompokKegiatan::factory()->state(['jenis_kelompok' => 'BKB']), 'kelompokKegiatan')->create(['kader_id' => Kader::factory()->create(['nama_lengkap' => 'Alpha'])->id, 'tanggal_mulai' => '2025-11-03']);
        $page = Livewire::test(ListRegisters::class)->assertCanSeeTableRecords([$a, $z], inOrder: true)
            ->assertSee('3 November 2025')->assertSee('—')->assertDontSee($a->kader->nik);
        $sameName = KeanggotaanPoktan::factory()->ended()->create(['kader_id' => $a->kader_id, 'kelompok_kegiatan_id' => $a->kelompok_kegiatan_id, 'tanggal_mulai' => '2024-01-01', 'tanggal_berakhir' => '2024-01-02']);
        $page->filterTable('status', 'semua')->assertCanSeeTableRecords([$a, $sameName, $z], inOrder: true)
            ->assertTableColumnStateSet('kelompokKegiatan.desaKelurahan.nama', $a->kelompokKegiatan->desaKelurahan->nama, $a)
            ->assertTableColumnStateSet('nik_tersamar', substr($a->kader->nik, 0, 6).'******'.substr($a->kader->nik, -4), $a);
        $other = KeanggotaanPoktan::factory()->for(KelompokKegiatan::factory()->state(['jenis_kelompok' => 'BKL']), 'kelompokKegiatan')->create();
        $page->assertCanNotSeeTableRecords([$other]);
        $this->assertSame(4, KeanggotaanPoktan::count());
        $this->withSession([SessionOnlyGuard::ACTIVITY_KEY => now()->getTimestamp(), 'password_hash_web' => auth()->guard('web')->hashPasswordForCookie($user->password)]);
        $this->get(RegisterResource::getUrl())->assertOk();
        $this->get('/admin')->assertOk()->assertSee('Total Kader');
        $this->get(RegisterResource::getUrl().'/create')->assertNotFound();
        $this->get(RegisterResource::getUrl().'/'.$a->id.'/edit')->assertNotFound();
    }

    public function test_all_five_submenus_keep_history_of_inactive_groups_and_isolate_kind(): void
    {
        $this->actingAs(User::factory()->create(['status_aktif' => true, 'wajib_ganti_password' => false]));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $records = [];
        foreach (PoktanService::KINDS as $kind) {
            $records[$kind] = KeanggotaanPoktan::factory()->ended()->for(KelompokKegiatan::factory()->state(['jenis_kelompok' => $kind, 'status_aktif' => false]), 'kelompokKegiatan')->create();
        }
        foreach (['BKB' => RegisterResource::class, 'BKL' => BklRegisterResource::class, 'BKR' => BkrRegisterResource::class, 'UPPKA' => UppkaRegisterResource::class, 'PIK-R' => PikrRegisterResource::class] as $kind => $resource) {
            Livewire::test($resource::getPages()['index']->getPage())->filterTable('status', 'semua')->assertCanSeeTableRecords([$records[$kind]])->assertCanNotSeeTableRecords(array_values(array_diff_key($records, [$kind => true])));
        }
    }
}
