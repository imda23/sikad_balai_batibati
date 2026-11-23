<?php

namespace App\Filament\Admin\Resources\Kaders\Pages;

use App\Filament\Admin\Resources\Kaders\KaderResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewKader extends ViewRecord
{
    protected static string $resource = KaderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
