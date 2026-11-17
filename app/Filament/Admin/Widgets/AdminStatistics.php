<?php

namespace App\Filament\Admin\Widgets;

use App\AccountAuthorization;
use App\Models\Kader;
use App\Models\KelompokKegiatan;
use App\Models\PenugasanKaderWilayah;
use App\Models\Plkb;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AdminStatistics extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected ?string $pollingInterval = null;

    protected static ?int $sort = 1;

    public static function canView(): bool
    {
        return AccountAuthorization::isAdmin(auth()->user());
    }

    protected function getStats(): array
    {
        abort_unless(self::canView(), 403);

        return [
            Stat::make('Total Kader', Kader::count()),
            Stat::make('PLKB aktif', Plkb::where('status_aktif', true)->count()),
            Stat::make('Kelompok aktif', KelompokKegiatan::where('status_aktif', true)->count()),
            Stat::make('Akun Kader aktif', User::where('role', 'kader')->where('status_aktif', true)->count()),
            Stat::make('PPKBD aktif', PenugasanKaderWilayah::active()->where('jenis_penugasan', 'PPKBD')->count()),
            Stat::make('Sub PPKBD aktif', PenugasanKaderWilayah::active()->where('jenis_penugasan', 'SUB_PPKBD')->count()),
        ];
    }
}
