<?php

namespace App;

use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\AuthManager;
use Illuminate\Auth\SessionGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Throwable;

class PasswordSession
{
    public function __construct(private Request $request, private AuthManager $auth) {}

    public function assertCurrent(User $user): void
    {
        $stamp = $this->request->hasSession() ? $this->request->session()->get('password_hash_web') : null;
        /** @var SessionGuard $guard */
        $guard = $this->auth->guard('web');
        if (($this->request->hasSession() ? $this->request->session()->get(SessionOnlyGuard::VERSION_KEY) : null) !== $user->session_version
            || ! is_string($stamp) || $stamp === '' || ! hash_equals($guard->hashPasswordForCookie($user->password), $stamp)) {
            $route = 'filament.'.$user->role.'.auth.login';

            throw new AuthenticationException('Unauthenticated.', ['web'], route(Route::has($route) ? $route : 'filament.admin.auth.login'));
        }
    }

    public function complete(User $user): void
    {
        /** @var SessionGuard $guard */
        $guard = $this->auth->guard('web');
        $session = $this->request->session();
        $oldId = $session->getId();
        $session->regenerate(true);
        if (hash_equals($oldId, $session->getId())) {
            throw new RuntimeException('Session rotation failed.');
        }
        $stamp = $guard->hashPasswordForCookie($user->password);
        $guard->setUser($user);
        $session->put([$guard->getName() => $user->getAuthIdentifier(), 'password_hash_web' => $stamp, SessionOnlyGuard::VERSION_KEY => $user->session_version]);
        $session->save();
        $persisted = clone $session;
        $persisted->flush();
        $persisted->start();
        $persistedStamp = $persisted->get('password_hash_web');
        if ((string) $persisted->get($guard->getName()) !== (string) $user->getAuthIdentifier()
            || $persisted->get(SessionOnlyGuard::VERSION_KEY) !== $user->session_version
            || ! is_string($persistedStamp) || ! hash_equals($stamp, $persistedStamp)) {
            throw new RuntimeException('Session persistence failed.');
        }
    }

    public function removeOtherSessions(User $user): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }
        DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))
            ->where('user_id', $user->id)->where('id', '!=', $this->request->session()->getId())->delete();
    }

    public function revokeCurrent(): void
    {
        /** @var SessionGuard $guard */
        $guard = $this->auth->guard('web');
        try {
            if ($this->request->hasSession()) {
                $this->request->session()->forget([$guard->getName(), 'password_hash_web', SessionOnlyGuard::VERSION_KEY]);
            }
            $guard->logoutCurrentDevice();
            if ($this->request->hasSession()) {
                $this->request->session()->invalidate();
                $this->request->session()->regenerateToken();
            }
        } catch (Throwable) {
            $guard->forgetUser();
        }
    }
}
