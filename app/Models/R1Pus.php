<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class R1Pus extends Model
{
    use HasFactory;

    public const FIELDS = [
        'pus' => 'Jumlah PUS',
        'kb_aktif' => 'Jumlah peserta KB aktif',
        'iud' => 'IUD', 'mow' => 'MOW', 'mop' => 'MOP', 'kondom' => 'Kondom',
        'implan' => 'Implan', 'suntik' => 'Suntik', 'pil' => 'Pil',
        'bukan_peserta' => 'Jumlah PUS bukan peserta KB',
        'hamil' => 'Hamil', 'ingin_segera' => 'Ingin anak segera',
        'ingin_ditunda' => 'Ingin anak ditunda', 'tidak_ingin_lagi' => 'Tidak ingin anak lagi',
    ];

    protected $table = 'r1_pus';

    protected $hidden = ['register_pasangan'];

    public function statusLabel(): string
    {
        return match (true) {
            $this->verified_at !== null => 'Terverifikasi',
            $this->catatan_koreksi !== null => 'Perlu Koreksi',
            default => 'Menunggu Verifikasi',
        };
    }

    protected function casts(): array
    {
        return ['angka' => 'array', 'verified_at' => 'datetime', 'register_pasangan' => 'encrypted:array'];
    }
}
