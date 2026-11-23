<?php

namespace App\Filament\Admin\Resources\Rws;

use App\Filament\Admin\Resources\Rws\Pages\CreateRw;
use App\Filament\Admin\Resources\Rws\Pages\EditRw;
use App\Filament\Admin\Resources\Rws\Pages\ListRws;
use App\LocalAreaService;
use App\Models\DesaKelurahan;
use App\Models\Rw;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RwResource extends Resource
{
    protected static ?string $model = Rw::class;

    protected static ?string $modelLabel = 'RW';

    protected static ?string $pluralModelLabel = 'RW';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $recordTitleAttribute = 'nomor_rw';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('desa_kelurahan_kode')->label('Desa/Kelurahan')->required()
                ->default(fn () => request()->query('desa'))->relationship('desaKelurahan', 'nama', fn (Builder $query): Builder => $query->where('kecamatan_kode', config('balai.kecamatan_kode')))
                ->searchable(['nama', 'kode'])->optionsLimit(50)
                ->getOptionLabelFromRecordUsing(fn (DesaKelurahan $record): string => $record->nama.' ('.$record->kode.')')
                ->disabled(fn (?Rw $record): bool => $record !== null && LocalAreaService::isUsed($record))->dehydrated()
                ->helperText(fn (?Rw $record): string => $record !== null && LocalAreaService::isUsed($record) ? 'Induk tidak dapat diubah karena memiliki RT atau referensi/riwayat.' : 'Cari nama atau kode Desa/Kelurahan kecamatan operasional.'),
            TextInput::make('nomor_rw')->label('Nomor RW')->required()->maxLength(fn (?Rw $record): int => max(3, strlen($record?->nomor_rw ?? '')))->regex('/\A[0-9]+\z/')
                ->helperText('1, 01 dan 001 dianggap nomor yang sama dalam induk yang sama.'),
            Toggle::make('status_aktif')->label('Aktif')->default(true)->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->heading('Daftar RW lokal')->columns([
            TextColumn::make('nomor_rw')->label('Nomor RW')->searchable()->sortable(),
            TextColumn::make('desaKelurahan.nama')->label('Desa/Kelurahan')->searchable(),
            TextColumn::make('status_aktif')->label('Status RW')->badge()
                ->formatStateUsing(fn (bool $state): string => $state ? 'Aktif' : 'Nonaktif')
                ->color(fn (bool $state): string => $state ? 'success' : 'gray'),

        ])->filters([
            TernaryFilter::make('status_aktif')->label('Status')->trueLabel('Aktif')->falseLabel('Nonaktif')->placeholder('Semua'),
            SelectFilter::make('desa_kelurahan_kode')->label('Desa/Kelurahan')->relationship('desaKelurahan', 'nama', fn (Builder $query): Builder => $query->where('kecamatan_kode', config('balai.kecamatan_kode')))->searchable(),
        ])->recordActionsColumnLabel('Aksi')->recordActions([EditAction::make()->label('Ubah')])
            ->defaultSort(fn (Builder $query): Builder => $query->orderBy('nomor_rw')->orderBy('id'))
            ->paginationPageOptions([25, 50, 100])->defaultPaginationPageOption(25)
            ->emptyStateHeading('Belum ada RW');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['desaKelurahan']);
    }

    public static function getPages(): array
    {
        return ['index' => ListRws::route('/'), 'create' => CreateRw::route('/create'), 'edit' => EditRw::route('/{record}/edit')];
    }
}
