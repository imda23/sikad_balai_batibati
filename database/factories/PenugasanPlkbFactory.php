<?php

namespace Database\Factories;

use App\Models\DesaKelurahan;
use App\Models\PenugasanPlkb;
use App\Models\Plkb;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PenugasanPlkb> */
class PenugasanPlkbFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'plkb_id' => Plkb::factory(),
            'desa_kelurahan_kode' => DesaKelurahan::factory(),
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
