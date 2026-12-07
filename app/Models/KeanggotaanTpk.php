<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('keanggotaan_tpk')]
class KeanggotaanTpk extends Model
{
    public const array PERAN = ['bidan' => 'Bidan', 'pkk' => 'Kader PKK', 'kb' => 'Kader KB'];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'immutable_date:Y-m-d',
            'tanggal_berakhir' => 'immutable_date:Y-m-d',
            'dibatalkan_at' => 'immutable_datetime',
        ];
    }

    public function tim(): BelongsTo
    {
        return $this->belongsTo(TimTpk::class, 'tim_tpk_id');
    }

    public function kader(): BelongsTo
    {
        return $this->belongsTo(Kader::class);
    }
}
