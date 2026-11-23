<?php

namespace App\Filament\Admin\Resources\Kaders\Pages;

use App\Filament\Admin\Resources\Kaders\KaderResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListKaders extends ListRecords
{
    protected static string $resource = KaderResource::class;

    protected static ?string $title = 'Data Kader';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah Kader')->icon(Heroicon::OutlinedPlus),
        ];
    }
}
