<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Admin\Resources\Rws\RwResource;
use App\Models\DesaKelurahan;
use App\Models\Rw;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Url;

class DataWilayah extends Page
{
    protected static ?string $title = 'Data Wilayah';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static string|\UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 10;

    protected string $view = 'filament.admin.pages.data-wilayah';

    #[Url]
    public string $desa = '';

    public string $cariDesa = '';

    public static function canAccess(): bool
    {
        return RwResource::canViewAny();
    }

    protected function getViewData(): array
    {
        $villages = DesaKelurahan::query()->where('kecamatan_kode', '63.01.05')->orderBy('nama')->get();
        $village = $villages->firstWhere('kode', $this->desa);

        return [
            'villages' => $villages->filter(fn (DesaKelurahan $option): bool => $option->kode === $this->desa
                || str_contains(mb_strtolower($option->kode.' '.$option->nama), mb_strtolower(trim($this->cariDesa)))),
            'village' => $village,
            'rws' => $village === null ? new Collection : Rw::query()
                ->where('desa_kelurahan_kode', $village->kode)
                ->with(['rt' => fn ($query) => $query->orderBy('nomor_rt')])
                ->orderBy('nomor_rw')->get(),
        ];
    }
}
