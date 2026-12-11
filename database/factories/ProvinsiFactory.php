<?php

namespace Database\Factories;

use App\Models\Provinsi;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Provinsi> */
class ProvinsiFactory extends Factory
{
    private const RESERVED_CODES = [0, 63];

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'kode' => sprintf('%02d', fake()->unique()->randomElement(array_diff(range(0, 99), self::RESERVED_CODES))),
            'nama' => 'Provinsi Sintetis '.fake()->word(),
        ];
    }
}
