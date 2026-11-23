<?php

namespace App;

use App\Models\DesaKelurahan;
use App\Models\Kader;
use App\Models\KeanggotaanPoktan;
use App\Models\KelompokKegiatan;
use App\Models\Rt;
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

class PoktanService
{
    public const KINDS = ['BKB', 'BKR', 'BKL', 'UPPKA', 'PIK-R'];

    /** @return array<string, array<int, mixed>> */
    public static function rules(): array
    {
        return [
            'kode_kelompok' => ['required', 'string', 'max:100'],
            'nama_kelompok' => ['required', 'string', 'max:150'],
            'jenis_kelompok' => ['required', Rule::in(self::KINDS)],
            'desa_kelurahan_kode' => ['required', 'string', 'max:20'],
            'rw_id' => ['nullable', 'integer', 'required_with:rt_id'],
            'rt_id' => ['nullable', 'integer'],
            'alamat_sekretariat' => ['nullable', 'string', 'max:10000'],
            'tanggal_pembentukan' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'nama_ketua' => ['nullable', 'string', 'max:150'],
            'no_hp_ketua' => ['nullable', 'string', 'max:20', 'regex:/\A\+?[0-9][0-9 ()-]*\z/'],
            'status_aktif' => ['required', 'boolean'],
            'nama_pembina' => ['nullable', 'string', 'max:150'],
            'keterangan' => ['nullable', 'string', 'max:10000'],
        ];
    }

    /** @param array<string, mixed> $input */
    public function save(array $input, string $kind, ?int $id = null, ?string $importConnection = null): KelompokKegiatan
    {
        $this->keys($input, [...array_keys(self::rules()), 'alasan']);

        return $this->run(function (string $connection, ?User $actor) use ($input, $kind, $id): KelompokKegiatan {
            Validator::make(['jenis_kelompok' => $kind], ['jenis_kelompok' => ['required', Rule::in(self::KINDS)]])->validate();
            $record = $id === null ? new KelompokKegiatan : KelompokKegiatan::on($connection)->lockForUpdate()->findOrFail($id);
            $record->setConnection($connection);
            if (($input['jenis_kelompok'] ?? $kind) !== $kind || ($id !== null && $record->jenis_kelompok !== $kind)) {
                $this->invalid('jenis_kelompok', 'Jenis kelompok harus sesuai submenu dan tidak dapat diubah.');
            }
            if ($actor !== null) {
                Gate::forUser($actor)->authorize($id === null ? 'create' : 'update', $id === null ? KelompokKegiatan::class : $record);
            }
            $before = $id === null ? null : array_intersect_key($record->attributesToArray(), self::rules());
            $optional = ['rw_id', 'rt_id', 'alamat_sekretariat', 'nama_ketua', 'no_hp_ketua', 'nama_pembina', 'keterangan'];
            $data = array_replace(array_fill_keys($optional, null), $before ?? [], array_diff_key($input, ['alasan' => true]), ['jenis_kelompok' => $kind]);
            foreach ($data as $field => $value) {
                $data[$field] = is_string($value) ? trim($value) : $value;
                if (in_array($field, $optional, true)) {
                    $data[$field] = CoreIdentifierValidator::normalizeOptionalText($data[$field]);
                }
            }
            $data = Validator::make($data, self::rules())->validate();
            $village = DesaKelurahan::on($connection)->whereKey($data['desa_kelurahan_kode'])->lockForUpdate()->first();
            if ($village === null || $village->kecamatan_kode !== config('balai.kecamatan_kode')) {
                $this->invalid('desa_kelurahan_kode', 'Pilih Desa/Kelurahan dalam kecamatan operasional.');
            }
            foreach (['rw_id' => Rw::class, 'rt_id' => Rt::class] as $field => $model) {
                if ($data[$field] !== null) {
                    $parent = $model::on($connection)->lockForUpdate()->find($data[$field]);
                    $unchanged = $id !== null && (int) $record->$field === (int) $data[$field];
                    if ($parent === null || (! $parent->status_aktif && ! $unchanged)) {
                        $this->invalid($field, 'Pilih wilayah aktif.');
                    }
                }
            }
            if ($data['rt_id'] !== null && ($id === null || (int) $record->rt_id !== (int) $data['rt_id']) && Rw::on($connection)->whereKey($data['rw_id'])->where('status_aktif', true)->lockForUpdate()->first(['id']) === null) {
                $this->invalid('rt_id', 'RT baru harus berada di bawah RW aktif.');
            }
            CoreIdentifierValidator::group($data, $id === null ? null : $record);
            if (! $data['status_aktif'] && KeanggotaanPoktan::on($connection)->where('kelompok_kegiatan_id', $id)->active()->lockForUpdate()->first(['id']) !== null) {
                $this->invalid('status_aktif', 'Akhiri seluruh keanggotaan aktif lebih dahulu.');
            }
            $reason = $this->reason($input['alasan'] ?? null, 'alasan', $id !== null && $data['kode_kelompok'] !== $record->kode_kelompok);
            $record->fill($data);
            if ($id === null || $record->isDirty()) {
                $record->saveOrFail();
                $this->audit($record, $id === null ? 'poktan.group_created' : 'poktan.group_updated', $before, array_intersect_key($record->attributesToArray(), self::rules()), $reason, $actor);
            }

            return $record;
        }, $importConnection);
    }

