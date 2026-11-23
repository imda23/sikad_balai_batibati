<x-filament-panels::layout.base :livewire="$livewire">
    @php
        $isKader = \Filament\Facades\Filament::getCurrentPanel()->getId() === 'kader';
    @endphp

    <div class="sikad-login">
        <div class="sikad-login-photo">
            <img src="{{ asset('images/hal_login.jpg') }}" alt="Gedung Balai Penyuluhan KB Bati-Bati" width="4000" height="2250">
        </div>

        <main class="sikad-content" id="fi-main-content" aria-labelledby="sikad-login-title">
            <div class="sikad-form">
                <p class="sikad-brand">SIKAD · Balai Penyuluhan KB Bati-Bati</p>
                <h1 id="sikad-login-title">Masuk ke Panel {{ $isKader ? 'Kader' : 'Admin' }}</h1>
                {{ $slot }}

                <div class="sikad-login-help">
                    <p>Butuh bantuan masuk? Hubungi pengelola akun di Balai.</p>
                    @if ($isKader || config('balai.kader_panel_enabled') === true)
                        <a href="{{ route($isKader ? 'filament.admin.auth.login' : 'filament.kader.auth.login') }}">
                            Masuk ke Panel {{ $isKader ? 'Admin' : 'Kader' }}
                        </a>
                    @endif
                </div>
            </div>
        </main>
    </div>
</x-filament-panels::layout.base>
