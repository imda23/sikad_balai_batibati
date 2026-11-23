<?php

namespace Database\Factories;

use App\Models\Kader;
use App\Models\KeanggotaanPoktan;
use App\Models\KelompokKegiatan;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<KeanggotaanPoktan> */
class KeanggotaanPoktanFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'kader_id' => Kader::factory(),
            'kelompok_kegiatan_id' => KelompokKegiatan::factory(),
            'tanggal_mulai' => '2025-01-01',
            'tanggal_berakhir' => null,
            'dibatalkan_at' => null,
            'alasan_pembatalan' => null,
            'alasan_berakhir' => null,
        ];
    }

    public function ended(): static
    {
        return $this->state(fn (): array => ['tanggal_berakhir' => '2025-01-02', 'alasan_berakhir' => 'Selesai sintetis']);
    }

    public function cancelled(): static
    {
        return $this->state(fn (): array => ['dibatalkan_at' => '2025-01-02 00:00:00', 'alasan_pembatalan' => 'Batal sintetis']);
    }
}
