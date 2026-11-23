<?php

namespace App\Models;

use App\AuditFailure;
use App\AuditRedactor;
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

    /** @var array<string, mixed> */
    private array $redactionContext = [];

    /** @param array<string, mixed> $context */
    public function withRedactionContext(#[\SensitiveParameter] array $context): self
    {
        $this->redactionContext = $context;

        return $this;
    }

    protected function performInsert(Builder $query): bool
    {
        try {
            return parent::performInsert($query);
        } catch (\Throwable) {
            throw new AuditFailure;
        } finally {
            $this->redactionContext = [];
        }
    }

    /** @return array<string, mixed> */
    protected function getAttributesForInsert(): array
    {
        if (array_diff(array_keys($this->getAttributes()), [...$this->getFillable(), 'id']) !== []) {
            throw new AuditFailure;
        }
        foreach ([
            'aksi' => '/^[a-z][a-z0-9_.-]{0,99}$/D',
            'nama_entitas' => '/^[a-z][a-z0-9_]{0,99}$/D',
            'id_entitas' => '/^[a-zA-Z0-9][a-zA-Z0-9._:-]{0,99}$/D',
            'actor_username_snapshot' => '/^(?:[a-z0-9._-]{3,30}|system:[a-z0-9._-]{1,93})$/D',
        ] as $field => $pattern) {
            $value = $this->getAttribute($field);
            if ((! is_string($value) && ! is_int($value)) || ! preg_match($pattern, (string) $value)) {
                throw new AuditFailure;
            }
        }
        $redactor = app(AuditRedactor::class);
        $safe = $redactor->snapshots($this->data_sebelum, $this->data_sesudah, $this->alasan, $this->redactionContext);
        $this->data_sebelum = $safe['before'];
        $this->data_sesudah = $safe['after'];
        $this->alasan = $safe['reason'];
        $this->actor_username_snapshot = $redactor->actorSnapshot($this->actor_username_snapshot);

        return parent::getAttributesForInsert();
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
