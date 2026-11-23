<?php

namespace App\Filament\Admin\Resources\KeanggotaanPoktans\Pages;

use App\Filament\Admin\Resources\KeanggotaanPoktans\KeanggotaanPoktanResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListKeanggotaanPoktans extends ListRecords
{
    protected static string $resource = KeanggotaanPoktanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah Keanggotaan Poktan')->icon(Heroicon::OutlinedPlus),
        ];
    }
}
