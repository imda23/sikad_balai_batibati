<?php

namespace App\Filament\Admin\Resources\KelompokKegiatans;

class BklResource extends KelompokKegiatanResource
{
    public const KIND = 'BKL';

    protected static ?string $slug = 'kelompok-bkl';

    public static function getPages(): array
    {
        return ['index' => Pages\ListBkl::route('/'), 'create' => Pages\CreateBkl::route('/create'), 'edit' => Pages\EditBkl::route('/{record}/edit')];
    }
}
