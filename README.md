# Sistem Informasi Balai Penyuluhan KB Kecamatan

Status terkini (14 November 2026): **F1-12 pemulihan Admin darurat selesai**; CI penuh 679 passed/6199 assertions dan seluruh job success. Hosting F0-09 serta permintaan bukti kelembagaan F0-11 tetap terbuka; G0 belum ditutup.

**Versi dokumen:** 0.8 | **Status:** fondasi Laravel/Filament dan keamanan sampai task F1-12 tersedia untuk prototipe sintetis; belum siap produksi. Status/bukti per task mengikuti docs/tasks.md.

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

Fondasi dua panel tersedia: Admin di /admin dan Kader di /kader ketika KADER_PANEL_ENABLED aktif, dengan discovery terpisah. Fondasi keamanan mencakup policy backend, username, provisioning Admin awal, forced password change, sesi/idle/logout, throttle K-01 serta Audit Service sinkron dengan redaksi dan perlindungan histori database. Cakupan fitur Kader tetap mengikuti K-08. Bukti terbaru terdapat pada [F1-10](docs/evidence/F1-10-audit-service.md) dan [checklist tugas](docs/tasks.md); halaman Audit Log dan modul domain berikutnya tetap tugas terkait.

Versi aktif mengacu pada composer.lock/paket terpasang. Laravel 13.40.0 diverifikasi setelah perbaikan keamanan F1-10; paket lain tidak berubah pada pembaruan tersebut. [Inventaris F0-02](docs/evidence/F0-02-stack.md) merupakan bukti historis, sedangkan [ledger F1-10](docs/evidence/F1-10-audit-service.md) memuat verifikasi terbaru. Kecocokan hosting dan seluruh fitur MVP tetap mengikuti task/gerbang masing-masing:

| Paket | Versi terkunci |
|---|---|
| Laravel | v13.40.0 |
| Filament | v5.11.1 |
| Livewire | v4.4.8 |
| PHPUnit | 12.5.43 |
| Laravel Pint | v1.32.1 |

Frontend cocok dengan package-lock.json: Tailwind/@tailwindcss/vite 4.3.4, Vite 7.3.7 dan laravel-vite-plugin 2.1.0. Node 26.3.0 memenuhi engines Vite/plugin. Inventaris ulang F0-01 membuktikan PHP 8.5.11 Laragon, Composer 2.11.1 memakai PHP Laragon, Node v26.3.0/npm 11.16.0 Windows serta binary MySQL 8.0.30 Laragon dan proses mysqld. Lihat [bukti perintah aktual](docs/evidence/F0-01-environment.md). F0-02 membuktikan 148 paket Composer cocok versi lockfile dan tes contoh unit runner menghasilkan OK (1 test, 1 assertion). F0-04 membuktikan koneksi MySQL development/testing terpisah. Setelah fondasi panel F0-05, suite menghasilkan 6 tes/29 assertion. F0-06 membuktikan build statis dan HTTP dua login beserta aset lokal. Browser/interaksi dan tes fitur domain tetap menunggu tugas terkait. Keberadaan direktori dependency tidak membuktikan instalasi sehat.

## Memulai dan perintah yang tersedia

Task terkini F1-12 selesai pada branch fase/F1-12-admin-recovery; hasil pengujian dan batas tersedia pada [ledger F1-12](docs/evidence/F1-12-admin-recovery.md). Riwayat hasil F0/F1 sebelumnya tetap tersedia pada bagian bukti masing-masing. Hosting dan persetujuan kelembagaan/data nyata belum ditutup. Pada Windows gunakan npm.cmd saat npm.ps1 diblokir; operasi Git host dipakai bila sandbox menolak ownership, dengan konfigurasi safe.directory tetap milik pengguna. Origin repository tetap privat sesuai verifikasi F0-03.

Perintah berikut berasal dari manifest dan AGENTS.md; status eksekusinya dicatat pada bukti F0 terkait. F0-05 menjalankan suite fondasi/formatter; F0-06 membuktikan build statis dan server HTTP. Status tiap perintah dibedakan di bawah:

