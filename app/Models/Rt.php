<?php

namespace App\Models;

use Database\Factories\RtFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['rw_id', 'nomor_rt', 'status_aktif'])]
#[Hidden(['nomor_key'])]
#[Table('rt')]
class Rt extends Model
{
    /** @param Builder<Rt> $query
     * @return Builder<Rt>
     */
    public function scopeEligible(Builder $query): Builder
    {
        return $query->where('rt.status_aktif', true)->whereHas('rw', fn (Builder $parent): Builder => $parent
            ->where('status_aktif', true)->whereHas('desaKelurahan', fn (Builder $village): Builder => $village
            ->where('kecamatan_kode', config('balai.kecamatan_kode'))));
    }

    /** @use HasFactory<RtFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status_aktif' => 'boolean',
        ];
    }

    /** @return BelongsTo<Rw, $this> */
    public function rw(): BelongsTo
    {
        return $this->belongsTo(Rw::class, 'rw_id', 'id');
    }

    /** @return HasMany<KelompokKegiatan, $this> */
    public function kelompokKegiatan(): HasMany
    {
        return $this->hasMany(KelompokKegiatan::class, 'rt_id', 'id');
    }
}
