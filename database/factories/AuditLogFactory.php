<?php

namespace Database\Factories;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AuditLog> */
class AuditLogFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => null,
            'actor_username_snapshot' => fn (array $attributes): string => isset($attributes['user_id'])
                ? User::findOrFail($attributes['user_id'])->username : 'system:synthetic',
            'aksi' => 'synthetic',
            'nama_entitas' => 'fixture',
            'id_entitas' => 'synthetic-1',
            'data_sebelum' => null,
            'data_sesudah' => ['status_aktif' => true],
            'alasan' => null,
            'created_at' => now(),
        ];
    }
}
