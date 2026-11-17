<?php

namespace App\Filament\Admin\Resources\KelompokKegiatans;

class UppkaResource extends KelompokKegiatanResource
{
    public const KIND = 'UPPKA';

    protected static ?string $slug = 'kelompok-uppka';

    public static function getPages(): array
    {
        return ['index' => Pages\ListUppka::route('/'), 'create' => Pages\CreateUppka::route('/create'), 'edit' => Pages\EditUppka::route('/{record}/edit')];
    }
}