    public function delete(int $id): void
    {
        $this->run(function (string $connection, User $actor) use ($id): void {
            $record = KelompokKegiatan::on($connection)->lockForUpdate()->findOrFail($id);
            Gate::forUser($actor)->authorize('delete', $record);
            $this->audit($record, 'poktan.group_deleted', array_intersect_key($record->attributesToArray(), self::rules()), null, null, $actor);
            $record->deleteOrFail();
        });
    }

    /** @param array<string, mixed> $input */
    public function assign(array $input, ?string $importConnection = null): KeanggotaanPoktan
    {
        $this->keys($input, ['kader_id', 'kelompok_kegiatan_id', 'tanggal_mulai', 'tanggal_berakhir', 'alasan_berakhir', 'alasan']);

        return $this->run(function (string $connection, ?User $actor) use ($input): KeanggotaanPoktan {
            $data = $this->validateAssignment($input);
            $reason = $this->reason($input['alasan'] ?? null, 'alasan', $data['tanggal_mulai'] < today()->toDateString());
            $this->lockParents($connection, [$data['kader_id']], [$data['kelompok_kegiatan_id']]);
            $this->target($data['kelompok_kegiatan_id'], $connection);
            if ($actor !== null) {
                Gate::forUser($actor)->authorize('create', KeanggotaanPoktan::class);
            }

            return $this->createAssignment($data, $connection, $reason, $actor);
        }, $importConnection);
    }

    /** @param array<string, mixed> $input */
    public function transfer(int $id, array $input): KeanggotaanPoktan
    {
        $this->keys($input, ['kelompok_kegiatan_id', 'tanggal_mulai', 'alasan']);

        return $this->run(function (string $connection, User $actor) use ($id, $input): KeanggotaanPoktan {
            $reference = KeanggotaanPoktan::on($connection)->findOrFail($id);
            $data = $this->validateAssignment($input + ['kader_id' => $reference->kader_id]);
            $reason = $this->reason($input['alasan'] ?? null, 'alasan', true);
            $this->lockParents($connection, [$reference->kader_id], [$reference->kelompok_kegiatan_id, $data['kelompok_kegiatan_id']]);
            $old = KeanggotaanPoktan::on($connection)->lockForUpdate()->findOrFail($id);
            Gate::forUser($actor)->authorize('create', KeanggotaanPoktan::class);
            $this->requireActive($old);
            if ((int) $data['kelompok_kegiatan_id'] === $old->kelompok_kegiatan_id) {
                $this->invalid('kelompok_kegiatan_id', 'Pilih kelompok tujuan berbeda.');
            }
            if ($data['tanggal_mulai'] <= $old->tanggal_mulai->toDateString()) {
                $this->invalid('tanggal_mulai', 'Mulai baru harus setelah tanggal mulai lama. Gunakan pembatalan untuk entri keliru.');
            }
            $this->target($data['kelompok_kegiatan_id'], $connection);
            $before = $this->snapshot($old);
            $dates = new BalaiDate(new \DateTimeZone(config('app.timezone')));
            $old->fill(['tanggal_berakhir' => $dates->dayBefore($data['tanggal_mulai']), 'alasan_berakhir' => $reason])->saveOrFail();
            $new = $this->createAssignment($data, $connection, $reason, $actor);
            $this->audit($old, 'poktan.membership_transferred', $before, $this->snapshot($old), $reason, $actor);

            return $new;
        });
    }

