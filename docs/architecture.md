# Architecture — Sistem Informasi Balai Penyuluhan KB

**Versi:** 0.8 | **Status:** baseline rancangan Filament dua panel; implementasi & tes belum dijalankan.

## 1. Konteks dan ruang lingkup

Satu aplikasi Laravel 13 dan satu database MySQL melayani satu Balai dan satu kecamatan operasional. Dua jenis akun login: Admin dan Kader; PLKB maupun Pimpinan tidak login. Tidak ada integrasi SIGA real-time. Yan KB, Laporan Internal Kantor, Laporan Kegiatan Poktan, Laporan Dallap, serta ekspor/cetak bukan fitur MVP aktif.

## 2. Stack dan lingkungan

F3/F4 bergantung pada F0-F2 dan boleh paralel setelah migration bersama stabil; DG-2 menunggu keduanya. PHPUnit digunakan sesuai AGENTS.md; versi pemasangan dan kompatibilitas runtime diverifikasi ulang pada F0.

- Backend: Laravel 13, Eloquent, Services/Actions, Policies dan transactions MySQL.
- Frontend internal: **Filament 5 Panel Builder** dengan Livewire dan Tailwind CSS 4.1+; **bukan AdminLTE/Bootstrap sebagai basis panel**. Blade dapat digunakan untuk view tertentu jika diperlukan.
- Development: **Laragon Windows** dengan PHP dan MySQL yang kompatibel. Jalankan composer/artisan melalui lingkungan PHP Laragon yang terverifikasi.
- Production: managed hosting instansi mendukung versi PHP yang sesuai, MySQL, HTTPS, storage writable, cron/scheduler, kebutuhan Livewire, asset build, backup terenkripsi off-server. **Kecocokan paket hosting dikonfirmasi di F0 (F0-09)**, bukan di akhir proyek.
- Aset frontend dibangun di CI/lokal dan hasilnya (`public/build`) dideploy; jangan mengandalkan Node di server hosting.
- Tidak commit `.env`, dump data pribadi, cadangan, berkas CSV impor, password sementara maupun credential.
- Konfirmasi versi aktual PHP/Laravel/Filament dan paket hosting saat setup; jangan menganggap paket Filament otomatis kompatibel dengan seluruh dependency lain. Versi dikunci di `composer.lock` dan dicatat.

## 3. Model panel dua pintu

Perubahan password sukarela mempertahankan hanya sesi pelaku setelah regenerasi ID dan commit password+audit; semua sesi lain akun itu serta ID lama direvokasi (FR-08). Pilih mekanisme yang memperbarui keadaan autentikasi sesi pelaku sekaligus menolak sesi lain meskipun penghapusan fisik sesi gagal; review rancangan sesuai driver/paket. Audit gagal rollback sebelum efek revokasi, akun pengguna lain tetap terisolasi. Reset/recovery darurat tetap login ulang, bukan alur mempertahankan sesi ini.

Halaman password sukarela kedua panel memverifikasi password lama pada backend untuk akun autentikasi, bukan ID dari state/request (FR-08). Password baru/konfirmasi divalidasi server; kegagalan tidak mengubah password/flag atau membocorkan rahasia. Bedakan perubahan sukarela sesi normal dari forced change password sementara.

Pemulihan Admin darurat mencabut seluruh sesi lama akun terkait setelah akun+audit commit (FR-08), termasuk lintas perangkat/Livewire. Login baru dengan password sementara wajib forced change sebelum fitur. Rancangan backend harus membedakan sesi lama yang direvokasi dari sesi login baru: pembersihan storage sesi yang gagal tidak boleh membiarkan sesi lama mengakses fitur atau form ganti password. Pilih mekanisme revokasi sesuai driver/paket terpasang dan review manusia; akun lain tidak terdampak, audit gagal rollback sebelum efek eksternal.

Login kedua panel menonaktifkan remember-me di backend sesuai FR-08; jangan hanya menyembunyikan checkbox. Parameter/cookie/token remember-me tidak boleh menerbitkan atau memulihkan autentikasi persisten. Sesi yang kedaluwarsa harus kembali ke login, dengan idle 30 menit tetap berlaku.