| Keperluan | Perintah | Sumber / batas verifikasi |
|---|---|---|
| Dependency PHP | `composer install` | Gunakan lockfile setelah CLI dan environment diverifikasi |
| Dependency frontend | `npm ci` | Menggunakan package-lock.json; belum diuji ulang |
| Development gabungan | `composer run dev` | Terdaftar untuk server/queue/Pail/Vite; rangkaian belum diuji |
| Frontend HMR | `npm.cmd run dev` | Skrip vite; HMR belum diuji |
| Build frontend (Windows) | `npm.cmd run build` | F0-06: exit 0, 61 modul, manifest + CSS/JS di public/build |
| Server uji lokal | `php artisan serve --env=testing --host=127.0.0.1 --port=8001 --tries=1 --no-reload --no-interaction` | F0-06: server berjalan; dua login HTTP 200 saat flag Kader aktif |
| Tes melalui skrip | `composer test` | Membersihkan cache konfigurasi lalu menjalankan `php artisan test` |
| Tes terarah | `php artisan test --compact tests/Feature/DatabaseConnectionTest.php` | F0-04: 1 passed, 6 assertions |
| Suite saat ini | `php artisan test --compact` | F1-12 CI: 679 passed, 6199 assertions, exit 0 pada Laravel 13.40.0 |
| Runner langsung (Windows) | `php vendor/phpunit/phpunit/phpunit` | PHPUnit; runner vendor/bin/phpunit tersedia sesuai AGENTS.md |
| Gate format CI (Windows) | `php vendor/laravel/pint/builds/pint --repair --format agent` | F0-07: passed, exit 0; perbaikan format akan menghasilkan exit 1 |
| Audit dependency | `composer audit --locked --no-interaction --format=json` | F1-10: advisories/abandoned/filter/cooldown kosong, exit 0 |
| Format PHP (Windows) | `php vendor/bin/pint --dirty --format agent` | F1-10: exit 0; source/test diformat dan tes terkait diulang |

Acuan tes adalah **PHPUnit**, mengikuti AGENTS.md. Development memakai db_sikad_balai dan testing memakai db_sikad_balai_testing pada MySQL 8.0.30 lokal. .env development dipertahankan; .env.testing menyimpan kredensial lokal dan key testing tersendiri, diabaikan Git. phpunit.xml menetapkan APP_ENV/DB_CONNECTION/DB_DATABASE/DB_URL melalui server variables; ini mencegah nilai proses yang diwarisi mengalahkan target Laravel testing.

Untuk checkout baru, salin .env.testing.example ke .env.testing hanya bila belum ada, isi kredensial MySQL lokal, siapkan database testing terpisah dengan nama db_sikad_balai_testing dan buat key testing dengan `php artisan key:generate --env=testing --no-interaction`. Perintah key:generate diverifikasi melalui --help; pada sesi ini key testing dibuat langsung tanpa menampilkan nilainya. Jangan memakai key atau database produksi. Setelah perubahan konfigurasi yang pernah di-cache, jalankan `php artisan config:clear --no-interaction` sebelum tes.

[Bukti F0-04](docs/evidence/F0-04-mysql.md) mencatat kegagalan awal SQLite, perbaikan prioritas environment dan hasil suite. Pada akhir F0-04 database testing masih kosong; kelompok F1-02 kini menjalankan migration referensi di database testing dan fixture sintetis melalui tes. Uji domain/konkurensi tetap tugas terkait. Default database collation lokal bukan keputusan FK dataset wilayah F1. Tes contoh dan koneksi bukan bukti penerimaan fitur MVP. Kegagalan awal CI F0-07 merupakan riwayat yang sudah ditutup; CI F1-10 terbaru meluluskan seluruh job sebagaimana ledger terkait.

## Menjalankan hasil build di Laragon Windows

Jalur yang terverifikasi pada F0-06 menggunakan build statis, tanpa Vite HMR:

```powershell
npm.cmd run build
$env:KADER_PANEL_ENABLED = 'true'
php artisan serve --env=testing --host=127.0.0.1 --port=8001 --tries=1 --no-reload --no-interaction
```

Gunakan terminal terpisah dengan PHP Laragon pada PATH dan .env.testing yang sudah disiapkan. Dua halaman login tersedia pada path /admin/login dan /kader/login di alamat loopback/port yang dicetak server. Environment testing dipakai untuk pemeriksaan sintetis; tidak membuat akun atau memasukkan data nyata. Hentikan dengan Ctrl+C dan tutup terminal uji agar flag proses tidak terbawa ke pekerjaan lain. Pada F0-06 server sudah dihentikan setelah pengujian.

