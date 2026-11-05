# Deployment Guide — Managed Hosting

**Versi:** 0.8 | **Status:** prosedur rencana; perintah aktual harus diuji sesuai provider, versi PHP dan izin shell. Hosting/domain dikuasai instansi, developer membantu deployment awal. Laragon hanya untuk development lokal Windows.

## Prasyarat

**Audit database wajib (FR-10):** hosting harus mendukung pembatasan runtime INSERT/SELECT pada audit_logs tanpa UPDATE/DELETE/DDL/kemampuan menonaktifkan pengaman, atau trigger setara yang terbukti menolak perubahan oleh runtime. Pisahkan kredensial migration/restore/pemeliharaan dari aplikasi. Verifikasi sejak F0-09/F1 dan ulangi pada target F8 melalui T-38; bila tidak mendukung, catat blocker untuk keputusan tanpa fallback model-only diam-diam. Retensi minimal dua tahun/prosedur pemeliharaan tetap berlaku; tidak ada fitur hapus audit pada UI.

**Staging F7 (keputusan pengguna 3 November 2026):** sebelum benchmark, jalankan F7-11 untuk staging terpisah pada hosting target. Pisahkan aplikasi, database, kredensial dan storage dari produksi; hanya fixture sintetis K-05. Verifikasi isolasi, HTTPS, login/panel/Livewire, catat runtime/resource/perbedaan konfigurasi. Hosting belum tersedia memblokir benchmark staging; hasil lokal tidak menggantikannya. F8 tetap menyiapkan dan memverifikasi produksi; G0 tetap wajib sebelum data nyata.

1. Instansi menyediakan akun managed hosting, domain, akses berizin dan penanggung jawab perpanjangan/billing (tercatat dalam berita acara, PRD §16.1).
2. **Konfirmasi paket hosting dilakukan di F0 (F0-09)**: PHP sesuai Laravel 13 dan Filament 5 (Filament minimal PHP 8.2 per PRD §14; verifikasi versi aktual), ekstensi PHP, MySQL, Composer/SSH atau deployment workflow, cron, HTTPS, storage writable, backup off-server, hak DB untuk melindungi `audit_logs`.
3. Dependensi Laravel 13/Livewire kompatibel, kebutuhan Tailwind CSS 4.1+; aset Filament/custom theme **dibangun di CI/lokal** dan hasilnya (`public/build`) dideploy, karena hosting sering tidak menyediakan Node.
4. Siapkan `.env` produksi di server saja; jangan commit. Database produksi tidak sama dengan dev/test.
5. Pastikan sumber dataset wilayah telah diverifikasi dan data awal Balai disetujui (gerbang G0 terpenuhi sebelum data nyata).
6. Tetapkan konfigurasi: `APP_TIMEZONE` sesuai zona Balai (K-10), `BALAI_KECAMATAN_KODE`, `KADER_PANEL_ENABLED` sesuai keputusan K-08.

## Langkah rilis awal (template, bukan skrip universal)
1. Backup/snapshot jika server berisi data; catat versi rilis dan jadwal maintenance.
2. Deploy commit/tag yang sudah diuji; jalankan `composer install --no-dev --optimize-autoloader` pada lingkungan sesuai (atau deploy `vendor/` dari CI bila tidak ada Composer di server).
3. Atur `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://...`, kredensial DB dan key aplikasi. `APP_KEY` harus dibuat dan disimpan aman; **jangan regenerate key produksi yang sudah digunakan**. Simpan juga kunci HMAC audit dengan aman.
4. Pastikan document root menunjuk folder `public/`, bukan root repository. Atur permission storage dan cache sesuai panduan vendor.
5. Jalankan migrasi **setelah backup dan pemeriksaan**: `php artisan migrate --force`.
6. Jalankan import referensi wilayah hanya via command teknis tervalidasi, bukan tombol UI. Provision Admin awal via prosedur terkontrol tanpa password default publik.
7. **Impor data awal** (K-09, `import_data_awal.md`) hanya setelah G0: dry-run, tinjau laporan bersama Balai, lalu commit.
8. Jalankan cache konfigurasi/rute/view jika kompatibel: `php artisan optimize`.
9. Jadwalkan Laravel scheduler sesuai dukungan provider (umumnya cron memanggil `php artisan schedule:run` tiap menit); verifikasi backup harian dan offsite upload.
10. Aktifkan HTTPS dan redirect; periksa header keamanan; uji login **kedua panel** (`/admin`, `/kader` bila aktif); bila flag mati wajib buktikan akses /kader dan role Kader ditolak termasuk sesi lama/Livewire; periksa CRUD terbatas, hak akses, state Livewire, log, backup, pemantauan uptime dan pelacak error.
11. Catat berita acara deployment, versi, operator, lokasi dokumentasi dan prosedur rollback.

## Rollback
Jangan menjalankan `migrate:fresh` atau `db:wipe` pada produksi. Jika rilis gagal, hentikan perubahan, pulihkan kode versi sebelumnya dan evaluasi kompatibilitas migrasi. Restore DB hanya melalui prosedur recovery yang disetujui dan backup terverifikasi.

## Pemisahan Laragon dan hosting
Laragon hanya untuk **development lokal Windows**, bukan target hosting produksi. Proses rilis menggunakan kode dari repositori privat, environment produksi baru, migration terkontrol setelah backup, konfigurasi HTTPS/cron, dan restore drill. Jangan menyalin `.env` lokal, berkas CSV impor atau dump data asli ke Git. Pastikan kredensial produksi dan tagihan domain/hosting dikelola penanggung jawab instansi; developer yang menerima delegasi pengerjaan boleh membantu setup dan serah terima.

## Serah terima
Berikan kontrol hosting/domain dan pengelolaan billing kepada instansi, dokumentasi instalasi, pemulihan, runbook pemeliharaan (pembaruan keamanan, rotasi kredensial, penambahan Admin) dan penanggung jawab teknis eksternal yang tercatat. Jangan menaruh password dalam dokumen Markdown.

## TBD sebelum go-live
Provider/domain, prosedur deploy vendor, mekanisme penyimpanan offsite, retensi log backup, kanal serah kredensial, dan nama penanggung jawab instansi.

Penerimaan Kader bersyarat keputusan tertulis K-08 pada DG-1. Fondasi F0/F1 tidak menutup keputusan tersebut; semua langkah masih belum dijalankan.
