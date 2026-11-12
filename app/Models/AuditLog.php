<?php

namespace App\Models;

use Database\Factories\AuditLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable(['user_id', 'actor_username_snapshot', 'aksi', 'nama_entitas', 'id_entitas', 'data_sebelum', 'data_sesudah', 'alasan', 'created_at'])]
#[Table('audit_logs', timestamps: false)]
class AuditLog extends Model
{
    /** @use HasFactory<AuditLogFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['data_sebelum' => 'array', 'data_sesudah' => 'array', 'created_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function performUpdate(Builder $query): bool
    {
        throw new LogicException('Existing audit records cannot be updated.');
    }

    protected function performDeleteOnModel(): void
    {
        throw new LogicException('Existing audit records cannot be deleted.');
    }

    protected function incrementOrDecrement(mixed $column, mixed $amount, mixed $extra, mixed $method): never
    {
        throw new LogicException('Existing audit records cannot be updated.');
    }

    /** @param array<string, float|int> $columns
     * @param  array<string, mixed>  $extra
     */
    protected function incrementOrDecrementEach(array $columns, array $extra, string $method): never
    {
        throw new LogicException('Existing audit records cannot be updated.');
    }
}
