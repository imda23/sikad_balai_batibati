<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Kader;
use App\Models\KeanggotaanPoktan;
use App\Models\KelompokKegiatan;
use App\Models\PenugasanKaderWilayah;
use App\Models\PenugasanPlkb;
use App\Models\Plkb;
use App\Models\Rt;
use Illuminate\Database\Seeder;
use LogicException;

class DomainSintetisSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new LogicException('Synthetic domain fixtures are limited to local and testing.');
        }

        $rt = Rt::factory()->create();
        $rw = $rt->rw;
        $desa = $rw->desaKelurahan;
        $kader = Kader::factory()->create();
        $plkb = Plkb::factory()->create();
        $group = KelompokKegiatan::factory()->for($desa, 'desaKelurahan')->create(['rw_id' => $rw->id, 'rt_id' => $rt->id]);

        PenugasanKaderWilayah::factory()->for($kader, 'kader')->for($desa, 'desaKelurahan')->create();
        PenugasanPlkb::factory()->for($plkb, 'plkb')->for($desa, 'desaKelurahan')->create();
        KeanggotaanPoktan::factory()->for($kader, 'kader')->for($group, 'kelompokKegiatan')->create();
        AuditLog::factory()->create(['nama_entitas' => 'fixture_domain', 'id_entitas' => (string) $kader->id]);
    }
}
