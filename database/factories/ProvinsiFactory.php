<?php

namespace Database\Factories;

use App\Models\Provinsi;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Provinsi> */
class ProvinsiFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'kode' => fake()->unique()->numerify('##'),
            'nama' => 'Provinsi Sintetis '.fake()->word(),
        ];
    }
}
