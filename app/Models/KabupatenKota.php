<?php

namespace App\Models;

use Database\Factories\KabupatenKotaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['kode', 'nama', 'provinsi_kode'])]
#[Table('kabupaten_kota', key: 'kode', keyType: 'string', incrementing: false, timestamps: false)]
class KabupatenKota extends Model
{
    /** @use HasFactory<KabupatenKotaFactory> */
    use HasFactory;

    /** @return BelongsTo<Provinsi, $this> */
    public function provinsi(): BelongsTo
    {
        return $this->belongsTo(Provinsi::class, 'provinsi_kode', 'kode');
    }

    /** @return HasMany<Kecamatan, $this> */
    public function kecamatan(): HasMany
    {
        return $this->hasMany(Kecamatan::class, 'kabupaten_kota_kode', 'kode');
    }

    /** @return HasMany<Kader, $this> */
    public function kaderDomisili(): HasMany
    {
        return $this->hasMany(Kader::class, 'kabupaten_kota_domisili_kode', 'kode');
    }
}
