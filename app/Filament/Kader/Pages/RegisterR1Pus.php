<?php

namespace App\Filament\Kader\Pages;

use App\Filament\Admin\Pages\RegisterR1Pus as AdminRegister;
use App\Models\R1Pus;
use App\Models\Rw;
use App\R1PusRegister;
use App\R1PusService;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Concerns\HasUnsavedDataChangesAlert;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class RegisterR1Pus extends AdminRegister
{
    use HasUnsavedDataChangesAlert;

    private ?Collection $wilayah = null;

    private ?array $penyuluh = null;

    public static function canAccess(): bool
    {
        return R1PusService::assignments(auth('web')->user())->exists();
    }

    public function isKader(): bool
    {
        return true;
    }

    protected function hasUnsavedDataChangesAlert(): bool
    {
        return $this->kodeDesa !== null;
    }

    public function desa(): Builder
    {
        return parent::desa()->whereIn('kode', R1PusService::assignments(auth('web')->user())->select('desa_kelurahan_kode'));
    }

    public function mount(): void
    {
        parent::mount();
        if ($this->kodeDesa === null) {
            return;
        }

        $report = $this->laporan()->whereKey($this->reportId)->first();
        if ($report !== null && $report->catatan_koreksi === null) {
            $this->data = [];

            return;
        }

        $register = $report?->register_pasangan;
        $this->form->fill([
            'penugasan_plkb_id' => $register['penugasan_plkb_id'] ?? $this->defaultPenyuluh(),
            'pasangan' => array_map(fn (array $row): array => Arr::except($row, ['dusun_rw', 'rt']), $register['pasangan'] ?? []),
        ]);
    }

    private function penyuluhOptions(): array
    {
        if ($this->kodeDesa === null) {
            return [];
        }

        return $this->penyuluh ??= R1PusRegister::penyuluh($this->kodeDesa, $this->periode)->with('plkb')
            ->orderBy('tanggal_mulai')->get()->mapWithKeys(fn ($assignment): array => [$assignment->id => $assignment->plkb->nama_lengkap])->all();
    }

    private function defaultPenyuluh(): ?int
    {
        $options = $this->penyuluhOptions();

        return count($options) === 1 ? (int) array_key_first($options) : null;
    }

    private function wilayahOptions(): Collection
    {
        return $this->wilayah ??= Rw::query()->where('desa_kelurahan_kode', $this->kodeDesa)
            ->where('status_aktif', true)->orderBy('nomor_rw')
            ->with(['rt' => fn ($query) => $query->where('status_aktif', true)->orderBy('nomor_rt')])
            ->get()->keyBy('id');
    }

    public function form(Schema $schema): Schema
    {
        $options = R1PusRegister::METHODS + R1PusRegister::OTHER;

        return $schema->components([
            Select::make('penugasan_plkb_id')->label('Nama Penyuluh KB yang bertanggung jawab')
                ->options(fn (): array => $this->penyuluhOptions())
                ->placeholder('Pilih dari penugasan PLKB')->live()
                ->helperText(fn (): ?string => $this->penyuluhOptions() === [] ? 'Belum ada PLKB yang ditugaskan di desa ini pada bulan laporan.' : null)
                ->required(fn (): bool => $this->penyuluhOptions() !== []),
            Repeater::make('pasangan')->label('Pasangan usia subur')
                ->addActionLabel('Tambah pasangan')->defaultItems(0)->reorderable(false)
                ->deleteAction(fn (Action $action): Action => $action->requiresConfirmation()
                    ->modalHeading('Hapus baris pasangan?')
                    ->modalDescription('Isian pada baris ini akan dihapus dari formulir.')
                    ->modalSubmitActionLabel('Hapus baris'))
                ->table(array_map(fn (string $label): TableColumn => TableColumn::make($label)->wrapHeader(), [
                    'NIK Suami', 'Nama Suami', 'NIK Istri', 'Nama Istri',
                    'Umur Istri', 'Jumlah Anak', 'Umur Anak Terkecil', 'Dusun/RW', 'RT',
                    'Peserta JKN', 'Kesertaan Ber-KB', 'Hasil Pembinaan', 'Tempat Pelayanan',
                ]))->schema([
                    TextInput::make('nik_suami')->label('NIK suami')->password()->revealable()->inputMode('numeric')->length(16),
                    TextInput::make('nama_suami')->label('Nama suami')->required()->maxLength(150)->live(onBlur: true),
                    TextInput::make('nik_istri')->label('NIK istri')->password()->revealable()->inputMode('numeric')->length(16),
                    TextInput::make('nama_istri')->label('Nama istri')->required()->maxLength(150)->live(onBlur: true),
                    TextInput::make('umur_istri')->label('Umur istri')->integer()->minValue(0)->maxValue(120),
                    TextInput::make('jumlah_anak')->label('Jumlah anak')->integer()->minValue(0)->maxValue(99),
                    TextInput::make('umur_anak_terkecil')->label('Umur anak terkecil')->integer()->minValue(0)->maxValue(120),
                    Select::make('rw_id')->label('Dusun/RW')->required()->live()
                        ->options(fn (): array => $this->wilayahOptions()->pluck('nomor_rw', 'id')->all())
                        ->afterStateUpdated(fn (Set $set) => $set('rt_id', null)),
                    Select::make('rt_id')->label('RT')->required()
                        ->options(fn (Get $get): array => is_numeric($get('rw_id'))
                            ? ($this->wilayahOptions()->get((int) $get('rw_id'))?->rt->pluck('nomor_rt', 'id')->all() ?? [])
                            : []),
                    Select::make('jkn')->label('Peserta Jaminan Kesehatan Nasional')->options(R1PusRegister::JKN)->required(),
                    Select::make('kesertaan')->label('Kesertaan ber-KB awal')->options($options),
                    Select::make('hasil')->label('Hasil pembinaan bulan ini')->options($options)->required()->live(),
                    Select::make('tempat')->label('Tempat pelayanan')->options(R1PusRegister::PLACES)
                        ->disabled(fn (Get $get): bool => ! is_string($get('hasil')) || ! isset(R1PusRegister::METHODS[$get('hasil')]))
                        ->required(fn (Get $get): bool => is_string($get('hasil')) && isset(R1PusRegister::METHODS[$get('hasil')]))->live(),
                ]),
        ])->statePath('data');
    }

    public function copyPrevious(): void
    {
        abort_unless($this->kodeDesa !== null && $this->reportId === null && $this->desa()->whereKey($this->kodeDesa)->exists(), 403);
        if (! empty($this->data['pasangan'])) {
            Notification::make()->title('Daftar pasangan sudah terisi.')->warning()->send();

            return;
        }

        $previousPeriod = Carbon::createFromFormat('!Y-m', $this->periode)->subMonth()->toDateString();
        $register = R1Pus::query()->where('desa_kelurahan_kode', $this->kodeDesa)->where('periode', $previousPeriod)->first()?->register_pasangan;
        if (empty($register['pasangan'])) {
            Notification::make()->title('Bulan sebelumnya belum memiliki daftar pasangan.')->warning()->send();

            return;
        }

        $rows = array_map(function (array $row): array {
            $row['kesertaan'] = $row['hasil'];
            $row['hasil'] = null;
            $row['tempat'] = null;

            return Arr::except($row, ['dusun_rw', 'rt']);
        }, $register['pasangan']);
        $this->form->fill(['penugasan_plkb_id' => $this->data['penugasan_plkb_id'] ?? $this->defaultPenyuluh(), 'pasangan' => $rows]);
        Notification::make()->title('Daftar disalin. Isi hasil pembinaan bulan ini.')->success()->send();
    }

    public function save(): void
    {
        abort_unless($this->kodeDesa !== null && $this->desa()->whereKey($this->kodeDesa)->exists(), 403);
        try {
            app(R1PusService::class)->submitRegister($this->kodeDesa, $this->periode, $this->form->getState(), $this->reportId);
        } catch (ValidationException $exception) {
            Notification::make()->title('Periksa kembali daftar pasangan.')->body($exception->validator->errors()->first())->danger()->send();
            throw $exception;
        }
        $this->finish('Register dikirim ke Admin Balai.');
    }
}
