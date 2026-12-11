<?php

namespace Tests\Feature;

use App\Filament\Admin\Pages\RegisterR1Pus;
use App\Models\AuditLog;
use App\Models\DesaKelurahan;
use App\Models\PenugasanKaderWilayah;
use App\Models\PenugasanPlkb;
use App\Models\Rt;
use App\Models\Rw;
use App\Models\User;
use App\R1PusService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class R1PusTest extends TestCase
{
    use DatabaseTruncation;

    protected function beforeTruncatingDatabase(): void
    {
        $this->assertTrue($this->app->environment('testing'));
        $this->assertSame('db_sikad_balai_testing', DB::connection()->getDatabaseName());
    }

    public function test_ppkbd_submits_and_resubmits_after_return(): void
    {
        $desa = DesaKelurahan::factory()->create();
        $other = DesaKelurahan::factory()->create(['kecamatan_kode' => $desa->kecamatan_kode]);
        config(['balai.kecamatan_kode' => $desa->kecamatan_kode, 'balai.kader_panel_enabled' => true]);
        $kader = User::factory()->forKader()->create(['status_aktif' => true, 'wajib_ganti_password' => false]);
        PenugasanKaderWilayah::factory()->create([
            'kader_id' => $kader->kader_id, 'jenis_penugasan' => 'PPKBD', 'desa_kelurahan_kode' => $desa->kode,
            'rw_id' => null, 'tanggal_mulai' => today()->subDay(), 'tanggal_berakhir' => null,
        ]);
        $admin = User::factory()->create(['status_aktif' => true, 'wajib_ganti_password' => false]);
        $service = app(R1PusService::class);
        $this->actingAs($kader, 'web');
        $page = app(\App\Filament\Kader\Pages\RegisterR1Pus::class);
        $this->assertTrue($page::canAccess());
        $this->assertSame($desa->kode, $page->desa()->sole()->kode);
        $period = now()->format('Y-m');
        try {
            $service->submit($other->kode, $period, ['pus' => 1]);
            $this->fail('Submission for another village was accepted.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
        $rw = Rw::factory()->create(['desa_kelurahan_kode' => $desa->kode, 'nomor_rw' => '005']);
        $rt = Rt::factory()->create(['rw_id' => $rw->id, 'nomor_rt' => '008']);
        $otherRw = Rw::factory()->create(['desa_kelurahan_kode' => $other->kode]);
        $otherRt = Rt::factory()->create(['rw_id' => $otherRw->id]);
        $assignment = PenugasanPlkb::factory()->create(['desa_kelurahan_kode' => $desa->kode]);
        $outsideAssignment = PenugasanPlkb::factory()->create(['desa_kelurahan_kode' => $other->kode]);
        $row = [
            'rw_id' => $rw->id, 'rt_id' => $rt->id,
            'nik_suami' => '0000000000000001', 'nama_suami' => 'Suami Sintetis',
            'nik_istri' => '0000000000000002', 'nama_istri' => 'Istri Sintetis',
            'jkn' => 'pbi', 'hasil' => 'iud', 'tempat' => 'pemerintah',
        ];
        foreach ([
            [['pasangan' => [[...$row, 'rt_id' => $otherRt->id]]], 'data.pasangan'],
            [['pasangan' => [$row], 'penugasan_plkb_id' => $outsideAssignment->id], 'data.penugasan_plkb_id'],
        ] as [$invalid, $field]) {
            try {
                $service->submitRegister($desa->kode, $period, $invalid);
                $this->fail('Invalid linked reference was accepted.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey($field, $exception->errors());
            }
        }
        $report = $service->submitRegister($desa->kode, $period, ['pasangan' => [$row]]);
        $this->assertSame($assignment->id, $report->register_pasangan['penugasan_plkb_id']);
        $this->assertSame($assignment->plkb->nama_lengkap, $report->register_pasangan['nama_penyuluh']);
        $this->assertSame('005', $report->register_pasangan['pasangan'][0]['dusun_rw']);
        $this->assertSame('008', $report->register_pasangan['pasangan'][0]['rt']);
        $this->assertSame(1, $report->angka['iud_pemerintah']);
        $this->assertSame(0, $report->angka['iud_swasta']);
        $this->assertSame($row['nik_suami'], $report->register_pasangan['pasangan'][0]['nik_suami']);
        $this->assertStringNotContainsString($row['nik_suami'], $report->getRawOriginal('register_pasangan'));
        $audit = AuditLog::query()->where('aksi', 'r1_pus.submitted')->sole();
        $this->assertStringNotContainsString($row['nik_suami'], json_encode($audit->data_sesudah, JSON_THROW_ON_ERROR));

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $nextPeriod = now()->startOfMonth()->addMonth()->format('Y-m');
        Livewire::withQueryParams(['periode' => $nextPeriod, 'desa' => $desa->kode])
            ->test(\App\Filament\Kader\Pages\RegisterR1Pus::class)
            ->assertSee('Tambah pasangan')->assertSee('R/I/PUS/BOKB/19')->assertSee('Dusun/RW')
            ->assertSet('savedDataHash', fn (string $hash): bool => strlen($hash) === 32)
            ->assertSet('data.penugasan_plkb_id', $assignment->id)
            ->call('copyPrevious')
            ->assertSet('data.pasangan', function (array $rows) use ($row): bool {
                $copied = array_values($rows)[0] ?? [];

                return ($copied['nik_suami'] ?? null) === $row['nik_suami']
                    && (int) ($copied['rw_id'] ?? 0) === $row['rw_id'] && (int) ($copied['rt_id'] ?? 0) === $row['rt_id']
                    && ($copied['kesertaan'] ?? null) === 'iud'
                    && array_key_exists('hasil', $copied) && $copied['hasil'] === null;
            });
        $this->assertSame('iud', $report->fresh()->register_pasangan['pasangan'][0]['hasil']);
        $this->actingAs($admin, 'web');
        Livewire::withQueryParams(['periode' => $period, 'desa' => $desa->kode])->test(RegisterR1Pus::class)
            ->assertSee('Kembalikan laporan '.$desa->nama.' periode '.$period.' kepada PPKBD untuk koreksi?');
        $returned = $service->returnForCorrection($desa->kode, $period, $report->id, 'Periksa jumlah PUS.');
        $this->assertSame('Periksa jumlah PUS.', $returned->catatan_koreksi);
        $this->actingAs($kader, 'web');
        $revised = $service->submitRegister($desa->kode, $period, ['pasangan' => [
            $row,
            ['rw_id' => $rw->id, 'rt_id' => $rt->id, 'nama_suami' => 'Suami Kedua', 'nama_istri' => 'Istri Kedua', 'jkn' => 'bukan_pbi', 'hasil' => 'hamil'],
        ]], $report->id);
        $this->assertSame(1, $revised->angka['hamil']);
        $this->assertNull($revised->catatan_koreksi);
        $this->assertSame(2, $revised->angka['pus']);
        $this->actingAs($admin, 'web');
        $this->assertNotNull($service->verify($desa->kode, $period, $report->id)->verified_at);
        Livewire::withQueryParams(['periode' => $period, 'desa' => $desa->kode])->test(RegisterR1Pus::class)
            ->assertSee('Suami Sintetis')->assertSee('000000******0001')
            ->assertDontSee($row['nik_suami']);
    }

    public function test_register_is_registered_in_admin_panel(): void
    {
        $this->assertSame('admin/register-r1-pus', app('router')->getRoutes()->getByName('filament.admin.pages.register-r1-pus')?->uri());
    }

    public function test_verified_zero_recap_can_be_corrected_and_verified_again(): void
    {
        $admin = User::factory()->create(['status_aktif' => true, 'wajib_ganti_password' => false]);
        $desa = DesaKelurahan::factory()->create();
        DesaKelurahan::factory()->create(['kecamatan_kode' => $desa->kecamatan_kode]);
        config(['balai.kecamatan_kode' => $desa->kecamatan_kode]);
        $this->actingAs($admin, 'web');
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::withQueryParams(['periode' => '2025-01'])->test(RegisterR1Pus::class)->assertSee('Belum Masuk');
        Livewire::withQueryParams(['periode' => '2025-01', 'desa' => $desa->kode])->test(RegisterR1Pus::class)->assertSee('Simpan rekap');
        $service = app(R1PusService::class);
        $report = $service->save($desa->kode, '2025-01', ['pus' => 0]);
        try {
            $service->save($desa->kode, '2025-01', ['pus' => 1]);
            $this->fail('Duplicate report was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('data.pus', $exception->errors());
        }

        $service->verify($desa->kode, '2025-01', $report->id);
        $page = app(RegisterR1Pus::class);
        $page->periode = '2025-01';
        $this->assertSame(1, $page->laporan()->whereNotNull('verified_at')->count());
        $this->assertSame(2, $page->desa()->count());
        $service->save($desa->kode, '2025-01', ['pus' => 4], $report->id);
        $this->assertSame(0, $page->laporan()->whereNotNull('verified_at')->count());
        $service->verify($desa->kode, '2025-01', $report->id);
        $this->assertSame(4, $page->laporan()->sole()->angka['pus']);
        $audit = AuditLog::query()->where('aksi', 'r1_pus.updated')->sole();
        $this->assertSame(0, $audit->data_sebelum['r1_pus']);
        $this->assertSame(4, $audit->data_sesudah['r1_pus']);
        $this->assertFalse($audit->data_sesudah['r1_verified']);

        $kader = User::factory()->forKader()->create(['status_aktif' => true, 'wajib_ganti_password' => false]);
        $this->actingAs($kader, 'web');
        $this->assertFalse(RegisterR1Pus::canAccess());
        $this->expectException(HttpException::class);
        $service->save($desa->kode, '2025-02', ['pus' => 0]);
    }
}
