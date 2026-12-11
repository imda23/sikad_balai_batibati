<?php

namespace App\Providers\Filament;

use App\Filament\AdminAppAuthentication;
use App\Filament\AdminTwoFactorSetup;
use App\Filament\Login;
use App\Http\Middleware\EnsureActiveSession;
use App\Http\Middleware\EnsureCurrentPasswordSession;
use Filament\Actions\Action;
use Filament\Enums\ThemeMode;
use Filament\Facades\Filament;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->brandName('SIKAD')
            ->brandLogo(fn () => view('filament.admin.brand'))
            ->brandLogoHeight('2.5rem')
            ->sidebarWidth('16rem')
            ->sidebarCollapsibleOnDesktop()
            ->navigationItems([
                NavigationItem::make('Data Kader')
                    ->key('admin-master-data-kader')
                    ->group('Master Data')
                    ->sort(40)
                    ->icon(Heroicon::OutlinedUserGroup)
                    ->extraAttributes(['class' => 'sikad-kader-navigation', 'data-sikad-kader-dropdown' => true]),
                NavigationItem::make('Kartu Pendaftaran')
                    ->key('admin-dallap-registration')
                    ->group('Dallap')
                    ->sort(10)
                    ->icon(Heroicon::OutlinedClipboardDocumentList)
                    ->extraAttributes(['data-sikad-sidebar-dropdown' => true]),
                NavigationItem::make('Register')
                    ->key('admin-dallap-register')
                    ->group('Dallap')
                    ->sort(20)
                    ->icon(Heroicon::OutlinedListBullet)
                    ->extraAttributes(['data-sikad-sidebar-dropdown' => true]),
            ])
            ->navigationGroups([
                'Master Data',
                'Dallap',
                'Akun',
            ])
            ->viteTheme('resources/css/filament/theme.css')
            ->defaultThemeMode(ThemeMode::Light)
            ->font('Roboto', url: asset('css/fonts.css'), provider: LocalFontProvider::class)
            ->path('admin')
            ->authGuard('web')
            ->login(Login::class)
            ->multiFactorAuthentication(
                config('balai.admin_two_factor_enabled') === true ? [AdminAppAuthentication::make()->recoverable()] : [],
                setUpRequiredAction: AdminTwoFactorSetup::class,
                isRequired: config('balai.admin_two_factor_enabled') === true,
            )
            ->multiFactorAuthenticationRequiredMiddlewareName(EnsureCurrentPasswordSession::class)
            ->userMenuItems([
                Action::make('manageTwoFactor')->label('Autentikasi dua faktor')
                    ->visible(fn (): bool => config('balai.admin_two_factor_enabled') === true)
                    ->url(fn (): ?string => Filament::getSetUpRequiredMultiFactorAuthenticationUrl()),
            ])
            ->colors([
                'primary' => '#2369AF',
            ])
            ->discoverResources(in: app_path('Filament/Admin/Resources'), for: 'App\Filament\Admin\Resources')
            ->discoverPages(in: app_path('Filament/Admin/Pages'), for: 'App\Filament\Admin\Pages')
            ->discoverWidgets(in: app_path('Filament/Admin/Widgets'), for: 'App\Filament\Admin\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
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
