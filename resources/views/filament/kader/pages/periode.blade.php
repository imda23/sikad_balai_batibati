@if ($record instanceof \App\Models\PenugasanKaderWilayah)
    <p><strong>
        @if ($record->jenis_penugasan === 'SUB_PPKBD')
            Sub PPKBD · RW {{ $record->rw?->nomor_rw }} · {{ $record->rw?->desaKelurahan?->nama }}
        @else
            PPKBD · {{ $record->desaKelurahan?->nama }}
        @endif
    </strong></p>
@elseif ($record instanceof \App\Models\KeanggotaanTpk)
    <p><strong>{{ \App\Models\KeanggotaanTpk::PERAN[$record->peran] }} · {{ $record->tim->desa->nama }}</strong></p>
@else
    <p><strong>{{ $record->kelompokKegiatan->jenis_kelompok }} · {{ $record->kelompokKegiatan->nama_kelompok }}</strong></p>
@endif
<p>{{ $record->tanggal_mulai->locale('id')->translatedFormat('j F Y') }} – {{ $record->tanggal_berakhir?->locale('id')->translatedFormat('j F Y') ?? '—' }}</p>
<x-filament::badge :color="$record->dibatalkan_at ? 'warning' : ($record->tanggal_berakhir ? 'gray' : 'success')">
    {{ $record->dibatalkan_at ? 'Dibatalkan' : ($record->tanggal_berakhir ? 'Berakhir' : 'Aktif') }}
</x-filament::badge>
