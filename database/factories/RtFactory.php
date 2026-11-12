<?php

namespace Database\Factories;

use App\Models\Rt;
use App\Models\Rw;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Rt> */
class RtFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'rw_id' => Rw::factory(),
            'nomor_rt' => fake()->unique()->numerify('###'),
            'status_aktif' => true,
        ];
    }
}
