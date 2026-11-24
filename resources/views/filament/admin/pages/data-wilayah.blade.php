@php
    use App\Filament\Admin\Resources\Rws\RwResource;
    use App\Filament\Admin\Resources\Rts\RtResource;
@endphp

<x-filament-panels::page>
    <x-filament::section class="sikad-wilayah-filters">
        {{ $this->wilayahFilters }}
    </x-filament::section>

    @if ($village)
        <x-filament::section :heading="$village->nama">
            <x-filament::button tag="a" :href="RwResource::getUrl('create', ['desa' => $village->kode])">Tambah RW</x-filament::button>
            @forelse ($rws as $rw)
                <x-filament::section :heading="'RW '.$rw->nomor_rw.($rw->status_aktif ? '' : ' (nonaktif)')">
                    <x-filament::link :href="RwResource::getUrl('edit', ['record' => $rw])">Kelola RW {{ $rw->nomor_rw }}</x-filament::link>
                    @if ($rw->status_aktif)
                        <x-filament::link :href="RtResource::getUrl('create', ['rw' => $rw->id])">Tambah RT</x-filament::link>
                    @endif
                    <ul>
                        @forelse ($rw->rt as $rt)
                            <li><x-filament::link :href="RtResource::getUrl('edit', ['record' => $rt])">RT {{ $rt->nomor_rt }}{{ $rt->status_aktif ? '' : ' (nonaktif)' }}</x-filament::link></li>
                        @empty
                            <li>Belum ada RT.</li>
                        @endforelse
                    </ul>
                </x-filament::section>
            @empty
                <p>Belum ada RW.</p>
            @endforelse
        </x-filament::section>
    @endif
</x-filament-panels::page>
