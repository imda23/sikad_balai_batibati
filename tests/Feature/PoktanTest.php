<?php

namespace Tests\Feature;

use App\AuditFailure;
use App\AuditService;
use App\Models\AuditLog;
use App\Models\DesaKelurahan;
use App\Models\Kader;
use App\Models\KeanggotaanPoktan;
use App\Models\KelompokKegiatan;
use App\Models\PenugasanKaderWilayah;
use App\Models\Rt;
use App\Models\Rw;
use App\Models\User;
use App\PoktanService;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PoktanTest extends TestCase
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

    private function group(array $extra = []): KelompokKegiatan
    {
        $this->actingAs(User::factory()->create(['status_aktif' => true, 'wajib_ganti_password' => false]));
        $village = DesaKelurahan::factory()->create();
        config(['balai.kecamatan_kode' => $village->kecamatan_kode]);

        return KelompokKegiatan::factory()->create($extra + ['desa_kelurahan_kode' => $village->kode]);
    }

    private function rejects(callable $operation, string $field): void
    {
        try {
            $operation();
            $this->fail('Expected validation rejection.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($field, $exception->errors());
        }
    }

    private function membership(Kader $kader, KelompokKegiatan $group, string $start = '2025-01-01'): array
    {
        return ['kader_id' => $kader->id, 'kelompok_kegiatan_id' => $group->id, 'tanggal_mulai' => $start, 'alasan' => 'Riwayat sintetis'];
    }

    public function test_group_code_kind_hierarchy_status_and_reason_are_enforced(): void
    {
        $group = $this->group(['kode_kelompok' => '000001']);
        $service = app(PoktanService::class);
        $data = array_intersect_key($group->attributesToArray(), $service::rules());
        $this->rejects(fn () => $service->save($data, 'BKB'), 'kode_kelompok');
        $this->rejects(fn () => $service->save(['jenis_kelompok' => 'BKR'], 'BKB', $group->id), 'jenis_kelompok');
        $this->rejects(fn () => $service->save(['kode_kelompok' => '000002'], 'BKB', $group->id), 'alasan');
        $service->save(['kode_kelompok' => '000002', 'alasan' => 'Koreksi dokumen'], 'BKB', $group->id);
        $this->assertSame('000002', $group->fresh()->kode_kelompok);
        $this->assertSame('****0001', AuditLog::sole()->data_sebelum['kode_kelompok']);
        $rw = Rw::factory()->create();
        $this->rejects(fn () => $service->save(['rw_id' => $rw->id], 'BKB', $group->id), 'rw_id');
        $this->rejects(fn () => $service->save(['desa_kelurahan_kode' => $rw->desa_kelurahan_kode], 'BKB', $group->id), 'desa_kelurahan_kode');
        $this->rejects(fn () => $service->save(['status_aktif' => 'invalid'], 'BKB', $group->id), 'status_aktif');
        $service->save(['nama_ketua' => '  '], 'BKB', $group->id);
        $this->assertNull($group->fresh()->nama_ketua);
    }

    public function test_t52_cancellation_preserves_history_excludes_conflicts_and_cannot_be_restored(): void
    {
        $group = $this->group();
        $kader = Kader::factory()->create();
        $service = app(PoktanService::class);
        $old = $service->assign($this->membership($kader, $group));
        $this->rejects(fn () => $service->cancel($old->id, ' '), 'alasan_pembatalan');
        $service->cancel($old->id, 'Salah kelompok');
        $this->assertNotNull($old->fresh()->dibatalkan_at);
        $this->assertNull($old->fresh()->tanggal_berakhir);
        $this->assertSame('2025-01-01', $old->fresh()->tanggal_mulai->toDateString());
        $this->assertSame($group->id, $old->fresh()->kelompok_kegiatan_id);
        $service->assign($this->membership($kader, $group));
        $this->assertSame(1, KeanggotaanPoktan::active()->count());
        $this->assertSame(2, KeanggotaanPoktan::count());
        $this->rejects(fn () => $service->cancel($old->id, 'Lagi'), 'record');
        $this->rejects(fn () => $service->correct($old->id, ['tanggal_mulai' => '2024-01-01', 'alasan' => 'Koreksi']), 'record');
        $audit = AuditLog::where('aksi', 'poktan.membership_cancelled')->sole();
        $this->assertSame(auth()->id(), $audit->user_id);
        $this->assertSame($group->id, $audit->data_sesudah['kelompok_kegiatan_id']);
    }

    public function test_transfer_h_minus_one_overlap_and_parallel_wilayah_assignment(): void
    {
        $group = $this->group();
        $kader = Kader::factory()->create();
        $service = app(PoktanService::class);
        PenugasanKaderWilayah::factory()->create(['kader_id' => $kader->id, 'desa_kelurahan_kode' => $group->desa_kelurahan_kode]);
        $other = KelompokKegiatan::factory()->create(['desa_kelurahan_kode' => $group->desa_kelurahan_kode, 'jenis_kelompok' => 'BKR']);
        $old = $service->assign($this->membership($kader, $group));
        $this->rejects(fn () => $service->assign($this->membership($kader, $other)), 'tanggal_mulai');
        $this->rejects(fn () => $service->transfer($old->id, ['kelompok_kegiatan_id' => $other->id, 'tanggal_mulai' => '2025-01-01', 'alasan' => 'Pindah']), 'tanggal_mulai');
        $new = $service->transfer($old->id, ['kelompok_kegiatan_id' => $other->id, 'tanggal_mulai' => '2025-02-01', 'alasan' => 'Pindah']);
        $this->assertSame('2025-01-31', $old->fresh()->tanggal_berakhir->toDateString());
        $this->assertSame($kader->id, $new->kader_id);
        $this->assertSame(1, PenugasanKaderWilayah::active()->count());
        $this->rejects(fn () => $service->correct($new->id, ['tanggal_mulai' => '2025-01-31', 'alasan' => 'Koreksi']), 'tanggal_mulai');
        $this->rejects(fn () => $service->correct($new->id, ['kader_id' => 123, 'alasan' => 'Koreksi']), 'input');
        $this->rejects(fn () => $service->save(['status_aktif' => false], 'BKR', $other->id), 'status_aktif');
        $service->end($new->id, ['tanggal_berakhir' => '2025-02-28', 'alasan_berakhir' => 'Selesai']);
        $service->save(['status_aktif' => false], 'BKR', $other->id);
        $this->rejects(fn () => $service->assign($this->membership($kader, $other, '2025-03-01')), 'kelompok_kegiatan_id');
        $this->assertFalse($other->fresh()->status_aktif);
    }

    public function test_future_dates_scope_inactive_target_and_inclusive_historical_overlap(): void
    {
        $group = $this->group();
        $kader = Kader::factory()->create();
        $service = app(PoktanService::class);
        $data = $this->membership($kader, $group);
        $this->rejects(fn () => $service->assign(array_replace($data, ['tanggal_mulai' => '2099-01-01'])), 'tanggal_mulai');
        $old = $service->assign($data);
        $this->rejects(fn () => $service->end($old->id, ['tanggal_berakhir' => '2099-01-01', 'alasan_berakhir' => 'Selesai']), 'tanggal_berakhir');
        $this->rejects(fn () => $service->end($old->id, ['tanggal_berakhir' => '2024-01-01', 'alasan_berakhir' => 'Selesai']), 'tanggal_berakhir');
        $service->end($old->id, ['tanggal_berakhir' => '2025-01-31', 'alasan_berakhir' => 'Selesai']);
        $this->rejects(fn () => $service->assign(array_replace($data, ['tanggal_mulai' => '2025-01-31'])), 'tanggal_mulai');
        $outside = KelompokKegiatan::factory()->create();
        $this->rejects(fn () => $service->assign(array_replace($data, ['kelompok_kegiatan_id' => $outside->id])), 'kelompok_kegiatan_id');
    }

    public function test_all_mutations_rollback_on_audit_failure_and_used_groups_cannot_be_deleted(): void
    {
        $group = $this->group();
        $kader = Kader::factory()->create();
        $service = app(PoktanService::class);
        $old = KeanggotaanPoktan::factory()->create(['kader_id' => $kader->id, 'kelompok_kegiatan_id' => $group->id]);
        $other = KelompokKegiatan::factory()->create(['desa_kelurahan_kode' => $group->desa_kelurahan_kode]);
        $this->mock(AuditService::class)->shouldReceive('record')->andThrow(new AuditFailure);
        foreach ([fn () => $service->save(['nama_kelompok' => 'Berubah'], 'BKB', $group->id), fn () => $service->cancel($old->id, 'Keliru'), fn () => $service->end($old->id, ['tanggal_berakhir' => '2025-01-31', 'alasan_berakhir' => 'Selesai']), fn () => $service->correct($old->id, ['tanggal_mulai' => '2024-01-01', 'alasan' => 'Koreksi']), fn () => $service->transfer($old->id, ['kelompok_kegiatan_id' => $other->id, 'tanggal_mulai' => '2025-02-01', 'alasan' => 'Pindah']), fn () => $service->delete($other->id)] as $operation) {
            try {
                $operation();
                $this->fail('Expected audit failure.');
            } catch (AuditFailure) {
                $this->assertNull($old->fresh()->dibatalkan_at);
                $this->assertNull($old->fresh()->tanggal_berakhir);
                $this->assertSame(1, KeanggotaanPoktan::count());
                $this->assertSame(0, AuditLog::count());
                $this->assertNotSame('Berubah', $group->fresh()->nama_kelompok);
                $this->assertModelExists($other);
            }
        }
        $this->expectException(AuthorizationException::class);
        $service->delete($group->id);
    }

    public function test_non_admin_stale_inactive_and_forced_accounts_are_denied(): void
    {
        $group = $this->group();
        $record = KeanggotaanPoktan::factory()->create(['kelompok_kegiatan_id' => $group->id]);
        foreach (['kader', 'inactive', 'forced'] as $state) {
            $user = $state === 'kader' ? User::factory()->forKader()->create(['wajib_ganti_password' => false]) : User::factory()->create(['status_aktif' => true, 'wajib_ganti_password' => false]);
            $this->actingAs($user);
            if ($state !== 'kader') {
                User::whereKey($user->id)->update($state === 'inactive' ? ['status_aktif' => false] : ['wajib_ganti_password' => true]);
            }
            try {
                app(PoktanService::class)->cancel($record->id, 'Keliru');
                $this->fail('Expected denial.');
            } catch (AuthorizationException) {
                $this->assertNull($record->fresh()->dibatalkan_at);
                $this->assertSame(0, AuditLog::count());
            }
        }
    }

    public function test_correction_cannot_reactivate_membership_on_inactive_group(): void
    {
        $group = $this->group();
        $service = app(PoktanService::class);
        $old = $service->assign($this->membership(Kader::factory()->create(), $group));
        $service->end($old->id, ['tanggal_berakhir' => '2025-01-31', 'alasan_berakhir' => 'Selesai']);
        $service->save(['status_aktif' => false], 'BKB', $group->id);
        $this->rejects(fn () => $service->correct($old->id, ['tanggal_berakhir' => null, 'alasan_berakhir' => null, 'alasan' => 'Koreksi']), 'kelompok_kegiatan_id');
        $service->correct($old->id, ['tanggal_mulai' => '2024-12-01', 'alasan' => 'Koreksi histori']);
        $this->assertSame('2025-01-31', $old->fresh()->tanggal_berakhir->toDateString());
    }

    public function test_new_rt_under_existing_inactive_rw_is_rejected_but_old_location_remains_editable(): void
    {
        $group = $this->group();
        $service = app(PoktanService::class);
        $rw = Rw::factory()->create(['desa_kelurahan_kode' => $group->desa_kelurahan_kode]);
        $rt = Rt::factory()->create(['rw_id' => $rw->id]);
        $other = Rt::factory()->create(['rw_id' => $rw->id]);
        $service->save(['rw_id' => $rw->id, 'rt_id' => $rt->id], 'BKB', $group->id);
        $rw->update(['status_aktif' => false]);
        $service->save(['nama_kelompok' => 'Koreksi nama'], 'BKB', $group->id);
        $this->rejects(fn () => $service->save(['rt_id' => $other->id], 'BKB', $group->id), 'rt_id');
        $this->assertSame($rt->id, $group->fresh()->rt_id);
    }

    public function test_mysql_constraints_reject_raw_invalid_hierarchy_duplicate_active_and_cancel_without_reason(): void
    {
        $group = $this->group();
        $otherRw = Rw::factory()->create();
        $old = KeanggotaanPoktan::factory()->create(['kelompok_kegiatan_id' => $group->id]);
        foreach ([
            fn () => DB::table('kelompok_kegiatan')->where('id', $group->id)->update(['rw_id' => $otherRw->id]),
            fn () => DB::table('keanggotaan_poktan')->insert(['kader_id' => $old->kader_id, 'kelompok_kegiatan_id' => $group->id, 'tanggal_mulai' => '2025-02-01']),
            fn () => DB::table('keanggotaan_poktan')->where('id', $old->id)->update(['dibatalkan_at' => now()]),
        ] as $operation) {
            try {
                $operation();
                $this->fail('Expected MySQL constraint rejection.');
            } catch (QueryException $exception) {
                $this->assertContains($exception->errorInfo[1], [1062, 1452, 3819]);
            }
        }
        app(PoktanService::class)->cancel($old->id, 'Entri keliru');
        KeanggotaanPoktan::factory()->create(['kader_id' => $old->kader_id, 'kelompok_kegiatan_id' => $group->id]);
        $this->assertSame(1, KeanggotaanPoktan::active()->count());
    }

    public function test_balai_midnight_dates_and_audit_redaction_for_membership_reasons(): void
    {
        $group = $this->group(['no_hp_ketua' => '081234567890', 'alamat_sekretariat' => 'Jalan Contoh Sintetis 99']);
        $kader = Kader::factory()->create();
        $service = app(PoktanService::class);
        $this->travelTo(CarbonImmutable::parse('2026-11-16 15:59:59 UTC'));
        $data = $this->membership($kader, $group, '2026-11-17');
        $this->rejects(fn () => $service->assign($data), 'tanggal_mulai');
        $this->travelTo(CarbonImmutable::parse('2026-11-16 16:00:00 UTC'));
        $old = $service->assign($data);
        $this->rejects(fn () => $service->end($old->id, ['tanggal_berakhir' => '2026-11-18', 'alasan_berakhir' => 'Selesai']), 'tanggal_berakhir');
        $service->cancel($old->id, 'Koreksi '.$kader->nik.' '.$group->no_hp_ketua.' '.$group->alamat_sekretariat);
        $audit = AuditLog::where('aksi', 'poktan.membership_cancelled')->sole();
        $json = json_encode($audit->attributesToArray());
        $this->assertStringNotContainsString($kader->nik, $json);
        $this->assertStringNotContainsString($group->no_hp_ketua, $json);
        $this->assertStringNotContainsString($group->alamat_sekretariat, $json);
    }

    public function test_delete_unused_group_is_audited_and_cancelled_history_still_restricts_delete(): void
    {
        $group = $this->group();
        $service = app(PoktanService::class);
        $service->delete($group->id);
        $this->assertModelMissing($group);
        $this->assertSame('poktan.group_deleted', AuditLog::sole()->aksi);
        $used = KelompokKegiatan::factory()->create(['desa_kelurahan_kode' => $group->desa_kelurahan_kode]);
        $old = $service->assign($this->membership(Kader::factory()->create(), $used));
        $service->cancel($old->id, 'Keliru');
        $service->save(['status_aktif' => false], 'BKB', $used->id);
        $this->assertSame(0, $used->keanggotaan()->active()->count());
        $this->expectException(AuthorizationException::class);
        $service->delete($used->id);
    }
}
