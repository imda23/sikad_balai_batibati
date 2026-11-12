# F0-08 - Smoke test route panel dan build aset

Tanggal: 12 November 2026. Branch: fase/F0-08-smoke.
Status: selesai berdasarkan pemeriksaan lokal berikut; fase F0 belum selesai.

## Cakupan dan acceptance criteria

Menggunakan tes PHPUnit yang sudah ada, tanpa menambah tes duplikat, mengubah PHP/dependency, menjalankan migration, membuat akun, atau memakai data pribadi. Flag aktif diuji melalui bootstrap aplikasi testing, bukan mengubah .env development. Tidak membutuhkan server tambahan.

PanelFoundationTest memverifikasi:
- Flag mati: /admin/login 200, /admin redirect ke login Admin; /kader/login dan /kader 404, registry Kader tidak ada.
- Flag aktif: /admin/login dan /kader/login 200; /admin dan /kader redirect ke login panel masing-masing; registry berisi dua panel.
- Namespace discovery terpisah; Kader tidak memuat Resources.

## Output aktual tes

```powershell
php artisan test --compact tests/Feature/PanelFoundationTest.php
```

Exit code: 0. ANSI terminal dihapus dari salinan output:

```text
...

  Tests:    3 passed (21 assertions)
  Duration: 9.79s
```

## Output aktual build

```powershell
npm.cmd run build
```

Exit code: 0. Menggunakan dependency/lockfile yang sudah terpasang:

```text
> build
> vite build

vite v7.3.7 building client environment for production...
transforming...
✓ 61 modules transformed.
rendering chunks...
computing gzip size...
public/build/manifest.json             0.33 kB │ gzip:  0.17 kB
public/build/assets/app-_46wNvfy.css  39.14 kB │ gzip:  9.50 kB
public/build/assets/app-Buj5iI_6.js   59.10 kB │ gzip: 22.24 kB
✓ built in 4.71s
```

Hasil build berada di public/build dan diabaikan Git. Tidak mengubah execution policy PowerShell. Tidak ada PHP yang diedit sehingga Pint tidak diperlukan untuk perubahan dokumentasi ini.

## Batas bukti

Ini smoke test request melalui kernel Laravel dan build Vite. Tidak mengklaim pengujian browser visual, eksekusi JavaScript/Livewire di browser, HMR, atau kelulusan keamanan role/status/username/IDOR/throttle/forced password change F1. Bukti HTTP server/aset terpisah sebelumnya berada di F0-06-assets.md. G0 dan K-08 tetap terbuka.
