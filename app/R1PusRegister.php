<?php

namespace App;

use App\Models\PenugasanPlkb;
use App\Models\Rt;
use App\Models\Rw;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

final class R1PusRegister
{
    public const METHODS = ['iud' => 'IUD', 'mow' => 'MOW', 'mop' => 'MOP', 'kondom' => 'Kondom', 'implan' => 'Implan', 'suntik' => 'Suntik', 'pil' => 'Pil'];

    public const OTHER = ['hamil' => 'Hamil (H)', 'ingin_segera' => 'Ingin anak segera (IAS)', 'ingin_ditunda' => 'Ingin anak ditunda (IAT)', 'tidak_ingin_lagi' => 'Tidak ingin anak lagi (TIAL)'];

    public const JKN = ['pbi' => 'PBI', 'bukan_pbi' => 'Bukan PBI', 'bukan_peserta' => 'Bukan peserta JKN'];

    public const PLACES = ['pemerintah' => 'Pemerintah', 'swasta' => 'Swasta'];

    public static function validate(#[SensitiveParameter] array $data): array
    {
        $validated = Validator::make(['data' => $data], [
            'data.penugasan_plkb_id' => 'nullable|integer|min:1',
            'data.pasangan' => 'present|array',
            'data.pasangan.*' => 'array:nik_suami,nama_suami,nik_istri,nama_istri,umur_istri,jumlah_anak,umur_anak_terkecil,rw_id,rt_id,jkn,kesertaan,hasil,tempat',
            'data.pasangan.*.nik_suami' => 'nullable|string|digits:16|distinct',
            'data.pasangan.*.nama_suami' => 'required|string|max:150',
            'data.pasangan.*.nik_istri' => 'nullable|string|digits:16|distinct',
            'data.pasangan.*.nama_istri' => 'required|string|max:150',
            'data.pasangan.*.umur_istri' => 'nullable|integer|min:0|max:120',
            'data.pasangan.*.jumlah_anak' => 'nullable|integer|min:0|max:99',
            'data.pasangan.*.umur_anak_terkecil' => 'nullable|integer|min:0|max:120',
            'data.pasangan.*.rw_id' => 'required|integer|min:1',
            'data.pasangan.*.rt_id' => 'required|integer|min:1',
            'data.pasangan.*.jkn' => ['required', Rule::in(array_keys(self::JKN))],
            'data.pasangan.*.kesertaan' => ['nullable', Rule::in(array_keys(self::METHODS + self::OTHER))],
            'data.pasangan.*.hasil' => ['required', Rule::in(array_keys(self::METHODS + self::OTHER))],
            'data.pasangan.*.tempat' => ['nullable', Rule::in(array_keys(self::PLACES)), 'required_if:data.pasangan.*.hasil,'.implode(',', array_keys(self::METHODS))],
        ])->validate()['data'];

        $validated['pasangan'] = array_values($validated['pasangan']);
        foreach ($validated['pasangan'] as &$row) {
            if (! isset(self::METHODS[$row['hasil']])) {
                $row['tempat'] = null;
            }
        }

        return $validated;
    }

    public static function penyuluh(string $desa, string $periode, ?string $connection = null): Builder
    {
        $start = Carbon::createFromFormat('!Y-m', $periode);

        return PenugasanPlkb::on($connection)->where('desa_kelurahan_kode', $desa)->whereNull('dibatalkan_at')
            ->where('tanggal_mulai', '<=', $start->copy()->endOfMonth()->toDateString())
            ->where(fn (Builder $query): Builder => $query->whereNull('tanggal_berakhir')
                ->orWhere('tanggal_berakhir', '>=', $start->toDateString()));
    }

    public static function link(#[SensitiveParameter] array $register, string $desa, string $periode, string $connection): array
    {
        $choices = self::penyuluh($desa, $periode, $connection)->with('plkb')->lockForUpdate()->get()->keyBy('id');
        $id = $register['penugasan_plkb_id'] ?? ($choices->count() === 1 ? $choices->first()->id : null);
        if (($id !== null && ! $choices->has($id)) || ($id === null && $choices->count() > 1)) {
            throw ValidationException::withMessages(['data.penugasan_plkb_id' => 'Pilih Penyuluh KB yang ditugaskan di desa pada bulan laporan.']);
        }
        $assignment = $choices->get($id);
        $register['penugasan_plkb_id'] = $assignment?->id;
        $register['nama_penyuluh'] = $assignment?->plkb->nama_lengkap;

        $rows = collect($register['pasangan']);
        $rws = Rw::on($connection)->where('desa_kelurahan_kode', $desa)->where('status_aktif', true)
            ->whereIn('id', $rows->pluck('rw_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $rts = Rt::on($connection)->whereIn('rw_id', $rws->keys())->where('status_aktif', true)
            ->whereIn('id', $rows->pluck('rt_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        foreach ($register['pasangan'] as $index => &$row) {
            $rw = $rws->get($row['rw_id']);
            $rt = $rts->get($row['rt_id']);
            if ($rw === null || $rt === null || $rt->rw_id !== $rw->id) {
                throw ValidationException::withMessages(['data.pasangan' => 'Periksa RW dan RT pasangan nomor '.($index + 1).'. Pilih wilayah aktif di desa laporan.']);
            }
            $row['rw_id'] = $rw->id;
            $row['rt_id'] = $rt->id;
            $row['dusun_rw'] = $rw->nomor_rw;
            $row['rt'] = $rt->nomor_rt;
        }

        return $register;
    }

    public static function totals(#[SensitiveParameter] array $rows): array
    {
        $totals = array_fill_keys(['pus', 'kb_aktif', 'bukan_peserta', ...array_keys(self::METHODS + self::OTHER)], 0);
        foreach (array_keys(self::METHODS) as $method) {
            foreach (array_keys(self::PLACES) as $place) {
                $totals[$method.'_'.$place] = 0;
            }
        }
        foreach ($rows as $row) {
            $totals['pus']++;
            $result = $row['hasil'] ?? null;
            $place = $row['tempat'] ?? null;
            if (is_string($result) && isset(self::METHODS[$result])) {
                $totals['kb_aktif']++;
                $totals[$result]++;
                if (is_string($place) && isset(self::PLACES[$place])) {
                    $totals[$result.'_'.$place]++;
                }
            } elseif (is_string($result) && isset(self::OTHER[$result])) {
                $totals['bukan_peserta']++;
                $totals[$result]++;
            }
        }

        return $totals;
    }

    public static function maskNik(#[SensitiveParameter] ?string $nik): string
    {
        return $nik === null ? '—' : substr($nik, 0, 6).'******'.substr($nik, -4);
    }
}
