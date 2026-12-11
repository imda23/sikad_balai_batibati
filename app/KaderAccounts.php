<?php

namespace App;

use App\Models\Kader;
use App\Models\User;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class KaderAccounts
{
    public function __construct(private LocalAreaTransaction $transaction, private AuditService $audit) {}

    public function create(int $kaderId, mixed $username): string
    {
        $temporary = Str::random(32);
        $username = Username::validated($username);

        try {
            $this->run(function (string $connection, User $actor) use ($kaderId, $username, $temporary): void {
                $kader = Kader::on($connection)->lockForUpdate()->findOrFail($kaderId);
                if ($kader->user()->exists()) {
                    throw ValidationException::withMessages(['kader_id' => 'Kader ini sudah memiliki akun.']);
                }

                Gate::forUser($actor)->authorize('createKaderAccount', [User::class, $kader]);
                $account = $kader->user()->make([
                    'name' => $kader->nama_lengkap,
                    'username' => $username,
                    'password' => $temporary,
                ]);
                $account->forceFill(['role' => 'kader', 'status_aktif' => true, 'wajib_ganti_password' => true]);
                abort_unless($account->save(), 503);
                $this->audit->record($account, 'account.kader_created', null,
                    $account->only(['username', 'kader_id', 'status_aktif', 'wajib_ganti_password']), null, $actor);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['username' => 'Username sudah digunakan.']);
        }

        return $temporary;
    }

    public function reset(int $id, mixed $reason): string
    {
        $temporary = Str::random(32);
        $this->update($id, ['password' => $temporary, 'wajib_ganti_password' => true, 'remember_token' => null],
            'account.kader_password_reset', $reason);

        return $temporary;
    }

    public function rename(int $id, mixed $username, mixed $reason): void
    {
        try {
            $this->update($id, ['username' => Username::validated($username)], 'account.kader_username_changed', $reason);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['username' => 'Username sudah digunakan.']);
        }
    }

    public function setActive(int $id, bool $active, mixed $reason): void
    {
        $attributes = ['status_aktif' => $active];
        if (! $active) {
            $attributes += ['session_version' => Str::random(32), 'remember_token' => null];
        }

        $this->update($id, $attributes, 'account.kader_status_changed', $reason);
    }

    private function update(int $id, #[\SensitiveParameter] array $attributes, string $event, mixed $reason): void
    {
        $reason = Validator::make(['reason' => is_string($reason) ? trim($reason) : $reason], [
            'reason' => ['required', 'string', 'max:500'],
        ])->validate()['reason'];

        $this->run(function (string $connection, User $actor) use ($id, $attributes, $event, $reason): void {
            $account = User::on($connection)->where('role', 'kader')->whereHas('kader')->lockForUpdate()->findOrFail($id);
            Gate::forUser($actor)->authorize('update', $account);
            $fields = array_intersect(array_keys($attributes), ['username', 'status_aktif', 'wajib_ganti_password']);
            $before = $account->only($fields);
            $account->forceFill($attributes);
            abort_unless($account->save(), 503);
            $this->audit->record($account, $event, $before, $account->only($fields), $reason, $actor);
        });
    }

    private function run(Closure $operation): void
    {
        $principal = auth('web')->user();
        abort_unless(config('balai.kader_panel_enabled') === true
            && $principal instanceof User && AccountAuthorization::isAdmin($principal), 403);

        $this->transaction->run(function (string $connection) use ($principal, $operation): void {
            $actor = User::on($connection)->where('role', 'admin')->whereNull('kader_id')->where('status_aktif', true)
                ->where('wajib_ganti_password', false)->lockForUpdate()->find($principal->getAuthIdentifier());
            abort_unless($actor instanceof User, 403);

            $operation($connection, $actor);
        });
    }
}
