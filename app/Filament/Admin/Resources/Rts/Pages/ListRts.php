<?php

namespace App\Filament\Admin\Resources\Rts\Pages;

use App\Filament\Admin\Resources\Rts\RtResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListRts extends ListRecords
{
    protected static string $resource = RtResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah RT')->icon(Heroicon::OutlinedPlus),
        ];
    }
}
