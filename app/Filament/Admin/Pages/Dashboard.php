<?php

namespace App\Filament\Admin\Pages;

use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\AccountWidget;

class Dashboard extends BaseDashboard
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    #[Unexposed]
    public function getWidgets(): array
    {
        $widgets = array_filter(parent::getWidgets(), static fn ($widget): bool => $widget !== AccountWidget::class);

        return [...$widgets, AccountWidget::class];
    }

    /** @return array<string, int> */
    #[Unexposed]
    public function getColumns(): array
    {
        return ['default' => 1, 'xl' => 2];
    }
}