```mermaid
flowchart TD
  Admin[Admin] --> AP[Filament Admin Panel /admin]
  Kader[Kader] --> KP[Filament Kader Panel /kader]
  AP --> Gate[canAccessPanel dan status akun]
  KP --> Flag[Feature flag KADER_PANEL_ENABLED]
  Flag --> Gate
  Gate --> Auth[Policies / Validasi / Query Scope]
  Auth --> Service[Services dan Actions transaksional]
  Service --> ORM[Eloquent]
  ORM --> DB[(MySQL)]
  Sched[Scheduler/Backup] --> DB
  Imp[Command impor data awal] --> Service
```

- **`AdminPanelProvider`** mengonfigurasi panel `admin`, path `/admin`, login dan resource Admin.
- **`KaderPanelProvider`** mengonfigurasi panel `kader`, path `/kader`, login dan **hanya** Dashboard, Profil Saya dan Riwayat Penugasan Saya. Provider ini **modular di balik feature flag `KADER_PANEL_ENABLED`** (keputusan K-08 terbuka); bila flag mati, panel tidak terdaftar dan `canAccessPanel` menolak role Kader.
- Model `User` mengimplementasikan kontrak `FilamentUser`, dengan `canAccessPanel(Panel $panel)` memeriksa `role`, `status_aktif`, flag dan identitas Kader bila relevan. Jangan mengandalkan pemisahan URL atau menu.
- Kedua panel menggunakan provider autentikasi `users` yang sama; data Kader berasal dari relasi `users.kader_id`, jangan menerima ID Kader dari parameter pengguna untuk halaman pribadi.
- **Login berbasis username:** halaman login bawaan Filament berbasis email, jadi dikustomisasi (field, kredensial, pesan error generik). Reset password via email dinonaktifkan. Periksa rate limit bawaan halaman login Filament agar tidak bertabrakan dengan limiter K-01; limiter K-01 diterapkan terpusat pada kedua halaman login.
- Paksa pergantian password sementara sebelum mengakses fitur; implementasikan guard/middleware panel yang konsisten dan diuji untuk request biasa serta Livewire. Pemblokiran akun harus merevokasi sesi yang berlaku.
- Kader bersifat baca-saja kecuali ubah password sendiri (K-07).

## 4. Batas tanggung jawab

Area kritis memiliki checkpoint manusia sebelum implementasi (rancangan dan tes negatif/expected result dengan bukti gagal) dan sebelum Done (kode, tes, hasil nyata dan penutupan temuan), sesuai PRD §15.2. Catat revisi artefak/reviewer/tanggal/hasil/rujukan bukti aman; review ulang perubahan material. Review lintas modul F7-10 melengkapi checkpoint tiap tugas.

| Lapisan | Tanggung jawab | Larangan |
|---|---|---|
| Filament Resources / Pages / Widgets | Form, tabel, navigasi, dashboard dan aksi UI | Logika transaksi/otorisasi hanya di event UI |
| Filament Panel Providers | Routing panel, login, middleware, discovery scoped tiap panel | Mendaftarkan resource Admin di panel Kader |
| Laravel Policies & Gates | Pemeriksaan izin per aksi dan model, termasuk kepemilikan objek | Menganggap navigasi tersembunyi atau query terfilter sudah cukup sebagai otorisasi aksi |
| Services / Actions | Pergantian Kader, transfer Poktan, nonaktif, koreksi, audit, transaksi dan lock | Mengandalkan validasi form saja |
| Models / Eloquent | Relasi, scope kepemilikan untuk query daftar/detail/agregat, cast dan pemetaan constraint referensial | Menghapus cascade historis atau menganggap Policy otomatis menyaring hasil query |
| Form schemas & validation | Validasi input sesuai PRD, termasuk jenis kelompok dan hirarki wilayah | Menjadi satu-satunya pencegah manipulasi data |
| Scheduler / Commands | Impor wilayah, impor data awal (K-09), backup terjadwal, seeding akun awal | Menggunakan data rahasia pada seed publik |

## 5. Penempatan modul pada panel

Fondasi dua panel menggunakan data sintetis: F0 membuktikan kerangka /admin dan /kader dengan KADER_PANEL_ENABLED aktif; F1 membuktikan keamanan bersama, flag aktif/mati, akses silang HTTP/Livewire, akun nonaktif, forced password change dan throttle. Fitur [K-08] dikerjakan setelah seluruh fitur Admin F6 selesai dan sebelum F7, di balik flag. K-08 tetap kewenangan Balai pada DG-1; bila ditunda, catat tugas/US terkait sebagai Ditunda berdasarkan keputusan tertulis di CHANGELOG, bukan selesai.

