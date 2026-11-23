<?php

namespace App\Filament\Admin\Resources\PenugasanKaderWilayahs;

use App\Filament\Admin\Resources\PenugasanKaderWilayahs\Pages\CreatePenugasanKaderWilayah;
use App\Filament\Admin\Resources\PenugasanKaderWilayahs\Pages\ListPenugasanKaderWilayahs;
use App\KaderService;
use App\Models\Kader;
use App\Models\PenugasanKaderWilayah;
use App\Models\Rw;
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
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class PenugasanKaderWilayahResource extends Resource
{
    protected static ?string $model = PenugasanKaderWilayah::class;

    protected static ?string $modelLabel = 'Kader PPKBD/Sub-PPKBD';

    protected static ?string $pluralModelLabel = 'Kader PPKBD/Sub-PPKBD';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static string|\UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 30;

    protected static ?string $navigationParentItem = 'admin-master-data-kader';

    protected static ?string $navigationLabel = 'Kader PPKBD/Sub-PPKBD';

    /** @return array<int, mixed> */
    private static function targetFields(): array
    {
        return [
            Select::make('jenis_penugasan')->label('Jenis penugasan')->options(['PPKBD' => 'PPKBD', 'SUB_PPKBD' => 'Sub PPKBD'])->required()->live()
                ->afterStateUpdated(function (Set $set): void {
                    $set('desa_kelurahan_kode', null);
                    $set('rw_id', null);
                }),
            Select::make('desa_kelurahan_kode')->label('Desa/Kelurahan')->relationship('desaKelurahan', 'nama', fn (Builder $query): Builder => $query->where('kecamatan_kode', config('balai.kecamatan_kode')))
                ->searchable(['nama', 'kode'])->optionsLimit(50)->visible(fn (Get $get): bool => $get('jenis_penugasan') === 'PPKBD')->required(fn (Get $get): bool => $get('jenis_penugasan') === 'PPKBD'),
            Select::make('rw_id')->label('RW tujuan')->relationship('rw', 'nomor_rw', fn (Builder $query): Builder => $query->where('status_aktif', true)->whereHas('desaKelurahan', fn (Builder $query): Builder => $query->where('kecamatan_kode', config('balai.kecamatan_kode')))->with('desaKelurahan'))
                ->getOptionLabelFromRecordUsing(fn (Rw $record): string => 'RW '.$record->nomor_rw.' · '.$record->desaKelurahan->nama.' ('.$record->desa_kelurahan_kode.')')
                ->searchable()->optionsLimit(50)->visible(fn (Get $get): bool => $get('jenis_penugasan') === 'SUB_PPKBD')->required(fn (Get $get): bool => $get('jenis_penugasan') === 'SUB_PPKBD'),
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
            TextColumn::make('jenis_penugasan')->label('Jenis')->formatStateUsing(fn (string $state): string => $state === 'SUB_PPKBD' ? 'Sub PPKBD' : 'PPKBD'),
            TextColumn::make('target')->label('Target')->state(fn (PenugasanKaderWilayah $record): string => $record->jenis_penugasan === 'PPKBD' ? $record->desaKelurahan->nama : 'RW '.$record->rw->nomor_rw.' · '.$record->rw->desaKelurahan->nama),
            TextColumn::make('tanggal_mulai')->label('Mulai')->formatStateUsing(fn (mixed $state): string => CarbonImmutable::parse($state)->locale('id')->translatedFormat('j F Y')),
            TextColumn::make('tanggal_berakhir')->label('Berakhir')->formatStateUsing(fn (mixed $state): string => CarbonImmutable::parse($state)->locale('id')->translatedFormat('j F Y'))->placeholder('—'),
            TextColumn::make('status')->label('Status')->state(fn (PenugasanKaderWilayah $record): string => $record->dibatalkan_at !== null ? 'Dibatalkan' : ($record->tanggal_berakhir === null ? 'Aktif' : 'Berakhir'))->badge(),
            TextColumn::make('alasan_berakhir')->label('Alasan berakhir')->wrap()->placeholder('—'),
            TextColumn::make('alasan_pembatalan')->label('Alasan pembatalan')->wrap()->placeholder('—'),
        ])->filters([
            SelectFilter::make('kader_id')->label('Kader')->relationship('kader', 'nama_lengkap')->searchable(),
            SelectFilter::make('jenis_penugasan')->label('Jenis')->options(['PPKBD' => 'PPKBD', 'SUB_PPKBD' => 'Sub PPKBD']),
            SelectFilter::make('status')->label('Status')->options(['aktif' => 'Aktif', 'berakhir' => 'Berakhir', 'batal' => 'Dibatalkan'])->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                'aktif' => $query->active(), 'berakhir' => $query->whereNotNull('tanggal_berakhir')->whereNull('dibatalkan_at'), 'batal' => $query->whereNotNull('dibatalkan_at'), default => $query
            }),
        ])->recordActionsColumnLabel('Aksi')->recordActions([ActionGroup::make([
            Action::make('replace')->label('Ganti Kader')->visible(fn (PenugasanKaderWilayah $record, Action $action, ListRecords $livewire): bool => self::active($record) || $livewire->isActionMounted($action))->requiresConfirmation()
                ->modalDescription('Target tetap sama. Tugas lama diakhiri H-1 dari tanggal mulai Kader pengganti.')
                ->schema([self::kaderField(), self::startField(), self::reasonField()])
                ->action(fn (PenugasanKaderWilayah $record, array $data, Action $action, Schema $schema) => self::feedback(fn () => app(KaderService::class)->replace($record->id, $data + $record->only(['jenis_penugasan', 'desa_kelurahan_kode', 'rw_id'])), $action, $schema)),
            Action::make('transfer')->label('Pindahkan Kader')->visible(fn (PenugasanKaderWilayah $record, Action $action, ListRecords $livewire): bool => self::active($record) || $livewire->isActionMounted($action))->requiresConfirmation()
                ->modalDescription('Kader tetap sama. Tugas lama diakhiri H-1; target tujuan harus kosong pada periode baru.')
                ->schema([...self::targetFields(), self::startField(), self::reasonField()])
                ->action(fn (PenugasanKaderWilayah $record, array $data, Action $action, Schema $schema) => self::feedback(fn () => app(KaderService::class)->transfer($record->id, $data + ['kader_id' => $record->kader_id]), $action, $schema)),
            Action::make('correct')->label('Koreksi periode')->visible(fn (PenugasanKaderWilayah $record, Action $action, ListRecords $livewire): bool => $record->dibatalkan_at === null || $livewire->isActionMounted($action))->requiresConfirmation()
                ->fillForm(fn (PenugasanKaderWilayah $record): array => ['tanggal_mulai' => $record->tanggal_mulai->toDateString(), 'tanggal_berakhir' => $record->tanggal_berakhir?->toDateString(), 'alasan_berakhir' => $record->alasan_berakhir])
                ->schema([self::startField(), DatePicker::make('tanggal_berakhir')->label('Tanggal akhir (opsional)')->maxDate(today())->displayFormat('j F Y')->locale('id'), Textarea::make('alasan_berakhir')->label('Alasan berakhir')->maxLength(1000), self::reasonField()])
                ->action(fn (PenugasanKaderWilayah $record, array $data, Action $action, Schema $schema) => self::feedback(fn () => app(KaderService::class)->correct($record->id, $data), $action, $schema)),
            Action::make('end')->label('Akhiri penugasan')->visible(fn (PenugasanKaderWilayah $record, Action $action, ListRecords $livewire): bool => self::active($record) || $livewire->isActionMounted($action))->requiresConfirmation()
                ->schema([DatePicker::make('tanggal_berakhir')->label('Tanggal akhir')->required()->maxDate(today())->displayFormat('j F Y')->locale('id'), Textarea::make('alasan_berakhir')->label('Alasan berakhir')->required()->maxLength(1000)])
                ->action(fn (PenugasanKaderWilayah $record, array $data, Action $action, Schema $schema) => self::feedback(fn () => app(KaderService::class)->end($record->id, $data), $action, $schema)),
            Action::make('cancel')->label('Batalkan entri keliru')->color('danger')->visible(fn (PenugasanKaderWilayah $record, Action $action, ListRecords $livewire): bool => $record->dibatalkan_at === null || $livewire->isActionMounted($action))->requiresConfirmation()
                ->modalDescription('Untuk kesalahan Kader atau target. Histori dan tanggal asli dipertahankan. Buat pengganti melalui Tambah penugasan.')
                ->schema([Textarea::make('alasan_pembatalan')->label('Alasan pembatalan')->required()->maxLength(1000)])
                ->action(fn (PenugasanKaderWilayah $record, array $data, Action $action, Schema $schema) => self::feedback(fn () => app(KaderService::class)->cancel($record->id, $data['alasan_pembatalan']), $action, $schema)),
        ])->label('Aksi lainnya')->tooltip('Aksi lainnya')])->defaultSort('id', 'desc')->paginationPageOptions([25, 50, 100])->defaultPaginationPageOption(25)->emptyStateHeading('Belum ada data Kader PPKBD/Sub-PPKBD');
    }

    private static function active(PenugasanKaderWilayah $record): bool
    {
        return $record->tanggal_berakhir === null && $record->dibatalkan_at === null;
    }

    private static function feedback(Closure $operation, Action $action, Schema $schema): void
    {
        try {
            $operation();
            Notification::make()->success()->title('Penugasan diperbarui')->send();
        } catch (ValidationException $exception) {
            if (isset($exception->errors()['record']) || isset($exception->errors()['input'])) {
                Notification::make()->danger()->title('Penugasan tidak dapat diperbarui')->body(collect($exception->errors())->flatten()->first())->send();
                $action->halt();
            }
            $path = $schema->getStatePath();

            throw ValidationException::withMessages(collect($exception->errors())->mapWithKeys(fn (array $messages, string $field): array => [$path.'.'.$field => $messages])->all());
        }
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['kader', 'desaKelurahan', 'rw.desaKelurahan']);
    }

    public static function getPages(): array
    {
        return ['index' => ListPenugasanKaderWilayahs::route('/'), 'create' => CreatePenugasanKaderWilayah::route('/create')];
    }
}
