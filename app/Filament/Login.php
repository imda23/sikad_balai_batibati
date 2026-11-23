<?php

namespace App\Filament;

use App\LoginThrottle;
use App\PasswordSession;
use App\SessionOnlyGuard;
use App\Username;
use Filament\Actions\Action;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Exposed;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Session\NullSessionHandler;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;
use Throwable;

class Login extends BaseLogin
{
    private bool $insideLoginThrottle = false;

    public function getLayout(): string
    {
        return 'filament.admin.login-layout';
    }

    protected function getAuthenticateFormAction(): Action
    {
        $action = parent::getAuthenticateFormAction();

        return $action->label('Masuk');
    }

    #[Unexposed]
    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('username')->label('Username')->required()->rules(['string'])
                ->helperText('Gunakan username yang diberikan pengelola akun.')
                ->autocomplete('username'),
            $this->getPasswordFormComponent()
                ->helperText('Frasa sandi minimal 12 karakter.')
                ->rules(['string'])
                ->trim(false),
            View::make('filament.login-feedback'),
        ]);
    }

    #[Exposed]
    public function authenticate(#[SensitiveParameter] mixed ...$arguments): ?LoginResponse
    {
        try {
            return app(LoginThrottle::class)->handle($this->data['username'] ?? null, request()->ip() ?? '', function () use ($arguments): ?LoginResponse {
                $this->insideLoginThrottle = true;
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
                } finally {
                    $this->insideLoginThrottle = false;
                }
            });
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

    protected function rateLimit(mixed $maxAttempts, mixed $decaySeconds = 60, mixed $method = null, mixed $component = null): void
    {
        $method ??= debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, limit: 2)[1]['function'];
        if ($method === 'authenticate' && $this->insideLoginThrottle) {
            return;
        }

        parent::rateLimit($maxAttempts, $decaySeconds, $method, $component);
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
        throw ValidationException::withMessages(['data.login' => 'Tidak dapat masuk. Periksa username dan password, lalu coba lagi.']);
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