[Bukti F0-06](docs/evidence/F0-06-assets.md): / dan dua login merespons 200, semua 12 CSS/JS lokal yang dirujuk serta 7 font lokal dapat diambil. public/hot tidak ada dan manifest menunjuk bundle build yang tersedia. Hasil build public/build serta published assets Filament diabaikan Git; deployment nanti tetap memerlukan build/publikasi sesuai paket dan hosting. Tidak ada perubahan source atau dependency untuk membuat build ini berhasil. Tampilan visual, eksekusi JavaScript/Livewire, HMR dan rangkaian composer run dev belum dinyatakan teruji.

Skrip `composer run setup` tersedia, tetapi mencakup pembuatan key, migration dan build. Tinjau environment serta target database sebelum menjalankannya. Siapkan `.env` dari `.env.example` hanya bila belum ada; jangan menimpa konfigurasi atau mengganti key yang sudah dipakai. Perintah migration/seeder proyek dan bukti lint/test/build dilengkapi setelah diverifikasi pada F0/F1.

## CI dan pembaruan dependensi

.github/workflows/ci.yml menyiapkan tiga job independen: format PHP, PHPUnit/build assets dengan MySQL 8.0.30 sementara, dan validasi/audit Composer. Runner Ubuntu 24.04, PHP 8.5/Composer 2.11.1, Node 26; instalasi memakai lockfile. Actions dipin commit SHA, token hanya contents:read dan checkout tidak mempertahankan credential. Service MySQL memakai database db_sikad_balai_testing tanpa credential produksi; key aplikasi dibuat sementara pada runner.

