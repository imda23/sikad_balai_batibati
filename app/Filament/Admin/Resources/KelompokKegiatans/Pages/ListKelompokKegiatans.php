<?php

namespace App\Filament\Admin\Resources\KelompokKegiatans\Pages;

use App\Filament\Admin\Resources\KelompokKegiatans\KelompokKegiatanResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListKelompokKegiatans extends ListRecords
{
    protected static string $resource = KelompokKegiatanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah '.static::getResource()::getModelLabel())->icon(Heroicon::OutlinedPlus),
        ];
    }
}
