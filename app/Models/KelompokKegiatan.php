<?php

namespace App\Models;

use Database\Factories\KelompokKegiatanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['kode_kelompok', 'nama_kelompok', 'jenis_kelompok', 'desa_kelurahan_kode', 'rw_id', 'rt_id', 'alamat_sekretariat', 'tanggal_pembentukan', 'nama_ketua', 'no_hp_ketua', 'status_aktif', 'nama_pembina', 'keterangan'])]
#[Table('kelompok_kegiatan')]
class KelompokKegiatan extends Model
{
    /** @use HasFactory<KelompokKegiatanFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tanggal_pembentukan' => 'immutable_date:Y-m-d',
            'status_aktif' => 'boolean',
        ];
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

    /** @return BelongsTo<Rt, $this> */
    public function rt(): BelongsTo
    {
        return $this->belongsTo(Rt::class, 'rt_id', 'id');
    }

    /** @return HasMany<KeanggotaanPoktan, $this> */
    public function keanggotaan(): HasMany
    {
        return $this->hasMany(KeanggotaanPoktan::class, 'kelompok_kegiatan_id', 'id');
    }
}
