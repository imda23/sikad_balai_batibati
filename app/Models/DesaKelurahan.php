<?php

namespace App\Models;

use Database\Factories\DesaKelurahanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['kode', 'nama', 'kecamatan_kode'])]
#[Table('desa_kelurahan', key: 'kode', keyType: 'string', incrementing: false, timestamps: false)]
class DesaKelurahan extends Model
{
    /** @use HasFactory<DesaKelurahanFactory> */
    use HasFactory;

    /** @return BelongsTo<Kecamatan, $this> */
    public function kecamatan(): BelongsTo
    {
        return $this->belongsTo(Kecamatan::class, 'kecamatan_kode', 'kode');
    }
}
