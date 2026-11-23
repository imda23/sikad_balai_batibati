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
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class KaderTest extends TestCase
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

    private function village(): DesaKelurahan
    {
        $this->actingAs(User::factory()->create(['status_aktif' => true, 'wajib_ganti_password' => false]));
        $village = DesaKelurahan::factory()->inBatiBati()->create();
        config(['balai.kecamatan_kode' => $village->kecamatan_kode]);

        return $village;
    }

    private function rejects(callable $operation, string $field): void
    {
        try {
            $operation();
            $this->fail('Expected validation.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($field, $exception->errors());
        }
    }

    /** @return array<string, mixed> */
    private function assignment(Kader $kader, DesaKelurahan $village, string $start = '2025-01-01'): array
    {
        return ['kader_id' => $kader->id, 'jenis_penugasan' => 'PPKBD', 'desa_kelurahan_kode' => $village->kode, 'rw_id' => null, 'tanggal_mulai' => $start, 'alasan' => 'Riwayat sintetis'];
    }

    public function test_identity_k06_optional_normalization_nik_correction_and_redacted_audit(): void
    {
        $village = $this->village();
        $service = app(KaderService::class);
        $data = Kader::factory()->for($village, 'desaKelurahanDomisili')->raw(['jenis_kelamin' => 'Perempuan', 'no_telepon' => ' ', 'rw_domisili' => 'bebas 001']);
        $outside = Kader::factory()->raw();
        $this->rejects(fn () => $service->save($outside), 'desa_kelurahan_domisili_kode');
        $kader = $service->save($data);
        $this->assertNull($kader->no_telepon);
        $this->assertSame('bebas 001', $kader->rw_domisili);
        $this->rejects(fn () => $service->save(['nik' => '0000000000000001'], $kader->id), 'alasan');
        $service->save(['nik' => '0000000000000001', 'no_telepon' => '+620001234567', 'alamat_lengkap_tambahan' => 'Lokasi privat sintetis', 'alasan' => 'Koreksi dokumen'], $kader->id);
        $audit = AuditLog::where('aksi', 'kader.updated')->sole();
        $this->assertNotSame($audit->data_sebelum['nik']['hmac'], $audit->data_sesudah['nik']['hmac']);
        $this->assertTrue($audit->data_sesudah['nik']['berubah']);
        $service->assign(array_replace($this->assignment($kader, $village), ['alasan' => 'Koreksi Lokasi privat sintetis +620001234567']));
        foreach (['0000000000000001', '+620001234567', 'Lokasi privat sintetis'] as $secret) {
            $this->assertStringNotContainsString($secret, AuditLog::all()->toJson());
        }
        foreach (['nik', 'nama_lengkap', 'jenis_kelamin', 'tanggal_lahir', 'provinsi_domisili_kode', 'kabupaten_kota_domisili_kode', 'kecamatan_domisili_kode', 'desa_kelurahan_domisili_kode'] as $field) {
            $this->rejects(fn () => $service->save([$field => ''], $kader->id), $field);
        }
        $this->rejects(fn () => $service->save(['jenis_kelamin' => 'bebas'], $kader->id), 'jenis_kelamin');
        $this->rejects(fn () => $service->save(['no_telepon' => 'abc'], $kader->id), 'no_telepon');
        $this->rejects(fn () => $service->save(['desa_kelurahan_domisili_kode' => DesaKelurahan::factory()->create()->kode], $kader->id), 'desa_kelurahan_domisili_kode');
        $this->rejects(fn () => $service->save(array_replace($data, ['nik' => '0000000000000001'])), 'nik');
        $service->save(['no_telepon' => ' ', 'alamat_lengkap_tambahan' => '', 'tempat_lahir' => "\u{00a0}"], $kader->id);
        $this->assertNull($kader->fresh()->no_telepon);
        $this->assertNull($kader->fresh()->tempat_lahir);
        $this->assertNull($kader->fresh()->alamat_lengkap_tambahan);
        $this->assertSame('bebas 001', $kader->fresh()->rw_domisili);
    }

    public function test_single_active_kader_and_target_with_inclusive_historical_overlap(): void
    {
        $village = $this->village();
        $other = DesaKelurahan::factory()->for($village->kecamatan, 'kecamatan')->create();
        $kader = Kader::factory()->create();
        $second = Kader::factory()->create();
        $service = app(KaderService::class);
        $old = $service->assign($this->assignment($kader, $village));
        $this->rejects(fn () => $service->assign($this->assignment($kader, $other)), 'tanggal_mulai');
        $this->rejects(fn () => $service->assign($this->assignment($second, $village)), 'tanggal_mulai');
        $service->end($old->id, ['tanggal_berakhir' => '2025-01-31', 'alasan_berakhir' => 'Selesai']);
        $this->rejects(fn () => $service->assign($this->assignment($second, $village, '2025-01-31')), 'tanggal_mulai');
        $this->rejects(fn () => $service->assign($this->assignment($kader, $other, '2025-01-31')), 'tanggal_mulai');
        $new = $service->assign($this->assignment($second, $village, '2025-02-01'));
        $this->assertSame('PPKBD', AuditLog::where('aksi', 'kader.assignment_created')->latest('id')->first()->data_sesudah['jenis_penugasan']);
        $this->assertSame(1, PenugasanKaderWilayah::active()->count());
        $service->save(['nik' => '0000000000000002', 'alasan' => 'Koreksi NIK'], $second->id);
        $this->assertSame($second->id, $new->fresh()->kader_id);
    }

    public function test_atomic_replacement_h_minus_one_and_same_start_rejection(): void
    {
        $village = $this->village();
        $first = Kader::factory()->create();
        $second = Kader::factory()->create();
        $service = app(KaderService::class);
        $old = $service->assign($this->assignment($first, $village));
        $this->rejects(fn () => $service->replace($old->id, $this->assignment($second, $village)), 'tanggal_mulai');
        $new = $service->replace($old->id, $this->assignment($second, $village, '2025-02-01'));
        $this->assertSame('2025-01-31', $old->fresh()->tanggal_berakhir->toDateString());
        $this->assertSame($second->id, $new->kader_id);
        $this->assertSame($first->id, $old->fresh()->kader_id);
        $this->assertSame(2, PenugasanKaderWilayah::count());
        $this->assertSame(3, AuditLog::count());
    }

    public function test_t34_transfer_between_roles_and_rws_rejects_occupied_target(): void
    {
        $village = $this->village();
        $other = DesaKelurahan::factory()->for($village->kecamatan, 'kecamatan')->create();
        $rw = Rw::factory()->create(['desa_kelurahan_kode' => $other->kode]);
        $rw2 = Rw::factory()->create(['desa_kelurahan_kode' => $other->kode]);
        $kader = Kader::factory()->create();
        $service = app(KaderService::class);
        $old = $service->assign($this->assignment($kader, $village));
        $sub = array_replace($this->assignment($kader, $other, '2025-02-01'), ['jenis_penugasan' => 'SUB_PPKBD', 'desa_kelurahan_kode' => null, 'rw_id' => $rw->id]);
        $next = $service->transfer($old->id, $sub);
        $this->assertSame('2025-01-31', $old->fresh()->tanggal_berakhir->toDateString());
        $next2 = $service->transfer($next->id, array_replace($sub, ['rw_id' => $rw2->id, 'tanggal_mulai' => '2025-03-01']));
        $occupied = $service->assign($this->assignment(Kader::factory()->create(), $village, '2025-02-01'));
        $this->rejects(fn () => $service->transfer($next2->id, $this->assignment($kader, $village, '2025-04-01')), 'tanggal_mulai');
        $this->assertNull($next2->fresh()->tanggal_berakhir);
        $service->end($occupied->id, ['tanggal_berakhir' => '2025-03-31', 'alasan_berakhir' => 'Selesai']);
        $final = $service->transfer($next2->id, $this->assignment($kader, $village, '2025-04-01'));
        $this->assertSame('PPKBD', $final->jenis_penugasan);
        $this->assertSame(4, $kader->penugasanWilayah()->count());
    }

    public function test_t44_t48_correct_cancel_and_replacement_preserve_history(): void
    {
        $village = $this->village();
        $kader = Kader::factory()->create();
        $service = app(KaderService::class);
        $old = $service->assign($this->assignment($kader, $village));
        $this->rejects(fn () => $service->correct($old->id, ['tanggal_mulai' => '2024-12-01', 'alasan' => ' ']), 'alasan');
        $this->rejects(fn () => $service->correct($old->id, ['kader_id' => 999, 'alasan' => 'Koreksi']), 'input');
        $service->correct($old->id, ['tanggal_mulai' => '2024-12-01', 'alasan' => 'Koreksi']);
        $this->rejects(fn () => $service->cancel($old->id, ' '), 'alasan_pembatalan');
        $service->cancel($old->id, 'Entri keliru');
        $this->assertSame('2024-12-01', $old->fresh()->tanggal_mulai->toDateString());
        $this->assertNull($old->fresh()->tanggal_berakhir);
        $this->assertSame($kader->id, $old->fresh()->kader_id);
        $this->rejects(fn () => $service->cancel($old->id, 'Ulang'), 'record');
        $this->rejects(fn () => $service->correct($old->id, ['tanggal_mulai' => '2024-01-01', 'alasan' => 'Koreksi']), 'record');
        $service->assign($this->assignment($kader, $village));
        $this->assertSame(1, PenugasanKaderWilayah::active()->count());
        $this->assertSame(2, PenugasanKaderWilayah::count());
        $audit = AuditLog::where('aksi', 'kader.assignment_cancelled')->sole();
        $this->assertSame(auth()->id(), $audit->user_id);
        $this->assertNull($audit->data_sebelum['dibatalkan_at']);
        $this->assertNotNull($audit->data_sesudah['dibatalkan_at']);
    }

    public function test_correction_rejects_overlap_and_target_or_kader_tampering(): void
    {
        $village = $this->village();
        $service = app(KaderService::class);
        $old = $service->assign($this->assignment(Kader::factory()->create(), $village));
        $service->end($old->id, ['tanggal_berakhir' => '2025-01-31', 'alasan_berakhir' => 'Selesai']);
        $new = $service->assign($this->assignment(Kader::factory()->create(), $village, '2025-02-01'));
        $this->rejects(fn () => $service->correct($old->id, ['tanggal_berakhir' => '2025-02-01', 'alasan' => 'Koreksi']), 'tanggal_mulai');
        $this->rejects(fn () => $service->correct($new->id, ['tanggal_mulai' => '2025-01-31', 'alasan' => 'Koreksi']), 'tanggal_mulai');
        $this->assertSame('2025-01-31', $old->fresh()->tanggal_berakhir->toDateString());
    }

    public function test_scope_inactive_rw_kind_and_invalid_dates_are_rejected(): void
    {
        $village = $this->village();
        $service = app(KaderService::class);
        $data = $this->assignment(Kader::factory()->create(), $village);
        $this->rejects(fn () => $service->assign(array_replace($data, ['desa_kelurahan_kode' => DesaKelurahan::factory()->create()->kode])), 'desa_kelurahan_kode');
        $rw = Rw::factory()->create(['desa_kelurahan_kode' => $village->kode, 'status_aktif' => false]);
        $this->rejects(fn () => $service->assign(array_replace($data, ['jenis_penugasan' => 'SUB_PPKBD', 'desa_kelurahan_kode' => null, 'rw_id' => $rw->id])), 'rw_id');
        $this->rejects(fn () => $service->assign(array_replace($data, ['rw_id' => $rw->id])), 'rw_id');
        $this->rejects(fn () => $service->assign(array_replace($data, ['jenis_penugasan' => 'lain'])), 'jenis_penugasan');
        foreach (['2099-01-01', '2025-02-30', ''] as $date) {
            $this->rejects(fn () => $service->assign(array_replace($data, ['tanggal_mulai' => $date])), 'tanggal_mulai');
        }
        $this->rejects(fn () => $service->assign(array_replace($data, ['alasan' => ' '])), 'alasan');
        $this->assertDatabaseCount('penugasan_kader_wilayah', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_t37_t50_t51_balai_midnight_and_future_or_inverted_dates(): void
    {
        $village = $this->village();
        $service = app(KaderService::class);
        $this->travelTo(CarbonImmutable::parse('2026-11-15 15:59:59 UTC'));
        $data = $this->assignment(Kader::factory()->create(), $village, '2026-11-16');
        $this->rejects(fn () => $service->assign($data), 'tanggal_mulai');
        $this->travelTo(CarbonImmutable::parse('2026-11-15 16:00:00 UTC'));
        $record = $service->assign($data);
        foreach (['2026-11-17', '2026-11-15'] as $date) {
            $this->rejects(fn () => $service->end($record->id, ['tanggal_berakhir' => $date, 'alasan_berakhir' => 'Selesai']), 'tanggal_berakhir');
        }
        $this->rejects(fn () => $service->correct($record->id, ['tanggal_mulai' => '2026-11-17', 'alasan' => 'Koreksi']), 'tanggal_mulai');
        $this->rejects(fn () => $service->correct($record->id, ['tanggal_berakhir' => '2026-11-17', 'alasan' => 'Koreksi', 'alasan_berakhir' => 'Selesai']), 'tanggal_berakhir');
        $service->end($record->id, ['tanggal_berakhir' => '2026-11-16', 'alasan_berakhir' => 'Selesai']);
        $this->rejects(fn () => $service->assign($data), 'tanggal_mulai');
    }

    public function test_audit_failure_rolls_back_all_domain_mutations(): void
    {
        $village = $this->village();
        $kader = Kader::factory()->create();
        $other = Kader::factory()->create();
        $unused = Kader::factory()->create();
        $target = DesaKelurahan::factory()->for($village->kecamatan, 'kecamatan')->create();
        $record = PenugasanKaderWilayah::factory()->create(['kader_id' => $kader->id, 'desa_kelurahan_kode' => $village->kode]);
        $this->mock(AuditService::class)->shouldReceive('record')->andThrow(new AuditFailure);
        $service = app(KaderService::class);
        foreach ([
            fn () => $service->save(['nama_lengkap' => 'Berubah'], $kader->id),
            fn () => $service->save(Kader::factory()->for($village, 'desaKelurahanDomisili')->raw(['jenis_kelamin' => 'Perempuan'])),
            fn () => $service->delete($unused->id),
            fn () => $service->assign($this->assignment($other, $target)),
            fn () => $service->end($record->id, ['tanggal_berakhir' => '2025-01-31', 'alasan_berakhir' => 'Selesai']),
            fn () => $service->cancel($record->id, 'Keliru'),
            fn () => $service->correct($record->id, ['tanggal_mulai' => '2024-01-01', 'alasan' => 'Koreksi']),
            fn () => $service->replace($record->id, $this->assignment($other, $village, '2025-02-01')),
            fn () => $service->transfer($record->id, $this->assignment($kader, $target, '2025-02-01')),
        ] as $operation) {
            try {
                $operation();
                $this->fail('Expected audit failure.');
            } catch (AuditFailure) {
                $this->assertDatabaseCount('kader', 3);
                $this->assertDatabaseCount('penugasan_kader_wilayah', 1);
                $this->assertDatabaseCount('audit_logs', 0);
                $this->assertNull($record->fresh()->tanggal_berakhir);
                $this->assertNull($record->fresh()->dibatalkan_at);
                $this->assertSame('2025-01-01', $record->fresh()->tanggal_mulai->toDateString());
                $this->assertNotSame('Berubah', $kader->fresh()->nama_lengkap);
            }
        }
    }

    public function test_stale_inactive_forced_and_non_admin_users_cannot_mutate(): void
    {
        $village = $this->village();
        $kader = Kader::factory()->create();
        $record = PenugasanKaderWilayah::factory()->create(['kader_id' => $kader->id, 'desa_kelurahan_kode' => $village->kode]);
        foreach (['kader', 'inactive', 'forced'] as $state) {
            $user = $state === 'kader' ? User::factory()->forKader()->create(['wajib_ganti_password' => false]) : User::factory()->create(['status_aktif' => true, 'wajib_ganti_password' => false]);
            $this->actingAs($user);
            if ($state !== 'kader') {
                User::whereKey($user->id)->update($state === 'inactive' ? ['status_aktif' => false] : ['wajib_ganti_password' => true]);
            }
            foreach ([fn () => app(KaderService::class)->save(['nama_lengkap' => 'Berubah'], $kader->id), fn () => app(KaderService::class)->cancel($record->id, 'Keliru')] as $operation) {
                try {
                    $operation();
                    $this->fail('Expected denial.');
                } catch (AuthorizationException) {
                    $this->assertNull($record->fresh()->dibatalkan_at);
                    $this->assertDatabaseCount('audit_logs', 0);
                }
            }
        }
    }

    public function test_replacement_at_balai_midnight_uses_the_previous_local_calendar_day(): void
    {
        $village = $this->village();
        $this->travelTo(CarbonImmutable::parse('2026-11-15 15:59:59 UTC'));
        $service = app(KaderService::class);
        $old = $service->assign($this->assignment(Kader::factory()->create(), $village, '2026-11-15'));
        $new = $this->assignment(Kader::factory()->create(), $village, '2026-11-16');
        $this->rejects(fn () => $service->replace($old->id, $new), 'tanggal_mulai');
        $this->assertNull($old->fresh()->tanggal_berakhir);
        $this->travelTo(CarbonImmutable::parse('2026-11-15 16:00:00 UTC'));
        $replacement = $service->replace($old->id, $new);
        $this->assertSame('2026-11-15', $old->fresh()->tanggal_berakhir->toDateString());
        $this->assertSame('2026-11-16', $replacement->tanggal_mulai->toDateString());
        $this->assertSame(1, PenugasanKaderWilayah::active()->count());
    }

    public function test_only_unused_identity_can_be_deleted(): void
    {
        $village = $this->village();
        $service = app(KaderService::class);
        $unused = Kader::factory()->create();
        $service->delete($unused->id);
        $this->assertModelMissing($unused);
        $used = Kader::factory()->create();
        $record = $service->assign($this->assignment($used, $village));
        $service->cancel($record->id, 'Entri keliru');
        $this->expectException(AuthorizationException::class);
        $service->delete($used->id);
    }
}
