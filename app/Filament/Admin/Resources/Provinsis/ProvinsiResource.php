<?php

namespace App\Filament\Admin\Resources\Provinsis;

use App\Filament\Admin\Resources\Provinsis\Pages\ListProvinsis;
use App\Models\Provinsi;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProvinsiResource extends Resource
{
    protected static ?string $model = Provinsi::class;

    protected static ?string $modelLabel = 'Provinsi';

    protected static ?string $pluralModelLabel = 'Provinsi';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $recordTitleAttribute = 'nama';

    public static function table(Table $table): Table
    {
        return $table->heading('Referensi provinsi')->columns([
            TextColumn::make('kode')->label('Kode')->searchable()->sortable(),
            TextColumn::make('nama')->label('Nama')->searchable()->sortable(),

        ])->filters([])->defaultSort('kode')
            ->paginationPageOptions([25, 50, 100])->defaultPaginationPageOption(25)
            ->emptyStateHeading('Belum ada referensi Provinsi')->emptyStateDescription('Referensi diimpor melalui prosedur teknis, hanya dapat dibaca di panel ini.');
    }

    public static function getPages(): array
    {
        return ['index' => ListProvinsis::route('/')];
    }
}
