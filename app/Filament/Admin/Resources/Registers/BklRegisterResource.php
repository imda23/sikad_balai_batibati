<?php

namespace App\Filament\Admin\Resources\Registers;

class BklRegisterResource extends RegisterResource
{
    public const KIND = 'BKL';

    public static function getPages(): array
    {
        return ['index' => Pages\ListBklRegisters::route('/')];
    }
}
