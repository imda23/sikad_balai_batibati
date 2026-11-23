<?php

namespace App\Filament\Admin\Widgets;

use App\AccountAuthorization;
use App\Models\Kader;
use Carbon\CarbonImmutable;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class LatestKaders extends TableWidget
{
    protected static ?int $sort = 4;

    protected static ?string $heading = 'Kader terbaru';

    public static function canView(): bool
    {
        return AccountAuthorization::isAdmin(auth()->user());
    }

    public function table(Table $table): Table
    {
        abort_unless(self::canView(), 403);

        return $table->query(Kader::query())->columns([TextColumn::make('nama_lengkap')->label('Nama Kader'), TextColumn::make('created_at')->label('Dicatat')->formatStateUsing(fn (mixed $state): string => CarbonImmutable::parse($state)->locale('id')->translatedFormat('j F Y'))])->defaultSort(fn (Builder $query): Builder => $query->orderByDesc('created_at')->orderByDesc('id'))->paginated([5])->defaultPaginationPageOption(5)->emptyStateHeading('Belum ada Kader');
    }
}
