<?php

namespace App;

use App\Models\DesaKelurahan;
use App\Models\PenugasanPlkb;
use App\Models\Plkb;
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

class PlkbService
{
    /** @return array<string, array<int, mixed>> */
    public static function rules(): array
    {
        return [
            'nik' => ['required', 'string', 'regex:/\A[0-9]{16}\z/'],
            'nip' => ['nullable', 'string', 'max:30'],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'jenis_kelamin' => ['required', 'string', 'max:20'],
            'tempat_lahir' => ['required', 'string', 'max:100'],
            'tanggal_lahir' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'alamat' => ['required', 'string', 'max:10000'],
            'no_hp' => ['required', 'string', 'max:20', 'regex:/\A\+?[0-9][0-9 ()-]*\z/'],
            'pangkat_golongan' => ['nullable', 'string', 'max:100'],
            'jabatan' => ['required', 'string', 'max:100'],
            'status_kepegawaian' => ['required', 'string', 'max:100'],
            'pendidikan_terakhir' => ['nullable', 'string', 'max:100'],
            'tanggal_mulai_tugas' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'status_aktif' => ['required', 'boolean'],
        ];
    }

    /** @param array<string, mixed> $input */
    public function save(array $input, ?int $id = null, ?string $importConnection = null): Plkb
    {
        $this->keys($input, [...array_keys(self::rules()), 'alasan']);

        return $this->run(function (string $connection, ?User $actor) use ($input, $id): Plkb {
            $record = $id === null ? new Plkb : Plkb::on($connection)->lockForUpdate()->findOrFail($id);
            $record->setConnection($connection);
            if ($actor !== null) {
                Gate::forUser($actor)->authorize($id === null ? 'create' : 'update', $id === null ? Plkb::class : $record);
            }
            $before = $id === null ? null : array_intersect_key($record->attributesToArray(), self::rules());
            $data = array_replace(['nip' => null, 'pangkat_golongan' => null, 'pendidikan_terakhir' => null, 'status_aktif' => true], $before ?? [], array_diff_key($input, ['alasan' => true]));
            foreach ($data as $key => $value) {
                if (is_string($value)) {
                    $data[$key] = trim($value);
                }
            }
            foreach (['nip', 'pangkat_golongan', 'pendidikan_terakhir'] as $field) {
                $data[$field] = CoreIdentifierValidator::normalizeOptionalText($data[$field]);
            }
            $data = Validator::make($data, self::rules())->validate();
            CoreIdentifierValidator::plkb($data, $id === null ? null : $record);
            $reason = $this->reason($input['alasan'] ?? null, 'alasan', $id !== null && ($data['nik'] !== $record->nik || $data['nip'] !== $record->nip));
            if (! $data['status_aktif'] && $id !== null && $record->penugasan()->active()->lockForUpdate()->first(['id']) !== null) {
                $this->invalid('status_aktif', 'Akhiri atau batalkan seluruh penugasan aktif terlebih dahulu.');
            }
            $record->fill($data);
            if ($id === null || $record->isDirty()) {
                $record->saveOrFail();
                $this->audit($record, $id === null ? 'plkb.created' : 'plkb.updated', $before, array_intersect_key($record->attributesToArray(), self::rules()), $reason, $actor);
            }

            return $record;
        }, $importConnection);
    }

    /** @param array<string, mixed> $input */
    public function assign(array $input, ?string $importConnection = null): PenugasanPlkb
    {
        $this->keys($input, ['plkb_id', 'desa_kelurahan_kode', 'tanggal_mulai', 'tanggal_berakhir', 'alasan_berakhir', 'alasan']);

        return $this->run(function (string $connection, ?User $actor) use ($input): PenugasanPlkb {
            $data = $input + ['tanggal_berakhir' => null, 'alasan_berakhir' => null];
            foreach (['tanggal_berakhir', 'alasan_berakhir'] as $field) {
                $data[$field] = CoreIdentifierValidator::normalizeOptionalText($data[$field]);
            }
            $data = Validator::make($data, [
                'plkb_id' => ['required', 'integer'], 'desa_kelurahan_kode' => ['required', 'string', 'max:20'],
                'tanggal_mulai' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
                'tanggal_berakhir' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai', 'before_or_equal:today'],
                'alasan_berakhir' => ['nullable', 'required_with:tanggal_berakhir', Rule::prohibitedIf($data['tanggal_berakhir'] === null), 'string', 'max:1000'],
            ])->validate();
            $reason = $this->reason($input['alasan'] ?? null, 'alasan', $data['tanggal_mulai'] < today()->toDateString());
            $plkb = Plkb::on($connection)->lockForUpdate()->find($data['plkb_id']);
            if ($plkb === null || ! $plkb->status_aktif) {
                $this->invalid('plkb_id', 'Pilih PLKB aktif.');
            }
            $this->village($data['desa_kelurahan_kode'], $connection, true);
            if ($actor !== null) {
                Gate::forUser($actor)->authorize('create', PenugasanPlkb::class);
            }
            $conflict = PenugasanPlkb::on($connection)->where('plkb_id', $plkb->id)->where('desa_kelurahan_kode', $data['desa_kelurahan_kode'])->whereNull('dibatalkan_at')
                ->where(fn ($query) => $query->whereNull('tanggal_berakhir')->orWhere('tanggal_berakhir', '>=', $data['tanggal_mulai']));
            if ($data['tanggal_berakhir'] !== null) {
                $conflict->where('tanggal_mulai', '<=', $data['tanggal_berakhir']);
            }
            if ($conflict->lockForUpdate()->first(['id']) !== null) {
                $this->invalid('tanggal_mulai', 'Periode bertumpang tindih untuk pasangan PLKB dan Desa ini.');
            }
            $record = new PenugasanPlkb;
            $record->setConnection($connection);
            $record->fill($data)->saveOrFail();
            $this->audit($record, 'plkb.assignment_created', null, $this->snapshot($record), $reason, $actor);

            return $record;
        }, $importConnection);
    }

