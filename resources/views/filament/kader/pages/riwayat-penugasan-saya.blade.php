<x-filament-panels::page>
    @foreach (['Penugasan Wilayah' => $wilayah, 'Keanggotaan Poktan' => $poktan] as $heading => $periods)
        <x-filament::section :heading="$heading" wire:key="history-{{ $periods->getPageName() }}">
            <ul style="display: grid; gap: 1rem;">
                @forelse ($periods as $record)
                    <li>@include('filament.kader.pages.periode', ['record' => $record])</li>
                @empty
                    <li>Belum ada riwayat.</li>
                @endforelse
            </ul>
            <x-slot name="footer">
                <x-filament::pagination :paginator="$periods" />
            </x-slot>
        </x-filament::section>
    @endforeach
</x-filament-panels::page>
