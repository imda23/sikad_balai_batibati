<?php

namespace Tests\Feature;

use App\AuditFailure;
use App\LocalAreaService;
use App\Models\AuditLog;
use App\Models\DesaKelurahan;
use App\Models\KelompokKegiatan;
use App\Models\PenugasanKaderWilayah;
use App\Models\Rt;
use App\Models\Rw;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class LocalAreaTest extends TestCase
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

    private function village(): DesaKelurahan
    {
        $this->actingAs(User::factory()->create(['status_aktif' => true, 'wajib_ganti_password' => false]));
        $desa = DesaKelurahan::factory()->create();
        config(['balai.kecamatan_kode' => $desa->kecamatan_kode]);

        return $desa;
    }

    public function test_display_numbers_audit_and_unused_delete(): void
    {
        $desa = $this->village();
        $service = app(LocalAreaService::class);
        $rw = $service->saveRw(['desa_kelurahan_kode' => $desa->kode, 'nomor_rw' => ' 001 ', 'status_aktif' => true]);
        $this->assertSame('001', $rw->fresh()->nomor_rw);
        $service->saveRw(['nomor_rw' => '01'], $rw->id);
        $rt = $service->saveRt(['rw_id' => $rw->id, 'nomor_rt' => '01', 'status_aktif' => true]);
        $service->delete($rt);
        $service->delete($rw);
        $this->assertModelMissing($rt);
        $this->assertModelMissing($rw);
        $this->assertSame(5, AuditLog::count());
        $this->assertSame(auth()->id(), AuditLog::first()->user_id);
    }

    public function test_equivalent_numbers_conflict_on_create_update_and_move(): void
    {
        $desa = $this->village();
        $service = app(LocalAreaService::class);
        $rw = $service->saveRw(['desa_kelurahan_kode' => $desa->kode, 'nomor_rw' => '1', 'status_aktif' => true]);
        foreach (['01', ' 001 '] as $number) {
            $this->rejects(fn () => $service->saveRw(['desa_kelurahan_kode' => $desa->kode, 'nomor_rw' => $number, 'status_aktif' => true]), 'nomor_rw');
        }
        $other = $service->saveRw(['desa_kelurahan_kode' => $desa->kode, 'nomor_rw' => '02', 'status_aktif' => true]);
        $this->rejects(fn () => $service->saveRw(['nomor_rw' => '001'], $other->id), 'nomor_rw');
        $rt = $service->saveRt(['rw_id' => $rw->id, 'nomor_rt' => '01', 'status_aktif' => true]);
        $this->rejects(fn () => $service->saveRt(['rw_id' => $rw->id, 'nomor_rt' => '1', 'status_aktif' => true]), 'nomor_rt');
        $moving = $service->saveRt(['rw_id' => $other->id, 'nomor_rt' => '001', 'status_aktif' => true]);
        $this->rejects(fn () => $service->saveRt(['rw_id' => $rw->id], $moving->id), 'nomor_rt');
        $this->assertSame($other->id, $moving->fresh()->rw_id);
        $this->assertModelExists($rt);
    }

    public function test_used_parents_cannot_move_or_delete_including_inactive_groups(): void
    {
        $desa = $this->village();
        $target = DesaKelurahan::factory()->for($desa->kecamatan, 'kecamatan')->create();
        $rw = Rw::factory()->for($desa, 'desaKelurahan')->create();
        $other = Rw::factory()->for($target, 'desaKelurahan')->create();
        $rt = Rt::factory()->for($rw, 'rw')->create();
        KelompokKegiatan::factory()->create(['desa_kelurahan_kode' => $desa->kode, 'rw_id' => $rw->id, 'rt_id' => $rt->id, 'status_aktif' => false]);
        $service = app(LocalAreaService::class);
        $this->rejects(fn () => $service->saveRw(['desa_kelurahan_kode' => $target->kode], $rw->id), 'desa_kelurahan_kode');
        $this->rejects(fn () => $service->saveRt(['rw_id' => $other->id], $rt->id), 'rw_id');
        foreach ([$rw, $rt] as $record) {
            $this->rejects(fn () => $service->delete($record), 'record');
            $this->assertModelExists($record);
        }
    }

    public function test_ended_and_cancelled_assignments_keep_rw_parent_and_identity(): void
    {
        $desa = $this->village();
        $target = DesaKelurahan::factory()->for($desa->kecamatan, 'kecamatan')->create();
        foreach (['ended', 'cancelled'] as $state) {
            $rw = Rw::factory()->for($desa, 'desaKelurahan')->create();
            $history = PenugasanKaderWilayah::factory()->subPpkbd()->{$state}()->create(['rw_id' => $rw->id]);
            $service = app(LocalAreaService::class);
            $this->rejects(fn () => $service->saveRw(['desa_kelurahan_kode' => $target->kode], $rw->id), 'desa_kelurahan_kode');
            $this->rejects(fn () => $service->delete($rw), 'record');
            $service->saveRw(['status_aktif' => false], $rw->id);
            $this->assertSame($rw->id, $history->fresh()->rw_id);
            $this->assertSame($desa->kode, $rw->fresh()->desa_kelurahan_kode);
        }
    }

    public function test_unused_move_and_invalid_operational_hierarchy(): void
    {
        $desa = $this->village();
        $target = DesaKelurahan::factory()->for($desa->kecamatan, 'kecamatan')->create();
        $rw = Rw::factory()->for($desa, 'desaKelurahan')->create();
        $service = app(LocalAreaService::class);
        $service->saveRw(['desa_kelurahan_kode' => $target->kode], $rw->id);
        $this->assertSame($target->kode, $rw->fresh()->desa_kelurahan_kode);
        $outside = DesaKelurahan::factory()->create();
        $this->rejects(fn () => $service->saveRw(['desa_kelurahan_kode' => $outside->kode], $rw->id), 'desa_kelurahan_kode');
        $this->rejects(fn () => $service->saveRt(['rw_id' => 999999, 'nomor_rt' => '01', 'status_aktif' => true]), 'rw_id');
    }

    public function test_rw_status_preserves_children_and_rejects_ineligible_location(): void
    {
        $desa = $this->village();
        $rw = Rw::factory()->for($desa, 'desaKelurahan')->create();
        $active = Rt::factory()->for($rw, 'rw')->create(['status_aktif' => true]);
        $inactive = Rt::factory()->for($rw, 'rw')->create(['status_aktif' => false]);
        $service = app(LocalAreaService::class);
        $service->saveRw(['status_aktif' => false], $rw->id);
        $this->assertTrue($active->fresh()->status_aktif);
        $this->assertFalse($inactive->fresh()->status_aktif);
        $this->rejects(fn () => $service->validateLocation($desa->kode, $rw->id, $active->id), 'rw_id');
        $this->rejects(fn () => $service->saveRt(['rw_id' => $rw->id, 'nomor_rt' => '99', 'status_aktif' => true]), 'rw_id');
        $service->saveRw(['status_aktif' => true], $rw->id);
        $service->validateLocation($desa->kode, $rw->id, $active->id);
        $this->rejects(fn () => $service->validateLocation($desa->kode, $rw->id, $inactive->id), 'rt_id');
    }

    public function test_audit_failure_rolls_back_create_update_delete(): void
    {
        $desa = $this->village();
        $rw = Rw::factory()->for($desa, 'desaKelurahan')->create();
        DB::unprepared("CREATE TRIGGER f2_audit_fail BEFORE INSERT ON audit_logs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'synthetic failure'");
        try {
            $service = app(LocalAreaService::class);
            foreach ([fn () => $service->saveRw(['desa_kelurahan_kode' => $desa->kode, 'nomor_rw' => '99', 'status_aktif' => true]), fn () => $service->saveRw(['status_aktif' => false], $rw->id), fn () => $service->delete($rw)] as $operation) {
                try {
                    $operation();
                    $this->fail('Audit failure must reject mutation.');
                } catch (AuditFailure) {
                    $this->assertTrue($rw->fresh()->status_aktif);
                }
            }
            $this->assertDatabaseCount('rw', 1);
            $this->assertDatabaseCount('audit_logs', 0);
        } finally {
            DB::unprepared('DROP TRIGGER IF EXISTS f2_audit_fail');
        }
    }

    public function test_kader_inactive_and_forced_change_admin_cannot_mutate(): void
    {
        $desa = $this->village();
        foreach ([User::factory()->forKader()->create(), User::factory()->create(['status_aktif' => false]), User::factory()->create(['wajib_ganti_password' => true])] as $user) {
            $this->actingAs($user);
            try {
                app(LocalAreaService::class)->saveRw(['desa_kelurahan_kode' => $desa->kode, 'nomor_rw' => '1', 'status_aktif' => true]);
                $this->fail('Mutation allowed.');
            } catch (AuthorizationException) {
                $this->assertDatabaseCount('rw', 0);
            }
        }
    }

    private function rejects(callable $operation, string $field): void
    {
        try {
            $operation();
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($field, $exception->errors());

            return;
        }
        $this->fail('Invalid operation accepted: '.$field);
    }
}
