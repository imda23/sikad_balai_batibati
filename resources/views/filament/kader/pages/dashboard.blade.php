<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">{{ $name }}</x-slot>
        <p>Status akun: <x-filament::badge color="success">Aktif</x-filament::badge></p>
        <x-slot name="footer">
            <x-filament::link :href="route('filament.kader.pages.profil-saya')">Profil Saya</x-filament::link>
        </x-slot>
    </x-filament::section>

    <x-filament::section heading="Kader PPKBD/Sub-PPKBD Aktif">
        @if ($wilayah)
            @include('filament.kader.pages.periode', ['record' => $wilayah])
        @else
            <p>Belum ada penugasan aktif.</p>
        @endif
    </x-filament::section>

    <x-filament::section heading="Kader Poktan Aktif">
        @if ($poktan)
            @include('filament.kader.pages.periode', ['record' => $poktan])
        @else
            <p>Belum terdaftar sebagai Kader Poktan aktif.</p>
        @endif
        <x-slot name="footer">
            <x-filament::link :href="route('filament.kader.pages.riwayat-penugasan-saya')">Riwayat Penugasan Saya</x-filament::link>
        </x-slot>
    </x-filament::section>
</x-filament-panels::page>
