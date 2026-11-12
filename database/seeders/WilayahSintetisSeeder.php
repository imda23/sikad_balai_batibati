<?php

namespace Database\Seeders;

use App\Models\DesaKelurahan;
use Illuminate\Database\Seeder;
use LogicException;

class WilayahSintetisSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new LogicException('Synthetic reference seeding is limited to local and testing.');
        }

        DesaKelurahan::factory()->create();
    }
}
