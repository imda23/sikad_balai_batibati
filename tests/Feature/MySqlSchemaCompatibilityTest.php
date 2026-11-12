<?php

namespace Tests\Feature;

use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MySqlSchemaCompatibilityTest extends TestCase
{
    private string $prefix;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertTrue($this->app->environment('testing'));
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $database = DB::selectOne('SELECT DATABASE() AS name, VERSION() AS version');
        $this->assertStringEndsWith('_testing', $database->name);
        $this->assertStringNotContainsStringIgnoringCase('MariaDB', $database->version);
        $this->prefix = 'f101_'.bin2hex(random_bytes(5));
        $this->beforeApplicationDestroyed(function (): void {
            foreach (['periods', 'groups', 'rt', 'rw', 'desa'] as $suffix) {
                DB::statement('DROP TABLE IF EXISTS '.$this->table($suffix));
            }
        });
    }

    public function test_matching_optional_hierarchies_are_accepted(): void
    {
        $this->createHierarchy();
        foreach ([[null, null], [1, null], [1, 1]] as [$rw, $rt]) {
            $this->assertTrue(DB::table($this->table('groups'))->insert([
                'desa_kode' => '00.00.00.0001', 'rw_id' => $rw, 'rt_id' => $rt,
            ]));
        }
    }

    #[DataProvider('invalidHierarchies')]
    public function test_invalid_insert_is_rejected(?int $rw, ?int $rt, int $errorCode): void
    {
        $this->createHierarchy();
        $this->assertDatabaseRejects(fn () => DB::table($this->table('groups'))->insert([
            'desa_kode' => '00.00.00.0001', 'rw_id' => $rw, 'rt_id' => $rt,
        ]), $errorCode);
        $this->assertSame(0, DB::table($this->table('groups'))->count());
    }

    #[DataProvider('invalidHierarchies')]
    public function test_invalid_update_is_rejected(?int $rw, ?int $rt, int $errorCode): void
    {
        $this->createHierarchy();
        DB::table($this->table('groups'))->insert([
            'id' => 1, 'desa_kode' => '00.00.00.0001', 'rw_id' => 1, 'rt_id' => 1,
        ]);
        $this->assertDatabaseRejects(fn () => DB::table($this->table('groups'))->where('id', 1)->update([
            'rw_id' => $rw, 'rt_id' => $rt,
        ]), $errorCode);
        $row = DB::table($this->table('groups'))->find(1);
        $this->assertSame(1, $row->rw_id);
        $this->assertSame(1, $row->rt_id);
    }

    /** @return array<string, array{?int, ?int, int}> */
    public static function invalidHierarchies(): array
    {
        return [
            'RT without RW' => [null, 1, 3819],
            'RW from another desa' => [2, null, 1452],
            'RT from another RW' => [1, 2, 1452],
        ];
    }

    public function test_referenced_parent_cannot_be_deleted(): void
    {
        $this->createHierarchy();
        $this->assertDatabaseRejects(fn () => DB::table($this->table('rw'))->where('id', 1)->delete(), 1451);
        $this->assertSame(2, DB::table($this->table('rw'))->count());
    }

    public function test_active_unique_key_preserves_history_and_cancelled_rows(): void
    {
        $table = $this->table('periods');
        DB::statement("CREATE TABLE {$table} (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            kader_id BIGINT UNSIGNED NOT NULL,
            tanggal_berakhir DATE NULL,
            dibatalkan_at TIMESTAMP NULL,
            aktif BIGINT UNSIGNED GENERATED ALWAYS AS
                (IF(tanggal_berakhir IS NULL AND dibatalkan_at IS NULL, kader_id, NULL)) STORED,
            UNIQUE KEY active_kader (aktif)
        ) ENGINE=InnoDB");
        DB::table($table)->insert(['id' => 1, 'kader_id' => 1]);
        foreach ([2, 3] as $id) {
            DB::table($table)->insert(['id' => $id, 'kader_id' => 1, 'tanggal_berakhir' => '2025-01-01']);
        }
        foreach ([4, 5] as $id) {
            DB::table($table)->insert(['id' => $id, 'kader_id' => 1, 'dibatalkan_at' => '2025-01-01 00:00:00']);
        }
        $this->assertDatabaseRejects(fn () => DB::table($table)->insert(['kader_id' => 1]), 1062);
        $this->assertDatabaseRejects(fn () => DB::table($table)->where('id', 2)->update(['tanggal_berakhir' => null]), 1062);
        $this->assertSame(5, DB::table($table)->count());
        DB::table($table)->where('id', 1)->update(['tanggal_berakhir' => '2025-01-01']);
        $this->assertTrue(DB::table($table)->insert(['kader_id' => 1]));
    }

    private function createHierarchy(): void
    {
        $desa = $this->table('desa');
        $rw = $this->table('rw');
        $rt = $this->table('rt');
        $groups = $this->table('groups');
        DB::statement("CREATE TABLE {$desa} (
            kode VARCHAR(20) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY
        ) ENGINE=InnoDB");
        DB::statement("CREATE TABLE {$rw} (
            id BIGINT UNSIGNED PRIMARY KEY,
            desa_kode VARCHAR(20) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
            UNIQUE KEY rw_parent (id, desa_kode),
            FOREIGN KEY (desa_kode) REFERENCES {$desa}(kode)
        ) ENGINE=InnoDB");
        DB::statement("CREATE TABLE {$rt} (
            id BIGINT UNSIGNED PRIMARY KEY,
            rw_id BIGINT UNSIGNED NOT NULL,
            UNIQUE KEY rt_parent (id, rw_id),
            FOREIGN KEY (rw_id) REFERENCES {$rw}(id)
        ) ENGINE=InnoDB");
        DB::statement("CREATE TABLE {$groups} (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            desa_kode VARCHAR(20) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
            rw_id BIGINT UNSIGNED NULL,
            rt_id BIGINT UNSIGNED NULL,
            FOREIGN KEY (desa_kode) REFERENCES {$desa}(kode),
            FOREIGN KEY (rw_id, desa_kode) REFERENCES {$rw}(id, desa_kode),
            FOREIGN KEY (rt_id, rw_id) REFERENCES {$rt}(id, rw_id),
            CHECK (rt_id IS NULL OR rw_id IS NOT NULL)
        ) ENGINE=InnoDB");
        DB::table($desa)->insert([['kode' => '00.00.00.0001'], ['kode' => '00.00.00.0002']]);
        DB::table($rw)->insert([['id' => 1, 'desa_kode' => '00.00.00.0001'], ['id' => 2, 'desa_kode' => '00.00.00.0002']]);
        DB::table($rt)->insert([['id' => 1, 'rw_id' => 1], ['id' => 2, 'rw_id' => 2]]);
    }

    private function assertDatabaseRejects(Closure $operation, int $errorCode): void
    {
        try {
            $operation();
        } catch (QueryException $exception) {
            $this->assertSame($errorCode, $exception->errorInfo[1]);

            return;
        }
        $this->fail('The database accepted an operation that must be rejected.');
    }

    private function table(string $suffix): string
    {
        return $this->prefix.'_'.$suffix;
    }
}
