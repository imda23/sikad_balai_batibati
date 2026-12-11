<?php

namespace Database\Seeders;

use App\Models\R1Pus;
use Illuminate\Database\Seeder;

class R1PusSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (app()->environment('local', 'testing')) {
            R1Pus::factory()->create();
        }
    }
}
