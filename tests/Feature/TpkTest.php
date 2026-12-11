<?php

namespace Tests\Feature;

use App\AuditFailure;
use App\AuditService;
use App\Filament\Admin\Pages\PendataanTpk;
use App\Models\AuditLog;
use App\Models\DesaKelurahan;
use App\Models\Kader;
use App\Models\KeanggotaanPoktan;
use App\Models\KeanggotaanTpk;
use App\Models\KelompokKegiatan;
use App\Models\PenugasanKaderWilayah;
use App\Models\TimTpk;
use App\Models\User;
use App\TpkService;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Auth\SessionGuard;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\Process\InputStream;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class TpkTest extends TestCase
{
    use DatabaseTruncation;

    protected function beforeTruncatingDatabase(): void
    {
        $this->assertTrue($this->app->environment('testing'));
        $this->assertSame('db_sikad_balai_testing', DB::connection()->getDatabaseName());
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

    public function test_admin_manages_team_and_slot_periods(): void
    {
        config(['audit.hmac_key' => 'base64:'.base64_encode(str_repeat('s', 32)), 'audit.key_version' => 'synthetic-v1']);
        $admin = User::factory()->create(['status_aktif' => true, 'wajib_ganti_password' => false]);
        /** @var SessionGuard $guard */
        $guard = auth()->guard('web');
        $this->actingAs($admin, 'web')->withSession([
            'auth_activity_web' => now()->getTimestamp(),
            'password_hash_web' => $guard->hashPasswordForCookie($admin->password),
        ]);
        $village = DesaKelurahan::factory()->create();
        $secondVillage = DesaKelurahan::factory()->create(['kecamatan_kode' => $village->kecamatan_kode]);
        $outside = DesaKelurahan::factory()->create();
        config(['balai.kecamatan_kode' => $village->kecamatan_kode]);
        $first = Kader::factory()->create();
        $second = Kader::factory()->create();
        $service = app(TpkService::class);
        $this->rejects(fn () => $service->bentuk($outside->kode, '2025-01-01'), 'desa_kelurahan_kode');
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(PendataanTpk::class)
            ->callAction(TestAction::make('bentuk')->table(), ['desa_kelurahan_kode' => $village->kode, 'tanggal_mulai' => '2025-01-01'])
            ->assertHasNoActionErrors();
        $team = TimTpk::sole();
        $this->get('/admin/pendataan-tpk')->assertOk()->assertSee($village->nama)->assertSee('Kosong');
        $this->rejects(fn () => $service->bentuk($village->kode, '2025-02-01'), 'tanggal_mulai');

        $service->bentuk($secondVillage->kode, '2025-01-01');
        $anotherTeam = TimTpk::where('desa_kelurahan_kode', $secondVillage->kode)->sole();
        Livewire::test(PendataanTpk::class)
            ->callAction(TestAction::make('isi_pkk')->table($team), [
                'ganti_id' => 'isi', 'kader_id' => $first->id, 'tanggal_mulai' => '2025-01-01',
            ])->assertHasNoActionErrors();
        $group = KelompokKegiatan::factory()->create(['desa_kelurahan_kode' => $village->kode]);
        KeanggotaanPoktan::factory()->create(['kader_id' => $first->id, 'kelompok_kegiatan_id' => $group->id]);
        PenugasanKaderWilayah::factory()->create(['kader_id' => $first->id, 'desa_kelurahan_kode' => $village->kode]);
        $this->rejects(fn () => $service->isi($team->id, 'bidan', $second->id, '2024-12-31'), 'tanggal_mulai');

        $old = KeanggotaanTpk::sole();
        $this->rejects(fn () => $service->isi($team->id, 'pkk', $second->id, '2025-02-01'), 'tanggal_mulai');
        $this->rejects(fn () => $service->isi($anotherTeam->id, 'kb', $first->id, '2025-02-01'), 'tanggal_mulai');
        $this->rejects(fn () => $service->tutup($team->id, null, '2025-02-01', 'Akhir tim'), 'tanggal_berakhir');
        $this->mock(AuditService::class)->shouldReceive('record')->once()->andThrow(new AuditFailure);
        try {
            $service->isi($team->id, 'pkk', $second->id, '2025-02-01', $old->id);
            $this->fail('Expected audit failure.');
        } catch (AuditFailure) {
            $this->assertNull($old->fresh()->tanggal_berakhir);
            $this->assertSame(1, KeanggotaanTpk::count());
        }
        $this->app->forgetInstance(AuditService::class);
        $service->isi($team->id, 'pkk', $second->id, '2025-02-01', $old->id);
        $this->assertSame('2025-01-31', $old->fresh()->tanggal_berakhir->toDateString());
        $current = KeanggotaanTpk::where('kader_id', $second->id)->sole();
        $service->tutup($team->id, $current->id, null, 'Entri keliru');
        $this->assertNotNull($current->fresh()->dibatalkan_at);
        $service->tutup($team->id, null, '2025-02-01', 'Akhir tim');
        $this->rejects(fn () => $service->bentuk($village->kode, '2025-02-01'), 'tanggal_mulai');
        $service->bentuk($village->kode, '2025-02-02');
        $this->assertSame('pkk', AuditLog::where('aksi', 'tpk.member_created')->firstOrFail()->data_sesudah['peran']);
    }

    public function test_concurrent_admins_cannot_fill_the_same_slot(): void
    {
        $village = DesaKelurahan::factory()->create();
        $team = TimTpk::query()->forceCreate(['desa_kelurahan_kode' => $village->kode, 'tanggal_mulai' => '2025-01-01']);
        $connection = config('database.connections.mysql');
        $workers = [];
        $inputs = [];
        try {
            foreach (['hold', 'plain'] as $mode) {
                $actor = User::factory()->create(['status_aktif' => true, 'wajib_ganti_password' => false]);
                $kader = Kader::factory()->create();
                $input = new InputStream;
                $inputs[] = $input;
                $worker = new Process([
                    PHP_BINARY, base_path('tests/Fixtures/poktan_worker.php'), (string) $actor->id,
                    'isiTpk', (string) $kader->id, '', (string) $team->id, $village->kecamatan_kode, $mode, 'kecamatan',
                ], base_path(), [
                    'APP_ENV' => 'testing', 'DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'db_sikad_balai_testing',
                    'DB_HOST' => (string) $connection['host'], 'DB_PORT' => (string) $connection['port'],
                    'DB_USERNAME' => (string) $connection['username'], 'DB_PASSWORD' => (string) $connection['password'],
                    'DB_URL' => '', 'SESSION_DRIVER' => 'array',
                ], $input, 45);
                $workers[] = $worker;
                $worker->start();
                $this->assertTrue($worker->waitUntil(fn (string $type, string $output): bool => str_contains($output, "READY\n")));
            }

            $inputs[0]->write("go\n");
            $this->assertTrue($workers[0]->waitUntil(fn (string $type, string $output): bool => str_contains($output, "LOCKED\n")));
            $inputs[1]->write("go\n");
            $this->assertTrue($workers[1]->waitUntil(fn (string $type, string $output): bool => str_contains($output, "BEGIN\n")));
            $inputs[0]->write("commit\n");
            $this->assertSame(0, $workers[0]->wait(), $workers[0]->getOutput().$workers[0]->getErrorOutput());
            $this->assertSame(2, $workers[1]->wait(), $workers[1]->getOutput().$workers[1]->getErrorOutput());
            $this->assertDatabaseCount('keanggotaan_tpk', 1);
            $this->assertDatabaseCount('audit_logs', 1);
        } finally {
            foreach ($inputs as $input) {
                $input->close();
            }
            foreach ($workers as $worker) {
                if ($worker->isRunning()) {
                    $worker->stop(1);
                }
            }
        }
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
}
