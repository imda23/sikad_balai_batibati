<?php

namespace App\Filament\Kader\Pages;

use App\AccountAuthorization;
use App\Models\Kader;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected string $view = 'filament.kader.pages.dashboard';

    protected function getViewData(): array
    {
        $context = AccountAuthorization::context(auth('web')->user());
        abort_unless(($context['role'] ?? null) === 'kader', 403);
        $kader = Kader::findOrFail($context['kader_id']);

        return [
            'name' => $kader->nama_lengkap,
            'wilayah' => $kader->penugasanWilayah()->active()->with(['desaKelurahan', 'rw.desaKelurahan'])->first(),
            'poktan' => $kader->keanggotaanPoktan()->active()->with('kelompokKegiatan')->first(),
        ];
    }
}
