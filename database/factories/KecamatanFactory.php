<?php

namespace Database\Factories;

use App\Models\KabupatenKota;
use App\Models\Kecamatan;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Kecamatan> */
class KecamatanFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'kabupaten_kota_kode' => KabupatenKota::factory(),
            'kode' => fn (array $attributes): string => fake()->unique()->numerify($attributes['kabupaten_kota_kode'].'.##'),
            'nama' => 'Kecamatan Sintetis '.fake()->word(),
        ];
    }
}
