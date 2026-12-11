<?php

namespace App\Filament;

use App\Actions\ChangeOwnPassword;
use App\Models\User;
use App\PasswordChangeFailure;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

abstract class PasswordPage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?string $slug = 'ubah-password';

    protected static ?string $title = 'Ubah Password';

    /** @var array<string, mixed> */
    public array $data = [];

    private ChangeOwnPassword $passwordChanger;

    public function boot(ChangeOwnPassword $passwordChanger): void
    {
        $this->passwordChanger = $passwordChanger;
    }

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->canAccessPanel(Filament::getCurrentOrDefaultPanel())
            && Gate::forUser($user)->allows('changePassword', $user);
    }

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('current_password')->label('Password lama')->password()->revealable()->required()->trim(false)->autocomplete('current-password'),
            TextInput::make('password')->label('Password baru')->password()->revealable()->required()->minLength(12)->trim(false)->autocomplete('new-password')
                ->helperText('Minimal 12 karakter. Gunakan frasa sandi yang mudah Anda ingat.'),
            TextInput::make('password_confirmation')->label('Konfirmasi password baru')->password()->revealable()->required()->trim(false)->autocomplete('new-password'),
        ])->statePath('data');
    }

    public function getSubheading(): ?string
    {
        $user = Filament::auth()->user();
        $forced = $user instanceof User && $user->newQuery()->useWritePdo()->whereKey($user->getRawOriginal($user->getKeyName()))->value('wajib_ganti_password');

        return $forced
            ? 'Anda wajib mengganti password sementara sebelum mengakses layanan. Masukkan password sementara pada kolom Password lama.'
            : 'Perubahan password akan mencabut sesi lain akun ini. Jangan bagikan password kepada orang lain.';
    }

    public function save(#[SensitiveParameter] mixed ...$arguments): void
    {
        $input = $this->data;
        try {
            abort_unless(static::canAccess(), 403);
            if ($arguments !== []) {
                throw ValidationException::withMessages(['input' => 'Isian tidak diizinkan.']);
            }
            $this->passwordChanger->handle($input);
        } catch (ValidationException $exception) {
            $errors = [];
            foreach ($exception->errors() as $field => $messages) {
                $errors['data.'.$field] = $messages;
            }

            throw ValidationException::withMessages($errors);
        } catch (PasswordChangeFailure $exception) {
            Notification::make()->danger()->title($exception->mayHaveCommitted
                ? 'Password mungkin sudah tersimpan. Silakan masuk kembali.'
                : 'Perubahan password gagal. Silakan coba lagi.')->send();
            if ($exception->mayHaveCommitted) {
                $this->redirect(Filament::getLoginUrl());
            }

            return;
        } finally {
            $this->data = [];
            $this->form->fill();
            unset($input);
        }
        Notification::make()->success()->title('Password diperbarui. Sesi lain akun ini telah dicabut.')->send();
        $this->redirect(Filament::getCurrentOrDefaultPanel()->getUrl());
    }

    public function dehydrate(): void
    {
        $this->data = [];
    }
}
