<?php

namespace Tests\Feature;

use App\Models\Kader;
use App\Models\KeanggotaanPoktan;
use App\Models\KeanggotaanTpk;
use App\Models\KelompokKegiatan;
use App\Models\PenugasanKaderWilayah;
use App\Models\TimTpk;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class KaderPersonalTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        $previous = $_SERVER['KADER_PANEL_ENABLED'] ?? null;
        $_SERVER['KADER_PANEL_ENABLED'] = 'true';
        parent::setUp();
        $this->beforeApplicationDestroyed(static function () use ($previous): void {
            if ($previous === null) {
                unset($_SERVER['KADER_PANEL_ENABLED']);
            } else {
                $_SERVER['KADER_PANEL_ENABLED'] = $previous;
            }
        });
    }

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertTrue($this->app->environment('testing'));
        $this->assertSame('db_sikad_balai_testing', DB::connection()->getDatabaseName());
    }

    public function test_personal_pages_use_authenticated_identity_and_mask_nik(): void
    {
        $owner = Kader::factory()->create(['nama_lengkap' => 'Kader Pemilik Sintetis', 'tanggal_lahir' => '2000-11-03']);
        $other = Kader::factory()->create(['nama_lengkap' => 'Kader Lain Sintetis']);
        $account = User::factory()->forKader($owner)->create(['status_aktif' => true, 'wajib_ganti_password' => false]);
        $this->actingAs($account, 'web')->withSession([
            'auth_activity_web' => now()->getTimestamp(),
            'password_hash_web' => auth()->guard('web')->hashPasswordForCookie($account->password),
        ]);

        $this->get('/kader?kader_id='.$other->id)->assertOk()
            ->assertSee($owner->nama_lengkap)->assertSee('Belum ada penugasan aktif')
            ->assertDontSee($other->nama_lengkap)->assertDontSee($owner->nik);
        $this->get('/kader/profil-saya?kader_id='.$other->id)->assertOk()
            ->assertSee($owner->nama_lengkap)->assertSee(substr($owner->nik, 0, 6).'******'.substr($owner->nik, -4))
            ->assertSee('3 November 2000')
            ->assertDontSee($owner->nik)->assertDontSee($other->nama_lengkap);
        $this->get('/kader/riwayat-penugasan-saya?kader_id='.$other->id)->assertOk()
            ->assertDontSee($owner->nik)->assertDontSee($other->nama_lengkap);

        $ownGroup = KelompokKegiatan::factory()->create(['nama_kelompok' => 'Poktan Pemilik Sintetis']);
        $otherGroup = KelompokKegiatan::factory()->create(['nama_kelompok' => 'Poktan Orang Lain Sintetis']);
        KeanggotaanPoktan::factory()->create(['kader_id' => $owner->id, 'kelompok_kegiatan_id' => $ownGroup->id, 'tanggal_mulai' => '2025-11-03']);
        KeanggotaanPoktan::factory()->create(['kader_id' => $other->id, 'kelompok_kegiatan_id' => $otherGroup->id]);
        PenugasanKaderWilayah::factory()->cancelled()->create(['kader_id' => $owner->id]);

        $this->get('/kader')->assertOk()->assertSee($ownGroup->nama_kelompok)
            ->assertSee('Belum ada penugasan aktif')->assertDontSee($otherGroup->nama_kelompok);
        $town = $ownGroup->desaKelurahan;
        $otherTown = $otherGroup->desaKelurahan;
        foreach ([[$town, $owner], [$otherTown, $other]] as [$village, $kader]) {
            $team = TimTpk::query()->forceCreate([
                'desa_kelurahan_kode' => $village->kode,
                'tanggal_mulai' => '2025-01-01',
            ]);
            KeanggotaanTpk::query()->forceCreate([
                'tim_tpk_id' => $team->id, 'kader_id' => $kader->id,
                'peran' => 'pkk', 'tanggal_mulai' => '2025-02-01',
            ]);
        }

        $history = $this->get('/kader/riwayat-penugasan-saya?kader_id='.$other->id)->assertOk()
            ->assertSee($ownGroup->nama_kelompok)->assertSee('3 November 2025')
            ->assertSee('Dibatalkan')->assertDontSee($otherGroup->nama_kelompok)
            ->assertSee($town->nama)->assertSee('Kader PKK')->assertDontSee($otherTown->nama);
        preg_match_all('/wire:snapshot="([^"]+)"/', $history->getContent(), $matches);
        $snapshot = collect($matches[1])->map(fn (string $value): string => html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'))
            ->first(fn (string $value): bool => str_ends_with(json_decode($value, true)['memo']['name'], 'RiwayatPenugasanSaya'));
        $this->assertNotNull($snapshot);
        $this->postJson(Livewire::getUpdateUri(), ['components' => [[
            'snapshot' => $snapshot, 'updates' => [], 'calls' => [['method' => '$refresh', 'params' => []]],
        ]]], ['X-Livewire' => 'true'])->assertOk()->assertSee($ownGroup->nama_kelompok)
            ->assertDontSee($otherGroup->nama_kelompok)->assertDontSee($owner->nik);
    }
}
