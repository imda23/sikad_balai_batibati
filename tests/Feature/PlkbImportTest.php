<?php

namespace Tests\Feature;

use App\AuditFailure;
use App\AuditService;
use App\Models\AuditLog;
use App\Models\DesaKelurahan;
use App\Models\PenugasanPlkb;
use App\Models\Plkb;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class PlkbImportTest extends TestCase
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
        $path = tempnam(sys_get_temp_dir(), 'plkb-test-');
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
        $data = Plkb::factory()->raw(['nik' => '0000000000000001', 'nip' => '001A']);
        $data['status_aktif'] = '1';
        $path = $this->csv(array_keys($data), [array_values($data)]);
        try {
            $this->artisan('balai:import-plkb', ['jenis' => 'plkb', 'path' => $path])->assertExitCode(0);
            $this->assertDatabaseCount('plkb', 0);
            $this->assertDatabaseCount('audit_logs', 0);
            $this->artisan('balai:import-plkb', ['jenis' => 'plkb', 'path' => $path, '--commit' => true])->assertExitCode(0);
            $this->assertSame('001A', Plkb::sole()->nip);
            $this->assertSame('system:import', AuditLog::sole()->actor_username_snapshot);
            $this->artisan('balai:import-plkb', ['jenis' => 'plkb', 'path' => $path, '--commit' => true])->assertExitCode(0);
            $this->assertDatabaseCount('plkb', 1);
            $this->assertDatabaseCount('audit_logs', 1);
        } finally {
            File::delete($path);
        }
        $good = array_replace($data, ['nik' => '0000000000000002', 'nip' => '002A']);
        $bad = array_replace($good, ['nik' => '0000000000000003', 'no_hp' => 'invalid']);
        $path = $this->csv(array_keys($data), [array_values($good), array_values($bad)]);
        try {
            $this->artisan('balai:import-plkb', ['jenis' => 'plkb', 'path' => $path, '--commit' => true])->expectsOutputToContain('Baris 3')->assertExitCode(1);
            $this->assertDatabaseCount('plkb', 1);
            $this->assertDatabaseCount('audit_logs', 1);
        } finally {
            File::delete($path);
        }
    }

    public function test_assignment_import_uses_domain_rules_and_keeps_history_idempotent(): void
    {
        $village = DesaKelurahan::factory()->create();
        config(['balai.kecamatan_kode' => $village->kecamatan_kode]);
        $plkb = Plkb::factory()->create();
        $headers = ['nik_plkb', 'desa_kode', 'tanggal_mulai', 'tanggal_berakhir', 'alasan_berakhir'];
        $row = [$plkb->nik, $village->kode, '2025-01-01', '2025-01-31', 'Selesai sintetis'];
        $path = $this->csv($headers, [$row]);
        try {
            $this->artisan('balai:import-plkb', ['jenis' => 'penugasan', 'path' => $path])->assertExitCode(0);
            $this->assertDatabaseCount('penugasan_plkb', 0);
            $this->artisan('balai:import-plkb', ['jenis' => 'penugasan', 'path' => $path, '--commit' => true])->assertExitCode(0);
            $this->artisan('balai:import-plkb', ['jenis' => 'penugasan', 'path' => $path, '--commit' => true])->assertExitCode(0);
            $this->assertDatabaseCount('penugasan_plkb', 1);
            $this->assertDatabaseCount('audit_logs', 1);
            $this->assertSame('2025-01-31', PenugasanPlkb::sole()->tanggal_berakhir->toDateString());
        } finally {
            File::delete($path);
        }
        $path = $this->csv($headers, [[$plkb->nik, $village->kode, '2025-01-31', '', '']]);
        try {
            $this->artisan('balai:import-plkb', ['jenis' => 'penugasan', 'path' => $path, '--commit' => true])->assertExitCode(1);
            $this->assertDatabaseCount('penugasan_plkb', 1);
        } finally {
            File::delete($path);
        }
    }

    public function test_import_checks_current_history_after_an_earlier_repeatable_read_snapshot(): void
    {
        $village = DesaKelurahan::factory()->create();
        config(['balai.kecamatan_kode' => $village->kecamatan_kode]);
        $first = Plkb::factory()->create();
        $second = Plkb::factory()->create();
        $target = DesaKelurahan::factory()->for($village->kecamatan, 'kecamatan')->create();
        config(['database.connections.plkb_peer' => config('database.connections.mysql')]);
        $injected = false;
        DB::listen(function (QueryExecuted $event) use (&$injected, $second, $target): void {
            if ($injected || ! str_contains($event->connectionName, 'local_area_') || ! str_contains($event->sql, 'from `plkb`') || ! str_contains(strtolower($event->sql), 'for update')) {
                return;
            }
            $injected = true;
            $event->connection->select('SELECT COUNT(*) FROM penugasan_plkb');
            $competing = PenugasanPlkb::factory()->make(['plkb_id' => $second->id, 'desa_kelurahan_kode' => $target->kode, 'tanggal_mulai' => '2025-01-15', 'tanggal_berakhir' => '2025-02-15', 'alasan_berakhir' => 'Selesai sintetis']);
            $competing->setConnection('plkb_peer')->saveOrFail();
        });
        $path = $this->csv(['nik_plkb', 'desa_kode', 'tanggal_mulai', 'tanggal_berakhir', 'alasan_berakhir'], [[$first->nik, $village->kode, '2025-01-01', '2025-01-31', 'Selesai'], [$second->nik, $target->kode, '2025-01-01', '2025-01-31', 'Selesai']]);
        try {
            $this->artisan('balai:import-plkb', ['jenis' => 'penugasan', 'path' => $path, '--commit' => true])->assertExitCode(1);
            $this->assertTrue($injected);
            $this->assertDatabaseCount('penugasan_plkb', 1);
            $this->assertSame($second->id, PenugasanPlkb::sole()->plkb_id);
            $this->assertDatabaseCount('audit_logs', 0);
        } finally {
            File::delete($path);
            DB::purge('plkb_peer');
        }
    }

    public function test_identity_import_cannot_deactivate_after_a_concurrent_assignment(): void
    {
        $village = DesaKelurahan::factory()->create();
        $first = Plkb::factory()->create();
        $second = Plkb::factory()->create();
        config(['database.connections.plkb_peer' => config('database.connections.mysql')]);
        $injected = false;
        DB::listen(function (QueryExecuted $event) use (&$injected, $second, $village): void {
            if ($injected || ! str_contains($event->connectionName, 'local_area_') || ! str_contains($event->sql, 'from `plkb`') || ! str_contains(strtolower($event->sql), 'for update')) {
                return;
            }
            $injected = true;
            $event->connection->select('SELECT COUNT(*) FROM penugasan_plkb');
            $competing = PenugasanPlkb::factory()->make(['plkb_id' => $second->id, 'desa_kelurahan_kode' => $village->kode]);
            $competing->setConnection('plkb_peer')->saveOrFail();
        });
        $firstData = Plkb::factory()->raw(['nik' => $first->nik, 'nama_lengkap' => 'Perubahan sintetis', 'status_aktif' => '1']);
        $secondData = Plkb::factory()->raw(['nik' => $second->nik, 'status_aktif' => '0']);
        $path = $this->csv(array_keys($firstData), [array_values($firstData), array_values($secondData)]);
        try {
            $this->artisan('balai:import-plkb', ['jenis' => 'plkb', 'path' => $path, '--commit' => true])->assertExitCode(1);
            $this->assertTrue($injected);
            $this->assertTrue($second->fresh()->status_aktif);
            $this->assertNotSame('Perubahan sintetis', $first->fresh()->nama_lengkap);
            $this->assertDatabaseCount('penugasan_plkb', 1);
            $this->assertDatabaseCount('audit_logs', 0);
        } finally {
            File::delete($path);
            DB::purge('plkb_peer');
        }
    }

    public function test_import_audit_failure_rolls_back_the_whole_file(): void
    {
        $first = Plkb::factory()->raw(['status_aktif' => '1']);
        $second = Plkb::factory()->raw(['status_aktif' => '1']);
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
            $this->artisan('balai:import-plkb', ['jenis' => 'plkb', 'path' => $path, '--commit' => true])->assertExitCode(1);
            $this->assertSame(2, $calls);
            $this->assertDatabaseCount('plkb', 0);
            $this->assertDatabaseCount('audit_logs', 0);
        } finally {
            File::delete($path);
        }
    }

    public function test_invalid_csv_header_boolean_and_authenticated_import_are_rejected(): void
    {
        $data = Plkb::factory()->raw(['status_aktif' => 'true']);
        foreach ([['nik'], array_keys($data)] as $headers) {
            $path = $this->csv($headers, [array_values($data)]);
            try {
                $this->artisan('balai:import-plkb', ['jenis' => 'plkb', 'path' => $path, '--commit' => true])->assertExitCode(1);
                $this->assertDatabaseCount('plkb', 0);
                $this->assertDatabaseCount('audit_logs', 0);
            } finally {
                File::delete($path);
            }
        }
        $data['status_aktif'] = '1';
        $path = $this->csv(array_keys($data), [array_values($data)]);
        $this->actingAs(User::factory()->create(['status_aktif' => true, 'wajib_ganti_password' => false]));
        try {
            $this->artisan('balai:import-plkb', ['jenis' => 'plkb', 'path' => $path, '--commit' => true])->assertExitCode(1);
            $this->assertDatabaseCount('plkb', 0);
            $this->assertDatabaseCount('audit_logs', 0);
        } finally {
            File::delete($path);
        }
    }
}
