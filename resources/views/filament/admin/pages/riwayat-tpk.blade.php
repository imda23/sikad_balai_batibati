<ul style="display: grid; gap: 1rem;">
    @forelse ($members as $record)
        <li>
            <p>{{ $record->kader->nama_lengkap }}</p>
            @include('filament.kader.pages.periode', ['record' => $record])
        </li>
    @empty
        <li>Belum ada riwayat anggota.</li>
    @endforelse
</ul>
