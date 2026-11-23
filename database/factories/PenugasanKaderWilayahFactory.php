<?php

namespace Database\Factories;

use App\Models\DesaKelurahan;
use App\Models\Kader;
use App\Models\PenugasanKaderWilayah;
use App\Models\Rw;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PenugasanKaderWilayah> */
class PenugasanKaderWilayahFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'kader_id' => Kader::factory(),
            'jenis_penugasan' => 'PPKBD',
            'desa_kelurahan_kode' => DesaKelurahan::factory(),
            'rw_id' => null,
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

    public function subPpkbd(): static
    {
        return $this->state(fn (): array => ['jenis_penugasan' => 'SUB_PPKBD', 'desa_kelurahan_kode' => null, 'rw_id' => Rw::factory()]);
    }
}
