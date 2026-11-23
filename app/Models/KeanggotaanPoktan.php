<?php

namespace App\Models;

use App\AccountAuthorization;
use Database\Factories\KeanggotaanPoktanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['kader_id', 'kelompok_kegiatan_id', 'tanggal_mulai', 'tanggal_berakhir', 'dibatalkan_at', 'alasan_pembatalan', 'alasan_berakhir'])]
#[Hidden(['kader_aktif_key'])]
#[Table('keanggotaan_poktan')]
class KeanggotaanPoktan extends Model
{
    /** @use HasFactory<KeanggotaanPoktanFactory> */
    use HasFactory;

    /** @param Builder<static> $query */
    #[Scope]
    protected function visibleTo(Builder $query, ?User $actor): void
    {
        AccountAuthorization::visibleTo($query, $actor, $this->qualifyColumn('kader_id'));
    }

    /** @param Builder<static> $query */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereNull('tanggal_berakhir')->whereNull('dibatalkan_at');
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

    /** @return BelongsTo<KelompokKegiatan, $this> */
    public function kelompokKegiatan(): BelongsTo
    {
        return $this->belongsTo(KelompokKegiatan::class, 'kelompok_kegiatan_id', 'id');
    }
}
