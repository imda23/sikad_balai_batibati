<?php

namespace Tests\Feature;

use App\AuditFailure;
use App\AuditService;
use App\KaderService;
use App\Models\AuditLog;
use App\Models\DesaKelurahan;
use App\Models\Kader;
use App\Models\PenugasanKaderWilayah;
use App\Models\Rw;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class KaderImportTest extends TestCase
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
        if (in_array('nik', $headers, true)) {
            $ordered = array_keys(KaderService::rules());
            $rows = array_map(fn (array $row): array => array_values(array_replace(array_fill_keys($ordered, null), array_combine($headers, $row))), $rows);
            $headers = $ordered;
        }
        $path = tempnam(sys_get_temp_dir(), 'kader-test-');
        $file = fopen($path, 'wb');
        fputcsv($file, $headers, ',', '"', '');
        foreach ($rows as $row) {
            fputcsv($file, $row, ',', '"', '');
        }
        fclose($file);

        return $path;
    }

    public function test_identity_import_dry_run_commit_idempotence_and_all_or_nothing(): void
    {
        $village = DesaKelurahan::factory()->inBatiBati()->create();
        $data = Kader::factory()->for($village, 'desaKelurahanDomisili')->raw(['nik' => '0000000000000001']);

        $path = $this->csv(array_keys($data), [array_values($data)]);
        try {
            $this->artisan('balai:import-kader', ['jenis' => 'kader', 'path' => $path])->assertExitCode(0);
            $this->assertDatabaseCount('kader', 0);
            $this->assertDatabaseCount('audit_logs', 0);
            $this->artisan('balai:import-kader', ['jenis' => 'kader', 'path' => $path, '--commit' => true])->assertExitCode(0);
            $this->assertSame('0000000000000001', Kader::sole()->nik);
            $this->assertSame('system:import', AuditLog::sole()->actor_username_snapshot);
            $this->artisan('balai:import-kader', ['jenis' => 'kader', 'path' => $path, '--commit' => true])->assertExitCode(0);
            $this->assertDatabaseCount('kader', 1);
            $this->assertDatabaseCount('audit_logs', 1);
        } finally {
            File::delete($path);
        }
        $good = array_replace($data, ['nik' => '0000000000000002', 'nama_lengkap' => 'Kader kedua']);
        $bad = array_replace($good, ['nik' => '0000000000000003', 'no_telepon' => 'invalid']);
        $path = $this->csv(array_keys($data), [array_values($good), array_values($bad)]);
        try {
            $this->artisan('balai:import-kader', ['jenis' => 'kader', 'path' => $path, '--commit' => true])->expectsOutputToContain('Baris 3')->assertExitCode(1);
            $this->assertDatabaseCount('kader', 1);
            $this->assertDatabaseCount('audit_logs', 1);
        } finally {
            File::delete($path);
        }
    }

    public function test_assignment_import_uses_domain_rules_and_keeps_history_idempotent(): void
    {
        $village = DesaKelurahan::factory()->create();
        config(['balai.kecamatan_kode' => $village->kecamatan_kode]);
        $kader = Kader::factory()->create();
        $headers = ['nik_kader', 'jenis_penugasan', 'desa_kode', 'rw_nomor', 'tanggal_mulai', 'tanggal_berakhir', 'alasan_berakhir'];
        $row = [$kader->nik, 'PPKBD', $village->kode, '', '2025-01-01', '2025-01-31', 'Selesai sintetis'];
        $path = $this->csv($headers, [$row]);
        try {
            $this->artisan('balai:import-kader', ['jenis' => 'penugasan', 'path' => $path])->assertExitCode(0);
            $this->assertDatabaseCount('penugasan_kader_wilayah', 0);
            $this->artisan('balai:import-kader', ['jenis' => 'penugasan', 'path' => $path, '--commit' => true])->assertExitCode(0);
            $this->artisan('balai:import-kader', ['jenis' => 'penugasan', 'path' => $path, '--commit' => true])->assertExitCode(0);
            $this->assertDatabaseCount('penugasan_kader_wilayah', 1);
            $this->assertDatabaseCount('audit_logs', 1);
            $this->assertSame('2025-01-31', PenugasanKaderWilayah::sole()->tanggal_berakhir->toDateString());
        } finally {
            File::delete($path);
        }
        $path = $this->csv($headers, [[$kader->nik, 'PPKBD', $village->kode, '', '2025-01-31', '', '']]);
        try {
            $this->artisan('balai:import-kader', ['jenis' => 'penugasan', 'path' => $path, '--commit' => true])->assertExitCode(1);
            $this->assertDatabaseCount('penugasan_kader_wilayah', 1);
        } finally {
            File::delete($path);
        }
    }

    public function test_import_audit_failure_rolls_back_the_whole_file(): void
    {
        $village = DesaKelurahan::factory()->inBatiBati()->create();
        $factory = Kader::factory()->for($village, 'desaKelurahanDomisili');
        $first = $factory->raw();
        $second = $factory->raw();
        $path = $this->csv(array_keys($first), [array_values($first), array_values($second)]);
        $realAudit = new AuditService;
        $calls = 0;
        $this->mock(AuditService::class)->shouldReceive('record')->andReturnUsing(function (...$arguments) use ($realAudit, &$calls): AuditLog {
            $calls++;
            if ($calls === 2) {
                throw new AuditFailure;
            }

            return $realAudit->record(...$arguments);
        });
        try {
            $this->artisan('balai:import-kader', ['jenis' => 'kader', 'path' => $path, '--commit' => true])->assertExitCode(1);
            $this->assertSame(2, $calls);
            $this->assertDatabaseCount('kader', 0);
            $this->assertDatabaseCount('audit_logs', 0);
        } finally {
            File::delete($path);
        }
    }

    public function test_whitespace_nik_is_normalized_for_idempotent_identity_import(): void
    {
        $village = DesaKelurahan::factory()->inBatiBati()->create();
        $data = Kader::factory()->for($village, 'desaKelurahanDomisili')->raw(['nik' => ' 0000000000000001 ']);
        $path = $this->csv(array_keys($data), [array_values($data)]);
        try {
            $this->artisan('balai:import-kader', ['jenis' => 'kader', 'path' => $path, '--commit' => true])->assertExitCode(0);
            $this->artisan('balai:import-kader', ['jenis' => 'kader', 'path' => $path, '--commit' => true])->expectsOutputToContain('0 perubahan')->assertExitCode(0);
            $this->assertDatabaseCount('kader', 1);
            $this->assertDatabaseCount('audit_logs', 1);
        } finally {
            File::delete($path);
        }
    }

    public function test_sub_ppkbd_import_resolves_zero_padded_rw_and_rejects_future_dates(): void
    {
        $village = DesaKelurahan::factory()->create();
        config(['balai.kecamatan_kode' => $village->kecamatan_kode]);
        Rw::factory()->create(['desa_kelurahan_kode' => $village->kode, 'nomor_rw' => '001']);
        $kader = Kader::factory()->create();
        $headers = ['nik_kader', 'jenis_penugasan', 'desa_kode', 'rw_nomor', 'tanggal_mulai', 'tanggal_berakhir', 'alasan_berakhir'];
        $path = $this->csv($headers, [[$kader->nik, 'SUB_PPKBD', $village->kode, '01', '2025-01-01', '', '']]);
        try {
            $this->artisan('balai:import-kader', ['jenis' => 'penugasan', 'path' => $path, '--commit' => true])->assertExitCode(0);
            $this->assertSame('SUB_PPKBD', PenugasanKaderWilayah::sole()->jenis_penugasan);
            $this->assertNull(PenugasanKaderWilayah::sole()->desa_kelurahan_kode);
            $this->artisan('balai:import-kader', ['jenis' => 'penugasan', 'path' => $path, '--commit' => true])->assertExitCode(0);
            $this->assertDatabaseCount('penugasan_kader_wilayah', 1);
        } finally {
            File::delete($path);
        }
        foreach ([['2099-01-01', '', ''], ['2025-01-01', '2099-01-01', 'Selesai']] as $period) {
            $path = $this->csv($headers, [[$kader->nik, 'PPKBD', $village->kode, '', ...$period]]);
            try {
                $this->artisan('balai:import-kader', ['jenis' => 'penugasan', 'path' => $path, '--commit' => true])->expectsOutputToContain('Baris 2')->assertExitCode(1);
                $this->assertDatabaseCount('penugasan_kader_wilayah', 1);
            } finally {
                File::delete($path);
            }

        }
    }

    public function test_invalid_header_and_authenticated_import_are_rejected_without_writes(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'kader-header-');
        file_put_contents($path, "invalid_header\n");
        try {
            $this->artisan('balai:import-kader', ['jenis' => 'kader', 'path' => $path, '--commit' => true])->expectsOutputToContain('Header CSV')->assertExitCode(1);
        } finally {
            File::delete($path);
        }
        $data = Kader::factory()->raw();
        $path = $this->csv(array_keys($data), [array_values($data)]);
        $this->actingAs(User::factory()->create(['wajib_ganti_password' => false]));
        try {
            $this->artisan('balai:import-kader', ['jenis' => 'kader', 'path' => $path, '--commit' => true])->assertExitCode(1);
            $this->assertDatabaseCount('kader', 0);
            $this->assertDatabaseCount('audit_logs', 0);
        } finally {
            File::delete($path);
        }
    }

    public function test_existing_matching_history_does_not_bypass_future_date_validation(): void
    {
        $village = DesaKelurahan::factory()->create();
        config(['balai.kecamatan_kode' => $village->kecamatan_kode]);
        $record = PenugasanKaderWilayah::factory()->create(['desa_kelurahan_kode' => $village->kode, 'tanggal_mulai' => '2099-01-01']);
        $path = $this->csv(['nik_kader', 'jenis_penugasan', 'desa_kode', 'rw_nomor', 'tanggal_mulai', 'tanggal_berakhir', 'alasan_berakhir'], [[$record->kader->nik, 'PPKBD', $village->kode, '', '2099-01-01', '', '']]);
        try {
            $this->artisan('balai:import-kader', ['jenis' => 'penugasan', 'path' => $path, '--commit' => true])->expectsOutputToContain('Baris 2')->assertExitCode(1);
            $this->assertDatabaseCount('audit_logs', 0);
        } finally {
            File::delete($path);
        }
    }
}
