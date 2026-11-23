<?php

namespace App;

use App\Models\User;
use Illuminate\Auth\Recaller;
use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Auth\Authenticatable;
use RuntimeException;

class SessionOnlyGuard extends SessionGuard
{
    public const string ACTIVITY_KEY = 'auth_activity_web';

    public const string VERSION_KEY = 'auth_session_version_web';

    public function login(Authenticatable $user, mixed $remember = false): void
    {
        parent::login($user, false);
        $this->session->put(self::VERSION_KEY, $user instanceof User ? $user->session_version : null);
        $this->session->put(self::ACTIVITY_KEY, now()->getTimestamp());
    }

    protected function recaller(): ?Recaller
    {
        return null;
    }

    protected function cycleRememberToken(Authenticatable $user): void
    {
        $user->setRememberToken(null);
        $this->provider->updateRememberToken($user, null);
    }

    public function ensurePersisted(): void
    {
        $identity = $this->session->get($this->getName());
        $stamp = $this->session->get('password_hash_'.$this->name);
        $activity = $this->session->get(self::ACTIVITY_KEY);
        $this->session->save();
        $persisted = clone $this->session;
        $persisted->flush();
        $persisted->start();
        $storedStamp = $persisted->get('password_hash_'.$this->name);
        if ($identity === null || (string) $persisted->get($this->getName()) !== (string) $identity
            || ! is_string($stamp) || ! is_string($storedStamp) || ! hash_equals($stamp, $storedStamp)
            || $persisted->get(self::VERSION_KEY) !== $this->session->get(self::VERSION_KEY)
            || ! is_int($activity) || $persisted->get(self::ACTIVITY_KEY) !== $activity) {
            throw new RuntimeException('Session persistence failed.');
        }
    }
}
