<?php

namespace App\Filament\Admin\Resources\Kecamatans;

use App\Filament\Admin\Resources\Kecamatans\Pages\ListKecamatans;
use App\Models\Kecamatan;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class KecamatanResource extends Resource
{
    protected static ?string $model = Kecamatan::class;

    protected static ?string $modelLabel = 'Kecamatan';

    protected static ?string $pluralModelLabel = 'Kecamatan';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $recordTitleAttribute = 'nama';

    public static function table(Table $table): Table
    {
        return $table->heading('Referensi kecamatan')->columns([
            TextColumn::make('kode')->label('Kode')->searchable()->sortable(),
            TextColumn::make('nama')->label('Nama')->searchable()->sortable(),
            TextColumn::make('kabupatenKota.nama')->label('Induk'),
        ])->filters([SelectFilter::make('kabupaten_kota_kode')->label('Induk')->relationship('kabupatenKota', 'nama')->searchable()])->defaultSort('kode')
            ->paginationPageOptions([25, 50, 100])->defaultPaginationPageOption(25)
            ->emptyStateHeading('Belum ada referensi Kecamatan')->emptyStateDescription('Referensi diimpor melalui prosedur teknis, hanya dapat dibaca di panel ini.');
    }

    public static function getPages(): array
    {
        return ['index' => ListKecamatans::route('/')];
    }
}
