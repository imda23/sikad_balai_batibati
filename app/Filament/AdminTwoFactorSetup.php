<?php

namespace App\Filament;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\MultiFactor\Pages\SetUpRequiredMultiFactorAuthentication;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\UnorderedList;
use Filament\Support\Components\Attributes\Exposed;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AdminTwoFactorSetup extends SetUpRequiredMultiFactorAuthentication
{
    public ?string $password = null;

    public ?string $code = null;

    /** @var list<string> */
    private array $newRecoveryCodes = [];

    #[Unexposed]
    public function mount(): void
    {
        $user = $this->admin();
        session()->put('admin-two-factor-setup', [
            'secret' => encrypt(app(AppAuthentication::class)->generateSecret()),
            'stamp' => $this->stamp($user),
        ]);
    }

    #[Unexposed]
    public function getMultiFactorAuthenticationContentComponent(): Component
    {
        return Group::make(fn (): array => $this->newRecoveryCodes !== []
            ? [Section::make('Kode cadangan baru')->schema([
                Text::make('Simpan kode ini sekarang. Setiap kode hanya dapat dipakai sekali.'),
                UnorderedList::make(array_map(fn (string $code): Component => Text::make($code), $this->newRecoveryCodes)),
            ])]
            : [Section::make('Siapkan aplikasi autentikator')
                ->schema([
                    Text::make('Tambahkan akun berbasis waktu di aplikasi autentikator, lalu masukkan kunci berikut.'),
                    Text::make(fn (): string => $this->pendingSecret()),
                    Form::make([
                        TextInput::make('password')->label('Password saat ini')->password()->autocomplete('current-password')->trim(false)->required(),
                        TextInput::make('code')->label('Kode autentikator')->autocomplete('one-time-code')->required(),
                    ])->id('admin-authenticator-form')->livewireSubmitHandler('registerAuthenticator')->footer([
                        Actions::make([Action::make('registerAuthenticator')->label('Simpan autentikator')->submit('admin-authenticator-form')]),
                    ]),
                ])]);
    }

    #[Exposed]
    public function registerAuthenticator(): void
    {
        $admin = $this->admin();
        $provider = app(AppAuthentication::class);
        $rateKey = 'admin-two-factor-setup:'.$admin->getKey();

        try {
            if (RateLimiter::tooManyAttempts($rateKey, 5)) {
                throw ValidationException::withMessages(['code' => 'Terlalu banyak percobaan. Coba lagi nanti.']);
            }
            RateLimiter::hit($rateKey, 60);

            $secret = $this->pendingSecret();
            $stamp = session()->get('admin-two-factor-setup.stamp');
            [$codes, $factorRevision] = DB::transaction(function () use ($admin, $provider, $secret, $stamp): array {
                $current = User::query()->whereKey($admin->getKey())->lockForUpdate()->firstOrFail();
                if ($secret === '' || ! is_string($stamp) || ! hash_equals($this->stamp($current), $stamp)
                    || $current->wajib_ganti_password || ! $current->canAccessPanel(Filament::getCurrentOrDefaultPanel())
                    || ! is_string($this->password) || ! Hash::check($this->password, $current->getAuthPassword())
                    || ! is_string($this->code) || ! preg_match('/^[0-9]{6}$/D', $this->code)
                    || ! $provider->verifyCode($this->code, $secret, shouldPreventCodeReuse: true)) {
                    throw ValidationException::withMessages(['code' => 'Verifikasi gagal. Periksa password dan kode. Muat ulang jika akun baru dipulihkan.']);
                }

                $codes = $provider->generateRecoveryCodes();
                if (! $current->forceFill([
                    'app_authentication_secret' => $secret,
                    'app_authentication_recovery_codes' => array_map(fn (string $code): string => Hash::make($code), $codes),
                ])->saveOrFail()) {
                    throw ValidationException::withMessages(['code' => 'Autentikator gagal disimpan.']);
                }

                return [$codes, $current->adminFactorRevision()];
            });

            session()->forget('admin-two-factor-setup');
            session()->put(User::ADMIN_FACTOR_SESSION_KEY, $factorRevision);
            RateLimiter::clear($rateKey);
            $this->newRecoveryCodes = $codes;
            $admin->refresh();
        } finally {
            $this->dehydrate();
        }
    }

    public function dehydrate(): void
    {
        $this->password = null;
        $this->code = null;
    }

    private function admin(): User
    {
        $user = Filament::auth()->user();
        abort_unless(config('balai.admin_two_factor_enabled') === true
            && $user instanceof User && $user->role === 'admin' && ! $user->wajib_ganti_password, 403);

        return $user;
    }

    private function pendingSecret(): string
    {
        $encrypted = session()->get('admin-two-factor-setup.secret');

        return is_string($encrypted) ? decrypt($encrypted) : '';
    }

    private function stamp(User $user): string
    {
        return hash('sha256', serialize([
            $user->getKey(), $user->getAuthPassword(), $user->getRawOriginal('app_authentication_secret'),
        ]));
    }
}
