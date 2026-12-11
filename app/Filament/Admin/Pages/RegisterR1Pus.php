<?php

namespace App\Filament\Admin\Pages;

use App\Models\DesaKelurahan;
use App\Models\R1Pus;
use App\R1PusService;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;

class RegisterR1Pus extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $title = 'Register Pembinaan PUS (R1 PUS)';

    protected static string|\UnitEnum|null $navigationGroup = 'YAN KB';

    protected string $view = 'filament.admin.pages.register-r1-pus';

    #[Locked]
    public string $periode;

    #[Locked]
    public ?string $kodeDesa = null;

    #[Locked]
    public ?int $reportId = null;

    public array $data = [];

    public string $catatan = '';

    public function isKader(): bool
    {
        return false;
    }

    public static function canAccess(): bool
    {
        return R1PusService::canAccess(auth('web')->user());
    }

    public function mount(): void
    {
        $periode = request()->query('periode', now()->format('Y-m'));
        abort_unless(is_string($periode) && preg_match('/^[1-9][0-9]{3}-(0[1-9]|1[0-2])$/D', $periode), 404);
        $this->periode = $periode;
        $desa = request()->query('desa');
        if ($desa === null) {
            return;
        }

        abort_unless(is_string($desa), 404);
        $this->kodeDesa = $this->desa()->findOrFail($desa)->kode;
        $report = $this->laporan()->where('desa_kelurahan_kode', $desa)->first();
        $this->reportId = $report?->id;
        $this->form->fill($report?->angka ?? []);
    }

    public function form(Schema $schema): Schema
    {
        $fields = [];
        foreach (R1Pus::FIELDS as $key => $label) {
            $fields[] = TextInput::make($key)->label($label)->integer()->minValue(0)->maxValue(2147483647)->required($key === 'pus');
        }

        $readOnly = $this->isKader() && $this->reportId !== null
            && $this->laporan()->whereKey($this->reportId)->whereNull('catatan_koreksi')->exists();

        return $schema->components($fields)->columns(2)->statePath('data')->disabled($readOnly);
    }

    public function desa(): Builder
    {
        return DesaKelurahan::query()->where('kecamatan_kode', config('balai.kecamatan_kode'));
    }

    public function laporan(): Builder
    {
        return R1Pus::query()->where('periode', $this->periode.'-01')
            ->whereIn('desa_kelurahan_kode', $this->desa()->select('kode'));
    }

    public function save(): void
    {
        abort_unless($this->kodeDesa !== null, 404);
        app(R1PusService::class)->save($this->kodeDesa, $this->periode, $this->form->getState(), $this->reportId);
        $this->finish('Rekap disimpan dan menunggu verifikasi.');
    }

    public function verify(): void
    {
        abort_unless($this->kodeDesa !== null && $this->reportId !== null, 404);
        app(R1PusService::class)->verify($this->kodeDesa, $this->periode, $this->reportId);
        $this->finish('Rekap diverifikasi.');
    }

    public function returnForCorrection(): void
    {
        abort_unless($this->kodeDesa !== null && $this->reportId !== null, 404);
        app(R1PusService::class)->returnForCorrection($this->kodeDesa, $this->periode, $this->reportId, $this->catatan);
        $this->finish('Rekap dikembalikan kepada PPKBD.');
    }

    protected function finish(string $message): void
    {
        Notification::make()->title($message)->success()->send();
        $this->redirect(static::getUrl(['periode' => $this->periode]));
    }
}
