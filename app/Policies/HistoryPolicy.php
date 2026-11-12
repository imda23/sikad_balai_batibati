<?php

namespace App\Policies;

use App\AccountAuthorization;
use App\Models\KeanggotaanPoktan;
use App\Models\PenugasanKaderWilayah;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class HistoryPolicy extends ReadOnlyAdminPolicy
{
    public function create(User $user): bool
    {
        return AccountAuthorization::isAdmin($user);
    }

    public function view(User $user, Model $record): bool
    {
        $context = AccountAuthorization::context($user);
        $query = $this->recordQuery($record);
        if ($context === null || $query === null) {
            return false;
        }

        if ($context['role'] === 'kader') {
            if (! $record instanceof PenugasanKaderWilayah && ! $record instanceof KeanggotaanPoktan) {
                return false;
            }

            $query->where('kader_id', $context['kader_id']);
        }

        return $query->exists();
    }
}
