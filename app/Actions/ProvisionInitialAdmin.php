<?php

namespace App\Actions;

use App\CoreIdentifierValidator;
use App\InitialAdminConnection;
use App\InitialAdminCredentials;
use App\InitialAdminProvisioningFailure;
use App\Models\AuditLog;
use App\Models\User;
use App\Username;
use DomainException;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;
use PDO;
use Throwable;

class ProvisionInitialAdmin
{
    public function __construct(private DatabaseManager $database, private Application $application, private Repository $configuration) {}

    public static function lockName(string $database): string
    {
        return 'sikad.bootstrap.'.substr(hash('sha256', $database), 0, 48);
    }

    public function handle(mixed $username): InitialAdminCredentials
    {
        if (! $this->application->runningInConsole()) {
            throw new LogicException('Initial Admin provisioning is console-only.');
        }

        $username = Username::validated($username);
        try {
            $connection = $this->database->connection();
            $pdo = $connection->getPdo();
        } catch (Throwable) {
            throw new InitialAdminProvisioningFailure(false);
        }

        if ($connection->getDriverName() !== 'mysql' || $connection->transactionLevel() !== 0 || $pdo->inTransaction()) {
            throw new LogicException('Initial Admin provisioning requires a top-level MySQL transaction.');
        }

        $lockName = self::lockName($connection->getDatabaseName());
        $acquired = false;
        $secretStarted = false;
        $committed = false;
        $createdId = null;
        $credentials = null;
        $failure = null;
        $alias = 'bootstrap_'.bin2hex(random_bytes(8));
        $config = array_replace($connection->getConfig(), ['name' => $alias]);
        $pinned = new InitialAdminConnection($pdo, $connection->getDatabaseName(), $connection->getTablePrefix(), $config);

        try {
            $this->configuration->set('database.connections.'.$alias, $config);
            $this->database->extend($alias, static fn (array $config, string $name): InitialAdminConnection => $pinned);
            $connection = $this->database->connection($alias);
            $statement = $pdo->prepare('SELECT GET_LOCK(?, 0)');
            $statement->execute([$lockName]);
            if ((int) $statement->fetchColumn() !== 1) {
                throw new DomainException('Initial Admin provisioning is already running.');
            }
            $acquired = true;

            $credentials = $connection->transaction(function () use ($connection, $pdo, $lockName, $username, &$secretStarted, &$createdId): InitialAdminCredentials {
                $this->assertLockOwner($connection, $pdo, $lockName);
                $connectionName = $connection->getName();
                if (User::on($connectionName)->where('role', 'admin')->exists()) {
                    throw new DomainException('Initial Admin already exists.');
                }

                CoreIdentifierValidator::user(['username' => $username, 'role' => 'admin', 'kader_id' => null]);
                $secretStarted = true;
                $password = Str::password(32);
                $user = new User;
                $user->setConnection($connectionName);
                $user->forceFill([
                    'name' => 'Admin Balai', 'username' => $username, 'role' => 'admin', 'kader_id' => null,
                    'status_aktif' => true, 'wajib_ganti_password' => true,
                    'email' => null, 'email_verified_at' => null, 'remember_token' => null,
                    'password' => Hash::make($password),
                ]);
                if (! $user->save()) {
                    throw new InitialAdminProvisioningFailure(false);
                }
                $createdId = $user->id;
                $audit = AuditLog::on($connectionName)->create([
                    'user_id' => null, 'actor_username_snapshot' => 'system:bootstrap',
                    'aksi' => 'admin.initial_provisioned', 'nama_entitas' => 'users', 'id_entitas' => (string) $user->id,
                    'data_sebelum' => null,
                    'data_sesudah' => ['role' => 'admin', 'status_aktif' => true, 'wajib_ganti_password' => true],
                    'alasan' => 'Provisioning Admin awal melalui prosedur teknis.',
                ]);
                if (! $audit->exists || $audit->getKey() === null) {
                    throw new InitialAdminProvisioningFailure(false);
                }
                $this->assertLockOwner($connection, $pdo, $lockName);

                return new InitialAdminCredentials($user->id, $password);
            }, 1);
            $committed = true;
            if ($connection->transactionLevel() !== 0 || $pdo->inTransaction()) {
                throw new InitialAdminProvisioningFailure(true);
            }
            $this->assertLockOwner($connection, $pdo, $lockName);
        } catch (Throwable $exception) {
            $mayHaveCommitted = $committed || $this->mayHaveCommitted($connection, $pdo, $createdId);
            $failure = ! $secretStarted && ! $mayHaveCommitted && ($exception instanceof DomainException || $exception instanceof ValidationException)
                ? $exception
                : new InitialAdminProvisioningFailure($mayHaveCommitted);
        } finally {
            if ($acquired) {
                try {
                    if ($connection->transactionLevel() > 0) {
                        $connection->rollBack(0);
                    }
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $statement = $pdo->prepare('SELECT RELEASE_LOCK(?)');
                    $statement->execute([$lockName]);
                    if ((int) $statement->fetchColumn() !== 1) {
                        throw new InitialAdminProvisioningFailure($committed);
                    }
                } catch (Throwable) {
                    $failure = new InitialAdminProvisioningFailure($committed || $createdId !== null);
                }
            }
            $pinned->closeForCleanup();
            $this->database->purge($alias);
            $this->database->forgetExtension($alias);
            $connections = $this->configuration->get('database.connections', []);
            unset($connections[$alias]);
            $this->configuration->set('database.connections', $connections);
        }

        if ($failure !== null) {
            throw $failure;
        }

        return $credentials ?? throw new InitialAdminProvisioningFailure(false);
    }

    private function assertLockOwner(Connection $connection, PDO $pdo, string $lockName): void
    {
        if ($connection->getRawPdo() !== $pdo) {
            throw new InitialAdminProvisioningFailure(false);
        }
        $statement = $pdo->prepare('SELECT IS_USED_LOCK(?) = CONNECTION_ID()');
        $statement->execute([$lockName]);
        if ((int) $statement->fetchColumn() !== 1) {
            throw new InitialAdminProvisioningFailure(false);
        }
    }

    private function mayHaveCommitted(Connection $connection, PDO $pdo, ?int $createdId): bool
    {
        if ($createdId === null) {
            return false;
        }
        if ($connection->transactionLevel() !== 0 || $pdo->inTransaction()) {
            return true;
        }

        try {
            return User::on($connection->getName())->whereKey($createdId)->exists();
        } catch (Throwable) {
            return true;
        }
    }
}
