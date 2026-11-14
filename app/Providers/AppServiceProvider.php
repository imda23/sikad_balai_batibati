<?php

namespace App\Providers;

use App\AccountAuthorization;
use App\AuditLogManager;
use App\Models\AuditLog;
use App\Models\DesaKelurahan;
use App\Models\KabupatenKota;
use App\Models\Kader;
use App\Models\KeanggotaanPoktan;
use App\Models\Kecamatan;
use App\Models\KelompokKegiatan;
use App\Models\PenugasanKaderWilayah;
use App\Models\PenugasanPlkb;
use App\Models\Plkb;
use App\Models\Provinsi;
use App\Models\Rt;
use App\Models\Rw;
use App\Models\User;
use App\Policies\AdminMaintenancePolicy;
use App\Policies\HistoryPolicy;
use App\Policies\KaderPolicy;
use App\Policies\ReadOnlyAdminPolicy;
use App\Policies\UserPolicy;
use App\SessionOnlyGuard;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton('log', static fn (Application $app): AuditLogManager => new AuditLogManager($app));
    }

    public function boot(): void
    {
        Auth::extend('session-only', static function (Application $app, string $name, array $config): SessionOnlyGuard {
            $guard = new SessionOnlyGuard(
                $name,
                Auth::createUserProvider($config['provider'] ?? null),
                $app['session.store'],
                rehashOnLogin: $app['config']->get('hashing.rehash_on_login', false),
                timeboxDuration: $app['config']->get('auth.timebox_duration', 200000),
                hashKey: $app['config']->get('app.key'),
            );
            $guard->setCookieJar($app['cookie']);
            $guard->setDispatcher($app['events']);
            $guard->setRequest($app->refresh('request', $guard, 'setRequest'));

            return $guard;
        });

        foreach ([
            Provinsi::class => ReadOnlyAdminPolicy::class,
            KabupatenKota::class => ReadOnlyAdminPolicy::class,
            Kecamatan::class => ReadOnlyAdminPolicy::class,
            DesaKelurahan::class => ReadOnlyAdminPolicy::class,
            AuditLog::class => ReadOnlyAdminPolicy::class,
            Rw::class => AdminMaintenancePolicy::class,
            Rt::class => AdminMaintenancePolicy::class,
            Plkb::class => AdminMaintenancePolicy::class,
            KelompokKegiatan::class => AdminMaintenancePolicy::class,
            Kader::class => KaderPolicy::class,
            PenugasanPlkb::class => HistoryPolicy::class,
            PenugasanKaderWilayah::class => HistoryPolicy::class,
            KeanggotaanPoktan::class => HistoryPolicy::class,
            User::class => UserPolicy::class,
        ] as $model => $policy) {
            Gate::policy($model, $policy);
        }

        Gate::before(static function (?User $user, string $ability, array $arguments): bool|Response|null {
            if ($user === null) {
                return false;
            }

            $subject = $arguments[0] ?? null;
            $policy = $subject instanceof Model || (is_string($subject) && is_subclass_of($subject, Model::class))
                ? Gate::getPolicyFor($subject)
                : null;

            if ($policy !== null && is_callable([$policy, $ability])) {
                return null;
            }

            if (! Gate::has($ability) || AccountAuthorization::context($user) === null) {
                return false;
            }

            $result = Gate::abilities()[$ability]($user, ...$arguments);

            return $result instanceof Response ? $result : $result === true;
        });
    }
}
