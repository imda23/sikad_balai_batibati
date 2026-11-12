<?php

namespace Tests\Feature;

use App\Models\DesaKelurahan;
use App\Models\KabupatenKota;
use App\Models\Kecamatan;
use App\Models\Provinsi;
use Closure;
use Database\Seeders\WilayahSintetisSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WilayahReferenceTest extends TestCase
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

    public function test_reference_chain_preserves_string_keys_and_both_relationship_directions(): void
    {
        $desa = $this->createHierarchy();
        $kecamatan = $desa->kecamatan;
        $kabupaten = $kecamatan->kabupatenKota;
        $provinsi = $kabupaten->provinsi;

        $this->assertSame('00.00.00.0001', $desa->fresh()->getKey());
        $this->assertSame('00', $provinsi->getKey());
        $this->assertTrue($provinsi->kabupatenKota->sole()->is($kabupaten));
        $this->assertTrue($kabupaten->kecamatan->sole()->is($kecamatan));
        $this->assertTrue($kecamatan->desaKelurahan->sole()->is($desa));
    }

    public function test_national_references_are_not_filtered_to_the_operational_kecamatan(): void
    {
        $desa = $this->createHierarchy();
        $other = DesaKelurahan::factory()->for(
            Kecamatan::factory()->for($desa->kecamatan->kabupatenKota, 'kabupatenKota')->create(['kode' => '00.00.01']),
            'kecamatan',
        )->create(['kode' => '00.00.01.0001']);

        $this->assertSame(2, DesaKelurahan::query()->count());
        $this->assertSame('00.00.01', $other->fresh()->kecamatan->kode);
    }

    #[DataProvider('missingParents')]
    public function test_missing_parent_insert_is_rejected(string $table, string $parent, string $code, string $missing): void
    {
        $this->assertDatabaseRejects(fn () => DB::table($table)->insert([
            'kode' => $code, 'nama' => 'Referensi Sintetis', $parent => $missing,
        ]), 1452);
        $this->assertSame(0, DB::table($table)->count());
    }

    #[DataProvider('missingParents')]
    public function test_missing_parent_update_is_rejected(string $table, string $parent, string $code, string $missing): void
    {
        $this->createHierarchy();
        $original = DB::table($table)->where('kode', $code)->value($parent);
        $this->assertDatabaseRejects(fn () => DB::table($table)->where('kode', $code)->update([$parent => $missing]), 1452);
        $this->assertSame($original, DB::table($table)->where('kode', $code)->value($parent));
    }

    /** @return array<string, array{string, string, string, string}> */
    public static function missingParents(): array
    {
        return [
            'kabupaten without provinsi' => ['kabupaten_kota', 'provinsi_kode', '00.00', '99'],
            'kecamatan without kabupaten' => ['kecamatan', 'kabupaten_kota_kode', '00.00.00', '99.99'],
            'desa without kecamatan' => ['desa_kelurahan', 'kecamatan_kode', '00.00.00.0001', '99.99.99'],
        ];
    }

    #[DataProvider('usedParents')]
    public function test_referenced_parent_delete_is_rejected(string $relation): void
    {
        $desa = $this->createHierarchy();
        $parent = data_get($desa, $relation);
        $this->assertDatabaseRejects(fn () => $parent->delete(), 1451);
        $this->assertModelExists($parent);
    }

    #[DataProvider('usedParents')]
    public function test_referenced_parent_code_update_is_rejected(string $relation): void
    {
        $desa = $this->createHierarchy();
        $parent = data_get($desa, $relation);
        $originalKey = $parent->getKey();

        $this->assertDatabaseRejects(fn () => DB::table($parent->getTable())->where('kode', $originalKey)->update([
            'kode' => str_replace('0', '9', $originalKey),
        ]), 1451);

        $this->assertModelExists($parent);
        $this->assertSame($originalKey, data_get($desa->fresh(), $relation)->getKey());
    }

    /** @return array<string, array{string}> */
    public static function usedParents(): array
    {
        return [
            'provinsi with kabupaten' => ['kecamatan.kabupatenKota.provinsi'],
            'kabupaten with kecamatan' => ['kecamatan.kabupatenKota'],
            'kecamatan with desa' => ['kecamatan'],
        ];
    }

    public function test_duplicate_reference_code_is_rejected(): void
    {
        $provinsi = Provinsi::factory()->create(['kode' => '00']);
        $this->assertDatabaseRejects(fn () => DB::table('provinsi')->insert([
            'kode' => $provinsi->kode, 'nama' => 'Duplikat Sintetis',
        ]), 1062);
        $this->assertSame(1, Provinsi::query()->count());
    }

    public function test_reference_code_columns_have_the_selected_foreign_key_types(): void
    {
        $columns = DB::select("SELECT DATA_TYPE AS type, CHARACTER_MAXIMUM_LENGTH AS length,
            CHARACTER_SET_NAME AS charset, COLLATION_NAME AS collation
            FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME IN ('provinsi', 'kabupaten_kota', 'kecamatan', 'desa_kelurahan')
            AND COLUMN_NAME IN ('kode', 'provinsi_kode', 'kabupaten_kota_kode', 'kecamatan_kode')");
        $this->assertCount(7, $columns);
        foreach ($columns as $column) {
            $this->assertSame('varchar', $column->type);
            $this->assertSame(20, $column->length);
            $this->assertSame('ascii', $column->charset);
            $this->assertSame('ascii_bin', $column->collation);
        }
    }

    public function test_reference_names_support_the_selected_unicode_type(): void
    {
        $columns = DB::select("SELECT DATA_TYPE AS type, CHARACTER_MAXIMUM_LENGTH AS length,
            CHARACTER_SET_NAME AS charset, COLLATION_NAME AS collation
            FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME IN ('provinsi', 'kabupaten_kota', 'kecamatan', 'desa_kelurahan')
            AND COLUMN_NAME = 'nama'");

        $this->assertCount(4, $columns);
        foreach ($columns as $column) {
            $this->assertSame('varchar', $column->type);
            $this->assertSame(150, $column->length);
            $this->assertSame('utf8mb4', $column->charset);
            $this->assertSame('utf8mb4_unicode_ci', $column->collation);
        }
    }

    public function test_reference_tables_use_innodb(): void
    {
        $tables = DB::select("SELECT ENGINE AS engine FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME IN ('provinsi', 'kabupaten_kota', 'kecamatan', 'desa_kelurahan')");

        $this->assertCount(4, $tables);
        foreach ($tables as $table) {
            $this->assertSame('InnoDB', $table->engine);
        }
    }

    public function test_synthetic_seeder_creates_only_a_reference_chain(): void
    {
        $this->seed(WilayahSintetisSeeder::class);
        $this->assertSame(1, Provinsi::query()->count());
        $this->assertSame(1, KabupatenKota::query()->count());
        $this->assertSame(1, Kecamatan::query()->count());
        $this->assertSame(1, DesaKelurahan::query()->count());
    }

    public function test_synthetic_seeder_rejects_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        try {
            $this->expectException(LogicException::class);
            (new WilayahSintetisSeeder)->run();
        } finally {
            $this->app->detectEnvironment(fn () => 'testing');
        }
    }

    private function createHierarchy(): DesaKelurahan
    {
        $provinsi = Provinsi::factory()->create(['kode' => '00']);
        $kabupaten = KabupatenKota::factory()->for($provinsi, 'provinsi')->create(['kode' => '00.00']);
        $kecamatan = Kecamatan::factory()->for($kabupaten, 'kabupatenKota')->create(['kode' => '00.00.00']);

        return DesaKelurahan::factory()->for($kecamatan, 'kecamatan')->create(['kode' => '00.00.00.0001']);
    }

    private function assertDatabaseRejects(Closure $operation, int $errorCode): void
    {
        try {
            $operation();
        } catch (QueryException $exception) {
            $this->assertSame($errorCode, $exception->errorInfo[1]);

            return;
        }
        $this->fail('The database accepted an invalid reference operation.');
    }
}
