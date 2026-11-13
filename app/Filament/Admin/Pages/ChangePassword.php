<?php

namespace App\Filament\Admin\Pages;

use Filament\Pages\Page;

class ChangePassword extends Page
{
    protected static ?string $slug = 'ubah-password';

    protected static ?string $title = 'Ubah Password';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.admin.pages.change-password';
}
