<?php

namespace App\Policies;

use App\AccountAuthorization;
use App\Models\Kader;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class UserPolicy extends DenyPolicy
{
    public function viewAny(User $user): bool
    {
        return AccountAuthorization::isAdmin($user);
    }

    public function view(User $user, Model $record): bool
    {
        $context = AccountAuthorization::context($user);
        $query = $this->recordQuery($record);
        if ($context === null || ! $record instanceof User || $query === null) {
            return false;
        }

        $query->where(function (Builder $query) use ($context): void {
            $query->whereKey($context['id']);
            if ($context['role'] === 'admin') {
                $query->orWhere(function (Builder $query): void {
                    $query->where('role', 'kader')->whereHas('kader');
                });
            }
        });

        return $query->exists();
    }

    public function update(User $user, Model $record): bool
    {
        return $record instanceof User && AccountAuthorization::isAdmin($user)
            && ($this->recordQuery($record)?->where('role', 'kader')->whereHas('kader')->exists() ?? false);
    }

    public function changePassword(User $user, User $record): bool
    {
        $context = AccountAuthorization::context($user);

        return $context !== null && ($this->recordQuery($record)?->whereKey($context['id'])->exists() ?? false);
    }

    public function createKaderAccount(User $user, Kader $kader): bool
    {
        return AccountAuthorization::isAdmin($user)
            && ($this->recordQuery($kader)?->whereDoesntHave('user')->exists() ?? false);
    }
}
