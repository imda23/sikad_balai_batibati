<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('tim_tpk')]
class TimTpk extends Model
{
    public function desa(): BelongsTo
    {
        return $this->belongsTo(DesaKelurahan::class, 'desa_kelurahan_kode', 'kode');
    }

    public function anggota(): HasMany
    {
        return $this->hasMany(KeanggotaanTpk::class, 'tim_tpk_id');
    }
}