**Admin `/admin`:** Dashboard; Referensi wilayah read-only; RW/RT CRUD; PLKB dan penugasan; Kader, PPKBD/Sub PPKBD dan sejarah; Poktan BKB/BKR/BKL/UPPKA/PIK-R dan keanggotaan; manajemen akun Kader (`[K-08]`); Dallap Register read-only; Audit Log read-only (halaman dasar sejak F1); profil dan logout.

**Kader `/kader` (`[K-08]`):** Dashboard pribadi; Profil Saya; Riwayat Penugasan Saya; ubah password; logout. Tidak ada Resource daftar Kader/kelompok/wilayah lintas orang.

## 6. Struktur kode awal

```text
app/
  Providers/Filament/AdminPanelProvider.php
  Providers/Filament/KaderPanelProvider.php
  Filament/Admin/Resources/
  Filament/Admin/Pages/
  Filament/Admin/Widgets/
  Filament/Kader/Pages/
  Filament/Kader/Widgets/
  Console/Commands/                 # impor wilayah, impor data awal
  Models/
  Policies/
  Services/
  Actions/
  Support/                          # helper tanggal berzona Balai, masker NIK
config/balai.php                    # kode kecamatan operasional, flag Kader
database/migrations/
database/seeders/
resources/views/filament/           # hanya jika custom view dibutuhkan
tests/Feature/Admin/
tests/Feature/Kader/
tests/Feature/Services/
tests/Concurrency/
docs/
```
Catatan: file aktual hasil generator Filament 5 mengikuti versi yang terpasang. Konfigurasikan discovery panel secara **terpisah** dan pastikan resource Admin tidak terdaftar otomatis di panel Kader.

## 7. Integritas dan transaksi

- Lokasi kelompok memakai composite FK Desa–RW dan RW–RT serta CHECK RT memerlukan RW (skema §6.3/PRD FR-06), dengan RESTRICT/NO ACTION tanpa cascade histori. RW/RT tetap opsional; backend tetap memvalidasi hierarki/status/kecamatan. Verifikasi pada MySQL F1-01/F1-03, laporkan ketidakcocokan tanpa fallback service-only diam-diam.

- Perubahan induk RW/RT terpakai ditolak service (FR-01), termasuk referensi historis/nonaktif/batal; RW dengan RT anak juga tidak boleh berpindah Desa. Jangan mengandalkan FK RESTRICT atau kontrol disabled saja. RW tanpa anak/referensi dan RT tanpa referensi hanya boleh berpindah bila target/hierarki/status/keunikan valid; tidak ada pemindahan relasi atau penulisan ulang histori otomatis.

- Konkurensi mengikuti urutan serial sah (PRD §9/skema §6.2): dua pembuatan konflik tepat satu berhasil; pembatalan lalu pengganti boleh keduanya berhasil bila pembatalan commit dahulu dan pengganti valid. Pembuatan yang diperiksa sebelum pembatalan saat masih konflik boleh ditolak. Tes keadaan akhir/histori/audit untuk kedua urutan, tanpa menganggap deadlock/timeout tak tertangani sebagai keberhasilan domain.

- Normalisasi nilai kosong opsional menjadi NULL dilakukan bersama pada service/validator domain lintas UI/Livewire/command/impor (PRD §5). Bedakan omission update parsial dari pengosongan eksplisit; jangan menghapus nilai karena field tidak dikirim atau menganggap 0/false kosong. Validasi wajib bersyarat tetap berlaku. Audit membandingkan nilai domain setelah normalisasi sebelum redaksi; teks kosong dan NULL opsional bukan dua keadaan bisnis berbeda.

Prasyarat F1-01/F1-02: periksa sumber, versi, lisensi, struktur dan pemetaan kode dataset wilayah. Catat versi dataset dan keputusan tipe/panjang/charset/collation FK induk-anak sebelum migration inti difinalkan. F2 membangun dan menguji importer berdasarkan hasil tersebut, serta mencatat tanggal impor aktual. Semua keputusan dataset/FK masih belum terverifikasi.

