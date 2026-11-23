<x-filament-panels::page>
    <div class="sikad-admin-profile space-y-6">
        <x-filament::section heading="Akun saya">
            <dl>
                <dt class="text-sm font-medium">Username</dt>
                <dd>{{ filament()->auth()->user()->username }}</dd>
            </dl>
        </x-filament::section>

        <x-filament::section heading="Ubah password sendiri">
            @include('filament.password-form')
        </x-filament::section>
    </div>
</x-filament-panels::page>
