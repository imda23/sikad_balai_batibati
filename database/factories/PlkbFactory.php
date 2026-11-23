<?php

namespace Database\Factories;

use App\Models\Plkb;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Plkb> */
class PlkbFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'nik' => fake()->unique()->numerify('000000##########'),
            'nip' => null,
            'nama_lengkap' => 'PLKB Sintetis '.fake()->word(),
            'jenis_kelamin' => 'Sintetis',
            'tempat_lahir' => 'Lokasi Sintetis',
            'tanggal_lahir' => '2000-01-01',
            'alamat' => 'Alamat Sintetis',
            'no_hp' => '000000000000',
            'pangkat_golongan' => null,
            'jabatan' => 'Jabatan Sintetis',
            'status_kepegawaian' => 'Status Sintetis',
            'pendidikan_terakhir' => null,
            'tanggal_mulai_tugas' => '2025-01-01',
            'status_aktif' => true,
        ];
    }
}