- Mutasi kritis dan audit wajib ditulis sinkron pada transaksi/koneksi DB yang sama (PRD FR-10); kegagalan audit di-propagasi agar seluruh mutasi rollback, termasuk perubahan akun dan impor. Jangan menelan exception atau menunda audit wajib ke antrean pascacommit. Password sementara baru boleh ditampilkan setelah commit. Efek eksternal (pencabutan sesi/cache/notifikasi) dijalankan setelah commit dengan penanganan gagal tersendiri; middleware status akun/forced change tetap memblokir akses, terlepas dari keberhasilan penghapusan sesi.
- Status RT tidak mengikuti perubahan status RW secara otomatis (FR-01). Kelayakan pilihan operasional RT mensyaratkan RT dan RW induk aktif; service memvalidasi ulang keduanya sebelum menyimpan lokasi baru. Histori/relasi lama tetap dapat dibaca; pengaktifan RW tidak mengubah status RT atau penugasan.
- Keunikan nomor RW/RT mengikuti FR-01: teks tampilan boleh mempertahankan nol depan, tetapi service dan UNIQUE DB memakai kunci pembanding tanpa nol depan setelah trim, per Desa untuk RW dan per RW untuk RT. Uji MySQL nyata dan request paralel; validasi form saja tidak cukup.
- Pembatalan PLKB mengikuti FR-05: Admin beralasan, lock PLKB lalu Desa, audit atomik (gagal audit = rollback). Pembuatan/pengakhiran memakai urutan sama; nonaktif PLKB mengunci induk sebelum memeriksa tugas aktif. Aktif dan generated UNIQUE pasangan mensyaratkan akhir NULL dan batal NULL; konflik/agregat aktif mengecualikan batal. Histori Dibatalkan dipertahankan tanpa edit relasi/delete/restore; pengganti lewat alur biasa.
- Pembatalan keanggotaan Poktan mengikuti PRD FR-04: kunci Kader lalu kelompok, alasan wajib dan audit dalam transaksi yang sama (gagal audit = rollback). Mutasi keanggotaan memakai urutan yang sama; transfer mengunci kelompok lama/baru menurut ID menaik. Aktif Poktan mensyaratkan akhir NULL dan batal NULL; seluruh konflik/agregat aktif serta Register mengecualikan entri batal, sedangkan histori Master Data/riwayat pribadi mempertahankannya dengan label Dibatalkan. Pengganti dibuat lewat alur biasa, tanpa edit relasi/delete/restore entri batal.
- Pembatalan Wilayah mengikuti PRD FR-03 dan skema §4.10: hanya Admin dengan alasan, histori Dibatalkan dipertahankan tanpa delete/restore, audit atomik; entri batal dikecualikan dari aktif/target/agregat/overlap. Pengganti melalui alur biasa; review manusia mengikuti §4.
- Gunakan `DB::transaction()`, urutan lock konsisten, `lockForUpdate()` dan constraint MySQL untuk penggantian tugas, transfer Poktan dan penghentian status.
- **Urutan penguncian (lihat `schema_database.md` §6.2):** kunci baris induk — `kader`, lalu target (`desa_kelurahan` untuk PPKBD atau `rw` untuk Sub PPKBD; untuk pemindahan antar target, urutkan kedua target secara deterministik). Mengunci baris penugasan saja tidak cukup untuk insert pertama. Kolom generated UNIQUE "aktif" menjadi pengaman terakhir.
- Periode `[mulai, akhir]` bersifat inklusif; penggantian baru dimulai setelah mulai lama dengan akhir lama H-1. Backdating dan koreksi historis wajib alasan/audit. Pemindahan Kader antar target memakai alur yang sama (PRD FR-03).
- Semua "hari ini"/H-1 dihitung lewat satu helper berzona Balai (K-10).
- Service menolak tanggal mulai/akhir melewati hari ini di zona Balai pada ketiga jenis penugasan/keanggotaan, termasuk pembuatan/pergantian/perpindahan/pengakhiran/koreksi/impor (K-04). Tidak ada penjadwalan masa depan; akhir hari ini menutup status administratif, sementara histori/overlap tetap inklusif.
- `UNIQUE` pada kolom nullable tidak dengan sendirinya membatasi satu record aktif; penguncian dan uji konkurensi wajib. FK riwayat `RESTRICT`/`NO ACTION`.
- `schema_database.md` menjadi sumber rancangan tabel (14 tabel inti), tanpa membuat tabel baru hanya demi UI. Tabel teknis Filament/Livewire hanya jika dependensi yang benar-benar dipakai mengharuskan.

