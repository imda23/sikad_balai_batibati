<?php

namespace App\Filament\Admin\Pages;

use App\Filament\PasswordPage;
use Filament\Support\Icons\Heroicon;

class ChangePassword extends PasswordPage
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    protected static ?string $title = 'Profil Saya';

    protected static string|\UnitEnum|null $navigationGroup = 'Akun';

    protected string $view = 'filament.admin.pages.change-password';
}
