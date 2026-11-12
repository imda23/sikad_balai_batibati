<?php

namespace App\Models;

use Database\Factories\ProvinsiFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['kode', 'nama'])]
#[Table('provinsi', key: 'kode', keyType: 'string', incrementing: false, timestamps: false)]
class Provinsi extends Model
{
    /** @use HasFactory<ProvinsiFactory> */
    use HasFactory;

    /** @return HasMany<KabupatenKota, $this> */
    public function kabupatenKota(): HasMany
    {
        return $this->hasMany(KabupatenKota::class, 'provinsi_kode', 'kode');
    }

    /** @return HasMany<Kader, $this> */
    public function kaderDomisili(): HasMany
    {
        return $this->hasMany(Kader::class, 'provinsi_domisili_kode', 'kode');
    }
}
