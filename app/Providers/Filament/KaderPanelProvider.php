<?php

namespace App\Providers\Filament;

use App\Filament\Login;
use App\Http\Middleware\EnsureActiveSession;
use App\Http\Middleware\EnsureCurrentPasswordSession;
use Filament\Enums\ThemeMode;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class KaderPanelProvider extends PanelProvider
{
    public function register(): void
    {
        if (config('balai.kader_panel_enabled') !== true) {
            return;
        }

        parent::register();
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('kader')
            ->brandName('SIKAD')
            ->brandLogo(fn () => view('filament.admin.brand'))
            ->brandLogoHeight('2.5rem')
            ->viteTheme('resources/css/filament/theme.css')
            ->defaultThemeMode(ThemeMode::Light)
            ->font('Roboto', url: asset('css/fonts.css'), provider: LocalFontProvider::class)
            ->path('kader')
            ->sidebarWidth('16rem')
            ->sidebarCollapsibleOnDesktop()
            ->authGuard('web')
            ->login(Login::class)
            ->colors([
                'primary' => '#2369AF',
            ])
            ->discoverPages(in: app_path('Filament/Kader/Pages'), for: 'App\Filament\Kader\Pages')
            ->discoverWidgets(in: app_path('Filament/Kader/Widgets'), for: 'App\Filament\Kader\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                EnsureActiveSession::class,
                Authenticate::class,
                EnsureCurrentPasswordSession::class,
            ], isPersistent: true);
    }
}
