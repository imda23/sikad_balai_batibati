<?php

namespace App\Filament\Admin\Resources\Registers\Pages;

use App\Filament\Admin\Resources\Registers\RegisterResource;
use Filament\Resources\Pages\ListRecords;

class ListRegisters extends ListRecords
{
    protected static string $resource = RegisterResource::class;

    public function getTitle(): string
    {
        return 'Register '.static::getResource()::getNavigationLabel();
    }
}