## 8. Keamanan dan audit

- Audit Log wajib terlindungi pada model/service dan DB sesuai FR-10/skema §4.14. Pisahkan akun runtime dari migration/restore/pemeliharaan; runtime tidak dapat UPDATE/DELETE/DDL atau menonaktifkan pengaman audit, melalui izin INSERT/SELECT atau trigger setara. Verifikasi pada hosting target sejak F0-09; ketidakmampuan hosting menjadi blocker, tanpa fallback model-only diam-diam.

- Relasi akun memakai CHECK role/kader_id, FK dan UNIQUE sesuai skema §4.13/FR-08: Admin tanpa kader_id, Kader wajib identitas valid satu akun. Backend tetap default-deny untuk perubahan role/ownership; jangan menganggap constraint sebagai otorisasi. Flag mati tidak meniadakan integritas skema. Uji enforcement MySQL serta manipulasi HTTP/Livewire.

- Audit Service mengambil kunci HMAC NIK khusus dari konfigurasi rahasia, bukan APP_KEY/kunci backup. Metadata JSON menyertakan ID versi kunci non-rahasia; nilai kunci tidak disimpan ke DB/log/repo. Tidak ada fallback: kunci tidak tersedia/tidak valid menyebabkan mutasi yang memerlukan HMAC gagal dan rollback. Perubahan APP_KEY tidak memengaruhi HMAC bila kunci audit tetap; pemulihan/rotasi versi lama mengikuti runbook tanpa mengubah audit historis (FR-10).

- Audit Service meredaksi telepon/alamat sebelum serialisasi/INSERT sesuai FR-10, bukan pada view saja. Simpan representasi sebelum/sesudah tersamar dan boolean perubahan yang dihitung sebelum redaksi; telepon maksimal 4 digit terakhir, alamat terisi `[alamat disamarkan]`, NULL (hasil normalisasi input kosong) dibedakan dari nilai terisi. Gunakan pemetaan field sensitif bersama lintas modul/command, termasuk PLKB dan kelompok/ketua; nilai asli tidak dimasukkan ke metadata/alasan/log.
- Batasi data yang diproyeksikan ke panel Kader: NIK selalu tersamar pada dashboard/profil/riwayat dan HTML/respons/state Livewire, bukan hanya format visual. Hindari binding model/properti publik yang membawa NIK lengkap. Detail/edit Admin berwenang boleh menerima NIK lengkap; form tambah tetap menerima input baru, daftar/Register/audit tetap tersamar (K-07).
- **Username (FR-08/K-01):** satu helper trim spasi tepi lalu huruf kecil, simpan/tampilkan bentuk normal 3–30 karakter ASCII `a-z`, `0-9`, `.`, `_`, `-`. Provisioning Admin, service akun, validasi unik, login dua panel dan kunci limiter memakai helper/validator yang sama, termasuk request dimodifikasi. Tolak karakter/panjang invalid tanpa penghapusan/transliterasi/pemotongan; password tidak dinormalisasi. Pesan login generik dan limiter IP tetap berlaku. Verifikasi VARCHAR(30), UNIQUE dan constraint MySQL konsisten.
- Role dan status akun diperiksa ketika mengakses **setiap panel**; Policy pada semua operasi; data Kader scoped `auth()->user()->kader_id`. Uji URL langsung, endpoint aksi Livewire dan IDOR.
- Throttle login mengikuti PRD §11 K-01 (dua pembatas bersamaan; nilai dibaca dari konfigurasi). Verifikasi bahwa mekanisme berlaku **pada kedua halaman login Filament**, bukan hanya route auth Laravel yang tidak dipakai.
- Limiter menyimpan waktu akhir cooldown tetap untuk identitas/IP secara independen. Percobaan selama blokir tidak menggeser expiry, termasuk lintas panel; pembatas yang selesai kembali dengan penghitung jendela baru tanpa mereset pembatas lain. Gunakan waktu terkendali dalam tes untuk membuktikan batas kedaluwarsa K-01.
- Jendela penghitung dan cooldown disimpan sebagai keadaan berbeda per kunci K-01: jendela tetap 15 menit dari kegagalan pertama tanpa perpanjangan, reset tepat pada expiry; cooldown dimulai dari ambang tercapai dan tidak dipotong akhir jendela. Kegagalan setelah jendela/cooldown selesai membuka jendela baru, bukan memakai kegagalan lama. Login sukses hanya mereset identitas, bukan IP.
- Idle session 30 menit, password sementara wajib diganti, tidak ada registrasi publik, Admin pertama via proses seeding aman, reset Kader oleh Admin saja. Autentikasi dua faktor Admin dievaluasi (P1).
- Audit perubahan kritis dengan aktor, aksi, identitas entitas, alasan, waktu, before/after; NIK tersamar + HMAC; redaksi data rahasia. Audit ≥2 tahun; model audit tanpa update/delete.
- Log aplikasi tidak boleh memuat nilai input sensitif (NIK, password); atur konteks log dan pelacak error agar menyaringnya.
- Rantai pasok: `composer audit` dan pembaruan dependensi otomatis di CI.

