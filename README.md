# Sistem Informasi Balai Penyuluhan KB Kecamatan

**Versi dokumen:** 0.8 | **Status:** scaffold Laravel dan Filament tersedia; verifikasi F0 diulang dari F0-01 sesuai keputusan pengguna 12 November 2026. Belum siap produksi.

## Ringkasan
Aplikasi internal satu Balai, dua role (Admin/Kader), mengelola wilayah, PLKB, Kader, penugasan, kelompok BKB/BKR/BKL/UPPKA/PIK-R, Dallap Register read-only, dashboard dan audit. Bukan integrasi SIGA nasional.

## Stack
Laravel 13 + Filament 5 (Livewire, Tailwind CSS 4) dengan **dua panel** `/admin` dan `/kader`, MySQL, Laragon Windows; produksi managed hosting instansi. Cakupan panel Kader pada MVP adalah keputusan terbuka (K-08).

## Dokumentasi
- `docs/PRD.md`: kebutuhan, keputusan K-01..K-11, fase, tata kelola dan privasi.
- `docs/schema_database.md`: ERD, kamus data dan constraint.
- `docs/architecture.md`: modul, lapisan, transaksi, topologi.
- `docs/design_system.md`: UI dan komponen.
- `docs/security.md`: akses, perlindungan data, privasi.
- `docs/testing.md`: test plan dan UAT.
- `docs/performance.md`: pengukuran dan optimasi.
- `docs/deployment_guide.md`: deploy managed hosting.
- `docs/admin_user_guide.md`: penggunaan Admin.
- `docs/backup_recovery.md`: backup dan restore.
- `docs/tasks.md`: backlog implementasi per fase dan bukti progres.
- `docs/import_data_awal.md`: rencana dan template impor data awal.
- `docs/persetujuan_balai_template.md`: berita acara persetujuan dan penanggung jawab.
- `docs/pertanyaan_balai.md`: pertanyaan satu halaman untuk Balai.
- `docs/CHANGELOG.md`: versi dokumen, keputusan, keputusan terbuka.
- `AGENTS.md`: instruksi untuk AI coding agent.

## Kondisi proyek saat ini

Pemeriksaan berkas pada 12 November 2026 menemukan scaffold Laravel (`app`, `bootstrap`, `config`, `database`, `resources`, `routes`, `artisan`), manifest/lockfile Composer dan npm, direktori `vendor`/`node_modules`, `phpunit.xml`, serta tes contoh Unit/Feature. Provider Admin tersedia di `app/Providers/Filament/AdminPanelProvider.php` dengan path `/admin` dan discovery bawaan `App\Filament`; provider Kader dan `config/balai.php` belum tersedia. Pemisahan discovery dan fondasi dua panel tetap tugas F0-05.

Versi berikut dibaca dari `composer.lock`, bukan hasil verifikasi runtime atau kompatibilitas ulang:

| Paket | Versi terkunci |
|---|---|
| Laravel | v13.39.0 |
| Filament | v5.11.1 |
| Livewire | v4.4.8 |
| PHPUnit | 12.5.43 |
| Laravel Pint | v1.32.1 |

Frontend memiliki `package-lock.json`; manifest memakai Tailwind CSS 4 dan Vite 7. Versi CLI PHP/Composer/Node/npm/MySQL, kecocokan paket terpasang terhadap lockfile, koneksi MySQL, build, dan tes akan diverifikasi ulang pada F0. Keberadaan direktori dependency tidak membuktikan instalasi sehat.

## Memulai dan perintah yang tersedia

Mulai ulang pemeriksaan melalui `docs/tasks.md` F0-01. Pertahankan scaffold yang ada; tidak perlu menghapus atau membuat ulang aplikasi. Status selesai F0-01 lama ditarik karena berkas bukti yang dirujuk tidak tersedia. Seluruh checklist F0 menunggu bukti baru sesuai cakupannya.

Perintah berikut berasal dari manifest dan AGENTS.md; belum dijalankan dalam penyelarasan dokumentasi ini:

