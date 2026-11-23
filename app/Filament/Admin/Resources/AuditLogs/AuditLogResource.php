<?php

namespace App\Filament\Admin\Resources\AuditLogs;

use App\Filament\Admin\Resources\AuditLogs\Pages\ListAuditLogs;
use App\Models\AuditLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?string $modelLabel = 'Audit Log';

    protected static ?string $pluralModelLabel = 'Audit Log';

    public static function table(Table $table): Table
    {
        return $table
            ->heading('Jejak perubahan administratif')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->state(fn (AuditLog $record): string => $record->created_at
                        ->setTimezone(config('app.timezone'))->locale('id')->translatedFormat('j F Y H:i:s')),
                TextColumn::make('actor_username_snapshot')->label('Aktor')->searchable(),
                TextColumn::make('aksi')->label('Aksi')->searchable(),
                TextColumn::make('nama_entitas')->label('Entitas')->searchable(),
                TextColumn::make('id_entitas')->label('ID entitas')->searchable(),
                TextColumn::make('alasan')->label('Alasan')->placeholder('—')->wrap(),
            ])
            ->searchPlaceholder('Cari aktor, aksi, atau entitas')
            ->filters([
                SelectFilter::make('aksi')->label('Aksi')
                    ->options(fn (): array => AuditLog::query()->distinct()->orderBy('aksi')->pluck('aksi', 'aksi')->all()),
            ])
            ->defaultSort(fn (Builder $query): Builder => $query->orderByDesc('created_at')->orderByDesc('id'))
            ->paginationPageOptions([25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->emptyStateHeading('Belum ada audit log')
            ->emptyStateDescription('Aktivitas yang diaudit akan ditampilkan di sini.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAuditLogs::route('/'),
        ];
    }
}
