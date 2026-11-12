<?php

namespace App\Policies;

use App\AccountAuthorization;
use App\Models\Kader;
use App\Models\KelompokKegiatan;
use App\Models\Plkb;
use App\Models\Rt;
use App\Models\Rw;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AdminMaintenancePolicy extends ReadOnlyAdminPolicy
{
    public function create(User $user): bool
    {
        return AccountAuthorization::isAdmin($user);
    }

    public function update(User $user, Model $record): bool
    {
        return AccountAuthorization::isAdmin($user) && ($this->recordQuery($record)?->exists() ?? false);
    }

    public function delete(User $user, Model $record): bool
    {
        if (! AccountAuthorization::isAdmin($user)) {
            return false;
        }

        $current = $this->recordQuery($record)?->first([$record->getQualifiedKeyName()]);

        return match (true) {
            $current instanceof Rw => ! $current->rt()->exists() && ! $current->kelompokKegiatan()->exists() && ! $current->penugasanWilayah()->exists(),
            $current instanceof Rt => ! $current->kelompokKegiatan()->exists(),
            $current instanceof Plkb => ! $current->penugasan()->exists(),
            $current instanceof KelompokKegiatan => ! $current->keanggotaan()->exists(),
            $current instanceof Kader => ! $current->user()->exists() && ! $current->penugasanWilayah()->exists() && ! $current->keanggotaanPoktan()->exists(),
            default => false,
        };
    }
}
