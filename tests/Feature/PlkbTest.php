<?php

namespace Tests\Feature;

use App\AuditFailure;
use App\AuditService;
use App\Models\AuditLog;
use App\Models\DesaKelurahan;
use App\Models\Kader;
use App\Models\PenugasanPlkb;
use App\Models\Plkb;
use App\Models\User;
use App\PlkbService;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PlkbTest extends TestCase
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
        $village = DesaKelurahan::factory()->create();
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

    public function test_identity_validation_normalization_reason_and_redacted_audit(): void
    {
        $this->village();
        $service = app(PlkbService::class);
        $data = Plkb::factory()->raw();
        $data['nip'] = '   ';
        $plkb = $service->save($data);
        $this->assertNull($plkb->nip);
        $service->save(['pangkat_golongan' => ' ', 'nama_lengkap' => 'Petugas Sintetis'], $plkb->id);
        $this->assertNull($plkb->fresh()->pangkat_golongan);
        $this->rejects(fn () => $service->save(['nik' => '0000000000000001'], $plkb->id), 'alasan');
        $service->save(['nik' => '0000000000000001', 'no_hp' => '000001234567', 'alamat' => 'Lokasi Uji Rahasia', 'alasan' => 'Koreksi identitas'], $plkb->id);
        $json = AuditLog::all()->toJson();
        foreach (['0000000000000001', '000001234567', 'Lokasi Uji Rahasia'] as $secret) {
            $this->assertStringNotContainsString($secret, $json);
        }
        $this->assertSame('000001234567', $plkb->fresh()->no_hp);
        $duplicate = array_replace($data, ['nik' => $plkb->fresh()->nik]);
        $this->rejects(fn () => $service->save($duplicate), 'nik');
        foreach (['nama_lengkap', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'alamat', 'no_hp', 'jabatan', 'status_kepegawaian', 'tanggal_mulai_tugas'] as $field) {
            $this->rejects(fn () => $service->save([$field => ''], $plkb->id), $field);
        }
        $this->rejects(fn () => $service->save(['id' => 999], $plkb->id), 'input');
    }

    public function test_many_to_many_overlap_end_reassign_cancel_and_deactivate(): void
    {
        $village = $this->village();
        $other = DesaKelurahan::factory()->for($village->kecamatan, 'kecamatan')->create();
        $plkb = Plkb::factory()->create();
        $second = Plkb::factory()->create();
        $service = app(PlkbService::class);
        $data = ['plkb_id' => $plkb->id, 'desa_kelurahan_kode' => $village->kode, 'tanggal_mulai' => '2025-01-01', 'alasan' => 'Pencatatan riwayat'];
        $assignment = $service->assign($data);
        $this->assertSame('2025-01-01', AuditLog::sole()->data_sesudah['tanggal_mulai']);
        $service->assign(array_replace($data, ['desa_kelurahan_kode' => $other->kode]));
        $service->assign(array_replace($data, ['plkb_id' => $second->id]));
        $this->assertSame(3, PenugasanPlkb::active()->count());
        $this->rejects(fn () => $service->assign($data), 'tanggal_mulai');
        $this->rejects(fn () => $service->save(['status_aktif' => false], $plkb->id), 'status_aktif');
        $service->end($assignment->id, ['tanggal_berakhir' => '2025-01-31', 'alasan_berakhir' => 'Selesai']);
        $this->rejects(fn () => $service->assign(array_replace($data, ['tanggal_mulai' => '2025-01-31'])), 'tanggal_mulai');
        $replacement = $service->assign(array_replace($data, ['tanggal_mulai' => '2025-02-01']));
        $service->cancel($replacement->id, 'Salah memilih desa');
        $this->assertNotNull($replacement->fresh()->dibatalkan_at);
        $this->assertSame('2025-02-01', $replacement->fresh()->tanggal_mulai->format('Y-m-d'));
        $this->assertSame($plkb->id, $replacement->fresh()->plkb_id);
        $this->rejects(fn () => $service->end($replacement->id, ['tanggal_berakhir' => '2025-02-02', 'alasan_berakhir' => 'Selesai']), 'record');
        $this->rejects(fn () => $service->cancel($replacement->id, 'Ulang'), 'record');
        foreach ($plkb->penugasan()->active()->get() as $active) {
            $service->cancel($active->id, 'Entri keliru');
        }
        $service->save(['status_aktif' => false], $plkb->id);
        $this->assertFalse($plkb->fresh()->status_aktif);
        $this->rejects(fn () => $service->assign($data), 'plkb_id');
        foreach (['update', 'delete', 'restore'] as $ability) {
            $this->assertFalse(Gate::allows($ability, $replacement));
        }
        $this->assertFalse(Gate::allows('delete', $plkb));
    }

    public function test_dates_reasons_and_foreign_village_are_validated_without_partial_mutation(): void
    {
        $village = $this->village();
        $plkb = Plkb::factory()->create();
        $service = app(PlkbService::class);
        $data = ['plkb_id' => $plkb->id, 'desa_kelurahan_kode' => $village->kode, 'tanggal_mulai' => '2025-01-01', 'alasan' => 'Riwayat'];
        foreach (['2025-02-30', '2099-01-01', ''] as $date) {
            $this->rejects(fn () => $service->assign(array_replace($data, ['tanggal_mulai' => $date])), 'tanggal_mulai');
        }
        $this->rejects(fn () => $service->assign(array_replace($data, ['alasan' => ' '])), 'alasan');
        $this->rejects(fn () => $service->assign(array_replace($data, ['desa_kelurahan_kode' => DesaKelurahan::factory()->create()->kode])), 'desa_kelurahan_kode');
        $this->assertDatabaseCount('penugasan_plkb', 0);
        $this->assertDatabaseCount('audit_logs', 0);
        $assignment = $service->assign($data);
        foreach (['2024-12-31', '2099-01-01', '2025-02-30'] as $date) {
            $this->rejects(fn () => $service->end($assignment->id, ['tanggal_berakhir' => $date, 'alasan_berakhir' => 'Selesai']), 'tanggal_berakhir');
        }
        $this->rejects(fn () => $service->cancel($assignment->id, ' '), 'alasan_pembatalan');
        $this->assertNull($assignment->fresh()->tanggal_berakhir);
        $this->assertNull($assignment->fresh()->dibatalkan_at);
    }

    public function test_audit_failure_rolls_back_all_domain_operations(): void
    {
        $village = $this->village();
        $plkb = Plkb::factory()->create();
        $unused = Plkb::factory()->create();
        $assignment = PenugasanPlkb::factory()->create(['plkb_id' => $plkb->id, 'desa_kelurahan_kode' => $village->kode]);
        $this->mock(AuditService::class)->shouldReceive('record')->andThrow(new AuditFailure);
        $service = app(PlkbService::class);
        foreach ([
            fn () => $service->save(['nama_lengkap' => 'Berubah'], $plkb->id),
            fn () => $service->save(Plkb::factory()->raw()),
            fn () => $service->assign(['plkb_id' => $unused->id, 'desa_kelurahan_kode' => $village->kode, 'tanggal_mulai' => '2025-01-01', 'alasan' => 'Riwayat']),
            fn () => $service->end($assignment->id, ['tanggal_berakhir' => '2026-01-01', 'alasan_berakhir' => 'Selesai']),
            fn () => $service->cancel($assignment->id, 'Keliru'),
            fn () => $service->delete($unused->id),
        ] as $operation) {
            try {
                $operation();
                $this->fail('Expected audit failure.');
            } catch (AuditFailure) {
                $this->assertDatabaseCount('plkb', 2);
                $this->assertDatabaseCount('penugasan_plkb', 1);
                $this->assertDatabaseCount('audit_logs', 0);
                $this->assertNotSame('Berubah', $plkb->fresh()->nama_lengkap);
                $this->assertNull($assignment->fresh()->tanggal_berakhir);
                $this->assertNull($assignment->fresh()->dibatalkan_at);
            }
        }
    }

    public function test_non_admin_stale_admin_and_forced_change_cannot_mutate(): void
    {
        $village = $this->village();
        $plkb = Plkb::factory()->create();
        $assignment = PenugasanPlkb::factory()->create(['plkb_id' => $plkb->id, 'desa_kelurahan_kode' => $village->kode]);
        foreach (['kader', 'inactive', 'forced'] as $state) {
            $user = $state === 'kader' ? User::factory()->create(['role' => 'kader', 'kader_id' => Kader::factory(), 'wajib_ganti_password' => false]) : User::factory()->create(['status_aktif' => true, 'wajib_ganti_password' => false]);
            $this->actingAs($user);
            if ($state !== 'kader') {
                User::whereKey($user->id)->update($state === 'inactive' ? ['status_aktif' => false] : ['wajib_ganti_password' => true]);
            }
            foreach ([fn () => app(PlkbService::class)->save(['nama_lengkap' => 'Berubah'], $plkb->id), fn () => app(PlkbService::class)->cancel($assignment->id, 'Keliru')] as $operation) {
                try {
                    $operation();
                    $this->fail('Expected denial.');
                } catch (AuthorizationException) {
                    $this->assertDatabaseCount('audit_logs', 0);
                    $this->assertNull($assignment->fresh()->dibatalkan_at);
                }
            }
        }
    }

    public function test_unused_delete_nip_uniqueness_and_assignment_reason_redaction(): void
    {
        $village = $this->village();
        $service = app(PlkbService::class);
        $plkb = $service->save(Plkb::factory()->raw(['nip' => '0001A', 'alamat' => 'Lokasi Privat Sintetis']));
        $this->rejects(fn () => $service->save(Plkb::factory()->raw(['nip' => '0001A'])), 'nip');
        $assignment = $service->assign(['plkb_id' => $plkb->id, 'desa_kelurahan_kode' => $village->kode, 'tanggal_mulai' => today()->toDateString()]);
        $service->cancel($assignment->id, 'Koreksi Lokasi Privat Sintetis');
        $audit = AuditLog::where('aksi', 'plkb.assignment_cancelled')->sole();
        $this->assertStringNotContainsString('Lokasi Privat Sintetis', $audit->toJson());
        $this->assertNotNull($audit->data_sesudah['dibatalkan_at']);
        $unused = $service->save(Plkb::factory()->raw());
        $service->delete($unused->id);
        $this->assertModelMissing($unused);
        $this->assertSame(1, AuditLog::where('aksi', 'plkb.deleted')->count());
    }

    public function test_dates_follow_balai_midnight_and_ending_today_remains_inclusive(): void
    {
        $village = $this->village();
        $this->travelTo(CarbonImmutable::parse('2026-11-15 16:30:00 UTC'));
        $this->assertSame('2026-11-16', today()->toDateString());
        $plkb = Plkb::factory()->create();
        $service = app(PlkbService::class);
        $data = ['plkb_id' => $plkb->id, 'desa_kelurahan_kode' => $village->kode, 'tanggal_mulai' => '2026-11-16'];
        $this->rejects(fn () => $service->assign(array_replace($data, ['tanggal_mulai' => '2026-11-17'])), 'tanggal_mulai');
        $assignment = $service->assign($data);
        $this->rejects(fn () => $service->end($assignment->id, ['tanggal_berakhir' => '2026-11-17', 'alasan_berakhir' => 'Selesai']), 'tanggal_berakhir');
        $service->end($assignment->id, ['tanggal_berakhir' => '2026-11-16', 'alasan_berakhir' => 'Selesai']);
        $this->assertSame(0, PenugasanPlkb::active()->count());
        $this->rejects(fn () => $service->assign($data), 'tanggal_mulai');
        $audit = AuditLog::where('aksi', 'plkb.assignment_ended')->sole();
        $this->assertSame(auth()->id(), $audit->user_id);
        $this->assertSame('2026-11-16', $audit->data_sesudah['tanggal_berakhir']);
        $this->assertSame(2, AuditLog::count());
    }
}
