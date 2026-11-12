<?php

namespace Database\Factories;

use App\Models\Kader;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Akun Sintetis '.fake()->word(),
            'username' => fake()->unique()->numerify('synthetic_##########'),
            'role' => 'admin',
            'kader_id' => null,
            'status_aktif' => false,
            'wajib_ganti_password' => true,
            'email' => null,
            'email_verified_at' => null,
            'password' => static::$password ??= Hash::make(Str::random(40)),
            'remember_token' => null,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function forKader(?Kader $kader = null): static
    {
        return $this->state(fn (): array => ['role' => 'kader', 'kader_id' => $kader?->getKey() ?? Kader::factory()]);
    }
}
