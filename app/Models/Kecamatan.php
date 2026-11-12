<?php

namespace App\Models;

use Database\Factories\KecamatanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['kode', 'nama', 'kabupaten_kota_kode'])]
#[Table('kecamatan', key: 'kode', keyType: 'string', incrementing: false, timestamps: false)]
class Kecamatan extends Model
{
    /** @use HasFactory<KecamatanFactory> */
    use HasFactory;

    /** @return BelongsTo<KabupatenKota, $this> */
    public function kabupatenKota(): BelongsTo
    {
        return $this->belongsTo(KabupatenKota::class, 'kabupaten_kota_kode', 'kode');
    }

    /** @return HasMany<DesaKelurahan, $this> */
    public function desaKelurahan(): HasMany
    {
        return $this->hasMany(DesaKelurahan::class, 'kecamatan_kode', 'kode');
    }

    /** @return HasMany<Kader, $this> */
    public function kaderDomisili(): HasMany
    {
        return $this->hasMany(Kader::class, 'kecamatan_domisili_kode', 'kode');
    }
}
