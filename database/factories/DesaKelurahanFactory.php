<?php

namespace Database\Factories;

use App\Models\DesaKelurahan;
use App\Models\KabupatenKota;
use App\Models\Kecamatan;
use App\Models\Provinsi;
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

    public function inBatiBati(): static
    {
        $province = Provinsi::factory()->state(['kode' => '63']);
        $regency = KabupatenKota::factory()->for($province)->state(['kode' => '63.01']);

        return $this->for(Kecamatan::factory()->for($regency)->state(['kode' => '63.01.05']));
    }
}
