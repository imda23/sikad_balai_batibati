<?php

namespace App\Filament\Kader\Pages;

use App\AccountAuthorization;
use App\Models\Kader;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class ProfilSaya extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    protected static ?string $title = 'Profil Saya';

    protected static ?string $slug = 'profil-saya';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.kader.pages.profil-saya';

    protected function getViewData(): array
    {
        $context = AccountAuthorization::context(auth('web')->user());
        abort_unless(($context['role'] ?? null) === 'kader', 403);
        $kader = Kader::with(['provinsiDomisili', 'kabupatenKotaDomisili', 'kecamatanDomisili', 'desaKelurahanDomisili'])
            ->findOrFail($context['kader_id']);

        return ['fields' => [
            'Nama lengkap' => $kader->nama_lengkap,
            'NIK' => substr($kader->nik, 0, 6).'******'.substr($kader->nik, -4),
            'Jenis kelamin' => $kader->jenis_kelamin,
            'Tempat lahir' => $kader->tempat_lahir,
            'Tanggal lahir' => $kader->tanggal_lahir?->locale('id')->translatedFormat('j F Y'),
            'Nomor telepon' => $kader->no_telepon,
            'Provinsi' => $kader->provinsiDomisili?->nama,
            'Kabupaten/Kota' => $kader->kabupatenKotaDomisili?->nama,
            'Kecamatan' => $kader->kecamatanDomisili?->nama,
            'Desa/Kelurahan' => $kader->desaKelurahanDomisili?->nama,
            'RW' => $kader->rw_domisili,
            'RT' => $kader->rt_domisili,
            'Alamat tambahan' => $kader->alamat_lengkap_tambahan,
        ]];
    }
}
