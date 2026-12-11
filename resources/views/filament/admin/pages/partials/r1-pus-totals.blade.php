@php
    $totals = $editingRegister
        ? \App\R1PusRegister::totals((array) ($data['pasangan'] ?? []))
        : $report->angka;
@endphp
<x-filament::section heading="Rekap register">
    <dl>
        <dt>Jumlah Pasangan Usia Subur (PUS)</dt><dd>{{ $totals['pus'] }}</dd>
        <dt>Jumlah Peserta KB Aktif</dt><dd>{{ $totals['kb_aktif'] }}</dd>
    </dl>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <caption>Peserta KB aktif menurut metode dan tempat pelayanan</caption>
            <thead><tr><th scope="col">Metode</th><th scope="col">Pemerintah</th><th scope="col">Swasta</th><th scope="col">Total</th></tr></thead>
            <tbody>
                @foreach (\App\R1PusRegister::METHODS as $method => $label)
                    <tr>
                        <th scope="row">{{ $label }}</th>
                        <td>{{ $totals[$method.'_pemerintah'] }}</td><td>{{ $totals[$method.'_swasta'] }}</td><td>{{ $totals[$method] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <dl>
        <dt>Jumlah PUS bukan peserta KB</dt><dd>{{ $totals['bukan_peserta'] }}</dd>
        @foreach (\App\R1PusRegister::OTHER as $status => $label)
            <dt>{{ $label }}</dt><dd>{{ $totals[$status] }}</dd>
        @endforeach
    </dl>
</x-filament::section>
