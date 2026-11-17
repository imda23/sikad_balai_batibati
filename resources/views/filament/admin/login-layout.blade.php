<x-filament-panels::layout.base :livewire="$livewire">
    <link rel="stylesheet" href="{{ asset('css/admin-login.css') }}">
    <div class="sikad-login">
        <section class="sikad-intro" aria-label="Tentang SIKAD">
            <div class="sikad-brand"><svg aria-hidden="true" width="29" height="29" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><path d="m12 3-10 5 10 5 10-5-10-5M2 12l10 5 10-5M2 16l10 5 10-5"/></svg> SIKAD</div>
            <div class="sikad-story">
                <p class="sikad-eyebrow">BALAI PENYULUHAN KB · BATI-BATI</p>
                <h1>Pengelolaan data Balai,<br>dalam satu tempat.</h1>
                <p class="sikad-description">Identitas Kader, petugas lapangan, kelompok kegiatan dan penugasan yang saling terhubung.</p>
                <ul class="sikad-benefits">
                    @foreach (['Satu identitas untuk setiap Kader', 'Riwayat penugasan tetap tersimpan', 'Akses sesuai peran dan kewenangan'] as $benefit)
                        <li><span aria-hidden="true">✓</span>{{ $benefit }}</li>
                    @endforeach
                </ul>
            </div>
            <p class="sikad-caption">Sistem Informasi Balai Penyuluhan KB Kecamatan</p>
        </section>
        <main class="sikad-content" id="fi-main-content">
            <div class="sikad-form">
                <span class="sikad-badge">{{ \Filament\Facades\Filament::getCurrentPanel()->getId() === 'kader' ? 'Panel Kader' : 'Panel Admin' }}</span>
                <h2>Selamat datang kembali</h2>
                <p class="sikad-lead">Masuk dengan username akun yang diberikan kepada Anda.</p>
                {{ $slot }}
                <p class="sikad-password-help">Gunakan frasa sandi minimal 12 karakter.</p>
                @if (\Filament\Facades\Filament::getCurrentPanel()->getId() === 'kader')
                    <p class="sikad-kader">Anda Admin? <a href="{{ route('filament.admin.auth.login') }}">Masuk panel Admin</a></p>
                @elseif (config('balai.kader_panel_enabled') === true)
                    <p class="sikad-kader">Anda Kader? <a href="{{ route('filament.kader.auth.login') }}">Masuk panel Kader</a></p>
                @endif
                <div class="sikad-help"><x-filament::icon icon="heroicon-o-lock-closed" /><span>Akses internal Balai. Jika membutuhkan pemulihan akun, hubungi pengelola yang berwenang.</span></div>
            </div>
        </main>
    </div>
</x-filament-panels::layout.base>
