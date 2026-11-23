<?php

namespace App\Policies;

use App\AccountAuthorization;
use App\Models\Kader;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class KaderPolicy extends AdminMaintenancePolicy
{
    public function view(User $user, Model $record): bool
    {
        $context = AccountAuthorization::context($user);
        $query = $this->recordQuery($record);
        if ($context === null || ! $record instanceof Kader || $query === null) {
            return false;
        }

        if ($context['role'] === 'kader') {
            $query->whereKey($context['kader_id']);
        }

        return $query->exists();
    }
}
