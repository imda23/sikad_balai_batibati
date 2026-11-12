<?php

namespace App\Models;

use Database\Factories\DesaKelurahanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    /** @return HasMany<Rw, $this> */
    public function rw(): HasMany
    {
        return $this->hasMany(Rw::class, 'desa_kelurahan_kode', 'kode');
    }

    /** @return HasMany<KelompokKegiatan, $this> */
    public function kelompokKegiatan(): HasMany
    {
        return $this->hasMany(KelompokKegiatan::class, 'desa_kelurahan_kode', 'kode');
    }

    /** @return HasMany<PenugasanPlkb, $this> */
    public function penugasanPlkb(): HasMany
    {
        return $this->hasMany(PenugasanPlkb::class, 'desa_kelurahan_kode', 'kode');
    }

    /** @return HasMany<PenugasanKaderWilayah, $this> */
    public function penugasanKaderWilayah(): HasMany
    {
        return $this->hasMany(PenugasanKaderWilayah::class, 'desa_kelurahan_kode', 'kode');
    }

    /** @return HasMany<Kader, $this> */
    public function kaderDomisili(): HasMany
    {
        return $this->hasMany(Kader::class, 'desa_kelurahan_domisili_kode', 'kode');
    }
}
