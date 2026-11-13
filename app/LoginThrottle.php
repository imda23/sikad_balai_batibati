<?php

namespace App;

use Closure;
use Illuminate\Cache\DatabaseStore;
use Illuminate\Cache\Lock;
use Illuminate\Cache\Repository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;
use Throwable;

class LoginThrottle
{
    public function handle(#[SensitiveParameter] mixed $username, #[SensitiveParameter] string $ip, Closure $attempt): mixed
    {
        $locks = [];
        try {
            $settings = $this->settings();
            $secret = config('app.key');
            if (! is_string($secret) || $secret === '' || filter_var($ip, FILTER_VALIDATE_IP) === false) {
                throw new LoginThrottleFailure;
            }
            $cache = Cache::store('database');
            $store = $cache->getStore();
            if (! $store instanceof DatabaseStore || $store->getConnection()->getDriverName() !== 'mysql'
                || $store->getConnection()->transactionLevel() !== 0 || $store->getConnection()->getPdo()->inTransaction()) {
                throw new LoginThrottleFailure;
            }
            $lockConnection = $store->getLockConnection() ?? $store->getConnection();
            if ($lockConnection->getDriverName() !== 'mysql' || $lockConnection->transactionLevel() !== 0
                || $lockConnection->getPdo()->inTransaction()) {
                throw new LoginThrottleFailure;
            }
            $keys = ['ip' => $this->key('ip', $ip, $secret)];
            $normalized = Username::normalize($username);
            if (Validator::make(['username' => $normalized], ['username' => Username::rules()])->passes()) {
                $keys['identity'] = $this->key('identity', $normalized, $secret);
            }
            $ordered = array_values($keys);
            sort($ordered, SORT_STRING);
            foreach ($ordered as $key) {
                $lock = $cache->lock($key.':lock', 30);
                $lock->block(3);
                $locks[] = $lock;
            }
            $states = [];
            foreach ($keys as $kind => $key) {
                $states[$kind] = $this->readState($cache, $key);
                if ($states[$kind] !== null && $states[$kind]['blocked_until'] !== null) {
                    throw new LoginThrottleFailure;
                }
            }
            $this->assertOwned($locks);
            $failure = null;
            $result = null;
            try {
                $result = $attempt();
            } catch (ValidationException $exception) {
                $failure = $exception;
            }
            $this->assertOwned($locks);
            $source = $store->getConnection();
            if ($source->getDriverName() !== 'mysql' || $source->transactionLevel() !== 0 || $source->getPdo()->inTransaction()) {
                throw new LoginThrottleFailure;
            }
            $pinned = new PinnedMySqlConnection($source->getPdo(), $source->getDatabaseName(), $source->getTablePrefix(), $source->getConfig());
            if ($source->getEventDispatcher() !== null) {
                $pinned->setEventDispatcher($source->getEventDispatcher());
            }
            try {
                $store->setConnection($pinned);
                $pinned->transaction(function () use ($cache, $keys, $settings, $result, $failure, $locks): void {
                    $this->assertOwned($locks);
                    if ($failure !== null) {
                        foreach (['identity', 'ip'] as $kind) {
                            if (! isset($keys[$kind])) {
                                continue;
                            }
                            $state = $this->readState($cache, $keys[$kind]);
                            $now = now()->getTimestamp();
                            $state ??= ['count' => 0, 'window_ends_at' => $now + $settings['window_seconds'], 'blocked_until' => null];
                            $state['count']++;
                            if ($state['count'] >= $settings[$kind.'_attempts']) {
                                $state['blocked_until'] = $now + $settings['cooldown_seconds'];
                            }
                            $ttl = max($state['window_ends_at'], $state['blocked_until'] ?? 0) - $now;
                            if (! $cache->put($keys[$kind], $state, $ttl) || $cache->get($keys[$kind]) !== $state) {
                                throw new LoginThrottleFailure;
                            }
                        }
                    } elseif ($result !== null && isset($keys['identity'])) {
                        if (! $cache->forget($keys['identity']) || $cache->get($keys['identity']) !== null) {
                            throw new LoginThrottleFailure;
                        }
                    }
                    $this->assertOwned($locks);
                });
            } finally {
                $store->setConnection($source);
                $pinned->closeForCleanup();
            }
            $this->assertOwned($locks);
            if ($failure !== null) {
                throw $failure;
            }

            return $result;
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable) {
            throw new LoginThrottleFailure;
        } finally {
            $failedRelease = false;
            foreach (array_reverse($locks) as $lock) {
                try {
                    if (! $lock->release()) {
                        $failedRelease = true;
                    }
                } catch (Throwable) {
                    $failedRelease = true;
                }
            }
            if ($failedRelease) {
                throw new LoginThrottleFailure;
            }
        }
    }

    /** @return array{identity_attempts: int, ip_attempts: int, window_seconds: int, cooldown_seconds: int} */
    private function settings(): array
    {
        $settings = config('balai.login_throttle');
        if (! is_array($settings)) {
            throw new LoginThrottleFailure;
        }
        foreach (['identity_attempts', 'ip_attempts', 'window_seconds', 'cooldown_seconds'] as $name) {
            $value = $settings[$name] ?? null;
            if (! is_int($value) || $value < 1 || $value > PHP_INT_MAX - now()->getTimestamp()) {
                throw new LoginThrottleFailure;
            }
        }

        return $settings;
    }

    private function key(string $kind, #[SensitiveParameter] string $value, #[SensitiveParameter] string $secret): string
    {
        return 'login-throttle:v1:'.$kind.':'.hash_hmac('sha256', $value, $secret);
    }

    /** @return array{count: int, window_ends_at: int, blocked_until: ?int}|null */
    private function readState(Repository $cache, string $key): ?array
    {
        $state = $cache->get($key);
        if ($state === null) {
            return null;
        }
        if (! is_array($state) || count($state) !== 3 || ! isset($state['count'], $state['window_ends_at'])
            || ! array_key_exists('blocked_until', $state) || ! is_int($state['count']) || $state['count'] < 1
            || ! is_int($state['window_ends_at']) || $state['window_ends_at'] < 1
            || ($state['blocked_until'] !== null && (! is_int($state['blocked_until']) || $state['blocked_until'] < 1))) {
            throw new LoginThrottleFailure;
        }
        $now = now()->getTimestamp();
        if ($state['blocked_until'] !== null ? $now >= $state['blocked_until'] : $now >= $state['window_ends_at']) {
            return null;
        }

        return $state;
    }

    /** @param list<Lock> $locks */
    private function assertOwned(array $locks): void
    {
        foreach ($locks as $lock) {
            if (! $lock->isOwnedByCurrentProcess()) {
                throw new LoginThrottleFailure;
            }
        }
    }
}
