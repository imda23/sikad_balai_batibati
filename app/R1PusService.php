<?php

namespace App;

use App\Models\DesaKelurahan;
use App\Models\PenugasanKaderWilayah;
use App\Models\R1Pus;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class R1PusService
{
    public function save(string $desa, string $periode, array $angka, ?int $id = null): R1Pus
    {
        return $this->write($desa, $periode, $id, $angka);
    }

    public function verify(string $desa, string $periode, int $id): R1Pus
    {
        return $this->write($desa, $periode, $id, null);
    }

    public function submit(string $desa, string $periode, array $angka, ?int $id = null): R1Pus
    {
        return $this->write($desa, $periode, $id, $angka, submit: true);
    }

    public function submitRegister(string $desa, string $periode, #[\SensitiveParameter] array $data, ?int $id = null): R1Pus
    {
        abort_unless(self::assignments(auth('web')->user())->where('desa_kelurahan_kode', $desa)->exists(), 403);
        $register = R1PusRegister::validate($data);

        return $this->write($desa, $periode, $id, R1PusRegister::totals($register['pasangan']), submit: true, register: $register);
    }

    public function returnForCorrection(string $desa, string $periode, int $id, string $note): R1Pus
    {
        $note = trim($note);
        Validator::make(['catatan' => $note], ['catatan' => 'required|string|max:500'])->validate();

        return $this->write($desa, $periode, $id, null, note: $note);
    }

    public static function assignments(?User $user, ?string $connection = null): Builder
    {
        $eligible = config('balai.kader_panel_enabled') === true && $user?->role === 'kader'
            && $user->status_aktif && ! $user->wajib_ganti_password && $user->kader_id !== null;
        $query = PenugasanKaderWilayah::on($connection)->active()
            ->where('jenis_penugasan', 'PPKBD')
            ->where('tanggal_mulai', '<=', today()->toDateString())
            ->whereHas('desaKelurahan', fn (Builder $query): Builder => $query->where('kecamatan_kode', config('balai.kecamatan_kode')));

        return $eligible ? $query->where('kader_id', $user->kader_id) : $query->whereRaw('1 = 0');
    }

    public static function canAccess(?User $user): bool
    {
        return $user !== null && $user->role === 'admin' && $user->status_aktif
            && ! $user->wajib_ganti_password && $user->kader_id === null;
    }

    private function snapshot(R1Pus $report): array
    {
        $snapshot = $report->only(['desa_kelurahan_kode', 'periode']);
        $snapshot['r1_verified'] = $report->verified_at !== null;
        $snapshot['r1_returned'] = $report->catatan_koreksi !== null;
        foreach (array_keys(R1Pus::FIELDS) as $field) {
            $snapshot['r1_'.$field] = $report->angka[$field] ?? null;
        }

        return $snapshot;
    }

    private function write(string $desa, string $periode, ?int $id, ?array $angka, bool $submit = false, ?string $note = null, #[\SensitiveParameter] ?array $register = null): R1Pus
    {
        $actor = auth('web')->user();
        abort_unless($submit ? self::assignments($actor)->where('desa_kelurahan_kode', $desa)->exists() : self::canAccess($actor), 403);
        Validator::make(['periode' => $periode], ['periode' => 'required|date_format:Y-m'])->validate();
        if ($angka !== null && $register === null) {
            $rules = ['data.pus' => 'required|integer|min:0|max:2147483647'];
            foreach (array_diff(array_keys(R1Pus::FIELDS), ['pus']) as $field) {
                $rules['data.'.$field] = 'nullable|integer|min:0|max:2147483647';
            }
            $angka = array_map(fn ($value): ?int => blank($value) ? null : (int) $value, Validator::make(['data' => $angka], $rules)->validate()['data']);
        }

        $saved = app(LocalAreaTransaction::class)->run(function (string $connection) use ($actor, $desa, $periode, $id, $angka, $submit, $note, $register): R1Pus {
            $current = User::on($connection)->lockForUpdate()->find($actor->id);
            $authorized = $submit
                ? self::assignments($current, $connection)->where('desa_kelurahan_kode', $desa)->lockForUpdate()->first() !== null
                : self::canAccess($current);
            abort_unless($authorized, 403);
            DesaKelurahan::on($connection)->where('kecamatan_kode', config('balai.kecamatan_kode'))->lockForUpdate()->findOrFail($desa);
            $query = R1Pus::on($connection)->where('desa_kelurahan_kode', $desa)->where('periode', $periode.'-01');
            $report = $query->lockForUpdate()->first();
            if ($id === null && $report !== null) {
                throw ValidationException::withMessages(['data.pus' => 'Rekap desa dan bulan ini sudah ada. Buka kembali laporan untuk mengoreksinya.']);
            }
            abort_if($id !== null && $report?->id !== $id, 404);
            $before = $report === null ? null : $this->snapshot($report);
            $report ??= $query->getModel()->forceFill(['desa_kelurahan_kode' => $desa, 'periode' => $periode.'-01']);
            if ($submit) {
                abort_if($id !== null && $report->catatan_koreksi === null, 409, 'Rekap ini sudah dikirim.');
                $report->forceFill(['angka' => $angka, 'verified_at' => null, 'catatan_koreksi' => null]);
                abort_if($register === null && $report->register_pasangan !== null, 409);
                if ($register !== null) {
                    $report->register_pasangan = [
                        ...R1PusRegister::link($register, $desa, $periode, $connection),
                        'nama_kader' => $current->kader->nama_lengkap,
                    ];
                }
                $action = 'submitted';
            } elseif ($note !== null) {
                abort_if($report->verified_at !== null || $report->catatan_koreksi !== null, 409);
                $report->catatan_koreksi = $note;
                $action = 'returned';
            } elseif ($angka !== null) {
                abort_if($report->register_pasangan !== null, 409);
                $report->forceFill(['angka' => $angka, 'verified_at' => null, 'catatan_koreksi' => null]);
                $action = $id === null ? 'created' : 'updated';
            } else {
                abort_if($report->catatan_koreksi !== null, 409);
                if ($report->verified_at !== null) {
                    return $report;
                }
                $report->verified_at = now();
                $action = 'verified';
            }
            $report->save();
            app(AuditService::class)->record($report, 'r1_pus.'.$action, $before, $this->snapshot($report), $note, $current);

            return $report;
        });

        return $saved->setConnection(null);
    }
}
