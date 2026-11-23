<?php

namespace App\Filament\Admin\Widgets;

use App\AccountAuthorization;
use App\Models\PenugasanKaderWilayah;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ActiveTerritoryAssignments extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 1;

    protected ?string $pollingInterval = null;

    protected ?string $heading = 'Kader Wilayah aktif';

    public static function canView(): bool
    {
        return AccountAuthorization::isAdmin(auth()->user());
    }

    protected function getColumns(): int
    {
        return 1;
    }

    protected function getStats(): array
    {
        abort_unless(self::canView(), 403);

        return [
            Stat::make('PPKBD aktif', PenugasanKaderWilayah::active()->where('jenis_penugasan', 'PPKBD')->count())
                ->description('Tingkat Desa/Kelurahan'),
            Stat::make('Sub PPKBD aktif', PenugasanKaderWilayah::active()->where('jenis_penugasan', 'SUB_PPKBD')->count())
                ->description('Tingkat RW'),
        ];
    }
}
