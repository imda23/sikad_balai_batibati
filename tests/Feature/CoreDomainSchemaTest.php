<?php

namespace Tests\Feature;

use App\Models\DesaKelurahan;
use App\Models\KabupatenKota;
use App\Models\Kader;
use App\Models\KeanggotaanPoktan;
use App\Models\Kecamatan;
use App\Models\KelompokKegiatan;
use App\Models\PenugasanKaderWilayah;
use App\Models\PenugasanPlkb;
use App\Models\Plkb;
use App\Models\Provinsi;
use App\Models\Rt;
use App\Models\Rw;
use Closure;
use Database\Seeders\DomainSintetisSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CoreDomainSchemaTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertTrue($this->app->environment('testing'));
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $metadata = DB::selectOne('SELECT DATABASE() AS name, VERSION() AS version');
        $this->assertSame('db_sikad_balai_testing', $metadata->name);
        $this->assertStringNotContainsStringIgnoringCase('MariaDB', $metadata->version);
    }

    public function test_core_relationships_preserve_both_assignment_dimensions(): void
    {
        $rt = Rt::factory()->create();
        $rw = $rt->rw;
        $desa = $rw->desaKelurahan;
        $kader = Kader::factory()->create();
        $plkb = Plkb::factory()->create();
        $group = KelompokKegiatan::factory()->for($desa, 'desaKelurahan')->create(['rw_id' => $rw->id, 'rt_id' => $rt->id]);
        $wilayah = PenugasanKaderWilayah::factory()->for($kader, 'kader')->for($desa, 'desaKelurahan')->create();
        $tugasPlkb = PenugasanPlkb::factory()->for($plkb, 'plkb')->for($desa, 'desaKelurahan')->create();
        $anggota = KeanggotaanPoktan::factory()->for($kader, 'kader')->for($group, 'kelompokKegiatan')->create();

        $this->assertTrue($rw->rt->sole()->is($rt));
        $this->assertTrue($desa->rw->sole()->is($rw));
        $this->assertTrue($group->rw->is($rw));
        $this->assertTrue($group->rt->is($rt));
        $this->assertTrue($plkb->penugasan->sole()->is($tugasPlkb));
        $this->assertTrue($kader->penugasanWilayah->sole()->is($wilayah));
        $this->assertTrue($kader->keanggotaanPoktan->sole()->is($anggota));
        $this->assertTrue($group->keanggotaan->sole()->is($anggota));
        $this->assertTrue($anggota->kader->is($kader));
        $this->assertTrue($kader->desaKelurahanDomisili->kecamatan->is($kader->kecamatanDomisili));
        $this->assertTrue($kader->kecamatanDomisili->kabupatenKota->is($kader->kabupatenKotaDomisili));
        $this->assertTrue($kader->kabupatenKotaDomisili->provinsi->is($kader->provinsiDomisili));
    }

    #[DataProvider('identityModels')]
    public function test_duplicate_nik_is_rejected(string $model): void
    {
        $identity = $model::factory()->create();
        $this->assertDatabaseRejects(fn () => $model::factory()->create(['nik' => $identity->nik]), 1062);
        $this->assertSame(1, $model::query()->count());
    }

    /** @return array<string, array{class-string}> */
    public static function identityModels(): array
    {
        return ['PLKB' => [Plkb::class], 'Kader' => [Kader::class]];
    }

    public function test_nip_accepts_multiple_nulls_and_rejects_non_null_duplicates(): void
    {
        Plkb::factory()->count(2)->create(['nip' => null]);
        Plkb::factory()->create(['nip' => 'NIP-SINTETIS']);
        $this->assertDatabaseRejects(fn () => Plkb::factory()->create(['nip' => 'NIP-SINTETIS']), 1062);
        $this->assertSame(3, Plkb::query()->count());
    }

    #[DataProvider('equivalentNumbers')]
    public function test_rw_number_is_unique_after_zero_normalization(string $number): void
    {
        $rw = Rw::factory()->create(['nomor_rw' => '1']);
        $this->assertDatabaseRejects(fn () => Rw::factory()->for($rw->desaKelurahan, 'desaKelurahan')->create(['nomor_rw' => $number]), 1062);
        $this->assertSame(1, Rw::query()->count());
    }

    #[DataProvider('equivalentNumbers')]
    public function test_rt_number_is_unique_after_zero_normalization(string $number): void
    {
        $rt = Rt::factory()->create(['nomor_rt' => '1']);
        $this->assertDatabaseRejects(fn () => Rt::factory()->for($rt->rw, 'rw')->create(['nomor_rt' => $number]), 1062);
        $this->assertSame(1, Rt::query()->count());
    }

    /** @return array<string, array{string}> */
    public static function equivalentNumbers(): array
    {
        return ['one zero' => ['01'], 'two zeros' => ['001'], 'spaces' => [' 001 ']];
    }

    public function test_number_reuse_under_different_parents_and_independent_status_are_preserved(): void
    {
        $first = Rt::factory()->create(['nomor_rt' => '001']);
        $second = Rt::factory()->create(['nomor_rt' => '001']);
        $first->rw->update(['status_aktif' => false]);
        $this->assertTrue($first->fresh()->status_aktif);
        $this->assertNotSame($first->rw_id, $second->rw_id);
    }

    #[DataProvider('invalidGroupLocations')]
    public function test_group_location_hierarchy_is_enforced(int $rwIndex, int $rtIndex, int $errorCode): void
    {
        $first = Rt::factory()->create();
        $second = Rt::factory()->create();
        $rws = [null, $first->rw_id, $second->rw_id];
        $rts = [null, $first->id, $second->id];
        $this->assertDatabaseRejects(fn () => KelompokKegiatan::factory()->for($first->rw->desaKelurahan, 'desaKelurahan')->create([
            'rw_id' => $rws[$rwIndex], 'rt_id' => $rts[$rtIndex],
        ]), $errorCode);
        $this->assertSame(0, KelompokKegiatan::query()->count());
    }

    /** @return array<string, array{int, int, int}> */
    public static function invalidGroupLocations(): array
    {
        return ['RT needs RW' => [0, 1, 3819], 'RW wrong desa' => [2, 0, 1452], 'RT wrong RW' => [1, 2, 1452]];
    }

    public function test_group_accepts_desa_only_and_rw_without_rt(): void
    {
        $rw = Rw::factory()->create();
        $first = KelompokKegiatan::factory()->for($rw->desaKelurahan, 'desaKelurahan')->create();
        $second = KelompokKegiatan::factory()->for($rw->desaKelurahan, 'desaKelurahan')->create(['rw_id' => $rw->id]);
        $this->assertNull($first->rw_id);
        $this->assertNull($second->rt_id);
    }

    public function test_plkb_can_share_desa_and_cover_multiple_desa(): void
    {
        $first = PenugasanPlkb::factory()->create();
        PenugasanPlkb::factory()->for($first->plkb, 'plkb')->create();
        PenugasanPlkb::factory()->for($first->desaKelurahan, 'desaKelurahan')->create();

        $this->assertSame(3, PenugasanPlkb::query()->count());
        $this->assertSame(2, $first->plkb->penugasan()->count());
        $this->assertSame(2, $first->desaKelurahan->penugasanPlkb()->count());
    }

    public function test_ppkbd_target_rejects_a_second_active_kader(): void
    {
        $assignment = PenugasanKaderWilayah::factory()->create();

        $this->assertDatabaseRejects(fn () => PenugasanKaderWilayah::factory()
            ->for($assignment->desaKelurahan, 'desaKelurahan')->create(), 1062);

        $this->assertSame(1, PenugasanKaderWilayah::query()->count());
    }

    public function test_sub_ppkbd_target_rejects_a_second_active_kader(): void
    {
        $assignment = PenugasanKaderWilayah::factory()->subPpkbd()->create();

        $this->assertNull($assignment->desa_kelurahan_kode);
        $this->assertTrue($assignment->rw->penugasanWilayah->sole()->is($assignment));
        $this->assertDatabaseRejects(fn () => PenugasanKaderWilayah::factory()->subPpkbd()
            ->create(['rw_id' => $assignment->rw_id]), 1062);

        $this->assertSame(1, PenugasanKaderWilayah::query()->count());
    }

    #[DataProvider('invalidWilayahLocations')]
    public function test_wilayah_location_is_exclusive(string $kind, bool $hasDesa, bool $hasRw): void
    {
        $rw = Rw::factory()->create();

        $this->assertDatabaseRejects(fn () => PenugasanKaderWilayah::factory()->create([
            'jenis_penugasan' => $kind,
            'desa_kelurahan_kode' => $hasDesa ? $rw->desa_kelurahan_kode : null,
            'rw_id' => $hasRw ? $rw->id : null,
        ]), 3819);

        $this->assertSame(0, PenugasanKaderWilayah::query()->count());
    }

    /** @return array<string, array{string, bool, bool}> */
    public static function invalidWilayahLocations(): array
    {
        return [
            'PPKBD both locations' => ['PPKBD', true, true],
            'PPKBD neither location' => ['PPKBD', false, false],
            'PPKBD RW only' => ['PPKBD', false, true],
            'Sub PPKBD both locations' => ['SUB_PPKBD', true, true],
            'Sub PPKBD neither location' => ['SUB_PPKBD', false, false],
            'Sub PPKBD desa only' => ['SUB_PPKBD', true, false],
        ];
    }

    #[DataProvider('periodModels')]
    public function test_active_uniqueness_allows_ended_and_cancelled_history(string $model, array $ownerKeys): void
    {
        $active = $model::factory()->create();
        $owner = $active->only($ownerKeys);
        $model::factory()->ended()->count(2)->create($owner);
        $model::factory()->cancelled()->count(2)->create($owner);
        $this->assertDatabaseRejects(fn () => $model::factory()->create($owner), 1062);
        $this->assertSame(5, $model::query()->count());
        $active->update(['tanggal_berakhir' => '2025-01-02', 'alasan_berakhir' => 'Selesai sintetis']);
        $this->assertModelExists($model::factory()->create($owner));
    }

    #[DataProvider('periodModels')]
    public function test_period_end_cannot_precede_start(string $model, array $ownerKeys): void
    {
        $period = $model::factory()->create();
        $this->assertDatabaseRejects(fn () => $period->update([
            'tanggal_berakhir' => '2024-12-31', 'alasan_berakhir' => 'Sintetis',
        ]), 3819);
        $this->assertNull($period->fresh()->tanggal_berakhir);
    }

    #[DataProvider('periodModels')]
    public function test_ended_period_requires_a_non_blank_reason(string $model, array $ownerKeys): void
    {
        $period = $model::factory()->create();
        $this->assertDatabaseRejects(fn () => $period->update([
            'tanggal_berakhir' => '2025-01-02', 'alasan_berakhir' => '   ',
        ]), 3819);
        $this->assertNull($period->fresh()->tanggal_berakhir);
    }

    #[DataProvider('periodModels')]
    public function test_cancelled_period_requires_a_reason(string $model, array $ownerKeys): void
    {
        $period = $model::factory()->create();
        $this->assertDatabaseRejects(fn () => $period->update(['dibatalkan_at' => '2025-01-02 00:00:00']), 3819);
        $this->assertNull($period->fresh()->dibatalkan_at);
    }

    /** @return array<string, array{class-string, list<string>}> */
    public static function periodModels(): array
    {
        return [
            'PLKB' => [PenugasanPlkb::class, ['plkb_id', 'desa_kelurahan_kode']],
            'Wilayah' => [PenugasanKaderWilayah::class, ['kader_id']],
            'Poktan' => [KeanggotaanPoktan::class, ['kader_id']],
        ];
    }

    #[DataProvider('foreignKeys')]
    public function test_missing_core_parent_update_is_rejected(string $model, string $column, string|int $missing): void
    {
        $provinsi = Provinsi::factory()->create(['kode' => '00']);
        $kabupaten = KabupatenKota::factory()->for($provinsi, 'provinsi')->create(['kode' => '00.00']);
        $kecamatan = Kecamatan::factory()->for($kabupaten, 'kabupatenKota')->create(['kode' => '00.00.00']);
        $desa = DesaKelurahan::factory()->for($kecamatan, 'kecamatan')->create(['kode' => '00.00.00.0001']);
        $row = $model::factory()->recycle($desa)->create();
        $original = $row->getAttribute($column);
        $this->assertDatabaseRejects(fn () => $row->update([$column => $missing]), 1452);
        $this->assertSame($original, $row->fresh()->getAttribute($column));
    }

    /** @return array<string, array{class-string, string, string|int}> */
    public static function foreignKeys(): array
    {
        return [
            'RW desa' => [Rw::class, 'desa_kelurahan_kode', '99.99.99.9999'],
            'RT RW' => [Rt::class, 'rw_id', 999999],
            'Kader provinsi' => [Kader::class, 'provinsi_domisili_kode', '99'],
            'Kader kabupaten' => [Kader::class, 'kabupaten_kota_domisili_kode', '99.99'],
            'Kader kecamatan' => [Kader::class, 'kecamatan_domisili_kode', '99.99.99'],
            'Kader desa' => [Kader::class, 'desa_kelurahan_domisili_kode', '99.99.99.9999'],
            'Kelompok desa' => [KelompokKegiatan::class, 'desa_kelurahan_kode', '99.99.99.9999'],
            'Penugasan PLKB' => [PenugasanPlkb::class, 'plkb_id', 999999],
            'Penugasan desa' => [PenugasanPlkb::class, 'desa_kelurahan_kode', '99.99.99.9999'],
            'Wilayah Kader' => [PenugasanKaderWilayah::class, 'kader_id', 999999],
            'Wilayah desa' => [PenugasanKaderWilayah::class, 'desa_kelurahan_kode', '99.99.99.9999'],
            'Poktan Kader' => [KeanggotaanPoktan::class, 'kader_id', 999999],
            'Poktan kelompok' => [KeanggotaanPoktan::class, 'kelompok_kegiatan_id', 999999],
        ];
    }

    public function test_domain_seeder_creates_a_synthetic_fixture_graph(): void
    {
        $this->seed(DomainSintetisSeeder::class);

        foreach ([Rw::class, Rt::class, Kader::class, Plkb::class, KelompokKegiatan::class,
            PenugasanKaderWilayah::class, PenugasanPlkb::class, KeanggotaanPoktan::class] as $model) {
            $this->assertSame(1, $model::query()->count());
        }
    }

    public function test_domain_seeder_rejects_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        try {
            $this->expectException(LogicException::class);
            (new DomainSintetisSeeder)->run();
        } finally {
            $this->app->detectEnvironment(fn () => 'testing');
        }
    }

    private function assertDatabaseRejects(Closure $operation, int $errorCode): void
    {
        try {
            $operation();
        } catch (QueryException $exception) {
            $this->assertSame($errorCode, $exception->errorInfo[1]);

            return;
        }
        $this->fail('The database accepted an invalid domain relationship.');
    }
}
