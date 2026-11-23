<?php

namespace App\Filament\Admin\Resources\PenugasanKaderWilayahs\Pages;

use App\Filament\Admin\Resources\PenugasanKaderWilayahs\PenugasanKaderWilayahResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListPenugasanKaderWilayahs extends ListRecords
{
    protected static string $resource = PenugasanKaderWilayahResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah Penugasan Kader Wilayah')->icon(Heroicon::OutlinedPlus),
        ];
    }
}