Pemeriksaan lokal F0-07: Pint --repair passed, composer validate valid, composer audit tidak menemukan advisory/abandoned, dan PHPUnit 6 passed/29 assertions. YAML berhasil diparse dan direview. **Hasil GitHub berbeda dari lokal**: [run pertama](https://github.com/imda23/sikad_balai_batibati/actions/runs/43147099320) pada ddef531 berhasil untuk formatter/audit, tetapi gagal pada langkah Run PHPUnit. F0-07 tetap pending; log pengguna sudah diterima dan perbaikan baseline flag PHPUnit terverifikasi lokal; akses remote dan run CI setelah perbaikan masih perlu dikonfirmasi. [Bukti F0-07](docs/evidence/F0-07-ci.md).

.github/dependabot.yml mengatur pemeriksaan mingguan Composer, npm dan GitHub Actions. Konfigurasi harus tersedia di default branch agar dapat aktif; pembaruan diajukan sebagai PR yang direview, tanpa auto-merge. Tidak ada dependency/lockfile yang diubah pada tugas ini.

## Keamanan
Repository private terverifikasi melalui GitHub API pada 12 November 2026; jangan commit `.env`, password, data Kader/PLKB asli, backup, atau berkas CSV impor. **Data pribadi nyata baru boleh dimasukkan setelah gerbang G0** (berita acara persetujuan Balai, PRD §16.1). Baseline teknis dipilih oleh pengembang yang menerima delegasi; informasi operasional dan UAT tetap perlu konfirmasi Balai.

Aturan .gitignore melindungi variasi .env lokal, credential/key, CSV/TSV/spreadsheet sumber impor, dump dan backup/archive. Template .env.example/.env.*.example tetap dapat dilacak dan wajib hanya memuat placeholder. Ignore tidak menghapus file yang sudah tracked; pemeriksaan nama tracked pada F0-03 bukan pemindaian isi/histori.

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
- Provider dan discovery terpisah sudah tersedia pada F0-05. Untuk kerangka Kader sintetis, set KADER_PANEL_ENABLED=true pada environment lokal; default template false. Bila config/route pernah di-cache, bersihkan dan bangun ulang cache setelah perubahan flag. Ketika flag mati, registry/rute Kader tidak dibentuk. Ini belum pemeriksaan role/status canAccessPanel atau penolakan sesi pengguna F1.
- Tidak ada AdminLTE dan tidak ada pemisahan database untuk kedua panel. Login masih bawaan Filament; username, role/status, Policies, throttle, forced change dan remember-me akan dikerjakan pada F1 setelah checkpoint manusia. Jangan memakai fondasi ini untuk akun/data nyata atau menganggap guest-route smoke test sebagai bukti akses silang/IDOR. Flag default false tidak berarti Balai menunda K-08.

## Urutan vibe coding (baseline v0.8)
Mulai dari `docs/PRD.md` §15 dan `docs/tasks.md` F0. Kerjakan tugas kecil berurutan, tulis tes negatif lebih dulu untuk area kritis, jalankan tests, dokumentasikan bukti dan tandai checklist sesudah lulus. Jangan memasukkan data pribadi nyata saat prototipe. Demo ke Balai pada DG-1..DG-4 untuk memvalidasi aturan baseline.

## Pembaruan verifikasi F0-07

[Run terbaru](https://github.com/imda23/sikad_balai_batibati/actions/runs/43166518872) pada a18748a completed/success: PHP formatting, PHPUnit and assets, Composer audit semuanya success. Perbaikan baseline KADER_PANEL_ENABLED di phpunit.xml telah melalui reproduksi red/green dan suite lokal 6 passed/29 assertions. Akses GitHub sudah kembali berfungsi, commit fix berhasil di-push. Ini menggantikan status pending diagnosis/run pada catatan sebelumnya. F0-07 selesai; fase F0 keseluruhan belum selesai. Dependabot menunggu konfigurasi di default branch; tidak ada merge main.

## Smoke test F0-08

Pada 12 November 2026, `php artisan test --compact tests/Feature/PanelFoundationTest.php` menghasilkan 3 passed/21 assertions: dua login saat flag aktif, redirect dashboard tamu, flag mati dan discovery terpisah. `npm.cmd run build` exit 0, 61 modul. [Output aktual dan batas bukti](docs/evidence/F0-08-smoke.md). F0-08 selesai; F0-09 sampai F0-12 belum selesai.

## Wilayah operasional F0-10

Pengguna mengonfirmasi seluruh 14 desa Kecamatan Bati-Bati, Kabupaten Tanah Laut, Kalimantan Selatan. BALAI_KECAMATAN_KODE=63.01.05 tersedia pada template environment dan default config/balai.php; gunakan config('balai.kecamatan_kode') dalam aplikasi. [Daftar dan bukti](docs/evidence/F0-10-wilayah.md). Suite setelah perubahan: 8 passed/31 assertions. F0-09 tetap menunggu pemilihan hosting; F0-11/F0-12 belum selesai. Daftar wilayah belum diimpor dan versi dataset tetap diperiksa pada F1-01.

## Zona waktu F0-12

WITA/Asia/Makassar dikonfirmasi pengguna. APP_TIMEZONE dibaca config/app.php dengan default Asia/Makassar. Gunakan App\BalaiDate dengan DateTimeZone dari config('app.timezone') untuk today() dan dayBefore(tanggal H). [Contoh dan hasil tes](docs/evidence/F0-12-timezone.md). Suite setelah Pint: 18 passed/43 assertions. F0-09 masih menunggu hosting, F0-11 masih menunggu bukti permintaan; fase F0 belum selesai.

## Review pra-migration F1-01

[Peta 14 tabel dan kandidat dataset](docs/evidence/F1-01-schema-review.md) tersedia untuk ditinjau. Perbedaan metadata versi README/SQL sumber dicatat, belum diputuskan; pilihan fisik FK masih rancangan dan belum diuji enforcement. F1-01 belum selesai, F1-02 belum dimulai. Tidak ada migration, impor atau implementasi keamanan pada tahap review.

## Pembaruan F1-01

Pengguna menyetujui snapshot wilayah c2eff088 khusus prototipe dengan perbedaan metadata versi tercatat. Review/peta migration dan keputusan PK/FK VARCHAR(20)/ascii/ascii_bin selesai. Probe kompatibilitas MySQL 8.0.30 lulus 9 tes/60 assertions; suite setelah Pint 27 passed/103 assertions. [Bukti](docs/evidence/F1-01-schema-review.md). Status ini menggantikan status awal F1-01 pending di atas. Migration inti F1-02 belum dimulai; constraint aplikasi/keamanan tetap membutuhkan tes dan checkpoint terkait.

## F1-02 parsial: empat tabel referensi

Migration, model ber-key string, factory dan relasi provinsi sampai desa/kelurahan tersedia. Semua kode PK/FK VARCHAR(20)/ascii_bin, nama utf8mb4_unicode_ci, InnoDB. Model tidak memfilter referensi nasional ke kecamatan operasional. WilayahSintetisSeeder hanya local/testing dan tidak dipanggil seeder default; bukan importer nasional. Tes terarah 20 passed/168 assertions; suite setelah Pint 47 passed/271 assertions. [Bukti dan batas](docs/evidence/F1-02-wilayah-reference.md). LazilyRefreshDatabase mereset hanya DB testing setelah guard; jangan mengarahkannya ke database lain. Development belum dimigrasikan, dataset belum diimpor, F1-02 keseluruhan belum selesai.

## F1-02: progres menuju seluruh skema inti

Selain empat tabel referensi, delapan model/migration/factory domain dan fixture seeder lokal/testing sudah tersedia. CoreDomainSchemaTest: 51 passed/323 assertions. Suite penuh terakhir: 98 passed, 6 failed/618 assertions (exit 1); enam tes red merupakan [checkpoint users/audit yang menunggu review manusia](docs/evidence/F1-02-core-checkpoint.md). [Bukti lengkap](docs/evidence/F1-02-core-progress.md). F1-02 belum selesai/checkbox belum dicentang. users dan audit belum diimplementasikan; tidak ada akun/data nyata, impor nasional atau deployment.

## F1-02 selesai: checkpoint akhir disetujui

Seluruh 14 struktur inti dan relasi kini tersedia, termasuk penyesuaian users serta model audit append-only pada jalur instance. Seeder default tidak membuat akun; fixture lokal/testing terpisah. Koneksi MySQL memakai DB_TIMEZONE=+08:00 bersama APP_TIMEZONE=Asia/Makassar; ubah keduanya secara konsisten dan bangun ulang cache saat deployment bila konfigurasi berubah. Suite setelah Pint **132 passed/843 assertions**. [Hasil aktual](docs/evidence/F1-02-final-review.md). Pengguna menyetujui hasil aktual pada 12 November 2026 melalui jawaban "Ya saya setujui"; kedua checkpoint manusia terpenuhi dan checkbox F1-02 dicentang. Status ini menggantikan catatan progres parsial sebelumnya. Tidak ada akun/data nyata atau impor nasional; otorisasi/login/SQL audit hardening tetap task berikutnya.

## F1-03: checkpoint rancangan identitas

[Rancangan r1 dan tes negatif](docs/evidence/F1-03-identifier-checkpoint.md) tersedia. Setelah Pint tes terarah: 20 failed, 4 passed/98 assertions pada MySQL testing sintetis; constraint format tambahan belum diimplementasikan. F1-03 menunggu review rancangan sebelum implementasi identitas akun sesuai AGENTS.md. F1-02 tetap selesai.

## F1-03 selesai: checkpoint akhir disetujui

Constraint format identifier dan validator backend bersama tersedia setelah persetujuan r1. Username dinormalisasi bersama, NIP/FK opsional kosong menjadi NULL, update parsial menjaga field lama. Suite setelah Pint **213 passed/1146 assertions**. [Hasil aktual, temuan dan batas](docs/evidence/F1-03-final-review.md). Status ini menggantikan catatan red/pending implementasi sebelumnya; checkpoint akhir disetujui pengguna pada 13 November 2026 melalui jawaban "saya setujui F1-03" dan checkbox F1-03 dicentang. Belum menjalankan migration development atau membuka alur akun/Resource baru.

CI implementasi F1-03 cd3764e: [run 43222322667](https://github.com/imda23/sikad_balai_batibati/actions/runs/43222322667) seluruh job success. Hasil telah disetujui pengguna untuk Done pada 13 November 2026.

## F1-04: checkpoint akses dua panel

[Rancangan r1 dan tes negatif](docs/evidence/F1-04-panel-access-checkpoint.md) tersedia. User belum menerapkan kontrak FilamentUser: fallback local membolehkan akses silang/akun nonaktif, sementara testing menolak semua akun. Tes awal 11 failed, 8 passed/89 assertions membuktikan kondisi ini, termasuk request Livewire setelah nonaktif. F1-04 menunggu review rancangan sebelum implementasi otorisasi; belum dicentang.

## F1-04 selesai: checkpoint akhir disetujui

User kini memeriksa role/status/identitas akun dari DB terkini melalui canAccessPanel. Akses silang/nonaktif/flag mati ditolak pada HTTP dan Livewire; akun sah tetap diterima. Guard web bersama dan pemeriksaan persistent dipertahankan. Suite setelah Pint **254 passed/1401 assertions**. [Hasil aktual dan batas](docs/evidence/F1-04-final-review.md). Status ini menggantikan catatan red sebelum implementasi; checkpoint akhir disetujui pengguna pada 13 November 2026 melalui jawaban "lanjut" atas pertanyaan persetujuan hasil dan checkbox F1-04 dicentang. Policies, forced change dan login username tetap tugas berikutnya.

CI implementasi F1-04 8dce214: [run 43292240727](https://github.com/imda23/sikad_balai_batibati/actions/runs/43292240727) seluruh job success. Hasil disetujui pengguna untuk Done pada 13 November 2026.

## F1-05: checkpoint Policies/Gates

[Rancangan r1 dan bukti negatif](docs/evidence/F1-05-policy-checkpoint.md) tersedia. Tes awal 42 failed, 2 passed/131 assertions membuktikan policy belum terdaftar dan fallback helper Filament dapat mengizinkan operasi tanpa policy. Belum menambah Resource/endpoint bisnis atau mengubah otorisasi; F1-05 menunggu review rancangan sebelum implementasi. F1-04 sudah selesai.

## F1-05 selesai: checkpoint akhir disetujui

Registry 14 model, policies/Gates default-deny dan tiga ownership scopes tersedia. Admin tidak mendapat wildcard mutasi audit/referensi; Kader hanya membaca identitas/riwayat sendiri. Temuan named Gate fallback direproduksi lalu diperbaiki. Suite setelah Pint **346 passed/1818 assertions**. [Hasil aktual dan batas](docs/evidence/F1-05-final-review.md). Status ini menggantikan catatan red sebelum implementasi; checkpoint akhir disetujui pengguna pada 13 November 2026 melalui jawaban "Saya setujui" dan checkbox F1-05 dicentang. Resource/aksi domain berikutnya tetap wajib menghubungkan policy dan scope.

CI implementasi F1-05 9a05697: [run 43303244352](https://github.com/imda23/sikad_balai_batibati/actions/runs/43303244352) seluruh job success. Hasil disetujui pengguna untuk Done pada 13 November 2026.

## F1-06: checkpoint provisioning Admin awal

[Rancangan r1 dan batas bukti tes](docs/evidence/F1-06-initial-admin-checkpoint.md) disetujui pengguna melalui jawaban "setuju" pada 13 November 2026. Command interaktif `balai:provision-admin {username}` dan action tersedia: password acak sekali-serah setelah commit, akun/audit atomik, lock MySQL dengan PDO penulis tetap dan penolakan bila Admin sudah ada. Seeder default tidak membuat akun; UI tetap tidak boleh menambah Admin. [Hasil aktual dan penutupan temuan reconnect](docs/evidence/F1-06-final-review.md) disetujui pengguna melalui jawaban "setuju" pada 13 November 2026; F1-06 selesai dan dicentang. Tidak memprovisikan akun operasional. Enforcement wajib ganti password masih F1-07; aktivasi/serah credential operasional tetap F8-04 setelah prasyarat keamanan terpenuhi.

Verifikasi F1-06: setelah Pint suite penuh **380 passed/2214 assertions**, exit 0. Implementasi 203ba3b: [CI run 43328005984](https://github.com/imda23/sikad_balai_batibati/actions/runs/43328005984) PHP formatting, Composer audit dan PHPUnit and assets semuanya success. Persetujuan hasil akhir hanya dicatat dalam dokumentasi; tidak ada pengujian ulang aplikasi.

## F1-07 selesai: checkpoint akhir disetujui

[Rancangan r1](docs/evidence/F1-07-password-security-checkpoint.md) dan [r1b](docs/evidence/F1-07-password-mutation-checkpoint.md) disetujui pengguna pada 13 November 2026. Form Filament/service password sendiri, forced change, password lama/baru minimal 12/konfirmasi, audit atomik dan locking tersedia. Sesi pelaku dirotasi/persist setelah commit; sesi lain/ID lama ditolak HTTP/Livewire walau cleanup gagal. Setelah Pint suite penuh **505 passed/3542 assertions**, exit 0. [Hasil aktual, penutupan temuan dan batas](docs/evidence/F1-07-final-review.md) disetujui pengguna pada 13 November 2026 melalui "Saya setujui hasil akhir F1-07"; F1-07 selesai dan dicentang. Tidak membuat akun operasional.

CI bagian sesi 5e2eeac: [run 43342081726](https://github.com/imda23/sikad_balai_batibati/actions/runs/43342081726) seluruh job success, diverifikasi melalui API. Tidak mencakup kontrak/tes mutasi yang disiapkan sesudah commit tersebut.

Hash baru memakai Argon2id native PHP/Laravel agar seluruh frasa sandi panjang diperiksa. Bcrypt lama tetap diverifikasi, tetapi automatic rehash login dimatikan untuk mencegah login tertunda menimpa password baru; konversi melalui action password atomik. Work factor ringan pada PHPUnit/worker hanya untuk data sintetis, bukan produksi. Hosting F0-09/F8 perlu memverifikasi Argon2id web/CLI/cron. Tes konkurensi lokal/CI membaca performance_schema MySQL untuk mengamati lock wait; privilege ini bukan kebutuhan akun runtime produksi.

UI login username/idle/remember-me F1-08, throttle F1-09, audit umum F1-10, recovery F1-12 serta fitur Kader pribadi K-08 tetap terpisah. CI implementasi lengkap a8241a0: [run 43376864915](https://github.com/imda23/sikad_balai_batibati/actions/runs/43376864915) PHP formatting, Composer audit dan PHPUnit and assets semuanya success, diverifikasi melalui API. Persetujuan akhir F1-07 telah dicatat; bukti CI ini melengkapi hasil bagian sesi sebelumnya.

## F1-08 selesai: checkpoint akhir disetujui

[Rancangan r1, expected/actual dan batas](docs/evidence/F1-08-login-security-checkpoint.md) disetujui pengguna 13 November 2026 melalui "Saya setujui rancangan r1 F1-08". Login kedua panel kini memakai username dan password dengan spasi bermakna. Field/password pada snapshot dibersihkan; email/reset email dan remember-me tidak tersedia sebagai jalur autentikasi. Guard web tetap session-backed melalui session-only; cookie recaller lama diabaikan dan logout menghapus token lama tanpa menerbitkan pengganti.

Idle backend berakhir tepat >=30 menit sejak aktivitas sah server; baseline hilang/invalid tidak diadopsi. SESSION_LIFETIME lama tidak memperpanjang kebijakan tetap ini; contoh environment diselaraskan ke 30 tanpa mengubah .env lokal. Deployment sesi lama membutuhkan login ulang. Akun nonaktif teramati mencabut payload sesi akun terkait, termasuk saat penghapusan fisik gagal; akun lain tidak terdampak. Perubahan status/audit/revokasi atomik pada service akun tetap wajib F6-05. Throttle K-01 masih F1-09; rateLimit(5) bawaan Filament tetap ada sementara.

[Hasil aktual, temuan tertutup dan batas](docs/evidence/F1-08-final-review.md) disetujui pengguna 13 November 2026 melalui "ya setuju" atas pertanyaan persetujuan hasil akhir F1-08. F1-08 selesai dan dicentang. Hasil red 30 failed/6 passed merupakan riwayat sebelum implementasi.

Verifikasi lokal terakhir F1-08: Pint result passed/exit 0; `php artisan test --compact --no-ansi` **574 passed (4282 assertions)**, exit 0, 260.45s. [CI implementasi 2e4372b](https://github.com/imda23/sikad_balai_batibati/actions/runs/43386753288) completed/success untuk PHP formatting, Composer audit dan PHPUnit and assets, diverifikasi melalui API. [Draft PR #1](https://github.com/imda23/sikad_balai_batibati/pull/1) tersedia; checkpoint akhir manusia disetujui 13 November 2026. Pembaruan bukti CI hanya dokumentasi, tanpa pengujian ulang aplikasi.

## F1-09 selesai: checkpoint akhir disetujui

[Rancangan r1 dan bukti negatif](docs/evidence/F1-09-login-throttle-checkpoint.md) disetujui pengguna 13 November 2026 melalui "saya setujui". Login dua panel kini memakai K-01: 5 gagal per username dan 30 per IP, window/cooldown terpisah 15 menit, normalisasi/kunci bersama, sukses hanya menghapus identitas. Retry selama cooldown tidak memverifikasi kredensial atau memperpanjang expiry. Nilai berasal config/balai.php; cache database MySQL/cache_locks harus writable dan bersama.

Pembatas native authenticate 5 percobaan/IP/60 detik dilewati hanya di private scope K-01; metode lain/MFA tidak dihapus. Pernyataan pembatas sementara pada catatan F1-08 merupakan riwayat sebelum F1-09. State diproteksi dua lock dan transaksi PDO terpin; cache/config/state/lease gagal menolak login secara aman. Hasil red 12 failed/6 passed merupakan riwayat checkpoint sebelum implementasi. [Hasil aktual, review dan batas](docs/evidence/F1-09-final-review.md) disetujui pengguna 13 November 2026 melalui "setuju" atas pertanyaan hasil akhir F1-09. F1-09 selesai dan dicentang.

Verifikasi lokal F1-09 sesudah formatter terakhir: `php artisan test --compact --no-ansi` **614 passed (5551 assertions)**, exit 0, 334.00s. [CI implementasi 50d501a](https://github.com/imda23/sikad_balai_batibati/actions/runs/43395651903) completed/success untuk PHP formatting, Composer audit dan PHPUnit and assets, diverifikasi melalui API. [Draft PR #2](https://github.com/imda23/sikad_balai_batibati/pull/2) tersedia; checkpoint akhir manusia F1-09 disetujui pada 13 November 2026. Pembaruan bukti hanya dokumentasi tanpa tes ulang aplikasi.


## F1-10 - Audit Service

Fondasi audit menggunakan writer sinkron dalam transaksi/PDO domain, aktor dari autentikasi/DB, snapshot tersaring dan histori tanpa update/delete. NIK memakai masker 6 awal + 6 bintang + 4 akhir dan HMAC dengan ID versi; telepon maksimal empat digit akhir, alamat terisi disamarkan, boolean perubahan dihitung sebelum masking. Secret/metadata liar tidak disimpan. Log termasuk event/emergency disaring; detail hasil dan batas tersedia pada [bukti F1-10](docs/evidence/F1-10-audit-service.md).

Sediakan `AUDIT_HMAC_KEY` dan `AUDIT_HMAC_KEY_VERSION` melalui penyimpanan rahasia Balai sebelum mutasi NIK; contoh environment sengaja kosong, tanpa fallback APP_KEY. [Deployment](docs/deployment_guide.md) dan [backup/rotasi](docs/backup_recovery.md) menjelaskan format, grant runtime audit SELECT/INSERT, pemisahan migration/restore dan retensi minimum dua tahun. Pengujian menggunakan MySQL/data sintetis; hosting target dan custody operasional tetap diverifikasi sebelum produksi. Halaman Audit Log read-only tetap F1-14.

Mulai F1-10 task diselesaikan satu per satu tanpa persetujuan manusia tambahan sesuai delegasi pengguna. Red-green, review teknis, formatter dan bukti pengujian tetap wajib; persetujuan kelembagaan/data nyata G0 tidak digantikan.


Bukti CI versi akhir F1-10: `php artisan test --compact` **662 passed (6005 assertions)**, exit 0, 72.81s; [CI SHA 423e69d](https://github.com/imda23/sikad_balai_batibati/actions/runs/43555871985) seluruh job success (formatter, Composer audit, PHPUnit/assets). Laravel dikunci ke **13.40.0** untuk menutup advisori keamanan framework; manifest/constraint dan paket lain tetap. [PR #3](https://github.com/imda23/sikad_balai_batibati/pull/3) memakai base F1-09; merge/deployment mengikuti pekerjaan terkait.


F1-10 selesai dan checkbox dicentang berdasarkan delegasi pengguna serta bukti di atas. Regresi MySQL lokal setelah update framework: **173 passed (2770 assertions)**, exit 0, 261.23s. Pemulihan vendor lokal selesai; artefak recovery/temp dibersihkan. Tidak ada persetujuan manusia tambahan yang diminta atau dikarang.


## F1-12 - Pemulihan Admin darurat

Command `php artisan balai:recover-admin USERNAME_ADMIN` tersedia untuk Admin aktif existing melalui terminal aman dengan rujukan dan konfirmasi pemeriksaan persetujuan tertulis offline Pimpinan Balai. Password sementara diserahkan sekali sesudah commit audit; seluruh sesi lama ditolak termasuk Livewire/halaman password, sedangkan Admin lain tetap tidak terdampak. [Runbook operasional](docs/deployment_guide.md#f1-12-pemulihan-admin-darurat-melalui-terminal) dan [bukti pengujian/CI](docs/evidence/F1-12-admin-recovery.md). Pengujian memakai akun dan persetujuan sintetis; otorisasi operasional/G0 tetap berlaku.