    /** @param array<string, mixed> $input */
    public function end(int $id, array $input): KeanggotaanPoktan
    {
        $this->keys($input, ['tanggal_berakhir', 'alasan_berakhir']);

        return $this->mutate($id, function (KeanggotaanPoktan $record, User $actor) use ($input): void {
            $this->requireActive($record);
            $reason = $this->reason($input['alasan_berakhir'] ?? null, 'alasan_berakhir', true);
            $data = $this->validateAssignment(array_replace($this->snapshot($record), $input, ['alasan_berakhir' => $reason]));
            $before = $this->snapshot($record);
            $record->fill(['tanggal_berakhir' => $data['tanggal_berakhir'], 'alasan_berakhir' => $reason]);
            if ($record->tanggal_berakhir === null) {
                $this->invalid('tanggal_berakhir', 'Tanggal akhir wajib diisi.');
            }
            $record->saveOrFail();
            $this->audit($record, 'poktan.membership_ended', $before, $this->snapshot($record), $reason, $actor);
        });
    }

    /** @param array<string, mixed> $input */
    public function correct(int $id, array $input): KeanggotaanPoktan
    {
        $this->keys($input, ['tanggal_mulai', 'tanggal_berakhir', 'alasan_berakhir', 'alasan']);

        return $this->mutate($id, function (KeanggotaanPoktan $record, User $actor) use ($input): void {
            if ($record->dibatalkan_at !== null) {
                $this->invalid('record', 'Entri dibatalkan tidak dapat dikoreksi.');
            }
            $reason = $this->reason($input['alasan'] ?? null, 'alasan', true);
            $data = $this->validateAssignment(array_replace($this->snapshot($record), $input));
            if ($data['tanggal_berakhir'] === null) {
                $this->target($data['kelompok_kegiatan_id'], $record->getConnectionName());
            }
            $this->conflicts($data, $record->getConnectionName(), $record->id);
            $before = $this->snapshot($record);
            $record->fill(array_intersect_key($data, array_flip(['tanggal_mulai', 'tanggal_berakhir', 'alasan_berakhir'])))->saveOrFail();
            $this->audit($record, 'poktan.membership_corrected', $before, $this->snapshot($record), $reason, $actor);
        });
    }

    public function cancel(int $id, string $reason): KeanggotaanPoktan
    {
        return $this->mutate($id, function (KeanggotaanPoktan $record, User $actor) use ($reason): void {
            if ($record->dibatalkan_at !== null) {
                $this->invalid('record', 'Keanggotaan sudah dibatalkan.');
            }
            $reason = $this->reason($reason, 'alasan_pembatalan', true);
            $before = $this->snapshot($record);
            $record->fill(['dibatalkan_at' => now(), 'alasan_pembatalan' => $reason])->saveOrFail();
            $this->audit($record, 'poktan.membership_cancelled', $before, $this->snapshot($record), $reason, $actor);
        });
    }

    private function mutate(int $id, Closure $operation): KeanggotaanPoktan
    {
        return $this->run(function (string $connection, User $actor) use ($id, $operation): KeanggotaanPoktan {
            $reference = KeanggotaanPoktan::on($connection)->findOrFail($id);
            $this->lockParents($connection, [$reference->kader_id], [$reference->kelompok_kegiatan_id]);
            $record = KeanggotaanPoktan::on($connection)->lockForUpdate()->findOrFail($id);
            Gate::forUser($actor)->authorize('create', KeanggotaanPoktan::class);
            $operation($record, $actor);

            return $record;
        });
    }

