<?php

namespace App\Filament\Admin\Resources\KelompokKegiatans;

use App\Models\KelompokKegiatan;
use App\PoktanService;
use Carbon\CarbonImmutable;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class KelompokKegiatanResource extends Resource
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $model = KelompokKegiatan::class;

    protected static ?string $recordTitleAttribute = 'nama_kelompok';

    protected static string|\UnitEnum|null $navigationGroup = 'Dallap';

    protected static ?string $navigationParentItem = 'admin-dallap-registration';

    public const KIND = 'BKB';

    public static function getModelLabel(): string
    {
        return 'kelompok '.static::KIND;
    }

    public static function getPluralModelLabel(): string
    {
        return 'Kelompok '.static::KIND;
    }

    public static function getNavigationSort(): ?int
    {
        return array_search(static::KIND, PoktanService::KINDS, true);
    }

    public static function getNavigationLabel(): string
    {
        return static::KIND;
    }

    public static function form(Schema $schema): Schema
    {
        $fields = [
            TextInput::make('kode_kelompok')->label('Kode kelompok SIGA')->required()->maxLength(100)->helperText('Masukkan kode resmi yang sudah ada. Nol depan dipertahankan.'),
            TextInput::make('nama_kelompok')->label('Nama kelompok')->required()->maxLength(150)->live(onBlur: true),
            Text::make('Jenis: '.static::KIND.' - ditetapkan dari submenu.'),
            Select::make('desa_kelurahan_kode')->label('Desa/Kelurahan')->relationship('desaKelurahan', 'nama', fn (Builder $query): Builder => $query->where('kecamatan_kode', config('balai.kecamatan_kode')))->searchable(['nama', 'kode'])->required()->live()->afterStateUpdated(function (Set $set): void {
                $set('rw_id', null);
                $set('rt_id', null);
            }),
            Text::make('Nama serupa pada jenis dan Desa yang sama sudah terdaftar. Periksa sebelum menyimpan.')->color('warning')->visible(function (Get $get, ?KelompokKegiatan $record): bool {
                $name = trim((string) $get('nama_kelompok'));
                if ($name === '' || ! $get('desa_kelurahan_kode')) {
                    return false;
                }

                return KelompokKegiatan::where('jenis_kelompok', static::KIND)->where('desa_kelurahan_kode', $get('desa_kelurahan_kode'))->when($record, fn (Builder $query): Builder => $query->whereKeyNot($record->id))->where('nama_kelompok', 'like', '%'.addcslashes($name, '%_\\').'%')->exists();
            }),
            Select::make('rw_id')->label('RW (opsional)')->relationship('rw', 'nomor_rw', fn (Builder $query, Get $get, ?KelompokKegiatan $record): Builder => $query->where('desa_kelurahan_kode', $get('desa_kelurahan_kode'))->where(fn (Builder $query): Builder => $query->where('status_aktif', true)->when($record?->rw_id, fn (Builder $query): Builder => $query->orWhereKey($record->rw_id))))->searchable()->live()->afterStateUpdated(fn (Set $set) => $set('rt_id', null)),
            Select::make('rt_id')->label('RT (opsional)')->relationship('rt', 'nomor_rt', fn (Builder $query, Get $get, ?KelompokKegiatan $record): Builder => $query->where('rw_id', $get('rw_id'))->where(fn (Builder $query): Builder => $query->where(fn (Builder $query): Builder => $query->where('status_aktif', true)->whereHas('rw', fn (Builder $query): Builder => $query->where('status_aktif', true)))->when($record?->rt_id, fn (Builder $query): Builder => $query->orWhereKey($record->rt_id))))->searchable()->helperText('RT harus berada pada RW dan Desa terpilih.'),
            DatePicker::make('tanggal_pembentukan')->label('Tanggal pembentukan')->required()->maxDate(today())->displayFormat('j F Y')->locale('id'),
            Select::make('status_aktif')->label('Status')->options([1 => 'Aktif', 0 => 'Nonaktif'])->default(1)->required()->helperText('Akhiri seluruh anggota aktif sebelum menonaktifkan kelompok.'),
            Textarea::make('alamat_sekretariat')->label('Alamat sekretariat (opsional)')->maxLength(10000),
            TextInput::make('nama_ketua')->label('Nama ketua (opsional)')->maxLength(150),
            TextInput::make('no_hp_ketua')->label('HP ketua (opsional)')->maxLength(20),
            TextInput::make('nama_pembina')->label('Nama pembina (opsional)')->maxLength(150),
            Textarea::make('keterangan')->label('Keterangan (opsional)')->maxLength(10000),
            Textarea::make('alasan')->label('Alasan koreksi kode SIGA')->maxLength(1000)->helperText('Wajib bila kode berubah. Jangan menulis data pribadi.'),
        ];

        return $schema->components([
            Section::make('Data kelompok '.static::KIND)->schema($fields)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->heading('Daftar kelompok '.static::KIND)->searchPlaceholder('Cari nama, kode SIGA, atau desa')->columns([
            TextColumn::make('kode_kelompok')->label('Kode SIGA')->searchable()->sortable(),
            TextColumn::make('nama_kelompok')->label('Nama kelompok')->searchable()->sortable(),
            TextColumn::make('desaKelurahan.nama')->label('Desa/Kelurahan')->searchable(),
            TextColumn::make('keanggotaan_count')->label('Anggota aktif'),
            TextColumn::make('tanggal_pembentukan')->label('Pembentukan')->formatStateUsing(fn (mixed $state): string => CarbonImmutable::parse($state)->locale('id')->translatedFormat('j F Y')),
            TextColumn::make('status_aktif')->label('Status')->badge()->formatStateUsing(fn (bool $state): string => $state ? 'Aktif' : 'Nonaktif'),
        ])->filters([
            SelectFilter::make('desa_kelurahan_kode')->label('Desa/Kelurahan')->relationship('desaKelurahan', 'nama', fn (Builder $query): Builder => $query->where('kecamatan_kode', config('balai.kecamatan_kode')))->searchable(),
            TernaryFilter::make('status_aktif')->label('Status')->trueLabel('Aktif')->falseLabel('Nonaktif')->placeholder('Semua'),
        ])->recordActionsColumnLabel('Aksi')->recordActions([EditAction::make()->label('Ubah')])->defaultSort(fn (Builder $query): Builder => $query->orderBy('nama_kelompok')->orderBy('id'))->paginationPageOptions([25, 50, 100])->defaultPaginationPageOption(25)->emptyStateHeading('Belum ada kelompok '.static::KIND);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('jenis_kelompok', static::KIND)->with('desaKelurahan')->withCount(['keanggotaan' => fn (Builder $query): Builder => $query->active()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListKelompokKegiatans::route('/'), 'create' => Pages\CreateKelompokKegiatan::route('/create'), 'edit' => Pages\EditKelompokKegiatan::route('/{record}/edit')];
    }
}
