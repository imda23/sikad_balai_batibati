<?php

namespace App\Filament\Admin\Resources\Registers;

use App\AccountAuthorization;
use App\Filament\Admin\Resources\Registers\Pages\ListRegisters;
use App\Models\Kader;
use App\Models\KeanggotaanPoktan;
use App\PoktanService;
use Carbon\CarbonImmutable;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class RegisterResource extends Resource
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    public const KIND = 'BKB';

    public static function getNavigationLabel(): string
    {
        return static::KIND;
    }

    protected static ?string $model = KeanggotaanPoktan::class;

    protected static ?string $modelLabel = 'Register Dallap';

    protected static ?string $pluralModelLabel = 'Register Dallap';

    protected static string|\UnitEnum|null $navigationGroup = 'Dallap';

    protected static ?string $navigationParentItem = 'admin-dallap-register';

    public static function getNavigationSort(): ?int
    {
        return array_search(static::KIND, PoktanService::KINDS, true);
    }

    public static function canViewAny(): bool
    {
        return AccountAuthorization::isAdmin(auth()->user());
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table->heading('Daftar keanggotaan '.static::KIND)->searchPlaceholder('Cari nama Kader, kelompok, atau kode')->columns([
            TextColumn::make('kader.nama_lengkap')->label('Nama Kader')->searchable(),
            TextColumn::make('nik_tersamar')->label('NIK')->state(fn (KeanggotaanPoktan $record): string => substr($record->kader->nik, 0, 6).'******'.substr($record->kader->nik, -4)),
            TextColumn::make('kelompokKegiatan.jenis_kelompok')->label('Jenis'),
            TextColumn::make('kelompokKegiatan.nama_kelompok')->label('Nama kelompok')->searchable(),
            TextColumn::make('kelompokKegiatan.kode_kelompok')->label('Kode kelompok')->searchable(),
            TextColumn::make('kelompokKegiatan.desaKelurahan.nama')->label('Desa/Kelurahan kelompok'),
            TextColumn::make('status')->state(fn (KeanggotaanPoktan $record): string => $record->tanggal_berakhir === null ? 'Aktif' : 'Berakhir')->badge(),
            TextColumn::make('tanggal_mulai')->label('Tanggal mulai')->formatStateUsing(fn (mixed $state): string => CarbonImmutable::parse($state)->locale('id')->translatedFormat('j F Y')),
            TextColumn::make('tanggal_berakhir')->label('Tanggal akhir')->placeholder('—')->formatStateUsing(fn (mixed $state): string => CarbonImmutable::parse($state)->locale('id')->translatedFormat('j F Y')),
        ])->filters([
            SelectFilter::make('status')->options(['aktif' => 'Aktif', 'berakhir' => 'Berakhir', 'semua' => 'Semua'])->default('aktif')->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? 'aktif') {
                'semua' => $query, 'berakhir' => $query->whereNotNull('tanggal_berakhir'), default => $query->whereNull('tanggal_berakhir')
            }),
        ])->defaultSort(fn (Builder $query): Builder => $query->orderBy(Kader::select('nama_lengkap')->whereColumn('kader.id', 'keanggotaan_poktan.kader_id'))->orderBy('keanggotaan_poktan.id'))->recordActions([])->toolbarActions([])->recordUrl(null)->paginationPageOptions([25, 50, 100])->defaultPaginationPageOption(25)->emptyStateHeading('Belum ada keanggotaan sesuai filter');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereNull('dibatalkan_at')->whereHas('kelompokKegiatan', fn (Builder $query): Builder => $query->where('jenis_kelompok', static::KIND))->with(['kader', 'kelompokKegiatan.desaKelurahan']);
    }

    public static function getPages(): array
    {
        return ['index' => ListRegisters::route('/')];
    }
}
