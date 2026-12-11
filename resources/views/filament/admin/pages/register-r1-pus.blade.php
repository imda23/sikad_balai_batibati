<x-filament-panels::page>
    @if ($kodeDesa !== null)
        @php
            $namaDesa = $this->desa()->findOrFail($kodeDesa)->nama;
        @endphp
        <x-filament::section :heading="$namaDesa . ' · ' . $periode">
            @php
                $report = $this->laporan()->whereKey($reportId)->first();
                $register = $report?->register_pasangan;
                $editingRegister = $this->isKader() && (! $report || $report->catatan_koreksi !== null);
                $legacyForm = ! $this->isKader() && $register === null;
                $pending = $report && $report->verified_at === null && $report->catatan_koreksi === null;
            @endphp
            <p>{{ $report?->statusLabel() ?? 'Belum Masuk' }}</p>
            @if ($report?->catatan_koreksi !== null)
                <p><strong>Catatan koreksi</strong> {{ $report->catatan_koreksi }}</p>
            @endif
            @if ($editingRegister || $register !== null)
                @include('filament.admin.pages.partials.r1-pus-register')
            @endif
            <form wire:submit="save">
                @if ($editingRegister || $legacyForm)
                    {{ $this->form }}
                @elseif ($register === null)
                    <dl>
                        @foreach (\App\Models\R1Pus::FIELDS as $key => $label)
                            <dt>{{ $label }}</dt><dd>{{ $report?->angka[$key] ?? '—' }}</dd>
                        @endforeach
                    </dl>
                @endif

                @if ($editingRegister && $reportId === null && empty($data['pasangan']))
                    <x-filament::button type="button" color="gray" wire:click="copyPrevious" wire:loading.attr="disabled">
                        Salin daftar bulan sebelumnya
                    </x-filament::button>
                @endif

                @if (! $this->isKader() && $pending)
                    <x-filament::button type="button" wire:click="verify" wire:confirm="Verifikasi angka yang sudah tersimpan?" wire:loading.attr="disabled">Verifikasi rekap tersimpan</x-filament::button>
                @endif
                @if ($editingRegister || $legacyForm)
                    <x-filament::button type="submit" wire:loading.attr="disabled" :wire:confirm="$editingRegister && empty($data['pasangan']) ? 'Kirim laporan nihil tanpa baris pasangan?' : null">
                        {{ $this->isKader() ? 'Kirim register ke Admin Balai' : 'Simpan rekap' }}
                    </x-filament::button>
                @endif
                <x-filament::link :href="$this->getUrl(['periode' => $periode])">Kembali</x-filament::link>
            </form>
            @if ($editingRegister || $register !== null)
                @include('filament.admin.pages.partials.r1-pus-totals')
            @endif
            @if (! $this->isKader() && $pending)
                <form wire:submit="returnForCorrection" wire:confirm="Kembalikan laporan {{ $namaDesa }} periode {{ $periode }} kepada PPKBD untuk koreksi?">
                    <label for="catatan">Catatan untuk PPKBD</label>
                    <x-filament::input.wrapper>
                        <x-filament::input id="catatan" wire:model="catatan" maxlength="500" required />
                    </x-filament::input.wrapper>
                    @error('catatan') <p role="alert">{{ $message }}</p> @enderror
                    <x-filament::button type="submit" color="warning" wire:loading.attr="disabled">Kembalikan untuk koreksi</x-filament::button>
                </form>
            @endif
        </x-filament::section>
    @else
        @php
            $villages = $this->desa()->orderBy('nama')->get();
            $reports = $this->laporan()->get()->keyBy('desa_kelurahan_kode');
            $verified = $reports->whereNotNull('verified_at');
        @endphp
        <x-filament::section heading="Laporan desa">
            <form method="get" action="{{ $this->getUrl() }}">
                <label for="periode">Bulan laporan</label>
                <x-filament::input.wrapper>
                    <x-filament::input id="periode" name="periode" type="month" :value="$periode" required />
                </x-filament::input.wrapper>
                <x-filament::button type="submit">Tampilkan</x-filament::button>
            </form>

            <table class="w-full text-sm">
                <thead><tr><th scope="col">Desa/Kelurahan</th><th scope="col">Status</th><th scope="col">Tindakan</th></tr></thead>
                <tbody>
                    @foreach ($villages as $village)
                        @php($report = $reports->get($village->kode))
                        <tr>
                            <th scope="row">{{ $village->nama }}</th>
                            <td>
                                <x-filament::badge :color="$report?->verified_at ? 'success' : ($report ? 'warning' : 'gray')">
                                    {{ $report?->statusLabel() ?? 'Belum Masuk' }}
                                </x-filament::badge>
                            </td>
                            <td>
                                <x-filament::link :href="$this->getUrl(['periode' => $periode, 'desa' => $village->kode])">
                                    {{ $report ? 'Buka rekap' : 'Catat rekap' }}
                                    <span class="sr-only">{{ $village->nama }}</span>
                                </x-filament::link>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-filament::section>

        @unless ($this->isKader())
        <x-filament::section heading="Rekap kecamatan">
            <p>{{ $verified->count() }} dari {{ $villages->count() }} desa terverifikasi</p>
            <dl>
                @foreach (\App\Models\R1Pus::FIELDS as $key => $label)
                    @php($values = $verified->map(fn ($report) => $report->angka[$key] ?? null)->filter(fn ($value) => $value !== null))
                    <dt>{{ $label }}</dt>
                    <dd>{{ $values->isEmpty() ? '—' : number_format($values->sum(), 0, ',', '.') }}
                        @if ($values->count() < $verified->count())
                            ({{ $values->count() }} dari {{ $verified->count() }} desa memiliki angka)
                        @endif
                    </dd>
                @endforeach
            </dl>
        </x-filament::section>
        @endunless
    @endif
</x-filament-panels::page>
