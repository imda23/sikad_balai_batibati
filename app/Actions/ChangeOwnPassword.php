<?php

namespace App\Actions;

use App\Models\AuditLog;
use App\Models\User;
use App\PasswordChangeFailure;
use App\PasswordSession;
use App\PinnedMySqlConnection;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\AuthManager;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use LogicException;
use PDO;
use SensitiveParameter;
use Throwable;

class ChangeOwnPassword
{
    public function __construct(private AuthManager $auth, private DatabaseManager $database, private Repository $configuration, private PasswordSession $sessions) {}

    /** @param array<string, mixed> $input */
    public function handle(#[SensitiveParameter] array $input): void
    {
        $actor = $this->auth->guard('web')->user();
        if (! $actor instanceof User || ! $actor->exists || $actor->isDirty($actor->getKeyName())) {
            throw new AuthorizationException;
        }
        Gate::forUser($actor)->authorize('changePassword', $actor);
        if (array_diff(array_keys($input), ['current_password', 'password', 'password_confirmation']) !== []) {
            throw ValidationException::withMessages(['input' => 'Isian tidak diizinkan.']);
        }
        Validator::make($input, [
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
            'password_confirmation' => ['required', 'string'],
        ], [
            'current_password.required' => 'Masukkan password lama.', 'current_password.string' => 'Password lama tidak valid.',
            'password.required' => 'Masukkan password baru.', 'password.string' => 'Password baru tidak valid.',
            'password.min' => 'Password baru minimal 12 karakter.', 'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password_confirmation.required' => 'Masukkan konfirmasi password.', 'password_confirmation.string' => 'Konfirmasi password tidak valid.',
        ])->validate();

        $root = $this->database->connection();
        $pdo = $root->getPdo();
        if ($root->getDriverName() !== 'mysql' || $root->transactionLevel() !== 0 || $pdo->inTransaction()) {
            throw new LogicException('Password change requires a top-level MySQL transaction.');
        }
        if ($actor->getConnectionName() !== null && $actor->getConnectionName() !== $root->getName()) {
            throw new AuthorizationException;
        }
        $alias = 'password_'.bin2hex(random_bytes(8));
        $config = array_replace($root->getConfig(), ['name' => $alias]);
        $connection = new PinnedMySqlConnection($pdo, $root->getDatabaseName(), $root->getTablePrefix(), $config);
        $current = null;
        $newHash = null;
        $committed = false;
        $mutating = false;
        $failure = null;
        try {
            $this->configuration->set('database.connections.'.$alias, $config);
            $this->database->extend($alias, static fn (array $config, string $name): PinnedMySqlConnection => $connection);
            $this->database->connection($alias);
            $current = $connection->transaction(function () use ($actor, $alias, $input, &$mutating, &$newHash): User {
                $current = User::on($alias)->whereKey($actor->getRawOriginal($actor->getKeyName()))->lockForUpdate()->first();
                if ($current === null) {
                    throw new AuthorizationException;
                }
                Gate::forUser($current)->authorize('changePassword', $current);
                $this->sessions->assertCurrent($current);
                if (! Hash::check($input['current_password'], $current->password)) {
                    throw ValidationException::withMessages(['current_password' => 'Password lama tidak sesuai.']);
                }
                if ($current->wajib_ganti_password && Hash::check($input['password'], $current->password)) {
                    throw ValidationException::withMessages(['password' => 'Gunakan password yang berbeda dari password sementara.']);
                }
                $mutating = true;
                $wasForced = $current->wajib_ganti_password;
                $newHash = Hash::make($input['password']);
                if (! $current->forceFill(['password' => $newHash, 'wajib_ganti_password' => false])->save()) {
                    throw new PasswordChangeFailure(false);
                }
                $audit = AuditLog::on($alias)->create([
                    'user_id' => $current->id, 'actor_username_snapshot' => $current->username,
                    'aksi' => 'account.password_changed', 'nama_entitas' => 'users', 'id_entitas' => (string) $current->id,
                    'data_sebelum' => ['wajib_ganti_password' => $wasForced],
                    'data_sesudah' => ['wajib_ganti_password' => false, 'mode' => $wasForced ? 'forced' : 'normal'],
                    'alasan' => 'Pengguna mengubah password sendiri.',
                ]);
                if (! $audit->exists || $audit->getKey() === null) {
                    throw new PasswordChangeFailure(false);
                }

                return $current;
            }, 1);
            $committed = true;
            if ($connection->transactionLevel() !== 0 || $pdo->inTransaction()) {
                throw new PasswordChangeFailure(true);
            }
        } catch (Throwable $exception) {
            $mayHaveCommitted = $committed || $this->mayHaveCommitted($connection, $pdo, (int) $actor->getRawOriginal($actor->getKeyName()), $newHash);
            $failure = ! $mutating && ! $mayHaveCommitted && ($exception instanceof AuthorizationException || $exception instanceof AuthenticationException || $exception instanceof ValidationException)
                ? $exception : new PasswordChangeFailure($mayHaveCommitted);
        } finally {
            try {
                if ($connection->transactionLevel() > 0) {
                    $connection->rollBack(0);
                } elseif ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $connection->closeForCleanup();
                $this->database->purge($alias);
            } catch (Throwable) {
                $root->disconnect();
                $failure = new PasswordChangeFailure($committed || $newHash !== null);
            }
            $this->database->forgetExtension($alias);
            $connections = $this->configuration->get('database.connections', []);
            unset($connections[$alias]);
            $this->configuration->set('database.connections', $connections);
        }
        if ($failure !== null) {
            if ($failure instanceof PasswordChangeFailure && $failure->mayHaveCommitted) {
                $this->sessions->revokeCurrent();
            }
            throw $failure;
        }
        $current->setConnection($root->getName());
        try {
            $this->sessions->complete($current);
        } catch (Throwable) {
            $this->sessions->revokeCurrent();
            throw new PasswordChangeFailure(true);
        }
        try {
            $this->sessions->removeOtherSessions($current);
        } catch (Throwable) {
            Log::warning('Pembersihan storage sesi tertunda setelah perubahan password.');
        }
    }

    private function mayHaveCommitted(PinnedMySqlConnection $connection, PDO $pdo, int $userId, #[SensitiveParameter] ?string $newHash): bool
    {
        if ($newHash === null) {
            return false;
        }
        try {
            if ($connection->transactionLevel() !== 0 || $pdo->inTransaction()) {
                return false;
            }
            $stored = User::on($connection->getName())->useWritePdo()->whereKey($userId)->value('password');

            return is_string($stored) && hash_equals($newHash, $stored);
        } catch (Throwable) {
            return true;
        }
    }
}