## 9. UX dan komponen

- Aksesibilitas MVP mengikuti checklist dasar NFR-07 dan AC F-11: keyboard pada alur utama, fokus terlihat/tidak terjebak, label/error jelas, status bertulisan dan responsif desktop/mobile. Verifikasi hasil nyata, bukan menganggap default Filament sebagai bukti lulus. Tidak ada target standar/sertifikasi formal tambahan dari baseline ini.

- Format tanggal tampilan bersama mengikuti PRD §7/design_system: hari tanpa nol depan + nama bulan Indonesia lengkap + tahun empat digit. DATE tetap tanggal tanpa jam; timestamp audit tetap memuat jam di zona Balai K-10. Bedakan formatter tampilan dari nilai/date picker input dan penyimpanan; tanggal kosong `—`.

- Gunakan Filament Forms/Schemas, Tables, Actions, Infolists, Pages dan Widgets; bahasa Indonesia. Halaman buat/edit adalah halaman penuh, bukan modal sebagai default.
- Jenis kelompok dikunci dari submenu/context dan diverifikasi backend; tipe tetap satu tabel `kelompok_kegiatan`.
- Untuk PLKB, kode SIGA, wilayah, penugasan dan kelompok, semua aturan domain di Services/Policies dapat digunakan lintas panel/test/command impor, bukan hanya callbacks Filament.
- Read-only benar-benar melarang mutasi dari server, bukan sekadar menyembunyikan tombol.

## 10. Operasi, pengujian, dan rilis

- Benchmark K-05 memakai waktu klien dari mulai mengirim request HTTP/Livewire sampai seluruh respons diterima, per request awal/jenis aksi dengan sampel terpisah; APM/TTFB server hanya diagnosis. Rendering/aset/pembaruan UI diperiksa terpisah pada F7-05, tanpa menganggap target HTTP sebagai ambang UI.

- F0-11 hanya membuktikan permintaan berita acara; G0 diperiksa terpisah setelah berita acara lengkap PRD §16.1 tersedia. Pengembangan sintetis tidak menunggu G0, sedangkan data nyata dan F8 tetap mensyaratkannya. Simpan bukti berizin di luar repo, catat rujukan/status verifikasi tanpa kredensial/PII.
- F7-11 menyediakan staging terpisah pada hosting target sebelum benchmark F7-06, memakai fixture sintetis K-05 dan aplikasi/DB/kredensial/storage terpisah dari produksi. Catat runtime, resource dan perbedaan konfigurasi. Verifikasi isolasi serta smoke test panel/Livewire; hosting belum siap memblokir benchmark staging. Produksi tetap disiapkan/diverifikasi F8, dan data nyata tetap mensyaratkan G0.
- Gerbang F7 menutup P0 fitur/integritas/keamanan; F8 menutup P0 operasional, backup/restore, verifikasi hosting target dan UAT. Seluruh P0 yang berlaku wajib lulus sebelum go-live (PRD §15.1); bagian F8 belum diuji saat F7 dicatat belum dijalankan, bukan passed.
- Laragon hanya lokal; produksi menggunakan hosting resmi. Pastikan `public/` document root, HTTPS, cron, build aset aplikasi/tema, resource storage, database dan backup off-server.
- Observabilitas minimal: pelacakan error, pemantauan uptime sederhana, peringatan kegagalan backup (NFR-12).
- Pada fondasi sintetis uji kedua panel dengan flag aktif/mati; pada penerimaan/deployment/restore login Kader hanya bila aktif, bila mati buktikan akses ditolak. Test login dan akses panel yang aktif, logout/session invalidation, limiter di panel Filament, perubahan password pertama, CRUD Admin, Kader hanya identitas sendiri, aksi Livewire serta transaksi paralel dengan MySQL (lihat `testing.md`).
- Benchmark target awal PRD §11 K-05; bukti tes dan restore dibutuhkan sebelum produksi. Tidak ada SLA uptime sebelum kontrak vendor.

