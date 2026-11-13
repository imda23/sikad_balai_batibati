<?php

namespace App\Filament;

use App\PasswordSession;
use App\SessionOnlyGuard;
use App\Username;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Exposed;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Session\NullSessionHandler;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;
use Throwable;

class Login extends BaseLogin
{
    #[Unexposed]
    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('username')->label('Username')->required()->rules(['string'])
                ->helperText('3–30 karakter: huruf, angka, titik, garis bawah, atau tanda hubung.')
                ->autocomplete('username')->autofocus(),
            $this->getPasswordFormComponent()->rules(['string'])->trim(false),
        ]);
    }

    #[Exposed]
    public function authenticate(#[SensitiveParameter] mixed ...$arguments): ?LoginResponse
    {
        try {
            if ($arguments !== [] || array_diff(array_keys($this->data ?? []), ['username', 'password']) !== []) {
                $this->throwFailureValidationException();
            }

            $response = parent::authenticate();
            if ($response !== null) {
                $guard = Filament::auth();
                abort_unless($guard instanceof SessionOnlyGuard, 503);
                $guard->ensurePersisted();
            }

            return $response;
        } catch (ValidationException) {
            $this->throwFailureValidationException();
        } catch (Throwable) {
            app(PasswordSession::class)->revokeCurrent();
            session()->setHandler(new NullSessionHandler);
            $this->throwFailureValidationException();
        } finally {
            $this->clearPassword();
        }
    }

    /** @param array<string, mixed> $data
     * @return array{username: string, password: string}
     */
    protected function getCredentialsFromFormData(#[SensitiveParameter] array $data): array
    {
        return ['username' => Username::validated($data['username'] ?? null), 'password' => $data['password']];
    }

    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages(['data.username' => __('filament-panels::auth/pages/login.messages.failed')]);
    }

    public function dehydrate(): void
    {
        $this->clearPassword();
    }

    private function clearPassword(): void
    {
        $username = $this->data['username'] ?? null;
        $this->data = ['username' => is_string($username) ? $username : null];
        $this->form->fill($this->data);
    }
}
