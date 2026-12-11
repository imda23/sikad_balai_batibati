<?php

namespace App\Filament\Kader\Pages;

use App\AccountAuthorization;
use App\Models\Kader;
use App\Models\KeanggotaanTpk;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\WithPagination;

class RiwayatPenugasanSaya extends Page
{
    use WithPagination;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?string $title = 'Riwayat Penugasan Saya';

    protected static ?string $slug = 'riwayat-penugasan-saya';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.kader.pages.riwayat-penugasan-saya';

    protected function getViewData(): array
    {
        $context = AccountAuthorization::context(auth('web')->user());
        abort_unless(($context['role'] ?? null) === 'kader', 403);
        $kader = Kader::findOrFail($context['kader_id']);

        return [
            'tpk' => KeanggotaanTpk::query()->where('kader_id', $kader->getKey())->with('tim.desa')
                ->latest('tanggal_mulai')->latest('id')->simplePaginate(15, pageName: 'tpk'),
            'wilayah' => $kader->penugasanWilayah()->with(['desaKelurahan', 'rw.desaKelurahan'])
                ->latest('tanggal_mulai')->latest('id')->simplePaginate(15, pageName: 'wilayah'),
            'poktan' => $kader->keanggotaanPoktan()->with('kelompokKegiatan')
                ->latest('tanggal_mulai')->latest('id')->simplePaginate(15, pageName: 'poktan'),
        ];
    }
}
