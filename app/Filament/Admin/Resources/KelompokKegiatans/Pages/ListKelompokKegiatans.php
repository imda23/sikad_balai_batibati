<?php

namespace App\Filament\Admin\Resources\KelompokKegiatans\Pages;

use App\Filament\Admin\Resources\KelompokKegiatans\KelompokKegiatanResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListKelompokKegiatans extends ListRecords
{
    protected static string $resource = KelompokKegiatanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
