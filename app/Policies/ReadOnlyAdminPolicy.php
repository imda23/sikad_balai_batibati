<?php

namespace App\Policies;

use App\AccountAuthorization;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ReadOnlyAdminPolicy extends DenyPolicy
{
    public function viewAny(User $user): bool
    {
        return AccountAuthorization::isAdmin($user);
    }

    public function view(User $user, Model $record): bool
    {
        return AccountAuthorization::isAdmin($user) && ($this->recordQuery($record)?->exists() ?? false);
    }
}
