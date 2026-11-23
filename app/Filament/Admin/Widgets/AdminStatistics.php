<?php

namespace App\Filament\Admin\Widgets;

use App\AccountAuthorization;
use App\Models\Kader;
use App\Models\KelompokKegiatan;
use App\Models\Plkb;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AdminStatistics extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected ?string $pollingInterval = null;

    protected static ?int $sort = 1;

    protected function getColumns(): array
    {
        return ['default' => 1, 'sm' => 2, 'xl' => 4];
    }

    public static function canView(): bool
    {
        return AccountAuthorization::isAdmin(auth()->user());
    }

    protected function getStats(): array
    {
        abort_unless(self::canView(), 403);

        return [
            Stat::make('Total Kader', Kader::count())->icon('heroicon-o-users'),
            Stat::make('PLKB aktif', Plkb::where('status_aktif', true)->count())->icon('heroicon-o-identification'),
            Stat::make('Kelompok aktif', KelompokKegiatan::where('status_aktif', true)->count())->icon('heroicon-o-rectangle-group'),
            Stat::make('Akun Kader aktif', User::where('role', 'kader')->where('status_aktif', true)->count())->icon('heroicon-o-user-circle'),
        ];
    }
}
