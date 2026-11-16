<?php

namespace Database\Factories;

use App\Models\DesaKelurahan;
use App\Models\Kader;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Kader> */
class KaderFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'desa_kelurahan_domisili_kode' => DesaKelurahan::factory(),
            'kecamatan_domisili_kode' => fn (array $attributes): string => DesaKelurahan::findOrFail($attributes['desa_kelurahan_domisili_kode'])->kecamatan_kode,
            'kabupaten_kota_domisili_kode' => fn (array $attributes): string => DesaKelurahan::findOrFail($attributes['desa_kelurahan_domisili_kode'])->kecamatan->kabupaten_kota_kode,
            'provinsi_domisili_kode' => fn (array $attributes): string => DesaKelurahan::findOrFail($attributes['desa_kelurahan_domisili_kode'])->kecamatan->kabupatenKota->provinsi_kode,
            'nik' => fake()->unique()->numerify('000000##########'),
            'nama_lengkap' => 'Kader Sintetis '.fake()->word(),
            'jenis_kelamin' => 'Perempuan',
            'tempat_lahir' => null,
            'tanggal_lahir' => '2000-01-01',
            'no_telepon' => null,
            'rw_domisili' => null,
            'rt_domisili' => null,
            'alamat_lengkap_tambahan' => null,
        ];
    }
}
