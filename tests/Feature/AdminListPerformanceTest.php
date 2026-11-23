<?php

namespace Tests\Feature;

use App\Filament\Admin\Resources\AuditLogs\Pages\ListAuditLogs;
use App\Filament\Admin\Resources\Kaders\Pages\CreateKader;
use App\Filament\Admin\Resources\Kaders\Pages\ListKaders;
use App\Filament\Admin\Resources\KelompokKegiatans\Pages\ListKelompokKegiatans;
use App\Filament\Admin\Resources\Plkbs\Pages\ListPlkbs;
use App\Filament\Admin\Resources\Registers\Pages\ListRegisters;
use App\Models\AuditLog;
use App\Models\DesaKelurahan;
use App\Models\Kader;
use App\Models\KeanggotaanPoktan;
use App\Models\KelompokKegiatan;
use App\Models\Plkb;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class AdminListPerformanceTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertTrue($this->app->environment('testing'));
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('db_sikad_balai_testing', DB::selectOne('SELECT DATABASE() AS name')->name);
    }

    public function test_lists_paginate_at_the_k05_fixture_volume(): void
    {
        if (getenv('SIKAD_PROFILE_LISTS') !== '1') {
            $this->markTestSkipped('Opt-in MySQL list profile: SIKAD_PROFILE_LISTS=1.');
        }

        $this->actingAs(User::factory()->create(['status_aktif' => true, 'wajib_ganti_password' => false]));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $village = DesaKelurahan::factory()->create();
        $group = KelompokKegiatan::factory()->for($village, 'desaKelurahan')->create();
        $this->createKaders($village, $group, 1);
        Plkb::factory()->create();
        AuditLog::factory()->create();

        $this->profileLists('small', 1);
        $this->profileVillageSelect($village, 1);

        $this->createKaders($village, $group, 999);
        KelompokKegiatan::factory()->for($village, 'desaKelurahan')->count(199)->create();
        Plkb::factory()->count(49)->create();
        $audit = AuditLog::factory()->make()->getAttributes();
        foreach (array_chunk(array_fill(0, 9999, $audit), 500) as $rows) {
            DB::table('audit_logs')->insert($rows);
        }
        DesaKelurahan::factory()->for($village->kecamatan, 'kecamatan')->count(60)->create();
        DesaKelurahan::factory()->create();

        $this->profileLists('k05', 25);
        $this->profileVillageSelect($village, 50);
    }

    private function createKaders(DesaKelurahan $village, KelompokKegiatan $group, int $count): void
    {
        $kaders = Kader::factory()->count($count)->create([
            'desa_kelurahan_domisili_kode' => $village->kode,
            'kecamatan_domisili_kode' => $village->kecamatan_kode,
            'kabupaten_kota_domisili_kode' => $village->kecamatan->kabupaten_kota_kode,
            'provinsi_domisili_kode' => $village->kecamatan->kabupatenKota->provinsi_kode,
        ]);
        foreach ($kaders as $kader) {
            KeanggotaanPoktan::factory()->for($kader)->for($group, 'kelompokKegiatan')->create();
        }
    }

    private function profileLists(string $fixture, int $expectedPageSize): void
    {
        foreach ([ListKaders::class, ListPlkbs::class, ListKelompokKegiatans::class, ListRegisters::class, ListAuditLogs::class] as $pageClass) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            try {
                $page = Livewire::test($pageClass)->assertSuccessful();
                $this->assertCount($expectedPageSize, $page->instance()->getTableRecords());
                $queries = DB::getQueryLog();
                $repetitions = max(array_count_values(array_column($queries, 'query')));
                fwrite(STDOUT, sprintf("\n%s %s: %d rows, %d SQL queries, %d max repetitions, %d HTML bytes\n", $fixture, class_basename($pageClass), $expectedPageSize, count($queries), $repetitions, strlen($page->html())));
            } finally {
                DB::disableQueryLog();
                DB::flushQueryLog();
            }
            if ($fixture === 'k05') {
                $firstPage = $page->instance()->getTableRecords()->getCollection()->modelKeys();
                $page->call('gotoPage', 2)->assertSuccessful();
                $secondPage = $page->instance()->getTableRecords()->getCollection()->modelKeys();
                $this->assertCount($expectedPageSize, $secondPage);
                $this->assertSame([], array_intersect($firstPage, $secondPage));
            }
        }
    }

    private function profileVillageSelect(DesaKelurahan $village, int $expectedOptions): void
    {
        $form = Livewire::test(CreateKader::class)->fillForm([
            'kecamatan_domisili_kode' => $village->kecamatan_kode,
        ])->instance();
        $select = $form->getSchemaComponent('form.desa_kelurahan_domisili_kode');
        $this->assertInstanceOf(Select::class, $select);

        DB::flushQueryLog();
        DB::enableQueryLog();
        try {
            $options = $select->getSearchResultsForJs('DesaKelurahan Sintetis');
            $queryCount = count(DB::getQueryLog());
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
        $this->assertCount($expectedOptions, $options);
        $outsideOptions = array_filter($options, fn (array $option): bool => ! str_starts_with($option['value'], $village->kecamatan_kode.'.'));
        $this->assertSame([], $outsideOptions);
        fwrite(STDOUT, sprintf("\nVillage select: %d options, %d SQL queries, %d JSON bytes\n", count($options), $queryCount, strlen(json_encode($options, JSON_THROW_ON_ERROR))));
    }
}