    /** @param array<string, mixed> $input */
    public function end(int $id, array $input): PenugasanPlkb
    {
        $this->keys($input, ['tanggal_berakhir', 'alasan_berakhir']);

        return $this->mutateAssignment($id, function (PenugasanPlkb $record, User $actor) use ($input): void {
            if ($record->tanggal_berakhir !== null || $record->dibatalkan_at !== null) {
                $this->invalid('record', 'Penugasan sudah berakhir atau dibatalkan.');
            }
            $data = Validator::make($input, ['tanggal_berakhir' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$record->tanggal_mulai->toDateString(), 'before_or_equal:today'], 'alasan_berakhir' => ['required', 'string', 'max:1000']])->validate();
            $data['alasan_berakhir'] = $this->reason($data['alasan_berakhir'], 'alasan_berakhir', true);
            $before = $this->snapshot($record);
            $record->fill($data)->saveOrFail();
            $this->audit($record, 'plkb.assignment_ended', $before, $this->snapshot($record), $data['alasan_berakhir'], $actor);
        });
    }

    public function cancel(int $id, string $reason): PenugasanPlkb
    {
        return $this->mutateAssignment($id, function (PenugasanPlkb $record, User $actor) use ($reason): void {
            if ($record->dibatalkan_at !== null) {
                $this->invalid('record', 'Penugasan sudah dibatalkan.');
            }
            $reason = $this->reason($reason, 'alasan_pembatalan', true);
            $before = $this->snapshot($record);
            $record->fill(['dibatalkan_at' => now(), 'alasan_pembatalan' => $reason])->saveOrFail();
            $this->audit($record, 'plkb.assignment_cancelled', $before, $this->snapshot($record), $reason, $actor);
        });
    }

    public function delete(int $id): void
    {
        $this->run(function (string $connection, User $actor) use ($id): void {
            $record = Plkb::on($connection)->lockForUpdate()->findOrFail($id);
            Gate::forUser($actor)->authorize('delete', $record);
            $this->audit($record, 'plkb.deleted', array_intersect_key($record->attributesToArray(), self::rules()), null, null, $actor);
            $record->deleteOrFail();
        });
    }

    private function mutateAssignment(int $id, Closure $operation): PenugasanPlkb
    {
        return $this->run(function (string $connection, User $actor) use ($id, $operation): PenugasanPlkb {
            $reference = PenugasanPlkb::on($connection)->findOrFail($id);
            Plkb::on($connection)->lockForUpdate()->findOrFail($reference->plkb_id);
            $this->village($reference->desa_kelurahan_kode, $connection, false);
            $record = PenugasanPlkb::on($connection)->lockForUpdate()->findOrFail($id);
            Gate::forUser($actor)->authorize('create', PenugasanPlkb::class);
            $operation($record, $actor);

            return $record;
        });
    }

    private function village(string $code, string $connection, bool $operational): void
    {
        $village = DesaKelurahan::on($connection)->whereKey($code)->lockForUpdate()->first();
        if ($village === null || ($operational && $village->kecamatan_kode !== config('balai.kecamatan_kode'))) {
            $this->invalid('desa_kelurahan_kode', 'Pilih Desa/Kelurahan dalam kecamatan operasional.');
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
    private function snapshot(PenugasanPlkb $record): array
    {
        return array_intersect_key($record->attributesToArray(), array_flip(['plkb_id', 'desa_kelurahan_kode', 'tanggal_mulai', 'tanggal_berakhir', 'dibatalkan_at', 'alasan_berakhir', 'alasan_pembatalan']));
    }

    private function reason(mixed $reason, string $field, bool $required): ?string
    {
        $reason = is_string($reason) ? trim($reason) : $reason;
        $reason = CoreIdentifierValidator::normalizeOptionalText($reason);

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
