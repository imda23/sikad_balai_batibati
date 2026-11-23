<?php

namespace App\Filament\Admin\Resources\KeanggotaanPoktans;

use App\Filament\Admin\Resources\KeanggotaanPoktans\Pages\CreateKeanggotaanPoktan;
use App\Filament\Admin\Resources\KeanggotaanPoktans\Pages\ListKeanggotaanPoktans;
use App\Models\Kader;
use App\Models\KeanggotaanPoktan;
use App\Models\KelompokKegiatan;
use App\PoktanService;
use Carbon\CarbonImmutable;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class KeanggotaanPoktanResource extends Resource
{
    protected static ?string $model = KeanggotaanPoktan::class;

    protected static ?string $modelLabel = 'Kader Poktan';

    protected static ?string $pluralModelLabel = 'Kader Poktan';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|\UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 20;

    protected static ?string $navigationParentItem = 'admin-master-data-kader';

    protected static ?string $navigationLabel = 'Kader Poktan';

    /** @return array<int, mixed> */
    private static function targetFields(): array
    {
        return [
            Select::make('kelompok_kegiatan_id')->label('Kelompok tujuan')->relationship('kelompokKegiatan', 'nama_kelompok', fn (Builder $query): Builder => $query->where('status_aktif', true)->whereHas('desaKelurahan', fn (Builder $query): Builder => $query->where('kecamatan_kode', config('balai.kecamatan_kode'))))
                ->getOptionLabelFromRecordUsing(fn (KelompokKegiatan $record): string => $record->jenis_kelompok.' / '.$record->nama_kelompok.' / '.$record->kode_kelompok)->searchable(['nama_kelompok', 'kode_kelompok'])->required(),
        ];
    }

    private static function startField(): DatePicker
    {
        return DatePicker::make('tanggal_mulai')->label('Tanggal mulai')->required()->maxDate(today())->displayFormat('j F Y')->locale('id');
    }

    private static function reasonField(): Textarea
    {
        return Textarea::make('alasan')->label('Alasan')->required()->maxLength(1000)->helperText('Jangan menulis data pribadi.');
    }

    private static function kaderField(): Select
    {
        return Select::make('kader_id')->label('Kader')->relationship('kader', 'nama_lengkap')->getOptionLabelFromRecordUsing(fn (Kader $record): string => $record->nama_lengkap.' · #'.$record->id)->searchable()->optionsLimit(50)->required();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            self::kaderField(), ...self::targetFields(), self::startField(),
            Textarea::make('alasan')->label('Alasan pencatatan')->helperText('Wajib untuk tanggal sebelum hari ini. Jangan menulis data pribadi.')->maxLength(1000),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('kader.nama_lengkap')->label('Kader')->searchable(),
            TextColumn::make('kelompokKegiatan.jenis_kelompok')->label('Jenis'),
            TextColumn::make('kelompokKegiatan.nama_kelompok')->label('Kelompok')->searchable(),
            TextColumn::make('kelompokKegiatan.kode_kelompok')->label('Kode SIGA')->searchable(),
            TextColumn::make('tanggal_mulai')->label('Mulai')->formatStateUsing(fn (mixed $state): string => CarbonImmutable::parse($state)->locale('id')->translatedFormat('j F Y')),
            TextColumn::make('tanggal_berakhir')->label('Berakhir')->formatStateUsing(fn (mixed $state): string => CarbonImmutable::parse($state)->locale('id')->translatedFormat('j F Y'))->placeholder('—'),
            TextColumn::make('status')->label('Status')->state(fn (KeanggotaanPoktan $record): string => $record->dibatalkan_at !== null ? 'Dibatalkan' : ($record->tanggal_berakhir === null ? 'Aktif' : 'Berakhir'))->badge(),
            TextColumn::make('alasan_berakhir')->label('Alasan berakhir')->wrap()->placeholder('—'),
            TextColumn::make('alasan_pembatalan')->label('Alasan pembatalan')->wrap()->placeholder('—'),
        ])->filters([
            SelectFilter::make('kader_id')->label('Kader')->relationship('kader', 'nama_lengkap')->searchable(),
            SelectFilter::make('kelompok_kegiatan_id')->label('Kelompok')->relationship('kelompokKegiatan', 'nama_kelompok')->searchable(),
            SelectFilter::make('status')->label('Status')->options(['aktif' => 'Aktif', 'berakhir' => 'Berakhir', 'batal' => 'Dibatalkan'])->query(fn (Builder $queryuery, array $data): Builder => match ($data['value'] ?? null) {
                'aktif' => $queryuery->active(), 'berakhir' => $queryuery->whereNotNull('tanggal_berakhir')->whereNull('dibatalkan_at'), 'batal' => $queryuery->whereNotNull('dibatalkan_at'), default => $queryuery
            }),
        ])->recordActionsColumnLabel('Aksi')->recordActions([ActionGroup::make([
            Action::make('transfer')->label('Pindah kelompok')->visible(fn (KeanggotaanPoktan $record, Action $action, ListRecords $livewire): bool => self::active($record) || $livewire->isActionMounted($action))->requiresConfirmation()
                ->modalDescription('Kader tetap sama. Keanggotaan lama diakhiri H-1; tujuan harus aktif.')
                ->schema([...self::targetFields(), self::startField(), self::reasonField()])
                ->action(fn (KeanggotaanPoktan $record, array $data, Action $action, Schema $schema) => self::feedback(fn () => app(PoktanService::class)->transfer($record->id, $data), $action, $schema)),
            Action::make('correct')->label('Koreksi periode')->visible(fn (KeanggotaanPoktan $record, Action $action, ListRecords $livewire): bool => $record->dibatalkan_at === null || $livewire->isActionMounted($action))->requiresConfirmation()
                ->fillForm(fn (KeanggotaanPoktan $record): array => ['tanggal_mulai' => $record->tanggal_mulai->toDateString(), 'tanggal_berakhir' => $record->tanggal_berakhir?->toDateString(), 'alasan_berakhir' => $record->alasan_berakhir])
                ->schema([self::startField(), DatePicker::make('tanggal_berakhir')->label('Tanggal akhir (opsional)')->maxDate(today())->displayFormat('j F Y')->locale('id'), Textarea::make('alasan_berakhir')->label('Alasan berakhir')->maxLength(1000), self::reasonField()])
                ->action(fn (KeanggotaanPoktan $record, array $data, Action $action, Schema $schema) => self::feedback(fn () => app(PoktanService::class)->correct($record->id, $data), $action, $schema)),
            Action::make('end')->label('Akhiri keanggotaan')->visible(fn (KeanggotaanPoktan $record, Action $action, ListRecords $livewire): bool => self::active($record) || $livewire->isActionMounted($action))->requiresConfirmation()
                ->schema([DatePicker::make('tanggal_berakhir')->label('Tanggal akhir')->required()->maxDate(today())->displayFormat('j F Y')->locale('id'), Textarea::make('alasan_berakhir')->label('Alasan berakhir')->required()->maxLength(1000)])
                ->action(fn (KeanggotaanPoktan $record, array $data, Action $action, Schema $schema) => self::feedback(fn () => app(PoktanService::class)->end($record->id, $data), $action, $schema)),
            Action::make('cancel')->label('Batalkan entri keliru')->color('danger')->visible(fn (KeanggotaanPoktan $record, Action $action, ListRecords $livewire): bool => $record->dibatalkan_at === null || $livewire->isActionMounted($action))->requiresConfirmation()
                ->modalDescription('Untuk kesalahan Kader atau kelompok. Histori dan tanggal asli dipertahankan. Buat pengganti melalui Tambah keanggotaan.')
                ->schema([Textarea::make('alasan_pembatalan')->label('Alasan pembatalan')->required()->maxLength(1000)])
                ->action(fn (KeanggotaanPoktan $record, array $data, Action $action, Schema $schema) => self::feedback(fn () => app(PoktanService::class)->cancel($record->id, $data['alasan_pembatalan']), $action, $schema)),
        ])->label('Aksi lainnya')->tooltip('Aksi lainnya')])->defaultSort('id', 'desc')->paginationPageOptions([25, 50, 100])->defaultPaginationPageOption(25)->emptyStateHeading('Belum ada data Kader Poktan');
    }

    private static function active(KeanggotaanPoktan $record): bool
    {
        return $record->tanggal_berakhir === null && $record->dibatalkan_at === null;
    }

    private static function feedback(Closure $operation, Action $action, Schema $schema): void
    {
        try {
            $operation();
            Notification::make()->success()->title('Keanggotaan diperbarui')->send();
        } catch (ValidationException $exception) {
            if (isset($exception->errors()['record']) || isset($exception->errors()['input'])) {
                Notification::make()->danger()->title('Keanggotaan tidak dapat diperbarui')->body(collect($exception->errors())->flatten()->first())->send();
                $action->halt();
            }
            $path = $schema->getStatePath();

            throw ValidationException::withMessages(collect($exception->errors())->mapWithKeys(fn (array $messages, string $field): array => [$path.'.'.$field => $messages])->all());
        }
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['kader', 'kelompokKegiatan']);
    }

    public static function getPages(): array
    {
        return ['index' => ListKeanggotaanPoktans::route('/'), 'create' => CreateKeanggotaanPoktan::route('/create')];
    }
}
