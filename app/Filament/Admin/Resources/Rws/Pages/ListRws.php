<?php

namespace App\Filament\Admin\Resources\Rws\Pages;

use App\Filament\Admin\Resources\Rws\RwResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRws extends ListRecords
{
    protected static string $resource = RwResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
