<x-filament-panels::page>
    <x-filament::section heading="Identitas dan domisili">
        <dl style="display: grid; gap: 1rem;">
            @foreach ($fields as $label => $value)
                <div>
                    <dt><strong>{{ $label }}</strong></dt>
                    <dd style="overflow-wrap: anywhere;">{{ $value ?? '—' }}</dd>
                </div>
            @endforeach
        </dl>
        <x-slot name="footer">
            <x-filament::link :href="route('filament.kader.pages.ubah-password')">Ubah Password</x-filament::link>
        </x-slot>
    </x-filament::section>
</x-filament-panels::page>
