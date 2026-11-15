<?php

namespace App\Models;

use Database\Factories\PenugasanPlkbFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['plkb_id', 'desa_kelurahan_kode', 'tanggal_mulai', 'tanggal_berakhir', 'dibatalkan_at', 'alasan_pembatalan', 'alasan_berakhir'])]
#[Hidden(['plkb_aktif_key', 'desa_aktif_key'])]
#[Table('penugasan_plkb')]
class PenugasanPlkb extends Model
{
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('tanggal_berakhir')->whereNull('dibatalkan_at');
    }

    /** @use HasFactory<PenugasanPlkbFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'immutable_date:Y-m-d',
            'tanggal_berakhir' => 'immutable_date:Y-m-d',
            'dibatalkan_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Plkb, $this> */
    public function plkb(): BelongsTo
    {
        return $this->belongsTo(Plkb::class, 'plkb_id', 'id');
    }

    /** @return BelongsTo<DesaKelurahan, $this> */
    public function desaKelurahan(): BelongsTo
    {
        return $this->belongsTo(DesaKelurahan::class, 'desa_kelurahan_kode', 'kode');
    }
}
