<?php

namespace Database\Factories;

use App\Models\KabupatenKota;
use App\Models\Provinsi;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<KabupatenKota> */
class KabupatenKotaFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'provinsi_kode' => Provinsi::factory(),
            'kode' => fn (array $attributes): string => fake()->unique()->numerify($attributes['provinsi_kode'].'.##'),
            'nama' => 'KabupatenKota Sintetis '.fake()->word(),
        ];
    }
}
