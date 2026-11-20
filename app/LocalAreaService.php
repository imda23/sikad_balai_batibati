<?php

namespace App;

use App\Models\DesaKelurahan;
use App\Models\Rt;
use App\Models\Rw;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class LocalAreaService
{
    /** @param array<string, mixed> $input */
    public function saveRw(array $input, ?int $id = null): Rw
    {
        return $this->save(Rw::class, $input, $id);
    }

    /** @param array<string, mixed> $input */
    public function saveRt(array $input, ?int $id = null): Rt
    {
        return $this->save(Rt::class, $input, $id);
    }

    /** @param class-string<Rw>|class-string<Rt> $model
     * @param  array<string, mixed>  $input
     */
    private function save(string $model, array $input, ?int $id): Rw|Rt
    {
        $actor = $this->actor();
        $isRw = $model === Rw::class;
        $parent = $isRw ? 'desa_kelurahan_kode' : 'rw_id';
        $number = $isRw ? 'nomor_rw' : 'nomor_rt';
        if (array_diff(array_keys($input), [$parent, $number, 'status_aktif']) !== []) {
            throw ValidationException::withMessages(['input' => 'Isian tidak diizinkan.']);
        }
        try {
            $record = app(LocalAreaTransaction::class)->run(function (string $connection) use ($actor, $model, $input, $id, $isRw, $parent, $number): Model {
                $this->lockActor($actor, $connection);
                $record = $id === null ? new $model : $model::on($connection)->lockForUpdate()->findOrFail($id);
                $record->setConnection($connection);
                Gate::forUser($actor)->authorize($id === null ? 'create' : 'update', $id === null ? $model : $record);
                $data = array_replace($id === null ? ['status_aktif' => true] : $record->only([$parent, $number, 'status_aktif']), $input);
                if (is_string($data[$number] ?? null)) {
                    $data[$number] = trim($data[$number]);
                }
                $data = Validator::make($data, [
                    $parent => ['required', $isRw ? 'string' : 'integer'],
                    $number => ['required', 'string', ($id !== null && ($data[$number] ?? null) === $record->getAttribute($number)) ? 'max:10' : 'max:3', 'regex:/\A[0-9]+\z/'],
                    'status_aktif' => ['required', 'boolean'],
                ], [$number.'.regex' => 'Nomor harus berisi angka.'])->validate();
                $moving = $id !== null && (string) $record->getAttribute($parent) !== (string) $data[$parent];
                if ($moving && self::isUsed($record)) {
                    throw ValidationException::withMessages([$parent => 'Induk tidak dapat diubah karena sudah digunakan.']);
                }
                if ($isRw) {
                    $this->assertVillage($data[$parent], $connection);
                } else {
                    $rw = Rw::on($connection)->whereKey($data[$parent])->lockForUpdate()->first();
                    if ($rw === null || (($id === null || $moving) && ! $rw->status_aktif)) {
                        throw ValidationException::withMessages(['rw_id' => 'Pilih RW aktif yang valid.']);
                    }
                    $this->assertVillage($rw->desa_kelurahan_kode, $connection);
                }
                $key = ltrim($data[$number], '0');
                $duplicates = $model::on($connection)->where($parent, $data[$parent])->where('nomor_key', $key === '' ? '0' : $key);
                if ($id !== null) {
                    $duplicates->whereKeyNot($id);
                }
                if ($duplicates->exists()) {
                    throw ValidationException::withMessages([$number => 'Nomor sudah terdaftar pada induk tersebut (1, 01 dan 001 setara).']);
                }
                $before = $id === null ? null : $record->only([$parent, $number, 'status_aktif']);
                $record->fill($data)->saveOrFail();
                app(AuditService::class)->record($record, $record->getTable().($id === null ? '.created' : '.updated'), $before, $record->only([$parent, $number, 'status_aktif']), null, $actor);

                return $record;
            });
        } catch (QueryException $exception) {
            if (($exception->errorInfo[1] ?? null) === 1062) {
                throw ValidationException::withMessages([$number => 'Nomor sudah terdaftar pada induk tersebut.']);
            }
            throw $exception;
        }
        $record->setConnection(DB::getDefaultConnection());

        return $record;
    }

    public function delete(Rw|Rt $record): void
    {
        $actor = $this->actor();
        app(LocalAreaTransaction::class)->run(function (string $connection) use ($actor, $record): void {
            $this->lockActor($actor, $connection);
            $current = $record::on($connection)->lockForUpdate()->findOrFail($record->getKey());
            Gate::forUser($actor)->authorize('update', $current);
            if (self::isUsed($current)) {
                throw ValidationException::withMessages(['record' => 'Data sudah digunakan; nonaktifkan untuk mempertahankan riwayat.']);
            }
            Gate::forUser($actor)->authorize('delete', $current);
            app(AuditService::class)->record($current, $current->getTable().'.deleted', $current->only($current->getFillable()), null, null, $actor);
            $current->deleteOrFail();
        });
    }

    public static function isUsed(Rw|Rt $record): bool
    {
        return $record instanceof Rw
            ? $record->rt()->exists() || $record->kelompokKegiatan()->exists() || $record->penugasanWilayah()->exists()
            : $record->kelompokKegiatan()->exists();
    }

    public function validateLocation(string $village, ?int $rwId = null, ?int $rtId = null): void
    {
        $this->assertVillage($village, DB::getDefaultConnection());
        if ($rtId !== null && $rwId === null) {
            throw ValidationException::withMessages(['rw_id' => 'RT harus memiliki RW.']);
        }
        if ($rwId !== null && ! Rw::query()->whereKey($rwId)->where('desa_kelurahan_kode', $village)->where('status_aktif', true)->lockForUpdate()->exists()) {
            throw ValidationException::withMessages(['rw_id' => 'RW tidak aktif atau tidak sesuai Desa/Kelurahan.']);
        }
        if ($rtId !== null && ! Rt::query()->eligible()->whereKey($rtId)->where('rw_id', $rwId)->lockForUpdate()->exists()) {
            throw ValidationException::withMessages(['rt_id' => 'RT tidak aktif atau tidak sesuai RW aktif.']);
        }
    }

    private function assertVillage(string $code, string $connection): void
    {
        if (! DesaKelurahan::on($connection)->whereKey($code)->where('kecamatan_kode', config('balai.kecamatan_kode'))->lockForUpdate()->exists()) {
            throw ValidationException::withMessages(['desa_kelurahan_kode' => 'Pilih Desa/Kelurahan dalam kecamatan operasional Balai.']);
        }
    }

    private function actor(): User
    {
        $actor = auth('web')->user();
        if (! $actor instanceof User || ! AccountAuthorization::isAdmin($actor) || $actor->fresh()->wajib_ganti_password) {
            throw new AuthorizationException;
        }

        return $actor;
    }

    private function lockActor(User $actor, string $connection): void
    {
        $current = User::on($connection)->whereKey($actor->getKey())->lockForUpdate()->first();
        if ($current === null || ! $current->status_aktif || $current->role !== 'admin' || $current->wajib_ganti_password) {
            throw new AuthorizationException;
        }
    }
}
