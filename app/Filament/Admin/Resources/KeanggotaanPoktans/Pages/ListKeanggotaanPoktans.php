<?php

namespace App\Filament\Admin\Resources\KeanggotaanPoktans\Pages;

use App\Filament\Admin\Resources\KeanggotaanPoktans\KeanggotaanPoktanResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListKeanggotaanPoktans extends ListRecords
{
    protected static string $resource = KeanggotaanPoktanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
