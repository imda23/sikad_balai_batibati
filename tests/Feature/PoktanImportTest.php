<?php

namespace Tests\Feature;

use App\AuditFailure;
use App\AuditService;
use App\Models\AuditLog;
use App\Models\DesaKelurahan;
use App\Models\Kader;
use App\Models\KeanggotaanPoktan;
use App\Models\KelompokKegiatan;
use App\Models\Rt;
use App\Models\Rw;
use App\Models\User;
use App\PoktanImporter;
use App\PoktanService;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class PoktanImportTest extends TestCase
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

    private function csv(array $headers, array $rows): string
    {
        $path = tempnam(sys_get_temp_dir(), 'kader-test-');
        $file = fopen($path, 'wb');
        fputcsv($file, $headers, ',', '"', '');
        foreach ($rows as $row) {
            fputcsv($file, $row, ',', '"', '');
        }
        fclose($file);

        return $path;
    }

    public function test_groups_dry_run_commit_idempotence_leading_zeros_and_atomic_errors(): void
    {
        $village = DesaKelurahan::factory()->create();
        config(['balai.kecamatan_kode' => $village->kecamatan_kode]);
        $data = KelompokKegiatan::factory()->raw(['desa_kelurahan_kode' => $village->kode, 'kode_kelompok' => '000001']);
        $headers = PoktanImporter::headers('kelompok');
        $data['desa_kode'] = $village->kode;
        $row = array_map(fn ($key) => $data[$key] ?? '', $headers);
        $path = $this->csv($headers, [$row]);
        try {
            $this->artisan('balai:import-poktan', ['jenis' => 'kelompok', 'path' => $path])->assertExitCode(0);
            $this->assertDatabaseCount('kelompok_kegiatan', 0);
            $this->assertDatabaseCount('audit_logs', 0);
            $this->artisan('balai:import-poktan', ['jenis' => 'kelompok', 'path' => $path, '--commit' => true])->assertExitCode(0);
            $this->artisan('balai:import-poktan', ['jenis' => 'kelompok', 'path' => $path, '--commit' => true])->expectsOutputToContain('0 perubahan')->assertExitCode(0);
            $this->assertSame('000001', KelompokKegiatan::sole()->kode_kelompok);
            $this->assertSame('system:import', AuditLog::sole()->actor_username_snapshot);
        } finally {
            File::delete($path);
        }
        $good = array_replace($data, ['kode_kelompok' => '000002']);
        $bad = array_replace($data, ['kode_kelompok' => '000003', 'status_aktif' => 'invalid']);
        $path = $this->csv($headers, [array_map(fn ($key) => $good[$key] ?? '', $headers), array_map(fn ($key) => $bad[$key] ?? '', $headers)]);
        try {
            $this->artisan('balai:import-poktan', ['jenis' => 'kelompok', 'path' => $path, '--commit' => true])->expectsOutputToContain('Baris 3')->assertExitCode(1);
            $this->assertDatabaseCount('kelompok_kegiatan', 1);
            $this->assertDatabaseCount('audit_logs', 1);
        } finally {
            File::delete($path);
        }
    }

    public function test_membership_import_period_validation_idempotence_and_no_history_overwrite(): void
    {
        $group = KelompokKegiatan::factory()->create();
        config(['balai.kecamatan_kode' => $group->desaKelurahan->kecamatan_kode]);
        $kader = Kader::factory()->create();
        $headers = PoktanImporter::headers('keanggotaan');
        $row = [$kader->nik, $group->kode_kelompok, '2025-01-01', '2025-01-31', 'Selesai'];
        foreach ([false, true, true] as $commit) {
            $path = $this->csv($headers, [$row]);
            try {
                $this->artisan('balai:import-poktan', ['jenis' => 'keanggotaan', 'path' => $path, '--commit' => $commit])->assertExitCode(0);
            } finally {
                File::delete($path);
            }
        }
        $this->assertDatabaseCount('keanggotaan_poktan', 1);
        $this->assertDatabaseCount('audit_logs', 1);
        foreach ([['2025-01-31', '', ''], ['2099-01-01', '', ''], ['2025-01-01', '2025-02-01', 'Berbeda'], ['2025-01-01', '2099-01-01', 'Selesai']] as $period) {
            $path = $this->csv($headers, [[$kader->nik, $group->kode_kelompok, ...$period]]);
            try {
                $this->artisan('balai:import-poktan', ['jenis' => 'keanggotaan', 'path' => $path, '--commit' => true])->expectsOutputToContain('Baris 2')->assertExitCode(1);
            } finally {
                File::delete($path);
            }
        }
        $this->assertSame('2025-01-31', KeanggotaanPoktan::sole()->tanggal_berakhir->toDateString());
    }

    public function test_import_rejects_bad_header_authenticated_actor_and_rolls_back_audit_failure(): void
    {
        $group = KelompokKegiatan::factory()->create();
        config(['balai.kecamatan_kode' => $group->desaKelurahan->kecamatan_kode]);
        $kader = Kader::factory()->create();
        $path = $this->csv(['invalid'], [['invalid']]);
        try {
            $this->artisan('balai:import-poktan', ['jenis' => 'kelompok', 'path' => $path, '--commit' => true])->assertExitCode(1);
        } finally {
            File::delete($path);
        }
        $path = $this->csv(PoktanImporter::headers('keanggotaan'), [[$kader->nik, $group->kode_kelompok, '2025-01-01', '', '']]);
        try {
            $this->mock(AuditService::class)->shouldReceive('record')->andThrow(new AuditFailure);
            $this->artisan('balai:import-poktan', ['jenis' => 'keanggotaan', 'path' => $path, '--commit' => true])->assertExitCode(1);
            $this->assertDatabaseCount('keanggotaan_poktan', 0);
            $this->assertDatabaseCount('audit_logs', 0);
            $this->actingAs(User::factory()->create(['wajib_ganti_password' => false]));
            $this->artisan('balai:import-poktan', ['jenis' => 'keanggotaan', 'path' => $path, '--commit' => true])->assertExitCode(1);
            $this->assertDatabaseCount('keanggotaan_poktan', 0);
        } finally {
            File::delete($path);
        }
    }

    public function test_group_import_resolves_zero_padded_rw_rt_and_rejects_hierarchy_and_kind_changes(): void
    {
        $group = KelompokKegiatan::factory()->create();
        config(['balai.kecamatan_kode' => $group->desaKelurahan->kecamatan_kode]);
        $rw = Rw::factory()->create(['desa_kelurahan_kode' => $group->desa_kelurahan_kode, 'nomor_rw' => '001']);
        Rt::factory()->create(['rw_id' => $rw->id, 'nomor_rt' => '002']);
        $headers = PoktanImporter::headers('kelompok');
        $data = array_intersect_key($group->attributesToArray(), PoktanService::rules()) + ['desa_kode' => $group->desa_kelurahan_kode, 'nomor_rw' => '01', 'nomor_rt' => '2'];
        $data['status_aktif'] = '1';
        $path = $this->csv($headers, [array_map(fn ($key) => $data[$key] ?? '', $headers)]);
        try {
            $this->artisan('balai:import-poktan', ['jenis' => 'kelompok', 'path' => $path, '--commit' => true])->assertExitCode(0);
            $this->assertSame($rw->id, $group->fresh()->rw_id);
            $this->assertNotNull($group->fresh()->rt_id);
        } finally {
            File::delete($path);
        }
        foreach ([['jenis_kelompok' => 'BKR'], ['nomor_rw' => '', 'nomor_rt' => '2'], ['tanggal_pembentukan' => '2099-01-01']] as $invalid) {
            $row = array_replace($data, $invalid);
            $path = $this->csv($headers, [array_map(fn ($key) => $row[$key] ?? '', $headers)]);
            try {
                $this->artisan('balai:import-poktan', ['jenis' => 'kelompok', 'path' => $path, '--commit' => true])->expectsOutputToContain('Baris 2')->assertExitCode(1);
            } finally {
                File::delete($path);
            }
        }
        $this->assertSame('BKB', $group->fresh()->jenis_kelompok);
        $this->assertSame(1, AuditLog::count());
    }
}
