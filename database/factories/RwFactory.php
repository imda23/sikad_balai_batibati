<?php

namespace Database\Factories;

use App\Models\DesaKelurahan;
use App\Models\Rw;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Rw> */
class RwFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'desa_kelurahan_kode' => DesaKelurahan::factory(),
            'nomor_rw' => fake()->unique()->numerify('###'),
            'status_aktif' => true,
        ];
    }
}
