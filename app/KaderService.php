<?php

namespace App;

use App\Models\DesaKelurahan;
use App\Models\Kader;
use App\Models\PenugasanKaderWilayah;
use App\Models\Rw;
use App\Models\User;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class KaderService
{
    /** @return array<string, array<int, mixed>> */
    public static function rules(): array
    {
        return [
            'nik' => ['required', 'string', 'regex:/\A[0-9]{16}\z/'],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'jenis_kelamin' => ['required', Rule::in(['Laki-laki', 'Perempuan'])],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'no_telepon' => ['nullable', 'string', 'max:20', 'regex:/\A\+?[0-9][0-9 ()-]*\z/'],
            'provinsi_domisili_kode' => ['required', 'string', 'max:20'],
            'kabupaten_kota_domisili_kode' => ['required', 'string', 'max:20'],
            'kecamatan_domisili_kode' => ['required', 'string', 'max:20'],
            'desa_kelurahan_domisili_kode' => ['required', 'string', 'max:20'],
            'rw_domisili' => ['nullable', 'string', 'max:10'],
            'rt_domisili' => ['nullable', 'string', 'max:10'],
            'alamat_lengkap_tambahan' => ['nullable', 'string', 'max:10000'],
        ];
    }

    /** @param array<string, mixed> $input */
    public function save(array $input, ?int $id = null, ?string $importConnection = null, bool $deriveDomicile = false): Kader
    {
        $this->keys($input, [...array_keys(self::rules()), 'alasan']);

        return $this->run(function (string $connection, ?User $actor) use ($input, $id, $deriveDomicile): Kader {
            $record = $id === null ? new Kader : Kader::on($connection)->lockForUpdate()->findOrFail($id);
            $record->setConnection($connection);
            if ($actor !== null) {
                Gate::forUser($actor)->authorize($id === null ? 'create' : 'update', $id === null ? Kader::class : $record);
            }
            $before = $id === null ? null : array_intersect_key($record->attributesToArray(), self::rules());
            $defaults = array_fill_keys(['tempat_lahir', 'no_telepon', 'rw_domisili', 'rt_domisili', 'alamat_lengkap_tambahan'], null);
            $data = array_replace($defaults, $before ?? [], array_diff_key($input, ['alasan' => true]));
            foreach ($data as $field => $value) {
                $data[$field] = is_string($value) ? trim($value) : $value;
                if (array_key_exists($field, $defaults)) {
                    $data[$field] = CoreIdentifierValidator::normalizeOptionalText($data[$field]);
                }
            }
            if ($deriveDomicile) {
                $villageCode = $data['desa_kelurahan_domisili_kode'] ?? null;
                $village = is_string($villageCode)
                    ? DesaKelurahan::on($connection)->with('kecamatan.kabupatenKota')->find($villageCode)
                    : null;
                if ($village === null) {
                    $this->invalid('desa_kelurahan_domisili_kode', 'Pilih desa domisili yang terdaftar.');
                }
                $data['kecamatan_domisili_kode'] = $village->kecamatan_kode;
                $data['kabupaten_kota_domisili_kode'] = $village->kecamatan->kabupaten_kota_kode;
                $data['provinsi_domisili_kode'] = $village->kecamatan->kabupatenKota->provinsi_kode;
            }
            $data = Validator::make($data, self::rules())->validate();
            if ($data['kecamatan_domisili_kode'] !== config('balai.kecamatan_kode')
                && ($id === null || $record->desa_kelurahan_domisili_kode !== $data['desa_kelurahan_domisili_kode'])) {
                $this->invalid('desa_kelurahan_domisili_kode', 'Pilih desa domisili di Kecamatan Bati-Bati.');
            }
            CoreIdentifierValidator::kader($data, $id === null ? null : $record);
            $reason = $this->reason($input['alasan'] ?? null, 'alasan', $id !== null && $data['nik'] !== $record->nik);
            $record->fill($data);
            if ($id === null || $record->isDirty()) {
                $record->saveOrFail();
                $this->audit($record, $id === null ? 'kader.created' : 'kader.updated', $before, array_intersect_key($record->attributesToArray(), self::rules()), $reason, $actor);
            }

            return $record;
        }, $importConnection);
    }

    public function delete(int $id): void
    {
        $this->run(function (string $connection, User $actor) use ($id): void {
            $record = Kader::on($connection)->lockForUpdate()->findOrFail($id);
            Gate::forUser($actor)->authorize('delete', $record);
            $this->audit($record, 'kader.deleted', array_intersect_key($record->attributesToArray(), self::rules()), null, null, $actor);
            $record->deleteOrFail();
        });
    }

    /** @param array<string, mixed> $input */
    public function assign(array $input, ?string $importConnection = null): PenugasanKaderWilayah
    {
        $this->keys($input, ['kader_id', 'jenis_penugasan', 'desa_kelurahan_kode', 'rw_id', 'tanggal_mulai', 'tanggal_berakhir', 'alasan_berakhir', 'alasan']);

        return $this->run(function (string $connection, ?User $actor) use ($input): PenugasanKaderWilayah {
            $data = $this->validateAssignment($input);
            $reason = $this->reason($input['alasan'] ?? null, 'alasan', $data['tanggal_mulai'] < today()->toDateString());
            $this->lockParents($connection, [$data['kader_id']], [$data]);
            $this->target($data, $connection);
            if ($actor !== null) {
                Gate::forUser($actor)->authorize('create', PenugasanKaderWilayah::class);
            }

            return $this->createAssignment($data, $connection, $reason, $actor);
        }, $importConnection);
    }

    /** @param array<string, mixed> $input */
    public function replace(int $id, array $input): PenugasanKaderWilayah
    {
        return $this->transition($id, $input, false);
    }

    /** @param array<string, mixed> $input */
    public function transfer(int $id, array $input): PenugasanKaderWilayah
    {
        return $this->transition($id, $input, true);
    }

    /** @param array<string, mixed> $input */
    private function transition(int $id, array $input, bool $transfer): PenugasanKaderWilayah
    {
        $this->keys($input, ['kader_id', 'jenis_penugasan', 'desa_kelurahan_kode', 'rw_id', 'tanggal_mulai', 'alasan']);

        return $this->run(function (string $connection, User $actor) use ($id, $input, $transfer): PenugasanKaderWilayah {
            $data = $this->validateAssignment($input);
            $reason = $this->reason($input['alasan'] ?? null, 'alasan', true);
            $reference = PenugasanKaderWilayah::on($connection)->findOrFail($id);
            $this->lockParents($connection, [$reference->kader_id, $data['kader_id']], [$reference->getAttributes(), $data]);
            $old = PenugasanKaderWilayah::on($connection)->lockForUpdate()->findOrFail($id);
            Gate::forUser($actor)->authorize('create', PenugasanKaderWilayah::class);
            $this->requireActive($old);
            $sameTarget = $data['jenis_penugasan'] === $old->jenis_penugasan && $data['desa_kelurahan_kode'] === $old->desa_kelurahan_kode && (int) $data['rw_id'] === (int) $old->rw_id;
            if ($transfer ? ((int) $data['kader_id'] !== $old->kader_id || $sameTarget) : ((int) $data['kader_id'] === $old->kader_id || ! $sameTarget)) {
                $this->invalid('record', 'Pergantian harus pada target sama dengan Kader berbeda; pemindahan untuk Kader sama ke target berbeda.');
            }
            if ($data['tanggal_mulai'] <= $old->tanggal_mulai->toDateString()) {
                $this->invalid('tanggal_mulai', 'Mulai baru harus setelah tanggal mulai lama. Untuk entri keliru, gunakan koreksi atau pembatalan.');
            }
            $this->target($data, $connection);
            $before = $this->snapshot($old);
            $dates = new BalaiDate(new \DateTimeZone(config('app.timezone')));
            $old->fill(['tanggal_berakhir' => $dates->dayBefore($data['tanggal_mulai']), 'alasan_berakhir' => $reason])->saveOrFail();
            $new = $this->createAssignment($data, $connection, $reason, $actor);
            $this->audit($old, $transfer ? 'kader.assignment_transferred' : 'kader.assignment_replaced', $before, $this->snapshot($old), $reason, $actor);

            return $new;
        });
    }

    /** @param array<string, mixed> $input */
    public function end(int $id, array $input): PenugasanKaderWilayah
    {
        $this->keys($input, ['tanggal_berakhir', 'alasan_berakhir']);

        return $this->mutate($id, function (PenugasanKaderWilayah $record, User $actor) use ($input): void {
            $this->requireActive($record);
            $reason = $this->reason($input['alasan_berakhir'] ?? null, 'alasan_berakhir', true);
            $data = $this->validateAssignment(array_replace($this->snapshot($record), $input, ['alasan_berakhir' => $reason]));
            $before = $this->snapshot($record);
            $record->fill(['tanggal_berakhir' => $data['tanggal_berakhir'], 'alasan_berakhir' => $reason]);
            if ($record->tanggal_berakhir === null) {
                $this->invalid('tanggal_berakhir', 'Tanggal akhir wajib diisi.');
            }
            $record->saveOrFail();
            $this->audit($record, 'kader.assignment_ended', $before, $this->snapshot($record), $reason, $actor);
        });
    }

    /** @param array<string, mixed> $input */
    public function correct(int $id, array $input): PenugasanKaderWilayah
    {
        $this->keys($input, ['tanggal_mulai', 'tanggal_berakhir', 'alasan_berakhir', 'alasan']);

        return $this->mutate($id, function (PenugasanKaderWilayah $record, User $actor) use ($input): void {
            if ($record->dibatalkan_at !== null) {
                $this->invalid('record', 'Entri dibatalkan tidak dapat dikoreksi.');
            }
            $reason = $this->reason($input['alasan'] ?? null, 'alasan', true);
            $data = $this->validateAssignment(array_replace($this->snapshot($record), $input));
            $this->conflicts($data, $record->getConnectionName(), $record->id);
            $before = $this->snapshot($record);
            $record->fill(array_intersect_key($data, array_flip(['tanggal_mulai', 'tanggal_berakhir', 'alasan_berakhir'])))->saveOrFail();
            $this->audit($record, 'kader.assignment_corrected', $before, $this->snapshot($record), $reason, $actor);
        });
    }

    public function cancel(int $id, string $reason): PenugasanKaderWilayah
    {
        return $this->mutate($id, function (PenugasanKaderWilayah $record, User $actor) use ($reason): void {
            if ($record->dibatalkan_at !== null) {
                $this->invalid('record', 'Penugasan sudah dibatalkan.');
            }
            $reason = $this->reason($reason, 'alasan_pembatalan', true);
            $before = $this->snapshot($record);
            $record->fill(['dibatalkan_at' => now(), 'alasan_pembatalan' => $reason])->saveOrFail();
            $this->audit($record, 'kader.assignment_cancelled', $before, $this->snapshot($record), $reason, $actor);
        });
    }

    private function mutate(int $id, Closure $operation): PenugasanKaderWilayah
    {
        return $this->run(function (string $connection, User $actor) use ($id, $operation): PenugasanKaderWilayah {
            $reference = PenugasanKaderWilayah::on($connection)->findOrFail($id);
            $this->lockParents($connection, [$reference->kader_id], [$reference->getAttributes()]);
            $record = PenugasanKaderWilayah::on($connection)->lockForUpdate()->findOrFail($id);
            Gate::forUser($actor)->authorize('create', PenugasanKaderWilayah::class);
            $operation($record, $actor);

            return $record;
        });
    }

    /** @param array<string, mixed> $input
     * @return array<string, mixed> */
    public function validateAssignment(array $input): array
    {
        $data = $input + ['desa_kelurahan_kode' => null, 'rw_id' => null, 'tanggal_berakhir' => null, 'alasan_berakhir' => null];
        foreach (['desa_kelurahan_kode', 'rw_id', 'tanggal_berakhir', 'alasan_berakhir'] as $field) {
            $data[$field] = CoreIdentifierValidator::normalizeOptionalText($data[$field]);
        }

        return Validator::make($data, [
            'kader_id' => ['required', 'integer'],
            'jenis_penugasan' => ['required', Rule::in(['PPKBD', 'SUB_PPKBD'])],
            'desa_kelurahan_kode' => ['nullable', 'required_if:jenis_penugasan,PPKBD', 'prohibited_if:jenis_penugasan,SUB_PPKBD', 'string', 'max:20'],
            'rw_id' => ['nullable', 'required_if:jenis_penugasan,SUB_PPKBD', 'prohibited_if:jenis_penugasan,PPKBD', 'integer'],
            'tanggal_mulai' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'tanggal_berakhir' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai', 'before_or_equal:today'],
            'alasan_berakhir' => ['nullable', 'required_with:tanggal_berakhir', Rule::prohibitedIf($data['tanggal_berakhir'] === null), 'string', 'max:1000'],
        ])->validate();
    }

    /** @param list<int|string> $kaderIds
     * @param list<array<string, mixed>> $targets */
    private function lockParents(string $connection, array $kaderIds, array $targets): void
    {
        $kaderIds = array_unique($kaderIds);
        sort($kaderIds, SORT_NUMERIC);
        foreach ($kaderIds as $id) {
            if (Kader::on($connection)->lockForUpdate()->find($id) === null) {
                $this->invalid('kader_id', 'Identitas Kader tidak ditemukan.');
            }
        }
        $rwIds = array_values(array_unique(array_filter(array_column($targets, 'rw_id'))));
        sort($rwIds, SORT_NUMERIC);
        $villages = array_filter(array_column($targets, 'desa_kelurahan_kode'));
        foreach ($rwIds as $id) {
            $rw = Rw::on($connection)->find($id);
            if ($rw === null) {
                $this->invalid('rw_id', 'RW tidak ditemukan.');
            }
            $villages[] = $rw->desa_kelurahan_kode;
        }
        $villages = array_unique($villages);
        sort($villages, SORT_STRING);
        foreach ($villages as $code) {
            if (DesaKelurahan::on($connection)->whereKey($code)->lockForUpdate()->first() === null) {
                $this->invalid('desa_kelurahan_kode', 'Desa/Kelurahan tidak ditemukan.');
            }
        }
        foreach ($rwIds as $id) {
            $rw = Rw::on($connection)->lockForUpdate()->findOrFail($id);
            if (! in_array($rw->desa_kelurahan_kode, $villages, true)) {
                $this->invalid('rw_id', 'Induk RW berubah; muat ulang pilihan.');
            }
        }
    }

    /** @param array<string, mixed> $data */
    private function target(array $data, string $connection): void
    {
        $code = $data['desa_kelurahan_kode'];
        if ($data['jenis_penugasan'] === 'SUB_PPKBD') {
            $rw = Rw::on($connection)->lockForUpdate()->findOrFail($data['rw_id']);
            if (! $rw->status_aktif) {
                $this->invalid('rw_id', 'Pilih RW aktif.');
            }
            $code = $rw->desa_kelurahan_kode;
        }
        $village = DesaKelurahan::on($connection)->whereKey($code)->lockForUpdate()->first();
        if ($village === null || $village->kecamatan_kode !== config('balai.kecamatan_kode')) {
            $this->invalid($data['jenis_penugasan'] === 'SUB_PPKBD' ? 'rw_id' : 'desa_kelurahan_kode', 'Pilih target dalam kecamatan operasional.');
        }
    }

    /** @param array<string, mixed> $data */
    private function conflicts(array $data, string $connection, ?int $except = null): void
    {
        $query = PenugasanKaderWilayah::on($connection)->whereNull('dibatalkan_at')->when($except !== null, fn ($query) => $query->where('id', '!=', $except))
            ->where(function ($query) use ($data): void {
                $query->where('kader_id', $data['kader_id'])->orWhere(function ($target) use ($data): void {
                    $target->where('jenis_penugasan', $data['jenis_penugasan']);
                    if ($data['jenis_penugasan'] === 'PPKBD') {
                        $target->where('desa_kelurahan_kode', $data['desa_kelurahan_kode']);
                    } else {
                        $target->where('rw_id', $data['rw_id']);
                    }
                });
            })->where(fn ($query) => $query->whereNull('tanggal_berakhir')->orWhere('tanggal_berakhir', '>=', $data['tanggal_mulai']));
        if ($data['tanggal_berakhir'] !== null) {
            $query->where('tanggal_mulai', '<=', $data['tanggal_berakhir']);
        }
        if ($query->lockForUpdate()->first(['id']) !== null) {
            $this->invalid('tanggal_mulai', 'Periode bertumpang tindih: Kader atau target sudah memiliki penugasan pada tanggal tersebut.');
        }
    }

    /** @param array<string, mixed> $data */
    private function createAssignment(array $data, string $connection, ?string $reason, ?User $actor): PenugasanKaderWilayah
    {
        $this->conflicts($data, $connection);
        $record = new PenugasanKaderWilayah;
        $record->setConnection($connection);
        $record->fill($data)->saveOrFail();
        $this->audit($record, 'kader.assignment_created', null, $this->snapshot($record), $reason, $actor);

        return $record;
    }

    private function requireActive(PenugasanKaderWilayah $record): void
    {
        if ($record->tanggal_berakhir !== null || $record->dibatalkan_at !== null) {
            $this->invalid('record', 'Penugasan sudah berakhir atau dibatalkan.');
        }
    }

    private function run(Closure $operation, ?string $importConnection = null): mixed
    {
        if ($importConnection !== null) {
            $connection = DB::connection($importConnection);
            if (! app()->runningInConsole() || auth('web')->user() !== null || ! $connection instanceof PinnedMySqlConnection || $connection->transactionLevel() < 1) {
                throw new AuthorizationException;
            }

            return $operation($importConnection, null);
        }
        $actor = auth('web')->user();
        if (! $actor instanceof User) {
            throw new AuthorizationException;
        }
        try {
            $result = app(LocalAreaTransaction::class)->run(function (string $connection) use ($actor, $operation): mixed {
                $current = User::on($connection)->lockForUpdate()->find($actor->id);
                if ($current === null || $current->role !== 'admin' || ! $current->status_aktif || $current->wajib_ganti_password) {
                    throw new AuthorizationException;
                }

                return $operation($connection, $current);
            });
        } catch (QueryException $exception) {
            if (($exception->errorInfo[1] ?? null) === 1062) {
                $this->invalid('input', 'Data sudah terdaftar; muat ulang dan periksa kembali.');
            }
            throw $exception;
        }
        if ($result instanceof Model) {
            $result->setConnection(DB::getDefaultConnection());
        }

        return $result;
    }

    /** @param array<string, mixed>|null $before
     * @param array<string, mixed>|null $after */
    private function audit(Model $record, string $action, ?array $before, ?array $after, ?string $reason, ?User $actor): void
    {
        app(AuditService::class)->record($record, $action, $before, $after, $actor === null ? 'impor data awal' : $reason, $actor, $actor === null ? 'system:import' : null);
    }

    /** @return array<string, mixed> */
    private function snapshot(PenugasanKaderWilayah $record): array
    {
        return array_intersect_key($record->attributesToArray(), array_flip(['kader_id', 'jenis_penugasan', 'desa_kelurahan_kode', 'rw_id', 'tanggal_mulai', 'tanggal_berakhir', 'dibatalkan_at', 'alasan_pembatalan', 'alasan_berakhir']));
    }

    private function reason(mixed $reason, string $field, bool $required): ?string
    {
        $reason = CoreIdentifierValidator::normalizeOptionalText(is_string($reason) ? trim($reason) : $reason);

        return Validator::make([$field => $reason], [$field => [$required ? 'required' : 'nullable', 'string', 'max:1000']])->validate()[$field] ?? null;
    }

    /** @param array<string, mixed> $input
     * @param list<string> $allowed */
    private function keys(array $input, array $allowed): void
    {
        if (array_diff(array_keys($input), $allowed) !== []) {
            $this->invalid('input', 'Isian tidak diizinkan.');
        }
    }

    private function invalid(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