| Keperluan | Perintah | Sumber / batas verifikasi |
|---|---|---|
| Dependency PHP | `composer install` | Gunakan lockfile setelah CLI dan environment diverifikasi |
| Dependency frontend | `npm ci` | Menggunakan package-lock.json; belum diuji ulang |
| Development | `composer run dev` | Skrip menjalankan server, queue listener, Pail dan Vite |
| Frontend development | `npm run dev` | Skrip `vite` pada package.json |
| Build frontend | `npm run build` | Skrip `vite build`; belum diuji ulang |
| Tes melalui skrip | `composer test` | Membersihkan cache konfigurasi lalu menjalankan `php artisan test` |
| Tes terarah | `php artisan test --compact tests/Feature/ExampleTest.php` | PHPUnit; pilih berkas/filter sesuai perubahan |
| Runner langsung | `vendor/bin/phpunit` | Runner PHPUnit sesuai AGENTS.md |
| Format PHP | `vendor/bin/pint --dirty --format agent` | Wajib setelah perubahan PHP; dukungan opsi diverifikasi pada F0 |

Acuan tes adalah **PHPUnit**, mengikuti AGENTS.md. `phpunit.xml` saat ini masih memakai SQLite in-memory; database testing MySQL terpisah harus disiapkan pada F0-04/F0-07 untuk pengujian constraint/konkurensi. Tes contoh bukan bukti penerimaan fitur MVP. Workflow CI belum tersedia pada folder `.github` saat pemeriksaan ini.

Skrip `composer run setup` tersedia, tetapi mencakup pembuatan key, migration dan build. Tinjau environment serta target database sebelum menjalankannya. Siapkan `.env` dari `.env.example` hanya bila belum ada; jangan menimpa konfigurasi atau mengganti key yang sudah dipakai. Perintah migration/seeder proyek dan bukti lint/test/build dilengkapi setelah diverifikasi pada F0/F1.

## Keamanan
Repository wajib private (pengaturan remote belum diverifikasi ulang); jangan commit `.env`, password, data Kader/PLKB asli, backup, atau berkas CSV impor. **Data pribadi nyata baru boleh dimasukkan setelah gerbang G0** (berita acara persetujuan Balai, PRD §16.1). Baseline teknis dipilih oleh pengembang yang menerima delegasi; informasi operasional dan UAT tetap perlu konfirmasi Balai.

## Lingkungan lokal (Laragon Windows)

- Instal Laragon beserta PHP, Composer, Node, dan **MySQL** yang kompatibel; jangan mengganti database ke MariaDB tanpa revisi keputusan arsitektur.
- Clone repositori privat ke folder proyek Laragon; siapkan `.env` dari `.env.example` dan kredensial DB lokal.
- Scaffold sudah tersedia; verifikasi CLI, dependency dan database terlebih dahulu. Sebelum memfinalkan migration inti pada F1-01/F1-02, periksa dataset wilayah dan catat keputusan tipe/collation FK. Migration membuat tabel sebelum impor referensi melalui importer F2 yang tersedia dan diuji. Gunakan PHPUnit sesuai acuan di atas. Urutan ini adalah rencana, bukan bukti eksekusi; gunakan data sintetis.
- Set zona waktu aplikasi sesuai zona Balai (K-10) dan kode kecamatan operasional di konfigurasi.
- Gunakan terminal Laragon atau terminal dengan PATH yang tepat; URL lokal bergantung konfigurasi Laragon.
- Delegasi pengerjaan tidak memindahkan kepemilikan domain, hosting atau data dari Balai ke developer.

## Arsitektur dua panel Filament
- `/admin` untuk role Admin: seluruh modul pengelolaan dan laporan baca-saja yang disetujui.
- `/kader` untuk role Kader: dashboard pribadi, profil, dan riwayat sendiri (baca-saja; hanya ubah password). Dapat dimatikan lewat `KADER_PANEL_ENABLED` bila K-08 memilih Opsi B.
- Laravel dan Filament sudah tercantum dalam lockfile; verifikasi instalasi yang ada sebelum mengubah dependency. Lengkapi provider Kader, feature flag dan discovery terpisah pada F0-05; provider Admin saat ini masih memakai discovery bawaan. Periksa persyaratan PHP, Livewire, Tailwind dan hosting.
- Tidak ada AdminLTE dan tidak ada pemisahan database untuk kedua panel.

## Urutan vibe coding (baseline v0.8)
Mulai dari `docs/PRD.md` §15 dan `docs/tasks.md` F0. Kerjakan tugas kecil berurutan, tulis tes negatif lebih dulu untuk area kritis, jalankan tests, dokumentasikan bukti dan tandai checklist sesudah lulus. Jangan memasukkan data pribadi nyata saat prototipe. Demo ke Balai pada DG-1..DG-4 untuk memvalidasi aturan baseline.
