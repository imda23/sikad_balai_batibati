<?php

namespace App\Filament\Admin\Resources\KelompokKegiatans;

class BkrResource extends KelompokKegiatanResource
{
    public const KIND = 'BKR';

    protected static ?string $slug = 'kelompok-bkr';

    public static function getPages(): array
    {
        return ['index' => Pages\ListBkr::route('/'), 'create' => Pages\CreateBkr::route('/create'), 'edit' => Pages\EditBkr::route('/{record}/edit')];
    }
}