## 11. Keputusan yang tetap harus dikonfirmasi sebelum go-live

Kode SIGA resmi, pilihan atribut PLKB, kecamatan/Desa operasional (dimajukan ke F0-10), vendor hosting (F0-09), domain, pemegang kredensial, perangkat minimum, K-08 dan persetujuan UAT. Delegasi proyek kepada pengembang tidak memindahkan kepemilikan aset ke pribadi pengembang.

**Rujukan:** `PRD.md` untuk bisnis; `schema_database.md` skema; `security.md` kontrol; `testing.md` bukti.

## Catatan implementasi F1-07

PasswordPage bersama menjadi Page Filament Admin dan Page keamanan Kader berflag, tanpa fitur profil/identitas/riwayat pribadi. ChangeOwnPassword menyelesaikan target dari guard web, mengunci users dan mengaudit pada PinnedMySqlConnection; InitialAdminConnection mempertahankan API adapter yang sama. Exception sensitif disaring, kegagalan audit/veto rollback sebelum efek eksternal.

PasswordSession hanya memperbarui ID/stamp pelaku setelah commit nyata, memverifikasi persistensi dengan Store read-back, dan membersihkan sesi lain akun terkait secara terarah. Middleware persistent memeriksa kredensial DB terkini, tanpa mengadopsi stamp baru pada request biasa. Rehash otomatis login tidak menulis hash dari principal lama; hash baru Argon2id dibuat melalui action password atomik. [Hasil aktual dan batas F1-07](evidence/F1-07-final-review.md); checkpoint akhir manusia disetujui pengguna pada 13 November 2026 dan F1-07 selesai; tugas keamanan/operasional lain tetap terpisah.

## Catatan implementasi F1-08

Login bersama merupakan turunan Filament Auth Login yang didaftarkan pada kedua provider. Guard web menggunakan session-only (turunan SessionGuard), diinisialisasi sesuai AuthManager versi terpasang; tidak menambah provider akun/database kedua. Cookie recaller tidak diterima dan remember tidak diteruskan. EnsureActiveSession persistent berada sebelum Authenticate melalui priority list Laravel, kemudian pemeriksaan stamp/forced routing F1-07 tetap berlaku. Timestamp server berada di session storage, bukan state Livewire; lifetime tetap 30 menit.

Revokasi akun nonaktif teramati mengosongkan payload sesi user_id terkait sebelum physical cleanup. Login yang gagal persistensi mengakhiri autentikasi; NullSessionHandler hanya berlaku pada sisa request gagal untuk mencegah exception penyimpanan ulang. Tidak mengubah penyimpanan sesi normal. [Hasil aktual dan batas](evidence/F1-08-final-review.md); checkpoint akhir manusia disetujui pengguna pada 13 November 2026; F1-08 selesai. Service status F6-05, K-01 F1-09 dan general audit F1-10 tetap tugas tersendiri.

## Catatan implementasi F1-09

LoginThrottle::handle membungkus native autentikasi/persistensi kedua panel dengan state database cache bersama. Dua lock diurutkan menurut key; identity/IP tidak dibedakan oleh panel/keberadaan akun. Counter mempunyai expiry window dan cooldown terpisah; retry blocked tidak menjalankan callback. Transaksi pendek counter/identity deletion/read-back memakai PinnedMySqlConnection yang sudah ada, mengembalikan source store connection finally; autentikasi native berlangsung di luar transaksi itu.

Private scope pada Login menyelaraskan native authenticate rateLimit dengan K-01 tanpa membuka jalur alternatif atau menonaktifkan limiter metode lain. Tidak ada dependency, model, migration atau koneksi akun kedua. [Hasil aktual, dua proses dan batas](evidence/F1-09-final-review.md); checkpoint akhir manusia F1-09 disetujui pengguna pada 13 November 2026; tugas selesai. Privilege cache/cache_locks runtime berbeda dari batas baca/tulis Audit Log F1-10.
