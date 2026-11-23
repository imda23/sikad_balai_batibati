<?php

namespace App\Models;

use App\CoreIdentifierValidator;
use Database\Factories\PlkbFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nik', 'nip', 'nama_lengkap', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'alamat', 'no_hp', 'pangkat_golongan', 'jabatan', 'status_kepegawaian', 'pendidikan_terakhir', 'tanggal_mulai_tugas', 'status_aktif'])]
#[Table('plkb')]
class Plkb extends Model
{
    /** @use HasFactory<PlkbFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'immutable_date:Y-m-d',
            'tanggal_mulai_tugas' => 'immutable_date:Y-m-d',
            'status_aktif' => 'boolean',
        ];
    }

    /** @return Attribute<?string, mixed> */
    protected function nip(): Attribute
    {
        return Attribute::make(set: fn (mixed $value): mixed => CoreIdentifierValidator::normalizeOptionalText($value));
    }

    /** @return HasMany<PenugasanPlkb, $this> */
    public function penugasan(): HasMany
    {
        return $this->hasMany(PenugasanPlkb::class, 'plkb_id', 'id');
    }
}
