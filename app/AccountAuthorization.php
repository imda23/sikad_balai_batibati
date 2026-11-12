<?php

namespace App;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class AccountAuthorization
{
    /** @return array{id: int, role: string, kader_id: ?int}|null */
    public static function context(?User $actor): ?array
    {
        if ($actor === null || ! $actor->exists || $actor->isDirty($actor->getKeyName())) {
            return null;
        }

        $current = $actor->newQuery()
            ->whereKey($actor->getRawOriginal($actor->getKeyName()))
            ->where('status_aktif', true)
            ->first(['id', 'role', 'kader_id']);

        if ($current === null) {
            return null;
        }

        if ($current->role === 'admin' && $current->kader_id === null) {
            return ['id' => $current->id, 'role' => 'admin', 'kader_id' => null];
        }

        if ($current->role !== 'kader' || config('balai.kader_panel_enabled') !== true || ! $current->kader()->exists()) {
            return null;
        }

        return ['id' => $current->id, 'role' => 'kader', 'kader_id' => $current->kader_id];
    }

    public static function isAdmin(?User $actor): bool
    {
        return (self::context($actor)['role'] ?? null) === 'admin';
    }

    /** @param Builder<Model> $query */
    public static function visibleTo(Builder $query, ?User $actor, string $ownerColumn): void
    {
        $context = self::context($actor);
        if ($context === null) {
            $query->whereRaw('1 = 0');

            return;
        }

        if ($context['role'] === 'kader') {
            $query->where($ownerColumn, $context['kader_id']);
        }
    }
}
