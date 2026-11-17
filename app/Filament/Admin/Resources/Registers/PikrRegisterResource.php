<?php

namespace App\Filament\Admin\Resources\Registers;

class PikrRegisterResource extends RegisterResource
{
    public const KIND = 'PIK-R';

    public static function getPages(): array
    {
        return ['index' => Pages\ListPikrRegisters::route('/')];
    }
}
