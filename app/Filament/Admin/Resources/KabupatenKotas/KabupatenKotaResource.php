<?php

namespace App\Filament\Admin\Resources\KabupatenKotas;

use App\Filament\Admin\Resources\KabupatenKotas\Pages\ListKabupatenKotas;
use App\Models\KabupatenKota;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class KabupatenKotaResource extends Resource
{
    protected static ?string $model = KabupatenKota::class;

    protected static ?string $modelLabel = 'Kabupaten/Kota';

    protected static ?string $pluralModelLabel = 'Kabupaten/Kota';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $recordTitleAttribute = 'nama';

    public static function table(Table $table): Table
    {
        return $table->heading('Referensi kabupaten dan kota')->columns([
            TextColumn::make('kode')->label('Kode')->searchable()->sortable(),
            TextColumn::make('nama')->label('Nama')->searchable()->sortable(),
            TextColumn::make('provinsi.nama')->label('Induk'),
        ])->filters([SelectFilter::make('provinsi_kode')->label('Induk')->relationship('provinsi', 'nama')->searchable()])->defaultSort('kode')
            ->paginationPageOptions([25, 50, 100])->defaultPaginationPageOption(25)
            ->emptyStateHeading('Belum ada referensi Kabupaten/Kota')->emptyStateDescription('Referensi diimpor melalui prosedur teknis, hanya dapat dibaca di panel ini.');
    }

    public static function getPages(): array
    {
        return ['index' => ListKabupatenKotas::route('/')];
    }
}
