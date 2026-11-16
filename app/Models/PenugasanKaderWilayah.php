<?php

namespace App\Models;

use App\AccountAuthorization;
use Database\Factories\PenugasanKaderWilayahFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['kader_id', 'jenis_penugasan', 'desa_kelurahan_kode', 'rw_id', 'tanggal_mulai', 'tanggal_berakhir', 'dibatalkan_at', 'alasan_pembatalan', 'alasan_berakhir'])]
#[Hidden(['kader_aktif_key', 'desa_aktif_key', 'rw_aktif_key'])]
#[Table('penugasan_kader_wilayah')]
class PenugasanKaderWilayah extends Model
{
    /** @use HasFactory<PenugasanKaderWilayahFactory> */
    use HasFactory;

    /** @param Builder<static> $query */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereNull('tanggal_berakhir')->whereNull('dibatalkan_at');
    }

    /** @param Builder<static> $query */
    #[Scope]
    protected function visibleTo(Builder $query, ?User $actor): void
    {
        AccountAuthorization::visibleTo($query, $actor, $this->qualifyColumn('kader_id'));
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'immutable_date:Y-m-d',
            'tanggal_berakhir' => 'immutable_date:Y-m-d',
            'dibatalkan_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Kader, $this> */
    public function kader(): BelongsTo
    {
        return $this->belongsTo(Kader::class, 'kader_id', 'id');
    }

    /** @return BelongsTo<DesaKelurahan, $this> */
    public function desaKelurahan(): BelongsTo
    {
        return $this->belongsTo(DesaKelurahan::class, 'desa_kelurahan_kode', 'kode');
    }

    /** @return BelongsTo<Rw, $this> */
    public function rw(): BelongsTo
    {
        return $this->belongsTo(Rw::class, 'rw_id', 'id');
    }
}
