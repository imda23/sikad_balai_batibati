<?php

namespace Tests\Feature;

use Filament\Facades\Filament;
use Tests\TestCase;

class PanelFoundationTest extends TestCase
{
    public function test_admin_remains_available_when_the_kader_panel_is_disabled(): void
    {
        $this->bootWithKaderPanel(false);

        $this->get('/admin/login')->assertOk()->assertSee('Masuk ke Panel Admin')->assertDontSee('Pengelolaan data Balai');
        $this->get('/admin')->assertRedirect(route('filament.admin.auth.login'));
        $this->get('/kader/login')->assertNotFound();
        $this->get('/kader')->assertNotFound();
        $this->assertArrayNotHasKey('kader', Filament::getPanels());
    }

    public function test_both_panels_have_separate_login_routes_when_kader_is_enabled(): void
    {
        $this->bootWithKaderPanel(true);

        $this->get('/admin/login')->assertOk();
        $this->get('/kader/login')->assertOk()->assertSee('Masuk ke Panel Kader')->assertSee('Masuk ke Panel Admin');
        $this->get('/admin')->assertRedirect(route('filament.admin.auth.login'));
        $this->get('/kader')->assertRedirect(route('filament.kader.auth.login'));
        $this->assertSame(['admin', 'kader'], array_keys(Filament::getPanels()));
        $this->assertSame('Dashboard', __('filament-panels::pages/dashboard.title'));
        $this->assertSame('Password', __('filament-panels::auth/pages/login.form.password.label'));
        $this->assertSame('Pilih opsi', __('filament-forms::components.select.placeholder'));
        $this->assertSame('Username wajib diisi.', __('validation.required', ['attribute' => 'Username']));
    }

    public function test_panel_component_discovery_is_scoped_to_each_panel(): void
    {
        $this->bootWithKaderPanel(true);

        $this->assertArrayHasKey('kader', Filament::getPanels());

        $admin = Filament::getPanel('admin');
        $kader = Filament::getPanel('kader');

        $this->assertTrue($kader->isSidebarCollapsibleOnDesktop());
        $this->assertSame($admin->getSidebarWidth(), $kader->getSidebarWidth());

        $this->assertSame(['App\\Filament\\Admin\\Resources'], $admin->getResourceNamespaces());
        $this->assertSame(['App\\Filament\\Admin\\Pages'], $admin->getPageNamespaces());
        $this->assertSame(['App\\Filament\\Admin\\Widgets'], $admin->getWidgetNamespaces());
        $this->assertSame(['App\\Filament\\Kader\\Pages'], $kader->getPageNamespaces());
        $this->assertSame(['App\\Filament\\Kader\\Widgets'], $kader->getWidgetNamespaces());
        $this->assertSame([], $kader->getResources());
        $this->assertSame([], $kader->getResourceNamespaces());
    }

    private function bootWithKaderPanel(bool $enabled): void
    {
        $previousValue = $_SERVER['KADER_PANEL_ENABLED'] ?? null;

        $this->beforeApplicationDestroyed(static function () use ($previousValue): void {
            if ($previousValue === null) {
                unset($_SERVER['KADER_PANEL_ENABLED']);
            } else {
                $_SERVER['KADER_PANEL_ENABLED'] = $previousValue;
            }
        });

        $_SERVER['KADER_PANEL_ENABLED'] = $enabled ? 'true' : 'false';

        $this->refreshApplication();
    }
}
