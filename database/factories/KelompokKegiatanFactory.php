<?php

namespace Database\Factories;

use App\Models\DesaKelurahan;
use App\Models\KelompokKegiatan;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<KelompokKegiatan> */
class KelompokKegiatanFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'desa_kelurahan_kode' => DesaKelurahan::factory(),
            'kode_kelompok' => 'SINTETIS-'.fake()->unique()->numerify('########'),
            'nama_kelompok' => 'Kelompok Sintetis '.fake()->word(),
            'jenis_kelompok' => 'BKB',
            'rw_id' => null,
            'rt_id' => null,
            'alamat_sekretariat' => null,
            'tanggal_pembentukan' => '2025-01-01',
            'nama_ketua' => null,
            'no_hp_ketua' => null,
            'status_aktif' => true,
            'nama_pembina' => null,
            'keterangan' => null,
        ];
    }
}
