<?php

namespace App\Filament\Admin\Pages;

use App\Filament\PasswordPage;

class ChangePassword extends PasswordPage
{
    protected static ?string $title = 'Profil Saya';

    protected static string|\UnitEnum|null $navigationGroup = 'Akun';

    protected string $view = 'filament.admin.pages.change-password';
}
