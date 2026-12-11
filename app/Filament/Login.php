<?php

namespace App\Filament;

use App\LoginThrottle;
use App\Models\User;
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
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Session\NullSessionHandler;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use SensitiveParameter;
use Throwable;

class Login extends BaseLogin
{
    private bool $insideLoginThrottle = false;

    #[Locked]
    public ?string $challengePasswordStamp = null;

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
                    $challenging = $this->userUndertakingMultiFactorAuthentication !== null;
                    $verifiedFactorRevision = null;
                    $allowed = $challenging ? ['username', 'password', 'multiFactor'] : ['username', 'password'];
                    if ($arguments !== [] || array_diff(array_keys($this->data ?? []), $allowed) !== []) {
                        $this->throwFailureValidationException();
                    }
                    if ($challenging) {
                        if (isset($this->data['password'])) {
                            $this->throwFailureValidationException();
                        }
                        $user = $this->getUserUndertakingMultiFactorAuthentication();
                        if ($user === null || $this->challengePasswordStamp === null) {
                            $this->userUndertakingMultiFactorAuthentication = null;
                            $this->challengePasswordStamp = null;
                            $this->throwFailureValidationException();
                        }
                        $confirmation = $this->data['multiFactor']['passwordConfirmation'] ?? null;
                        if (! is_string($confirmation) || ! Hash::check($confirmation, $user->getAuthPassword())) {
                            throw ValidationException::withMessages([
                                'data.multiFactor.passwordConfirmation' => 'Password yang dimasukkan ulang tidak cocok.',
                            ]);
                        }
                        $this->data['password'] = $confirmation;
                        $verifiedFactorRevision = $user instanceof User ? $user->adminFactorRevision() : null;
                    } else {
                        $this->challengePasswordStamp = null;
                    }
                    $password = $this->data['password'] ?? null;
                    $response = parent::authenticate();
                    if (! $challenging && $this->userUndertakingMultiFactorAuthentication !== null) {
                        $user = $this->getUserUndertakingMultiFactorAuthentication();
                        if ($user === null || ! is_string($password) || ! Hash::check($password, $user->getAuthPassword())) {
                            $this->userUndertakingMultiFactorAuthentication = null;
                            $this->challengePasswordStamp = null;
                            $this->throwFailureValidationException();
                        }
                        $this->challengePasswordStamp = $this->challengeStamp($user);
                    }
                    if ($response !== null) {
                        $guard = Filament::auth();
                        abort_unless($guard instanceof SessionOnlyGuard, 503);
                        if (Filament::getCurrentPanel()?->getId() === 'admin' && $verifiedFactorRevision !== null) {
                            session()->put(User::ADMIN_FACTOR_SESSION_KEY, $verifiedFactorRevision);
                        } else {
                            session()->forget(User::ADMIN_FACTOR_SESSION_KEY);
                        }
                        $guard->ensurePersisted();
                    }

                    return $response;
                } finally {
                    $this->insideLoginThrottle = false;
                }
            });
        } catch (ValidationException $exception) {
            if ($this->userUndertakingMultiFactorAuthentication !== null) {
                $errors = $exception->errors();
                foreach ([
                    'data.multiFactor.passwordConfirmation' => 'Password yang dimasukkan ulang tidak cocok.',
                    'data.multiFactor.app.code' => 'Kode autentikator tidak diterima. Masukkan kode terbaru dari akun SIKAD yang sudah didaftarkan.',
                    'data.multiFactor.app.recoveryCode' => 'Kode cadangan tidak diterima. Gunakan kode cadangan yang belum dipakai.',
                ] as $field => $message) {
                    if (isset($errors[$field])) {
                        throw ValidationException::withMessages([$field => $message]);
                    }
                }
            }
            $this->throwFailureValidationException();
        } catch (Throwable) {
            app(PasswordSession::class)->revokeCurrent();
            session()->setHandler(new NullSessionHandler);
            $this->throwFailureValidationException();
        } finally {
            $this->clearPassword();
        }
    }

    #[Unexposed]
    public function defaultMultiFactorChallengeForm(Schema $schema): Schema
    {
        return $schema->statePath('data.multiFactor')->components(function (): array {
            $user = $this->getUserUndertakingMultiFactorAuthentication();
            if ($user === null) {
                return [];
            }

            return [
                TextInput::make('passwordConfirmation')->label('Masukkan ulang password')
                    ->password()->autocomplete('current-password')->required()->trim(false),
                ...Arr::wrap($this->getMultiFactorProviderFormComponent()),
                ...$this->getMultiFactorChallenge()->getChallengeSchemaComponents($user),
            ];
        });
    }

    protected function getUserUndertakingMultiFactorAuthentication(): ?Authenticatable
    {
        $user = parent::getUserUndertakingMultiFactorAuthentication();
        if ($user !== null && $this->challengePasswordStamp !== null
            && ! hash_equals($this->challengePasswordStamp, $this->challengeStamp($user))) {
            return null;
        }

        return $user;
    }

    protected function isUserAllowedToAccessPanel(Authenticatable $user): bool
    {
        return ($this->challengePasswordStamp === null
            || hash_equals($this->challengePasswordStamp, $this->challengeStamp($user)))
            && parent::isUserAllowedToAccessPanel($user);
    }

    private function challengeStamp(Authenticatable $user): string
    {
        $factor = $user instanceof User ? $user->adminFactorRevision() : null;

        return Filament::auth()->hashPasswordForCookie($user->getAuthPassword().'|'.$factor);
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
        if ($this->userUndertakingMultiFactorAuthentication !== null) {
            throw ValidationException::withMessages([
                'data.multiFactor.passwordConfirmation' => 'Verifikasi gagal. Periksa password, lalu gunakan kode autentikator yang baru.',
            ]);
        }

        throw ValidationException::withMessages(['data.login' => 'Tidak dapat masuk. Periksa username dan password, lalu coba lagi.']);
    }

    public function dehydrate(): void
    {
        $this->clearPassword();
    }

    private function clearPassword(): void
    {
        $username = $this->data['username'] ?? null;
        $multiFactor = $this->data['multiFactor'] ?? null;
        $this->data = ['username' => is_string($username) ? $username : null];
        $this->form->fill($this->data);
        if ($this->userUndertakingMultiFactorAuthentication !== null && is_array($multiFactor)) {
            $this->data['multiFactor'] = [
                'app' => ['useRecoveryCode' => ($multiFactor['app']['useRecoveryCode'] ?? false) === true],
            ];
        }
    }
}
