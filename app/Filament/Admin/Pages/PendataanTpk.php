<?php

namespace App\Filament\Admin\Pages;

use App\AccountAuthorization;
use App\BalaiDate;
use App\Models\DesaKelurahan;
use App\Models\Kader;
use App\Models\KeanggotaanTpk;
use App\Models\TimTpk;
use App\TpkService;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class PendataanTpk extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $title = 'Tim Pendamping Keluarga';

    protected static ?string $navigationLabel = 'Tim TPK';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|\UnitEnum|null $navigationGroup = 'Master Data';

    protected string $view = 'filament.admin.pages.pendataan-tpk';

    public static function canAccess(): bool
    {
        return (AccountAuthorization::context(auth('web')->user())['role'] ?? null) === 'admin';
    }

    public function table(Table $table): Table
    {
        $slots = [];
        $actions = [];
        foreach (KeanggotaanTpk::PERAN as $role => $label) {
            $slots[] = TextColumn::make('slot_'.$role)->label($label)
                ->state(fn (TimTpk $record): string => self::occupant($record, $role)?->kader->nama_lengkap ?? 'Kosong');
            $actions[] = Action::make('isi_'.$role)->modalAutofocus()->label('Isi atau ganti '.$label)
                ->visible(fn (TimTpk $record): bool => self::active($record))
                ->schema([
                    Select::make('ganti_id')->label('Tindakan')->required()->default('isi')
                        ->options(function (TimTpk $record) use ($role): array {
                            $occupant = self::occupant($record, $role);

                            return $occupant === null ? ['isi' => 'Isi slot kosong'] : [$occupant->id => 'Ganti '.$occupant->kader->nama_lengkap];
                        }),
                    Select::make('kader_id')->label('Kader')->searchable()->required()
                        ->getSearchResultsUsing(fn (string $search): array => Kader::query()->where('nama_lengkap', 'like', '%'.$search.'%')->orderBy('nama_lengkap')->limit(30)->pluck('nama_lengkap', 'id')->all())
                        ->getOptionLabelUsing(fn (mixed $value): ?string => Kader::find($value)?->nama_lengkap),
                    self::date('tanggal_mulai', 'Tanggal mulai'),
                ])
                ->action(fn (TimTpk $record, array $data) => self::feedback(fn () => app(TpkService::class)->isi($record->id, $role, (int) $data['kader_id'], $data['tanggal_mulai'], $data['ganti_id'] === 'isi' ? null : (int) $data['ganti_id'])));
        }

        return $table->query(TimTpk::query()
            ->whereHas('desa', fn (Builder $query) => $query->where('kecamatan_kode', config('balai.kecamatan_kode')))
            ->with(['desa', 'anggota' => fn ($query) => $query->whereNull('tanggal_berakhir')->whereNull('dibatalkan_at')->with('kader')]))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('desa.nama')->label('Desa/Kelurahan')->searchable(),
                TextColumn::make('tanggal_mulai')->label('Mulai')->date(),
                TextColumn::make('tanggal_berakhir')->label('Berakhir')->date()->placeholder('—'),
                TextColumn::make('status')->state(fn (TimTpk $record): string => $record->dibatalkan_at ? 'Dibatalkan' : (self::active($record) ? 'Aktif' : 'Berakhir'))->badge(),
                ...$slots,
            ])
            ->headerActions([
                Action::make('bentuk')->label('Bentuk tim')->modalAutofocus()->schema([
                    Select::make('desa_kelurahan_kode')->label('Desa/Kelurahan')->required()->searchable()
                        ->options(fn (): array => DesaKelurahan::query()->where('kecamatan_kode', config('balai.kecamatan_kode'))->orderBy('nama')->pluck('nama', 'kode')->all()),
                    self::date('tanggal_mulai', 'Tanggal mulai'),
                ])->action(fn (array $data) => self::feedback(fn () => app(TpkService::class)->bentuk($data['desa_kelurahan_kode'], $data['tanggal_mulai']))),
            ])
            ->recordActions([ActionGroup::make([
                Action::make('riwayat')->label('Riwayat anggota')->modalAutofocus()->modalSubmitAction(false)->modalCancelActionLabel('Tutup')
                    ->modalContent(fn (TimTpk $record): View => view('filament.admin.pages.riwayat-tpk', ['members' => $record->anggota()->with(['kader', 'tim.desa'])->latest('tanggal_mulai')->latest('id')->get()])),
                ...$actions,
                self::closeAction(false, false),
                self::closeAction(true, false),
                self::closeAction(false, true),
                self::closeAction(true, true),
            ])->label('Aksi tim')])
            ->emptyStateHeading('Belum ada tim TPK');
    }

    private static function closeAction(bool $member, bool $cancel): Action
    {
        $verb = $cancel ? 'Batalkan' : 'Akhiri';
        $subject = $member ? 'anggota' : 'tim';
        $fields = [];
        if ($member) {
            $fields[] = Select::make('anggota_id')->label('Keanggotaan')->required()->searchable()
                ->options(fn (TimTpk $record): array => $record->anggota()->whereNull('dibatalkan_at')
                    ->when(! $cancel, fn (Builder $query) => $query->whereNull('tanggal_berakhir'))
                    ->with('kader')->latest('tanggal_mulai')->get()
                    ->mapWithKeys(fn (KeanggotaanTpk $entry): array => [$entry->id => $entry->kader->nama_lengkap.' · '.KeanggotaanTpk::PERAN[$entry->peran].' · '.$entry->tanggal_mulai->toDateString()])->all());
        }
        if (! $cancel) {
            $fields[] = self::date('tanggal_berakhir', 'Tanggal akhir');
        }
        $fields[] = Textarea::make('alasan')->label('Alasan')->required()->maxLength(1000);

        return Action::make(strtolower($verb).'_'.$subject)
            ->label($verb.' '.$subject)->color($cancel ? 'danger' : 'gray')
            ->visible(fn (TimTpk $record): bool => $record->dibatalkan_at === null && ($cancel || self::active($record)))
            ->schema($fields)
            ->action(fn (TimTpk $record, array $data) => self::feedback(fn () => app(TpkService::class)->tutup($record->id, $member ? (int) $data['anggota_id'] : null, $data['tanggal_berakhir'] ?? null, $data['alasan'])));
    }

    private static function date(string $field, string $label): DatePicker
    {
        return DatePicker::make($field)->label($label)->required()->maxDate((new BalaiDate(new \DateTimeZone(config('app.timezone'))))->today());
    }

    private static function occupant(TimTpk $record, string $role): ?KeanggotaanTpk
    {
        return $record->anggota->firstWhere('peran', $role);
    }

    private static function active(TimTpk $record): bool
    {
        return $record->tanggal_berakhir === null && $record->dibatalkan_at === null;
    }

    private static function feedback(Closure $operation): void
    {
        try {
            $operation();
            Notification::make()->success()->title('Data TPK diperbarui')->send();
        } catch (ValidationException $exception) {
            Notification::make()->danger()->title('Data TPK tidak dapat diperbarui')->body($exception->validator->errors()->first())->send();
            throw $exception;
        }
    }
}
