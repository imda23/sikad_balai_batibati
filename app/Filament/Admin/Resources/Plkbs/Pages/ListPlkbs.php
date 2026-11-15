<?php

namespace App\Filament\Admin\Resources\Plkbs\Pages;

use App\Filament\Admin\Resources\Plkbs\PlkbResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPlkbs extends ListRecords
{
    protected static string $resource = PlkbResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
