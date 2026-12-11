<?php

namespace App\Filament;

use Closure;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Contracts\Auth\Authenticatable;
use SensitiveParameter;

class AdminAppAuthentication extends AppAuthentication
{
    public function getChallengeFormComponents(Authenticatable $user): array
    {
        [, $recoveryCode] = parent::getChallengeFormComponents($user);

        return [
            Toggle::make('useRecoveryCode')->label('Gunakan kode cadangan')->live(),
            TextInput::make('code')->label('Kode autentikator')->autocomplete('one-time-code')
                ->inputMode('numeric')->length(6)->regex('/^[0-9]{6}$/D')->required()
                ->visible(fn (Get $get): bool => ! $get('useRecoveryCode'))
                ->rule(fn (): Closure => function (string $attribute, #[SensitiveParameter] mixed $value, Closure $fail) use ($user): void {
                    if (! is_string($value) || ! $this->verifyCode($value, $this->getSecret($user), shouldPreventCodeReuse: true)) {
                        $fail('Kode autentikator tidak diterima.');
                    }
                }),
            $recoveryCode->required(),
        ];
    }
}
