<?php

namespace Database\Factories;

use App\Models\DesaKelurahan;
use App\Models\R1Pus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<R1Pus>
 */
class R1PusFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'desa_kelurahan_kode' => DesaKelurahan::factory(),
            'periode' => now()->startOfMonth()->toDateString(),
            'angka' => ['pus' => 0, 'kb_aktif' => 0, 'bukan_peserta' => 0],
        ];
    }
}
