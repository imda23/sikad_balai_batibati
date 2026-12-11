@php
    $village = $this->desa()->with('kecamatan.kabupatenKota.provinsi')->findOrFail($kodeDesa);
    $kecamatan = $village->kecamatan;
    $kabupaten = $kecamatan->kabupatenKota;
    $methods = \App\R1PusRegister::METHODS + \App\R1PusRegister::OTHER;
    $rows = $register['pasangan'] ?? [];
    $assignment = $editingRegister && is_numeric($data['penugasan_plkb_id'] ?? null)
        ? \App\R1PusRegister::penyuluh($kodeDesa, $periode)->find((int) $data['penugasan_plkb_id'])
        : null;
@endphp
<x-filament::section>
    <header>
        <p>R/I/PUS/BOKB/19</p>
        <h2 class="text-center font-semibold uppercase">Register Pembinaan PUS dan Peserta KB bagi Seluruh Keluarga</h2>
    </header>
    <div class="grid gap-4 sm:grid-cols-2">
        <dl>
            <dt>1. Nama Kader</dt><dd>{{ $register['nama_kader'] ?? auth('web')->user()?->kader?->nama_lengkap ?? '—' }}</dd>
            <dt>2. Nama Penyuluh KB yang bertanggung jawab</dt>
            <dd>{{ $editingRegister ? ($assignment?->plkb?->nama_lengkap ?? '—') : ($register['nama_penyuluh'] ?? '—') }}</dd>
            <dt>3. Tahun</dt><dd>{{ substr($periode, 0, 4) }}</dd>
            <dt>Bulan</dt><dd>{{ \Illuminate\Support\Carbon::createFromFormat('!Y-m', $periode)->locale('id')->translatedFormat('F') }}</dd>
        </dl>
        <dl>
            <dt>Kode Wilayah</dt><dd>{{ $village->kode }}</dd>
            <dt>Provinsi</dt><dd>{{ $kabupaten->provinsi->nama }}</dd>
            <dt>Kab/Kota</dt><dd>{{ $kabupaten->nama }}</dd>
            <dt>Kecamatan</dt><dd>{{ $kecamatan->nama }}</dd>
            <dt>Desa/Kelurahan</dt><dd>{{ $village->nama }}</dd>
            <dt>Dusun/RW</dt><dd>{{ $editingRegister ? 'Diisi pada baris pasangan' : (collect($rows)->pluck('dusun_rw')->filter()->unique()->implode(', ') ?: '—') }}</dd>
            <dt>RT</dt><dd>{{ $editingRegister ? 'Diisi pada baris pasangan' : (collect($rows)->pluck('rt')->filter()->unique()->implode(', ') ?: '—') }}</dd>
        </dl>
    </div>
    @unless ($editingRegister)
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <caption>Daftar pasangan usia subur</caption>
                <thead>
                    <tr>
                        <th scope="col" rowspan="3">No.</th>
                        <th scope="colgroup" colspan="4">Pasangan Usia Subur</th>
                        <th scope="col" rowspan="3">Umur Istri</th>
                        <th scope="col" rowspan="3">Jumlah Anak</th>
                        <th scope="col" rowspan="3">Umur Anak Terkecil</th>
                        <th scope="col" rowspan="3">Dusun/RW</th>
                        <th scope="col" rowspan="3">RT</th>
                        <th scope="col" rowspan="3">Peserta Jaminan Kesehatan Nasional</th>
                        <th scope="col" rowspan="3">Kesertaan Ber-KB</th>
                        <th scope="colgroup" colspan="3">Hasil Pembinaan PUS dan Kesertaan Ber-KB menurut Tempat Pelayanan dan Status Peserta JKN</th>
                    </tr>
                    <tr>
                        <th scope="colgroup" colspan="2">Suami</th>
                        <th scope="colgroup" colspan="2">Istri</th>
                        <th scope="colgroup" colspan="3">Peserta JKN</th>
                    </tr>
                    <tr>
                        <th scope="col">NIK</th><th scope="col">Nama</th>
                        <th scope="col">NIK</th><th scope="col">Nama</th>
                        <th scope="col">PBI</th><th scope="col">Bukan PBI</th><th scope="col">Bukan peserta JKN</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        @php
                            $result = $methods[$row['hasil']] ?? '—';
                            $place = \App\R1PusRegister::PLACES[$row['tempat'] ?? ''] ?? null;
                        @endphp
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ \App\R1PusRegister::maskNik($row['nik_suami'] ?? null) }}</td><td>{{ $row['nama_suami'] }}</td>
                            <td>{{ \App\R1PusRegister::maskNik($row['nik_istri'] ?? null) }}</td><td>{{ $row['nama_istri'] }}</td>
                            <td>{{ $row['umur_istri'] ?? '—' }}</td><td>{{ $row['jumlah_anak'] ?? '—' }}</td>
                            <td>{{ $row['umur_anak_terkecil'] ?? '—' }}</td>
                            <td>{{ $row['dusun_rw'] ?? '—' }}</td><td>{{ $row['rt'] ?? '—' }}</td>
                            <td>{{ \App\R1PusRegister::JKN[$row['jkn']] }}</td>
                            <td>{{ $methods[$row['kesertaan'] ?? ''] ?? '—' }}</td>
                            @foreach (array_keys(\App\R1PusRegister::JKN) as $jkn)
                                <td>{{ $row['jkn'] === $jkn ? implode(' · ', array_filter([$result, $place])) : '—' }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="15">Laporan nihil.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endunless
</x-filament::section>
