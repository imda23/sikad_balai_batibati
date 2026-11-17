<?php

namespace App\Filament\Admin\Resources\Registers;

class UppkaRegisterResource extends RegisterResource
{
    public const KIND = 'UPPKA';

    public static function getPages(): array
    {
        return ['index' => Pages\ListUppkaRegisters::route('/')];
    }
}
