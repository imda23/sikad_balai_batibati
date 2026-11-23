<?php

namespace App\Filament\Admin\Resources\KelompokKegiatans;

class PikrResource extends KelompokKegiatanResource
{
    public const KIND = 'PIK-R';

    protected static ?string $slug = 'kelompok-pik-r';

    public static function getPages(): array
    {
        return ['index' => Pages\ListPikr::route('/'), 'create' => Pages\CreatePikr::route('/create'), 'edit' => Pages\EditPikr::route('/{record}/edit')];
    }
}
