<?php

namespace App\Filament\Admin\Resources\Registers;

class BkrRegisterResource extends RegisterResource
{
    public const KIND = 'BKR';

    public static function getPages(): array
    {
        return ['index' => Pages\ListBkrRegisters::route('/')];
    }
}
