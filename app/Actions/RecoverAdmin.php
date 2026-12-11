<?php

namespace App\Actions;

use App\AuditRedactor;
use App\AuditService;
use App\InitialAdminCredentials;
use App\Models\User;
use App\PasswordChangeFailure;
use App\PinnedMySqlConnection;
use App\Username;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\AuthManager;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;
use PDO;
use SensitiveParameter;
use Throwable;

class RecoverAdmin
{
    public function __construct(private AuthManager $auth, private DatabaseManager $database, private Repository $configuration, private Application $application) {}

    public function handle(mixed $username, mixed $approvalReference, bool $approved = false): InitialAdminCredentials
    {
        if (! $this->application->runningInConsole() || $this->auth->guard('web')->user() !== null || ! $approved) {
            throw new \DomainException('Pemulihan memerlukan otorisasi offline dan prosedur console.');
        }
        $username = Username::validated($username);
        if (! is_string($approvalReference) || ! preg_match('/^[A-Za-z0-9][A-Za-z0-9\/._-]{2,63}$/D', $approvalReference)
            || app(AuditRedactor::class)->text($approvalReference) !== $approvalReference) {
            throw new \DomainException('Rujukan persetujuan offline tidak valid.');
        }
        $actor = User::query()->where('username', $username)->where('role', 'admin')->where('status_aktif', true)->first();
        if ($actor === null) {
            throw new \DomainException('Admin aktif tidak ditemukan.');
        }
        $temporary = Str::password(32);
        $root = $this->database->connection();
        $pdo = $root->getPdo();
        if ($root->getDriverName() !== 'mysql' || $root->transactionLevel() !== 0 || $pdo->inTransaction()) {
            throw new LogicException('Admin recovery requires a top-level MySQL transaction.');
        }
        if ($actor->getConnectionName() !== null && $actor->getConnectionName() !== $root->getName()) {
            throw new AuthorizationException;
        }
        $alias = 'recovery_'.bin2hex(random_bytes(8));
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
            $current = $connection->transaction(function () use ($actor, $alias, $temporary, $approvalReference, &$mutating, &$newHash): User {
                $current = User::on($alias)->whereKey($actor->getRawOriginal($actor->getKeyName()))->lockForUpdate()->first();
                if ($current === null) {
                    throw new AuthorizationException;
                }
                if ($current->role !== 'admin' || ! $current->status_aktif || $current->username !== $actor->username) {
                    throw new \DomainException('Admin aktif tidak ditemukan.');
                }
                $mutating = true;
                $wasForced = $current->wajib_ganti_password;
                $newHash = Hash::make($temporary);
                if (! $current->forceFill([
                    'password' => $newHash,
                    'wajib_ganti_password' => true,
                    'remember_token' => null,
                    'app_authentication_secret' => null,
                    'app_authentication_recovery_codes' => null,
                ])->save()) {
                    throw new PasswordChangeFailure(false);
                }
                $audit = app(AuditService::class)->record($current, 'account.emergency_recovered',
                    ['wajib_ganti_password' => $wasForced],
                    ['wajib_ganti_password' => true, 'mode' => 'emergency'],
                    'Pemulihan Admin; rujukan persetujuan offline: '.$approvalReference, systemActor: 'system:recovery');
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
            throw $failure;
        }
        try {
            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))->where('user_id', $current->id)->delete();
            }
        } catch (Throwable) {
            try {
                Log::warning('Pembersihan storage sesi tertunda setelah pemulihan Admin.');
            } catch (Throwable) {
                throw new PasswordChangeFailure(true);
            }
        }

        return new InitialAdminCredentials($current->id, $temporary);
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
