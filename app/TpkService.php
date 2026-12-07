<?php

namespace App;

use App\Models\DesaKelurahan;
use App\Models\KeanggotaanTpk;
use App\Models\TimTpk;
use App\Models\User;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class TpkService
{
    public function bentuk(string $desa, string $mulai): void
    {
        $this->run(function (string $connection, User $actor) use ($desa, $mulai): void {
            $this->date($mulai, 'tanggal_mulai');
            if (! DesaKelurahan::on($connection)->where('kecamatan_kode', config('balai.kecamatan_kode'))->whereKey($desa)->exists()) {
                $this->invalid('desa_kelurahan_kode', 'Pilih desa di wilayah kerja Balai.');
            }
            if ($this->overlaps(TimTpk::on($connection)->where('desa_kelurahan_kode', $desa), $mulai)->exists()) {
                $this->invalid('tanggal_mulai', 'Periode tim bertabrakan dengan periode di desa ini.');
            }
            $this->save(new TimTpk, $connection, ['desa_kelurahan_kode' => $desa, 'tanggal_mulai' => $mulai], 'tpk.team_created', $actor);
        });
    }

    public function isi(int $timId, string $peran, int $kaderId, string $mulai, ?int $gantiId = null): void
    {
        $this->run(function (string $connection, User $actor) use ($timId, $peran, $kaderId, $mulai, $gantiId): void {
            $this->date($mulai, 'tanggal_mulai');
            $tim = $this->team($connection, $timId);
            $this->requireActive($tim);
            if ($mulai < $tim->tanggal_mulai) {
                $this->invalid('tanggal_mulai', 'Keanggotaan harus dimulai dalam periode tim.');
            }
            if (! array_key_exists($peran, KeanggotaanTpk::PERAN)) {
                $this->invalid('peran', 'Pilih peran TPK yang tersedia.');
            }
            if (! DB::connection($connection)->table('kader')->where('id', $kaderId)->lockForUpdate()->first(['id'])) {
                $this->invalid('kader_id', 'Pilih Kader yang terdaftar.');
            }
            if ($gantiId !== null) {
                $lama = KeanggotaanTpk::on($connection)->where('tim_tpk_id', $timId)->where('peran', $peran)->findOrFail($gantiId);
                $this->requireActive($lama);
                if ((int) $lama->kader_id === $kaderId || $mulai <= $lama->getRawOriginal('tanggal_mulai')) {
                    $this->invalid('tanggal_mulai', 'Pilih Kader lain dan tanggal setelah keanggotaan lama dimulai.');
                }
                $this->save($lama, $connection, ['tanggal_berakhir' => (new BalaiDate(new \DateTimeZone(config('app.timezone'))))->dayBefore($mulai)], 'tpk.member_ended', $actor, 'Pergantian anggota');
            }
            $conflicts = KeanggotaanTpk::on($connection)->where(function (Builder $query) use ($timId, $peran, $kaderId): void {
                $query->where('kader_id', $kaderId)->orWhere(fn (Builder $slot) => $slot->where('tim_tpk_id', $timId)->where('peran', $peran));
            });
            if ($this->overlaps($conflicts, $mulai)->exists()) {
                $this->invalid('tanggal_mulai', 'Periode bertabrakan dengan keanggotaan Kader atau slot ini.');
            }
            $this->save(new KeanggotaanTpk, $connection, [
                'tim_tpk_id' => $timId, 'peran' => $peran, 'kader_id' => $kaderId, 'tanggal_mulai' => $mulai,
            ], 'tpk.member_created', $actor);
        });
    }

    public function tutup(int $timId, ?int $anggotaId, ?string $akhir, string $alasan): void
    {
        $this->run(function (string $connection, User $actor) use ($timId, $anggotaId, $akhir, $alasan): void {
            Validator::make(['alasan' => trim($alasan)], ['alasan' => 'required|string|max:1000'])->validate();
            $tim = $this->team($connection, $timId);
            $record = $anggotaId === null ? $tim : KeanggotaanTpk::on($connection)->where('tim_tpk_id', $timId)->findOrFail($anggotaId);
            if ($record->dibatalkan_at !== null) {
                $this->invalid('alasan', 'Entri sudah dibatalkan.');
            }
            if ($akhir !== null) {
                $this->requireActive($record);
                $this->date($akhir, 'tanggal_berakhir');
                if ($akhir < $record->getRawOriginal('tanggal_mulai')) {
                    $this->invalid('tanggal_berakhir', 'Tanggal akhir mendahului tanggal mulai.');
                }
            }
            if ($anggotaId === null) {
                $members = KeanggotaanTpk::on($connection)->where('tim_tpk_id', $timId)->whereNull('dibatalkan_at');
                if ($akhir !== null) {
                    $members->where(fn (Builder $query) => $query->whereNull('tanggal_berakhir')->orWhere('tanggal_berakhir', '>', $akhir));
                }
                if ($members->exists()) {
                    $this->invalid($akhir === null ? 'alasan' : 'tanggal_berakhir', 'Selesaikan atau batalkan keanggotaan terkait terlebih dahulu.');
                }
            }
            $changes = $akhir === null ? ['dibatalkan_at' => now()] : ['tanggal_berakhir' => $akhir];
            $subject = $anggotaId === null ? 'team' : 'member';
            $action = $akhir === null ? 'cancelled' : 'ended';
            $this->save($record, $connection, $changes, "tpk.{$subject}_{$action}", $actor, trim($alasan));
        });
    }

    private function team(string $connection, int $id): TimTpk
    {
        return TimTpk::on($connection)->whereHas('desa', fn (Builder $query) => $query->where('kecamatan_kode', config('balai.kecamatan_kode')))->findOrFail($id);
    }

    private function overlaps(Builder $query, string $mulai): Builder
    {
        return $query->whereNull('dibatalkan_at')->where(fn (Builder $period) => $period->whereNull('tanggal_berakhir')->orWhere('tanggal_berakhir', '>=', $mulai));
    }

    private function requireActive(Model $record): void
    {
        if ($record->tanggal_berakhir !== null || $record->dibatalkan_at !== null) {
            $this->invalid('tanggal_mulai', 'Periode sudah berakhir atau dibatalkan.');
        }
    }

    private function date(string $date, string $field): void
    {
        Validator::make([$field => $date], [$field => ['required', 'date_format:Y-m-d', 'before_or_equal:'.(new BalaiDate(new \DateTimeZone(config('app.timezone'))))->today()]])->validate();
    }

    private function save(Model $record, string $connection, array $changes, string $action, User $actor, ?string $reason = null): void
    {
        $fields = ['desa_kelurahan_kode', 'tim_tpk_id', 'kader_id', 'peran', 'tanggal_mulai', 'tanggal_berakhir', 'dibatalkan_at'];
        $before = $record->exists ? array_intersect_key($record->attributesToArray(), array_flip($fields)) : null;
        $record->setConnection($connection)->forceFill($changes)->save();
        app(AuditService::class)->record($record, $action, $before, array_intersect_key($record->attributesToArray(), array_flip($fields)), $reason, $actor);
    }

    private function run(Closure $operation): void
    {
        $actor = auth('web')->user();
        if (! $actor instanceof User) {
            throw new AuthorizationException;
        }

        app(LocalAreaTransaction::class)->run(function (string $connection) use ($actor, $operation): void {
            $current = User::on($connection)->lockForUpdate()->find($actor->id);
            if ($current === null || $current->role !== 'admin' || ! $current->status_aktif || $current->wajib_ganti_password || $current->kader_id !== null) {
                throw new AuthorizationException;
            }

            DB::connection($connection)->table('kecamatan')->where('kode', config('balai.kecamatan_kode'))->lockForUpdate()->firstOrFail();
            $operation($connection, $current);
        });
    }

    private function invalid(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
