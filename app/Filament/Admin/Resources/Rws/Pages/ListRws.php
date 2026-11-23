<?php

namespace App\Filament\Admin\Resources\Rws\Pages;

use App\Filament\Admin\Resources\Rws\RwResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListRws extends ListRecords
{
    protected static string $resource = RwResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah RW')->icon(Heroicon::OutlinedPlus),
        ];
    }
}
