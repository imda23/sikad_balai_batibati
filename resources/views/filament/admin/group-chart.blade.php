<div>
    @include('filament-widgets::chart-widget')

    <details class="sikad-chart-data">
        <summary>Lihat tabel jumlah kelompok aktif</summary>
        {{ $this->getChartAssistiveContent() }}
    </details>
</div>
