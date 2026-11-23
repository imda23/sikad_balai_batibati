<?php

namespace Tests\Feature;

use App\AuditFailure;
use App\Models\User;
use App\WilayahImporter;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class WilayahImportTest extends TestCase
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

    public function test_import_audit_failure_rolls_back_and_success_has_system_actor(): void
    {
        DB::unprepared("CREATE TRIGGER f2_import_audit_fail BEFORE INSERT ON audit_logs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'synthetic failure'");
        try {
            try {
                app(WilayahImporter::class)->apply([['kode' => '00', 'nama' => 'Sintetis']]);
                $this->fail('Import must fail when audit fails.');
            } catch (AuditFailure) {
                $this->assertDatabaseCount('provinsi', 0);
            }
        } finally {
            DB::unprepared('DROP TRIGGER IF EXISTS f2_import_audit_fail');
        }
        app(WilayahImporter::class)->apply([['kode' => '00', 'nama' => 'Sintetis']]);
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'wilayah.imported', 'actor_username_snapshot' => 'system:reference-import']);
    }

    public function test_system_import_cannot_be_spoofed_by_an_authenticated_principal(): void
    {
        $this->actingAs(User::factory()->create(['status_aktif' => true, 'wajib_ganti_password' => false]));
        try {
            app(WilayahImporter::class)->apply([['kode' => '00', 'nama' => 'Sintetis']]);
            $this->fail('Authenticated principal cannot impersonate the reference importer.');
        } catch (AuditFailure) {
            $this->assertDatabaseCount('provinsi', 0);
            $this->assertDatabaseCount('audit_logs', 0);
        }
    }

    public function test_idempotency_preserves_codes_and_never_executes_sql(): void
    {
        $importer = app(WilayahImporter::class);
        $rows = $importer->parse("DROP TABLE users; INSERT INTO wilayah VALUES ('00','Provinsi Sintetis'),('00.00','Kabupaten Sintetis'),('00.00.00','Kecamatan Sintetis'),('00.00.00.0001','Desa O''Brien');");
        $importer->apply($rows);
        $importer->apply($rows);
        $this->assertDatabaseCount('desa_kelurahan', 1);
        $this->assertDatabaseHas('desa_kelurahan', ['kode' => '00.00.00.0001', 'kecamatan_kode' => '00.00.00', 'nama' => "Desa O'Brien"]);
        $this->assertTrue(DB::getSchemaBuilder()->hasTable('users'));
    }

    public function test_malformed_duplicate_missing_parent_rejected_before_writing(): void
    {
        foreach ([[['kode' => 'bad', 'nama' => 'Invalid']], [['kode' => '00', 'nama' => 'A'], ['kode' => '00', 'nama' => 'B']], [['kode' => '00', 'nama' => 'A'], ['kode' => '01.01', 'nama' => 'Orphan']]] as $rows) {
            try {
                app(WilayahImporter::class)->apply($rows);
                $this->fail('Invalid source accepted.');
            } catch (ValidationException) {
                $this->assertDatabaseCount('provinsi', 0);
            }
        }
    }

    public function test_dry_run_and_checksum_mismatch_never_write(): void
    {
        app(WilayahImporter::class)->apply([['kode' => '00', 'nama' => 'Sintetis']], true);
        $this->assertDatabaseCount('provinsi', 0);
        $path = tempnam(sys_get_temp_dir(), 'f2-');
        file_put_contents($path, "('00','Untrusted')");
        try {
            $this->artisan('balai:import-wilayah', ['file' => $path, '--dry-run' => true])->assertFailed();
            $this->assertDatabaseCount('provinsi', 0);
        } finally {
            unlink($path);
        }
    }
}
