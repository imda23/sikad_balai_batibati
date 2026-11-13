<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\PasswordSession;
use App\SessionOnlyGuard;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class EnsureActiveSession
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Filament::auth();
        $principal = $guard->user();
        if (! $principal instanceof User || ! $principal->exists || $principal->isDirty($principal->getKeyName())) {
            return $next($request);
        }

        $current = $principal->newQuery()->useWritePdo()->whereKey($principal->getRawOriginal($principal->getKeyName()))->first();
        if ($current !== null && ! $current->status_aktif) {
            $this->revokeInactive($current);
            abort(403);
        }

        $panel = Filament::getCurrentOrDefaultPanel();
        if ($current === null || $current->role !== $panel->getId()
            || ($panel->getId() === 'kader' && config('balai.kader_panel_enabled') !== true)) {
            return $next($request);
        }

        $activity = $request->hasSession() ? $request->session()->get(SessionOnlyGuard::ACTIVITY_KEY) : null;
        $now = now()->getTimestamp();
        if (! is_int($activity) || $activity <= 0 || $activity > $now || $now - $activity >= 1800) {
            app(PasswordSession::class)->revokeCurrent();

            throw new AuthenticationException('Unauthenticated.', ['web'], Filament::getLoginUrl());
        }

        $request->session()->put(SessionOnlyGuard::ACTIVITY_KEY, $now);

        return $next($request);
    }

    private function revokeInactive(User $user): void
    {
        try {
            if (config('session.driver') === 'database') {
                $sessions = DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))
                    ->where('user_id', $user->getKey());
                $sessions->update(['payload' => '']);
                try {
                    $sessions->delete();
                } catch (Throwable) {
                    // Authentication has already been removed from every matching payload.
                }
            }
        } catch (Throwable) {
            abort(503, 'Layanan sesi sementara tidak tersedia.');
        } finally {
            app(PasswordSession::class)->revokeCurrent();
        }
    }
}
