<?php

namespace App\Filament\Admin\Resources\PenugasanPlkbs;

use App\Filament\Admin\Resources\PenugasanPlkbs\Pages\CreatePenugasanPlkb;
use App\Filament\Admin\Resources\PenugasanPlkbs\Pages\ListPenugasanPlkbs;
use App\Models\PenugasanPlkb;
use App\PlkbService;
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

class PenugasanPlkbResource extends Resource
{
    protected static ?string $model = PenugasanPlkb::class;

    protected static ?string $modelLabel = 'penugasan PLKB';

    protected static ?string $pluralModelLabel = 'Penugasan PLKB';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|\UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?string $navigationParentItem = 'admin-master-data-plkb';

    protected static ?int $navigationSort = 30;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('plkb_id')->label('PLKB')->relationship('plkb', 'nama_lengkap', fn (Builder $query): Builder => $query->where('status_aktif', true))->searchable()->optionsLimit(50)->required(),
            Select::make('desa_kelurahan_kode')->label('Desa/Kelurahan')->relationship('desaKelurahan', 'nama', fn (Builder $query): Builder => $query->where('kecamatan_kode', config('balai.kecamatan_kode')))->searchable(['nama', 'kode'])->optionsLimit(50)->required(),
            DatePicker::make('tanggal_mulai')->label('Tanggal mulai')->required()->maxDate(today())->displayFormat('j F Y')->locale('id'),
            Textarea::make('alasan')->label('Alasan pencatatan')->helperText('Wajib untuk tanggal sebelum hari ini. Jangan menulis data pribadi.')->maxLength(1000),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('plkb.nama_lengkap')->label('PLKB')->searchable(),
            TextColumn::make('desaKelurahan.nama')->label('Desa/Kelurahan')->searchable(),
            TextColumn::make('tanggal_mulai')->label('Mulai')->formatStateUsing(fn (mixed $state): string => CarbonImmutable::parse($state)->locale('id')->translatedFormat('j F Y')),
            TextColumn::make('tanggal_berakhir')->label('Berakhir')->formatStateUsing(fn (mixed $state): string => CarbonImmutable::parse($state)->locale('id')->translatedFormat('j F Y'))->placeholder('—'),
            TextColumn::make('status')->label('Status')->state(fn (PenugasanPlkb $record): string => $record->dibatalkan_at !== null ? 'Dibatalkan' : ($record->tanggal_berakhir === null ? 'Aktif' : 'Berakhir'))->badge(),
            TextColumn::make('alasan_berakhir')->label('Alasan berakhir')->wrap()->placeholder('—'),
            TextColumn::make('alasan_pembatalan')->label('Alasan pembatalan')->wrap()->placeholder('—'),
        ])->filters([
            SelectFilter::make('plkb_id')->label('PLKB')->relationship('plkb', 'nama_lengkap')->searchable(),
            SelectFilter::make('status')->label('Status')->options(['aktif' => 'Aktif', 'berakhir' => 'Berakhir', 'batal' => 'Dibatalkan'])->query(function (Builder $query, array $data): Builder {
                return match ($data['value'] ?? null) {
                    'aktif' => $query->active(), 'berakhir' => $query->whereNotNull('tanggal_berakhir')->whereNull('dibatalkan_at'), 'batal' => $query->whereNotNull('dibatalkan_at'), default => $query
                };
            }),
        ])->recordActionsColumnLabel('Aksi')->recordActions([ActionGroup::make([
            Action::make('end')->label('Akhiri penugasan')->visible(fn (PenugasanPlkb $record, Action $action, ListRecords $livewire): bool => ($record->tanggal_berakhir === null && $record->dibatalkan_at === null) || $livewire->isActionMounted($action))->requiresConfirmation()
                ->schema([DatePicker::make('tanggal_berakhir')->label('Tanggal akhir')->required()->maxDate(today())->displayFormat('j F Y')->locale('id'), Textarea::make('alasan_berakhir')->label('Alasan berakhir')->required()->maxLength(1000)])
                ->action(fn (PenugasanPlkb $record, array $data, Action $action, Schema $schema) => self::runWithValidationFeedback(fn () => app(PlkbService::class)->end($record->id, $data), $action, $schema))->successNotificationTitle('Penugasan diakhiri'),
            Action::make('cancel')->label('Batalkan entri keliru')->color('danger')->visible(fn (PenugasanPlkb $record, Action $action, ListRecords $livewire): bool => $record->dibatalkan_at === null || $livewire->isActionMounted($action))->requiresConfirmation()
                ->modalDescription('Untuk kesalahan petugas atau Desa. Histori dan tanggal asli tetap disimpan. Buat pengganti melalui Tambah penugasan.')
                ->schema([Textarea::make('alasan_pembatalan')->label('Alasan pembatalan')->required()->maxLength(1000)])
                ->action(fn (PenugasanPlkb $record, array $data, Action $action, Schema $schema) => self::runWithValidationFeedback(fn () => app(PlkbService::class)->cancel($record->id, $data['alasan_pembatalan']), $action, $schema))->successNotificationTitle('Entri dibatalkan'),
        ])->label('Aksi lainnya')->tooltip('Aksi lainnya')])->defaultSort('id', 'desc')->paginationPageOptions([25, 50, 100])->defaultPaginationPageOption(25)->emptyStateHeading('Belum ada penugasan PLKB');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['plkb', 'desaKelurahan']);
    }

    private static function runWithValidationFeedback(Closure $operation, Action $action, Schema $schema): void
    {
        try {
            $operation();
        } catch (ValidationException $exception) {
            if (isset($exception->errors()['record'])) {
                Notification::make()->danger()->title($exception->errors()['record'][0])->send();
                $action->halt();
            }
            $path = $schema->getStatePath();

            throw ValidationException::withMessages(collect($exception->errors())->mapWithKeys(fn (array $messages, string $field): array => [$path.'.'.$field => $messages])->all());
        }
    }

    public static function getPages(): array
    {
        return ['index' => ListPenugasanPlkbs::route('/'), 'create' => CreatePenugasanPlkb::route('/create')];
    }
}