    /** @param array<string, mixed> $input
     * @return array<string, mixed> */
    public function validateAssignment(array $input): array
    {
        $data = $input + ['tanggal_berakhir' => null, 'alasan_berakhir' => null];
        foreach (['tanggal_berakhir', 'alasan_berakhir'] as $field) {
            $data[$field] = CoreIdentifierValidator::normalizeOptionalText(is_string($data[$field]) ? trim($data[$field]) : $data[$field]);
        }

        return Validator::make($data, [
            'kader_id' => ['required', 'integer'],
            'kelompok_kegiatan_id' => ['required', 'integer'],
            'tanggal_mulai' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'tanggal_berakhir' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai', 'before_or_equal:today'],
            'alasan_berakhir' => ['nullable', 'required_with:tanggal_berakhir', Rule::prohibitedIf($data['tanggal_berakhir'] === null), 'string', 'max:1000'],
        ])->validate();
    }

    /** @param list<int|string> $kaderIds
     * @param list<int|string> $groupIds */
    private function lockParents(string $connection, array $kaderIds, array $groupIds): void
    {
        foreach ([Kader::class => $kaderIds, KelompokKegiatan::class => $groupIds] as $model => $ids) {
            $ids = array_unique($ids);
            sort($ids, SORT_NUMERIC);
            foreach ($ids as $id) {
                if ($model::on($connection)->lockForUpdate()->find($id) === null) {
                    $this->invalid($model === Kader::class ? 'kader_id' : 'kelompok_kegiatan_id', 'Data tidak ditemukan.');
                }
            }
        }
    }

    private function target(int|string $id, string $connection): void
    {
        $group = KelompokKegiatan::on($connection)->lockForUpdate()->findOrFail($id);
        if (! $group->status_aktif || $group->desaKelurahan()->where('kecamatan_kode', config('balai.kecamatan_kode'))->lockForUpdate()->first(['kode']) === null) {
            $this->invalid('kelompok_kegiatan_id', 'Pilih kelompok aktif dalam kecamatan operasional.');
        }
    }

    /** @param array<string, mixed> $data */
    private function conflicts(array $data, string $connection, ?int $except = null): void
    {
        $query = KeanggotaanPoktan::on($connection)->where('kader_id', $data['kader_id'])->whereNull('dibatalkan_at')->when($except !== null, fn ($q) => $q->where('id', '!=', $except))
            ->where(fn ($q) => $q->whereNull('tanggal_berakhir')->orWhere('tanggal_berakhir', '>=', $data['tanggal_mulai']));
        if ($data['tanggal_berakhir'] !== null) {
            $query->where('tanggal_mulai', '<=', $data['tanggal_berakhir']);
        }
        if ($query->lockForUpdate()->first(['id']) !== null) {
            $this->invalid('tanggal_mulai', 'Periode keanggotaan Kader bertumpang tindih.');
        }
    }

    /** @param array<string, mixed> $data */
    private function createAssignment(array $data, string $connection, ?string $reason, ?User $actor): KeanggotaanPoktan
    {
        $this->conflicts($data, $connection);
        $record = new KeanggotaanPoktan;
        $record->setConnection($connection);
        $record->fill($data)->saveOrFail();
        $this->audit($record, 'poktan.membership_created', null, $this->snapshot($record), $reason, $actor);

        return $record;
    }

    private function requireActive(KeanggotaanPoktan $record): void
    {
        if ($record->tanggal_berakhir !== null || $record->dibatalkan_at !== null) {
            $this->invalid('record', 'Keanggotaan sudah berakhir atau dibatalkan.');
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
    private function snapshot(KeanggotaanPoktan $record): array
    {
        return array_intersect_key($record->attributesToArray(), array_flip(['kader_id', 'kelompok_kegiatan_id', 'tanggal_mulai', 'tanggal_berakhir', 'dibatalkan_at', 'alasan_pembatalan', 'alasan_berakhir']));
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
