<?php

namespace Database\Factories;

use App\Models\DesaKelurahan;
use App\Models\Kecamatan;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<DesaKelurahan> */
class DesaKelurahanFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'kecamatan_kode' => Kecamatan::factory(),
            'kode' => fn (array $attributes): string => fake()->unique()->numerify($attributes['kecamatan_kode'].'.####'),
            'nama' => 'DesaKelurahan Sintetis '.fake()->word(),
        ];
    }
}
