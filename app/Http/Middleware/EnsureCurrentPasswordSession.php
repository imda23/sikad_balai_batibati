<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\SessionOnlyGuard;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class EnsureCurrentPasswordSession
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $panel = Filament::getCurrentOrDefaultPanel();
        $guard = Filament::auth();
        $principal = $guard->user();
        abort_unless($principal instanceof User && $principal->exists && ! $principal->isDirty($principal->getKeyName()), 403);

        $current = $principal->newQuery()->useWritePdo()
            ->whereKey($principal->getRawOriginal($principal->getKeyName()))->first();
        abort_unless($current !== null && $current->canAccessPanel($panel), 403);

        $stamp = $request->hasSession() ? $request->session()->get('password_hash_'.Filament::getAuthGuard()) : null;
        $version = $request->hasSession() ? $request->session()->get(SessionOnlyGuard::VERSION_KEY) : null;
        $factorRequired = $panel->getId() === 'admin' && config('balai.admin_two_factor_enabled') === true;
        $factorRevision = $factorRequired ? $current->adminFactorRevision() : null;
        $verifiedFactor = $request->hasSession() ? $request->session()->get(User::ADMIN_FACTOR_SESSION_KEY) : null;
        if ($version !== $current->session_version || ! is_string($stamp) || $stamp === '' || $current->getAuthPassword() === ''
            || ! hash_equals($guard->hashPasswordForCookie($current->getAuthPassword()), $stamp)
            || ($factorRevision !== null && (! is_string($verifiedFactor) || ! hash_equals($factorRevision, $verifiedFactor)))) {
            try {
                $guard->logoutCurrentDevice();
                if ($request->hasSession()) {
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                }
            } catch (Throwable) {
                $guard->forgetUser();
            }

            throw new AuthenticationException('Unauthenticated.', [Filament::getAuthGuard()], Filament::getLoginUrl());
        }

        $passwordRoute = $panel->generateRouteName('pages.ubah-password');
        if ($current->wajib_ganti_password && ! $request->routeIs($passwordRoute, $panel->generateRouteName('auth.logout'))) {
            throw new HttpResponseException(redirect()->route($passwordRoute));
        }

        if ($factorRequired && $factorRevision === null
            && ! $request->routeIs($passwordRoute, $panel->generateRouteName('auth.logout'), $panel->getSetUpRequiredMultiFactorAuthenticationRouteName())) {
            throw new HttpResponseException(redirect()->route($panel->getSetUpRequiredMultiFactorAuthenticationRouteName()));
        }

        return $next($request);
    }
}
