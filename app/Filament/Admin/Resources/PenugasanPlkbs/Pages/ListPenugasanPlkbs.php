<?php

namespace App\Filament\Admin\Resources\PenugasanPlkbs\Pages;

use App\Filament\Admin\Resources\PenugasanPlkbs\PenugasanPlkbResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListPenugasanPlkbs extends ListRecords
{
    protected static string $resource = PenugasanPlkbResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah Penugasan PLKB')->icon(Heroicon::OutlinedPlus),
        ];
    }
}
