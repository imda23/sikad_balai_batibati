<?php

namespace App;

use Illuminate\Database\MySqlConnection;
use LogicException;
use PDO;

class PinnedMySqlConnection extends MySqlConnection
{
    private bool $closed = false;

    /** @param array<string, mixed> $config */
    public function __construct(private readonly PDO $ownerPdo, string $database, string $prefix, array $config)
    {
        parent::__construct($ownerPdo, $database, $prefix, $config);
    }

    public function getPdo(): PDO
    {
        if ($this->closed) {
            throw new LogicException('Pinned database connection cannot be replaced or reconnected.');
        }

        return $this->ownerPdo;
    }

    public function getReadPdo(): PDO
    {
        return $this->getPdo();
    }

    public function getDirectPdo(): PDO
    {
        return $this->getPdo();
    }

    public function setPdo(mixed $pdo): static
    {
        $this->assertClosed();

        return parent::setPdo($pdo);
    }

    public function setReadPdo(mixed $pdo): static
    {
        $this->assertClosed();

        return parent::setReadPdo($pdo);
    }

    public function setDirectPdo(mixed $pdo): static
    {
        $this->assertClosed();

        return parent::setDirectPdo($pdo);
    }

    public function setReconnector(callable $reconnector): static
    {
        return parent::setReconnector(static function (): never {
            throw new LogicException('Pinned database connection cannot be replaced or reconnected.');
        });
    }

    public function disconnect(): void
    {
        $this->assertClosed();
        parent::disconnect();
    }

    public function closeForCleanup(): void
    {
        $this->closed = true;
        parent::disconnect();
    }

    private function assertClosed(): void
    {
        if (! $this->closed) {
            throw new LogicException('Pinned database connection cannot be replaced or reconnected.');
        }
    }
}
