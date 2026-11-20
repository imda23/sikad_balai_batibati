<?php

namespace App\Filament\Admin\Resources\DesaKelurahans;

use App\Filament\Admin\Resources\DesaKelurahans\Pages\ListDesaKelurahans;
use App\Models\DesaKelurahan;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class DesaKelurahanResource extends Resource
{
    protected static ?string $model = DesaKelurahan::class;

    protected static ?string $modelLabel = 'Desa/Kelurahan';

    protected static ?string $pluralModelLabel = 'Desa/Kelurahan';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $recordTitleAttribute = 'nama';

    public static function table(Table $table): Table
    {
        return $table->heading('Referensi desa dan kelurahan')->columns([
            TextColumn::make('kode')->label('Kode')->searchable()->sortable(),
            TextColumn::make('nama')->label('Nama')->searchable()->sortable(),
            TextColumn::make('kecamatan.nama')->label('Induk'),
        ])->filters([SelectFilter::make('kecamatan_kode')->label('Induk')->relationship('kecamatan', 'nama')->searchable()])->defaultSort('kode')
            ->paginationPageOptions([25, 50, 100])->defaultPaginationPageOption(25)
            ->emptyStateHeading('Belum ada referensi Desa/Kelurahan')->emptyStateDescription('Referensi diimpor melalui prosedur teknis, hanya dapat dibaca di panel ini.');
    }

    public static function getPages(): array
    {
        return ['index' => ListDesaKelurahans::route('/')];
    }
}
