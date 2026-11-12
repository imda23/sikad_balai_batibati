<?php

namespace App;

use LogicException;
use SensitiveParameter;

final class InitialAdminCredentials
{
    public function __construct(public readonly int $userId, #[SensitiveParameter] private ?string $temporaryPassword) {}

    public function consumeTemporaryPassword(): string
    {
        if ($this->temporaryPassword === null) {
            throw new LogicException('Temporary credential is no longer available.');
        }

        $password = $this->temporaryPassword;
        $this->temporaryPassword = null;

        return $password;
    }

    /** @return array{userId: int, credential: string} */
    public function __debugInfo(): array
    {
        return ['userId' => $this->userId, 'credential' => '[redacted]'];
    }

    /** @return array{userId: int} */
    public function __serialize(): array
    {
        return ['userId' => $this->userId];
    }

    /** @param array{userId: int} $data */
    public function __unserialize(array $data): void
    {
        if (! is_int($data['userId'] ?? null)) {
            throw new LogicException('Invalid credential metadata.');
        }

        $this->userId = $data['userId'];
        $this->temporaryPassword = null;
    }

    public function __clone(): void
    {
        throw new LogicException('Credentials cannot be copied.');
    }
}
