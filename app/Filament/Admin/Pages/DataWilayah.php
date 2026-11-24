<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Admin\Resources\Rws\RwResource;
use App\Models\DesaKelurahan;
use App\Models\Rw;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\TextEntry;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;

class DataWilayah extends Page
{
    protected static ?string $title = 'Data Wilayah';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static string|\UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 10;

    protected string $view = 'filament.admin.pages.data-wilayah';

    #[Url]
    public ?string $desa = null;

    public static function canAccess(): bool
    {
        return RwResource::canViewAny();
    }

    public function wilayahFilters(Schema $schema): Schema
    {
        return $schema
            ->columns(['lg' => 2])
            ->inlineLabel()
            ->components([
                TextEntry::make('provinsi')->label('Provinsi')->state('63 - Kalimantan Selatan')->size(TextSize::Medium),
                TextEntry::make('kabupaten')->label('Kabupaten/Kota')->state('01 - Tanah Laut')->size(TextSize::Medium),
                TextEntry::make('kecamatan')->label('Kecamatan')->state('05 - Bati-Bati')->size(TextSize::Medium),
                Select::make('desa')->label('Desa/Kelurahan')->placeholder('Cari...')->searchable()
                    ->searchPrompt('Cari nama atau kode desa')
                    ->noSearchResultsMessage('Desa/kelurahan tidak ditemukan.')
                    ->options(fn (): array => $this->villages->mapWithKeys(
                        fn (DesaKelurahan $village): array => [$village->kode => $village->kode.' - '.$village->nama],
                    )->all())
                    ->live(),
            ]);
    }

    /** @return Collection<int, DesaKelurahan> */
    #[Computed]
    public function villages(): Collection
    {
        return DesaKelurahan::query()->where('kecamatan_kode', '63.01.05')->orderBy('nama')->get();
    }

    protected function getViewData(): array
    {
        $village = $this->desa === null ? null : $this->villages->firstWhere('kode', $this->desa);

        return [
            'village' => $village,
            'rws' => $village === null ? new Collection : Rw::query()
                ->where('desa_kelurahan_kode', $village->kode)
                ->with(['rt' => fn ($query) => $query->orderBy('nomor_rt')])
                ->orderBy('nomor_rw')->get(),
        ];
    }
}
