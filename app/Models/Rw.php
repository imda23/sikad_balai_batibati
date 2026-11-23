<?php

namespace App\Models;

use Database\Factories\RwFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['desa_kelurahan_kode', 'nomor_rw', 'status_aktif'])]
#[Hidden(['nomor_key'])]
#[Table('rw')]
class Rw extends Model
{
    /** @use HasFactory<RwFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status_aktif' => 'boolean',
        ];
    }

    /** @return BelongsTo<DesaKelurahan, $this> */
    public function desaKelurahan(): BelongsTo
    {
        return $this->belongsTo(DesaKelurahan::class, 'desa_kelurahan_kode', 'kode');
    }

    /** @return HasMany<Rt, $this> */
    public function rt(): HasMany
    {
        return $this->hasMany(Rt::class, 'rw_id', 'id');
    }

    /** @return HasMany<KelompokKegiatan, $this> */
    public function kelompokKegiatan(): HasMany
    {
        return $this->hasMany(KelompokKegiatan::class, 'rw_id', 'id');
    }

    /** @return HasMany<PenugasanKaderWilayah, $this> */
    public function penugasanWilayah(): HasMany
    {
        return $this->hasMany(PenugasanKaderWilayah::class, 'rw_id', 'id');
    }
}
