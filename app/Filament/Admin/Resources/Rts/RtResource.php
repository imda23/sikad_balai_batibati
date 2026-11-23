<?php

namespace App\Filament\Admin\Resources\Rts;

use App\Filament\Admin\Resources\Rts\Pages\CreateRt;
use App\Filament\Admin\Resources\Rts\Pages\EditRt;
use App\Filament\Admin\Resources\Rts\Pages\ListRts;
use App\LocalAreaService;
use App\Models\Rt;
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

class RtResource extends Resource
{
    protected static ?string $model = Rt::class;

    protected static ?string $modelLabel = 'RT';

    protected static ?string $pluralModelLabel = 'RT';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $recordTitleAttribute = 'nomor_rt';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('rw_id')->label('RW dan Desa/Kelurahan')->required()
                ->default(fn () => request()->query('rw'))->relationship('rw', 'nomor_rw', fn (Builder $query, ?Rt $record): Builder => $query->with('desaKelurahan')
                ->whereHas('desaKelurahan', fn (Builder $village): Builder => $village->where('kecamatan_kode', config('balai.kecamatan_kode')))
                ->where(fn (Builder $status): Builder => $status->where('status_aktif', true)->orWhere('id', $record?->rw_id)))
                ->searchable()->optionsLimit(50)
                ->getSearchResultsUsing(fn (string $search, ?Rt $record): array => Rw::query()->with('desaKelurahan')
                    ->whereHas('desaKelurahan', fn (Builder $village): Builder => $village->where('kecamatan_kode', config('balai.kecamatan_kode')))
                    ->where(fn (Builder $status): Builder => $status->where('status_aktif', true)->orWhere('id', $record?->rw_id))
                    ->where(fn (Builder $query): Builder => $query->where('nomor_rw', 'like', "%{$search}%")
                        ->orWhereHas('desaKelurahan', fn (Builder $village): Builder => $village->where('nama', 'like', "%{$search}%")->orWhere('kode', 'like', "%{$search}%")))
                    ->orderBy('desa_kelurahan_kode')->orderBy('nomor_rw')->orderBy('id')->limit(50)->get()
                    ->mapWithKeys(fn (Rw $rw): array => [$rw->id => 'RW '.$rw->nomor_rw.' - '.$rw->desaKelurahan->nama.($rw->status_aktif ? '' : ' (RW Nonaktif)')])->all())
                ->getOptionLabelFromRecordUsing(fn (Rw $record): string => 'RW '.$record->nomor_rw.' - '.$record->desaKelurahan->nama.($record->status_aktif ? '' : ' (RW Nonaktif)'))
                ->disabled(fn (?Rt $record): bool => $record !== null && LocalAreaService::isUsed($record))->dehydrated()
                ->helperText(fn (?Rt $record): string => $record !== null && LocalAreaService::isUsed($record) ? 'Induk tidak dapat diubah karena sudah direferensikan.' : 'Cari RW atau Desa/Kelurahan. RW harus aktif untuk RT baru/perpindahan.'),
            TextInput::make('nomor_rt')->label('Nomor RT')->required()->maxLength(fn (?Rt $record): int => max(3, strlen($record?->nomor_rt ?? '')))->regex('/\A[0-9]+\z/')
                ->helperText('1, 01 dan 001 dianggap nomor yang sama dalam induk yang sama.'),
            Toggle::make('status_aktif')->label('Aktif')->default(true)->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->heading('Daftar RT lokal')->columns([
            TextColumn::make('nomor_rt')->label('Nomor RT')->searchable()->sortable(),
            TextColumn::make('rw.nomor_rw')->label('RW')->searchable(), TextColumn::make('rw.desaKelurahan.nama')->label('Desa/Kelurahan')->searchable(),
            TextColumn::make('status_aktif')->label('Status RT')->badge()
                ->formatStateUsing(fn (bool $state): string => $state ? 'Aktif' : 'Nonaktif')
                ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
            TextColumn::make('rw.status_aktif')->label('Status RW induk')->formatStateUsing(fn (bool $state): string => $state ? 'Aktif' : 'Nonaktif'),
        ])->filters([
            TernaryFilter::make('status_aktif')->label('Status')->trueLabel('Aktif')->falseLabel('Nonaktif')->placeholder('Semua'),
            SelectFilter::make('rw_id')->label('RW')->relationship('rw', 'nomor_rw')->searchable(),
        ])->recordActionsColumnLabel('Aksi')->recordActions([EditAction::make()->label('Ubah')])
            ->defaultSort(fn (Builder $query): Builder => $query->orderBy('nomor_rt')->orderBy('id'))
            ->paginationPageOptions([25, 50, 100])->defaultPaginationPageOption(25)
            ->emptyStateHeading('Belum ada RT');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['rw.desaKelurahan']);
    }

    public static function getPages(): array
    {
        return ['index' => ListRts::route('/'), 'create' => CreateRt::route('/create'), 'edit' => EditRt::route('/{record}/edit')];
    }
}
