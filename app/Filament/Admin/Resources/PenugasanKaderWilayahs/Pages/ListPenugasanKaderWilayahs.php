<?php

namespace App\Filament\Admin\Resources\PenugasanKaderWilayahs\Pages;

use App\Filament\Admin\Resources\PenugasanKaderWilayahs\PenugasanKaderWilayahResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPenugasanKaderWilayahs extends ListRecords
{
    protected static string $resource = PenugasanKaderWilayahResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
