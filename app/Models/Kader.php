<?php

namespace App\Models;

use App\AccountAuthorization;
use Database\Factories\KaderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['nik', 'nama_lengkap', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'no_telepon', 'provinsi_domisili_kode', 'kabupaten_kota_domisili_kode', 'kecamatan_domisili_kode', 'desa_kelurahan_domisili_kode', 'rw_domisili', 'rt_domisili', 'alamat_lengkap_tambahan'])]
#[Table('kader')]
class Kader extends Model
{
    /** @use HasFactory<KaderFactory> */
    use HasFactory;

    /** @param Builder<static> $query */
    #[Scope]
    protected function visibleTo(Builder $query, ?User $actor): void
    {
        AccountAuthorization::visibleTo($query, $actor, $this->qualifyColumn('id'));
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'immutable_date:Y-m-d',
        ];
    }

    /** @return BelongsTo<Provinsi, $this> */
    public function provinsiDomisili(): BelongsTo
    {
        return $this->belongsTo(Provinsi::class, 'provinsi_domisili_kode', 'kode');
    }

    /** @return BelongsTo<KabupatenKota, $this> */
    public function kabupatenKotaDomisili(): BelongsTo
    {
        return $this->belongsTo(KabupatenKota::class, 'kabupaten_kota_domisili_kode', 'kode');
    }

    /** @return BelongsTo<Kecamatan, $this> */
    public function kecamatanDomisili(): BelongsTo
    {
        return $this->belongsTo(Kecamatan::class, 'kecamatan_domisili_kode', 'kode');
    }

    /** @return BelongsTo<DesaKelurahan, $this> */
    public function desaKelurahanDomisili(): BelongsTo
    {
        return $this->belongsTo(DesaKelurahan::class, 'desa_kelurahan_domisili_kode', 'kode');
    }

    /** @return HasMany<PenugasanKaderWilayah, $this> */
    public function penugasanWilayah(): HasMany
    {
        return $this->hasMany(PenugasanKaderWilayah::class, 'kader_id', 'id');
    }

    /** @return HasMany<KeanggotaanPoktan, $this> */
    public function keanggotaanPoktan(): HasMany
    {
        return $this->hasMany(KeanggotaanPoktan::class, 'kader_id', 'id');
    }

    /** @return HasOne<User, $this> */
    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }
}
