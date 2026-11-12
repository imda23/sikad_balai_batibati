# F0-12 - Zona waktu dan helper tanggal

Tanggal: 12 November 2026. Status: selesai berdasarkan konfirmasi zona dan tes lokal.

## Konfirmasi dan implementasi

Pengguna menjawab: "Ya, gunakan WITA (Asia/Makassar)" untuk K-10/F0-12. Ini baseline pengembangan yang dikonfirmasi, bukan pemenuhan berita acara G0.

config/app.php membaca APP_TIMEZONE dengan default Asia/Makassar. Kedua template environment memakai nilai yang sama; .env/.env.testing aktual tidak ditimpa. Setelah mengubah environment pada deployment yang memakai config cache, bangun ulang cache sesuai prosedur deployment.

App\BalaiDate menerima DateTimeZone secara eksplisit. Pemakaian aplikasi:

```php
$dates = new \App\BalaiDate(new \DateTimeZone(config('app.timezone')));
$today = $dates->today();
$previousDay = $dates->dayBefore('2026-11-12'); // 2026-11-11
```

today dapat menerima instant DateTimeImmutable sebagai sumber waktu terkendali, mengonversi instant ke zona Balai sebelum menghasilkan Y-m-d. dayBefore menghitung satu hari kalender sebelum tanggal H yang diberikan, bukan otomatis kemarin dari waktu sekarang. DATE tidak dikonversi dari UTC. Input wajib tanggal kalender Y-m-d yang valid; timestamp dan tanggal yang dinormalisasi diam-diam ditolak dengan InvalidArgumentException. Helper tidak mengubah input immutable atau timezone global.

## Bukti perintah aktual

- php artisan make:class BalaiDate --no-interaction: berhasil.
- php artisan make:test --phpunit BalaiDateTest --unit --no-interaction: berhasil.
- php artisan make:test --phpunit BalaiTimezoneTest --no-interaction: berhasil.
- Sebelum implementasi, php artisan test --compact tests/Unit/BalaiDateTest.php tests/Feature/BalaiTimezoneTest.php: exit 1, 10 failed (4 assertions). Stub helper belum memiliki today/dayBefore; konfigurasi aktual UTC, expected Asia/Makassar.
- Sesudah implementasi, perintah terarah yang sama: exit 0, 10 passed (12 assertions), 3.99s.
- php vendor/laravel/pint/builds/pint --dirty --format agent: exit 0, fixed format helper dan feature test.
- Setelah Pint, php artisan test --compact: exit 0, 18 passed (43 assertions), 6.17s.
- git diff --check: exit 0.

Kasus unit: UTC 15:59:59 masih hari lama WITA, UTC 16:00:00 masuk hari baru WITA, pergantian tahun, H-1 dari tanggal historis, pergantian tahun dan tahun kabisat; input tanggal tidak valid/nonkanonik/timestamp ditolak. Feature test membuktikan konfigurasi dan timezone PHP Asia/Makassar serta penghitungan helper yang memakai konfigurasi tersebut.

## Batas bukti

Belum mengimplementasikan transaksi/locking pergantian penugasan, validasi tanggal HTTP/Livewire/impor, atau penyimpanan/tampilan timestamp audit. T-37/T-50/T-51 belum lulus end-to-end; helper baru fondasinya. Tidak mengubah timestamp/data lama, database, dependency, PRD atau skema. F0-09 masih menunggu hosting dan F0-11 masih menunggu bukti pengiriman; exit fase F0 belum terpenuhi.

## Bukti hosted setelah push

Commit 81768b51fe1a09bd458c94348a76e162843c5788 berhasil di-push. [Run 43171433103](https://github.com/imda23/sikad_balai_batibati/actions/runs/43171433103) completed/success melalui API terautentikasi. Job Composer audit (131025407745), PHPUnit and assets (131025408019), PHP formatting (131025408047) seluruhnya success. Repository tetap private; tidak ada merge main.
