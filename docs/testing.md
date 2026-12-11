# Testing Strategy — Sistem Informasi Balai Penyuluhan KB

**Versi:** 0.8 | **Status:** test plan fitur/domain tetap planned/not run. Bukti infrastruktur F0-04/F0-05 tersedia: suite 6 tes/29 assertion untuk contoh Unit/HTTP, koneksi MySQL dan fondasi guest routes/flag/discovery panel. Ini bukan kelulusan skenario T/F, konkurensi, benchmark, restore, impor atau UAT.

## Verifikasi TPK

- **7 Desember 2026.** Pengujian gabungan `php vendor/bin/phpunit tests/Feature/KaderAccountsTest.php tests/Feature/TpkTest.php` dengan `SIKAD_K08_BROWSER_CHECK=1` lulus **7 tes dan 113 asersi** tanpa tes dilewati. Fixture login Kader kini memakai pengisian input dan tombol submit yang sama seperti alur Admin.
- **Cakupan.** Chrome memverifikasi pembentukan tim dengan keyboard di Admin pada 1440 × 1000, lalu login dan riwayat TPK Kader pada 390 × 844. Riwayat menunjukkan desa, peran, periode dan status akun uji tanpa overflow horizontal. Data milik akun Kader lain tersedia dalam fixture dan tidak tampil di riwayat akun yang masuk. Pengisian dan pergantian slot, rollback saat audit gagal, serta konflik dua Admin diverifikasi melalui tes fitur MySQL.

### Riwayat temuan sebelum pengujian ulang

- **Pengujian ulang 28 November 2026.** Tes Chrome opt-in melewati pembentukan tim di Admin desktop. Pada viewport Kader 390 × 844, permintaan Livewire untuk login menerima HTTP 200, tetapi validasi tampil dan browser tetap di `/kader/login`. Tes gagal sebelum membuka riwayat TPK.

- **Pembaruan pemeriksaan browser.** Port tetap `8028` masih digunakan server uji dari percobaan sebelumnya. Tes kini meminta port loopback tersendiri. Pada Chrome 1440 × 1000, alur **Bentuk tim** berhasil sampai pemilihan desa, penyimpanan lewat keyboard, dan notifikasi sukses. Tes selanjutnya berhenti pada pemeriksaan login Kader di viewport 390 × 844.

- **Keputusan tahap ini.** Selesaikan verifikasi teknis dengan akun sintetis di `db_sikad_balai_testing`. Tes fitur TPK sebelumnya lulus 2 tes dan 42 assertion. Pemeriksaan browser masih terbuka. Urutannya adalah diagnosis dialog Admin, verifikasi pengisian dan pergantian slot, pemeriksaan riwayat kedua akun Kader pada viewport ponsel, lalu pengujian ulang dan pencatatan hasil. Penetapan cakupan MVP dan penggunaan data nyata mengikuti keputusan Balai.

- **Status per 26 November 2026.** Tes Chrome `test_browser_admin_password_dialog_and_kader_mobile_profile` gagal dengan pesan `Timed out: desktop TPK dialog`. Chrome mencapai halaman Admin TPK, tetapi setelah tombol **Bentuk tim** diaktifkan dengan Enter, tes tidak mendeteksi dialog yang terlihat dan memuat label **Tanggal mulai**. Penyebabnya belum terkonfirmasi. Tes berhenti sebelum mencapai riwayat Kader di ponsel.
- **Verifikasi Admin di desktop sebelum rilis TPK.** Dengan akun dan data uji, gunakan Tab untuk memfokuskan **Bentuk tim**, lalu tekan Enter. Pastikan dialog terbuka, fokus masuk ke dialog, dan formulir dapat diisi serta disimpan dengan keyboard. Jika gagal, rekam apakah Enter memicu permintaan Livewire, apakah server mengembalikan error, dan apakah dialog muncul dengan keadaan berbeda dari yang diperiksa tes.
- **Pemeriksaan ulang Admin pada 1440 × 1000.** Dengan `SIKAD_K08_BROWSER_CHECK=1`, jalankan `vendor/bin/phpunit tests/Feature/KaderAccountsTest.php --filter test_browser_admin_password_dialog_and_kader_mobile_profile`. Pemeriksaan navigasi kini menunggu tombol **Bentuk tim**. Chrome berhasil membuka dialog dengan Enter dan memindahkan fokus ke dalam formulir. Tes kemudian berhenti pada `Timed out: TPK village search result`, sehingga penyimpanan serta riwayat Kader pada 390 × 844 masih terbuka.
- **Verifikasi Kader di ponsel sebelum rilis TPK.** Buka **Riwayat Penugasan Saya** memakai akun uji yang punya keanggotaan TPK. Pastikan bagian **TPK** menampilkan desa, peran, periode, dan status milik akun tersebut serta dapat dibaca tanpa menggulir halaman ke samping.
- **Hasil regresi dan tindak lanjut.** `vendor/bin/phpunit tests/Feature/TpkTest.php` lulus 2 tes dan 42 assertion. Pada Chrome, kolom pencarian menerima `Desa Pembentukan Browser`, tetapi daftar opsi tidak memuat desa tersebut. Percobaan dengan fixture kecamatan Bati-Bati menghasilkan kegagalan yang sama. Periksa hasil pemuatan opsi Select dan respons Livewire sebelum mengubah kode aplikasi.

## Level pengujian

- **Unit:** validator dan aturan periode/format, helper tanggal berzona Balai, masker NIK.
- **Feature:** route, role, CRUD, transaksi, audit, dashboard, command impor.
- **Livewire/Filament component:** aksi, tabel, form dan request yang dimodifikasi pada kedua panel.
- **Integration:** FK MySQL, import wilayah, scheduler backup dan restore.
- **Concurrency:** dua koneksi/proses paralel ke MySQL nyata.
- **Demo (DG-1..DG-4) dan UAT:** Admin Balai menggunakan data sintetis untuk menilai alur nyata.

## Alat dan keputusan teknis (ditetapkan di F0)

- **Checkpoint review manusia:** sebelum implementasi area kritis, review rancangan dan tes negatif/expected result serta bukti gagal karena perilaku belum ada; sebelum tugas selesai, review kode/tes dan hasil nyata beserta penyelesaian temuan. Catat reviewer/tanggal/revisi/hasil/bukti aman per tugas, review ulang bila perubahan material. Review AI tidak memenuhi checkpoint manusia; F7-10 mengonsolidasikan bukti, bukan menggantikannya (PRD §15.2).
- Gunakan PHPUnit sesuai AGENTS.md dan keputusan pengguna 12 November 2026; keputusan ini menggantikan pilihan Pest sebelumnya. Verifikasi versi dan kompatibilitas pemasangan di F0-02/F0-07 dan catat di README; gunakan alat uji Livewire/Filament dari versi terpasang. Buat feature test dengan `php artisan make:test --phpunit NamaTest --no-interaction`, tanpa menyertakan direktori suite pada nama; unit test memakai opsi `--unit`.
- CI menjalankan MySQL sebagai service (bukan SQLite) untuk tes constraint/konkurensi, serta `composer audit` dan lint.
- **Pendekatan uji konkurensi:** tes di `tests/Concurrency` memakai dua koneksi/proses terpisah (mis. proses anak/`Symfony Process` yang menjalankan service pada data sama dengan penghalang sinkronisasi), bukan dua pemanggilan berurutan dalam satu transaksi tes. Asersi mengikuti pasangan operasi: dua pembuatan saling konflik tepat satu berhasil; pembatalan vs pembuatan boleh keduanya berhasil bila pembatalan commit lebih dahulu dan pembuatan berikutnya valid. Jika pembuatan diperiksa lebih dahulu saat konflik masih ada, penolakan pembuatan adalah hasil sah. Semua hasil harus setara urutan serial sah, tanpa aktif ganda/overlap sah atau histori/audit parsial. Jangan meluluskan pengujian karena dua request sama-sama gagal oleh deadlock, timeout atau kesalahan setup yang tidak diharapkan. Tanpa transaksi pembungkus per tes; bersihkan data secara eksplisit.
- **Area kritis dikerjakan test-first:** policy/otorisasi, locking, throttle K-01, forced password change, audit redaction, impor. Tes negatif ditulis dulu dan dipastikan gagal tanpa implementasi. Jangan melemahkan tes agar lulus; review manusia untuk tes yang dihasilkan AI pada area ini.

## Data dan lingkungan

- Gunakan database testing terpisah dan fixture sintetis: 2 Admin (untuk uji recovery), beberapa Kader, PLKB, 2 Desa, beberapa RW/RT dan kelompok semua jenis.
- Jangan menggunakan NIK/telepon asli pada CI atau screenshot pengujian; data nyata hanya setelah G0.
- Uji dengan MySQL kompatibel produksi; SQLite tidak cukup untuk memvalidasi locking/constraint MySQL.

### Urutan dan cakupan bersyarat

Fondasi dua panel menggunakan data sintetis: F0 membuktikan kerangka /admin dan /kader dengan KADER_PANEL_ENABLED aktif; F1 membuktikan keamanan bersama, flag aktif/mati, akses silang HTTP/Livewire, akun nonaktif, forced password change dan throttle. Fitur [K-08] dikerjakan setelah seluruh fitur Admin F6 selesai dan sebelum F7, di balik flag. K-08 tetap kewenangan Balai pada DG-1; bila ditunda, catat tugas/US terkait sebagai Ditunda berdasarkan keputusan tertulis di CHANGELOG, bukan selesai.

Pada penerimaan/UAT, deployment dan restore, login Kader wajib hanya bila panel aktif. Bila mati, wajib buktikan /kader tidak tersedia dan role Kader ditolak, termasuk sesi lama dan request Livewire; Admin tetap berfungsi. Tes fitur [K-08] yang ditunda dicatat berdasarkan keputusan tertulis, bukan passed; tes penolakan flag mati tetap wajib.

<a id="keterlacakan"></a>

## Matriks keterlacakan terpusat

Matriks ini adalah indeks tunggal kebutuhan/US → tugas → rencana tes → bukti. PRD tetap menentukan kebutuhan dan skema tetap menentukan integritas; matriks tidak membuat AC baru, mengesahkan keputusan Balai atau menggantikan definisi tes di bawah. Pemetaan menunjukkan rencana cakupan, **bukan bukti kebutuhan sudah terpenuhi**. Skenario T/F tetap planned; bukti fondasi F0 dicatat sebagai cakupan parsial pada baris terkait, bukan kelulusan kebutuhan/domain secara penuh.

**Cara pemeliharaan:** pada setiap perubahan fitur/AC, perbarui baris terkait beserta ID tes/tugas yang benar-benar ada. Setelah pelaksanaan, isi rujukan bukti aman: tanggal, lingkungan/versi, perintah/pelaksana, hasil aktual, revisi kode/tes, review manusia bila kritis, dan temuan/retest. Jangan menyalin PII/kredensial atau mengubah status menjadi passed dari pemetaan saja. Cakupan parsial harus diperinci dan diuji pada tugas terkait sebelum Done; F7-04 mengonsolidasikannya, bukan menunda tes modul ke F7.

### Kebutuhan fungsional dan user stories

| Kebutuhan/US | Fokus AC | Tugas implementasi/verifikasi | Rencana tes/prosedur | Cakupan rencana dan syarat | Bukti hasil |
|---|---|---|---|---|---|
| FR-01 / US-01 | Wilayah read-only, nomor/hierarki/status/induk RW–RT | F0-10, F1-01, F1-02, F1-03, F2-01, F2-02, F2-03, F2-04, F2-05, F2-06 | T-01, T-02, T-55, T-56, T-61, T-67; F-08 | F2 lokal lulus; integrasi pemilihan lokasi modul mendatang tetap diuji pada F3–F5 | [Bukti F2](#f2---wilayah-nasional-dan-rwrt-15-november-2026) |
| FR-02 / US-02 | Identitas Kader unik, domisili lintas kecamatan, lokasi tugas dibatasi | F1-03, F4-01, F4-02, F4-07, F4-10 | T-03, T-33, T-35, T-39, T-60; F-03; T-67, T-78 | Lulus lokal F4; keputusan K-06/sumber nyata pending Balai | [Bukti F4](#f4---identitas-kader-dan-penugasan-wilayah-16-november-2026) |
| FR-03 / US-03 | Satu tugas aktif per Kader dan target, atomik | F1-03, F4-03, F4-04, F4-05, F4-07, F4-08 | T-04, T-20, T-34, T-48; F-10 | Lulus lokal F4, termasuk constraint/konkurensi MySQL nyata | [Bukti F4](#f4---identitas-kader-dan-penugasan-wilayah-16-november-2026) |
| FR-03 / US-04 | Ganti/akhiri/koreksi/batalkan tugas, tanggal, alasan, histori | F4-05, F4-06, F4-07, F4-08, F4-09 | T-05, T-28, T-34, T-37, T-44, T-45, T-46, T-47, T-50, T-51, T-57 | Lulus lokal F4 dan kedua urutan pembatalan/pengganti; review teknis mengikuti delegasi pengguna F1-10, DG-2 pending Balai | [Bukti F4](#f4---identitas-kader-dan-penugasan-wilayah-16-november-2026) |
| FR-04 / US-05 | Satu Poktan aktif, transfer/histori/pembatalan | F5-05, F5-06, F5-07, F5-08, F5-09 | T-06, T-20, T-29, T-39, T-50, T-51, T-52, T-57, T-78 | Domain/Livewire/impor/MySQL lokal F5; Wilayah + Poktan bersamaan valid; Register tetap F6, DG-3 pending Balai | [Bukti F5](#f5---kelompok-dan-keanggotaan-poktan-17-november-2026) |
| FR-05 / US-06 | PLKB dan penugasan Desa M:N, NIK/NIP, field wajib | F3-01, F3-02, F3-03, F3-05, F3-06, F3-07 | T-07, T-20, T-24, T-25, T-29, T-39, T-53, T-60; T-67, T-68, T-78 | Implementasi dan tes lokal F3; pengesahan daftar/sumber operasional tetap pending Balai | [Bukti F3](#f3---plkb-dan-penugasan-desa-15-november-2026) |
| FR-05 / US-07 | Akhiri tugas PLKB, alasan/aktor, nonaktif terkontrol | F3-03, F3-04, F3-05, F3-07 | T-08, T-29, T-50, T-51, T-53, T-57; prosedur F3-05; T-67, T-68 | Domain/Livewire/MySQL F3; akhir dan batal berbeda, audit atomik, nonaktif terkontrol | [Bukti F3](#f3---plkb-dan-penugasan-desa-15-november-2026) |
| FR-06 / US-08 | Lima jenis kelompok, kode manual unik, hierarki lokasi | F1-03, F5-01, F5-02, F5-03, F5-07 | T-09, T-26, T-27, T-60, T-62, T-78; F-09 | Lima submenu/schema bersama dan validasi service/Livewire/constraint lokal F5; K-03 pending DG-3 | [Bukti F5](#f5---kelompok-dan-keanggotaan-poktan-17-november-2026) |
| FR-06 / US-09 | Histori kelompok, nonaktif/delete, koreksi kode beralasan | F5-04, F5-07 | T-10, T-17, T-26, T-57; T-67, T-69, T-70 | Domain/Livewire/audit/konkurensi lokal F5; Register tetap F6 | [Bukti F5](#f5---kelompok-dan-keanggotaan-poktan-17-november-2026) |
| FR-07 / US-10 | Register baca-saja, filter, kolom/periode, urutan | F6-01, F6-06 | T-11, T-11a, T-11b; F-08 | Lulus lokal F6; semua filter mengecualikan batal, bukan status akun | [Bukti F6](#f6---register-dan-dashboard-admin-17-november-2026) |
| FR-08 / US-11 | Akun dari Kader existing, username unik, password sementara sekali tampil | F1-07, F1-11, F6-05, K08-01 | T-12, T-54, T-57, T-63; F-06; T-71 | Planned bersyarat K-08; sekali tampil/refresh dirinci, kanal penyerahan tetap pending keputusan DG-4 | Belum ada |
| FR-08 / US-12 | Reset/nonaktif akun, alasan/audit, pencabutan sesi | F1-08, F1-11, F6-05, K08-01 | T-13, T-57; F-05, F-06; T-71 | Planned bersyarat fitur K-08; fondasi status/forced change tetap F1/T-49 | Belum ada |
| FR-08 / US-13 | Profil/riwayat sendiri, IDOR, tanpa tugas aktif, baca-saja | F6-04, K08-01 | T-14, T-40, T-58, T-65; F-03, F-04; T-66 | Planned bersyarat K-08; akses tanpa tugas aktif dan histori dirinci T-66 | Belum ada |
| FR-09 / US-14 | Dashboard Admin sesuai fixture dan khusus Admin | F6-02, F6-06 | T-15; F-02, F-03 | Lulus lokal F6; agregasi fixture dan penolakan akses HTTP/Livewire | [Bukti F6](#f6---register-dan-dashboard-admin-17-november-2026) |
| FR-09 / US-15 | Dashboard pribadi tanpa data/agregat orang lain | F6-03, K08-01 | T-16, T-58; F-04; T-66 | Planned bersyarat K-08; state tanpa tugas aktif tetap memberi akses pribadi | Belum ada |
| FR-10 / US-16 | Audit baca-saja, alasan/before-after, redaksi, atomik | F1-10, F1-14, F1-15, F7-01, F7-03, F7-09 | T-17, T-35, T-38, T-43, T-46, T-57, T-59; F-08; T-73 | Fondasi F1-10 lulus; UI F1-14, monitoring F1-15, integrasi/retensi F7-F8 tetap task terkait | [CI/bukti F1-10](evidence/F1-10-audit-service.md) |
| NFR-04 / US-17 | Backup terenkripsi off-server, retensi minimum, restore | F8-05, F8-06, F8-11 | T-18, T-31; prosedur backup_recovery.md; T-73, T-76 | Planned F8; restore/retensi/alert dirinci, tambahan K-11 hanya bila disetujui | Belum ada |
| FR-08 / US-18 | Login username, sesi/forced change, throttle, tanpa remember-me | F1-04, F1-05, F1-06, F8-04, F1-07, F1-08, F1-09, F1-12, F1-13, F1-16, F7-02, F7-07 | T-19, T-21, T-22, T-23, T-36, T-41, T-49, T-54, T-63, T-64, T-65; F-01, F-02, F-05, F-06, F-07; T-72, T-74 | F1-07 disetujui akhir; login/idle/tanpa remember-me F1-08 teruji dengan CI sukses dan checkpoint akhir disetujui 13 November 2026. K-01 F1-09 teruji dengan CI sukses dan checkpoint akhir disetujui 13 November 2026; recovery/2FA serta HTTPS operasional tetap tugas terkait | [Hasil F1-07](evidence/F1-07-final-review.md), [hasil F1-08](evidence/F1-08-final-review.md), [hasil F1-09](evidence/F1-09-final-review.md), [regresi F1-13](#f1-13---regresi-keamanan-dua-panel-14-november-2026) |

### Kebutuhan nonfungsional

| Kebutuhan | Tugas implementasi/verifikasi | Rencana tes/prosedur | Cakupan rencana dan fase | Bukti hasil |
|---|---|---|---|---|
| NFR-01 | F0-01, F0-02, F0-04, F0-05, F0-06, F0-08, F1-02 | T-49; F-01, F-02; smoke/build/versi F0; T-77 | Planned; smoke/build/versi dan pemeriksaan lockfile, kompatibilitas tetap butuh bukti nyata | Parsial F0-02/F0-04/[F0-05](evidence/F0-05-panels.md)/[F0-06](evidence/F0-06-assets.md): stack, koneksi, guest routes dan build/HTTP aset; keamanan/CI/browser belum diuji penuh |
| NFR-02 | F0-03, F0-07, F7-07 | Pemeriksaan repo private, gitignore dan rahasia pada F0-03/F7-07; T-77 | Planned; pemeriksaan repo/rahasia punya prosedur bernomor, bukan disimpulkan dari T-43 | Belum ada |
| NFR-03 | F0-09, F7-11, F8-02, F8-03, F8-07 | T-19 (HTTPS target), T-30, T-32; checklist deployment_guide.md | Planned operasional; hak DB audit wajib juga T-38 | Belum ada |
| NFR-04 | F8-05, F8-06, F8-11 | T-18, T-31; backup_recovery.md; T-73, T-76 | Planned F8; backup/restore/retensi serta alert sintetis, integrasi vendor tetap diverifikasi | Belum ada |
| NFR-05 | F7-03, F8-05, F8-06 | T-17, T-38; prosedur retensi audit F7-03; T-73 | Planned; retensi minimum dan restore audit sintetis dirinci, tidak membuat purge baru | Belum ada |
| NFR-06 | F1-03, F1-04, F1-05, F1-09, F1-10, F1-13, F3-05, F4-07, F5-07, F7-02, F7-03, F7-07, F7-10 | T-14, T-19, T-20, T-38, T-43, T-44, T-47, T-52, T-53, T-57, T-62, T-63, T-64, T-65; F-02, F-03, F-04, F-09; security.md bagian Security acceptance tests; T-67, T-70, T-71, T-72, T-74 | Planned; skenario keamanan/race/rahasia rinci, review teknis mengikuti delegasi pengguna mulai F1-10; bukti negatif/hasil tetap wajib | [Regresi fondasi F1-13](#f1-13---regresi-keamanan-dua-panel-14-november-2026); cakupan mendatang tetap task terkait |
| NFR-07 | F2-05, F7-05 | F-11 dan AC tanggal; checklist design_system.md | Parsial; checklist dasar MVP tetap terbuka | [Verifikasi lanjutan F-11](#verifikasi-lanjutan-f-11--10-desember-2026) |
| NFR-08 | F1-01, F1-03, F2-05, F7-05, F7-06, F7-11 | T-30; pemeriksaan N+1/query/index F7-05 dan performance.md; T-75 | Planned; query-count/N+1 dan payload dirinci tanpa mengarang angka query baru; latency tetap K-05 | Belum ada |
| NFR-09 | F0-04, F0-07, F7-11, F8-03 | T-49, T-30; pemeriksaan isolasi DB/fixture F0-04/F7-11; T-77 | Planned; isolasi fixture/repo/CI tetap wajib, tanpa data nyata pada pengujian | Parsial F0-04: [koneksi dan isolasi MySQL lokal](evidence/F0-04-mysql.md); CI/staging/produksi belum diuji |
| NFR-10 | F0-06, F8-09, F8-10 | T-32; checklist serah terima/runbook/manual; T-72, T-77 | Planned F8; bukti penguasaan akun/runbook dan serah terima tetap pemeriksaan instansi | Belum ada |
| NFR-11 | F0-11, G0, F8-01, F8-08, F8-12 | Pemeriksaan G0/PRD §16 dan inventaris/retensi/prosedur insiden F8-12; T-32 sebagian; T-79 | Planned pemeriksaan manual; kebijakan retensi nonaktif/privasi/hukum dan kontak insiden menunggu Balai | Belum ada |
| NFR-12 | F1-15, F8-05, F8-11 | T-43, T-59; uji alert/error/uptime F8-11; T-76 | Persiapan F1-15 teruji lokal; collector/monitor eksternal, alert target dan backup tetap pending F7/F8 | [Hasil F1-15](#f1-15---log-pelacakan-error-dan-uptime-15-november-2026) |
| NFR-13 | F0-02, F0-07, F7-07, F8-10 | T-42; pemeriksaan lockfile/pembaruan dependensi/CI/runbook; T-77 | Planned; lockfile/CI/pembaruan dependensi/runbook punya prosedur, composer audit tetap T-42 P1 | Parsial [F0-07 lokal](evidence/F0-07-ci.md): audit/format/tes serta konfigurasi; run CI/Dependabot belum terbukti |

### Keputusan dan gerbang

| Keputusan/gerbang | Tugas/penerimaan | Rencana tes/prosedur | Syarat penerapan dan fase | Bukti hasil/keputusan |
|---|---|---|---|---|
| K-01 | F1-09, F1-13, F7-02 | T-19, T-21, T-22, T-23, T-54; F-07 | Planned; dua pembatas/jendela/cooldown/kunci dua panel | [Regresi fondasi F1-13](#f1-13---regresi-keamanan-dua-panel-14-november-2026); cakupan mendatang tetap task terkait |
| K-02 | F3-01, F3-05, DG-2 | T-24, T-25, T-60; T-67, T-68 | Baseline teknis diuji F3; daftar resmi dan konfirmasi wajib/opsional tetap pending Balai | [Bukti F3](#f3---plkb-dan-penugasan-desa-15-november-2026) |
| K-03 | F5-01, F5-02, F5-03, F5-04, F5-07, DG-3 | T-09, T-26, T-27, T-60, T-62; F-09; T-69, T-70 | Baseline prototipe F5 diimplementasikan/diuji; pengesahan format resmi pending DG-3 | [Bukti F5](#f5---kelompok-dan-keanggotaan-poktan-17-november-2026) |
| K-04 | F3-03, F3-07, F4-05, F4-06, F4-08, F4-09, F5-06, F5-09, DG-2 | T-05, T-28, T-29, T-34, T-37, T-45, T-47, T-50, T-51, T-52, T-53 | Cakupan domain PLKB/Wilayah/Poktan lokal F3-F5; konfirmasi baseline pending DG-2/DG-3 | [Bukti F5](#f5---kelompok-dan-keanggotaan-poktan-17-november-2026) |
| K-05 | F7-05, F7-06, F7-11, F8-06, F8-07, F8-09, F8-10 | T-30, T-31, T-32; profil benchmark berversi dan restore/UAT | Baseline uji, bukan SLA; benchmark F7, operasional/restore/UAT F8 | Belum ada |
| K-06 | F4-01, F4-07, DG-2 | T-33, T-60 | Baseline wajib/opsional lulus lokal F4; konfirmasi Balai pending | [Bukti F4](#f4---identitas-kader-dan-penugasan-wilayah-16-november-2026) |
| K-07 | F6-03, F6-04, K08-01 | T-14, T-16, T-40, T-58, T-65; F-04; T-66 | Planned bersyarat K-08; NIK tersamar dan akses tanpa tugas aktif tetap dijaga | Belum ada |
| K-08 | DG-1, F0-05, F0-08, F1-04, F1-13, F1-11, F6-03, F6-04, F6-05, K08-01, F7-04 | T-41, T-49; T-12, T-13, T-14, T-16, T-40, T-58 bersyarat; T-66, T-71 | Keputusan terbuka Balai; fitur pribadi/akun bersyarat, fondasi F0/F1 dan penolakan flag mati tetap wajib | [Regresi fondasi F1-13](#f1-13---regresi-keamanan-dua-panel-14-november-2026); cakupan mendatang tetap task terkait |
| K-09 | F3-06, F4-10, F5-08, F8-08 | T-39, T-50, T-51, T-57, T-60; import_data_awal.md; T-78 | Template PLKB/Kader/kelompok dan relasinya diuji sintetis F3-F5; sumber nyata/pemetaan tetap G0/F8 | [Bukti F5](#f5---kelompok-dan-keanggotaan-poktan-17-november-2026) |
| K-10 | F0-12, F4-09 | T-37, T-50, T-51; F-11 tanggal | Parsial F0-12: WITA dikonfirmasi, helper batas tanggal teruji; transaksi/validasi/tampilan domain masih planned | [Helper, konfigurasi dan CI](evidence/F0-12-timezone.md) |
| K-11 | F8-05, DG-4 | T-18 bersyarat tambahan; backup_recovery.md | Tetap usulan retensi mingguan/bulanan; minimum NFR-04 wajib | Belum ada |
| G0 | F0-11 (permintaan), checklist G0, F8-08, F8-12 | Pemeriksaan berita acara lengkap PRD §16.1; T-79 | Permintaan bukan G0; pemeriksaan berita acara/privasi sebelum data nyata/F8, bukti berizin di luar repo | Belum ada |
| DG-1 | F2-06, DG-1 | Demo wilayah/akun sintetis; catatan keputusan | K-08/kecamatan/zona/metrik adopsi; bukan UAT atau bukti pengujian otomatis | Belum ada |
| DG-2 | F3-05, F4-07, DG-2 | Demo PLKB/Kader/tanggal/koreksi | F3 dan F4 selesai teknis; demo dan konfirmasi K-02/K-04/K-06 pending Balai | [Bukti teknis F4](#f4---identitas-kader-dan-penugasan-wilayah-16-november-2026), bukan bukti demo |
| DG-3 | F5-07, DG-3 | Demo kelompok/anggota/kode SIGA | Konfirmasi K-03/opsi PLKB, tanpa mengarang kode resmi | Belum ada |
| DG-4 | F6-06, K08-01, DG-4 | Demo Register/dashboard/akun jika aktif; T-71 | Kelompok Kader selesai/ditunda tertulis; kanal password dikonfirmasi, ekspor/cetak hanya pertanyaan bukan fitur | Belum ada |

**Gerbang pelaporan:** F7-04/F7-08 memeriksa cakupan dan bukti seluruh baris fitur yang berlaku; F8-07/F8-13 memeriksa seluruh P0 yang berlaku sebelum go-live. Baris berlabel parsial/celah tidak boleh dianggap tercakup penuh hanya karena ID tes tercantum. Prosedur manual harus memiliki langkah/expected result/pelaksana/bukti nyata, tanpa perlu mengarang hasil atau ID tes baru pada pemetaan ini.


## Matriks pengujian

Seluruh T-01–T-79, termasuk T-11a/T-11b, masih **planned/belum dijalankan**. Perubahan baseline K-01–K-11 harus diikuti revisi expected result; bukti benchmark/restore/UAT tidak dapat diganti asumsi. Ambang dibaca dari konfigurasi/PRD §11.

| ID | Referensi | Skenario dan hasil yang diharapkan | Prioritas | Status |
|---|---|---|---|---|
| T-01 | US-01 | Admin dapat lihat referensi nasional, tidak dapat mengubahnya via UI/endpoint | P0 | Lulus cakupan F2 lokal; lihat [bukti F2](#f2---wilayah-nasional-dan-rwrt-15-november-2026) |
| T-02 | US-01 | RW unik per Desa, RT unik per RW; penonaktifan data terpakai tidak memutus FK | P0 | Lulus cakupan F2 lokal; lihat [bukti F2](#f2---wilayah-nasional-dan-rwrt-15-november-2026) |
| T-03 | US-02 | NIK Kader 16 digit unik. Domisili baru atau perubahan domisili di luar Bati-Bati serta penugasan di luar kecamatan operasional ditolak | P0 | Lihat [konsolidasi F7](#konsolidasi-f7--21-november-2026) |
| T-04 | US-03 | Dua PPKBD aktif per Desa / dua Sub PPKBD aktif per RW / dua penugasan Wilayah aktif per Kader ditolak | P0 | Belum dijalankan |
| T-05 | US-04 | Pergantian atomik, alasan dan histori tetap, overlap ditolak | P0 | Belum dijalankan |
| T-06 | US-05 | Maksimal satu Poktan aktif/Kader; transfer lintas jenis menyimpan histori | P0 | Lulus cakupan lokal F1/F5; [Bukti F5](#f5---kelompok-dan-keanggotaan-poktan-17-november-2026) |
| T-07 | US-06 | PLKB M:N Desa; pasangan aktif duplikat ditolak | P0 | Lulus lokal F3; [bukti](#f3---plkb-dan-penugasan-desa-15-november-2026) |
| T-08 | US-07 | Nonaktif PLKB ditolak jika masih ada tugas aktif | P0 | Lulus lokal F3; [bukti](#f3---plkb-dan-penugasan-desa-15-november-2026) |
| T-09 | US-08 | Kelompok per jenis: kode SIGA manual unik, Desa wajib, RT mensyaratkan RW | P0 | Lulus cakupan lokal F1/F5; [Bukti F5](#f5---kelompok-dan-keanggotaan-poktan-17-november-2026) |
| T-10 | US-09 | Nonaktif kelompok ditolak jika anggota aktif; delete historis ditolak | P0 | Lulus cakupan lokal F1/F5; [Bukti F5](#f5---kelompok-dan-keanggotaan-poktan-17-november-2026) |
| T-11 | US-10 | Register mengecualikan entri batal pada semua filter; bawaan hanya akhir NULL; filter Berakhir hanya akhir non-NULL; Semua memuat kedua status sah, reset kembali Aktif. Satu baris per periode keanggotaan; histori kelompok nonaktif tetap ada; status akun tidak menyaring keanggotaan. Semua filter tetap sesuai jenis submenu dan sumber master, termasuk request Livewire dimodifikasi; Kader/non-Admin dan seluruh upaya mutasi ditolak backend | P0 | Belum dijalankan |
| T-11a | US-10/FR-07 | Kolom Register memuat nama Kader, NIK tersamar (NIK lengkap tidak muncul pada tampilan atau payload Register), nama/kode kelompok, Desa/Kelurahan lokasi kelompok, status, tanggal mulai dan akhir dari periode terkait. Fixture domisili Kader berbeda dengan Desa kelompok dan beberapa periode membuktikan sumber data benar; akhir NULL tampil `—` | P0 | Belum dijalankan |
| T-11b | US-10/FR-07 | Register secara bawaan diurutkan nama Kader A–Z pada filter Aktif/Berakhir/Semua dan tiap jenis; nama sama diurutkan ID keanggotaan menaik. Fixture berurutan acak, nama sama dan beberapa periode membuktikan urutan benar serta pagination tanpa baris terlewat/berulang pada dataset tetap | P0 | Belum dijalankan |
| T-12 | US-11 `[K-08]` | Akun Kader hanya dari identitas yang belum punya akun; username unik | P0 | Belum dijalankan |
| T-13 | US-12 `[K-08]` | Reset password paksa ganti; akun nonaktif mencabut sesi; audit | P0 | Belum dijalankan |
| T-14 | US-13 `[K-08]` | Kader A tidak bisa mengakses data Kader B termasuk IDOR | P0 | Belum dijalankan |
| T-15 | US-14 | Dashboard Admin agregat sesuai fixture | P1 | Belum dijalankan |
| T-16 | US-15 `[K-08]` | Dashboard Kader hanya informasi sendiri | P0 | Belum dijalankan |
| T-17 | US-16 | Audit baca-saja, mencatat alasan/perubahan, tanpa password | P0 | Belum dijalankan |
| T-18 | US-17 | Backup terenkripsi off-server, minimum 7 harian NFR-04 tersedia dan restore teruji; tambahan K-11 hanya diuji sebagai kewajiban bila disetujui Balai dengan keputusan tercatat. K-11 belum disetujui dicatat sebagai usulan, bukan kegagalan minimum NFR-04 atau bukti passed tambahan | P0 | Belum dijalankan |
| T-19 | US-18 | HTTPS, session idle 30 menit, throttle sesuai K-01 | P0 | Belum dijalankan |
| T-20 | US-03/US-05/US-06 | Dua Admin membuat dua penugasan/keanggotaan yang saling konflik pada Kader/target/pasangan sama: tepat satu berhasil, tidak ada aktif ganda/overlap sah, histori/audit atomik. Aturan ini khusus dua pembuatan konflik; pembatalan vs pengganti mengikuti hasil serial sah T-47/T-52/T-53 | P0 | PLKB F3/Wilayah F4 lulus lokal; Poktan tetap F5. Lihat bukti F3/F4 di bawah. |
| T-21 | K-01 | Username sama gagal sampai ambang per-identitas dalam jendela waktu → Percobaan berikutnya ditunda selama cooldown; pulih otomatis | P0 | Belum dijalankan |
| T-22 | K-01 | Gagal lintas username dari IP sama sampai ambang per-IP → IP ditunda, termasuk username tak dikenal | P0 | Belum dijalankan |
| T-23 | K-01 | Login sukses, IP bersama, dan nama pengguna berbeda → Reset hanya counter identitas sukses; tidak ada enumerasi akun | P0 | Belum dijalankan |
| T-24 | K-02 | PLKB tanpa NIP dan dua PLKB dengan NIP sama → Tanpa NIP diterima; NIP non-null duplikat ditolak | P0 | Lulus lokal F3; [bukti](#f3---plkb-dan-penugasan-desa-15-november-2026) |
| T-25 | K-02 | Hilangkan satu per satu field wajib PLKB → Semua input tidak valid ditolak backend | P0 | Lulus lokal F3; [bukti](#f3---plkb-dan-penugasan-desa-15-november-2026) |
| T-26 | K-03 | Kode SIGA sama, kode berawalan nol, kode >100 karakter → Duplikat ditolak; nol depan dipertahankan; >100 ditolak | P0 | Lulus cakupan lokal F1/F5; [Bukti F5](#f5---kelompok-dan-keanggotaan-poktan-17-november-2026) |
| T-27 | K-03 | Nama kelompok sama namun kode berbeda → Boleh simpan dengan peringatan; RT tanpa RW ditolak | P0 | Lulus F5 lokal: peringatan dan simpan nama sama/kode berbeda, RT tanpa RW ditolak oleh service/impor/constraint. [Bukti F5](#f5---kelompok-dan-keanggotaan-poktan-17-november-2026) |
| T-28 | K-04 | Fixture historis: penugasan lama mulai H, pengganti mulai H+1 dengan H+1 tidak melewati hari ini zona Balai → berhasil dengan akhir lama H. Pengganti mulai H yang sama ditolak pada alur ganti otomatis; backdating tetap diperiksa dan overlap ditolak. H bukan otomatis hari ini; tanggal masa depan ditolak sesuai T-50 | P0 | Belum dijalankan |
| T-29 | K-04 | Transfer Poktan dan penugasan PLKB bertabrakan → Riwayat aman; pasangan/periode yang overlap ditolak | P0 | Lulus cakupan lokal F1/F5; [Bukti F5](#f5---kelompok-dan-keanggotaan-poktan-17-november-2026) |
| T-30 | K-05/F7-11/F7-06 | Staging terpisah pada hosting target sudah diverifikasi isolasi/smoke test, beban dan fixture sintetis sesuai K-05 → Catat identitas lingkungan, runtime/resource, versi aplikasi, perbedaan konfigurasi, p95 daftar/dashboard/simpan dan 5xx. Bukti F7-11 wajib sebelum benchmark; hosting tidak tersedia = blocked, bukan passed dari hasil lokal | P1 | Belum dijalankan |
| T-31 | K-05 | Backup harian + pemulihan ke staging → Verifikasi target RPO dan RTO K-05; laporkan hasil nyata | P0 | Belum dijalankan |
| T-32 | K-05 | UAT dan serah terima operasional → Kecamatan, penanggung jawab, provider/domain, kanal kredensial dan persetujuan tercatat | P0 | Belum dijalankan |
| T-33 | K-06 | Hilangkan satu per satu field wajib identitas Kader; tanggal lahir di masa depan → Semua ditolak backend; field opsional kosong diterima | P0 | Belum dijalankan |
| T-34 | FR-03 | Pindahkan Kader dari PPKBD Desa A ke Sub PPKBD RW B; target baru sudah berpetugas → Pemindahan atomik dengan H-1; bila target terisi, ditolak dengan pesan jelas; riwayat utuh | P0 | Lulus lokal F4: transfer lintas peran/RW, target terisi ditolak tanpa perubahan parsial. |
| T-35 | FR-10 | Koreksi NIK Kader → Audit memuat NIK tersamar + hash; NIK lengkap tidak ada di audit/log | P0 | Fondasi F1-10 lulus; cakupan modul/hosting target mengikuti task terkait ([bukti](evidence/F1-10-audit-service.md)) |
| T-36 | FR-08 | Login dengan username; upaya reset via email → Login username berfungsi di kedua panel; tidak ada alur reset email; pesan error generik | P0 | Belum dijalankan |
| T-37 | K-10 | Pergantian penugasan di sekitar tengah malam pada zona Balai → "Hari ini" dan H-1 mengikuti zona Balai, bukan UTC | P0 | Lulus cakupan Wilayah F4: sebelum/tepat tengah malam WITA dan H-1; lihat bukti F4. |
| T-38 | FR-10 | UPDATE/DELETE audit ditolak model/service dan raw SQL dengan akun runtime MySQL/hosting target (keduanya wajib). Runtime tidak punya DDL/kemampuan menonaktifkan pengaman; INSERT/SELECT audit tetap berjalan. Akun migration/restore/pemeliharaan terpisah, tidak tersedia bagi aplikasi. Hosting tidak mendukung = blocker, bukan passed model-only; audit gagal tetap rollback mutasi kritis T-57 | P0 | Fondasi F1-10 lulus; cakupan modul/hosting target mengikuti task terkait ([bukti](evidence/F1-10-audit-service.md)) |
| T-39 | K-09 | Impor CSV sintetis: dry-run, commit, ulang, baris invalid, NIK duplikat → Dry-run tidak menulis; commit valid; ulang idempoten; baris invalid dilaporkan tanpa data parsial; aturan domain sama seperti UI | P0 | Belum dijalankan |
| T-40 | K-07 | Kader mengirim perubahan identitas/kontak via request/Livewire → Ditolak server-side | P0 `[K-08]` | Belum dijalankan |
| T-41 | K-08 | `KADER_PANEL_ENABLED` mati → `/kader` tidak tersedia; role Kader tidak dapat masuk; `/admin` tidak terpengaruh | P0 | Lulus fondasi F1-13, MySQL lokal 14 November 2026; lihat hasil F1-13 |
| T-42 | NFR-13 | CI menjalankan `composer audit` → Tidak ada kerentanan terbuka tanpa catatan keputusan | P1 | Belum dijalankan |
| T-43 | NFR-12 | Log/pelacak error saat validasi gagal pada form NIK/password → Tidak ada nilai NIK/password di log | P0 | Belum dijalankan |
| T-44 | US-04/F4-06 | Non-Admin (termasuk Kader), request HTTP/Livewire dimodifikasi, atau Admin tanpa alasan: pembatalan ditolak backend, data/audit tidak berubah | P0 | Lulus lokal F4: service, alasan wajib dan penolakan komponen Livewire yang sudah mounted setelah aktor berganti ke Kader. |
| T-45 | US-03/04 | Pembatalan Admin mempertahankan ID/tanggal/histori berlabel Dibatalkan, waktu/alasan/aktor/before-after diaudit; tidak aktif/mengisi target/agregat; pengganti boleh memakai tanggal entri batal tanpa konflik palsu, konflik entri sah tetap ditolak; delete/restore batal ditolak | P0 | Lulus cakupan penugasan F4; agregat dashboard tetap F6. |
| T-46 | FR-10 | Paksa kegagalan penulisan audit: seluruh pembatalan rollback, posisi tetap sesuai keadaan awal | P0 | Lulus lokal F4: audit failure rollback seluruh mutasi, termasuk cancel/transfer/replace. |
| T-47 | FR-03 | Dua koneksi/proses MySQL nyata dengan penghalang sinkronisasi: pembatalan dan penugasan pada Kader/target sama serentak; hasil setara urutan serial, tidak ada aktif ganda/overlap sah, histori/audit atomik. Penugasan dapat ditolak bila memperoleh lock sebelum pembatalan; kedua operasi boleh berhasil bila pembatalan lebih dahulu | P0 | Lulus lokal F4: dua worker MySQL/barrier/lock-wait, kedua urutan serial. |
| T-48 | Schema 4.10 | Constraint MySQL nyata: generated UNIQUE hanya untuk akhir NULL dan batal NULL; alasan wajib saat batal; entri batal tidak menghalangi pengganti, dua baris aktif sah tetap ditolak | P0 | Lulus lokal F1/F4 pada MySQL nyata melalui CoreDomainSchemaTest dan konkurensi F4. |
| T-49 | F0/F1/K-08 | F0 smoke kerangka flag aktif; F1 fixture sintetis menguji aktif/mati, akses silang HTTP/Livewire, status akun, IDOR, forced change dan throttle dua panel. Flag mati menolak login/sesi Kader, Admin tetap berfungsi | P0 | Lulus fondasi F1-13, MySQL lokal 14 November 2026; endpoint modul mendatang tetap diuji saat tersedia |
| T-50 | K-04/K-10 | Untuk Wilayah, PLKB–Desa dan Poktan: tanggal mulai besok ditolak backend pada pembuatan, pergantian/perpindahan yang relevan, koreksi dan impor, termasuk request Livewire dimodifikasi; tidak ada data/audit mutasi parsial. Hari ini dan masa lalu diterima bila aturan domain lain terpenuhi. Uji batas tengah malam dengan waktu terkendali di zona Balai | P0 | Belum dijalankan |
| T-51 | K-04/K-10 | Pada Wilayah, PLKB–Desa dan Poktan, tanggal akhir besok ditolak backend pada pengakhiran, koreksi dan impor, termasuk request dimodifikasi; tidak ada data/audit mutasi parsial. Tanggal akhir hari ini/masa lalu diterima bila tidak sebelum mulai dan aturan domain lain terpenuhi. Akhir hari ini tidak dihitung aktif administratif tetapi tetap inklusif dalam histori/overlap. Uji sekitar tengah malam zona Balai dengan waktu terkendali | P0 | Belum dijalankan |
| T-52 | FR-04/F5-09 | Non-Admin, alasan kosong dan request HTTP/Livewire dimodifikasi ditolak tanpa mutasi. Pembatalan Admin mempertahankan ID/relasi/tanggal, label histori Dibatalkan dan audit aktor/alasan/before-after; kegagalan audit rollback. Aktif/agregat/konflik/Register semua filter mengecualikan entri batal; pengganti boleh memakai periodenya bila tidak konflik entri sah. Edit relasi/delete/restore batal ditolak. Constraint MySQL membuktikan generated UNIQUE mengecualikan batal dan tetap menolak dua aktif sah; alasan batal wajib. Dua proses MySQL bersinkronisasi menguji pembatalan vs penugasan/transfer pada Kader sama: hasil setara urutan serial sah, histori dan audit utuh. Uji negatif dahulu dan review manusia sebelum implementasi | P0 | Lulus cakupan domain/Livewire/constraint/konkurensi F5; seluruh filter Register/agregat dashboard tetap F6. [Bukti F5](#f5---kelompok-dan-keanggotaan-poktan-17-november-2026) |
| T-53 | FR-05/F3-07 | Lihat [AC rinci](#t-53) — Pembatalan penugasan PLKB | P0 | Belum dijalankan |
| T-54 | FR-08/K-01 | Lihat [AC rinci](#t-54) — Normalisasi, karakter dan panjang username | P0 | Belum dijalankan |
| T-55 | FR-01/F2-03 | Lihat [AC rinci](#t-55) — Keunikan nomor RW/RT | P0 | Lulus cakupan F2 lokal; lihat [bukti F2](#f2---wilayah-nasional-dan-rwrt-15-november-2026) |
| T-56 | FR-01/F2-04 | Lihat [AC rinci](#t-56) — Status RT dan RW induk | P0 | Lulus cakupan F2 lokal; lihat [bukti F2](#f2---wilayah-nasional-dan-rwrt-15-november-2026) |
| T-57 | FR-10/F1-10 | Lihat [AC rinci](#t-57) — Rollback mutasi kritis bila audit gagal | P0 | Fondasi F1-10 lulus; cakupan modul/hosting target mengikuti task terkait ([bukti](evidence/F1-10-audit-service.md)) |
| T-58 | K-07/F6-04 [K-08] | Lihat [AC rinci](#t-58) — NIK pada panel Kader | P0 | Belum dijalankan |
| T-59 | FR-10/F1-10 | Lihat [AC rinci](#t-59) — Redaksi telepon/alamat pada audit | P0 | Fondasi F1-10 lulus; cakupan modul/hosting target mengikuti task terkait ([bukti](evidence/F1-10-audit-service.md)) |
| T-60 | PRD §5/K-02/K-03/K-06/F1-03 | Field opsional NULL, teks kosong dan whitespace disimpan NULL lewat service/UI/Livewire/command/impor; omission update parsial mempertahankan nilai, pengosongan eksplisit menghapus menjadi NULL. Nilai 0/false tidak dianggap kosong, password/rahasia tidak dinormalisasi oleh aturan ini. Field wajib/wajib bersyarat kosong tetap ditolak. Audit membandingkan nilai ternormalisasi sebelum redaksi: NULL ↔ input kosong bukan perubahan bisnis; terisi ↔ kosong berubah. Verifikasi nullability kamus data dengan MySQL nyata dan tidak ada mutasi parsial saat validasi gagal | P0 | Belum dijalankan |
| T-61 | FR-01/F2-04 | RW dengan RT anak atau referensi operasional/histori/batal tidak boleh berpindah Desa; RT direferensikan tidak boleh berpindah RW, termasuk kelompok nonaktif. Uji service/HTTP/Livewire dimodifikasi/command impor yang tersedia: ditolak tanpa perubahan parsial atau pemindahan histori. RW tanpa anak/referensi dan RT tanpa referensi boleh dipindah bila target aktif/hierarki/kecamatan/nomor unik valid; konflik ditolak. Edit tanpa perubahan induk tetap mengikuti validasi biasa. Uji akses non-Admin dan pertahankan ID/relasi/lokasi historis; RW/RT teks domisili Kader tidak ikut aturan FK ini | P0 | Lulus cakupan F2 lokal; lihat [bukti F2](#f2---wilayah-nasional-dan-rwrt-15-november-2026) |
| T-62 | FR-06/F1-03/F5-03 | Lihat AC rinci T-62: composite FK Desa-RW/RT-RW dan CHECK RT memerlukan RW, validasi backend, enforcement MySQL nyata; RW/RT tetap opsional | P0 | Lulus cakupan lokal F1/F5; [Bukti F5](#f5---kelompok-dan-keanggotaan-poktan-17-november-2026) |
| T-63 | FR-08/F1-03/F1-04 | MySQL raw INSERT/UPDATE menolak Kader tanpa kader_id, Admin berkader_id, kader_id tak ada, identitas dipakai dua akun dan role di luar admin/kader/NULL. Admin tanpa kader_id dan Kader dengan identitas valid unik diterima jika syarat DB lain terpenuhi. CHECK/FK/UNIQUE terbukti enforced saat flag aktif/mati. Backend menolak kombinasi invalid serta pemalsuan role/kader_id/ownership HTTP/Livewire; tidak ada UI tambah Admin atau data parsial. Tes negatif otorisasi dahulu dan review manusia dua checkpoint | P0 | Belum dijalankan |
| T-64 | FR-08/US-18/F1-12 | Lihat AC rinci T-64: otorisasi offline recovery Admin, semua sesi lama dicabut, login baru/forced change, audit atomik, kegagalan storage sesi dan isolasi pengguna lain | P0 | F1-12 lulus dengan fixture sintetis; prosedur operasional tetap F8 ([bukti](evidence/F1-12-admin-recovery.md)) |
| T-65 | FR-08/K-07/F1-07/F6-04 | Pada sesi normal, Admin/Kader wajib password lama benar, password baru minimal 12 dan konfirmasi. Kosong/salah/konfirmasi tidak cocok ditolak backend tanpa perubahan password/flag; ID akun/state HTTP/Livewire dipalsukan tidak mengubah akun lain. Jalur valid mengubah hanya password sendiri, nilai rahasia/hash tidak bocor ke audit/log/notifikasi. Forced change tetap terpisah; akses Kader flag mati ditolak, fitur pribadi ditunda hanya atas K-08 tertulis, fondasi sintetis tetap diuji. Tes negatif dahulu dan review manusia dua checkpoint | P0 | Fondasi F1-07 teruji MySQL/HTTP/Livewire; review akhir disetujui 13 November 2026. Integrasi Profil Saya F6-04 tetap tugas terkait; [bukti](evidence/F1-07-final-review.md) |
| T-66 | FR-08/US-13/US-15/K-08/K08-01 | Lihat AC rinci T-66: Kader aktif tanpa tugas aktif tetap mengakses profil/riwayat sendiri | P0 | Belum dijalankan |
| T-67 | FR-01/FR-02/FR-05/FR-06/F2-06/F3-05/F4-07/F5-07 | Lihat AC rinci T-67: hard-delete data belum terpakai vs dependensi/histori | P0 | RW/RT F2, PLKB F3, Kader F4 dan kelompok F5 lulus lokal; [Bukti F5](#f5---kelompok-dan-keanggotaan-poktan-17-november-2026) |
| T-68 | FR-05/US-07/F3-03/F3-04/F3-05 | Lihat AC rinci T-68: pengakhiran tugas PLKB aktual, alasan/tanggal/aktor dan rollback | P0 | Belum dijalankan |
| T-69 | FR-06/FR-10/US-09/F5-04/F5-07 | Lihat AC rinci T-69: koreksi kode kelompok sukses/gagal dengan alasan dan audit, ID/histori tetap | P0 | Koreksi kode/alasan/audit/rollback F5; integrasi Register tetap F6. [Bukti F5](#f5---kelompok-dan-keanggotaan-poktan-17-november-2026) |
| T-70 | FR-04/FR-06/US-09/F5-07 | Lihat AC rinci T-70: tambah anggota vs nonaktif kelompok dengan dua proses MySQL | P0 | Lulus cakupan lokal F1/F5; [Bukti F5](#f5---kelompok-dan-keanggotaan-poktan-17-november-2026) |
| T-71 | FR-08/US-11/US-12/F1-11/F6-05 | Lihat AC rinci T-71: password sementara hanya pada hasil sukses sekali, bukan refresh/state/log | P0 | Belum dijalankan |
| T-72 | FR-08/US-18/F1-06/F8-04 | Lihat AC rinci T-72: provisioning Admin melalui prosedur aman tanpa kredensial default/UI | P0 | Belum dijalankan |
| T-73 | FR-10/NFR-05/F7-03/F8-06 | Lihat AC rinci T-73: retensi audit minimum dua tahun dan verifikasi pemulihan sintetis | P0 | Belum dijalankan |
| T-74 | NFR-06/F1-05/F7-02/F7-07 | Lihat AC rinci T-74: CSRF, output XSS, input SQLi serta error tanpa rahasia | P0 | Belum dijalankan |
| T-75 | NFR-08/F7-05 | Lihat AC rinci T-75: query-count/N+1, pagination dan payload pilihan wilayah | P1 | Belum dijalankan |
| T-76 | NFR-12/F1-15/F8-05/F8-11 | Lihat AC rinci T-76: kegagalan backup/error/uptime dan bukti alert sintetis | P0 | Belum dijalankan |
| T-77 | NFR-01/NFR-02/NFR-13/F0-03/F0-07/F7-07/F8-10 | Lihat AC rinci T-77: repo private/rahasia/lockfile/CI/dependency-update dan runbook; hasil composer audit dicatat terpisah sebagai T-42 P1 | P0; composer audit: T-42 P1 | Belum dijalankan |
| T-78 | K-09/F3-06/F4-10/F5-08/F8-08 | Lihat AC rinci T-78: rencana parameterisasi impor per berkas dari template K-09 | P0 | Template PLKB/Kader/kelompok beserta relasinya diuji sintetis F3-F5; sumber nyata tetap F8/G0; [Bukti F5](#f5---kelompok-dan-keanggotaan-poktan-17-november-2026) |
| T-79 | NFR-11/G0/F8-12 | Lihat AC rinci T-79: verifikasi inventaris/otorisasi/retensi/prosedur insiden dengan simulasi | P0 | Belum dijalankan |

## Acceptance criteria rinci

### T-24/T-25 — Validasi dan CRUD PLKB

**Status:** planned. Pada service/UI/Livewire F3-01/F3-05, create/update PLKB dengan data sintetis valid memenuhi field wajib K-02; NIK tepat 16 digit unik, NIP opsional NULL atau unik bila terisi. Hilangkan field wajib satu per satu, kirim NIK salah panjang/non-digit/duplikat, NIP duplikat dan enum/field input terbatas yang tidak sesuai keputusan sebenarnya: tolak backend tanpa perubahan parsial. Update rekaman sendiri tanpa konflik tidak ditolak sebagai duplikat; nilai opsional kosong menjadi NULL. Detail/list sesuai sumber data dan NIK tersamar pada daftar; non-Admin/IDOR/mutasi role ditolak. Tidak mengarang pilihan resmi PLKB atau regex nomor resmi; referensi belum tersedia mengikuti baseline teks tervalidasi. Audit aksi sensitif mengikuti FR-10; hard-delete T-67 dan pengakhiran T-68 diuji terpisah pada MySQL.

### T-66 — Kader tanpa penugasan aktif

**Status/metode:** planned; feature + Filament/Livewire pada fixture sintetis (F6-03/F6-04/K08-01). Saat flag aktif, akun Kader aktif dengan (a) belum pernah bertugas, (b) hanya histori berakhir, (c) hanya entri batal, dan (d) salah satu kategori Wilayah/Poktan masih aktif tetap dapat membuka dashboard/profil/riwayat sendiri. Ringkasan kosong diberi state jelas, histori sah/batal tetap sesuai aturan, tanpa menjadikan ketiadaan tugas sebagai penolakan login. NIK tetap tersamar; URL/state milik Kader lain dan mutasi identitas/kontak ditolak. Akun nonaktif atau flag mati tetap ditolak beserta sesi lama. Fitur pribadi hanya ditunda atas K-08 tertulis; fondasi sintetis flag mati/aktif tetap wajib. Bukti: respons/komponen dan snapshot domain tersamar, bukan data nyata.

### T-67 — Penghapusan dan perlindungan dependensi/histori

**Status/metode:** planned; feature/Livewire dan constraint MySQL pada F2-06/F3-05/F4-07/F5-07. Parameterkan RW, RT, PLKB, Kader dan kelompok. Admin dapat menghapus entri yang benar-benar belum memiliki anak/dependensi/histori; entri yang direferensikan harus ditolak, termasuk RT anak RW, akun Kader, penugasan/keanggotaan aktif, berakhir atau batal serta kelompok nonaktif. Tidak boleh cascade menghilangkan identitas/histori atau menganggap batal sama dengan belum dipakai. Uji request delete/bulk action yang tersedia dan ID dipalsukan; non-Admin ditolak. Untuk operasi yang wajib diaudit, sukses memiliki audit tanpa rahasia dan kegagalan audit rollback. Raw delete parent MySQL ditolak FK sesuai skema. Penolakan tidak menonaktifkan/memindahkan/merusak relasi; audit historis tetap dapat ditelusuri. Tidak menambah fitur bulk/delete/restore yang belum ada.

### T-68 — Pengakhiran tugas PLKB yang benar-benar terjadi

**Status/metode:** planned; service/feature/Livewire dan MySQL F3-03/F3-04/F3-05. Fixture PLKB memiliki dua Desa binaan: akhiri satu pasangan dengan tanggal valid dan alasan non-kosong; tanggal asli/ID/relasi tetap, hanya periode sasaran berakhir, aktor berasal dari Admin autentikasi dan waktu/alasan/before-after ada di audit. Pasangan lain tetap aktif sehingga nonaktif PLKB masih ditolak; setelah seluruh tugas sah aktif selesai, nonaktif boleh sesuai aturan. Tanggal sebelum mulai/masa depan, alasan kosong, ID/pasangan lain dimanipulasi dan non-Admin ditolak tanpa mutasi parsial. Pengakhiran aktual tidak mengisi dibatalkan_at. Paksa audit gagal untuk membuktikan rollback. Hasil bukti meliputi baris domain/audit tersamar, bukan hanya notifikasi UI.

### T-69 — Koreksi kode kelompok dan audit sukses

**Status/metode:** planned; service/feature/Livewire/MySQL F5-04/F5-07. Admin mengoreksi kode sintetis dengan alasan: kode baru tersimpan sebagai teks/nol depan terjaga, ID kelompok/jenis/lokasi serta ID dan riwayat keanggotaan tetap. Audit merekam aktor, alasan dan kode lama/baru. Kode duplikat, kosong, terlalu panjang, alasan kosong, non-Admin atau ID/jenis submenu palsu ditolak tanpa mutasi. Paksa INSERT audit gagal: kode dan seluruh relasi tetap keadaan awal. Jangan membuat kode otomatis atau regex SIGA resmi; fixture memakai kode sintetis yang jelas. Uji jalur tampilan Register tetap membaca entitas/keanggotaan sama sesudah koreksi.

### T-70 — Tambah anggota bersamaan dengan nonaktif kelompok

**Status/metode:** planned; dua koneksi/proses MySQL nyata dengan penghalang sinkronisasi F5-07. Mulai dari kelompok aktif tanpa anggota aktif dan Kader memenuhi syarat. Kendalikan dua urutan: (1) tambah anggota commit dahulu → nonaktif kelompok ditolak; (2) nonaktif kelompok commit dahulu → penambahan anggota ditolak. Tidak ada hasil akhir kelompok nonaktif dengan anggota aktif sah, histori/audit hilang atau data parsial. Validasi harus dibaca ulang setelah lock, bukan hasil form/snapshot lama; urutan lock semua service terkait direview manusia sebelum implementasi. Uji negatif dahulu; deadlock/timeout tak tertangani bukan bukti passed. Tidak mengubah aturan nonaktif menjadi pengakhiran anggota otomatis.

### T-71 — Password sementara sekali tampil setelah commit

**Status/metode:** planned; service/feature/Filament/Livewire pada pembuatan/reset akun Kader F1-11/F6-05. Hasil sukses setelah commit boleh menampilkan password sementara hanya sekali kepada Admin berwenang; database hanya hash, audit tidak memuat password/hash/token. Refresh, navigasi ulang, render ulang komponen atau inspeksi state/properti tersembunyi sesudah hasil pertama tidak mengungkap ulang rahasia. Non-Admin, Kader atau ID akun lain dimanipulasi tidak memperoleh password sementara. Paksa audit/transaksi gagal: tidak ada password ditampilkan/disalurkan, akun/password/flag tidak berubah. Password sementara sukses memicu forced change dan reset mencabut sesi lama sesuai kebijakan; jangan menjadikan tombol tampil/sembunyi password input sebagai izin menyimpan rahasia di state/history. Periksa respons/log/pelacak error memakai rahasia sintetis saja. Kanal penyerahan diuji melalui prosedur yang disetujui DG-4; jika belum ditetapkan, bagian operasional itu pending keputusan, bukan passed atau alasan mengirim pesan nyata saat tes.

### T-72 — Provisioning Admin aman

**Status/metode:** planned; pengujian command/seeder dan pemeriksaan prosedur F1-06, verifikasi target F8-04. Pada DB sintetis, jalankan prosedur resmi yang telah dirancang/review: akun ber-role Admin, kader_id NULL, username ternormalisasi unik dan password hash, tanpa kredensial default yang dibagikan/hard-coded. Jika memakai password sementara, forced change berlaku. Input invalid, duplikat atau kegagalan audit tidak meninggalkan akun parsial atau rahasia di output log/exception/fixture repo. Tidak ada route/UI publik tambah Admin atau role Pimpinan; request manipulasi role tidak dapat memprovisikan Admin. Verifikasi pemilihan DB target dan penguasaan akun oleh instansi melalui rujukan bukti aman pada F8, bukan menulis kredensial asli di repo. Prosedur penambahan Admin teknis/recovery tetap mengikuti otorisasi terpisah; tes ini tidak melarang fixture dua Admin atau menciptakan UI akun Admin baru. Bukti aktual perintah mengikuti implementasi/paket terpasang, belum ada perintah aplikasi yang diklaim berjalan.

### T-73 — Retensi audit minimal dua tahun

**Status/metode:** planned; tes konfigurasi/prosedur retensi, query MySQL dan restore sintetis F7-03/F8-06. Gunakan waktu terkendali dan audit sintetis tepat sebelum/pada/setelah usia dua tahun: data yang belum mencapai minimum tidak boleh hilang karena pemeliharaan aplikasi, pembaruan akun atau pemangkasan backup tujuh harian. Runtime tetap tidak boleh menghapus/mengubah audit T-38. Jika ada mekanisme pemeliharaan terotorisasi, tinjau aturan retensinya dan buktikan tidak menghapus di bawah minimum; tidak perlu membuat fitur purge baru dan tidak mewajibkan penghapusan tepat usia dua tahun. Backup/restore sintetis memuat audit historis beserta metadata versi HMAC, actor snapshot dan relasi yang masih relevan, tanpa menulis ulang audit. Catat bukti hasil restore dan akses kunci sesuai prosedur; rotasi/retensi versi kunci yang belum disepakati tetap dicatat pending, bukan diuji sebagai kebijakan karangan.

### T-74 — CSRF, output XSS, input SQLi dan error

**Status/metode:** planned; HTTP/Livewire dan browser bila perlu pada F1-05/F7-02/F7-07, memakai middleware/proteksi versi paket nyata (jangan mengandalkan middleware yang dinonaktifkan saat feature test). Mutasi tanpa token CSRF sah ditolak tanpa perubahan domain/audit parsial; sesi dan otorisasi tetap wajib meskipun token sah. Teks sintetis menyerupai script pada field teks yang menerima teks ditampilkan escaped pada tabel/detail/audit/notifikasi, tidak dieksekusi; field dengan format terbatas ditolak sesuai validatornya. Input menyerupai SQL pada login/search/filter/ID tidak melewati autentikasi, ownership atau query dan tidak merusak data; jangan mengharuskan semua teks bebas ditolak hanya karena mengandung kata SQL. Error produksi tidak menampilkan stack trace/config/kredensial/NIK lengkap/password. Jalankan kedua panel sesuai flag; catat expected/actual tanpa payload PII/rahasia. Tidak menambah endpoint atau melonggarkan validasi domain untuk tes.

### T-75 — Query count, N+1 dan pagination

**Status/metode:** planned P1; profiling query dan komponen F7-05 dengan MySQL/Filament/Livewire terpasang. Gunakan fixture dan ukuran halaman sama, bandingkan daftar Kader/PLKB/kelompok/Register/Audit Log serta relationship select pada volume data kecil dan profil K-05. Catat SQL count/pola query, ukuran payload dan kondisi cache; deteksi query relasi berulang per baris/N+1, daftar yang memuat semua baris, atau pilihan wilayah nasional dimuat penuh. Pagination/filter/search bekerja server-side tanpa data lintas role/jenis bocor; hasil dashboard tetap cocok fixture. Uji bertambahnya baris per halaman secara terkendali untuk membedakan eager load dari satu query relasi per baris. Jangan mengarang ambang jumlah query baru atau menyatakan kinerja meningkat sebelum bukti; target latency tetap T-30/K-05 dan angka query aktual menjadi baseline implementasi.

### T-76 — Alert backup, pelacakan error dan uptime

**Status/metode:** planned; integration/configuration F1-15/F8-05/F8-11 memakai backup sintetis, fake transport/sink uji dan monitoring sandbox. Simulasikan gagal dump/enkripsi/upload: status gagal dan waktu tercatat tanpa secret/PII, alarm diterima sink/tujuan uji berizin, backup gagal tidak ditandai sukses atau menyebabkan versi baik dipangkas sebelum backup terbaru diverifikasi. Uji jalur backup sukses dan pemeriksaan integritas terpisah T-18/T-31. Picu error aplikasi sintetis untuk memeriksa pelacak error/redaksi; simulasikan endpoint uptime sandbox tersedia/tidak tersedia lalu verifikasi deteksi sesuai konfigurasi. Catat alat, jadwal/tujuan/metode yang benar-benar dipilih dan bukti penerimaan; jika vendor/kanal belum dipilih, bagian integrasi target pending, bukan passed. Tidak mengirim pesan nyata tanpa otorisasi dan tidak menetapkan SLA/durasi alarm baru.

### T-77 — Repository, rahasia dan rantai pasok

**Status/metode:** planned; pemeriksaan repo/CI/konfigurasi/runbook F0-03/F0-07/F7-07/F8-10. Buktikan repo private dari pengaturan berizin, .gitignore dan daftar tracked files tidak memuat .env/kredensial/backup/dump/CSV sumber/PII nyata; .env.example hanya placeholder. Gunakan canary rahasia sintetis di lokasi uji untuk membuktikan mekanisme pemeriksaan yang dipilih, jangan menanam kredensial nyata. Lockfile versi aktual tersedia, setup/CI memakai versi terkunci dan menjalankan pemeriksaan yang benar-benar dikonfigurasi (termasuk composer audit T-42). Konfigurasi pembaruan dependensi otomatis dan runbook patch memiliki penanggung jawab/prosedur yang ditetapkan; bukti job/hasil audit ditinjau, temuan rentan tidak dihapus agar lulus. Bagian privasi/kepemilikan repo adalah syarat wajib; composer audit mengikuti prioritas T-42 P1. Jangan mengarang nama skrip/hasil CI atau menjadikan repo private sebagai pengganti pemeriksaan rahasia.

### T-78 — Parameterisasi impor per template

**Status/metode:** planned; command/service + MySQL F3-06/F4-10/F5-08, data nyata F8-08 hanya setelah G0. Gunakan tujuh template sintetis import_data_awal.md: rw_rt.csv, plkb.csv, penugasan_plkb.csv, kader.csv, penugasan_kader_wilayah.csv, kelompok.csv, keanggotaan_poktan.csv. Per template, uji dry-run tanpa perubahan DB termasuk audit, commit valid melalui service yang sama, pengulangan tidak menggandakan domain, baris invalid menggagalkan seluruh berkas, FK/hierarki/status/tanggal/overlap serta NULL/nomor ternormalisasi sesuai aturan terkait. NIK/NIP/kode/nomor tetap teks dan nol depan terjaga; akun login tidak dibuat. Audit mutasi commit memakai aktor system:import/alasan yang ditetapkan, tanpa NIK/telepon/alamat lengkap/password pada laporan/log. Uji header/format/tanggal/boolean sesuai template, pemetaan CSV ke skema dan dependensi urutan berkas; keputusan pemetaan/backdating yang belum lengkap dicatat blocker sebelum implementasi importer terkait, bukan diisi asumsi atau memperluas schema. Verifikasi penyimpanan terbatas dan penghapusan sumber/laporan sintetis mengikuti SOP; penerimaan sumber nyata memerlukan bukti terpisah Balai.

### T-79 — Inventaris privasi dan simulasi prosedur insiden

**Status/metode:** planned; pemeriksaan administratif/manual F8-12, bukan klaim kepatuhan hukum otomatis. Dengan dokumen kosong/rujukan berizin dan insiden sintetis, cek inventaris field/tujuan/akses/lokasi penyimpanan/retensi/koreksi/penghapusan terhadap PRD §16.2, termasuk konflik retensi dengan histori/audit minimum. Pastikan G0 lengkap diverifikasi sebelum data nyata; F0-11 selesai saja tidak cukup. Lakukan tabletop insiden: peran yang dihubungi, bukti waktu kejadian, langkah penahanan, pemulihan dan pencatatan tindak lanjut harus dapat dijalankan sesuai prosedur yang disetujui. Kebijakan retensi nonaktif, dasar/otorisasi pemrosesan, kontak/kanal dan penelaahan hukum yang belum diputuskan tetap pending konfirmasi Balai; jangan mengarang nama, tenggat hukum, hasil persetujuan atau menyimpan PII/berita acara bertanda tangan di repo/percakapan. Bukti berupa rujukan aman, pelaksana/tanggal/hasil aktual dan persetujuan instansi yang benar-benar tersedia, bukan test passed hanya karena templat ada.

### T-65 — Sesi setelah perubahan password sukarela

**Status:** fondasi F1-07 telah diuji dengan sesi database MySQL nyata/terenkripsi dan beberapa perangkat/akun; checkpoint akhir manusia disetujui pengguna pada 13 November 2026. [Bukti aktual](evidence/F1-07-final-review.md). Siapkan beberapa sesi sintetis akun Admin/Kader terkait dan satu sesi akun lain. Setelah perubahan sukarela valid serta password+audit commit, ID sesi pelaku berubah, ID lama ditolak, sesi pelaku tetap dapat mengakses fitur dengan keadaan autentikasi terbaru dan semua sesi lain akun terkait ditolak pada HTTP/Livewire. Akun lain tetap aktif; idle 30 menit/remember-me tidak dilonggarkan. Injeksi kegagalan validasi/audit tidak mengubah password atau merevokasi sesi; injeksi kegagalan penghapusan storage pascacommit tetap menolak sesi lain/ID lama. Sesi pelaku tidak boleh dipulihkan memakai ID lama atau pengecualian pada reset/recovery darurat T-64. Uji dua role pada fondasi sintetis, fitur pribadi Kader bersyarat K-08. Tes negatif dahulu, review manusia dua checkpoint sesuai session driver/paket terpasang.

### T-64 — Pemulihan Admin darurat dan revokasi sesi

**Referensi/status:** P0, FR-08/US-18/F1-12; fondasi sintetis lulus pada F1-12, lihat [bukti dan batas](evidence/F1-12-admin-recovery.md). Gunakan 2 Admin sintetis dan beberapa sesi/perangkat untuk Admin yang dipulihkan. Recovery hanya lewat prosedur teknis dengan bukti otorisasi offline yang dipersyaratkan; tanpa otorisasi sesuai prosedur ditolak, tidak ada endpoint publik/role Pimpinan. Sesudah commit akun+audit, semua sesi lama Admin terkait ditolak pada HTTP/Livewire, termasuk form ganti password; password lama ditolak, login baru memakai password sementara wajib mengganti sebelum fitur. Sesi Admin lain tetap berlaku. Injeksi kegagalan audit membuktikan password/status/audit rollback dan sesi lama tidak dicabut; injeksi kegagalan penghapusan storage sesi pascacommit tetap tidak membolehkan sesi lama digunakan. Tidak ada password sementara/token di audit/log/berita acara atau remember-me. Catat uji mekanisme revokasi sesuai session driver terpasang serta bukti prosedural otorisasi yang aman, tanpa nama/PII nyata. Tes negatif dahulu dan review manusia sebelum implementasi serta sebelum Done.

### T-62 — Constraint lokasi kelompok dan validasi backend

**Referensi/status:** P0, FR-06/F1-03/F5-03, belum dijalankan. Pada MySQL nyata, raw INSERT/UPDATE kelompok dengan RW milik Desa lain, RT milik RW lain, RT terisi tetapi RW NULL, atau FK tidak ada ditolak composite FK/CHECK; Desa NULL ditolak. Desa valid saja, Desa+RW valid tanpa RT, dan Desa+RW+RT valid diterima jika aturan DB lain terpenuhi. Verifikasi RESTRICT/NO ACTION dan candidate key/FK tipe/collation identik. Uji HTTP/Livewire/service/command relevan untuk kombinasi sama; backend menolak hierarki/status aktif/kecamatan invalid walau FK ada. Tidak boleh data parsial atau cascade perubahan histori. RW/RT opsional tetap opsional; enforcement CHECK dibuktikan pada versi MySQL terpilih, bukan SQLite. Area otorisasi/locking/audit tetap mengikuti tes negatif dan review manusia.

### T-20/T-47/T-52/T-53 — Hasil konkurensi sesuai jenis operasi

**Status:** belum dijalankan. Pada dua proses/koneksi MySQL nyata dengan penghalang sinkronisasi, uji kedua urutan lock yang dikendalikan untuk pembatalan vs pengganti: pembatalan commit dahulu memungkinkan keduanya berhasil jika entri pengganti valid; pembuatan diperiksa dahulu saat konflik masih ada boleh ditolak, pembatalan tetap berjalan sah. Dua pembuatan yang saling konflik tetap tepat satu berhasil. Verifikasi keadaan akhir, histori, audit dan tidak ada aktif ganda/overlap sah; jangan menganggap deadlock/timeout tak tertangani atau dua kegagalan akibat setup sebagai bukti integritas lulus. Operasi ditolak karena aturan domain tidak meninggalkan mutasi parsial. Terapkan pada Wilayah/PLKB/Poktan sesuai constraint masing-masing.

### T-19 — Tanpa Ingat saya

**Status:** fondasi F1-08 diuji HTTP/Livewire/MySQL; checkpoint akhir manusia disetujui 13 November 2026 ([bukti](evidence/F1-08-final-review.md)). K-01 dan prosedur reset/pemulihan/hosting tetap tugas terkait. Pada kedua panel dengan fixture sintetis/flag sesuai, tidak ada opsi Ingat saya dan tidak diterbitkan cookie/token remember-me. Login HTTP/Livewire dengan parameter remember=true dimodifikasi tidak mengaktifkan persistensi. Dengan waktu terkendali, sesi yang berakhir atau idle 30 menit tidak dipulihkan cookie/token remember-me dan membutuhkan kredensial baru; uji juga logout, reset password dan nonaktif akun. Request biasa/Livewire tetap ditolak ketika sesi tidak sah. Flag mati tetap menolak Kader. Ini pengujian autentikasi kritis: tes negatif dahulu dan review manusia dua checkpoint.

### T-35 — Kunci HMAC audit NIK

**Status:** fondasi F1-10 diuji; integrasi CRUD modul berikutnya tetap task terkait. Dengan NIK/kunci sintetis, audit memuat NIK tersamar + HMAC + ID versi kunci non-rahasia tanpa NIK/kunci lengkap. HMAC deterministik untuk nilai/kunci sama dan berubah bila NIK/kunci berubah; perubahan APP_KEY dengan kunci audit tetap tidak mengubah HMAC (uji helper/konfigurasi terisolasi, bukan klaim sesi terenkripsi tetap valid). Tanpa kunci audit atau konfigurasi tidak valid, mutasi yang memerlukan HMAC rollback dan tidak memakai APP_KEY/kunci backup/hash tanpa kunci/NIK lengkap sebagai fallback. Verifikasi DB mentah/respons/log tidak memuat rahasia; metadata versi tidak menimpa histori saat konfigurasi versi berubah. Uji negatif dahulu, review teknis sesuai delegasi pengguna mulai F1-10.

### T-21/T-22 — Cooldown login tetap

**Jendela hitung tetap:** dengan waktu terkendali, kegagalan pertama membuka jendela 15 menit per kunci identitas/IP. Kegagalan selanjutnya tidak menggeser akhir; uji sebelum/tepat/sesudah expiry, termasuk jumlah di bawah ambang: kegagalan lama hilang dan kegagalan baru menjadi hitungan pertama. Picu ambang mendekati akhir jendela: cooldown tetap berlangsung 15 menit dari ambang tercapai, melewati akhir jendela bila perlu. Selama cooldown tidak ada jendela baru untuk pembatas itu; sesudahnya kegagalan baru memulai jendela baru. Uji lintas panel/variasi username dan login sukses yang mereset identitas tetapi tidak IP; pembatas lain tetap independen. Fondasi K-01 telah diuji pada F1-09; checkpoint akhir disetujui 13 November 2026 ([bukti](evidence/F1-09-final-review.md)).

**Status:** fondasi K-01 diuji pada F1-09; checkpoint akhir disetujui 13 November 2026. Dengan waktu terkendali, picu blokir identitas lalu IP dan simpan waktu mulai/akhir masing-masing. Lakukan percobaan selama blokir pada kedua panel: semuanya ditolak tanpa menggeser akhir cooldown. Uji tepat sebelum, tepat pada dan sesudah expiry; pembatas yang selesai menerima percobaan dengan penghitung jendela baru, bukan diblokir ulang oleh kegagalan sebelum/selama blokir. Jika pembatas lain masih aktif dengan expiry berbeda, akses tetap ditolak dan waktu akhirnya tidak diubah. Verifikasi independensi identitas/IP, normalisasi username dan kunci bersama lintas panel. Tes negatif dahulu dan review manusia sebelum implementasi serta sebelum Done.

### T-30 — Batas waktu respons HTTP/Livewire

**Prasyarat profil skenario:** pada F7 sebelum eksekusi, verifikasi profil berversi berisi halaman/aksi tersedia, bobot operasi dalam kategori baca/tulis, data sasaran dan urutan aktivitas, tanggal/revisi aplikasi serta keputusan K-08. Cocokkan dengan K-05 yang disepakati; profil belum lengkap/tercatat tidak boleh menghasilkan klaim siap/passed. Perubahan baseline harus punya keputusan tercatat. Rincian operasi sengaja difinalkan saat F7, bukan dikarang pada tahap dokumentasi. Belum dijalankan.

**Komposisi role:** verifikasi 5 Admin + 15 Kader saat panel aktif, atau 20 Admin hanya saat ditunda tertulis K-08 dan flag mati; catat keputusan/flag/akun sintetis. K-08 belum diputuskan bukan bukti penundaan. Semua perubahan data dilakukan Admin, Kader hanya membaca miliknya; jadwal tetap memenuhi bobot global 80/20 tanpa menganggap proporsi role sebagai proporsi aktivitas atau memberi akses tambahan pada Kader. Belum dijalankan.

**Jeda antaraktivitas:** verifikasi setiap pengguna simulasi menunggu acak seragam 2–5 detik setelah aktivitas sukses/gagal, pada fase pemanasan/pengukuran. Bukti memuat konfigurasi distribusi/algoritme/seed dan timestamp aktivitas; jeda harus di luar timer request p50/p95, tidak memperpanjang fase 15 menit atau menggantikan cooldown K-01. Belum dijalankan.

**Campuran aktivitas:** verifikasi satu profil gabungan berbobot 80% aktivitas baca/20% perubahan data berjalan pada fase pengukuran sama, total 20 pengguna serentak. Persentase memakai jumlah aktivitas bisnis, bukan pengguna/request; satu aktivitas dapat menghasilkan beberapa request. Periksa jadwal berbobot 80/20 dan laporkan jumlah aktivitas terjadwal/dicoba/berhasil/gagal per kategori, tanpa menghapus kegagalan atau menghitung hanya yang sukses. Latency request tetap per jenis operasi. Pembagian operasi dalam kategori difinalkan pada F7 sebelum eksekusi sesuai profil skenario berversi; mutasi hanya Admin, akses Kader bersyarat flag/ownership. Belum dijalankan.

**Durasi dan expected result fase:** pemanasan 5 menit, kemudian pengukuran 15 menit dengan 20 pengguna serentak (K-05). Bukti mencakup waktu mulai/akhir tiap fase, kondisi cache, jumlah sampel per operasi dan error masing-masing fase. p50/p95 dan rasio HTTP 5xx penerimaan hanya dari fase pengukuran; pastikan tag/filter fase tidak memasukkan pemanasan atau membuang error pengukuran. Kegagalan pemanasan tetap dilaporkan, bukan disamarkan sebagai passed. Belum dijalankan.

**Status:** belum dijalankan. Pengukuran dari klien mulai request dikirim sampai seluruh respons diterima, mencakup jaringan/server/transfer; bukan TTFB atau durasi server saja. Simpan definisi metrik, alat dan kondisi jaringan. Hitung p50/p95 request awal dan tiap jenis operasi Livewire terpisah; jangan gabungkan sampelnya. Bandingkan dengan target terkait K-05, tanpa mengubah angka target/beban. Log/APM hanya pendukung diagnosis; rendering/aset/waktu pembaruan UI diperiksa terpisah pada F7-05 tanpa ambang UI numerik yang belum disepakati.

<a id="t-53"></a>

### T-53 — Pembatalan penugasan PLKB

**Referensi/status:** P0, FR-05/F3-07, belum dijalankan.

non-Admin, alasan kosong dan request HTTP/Livewire dimodifikasi ditolak tanpa mutasi. Pembatalan Admin mempertahankan ID/relasi/tanggal/histori Dibatalkan; audit aktor/alasan/before-after atomik, kegagalan audit rollback. Batal tidak dihitung aktif/agregat/konflik atau menghalangi nonaktif PLKB; pengganti tetap tunduk pada status petugas dan konflik entri sah. Edit relasi/delete/restore batal ditolak. Constraint MySQL membuktikan alasan wajib, UNIQUE mengizinkan pengganti dan menolak pasangan aktif sah ganda. Dua proses MySQL bersinkronisasi menguji pembatalan vs penugasan pasangan sama serta penugasan vs nonaktif PLKB: hasil setara urutan serial sah, tanpa tugas aktif pada PLKB nonaktif, histori/audit utuh. Tes negatif dahulu, review manusia sebelum implementasi.

<a id="t-54"></a>

### T-54 — Normalisasi, karakter dan panjang username

**Referensi/status:** P0, FR-08/K-01, belum dijalankan.

provisioning/create/update menyimpan username huruf kecil setelah trim spasi tepi. `KaderAni`, `kaderani` dan ` kaderani ` tidak dapat menjadi akun berbeda (validasi backend dan constraint MySQL nyata). Pada panel sesuai role, variasi tersebut dengan password benar masuk ke akun sama; akses silang tetap ditolak. Variasi tersebut, termasuk username tidak dikenal dan percobaan lintas panel, memakai counter limiter identitas yang sama; tidak dapat menghindari ambang K-01. Password tidak diubah kapitalisasi/spasinya oleh normalisasi username. Uji negatif limiter dahulu, termasuk request Livewire dimodifikasi; review manusia area kritis.

**karakter username:** `kader.ani`, `ani_01`, `kader-02` diterima bila syarat lain terpenuhi; username kosong/setelah trim kosong, spasi tengah, aksen, emoji, `@` dan karakter di luar ASCII a-z/0-9/./_/- ditolak backend tanpa menghapus/transliterasi karakter. Uji provisioning/create/update/login dua panel serta request Livewire dimodifikasi. Constraint karakter dan UNIQUE diuji dengan MySQL nyata. Kegagalan login input invalid tetap generik dan dihitung oleh pembatas IP K-01; password tidak dibatasi oleh whitelist username.

**panjang username:** panjang setelah normalisasi 2 dan 31 ditolak; 3 dan 30 diterima bila syarat lain terpenuhi. Uji spasi tepi agar panjang dihitung setelah trim; provisioning/create/update/login dan request HTTP/Livewire dimodifikasi tidak dapat melewati validasi atau memotong input agar cocok dengan akun lain. Verifikasi VARCHAR(30) dan constraint panjang MySQL nyata; input 31 karakter dengan awalan sama seperti akun 30 karakter tidak boleh login sebagai akun tersebut. Login gagal tetap generik dan tercakup limiter IP; password tidak dibatasi 30 karakter oleh aturan username.

<a id="t-55"></a>

### T-55 — Keunikan nomor RW/RT

**Referensi/status:** P0, FR-01/F2-03, lulus pada cakupan F2 lokal; lihat bukti F2 di bawah.

RW 1/01/001 dalam Desa sama dan RT 1/01/001 dalam RW sama ditolak sebagai duplikat, termasuk spasi tepi, create/update dan request Livewire dimodifikasi serta jalur impor yang tersedia. Nomor setara pada induk berbeda diterima bila aturan lain terpenuhi. Format tampilan nol depan tetap tersimpan tanpa mengubah kunci relasi. UPDATE rekaman sendiri tanpa konflik diterima; pemindahan ke induk yang sudah memiliki nomor setara ditolak. Constraint MySQL nyata dan dua proses paralel pada induk/nomor setara membuktikan hanya satu entri tersimpan, tanpa data parsial. Tidak menerapkan normalisasi ini pada kode wilayah/SIGA atau RW/RT domisili Kader.

<a id="t-56"></a>

### T-56 — Status RT dan RW induk

**Referensi/status:** P0, FR-01/F2-04, lulus pada cakupan RW/RT F2 lokal; integrasi pilihan lokasi modul berikutnya tetap diuji pada fase terkait.

fixture satu RW dengan RT aktif dan RT nonaktif. Nonaktifkan RW: kedua status RT tidak berubah; RT aktif sekalipun tidak muncul sebagai pilihan operasional baru dan ID yang dipaksakan lewat HTTP/Livewire atau jalur impor yang tersedia ditolak backend tanpa data parsial. Aktifkan RW kembali: hanya RT berstatus aktif layak dipilih; RT nonaktif tetap nonaktif. Histori/relasi lama tetap terlihat sesuai otorisasi dan penugasan/keanggotaan tidak berakhir otomatis. Uji validasi ulang saat RW dinonaktifkan setelah form dibuka. RW/RT teks domisili Kader tidak ikut terkena aturan ini.

<a id="t-57"></a>

### T-57 — Rollback mutasi kritis bila audit gagal

**Referensi/status:** P0, FR-10/F1-10; fondasi diuji pada F1-10, integrasi modul berikutnya tetap task terkait.

injeksikan kegagalan INSERT audit untuk tiap service mutasi kritis: pembuatan/pergantian/transfer/pengakhiran/pembatalan/koreksi penugasan atau keanggotaan, koreksi NIK/kode, provisioning/create/update username/reset password/status akun dan impor. Seluruh perubahan domain rollback, termasuk histori/password/status; tidak ada audit/data parsial, password sementara tidak muncul di respons/log, sesi lama tidak dicabut dan notifikasi tidak dikirim sebelum commit. Uji lewat service serta jalur HTTP/Livewire/command yang relevan pada MySQL. Buktikan audit sinkron, tidak diantrekan atau exception-nya ditelan. Uji sukses menulis domain+audit bersama, serta kegagalan efek eksternal setelah commit ditangani terpisah tanpa klaim rollback; akses akun nonaktif/forced change tetap diblokir pada HTTP/Livewire. Tes negatif dahulu, review teknis sesuai delegasi pengguna mulai F1-10.

<a id="t-58"></a>

### T-58 — NIK pada panel Kader

**Referensi/status:** P0, K-07/F6-04, fitur pribadi bersyarat K-08, belum dijalankan.

dengan flag aktif, dashboard/profil/riwayat Kader sendiri menampilkan NIK sintetis tersamar (6 awal + 4 akhir, tengah disamarkan); NIK lengkap tidak muncul pada HTML, respons awal/Livewire, state publik/tersembunyi, pesan validasi atau notifikasi. Aksi/request dimodifikasi untuk membuka NIK penuh atau detail/edit Admin ditolak backend tanpa kebocoran. Admin berwenang dapat melihat NIK lengkap pada detail/edit dan mengisi input baru pada form tambah; daftar/Register/audit tetap tersamar. Flag mati tetap menolak panel/request/sesi Kader tanpa bocor NIK. Bila fitur pribadi ditunda tertulis K-08, catat bagian yang ditunda; pengujian Admin serta penolakan flag mati tetap wajib.

<a id="t-59"></a>

### T-59 — Redaksi telepon/alamat pada audit

**Referensi/status:** P0, FR-10/F1-10; fondasi diuji pada F1-10, integrasi modul berikutnya tetap task terkait.

perubahan telepon/alamat sintetis pada Kader, PLKB dan kelompok/ketua melalui service/UI/Livewire/command relevan hanya menyimpan nilai tersamar serta boolean berubah di JSON audit. Verifikasi DB mentah, tampilan/payload audit dan log/pelacak error: tanpa nilai lengkap pada before/after, metadata atau alasan bebas. Telepon maksimal 4 digit terakhir, kurang dari 4 digit disamarkan seluruhnya; alamat terisi menjadi `[alamat disamarkan]`. Uji NULL (termasuk input kosong setelah normalisasi)/terisi, perubahan dengan 4 digit akhir sama dan dua alamat berbeda yang hasil maskernya sama: berubah tetap true; nilai tidak berubah false. Data operasional asli tidak diubah oleh redaksi. Request untuk membuka nilai lengkap dari audit ditolak/tidak tersedia. Tes negatif dahulu, review teknis sesuai delegasi pengguna mulai F1-10.

## Pengujian Filament dua panel (planned, belum dijalankan)

| ID | Skenario | Expected |
|---|---|---|
| F-01 | Admin masuk `/admin`, Kader masuk `/kader` bila flag aktif | Akun aktif valid sukses; bila flag mati akses Kader ditolak |
| F-02 | Admin ke `/kader`, Kader ke `/admin` | Ditolak meski telah login di panel lain |
| F-03 | Kader membuka URL/resource Admin dan menembakkan aksi Livewire/Admin lewat request modifikasi | Ditolak server-side; tidak bocor data |
| F-04 | Kader mengubah ID pada URL/query/Livewire state | Hanya profil dan riwayat miliknya sendiri |
| F-05 | Akun nonaktif saat sesi aktif | Sesi dicabut; permintaan berikutnya ditolak |
| F-06 | Password sementara baru setelah dibuat/reset | Tidak bisa mengakses resource sebelum ubah password |
| F-07 | Gagal login berulang pada kedua panel | Throttle K-01 per identitas dan IP berlaku |
| F-08 | Admin Resource buat/edit penuh, Register dan Audit Log READ-only | CRUD sesuai Policy; mutasi pada view-only ditolak backend |
| F-09 | Group BKB/BKR/BKL/UPPKA/PIK-R memanipulasi jenis pada request Livewire | Jenis yang tersimpan harus sesuai context tervalidasi |
| F-10 | Penggantian Kader dengan request serentak dari dua sesi Admin | Tidak terjadi overlap; histori/audit atomik |
| F-11 | UI mobile dan state validasi/loading Filament | Umpan balik jelas, tanpa submit ganda yang merusak data |

**AC tambahan F-11 — tanggal (parsial):** tanggal sintetis pada tabel/detail/riwayat/Register kedua panel tampil sebagai `3 November 2026` dengan nama bulan Indonesia lengkap dan hari tanpa nol depan; uji hari/bulan berbeda dan nilai kosong `—`. Timestamp audit tetap memuat jam zona Balai K-10. Format DATE tersimpan tidak berubah; date picker/input tetap valid dan tidak mewajibkan ketikan nama bulan. Uji desktop/mobile serta perbedaan zona untuk timestamp tanpa menggeser DATE yang tidak berjam; panel Kader bersyarat aktif dan flag mati tetap ditolak.

**AC tambahan F-11 — keyboard/label/status/responsif (parsial):** pada kedua panel sesuai flag, jalankan login, navigasi menu, pencarian/filter/pagination, form create/edit penuh, aksi konfirmasi dan form password dengan keyboard; fokus terlihat, urutannya dapat diikuti dan tidak terjebak. Label field/penanda wajib serta pesan validasi terhubung dengan input dan dapat dipahami tanpa menebak warna; status Aktif/Nonaktif/Dibatalkan memiliki teks. Saat validasi gagal, error terbaca dan dapat dicapai; saat loading/simpan, umpan balik jelas dan submit ganda tidak merusak data. Periksa layout desktop/mobile pada browser sasaran K-05, tabel panjang, teks/error dan date picker agar kontrol utama tetap dapat diakses. Catat perangkat/browser/langkah/expected/actual serta bukti sintetis. Target MVP adalah checklist dasar NFR-07: keyboard, fokus terlihat/tidak terjebak, label/error jelas, status bertulisan dan layout responsif; seluruh langkah wajib diuji dan penghalang alur utama diperbaiki. Kontras/fokus tetap diperiksa sesuai design_system tanpa klaim standar/sertifikasi formal; perubahan ke target formal memerlukan keputusan kebutuhan tersendiri, bukan blocker definisi MVP saat ini.

Jalankan tes komponen yang tersedia pada versi Livewire/Filament terpasang dan feature test HTTP; tes concurrency memakai MySQL asli. Semua status tetap **belum diuji**.

## Exit criteria dan pelaporan

- **Bukti F0-11 dan G0 terpisah:** verifikasi F0-11 memakai bukti permintaan tersampaikan; G0 tetap belum terpenuhi sampai berita acara lengkap PRD §16.1 diverifikasi. Pengujian/pengembangan sintetis boleh lanjut tanpa G0; sebelum data nyata/F8 periksa bukti G0, bukan hanya checkbox F0-11. Catat rujukan bukti di lokasi berizin tanpa data pribadi/kredensial di repo. Ini pemeriksaan gerbang administratif, bukan klaim tes aplikasi passed.
- **F7:** seluruh P0 fitur/integritas/keamanan untuk F0–F7 yang berlaku harus lulus; uji constraint/konkurensi memakai MySQL. Keamanan fitur tidak boleh dipindahkan menjadi pekerjaan F8.
- **F8:** tutup seluruh P0 operasional, backup/restore, verifikasi pada hosting target dan UAT sebelum go-live. T-18, T-31 dan T-32 ditargetkan F8. T-19 dipisahkan buktinya: idle session/throttle fitur pada F1/F7, HTTPS target pada F8; uji keamanan di lingkungan target tetap wajib F8.
- Matriks hasil memuat ID/bagian skenario, fase target, applicability (termasuk keputusan K-08), status, perintah/pelaksana dan bukti. Bagian F8 yang belum dijalankan saat F7 tetap berstatus belum dijalankan; jangan menandai keseluruhan skenario gabungan passed dari bukti sebagian. Penundaan fase tidak menurunkan prioritas P0 atau menghapus kewajibannya sebelum rilis.
- Semua P0 yang berlaku lulus sebelum go-live (fitur Kader hanya bila aktif; penolakan flag mati tetap wajib), tidak ada bug otorisasi/kebocoran data terbuka.
- Setiap kegagalan dicatat: ID, langkah reproduksi, expected/actual, tingkat risiko, perbaikan, retest.
- Demo DG-1..DG-4 dicatat (tanggal, peserta, temuan, keputusan). UAT memerlukan tanggal, pelaksana, bukti, dan persetujuan instansi. Belum boleh menulis 'lulus' sebelum diuji.

## Perintah pengujian

Scaffold Laravel, phpunit.xml dan tes contoh sudah tersedia. F0-04 mengalihkan runner dari SQLite ke MySQL testing db_sikad_balai_testing, terpisah dari development db_sikad_balai. Kredensial/key testing berada pada .env.testing lokal yang diabaikan Git; .env.testing.example hanya placeholder. Server variables pada XML mengunci target APP_ENV/DB_CONNECTION/DB_DATABASE/DB_URL untuk pembacaan Laravel/Dotenv, termasuk bila environment proses tercemar.

Tes DatabaseConnectionTest membaca metadata koneksi tanpa migration/record pribadi. Kegagalan awal expected mysql/actual sqlite, perbaikan prioritas $_SERVER dan hasil aktual dicatat pada [bukti F0-04](evidence/F0-04-mysql.md). Setelah formatter dan dengan environment proses yang diarahkan ke production/SQLite/development, php artisan test --compact menghasilkan 3 passed (8 assertions), exit 0. Ini hanya suite awal (contoh Unit/HTTP dan tes koneksi), bukan kelulusan matriks T/F. Pada akhir F0-04 testing masih nol tabel (F1-02 kini menjalankan migration referensi pada DB testing); constraint/konkurensi harus dibangun dan diuji memakai MySQL pada tugas terkait.

Jalankan cakupan paling sempit dengan `php artisan test --compact tests/Feature/DatabaseConnectionTest.php` atau filter yang relevan. Runner langsung Windows: `php vendor/phpunit/phpunit/phpunit` (vendor/bin/phpunit juga tersedia). Skrip composer test membersihkan cache konfigurasi lalu menjalankan php artisan test; skrip itu belum dijalankan pada F0-04. Untuk checkout baru, siapkan .env.testing dari template dan kredensial lokal sesuai README. Run CI pertama F0-07 gagal pada PHPUnit dan detail log masih menunggu akses; backup/restore tetap sandbox terpisah F8.

### Hasil fondasi panel F0-05

PanelFoundationTest menambah tiga tes tanpa akun/record: guest-route Admin tetap tersedia saat flag mati, kedua login/redirect tersedia saat flag aktif, serta konfigurasi discovery terpisah dan Kader tanpa Resources. Red awal 2 gagal/1 lulus; setelah implementasi 3 passed/21 assertions. Suite sesudah Pint: 6 passed/29 assertions, exit 0. [Bukti F0-05](evidence/F0-05-panels.md) juga memuat route:list flag aktif/mati. Flag server dipulihkan pada teardown dan aplikasi diboot ulang tiap skenario.

Ini cakupan parsial fondasi F0 pada T-49/F-01, bukan kelulusan keamanan dua panel atau seluruh skenario T/F. Tidak melakukan login/membuat User; canAccessPanel/role/status, Policies, username, throttle, forced change, sesi lama dan akses silang HTTP/Livewire tetap F1 dengan checkpoint manusia. Build/browser F0-06/F0-08 tetap belum selesai.

### Hasil build/server F0-06

npm.cmd run build berhasil exit 0 (Vite 7.3.7, 61 modul). Server Artisan loopback memakai --env=testing dan flag Kader aktif; pemeriksaan HTTP aktual pada /, /admin/login, /kader/login serta 12 asset CSS/JS lokal dan 7 font lokal menghasilkan 200. [Bukti F0-06](evidence/F0-06-assets.md) memuat perintah, output, manifest dan cleanup server. Tidak mengubah source aplikasi atau menjalankan PHPUnit ulang; suite 6 tes/29 assertion tetap bukti F0-05. Browser visual/eksekusi JS, HMR, keamanan pengguna dan seluruh skenario T/F belum diluluskan oleh pemeriksaan HTTP ini.

### Persiapan CI F0-07 (run GitHub pending)

Workflow lokal memisahkan job formatter, tes/build dengan service MySQL 8.0.30 dan audit Composer; Dependabot mingguan untuk Composer/npm/Actions. Pemeriksaan lokal: Pint --repair passed, composer validate valid, audit locked advisories/abandoned kosong dan PHPUnit 6 passed/29 assertions. YAML dan review kode selesai. [Bukti F0-07](evidence/F0-07-ci.md).

Belum ada commit/push/run GitHub, sehingga F0-07 tetap belum selesai dan T-42/T-77 tidak dinyatakan passed dari hasil lokal. Dependabot memerlukan file di default branch; konfigurasi saja bukan bukti PR pembaruan sudah berjalan. Tidak menambah dependency/tes artifisial atau menggunakan data/credential produksi.

### Hasil CI pertama setelah push F0-07

Tujuh commit F0-01 sampai F0-07 sudah di-push ke fase/F0-07-ci. [Run 43147099320](https://github.com/imda23/sikad_balai_batibati/actions/runs/43147099320), commit ddef531: PHP formatting success, Composer audit success, PHPUnit and assets failure pada langkah Run PHPUnit. Hasil lokal 6 tes/29 assertion tidak dipakai untuk meluluskan CI. Log pengguna kemudian menunjukkan dua kegagalan panel Kader. Penyebab direproduksi dengan KADER_PANEL_ENABLED=false di file environment: Dotenv memuat ulang nilai file ketika refreshApplication. Baseline server variable PHPUnit mencegah penimpaan override tes. Tes panel 3 passed/21 assertions dan suite 6 passed/29 assertions dengan fixture environment yang sama; run hosted setelah fix masih pending. T-42 memiliki bukti job audit berhasil pada run ini, tetapi keseluruhan F0-07/T-77 belum lulus. Tidak melemahkan tes atau menebak perbaikan. [Bukti rinci](evidence/F0-07-ci.md).

### Hasil CI setelah perbaikan flag PHPUnit

[Run 43166518872](https://github.com/imda23/sikad_balai_batibati/actions/runs/43166518872), commit a18748a4147adda566233195e427837f0e1e3539: completed/success. Job PHP formatting (131009555451), Composer audit (131009555812), PHPUnit and assets (131009555837) seluruhnya success. Hasil ini menggantikan status pending F0-07 sebelumnya. Bukti hosted membuktikan workflow tugas ini, bukan kelulusan seluruh matriks T-77 atau fitur keamanan F1.

### Smoke test F0-08

Tes fondasi yang sudah ada dijalankan ulang tanpa duplikasi: `php artisan test --compact tests/Feature/PanelFoundationTest.php` exit 0, 3 passed/21 assertions. Mencakup flag aktif/mati, kedua login, redirect tamu dan pemisahan discovery. `npm.cmd run build` exit 0, 61 modul. [Bukti output](evidence/F0-08-smoke.md). Tidak meluluskan uji browser atau keamanan pengguna F1, termasuk keseluruhan T-41.

### Konfigurasi wilayah F0-10

BalaiConfigurationTest membuktikan kode operasional string 63.01.05 dan override environment sintetis 00.00.00. Red: 2 failed/2 assertions; green terarah: 2 passed/2 assertions. Setelah Pint, php artisan test --compact: 8 passed/31 assertions, exit 0. [Bukti](evidence/F0-10-wilayah.md). Tidak menggantikan constraint/otorisasi batas wilayah pada tugas domain.

### Fondasi tanggal K-10/F0-12

Unit BalaiDateTest dan feature BalaiTimezoneTest: sebelum implementasi 10 failed/4 assertions (metode helper belum ada, konfigurasi UTC); sesudahnya 10 passed/12 assertions. Setelah Pint, suite penuh 18 passed/43 assertions, exit 0. Zona WITA dikonfirmasi pengguna; kasus tengah malam, pergantian tahun, tahun kabisat dan input DATE invalid diuji dengan instant eksplisit yang deterministik. [Bukti](evidence/F0-12-timezone.md). Ini bukti fondasi helper, bukan kelulusan T-37/T-50/T-51 pada transaksi/API/Livewire/impor.

### Review pra-migration F1-01

[Peta dan matriks tes negatif](evidence/F1-01-schema-review.md) mencatat snapshot sumber, checksum, pemetaan kode, dependensi 14 tabel, rancangan charset/collation serta kasus composite FK/CHECK/generated UNIQUE. Inspeksi sumber statis 91.599 tuple tidak menemukan format kode invalid, duplikasi atau induk hilang; bukan bukti impor/akurasi referensi resmi. Metadata MySQL/collation dibaca melalui Boost tanpa DDL/DML. Tidak ada PHPUnit/constraint/concurrency dijalankan dan tidak ada kasus domain dinyatakan PASS. Pilihan snapshot dengan metadata berbeda dan bukti enforcement masih terbuka.

### Kompatibilitas rancangan FK/CHECK/generated F1-01

MySqlSchemaCompatibilityTest memakai probe sintetis InnoDB pada database _testing, nama unik dan cleanup anak-ke-induk. Fixture tanpa constraint menghasilkan 8 failed/1 passed (47 assertions); sesudah FK/CHECK/UNIQUE dipasang, 9 passed/60 assertions. INSERT/UPDATE hierarki salah, penghapusan induk terpakai dan duplikat aktif ditolak; kasus opsional/histori/batal sah diterima. Setelah Pint suite 27 passed/103 assertions. [Bukti dan keputusan snapshot prototipe](evidence/F1-01-schema-review.md). Bukan pengujian constraint 14 tabel aplikasi, concurrency atau kelulusan keseluruhan T-62/T-63.

### F1-02 kelompok referensi wilayah

WilayahReferenceTest memakai LazilyRefreshDatabase dengan guard environment/DB aktual sebelum reset. Red fondasi 15 failed/61 assertions; green awal 15 passed/117 assertions. Setelah perbaikan cakupan review: 20 passed/168 assertions; suite setelah Pint 47 passed/271 assertions, exit 0. [Bukti](evidence/F1-02-wilayah-reference.md). Mencakup chain Eloquent, string key, FK INSERT/UPDATE, parent DELETE/UPDATE, keunikan, metadata nama/kode/engine dan guard seeder sintetis. Bukan uji endpoint/otorisasi atau seluruh F1-02/F1-03.

### F1-02 sisa domain dan checkpoint users/audit

[Progres lokal](evidence/F1-02-core-progress.md): CoreDomainSchemaTest 51 passed/323 assertions; setelah Pint suite penuh 98 passed, 6 failed (618 assertions), exit 1. Enam kegagalan berada di CoreSchemaCheckpointTest, bukti perilaku belum diimplementasikan untuk checkpoint manusia users/audit; bukan diabaikan atau dilaporkan PASS. Model/migration independen berjumlah 12 tabel dengan referensi sebelumnya; penyesuaian users dan audit menunggu review r1. Tidak ada klaim constraint lengkap F1-03, locking/otorisasi/audit-redaction atau kelulusan T-63 dari probe praimplementasi.

### F1-02 seluruh schema: hasil sesudah persetujuan pra-implementasi

Checkpoint r1 disetujui pengguna. UserAuditSchemaTest memverifikasi schema aktual, raw INSERT/UPDATE role/kader invalid, relasi/JSON/nullable aktor, instance audit normal/quiet/counter, no-op default seeder, guard konversi akun lama dan epoch timestamp WITA. Delapan bypass counter direproduksi 8 failed/48 assertions lalu green 8 passed/56 assertions. Setelah Pint suite penuh **132 passed/843 assertions**, exit 0 (56.38s). [Bukti dan checkpoint akhir yang disetujui](evidence/F1-02-final-review.md). Hasil ini menggantikan status suite red sebelumnya; bukan penutupan service/policy/SQL audit protection atau keseluruhan T-63.

### F1-03 checkpoint identitas sebelum implementasi

CoreIdentifierConstraintTest menguji raw INSERT/UPDATE username dan UPDATE NIK/NIP/kode SIGA pada MySQL testing sintetis. Setelah Pint 20 failed, 4 passed/98 assertions, exit 1 (15.64s); kegagalan membuktikan constraint format belum tersedia, bukan dianggap PASS. [Rancangan, expected result dan checkpoint](evidence/F1-03-identifier-checkpoint.md). Implementasi helper/constraint tambahan belum dimulai; seluruh T-54/T-63 belum ditutup.

### F1-03 hasil implementasi sesudah persetujuan r1

Pengguna menyetujui rancangan r1. Setelah perluasan tes, red 62 failed/4 passed (155 assertions), model username red 12 failed/12 assertions, lalu tes awal green 78 passed/285 assertions. Tambahan tes menemukan whitespace FK opsional; red 1 failed/2 passed (17 assertions) diperbaiki menjadi 3 passed/18 assertions. Setelah Pint suite penuh MySQL **213 passed/1146 assertions**, exit 0, 97.36s. [Bukti dan checkpoint akhir](evidence/F1-03-final-review.md). Dua tambahan cakupan Minor dicatat; tidak ada Critical/Important pada review AI. Bukan kelulusan seluruh T-54/T-63 atau konkurensi/otorisasi.

CI F1-03 pada cd3764ed142ce93d1e9ea461b5a6f068d081ae8f: [run 43222322667](https://github.com/imda23/sikad_balai_batibati/actions/runs/43222322667) completed/success untuk PHPUnit and assets, PHP formatting dan Composer audit. Diverifikasi melalui API; checkpoint akhir manusia disetujui pada 13 November 2026 melalui jawaban "saya setujui F1-03". Pencatatan persetujuan hanya dokumentasi; suite tidak dijalankan ulang.

### F1-04 - Checkpoint akses panel sebelum implementasi

PanelAccessCheckpointTest memakai MySQL testing sintetis dan config app.env local/testing untuk membuktikan fallback paket tanpa kontrak FilamentUser. Run awal 11 failed, 8 passed/89 assertions, exit 1, 57.37s. HTTP akses silang/nonaktif dan Livewire setelah deactivation masih 200 di local; akun sah di testing justru 403. Tiga tes kontrak gagal terpisah karena interface belum diterapkan. [Rancangan r1, matriks actual/expected dan batas](evidence/F1-04-panel-access-checkpoint.md). Ini bukti red untuk checkpoint, bukan kelulusan otorisasi/seluruh T-63.

Pengulangan F1-04 setelah Pint bersama PanelFoundationTest: 11 failed, 11 passed/110 assertions, exit 1, 19.83s. Tiga tes fondasi tetap lulus; kegagalan hanya checkpoint yang belum diimplementasikan.

### F1-04 - Hasil implementasi sesudah persetujuan r1

Pengguna menyetujui rancangan r1. Tes diperluas sebelum implementasi: 24 failed, 15 passed/196 assertions. Sesudah implementasi, dua tes panel 42 passed/250 assertions. Review meminta cakupan perubahan role DB setelah halaman terbuka; dua arah role ditambahkan dan lulus 2 passed/26 assertions, tanpa perubahan kode produksi. Setelah Pint suite penuh MySQL **254 passed/1401 assertions**, exit 0, 50.69s. [Bukti dan checkpoint akhir](evidence/F1-04-final-review.md). Termasuk request HTTP/Livewire aktual setelah nonaktif/flag mati, snapshot lintas akun, principal stale dan ID di memori. Tidak menutup seluruh T-63/IDOR Resource, forced change, login username atau revokasi storage sesi.

CI F1-04 commit 8dce214e05da9dce9bb735305e82f772c654a319: [run 43292240727](https://github.com/imda23/sikad_balai_batibati/actions/runs/43292240727) completed/success untuk PHPUnit and assets, PHP formatting dan Composer audit. Diverifikasi melalui API; checkpoint akhir F1-04 disetujui pengguna pada 13 November 2026 melalui jawaban "lanjut" atas pertanyaan persetujuan hasil akhir. Pencatatan persetujuan hanya dokumentasi tanpa pengujian ulang.

### F1-05 - Checkpoint Policies/Gates sebelum implementasi

PolicyFoundationCheckpointTest: run awal 42 failed, 2 passed/131 assertions, exit 1, 22.05s. Memanggil registry Laravel Gate serta API otorisasi Filament secara langsung untuk 14 model, operasi terlarang, ownership/flag, guest/nonaktif/unknown model dan Admin positif. Helper Filament saat policy/method tidak tersedia berbeda dari default-deny Laravel Gate; ini bukan bukti endpoint audit berhasil dimutasi. [Rancangan, actual/expected dan batas](evidence/F1-05-policy-checkpoint.md). Belum menerapkan policy/Gate/scopes atau menutup seluruh IDOR modul.

Pengulangan F1-05 setelah Pint bersama regresi panel F1-04: 42 failed, 46 passed/407 assertions, exit 1, 37.85s. Seluruh PanelAccessCheckpointTest dan PanelFoundationTest lulus; kegagalan checkpoint tetap dipertahankan sebelum implementasi.

### F1-05 - Hasil implementasi sesudah persetujuan r1

Pengguna menjawab "lanjut" atas pertanyaan persetujuan rancangan r1. Fondasi registry/policy, actor/target DB state, ownership scopes dan delete dependencies diuji. Red tambahan ownership 38 failed/145 assertions; setelah implementasi dua file 82 passed/365 assertions. Review menemukan named Gate fallback: direproduksi 8 failed/2 passed (52 assertions), diperbaiki menjadi 10 passed/52 assertions. Setelah Pint suite penuh MySQL **346 passed/1818 assertions**, exit 0, 82.39s. [Bukti dan checkpoint akhir](evidence/F1-05-final-review.md). Termasuk regresi HTTP/Livewire F1-04; bukan kelulusan seluruh endpoint IDOR modul, masking, transaksi/konkurensi atau provisioning/password.

CI F1-05 commit 9a056975d4b03a44e5fc5e102f1944dc2cef34a0: [run 43303244352](https://github.com/imda23/sikad_balai_batibati/actions/runs/43303244352) completed/success untuk PHP formatting, Composer audit dan PHPUnit and assets. Diverifikasi melalui API; checkpoint akhir F1-05 disetujui pengguna pada 13 November 2026 melalui jawaban "Saya setujui". Pencatatan persetujuan hanya dokumentasi; tes tidak dijalankan ulang.

### F1-06 - Checkpoint provisioning sebelum implementasi

InitialAdminProvisioningCheckpointTest memakai DatabaseTruncation dengan guard sebelum reset/cleanup pada MySQL db_sikad_balai_testing, agar commit nyata dan penyerahan setelah commit dapat diuji tanpa outer transaction. Run awal 13 failed, 2 passed/106 assertions, exit 1, 21.50s. Kegagalan berada pada prasyarat command/action yang belum ada; behavioral negative provisioning/konkurensi belum dieksekusi atau dianggap passed. Seeder default dan larangan generic create User UI tetap lulus. [Rancangan r1, expected result dan batas bukti](evidence/F1-06-initial-admin-checkpoint.md).

Pengulangan F1-06 setelah Pint bersama UserAuditSchemaTest dan PolicyFoundationCheckpointTest: 13 failed, 74 passed/457 assertions, exit 1, 27.88s. Semua regresi tersebut lulus; kegagalan hanya prasyarat command/action provisioning. Tidak ada kode provisioning atau command operasional yang dijalankan.

### F1-06 - Hasil implementasi sesudah persetujuan r1

Pengguna menyetujui r1 melalui jawaban "setuju" pada 13 November 2026. Tambahan checkpoint sebelum implementasi 23 failed, 2 passed/179 assertions; concurrency sebelum handle tersedia 2 failed/14 assertions. Implementasi command/action, helper credential/terminal dan pin PDO diuji. Review menemukan reconnect callback model dapat meninggalkan akun tanpa audit: direproduksi 2 failed/16 assertions, diperbaiki dengan alias koneksi penulis immutable menjadi filter 5 passed/53 assertions. Dua file provisioning/konkurensi **34 passed/396 assertions**, exit 0, 44.39s. Setelah Pint suite penuh MySQL **380 passed/2214 assertions**, exit 0, 142.08s. [Hasil aktual, cakupan, penutupan temuan dan batas](evidence/F1-06-final-review.md).

Konkurensi memakai dua proses PHP/MySQL nyata dengan barrier agar lock masih dipegang ketika proses kedua ditolak, dua urutan username, tepat satu Admin/audit dan lock dilepas. DatabaseTruncation dengan guard/cleanup DB testing membuktikan commit nyata; alur terminal memakai fake pada batas I/O, tidak memprovisikan akun operasional. T-72 operasional/serah kanal Balai tetap F8-04, enforcement forced change F1-07 dan general audit F1-10 belum ditutup. Checkpoint akhir manusia disetujui pengguna pada 13 November 2026 melalui jawaban "setuju"; checkbox F1-06 dicentang. Pencatatan persetujuan hanya dokumentasi, tanpa pengujian ulang aplikasi.

CI F1-06 implementasi 203ba3b1d75cc502e21c8c79870bc91fea352941: [run 43328005984](https://github.com/imda23/sikad_balai_batibati/actions/runs/43328005984) completed/success untuk PHP formatting, Composer audit dan PHPUnit and assets, diverifikasi melalui API. Pembaruan bukti hanya dokumentasi tanpa pengujian ulang lokal.

### F1-07 - Checkpoint sebelum implementasi keamanan password

PasswordSecurityCheckpointTest dibuat melalui Artisan dan memakai LazilyRefreshDatabase dengan guard testing/mysql/db_sikad_balai_testing. Run awal **12 failed, 4 passed/76 assertions**, exit 1, 26.29s. Tes benar-benar mencapai HTTP panel dan update Livewire: forced flag belum memblokir dashboard, stamp sesi hilang serta principal/password DB stale belum ditolak; halaman password mendapat 404. Kontrol akun normal dengan stamp dan guest membuka login lulus pada kedua role. [Rancangan r1, actual/expected dan batas bukti](evidence/F1-07-password-security-checkpoint.md). Tidak ada stub/mutasi password produk, bukan kelulusan T-65 atau bukti commit/storage sesi nyata. Checkpoint manusia pra-implementasi masih menunggu; F1-07 belum dicentang.

Sesudah Pint result passed/exit 0, pengulangan checkpoint bersama PanelAccessCheckpointTest dan PanelFoundationTest: **12 failed, 48 passed/352 assertions**, exit 1, 149.41s. Seluruh 44 regresi panel lulus; kegagalan tetap kontrak F1-07. Review rancangan memperjelas persetujuan awal untuk pengamanan sesi/forced routing yang memiliki bukti red; sebelum mutasi password/audit/locking, tes negatif/bukti red dan checkpoint manusia terkait wajib dilengkapi. Belum ada persetujuan usulan forced reuse maupun implementasi kritis baru.

### F1-07 - Implementasi bagian sesi dan forced routing

Pengguna menyetujui r1 melalui "setuju" pada 13 November 2026, termasuk usulan menolak reuse password sementara saat forced. Perluasan tes sebelum implementasi middleware: 20 failed, 12 passed/154 assertions, exit 1, 34.32s. Sesudah middleware/Page 32 passed/164 assertions, exit 0, 29.97s; regresi panel 44 passed/276 assertions, exit 0, 32.67s. Tambahan verifikasi route, status, logout/session destroy failure dan bundle dua urutan menghasilkan **47 passed/271 assertions**, exit 0, 29.15s. Satu kesalahan kueri pada tes tambahan diperbaiki dan tidak dipakai sebagai red fitur. Pint terakhir exit 0/result fixed untuk line endings fixture panel; sesudahnya suite penuh **427 passed/2485 assertions**, exit 0, 128.97s.

Review AI read-only tidak menemukan bypass Critical/Important konkret; celah bukti bundle/cleanup dilengkapi. Helper autentikasi tes lama kini menyediakan stamp HMAC sebagaimana login SessionGuard asli, tanpa mengubah assertion role/IDOR/status/flag. Kedua Page password masih baca-saja tanpa form/save. Hasil ini bukan bukti mutasi/audit/locking/regenerasi sesi T-65; checkpoint manusia bagian itu dan checkpoint akhir F1-07 tetap belum ditutup. [Bukti dan batas](evidence/F1-07-password-security-checkpoint.md).

CI bagian sesi F1-07 commit 5e2eeace86e686d133f56a9bd5ea3129dfbcb0ec: [run 43342081726](https://github.com/imda23/sikad_balai_batibati/actions/runs/43342081726) completed/success untuk PHP formatting, Composer audit dan PHPUnit and assets, diverifikasi melalui API. Bukti ini tidak mencakup tes checkpoint mutasi yang disiapkan kemudian; pencatatan CI hanya dokumentasi tanpa pengujian ulang kode bagian sesi.

### F1-07 - Checkpoint r1b mutasi password/audit/locking

PasswordMutationCheckpointTest memakai DatabaseTruncation dengan guard/cleanup MySQL testing dan session driver database; fixture membuktikan row sesi login tersimpan. Action handle(array):void hanya kerangka kosong tanpa UI caller. Run awal 26 failed/208 assertions, exit 1, 31.18s: kegagalan assertion perilaku, bukan class/method/DB setup error. Setelah kontrol fixture dan audit callback diperkuat serta Pint exit 0/result passed, kedua file mutasi+sesi **26 failed, 48 passed/489 assertions**, exit 1, 44.82s. Seluruh 47 tes sesi serta kontrol fixture tetap lulus. [Kontrak, expected/actual dan batas bukti](evidence/F1-07-password-mutation-checkpoint.md).

Belum membuktikan rollback/row lock/race berhasil: kerangka tidak mencoba mutasi/audit atau mencapai callback probe. Tes mengharuskan validasi/otorisasi ditolak, audit gagal aman, top-level transaction, hash/password baru dan rotasi sesi nyata setelah audit; implementasinya menunggu r1b. Review read-only tidak menemukan blocker rancangan; false positive pada tes audit ditutup dengan sawAuditFailure wajib di catch. Full suite/CI green 5e2eeac hanya berlaku sebelum checkpoint red ini ditambahkan; tidak dilaporkan sebagai current suite green. F1-07 belum dicentang.

### F1-07 - Hasil implementasi sesudah persetujuan r1b

Pengguna menjawab "setuju rancangan r1b" pada 13 November 2026. Action password sendiri, policy/validation, pin PDO, lock users, audit sinkron, handoff/read-back sesi dan form Filament diimplementasikan. Native Argon2id menjaga suffix >72 byte, bcrypt lama masih diverifikasi; auto-rehash login dimatikan sesudah reproduksi overwrite race. Dua proses/event Validated red 1 failed/13 assertions menjadi 1 passed/18 assertions, password baru bertahan dan sesi login terlambat 401. Silent save/create veto red pada password/provisioning ditutup 4 passed/46 assertions; actor/audit rollback sebelum efek sesi/credential.

Sesi database normal/terenkripsi, multi-perangkat/akun, handler destroy/write throw/false, cleanup gagal, audit throw/false, afterCommit, reconnect, canary HTML/snapshot/flash/log/audit, field/ID/role/mode/argumen palsu dan stamp stale diuji. PasswordConcurrencyTest 2 passed/44 assertions memakai dua proses dan observasi lock wait MySQL; mutation-check tanpa lock gagal dan source asli dipulihkan. Error setup cookie/boot/Topbar/physical cleanup tidak dipakai sebagai bukti red fitur. Setelah Pint terakhir exit 0/result passed, **php artisan test --compact: 505 passed/3542 assertions**, exit 0, 194.85s. [Hasil, perintah aktual, penutupan temuan dan batas](evidence/F1-07-final-review.md).

Integrasi fitur pribadi Kader F6-04, login/idle/remember-me F1-08, throttle F1-09, audit umum F1-10 dan recovery F1-12 tetap tugas terkait. Tidak menjalankan browser/UAT operasional, migration/provisioning real atau mengklaim seluruh FR-08/T-57/T-65 operasional selesai. CI implementasi lengkap dan checkpoint akhir manusia dicatat terpisah; F1-07 belum dicentang.

CI implementasi F1-07 a8241a081022a9b6d7a6b245dcda1d8f1bafcb1a: [run 43376864915](https://github.com/imda23/sikad_balai_batibati/actions/runs/43376864915) completed/success untuk PHP formatting, Composer audit dan PHPUnit and assets. Diverifikasi melalui API; bukti meliputi kode mutasi lengkap, bukan hanya bagian sesi 5e2eeac. Pencatatan hanya dokumentasi tanpa pengujian ulang lokal; checkpoint akhir manusia disetujui pengguna pada 13 November 2026.


### F1-07 - Persetujuan akhir manusia dan penutupan

13 November 2026: pengguna menyatakan "Saya setujui hasil akhir F1-07" setelah [kode/tes/hasil aktual dan penutupan temuan](evidence/F1-07-final-review.md) disajikan. Bukti implementasi a8241a0: suite MySQL setelah Pint 505 passed/3542 assertions, exit 0, serta [CI 43376864915](https://github.com/imda23/sikad_balai_batibati/actions/runs/43376864915) seluruh job success. Checkpoint akhir AGENTS.md terpenuhi dan checkbox F1-07 dicentang. Status pending sebelumnya adalah riwayat. Perubahan penutupan hanya dokumentasi; tidak menjalankan ulang tes aplikasi, membuat akun operasional, merge/deploy atau menutup G0/K-08 maupun tugas keamanan berikutnya.


### F1-08 - Checkpoint login username dan sesi sebelum implementasi

13 November 2026: [rancangan r1 dan bukti negatif](evidence/F1-08-login-security-checkpoint.md) disiapkan. LoginSecurityCheckpointTest dibuat melalui Artisan; DatabaseTruncation dengan guard testing/mysql/db_sikad_balai_testing, sesi database nyata, request HTTP/Livewire bertanda tangan, waktu terkendali dan fixture sintetis. Setelah Pint exit 0/result fixed (line ending), tes khusus 30 failed, 6 passed/320 assertions, exit 1, 45.82s. Form masih email; email dapat login, remember=true menerbitkan token, cookie lama memulihkan principal di halaman login, idle 1800/1801 detik masih diterima, sesi teramati nonaktif hidup kembali sesudah reaktivasi. Kontrol renewal sebelum batas, logout/replay dan penolakan cookie pada fitur sudah lulus. Dua belas kasus generic-error belum melewati form email lama; bukan bukti semua cabang username terjangkau. Kesalahan setup BOM/endpoint/header sudah diperbaiki dan tidak dihitung sebagai red fitur. Kode produk/PRD/skema/dependency belum diubah; checkpoint manusia sebelum implementasi masih menunggu, F1-08 belum dicentang. Throttle K-01 tetap F1-09; tidak memprovisikan akun atau memproses data nyata.

Verifikasi checkpoint bersama PanelAccessCheckpointTest dan PanelFoundationTest: `php artisan test --compact --no-ansi tests/Feature/LoginSecurityCheckpointTest.php tests/Feature/PanelAccessCheckpointTest.php tests/Feature/PanelFoundationTest.php` menghasilkan **30 failed, 50 passed/604 assertions**, exit 1, 76.32s. Seluruh 44 regresi panel lulus; failure hanya checkpoint F1-08. Suite penuh/CI baru belum dijalankan.


### F1-08 - Implementasi sesudah persetujuan r1

13 November 2026: pengguna menyatakan "Saya setujui rancangan r1 F1-08". Login native Filament bersama, Username helper, SessionOnlyGuard tanpa remember/recaller, timestamp server >=1800 detik dan revokasi payload akun nonaktif teramati diimplementasikan. Prioritas middleware diperbaiki setelah empat failure membuktikan Authenticate mendahului cleanup. Login persistence read-back menutup write=false/throw. Review independen menemukan token legacy dirotasi pada logout; red 1 failed/10 assertions, fix menghapus token, green 1 passed/11 assertions. Reviewer mengonfirmasi tertutup tanpa Critical/Important tambahan. [Hasil aktual dan batas](evidence/F1-08-final-review.md). Fixture sesi lama mendapat baseline eksplisit; assertion keamanan dipertahankan. Service status F6-05 wajib integrasi revokasi atomik, K-01 tetap F1-09. Tidak mengubah PRD/skema/dependency atau membuat akun operasional; checkpoint akhir manusia masih menunggu.

Verifikasi final lokal F1-08: sesudah Pint terakhir result passed/exit 0 dan tambahan boundary username/cookie raw-HMAC, `php artisan test --compact --no-ansi` menghasilkan **574 passed/4282 assertions**, exit 0, 260.45s. Suite penuh sebelumnya 566 passed/4198 assertions (227.79s) merupakan run sebelum tambahan terakhir; filter tambahan 10 passed/100 assertions (21.15s). Tidak mengklaim build lokal atau CI baru sebelum bukti tersedia. Review akhir manusia masih menunggu.

CI F1-08 implementasi **2e4372b371a3583d36122e488ab0b337476cebb4**: [run 43386753288](https://github.com/imda23/sikad_balai_batibati/actions/runs/43386753288) completed/success untuk PHP formatting, Composer audit dan PHPUnit and assets, diverifikasi melalui GitHub API. [Draft PR #1](https://github.com/imda23/sikad_balai_batibati/pull/1), base fase/F1-07-password-security, tersedia untuk review kecil per tugas. Checkpoint akhir manusia masih menunggu; F1-08 belum dicentang. Pembaruan bukti CI hanya dokumentasi tanpa tes ulang aplikasi, merge/deploy atau akun operasional.


### F1-08 - Persetujuan akhir manusia dan penutupan

13 November 2026: pengguna menjawab "ya setuju" atas pertanyaan persetujuan [hasil akhir F1-08](evidence/F1-08-final-review.md). Review kode/tes/hasil aktual dan penutupan temuan disetujui; checkpoint akhir AGENTS.md terpenuhi dan checkbox F1-08 dicentang. Bukti implementasi 2e4372b: suite MySQL setelah Pint 574 passed/4282 assertions, exit 0; CI 43386753288 seluruh job success. Status menunggu sebelumnya merupakan riwayat. Penutupan hanya dokumentasi tanpa tes ulang aplikasi, perubahan kode, merge/deploy atau akun operasional. Draft PR #1 tetap belum digabung; batas F6-05/K-01/G0 dan tugas berikutnya tetap berlaku.


### F1-09 - Checkpoint throttle K-01 sebelum implementasi

13 November 2026: [rancangan r1 dan expected/actual](evidence/F1-09-login-throttle-checkpoint.md) disiapkan. LoginThrottleCheckpointTest dibuat melalui Artisan; HTTP login/snapshot Livewire asli, cache/session database MySQL testing terpisah, IP dan akun sintetis, waktu terkendali serta guard truncate/cleanup. Run awal 12 failed, 6 passed/1024 assertions, exit 1, 80.99s. Batas username lintas IP/panel, cooldown dan IP30 belum terpenuhi; native rateLimit(5) menghitung semua percobaan/IP/60 detik termasuk sukses. Pint fixed/exit 0 hanya line ending. Kode produk/PRD/skema/dependency belum diubah; implementasi kritis dan checkbox F1-09 menunggu persetujuan r1. Counter saat blokir, atomic lock dan seluruh batas bukti dijelaskan eksplisit pada rancangan. Tidak mengklaim concurrency/cache-failure/CI baru sudah diuji.

Verifikasi sesudah Pint: `php artisan test --compact --no-ansi tests/Feature/LoginThrottleCheckpointTest.php tests/Feature/LoginSecurityCheckpointTest.php tests/Feature/PanelFoundationTest.php` menghasilkan **12 failed, 78 passed/1784 assertions**, exit 1, 140.23s. Seluruh 72 regresi login/sesi F1-08 dan fondasi panel lulus; failure hanya checkpoint F1-09, enam kontrol checkpoint juga lulus. Tidak menjalankan suite penuh/CI atau mengubah kode produk sebelum persetujuan r1.


### F1-09 - Implementasi setelah persetujuan r1

13 November 2026: pengguna menyatakan "saya setujui" atas rancangan r1 F1-09. LoginThrottle bersama, state window/cooldown database, dua lock urut, wrapper native authenticate dan config K-01 tersedia. Native 5 percobaan/IP/60 detik diselaraskan hanya dalam private scope. Dua Important (lock connection outer transaction dan explicit reconnect counter) direproduksi red lalu ditutup dengan validasi koneksi dan pin PDO yang sudah ada; reviewer mengonfirmasi tanpa Critical/Important tersisa. State + dua worker 19 passed/191 assertions; HTTP + F1-08 87 passed/1765 assertions; late cache failure 1 passed/14 assertions. Mutation tanpa locking gagal, source restored True. [Hasil aktual, perintah, batas dan ledger](evidence/F1-09-final-review.md). Suite penuh/CI dicatat setelah selesai dan checkpoint akhir manusia masih menunggu; tidak mengubah PRD/skema/dependency, memprovisikan akun atau memproses data nyata.

Verifikasi final lokal F1-09 setelah Pint dan perubahan terakhir: `php artisan test --compact --no-ansi` **614 passed/5551 assertions**, exit 0, 334.00s. Termasuk seluruh regresi F1-02 sampai F1-08 dan dua proses MySQL K-01/password/provisioning. CI implementasi dicatat setelah push; checkpoint akhir manusia masih menunggu dan F1-09 belum dicentang.

CI F1-09 implementasi **50d501a1b399ad734fce5ce690da84316ed0d562**: [run 43395651903](https://github.com/imda23/sikad_balai_batibati/actions/runs/43395651903) completed/success untuk PHP formatting, Composer audit dan PHPUnit and assets, diverifikasi melalui GitHub API. [Draft PR #2](https://github.com/imda23/sikad_balai_batibati/pull/2), base fase/F1-08-username-login, tersedia. Checkpoint akhir manusia masih menunggu dan F1-09 belum dicentang. Pembaruan bukti CI hanya dokumentasi tanpa tes ulang aplikasi, merge/deploy atau akun operasional.


### F1-09 - Persetujuan akhir manusia dan penutupan

13 November 2026: pengguna menjawab "setuju" atas pertanyaan persetujuan [hasil akhir F1-09](evidence/F1-09-final-review.md). Review kode/tes/hasil aktual dan penutupan temuan disetujui; checkpoint akhir AGENTS.md terpenuhi dan checkbox F1-09 dicentang. Bukti implementasi 50d501a: suite MySQL setelah formatter 614 passed/5551 assertions, exit 0; CI 43395651903 seluruh job success. Status menunggu sebelumnya merupakan riwayat. Penutupan hanya dokumentasi tanpa tes ulang aplikasi, perubahan kode, merge/deploy atau akun operasional. Draft PR #2 tetap belum digabung; batas hosting/UAT/audit umum/G0 dan tugas berikutnya tetap berlaku.


## Fondasi F1-10 - Audit Service (14 November 2026)

Alur kerja mulai F1-10 mengikuti delegasi pengguna yang dicatat pada AGENTS.md/CHANGELOG: red-green dan review teknis tetap dilakukan, tanpa gerbang review/persetujuan manusia tambahan. Ini tidak menutup G0 atau verifikasi operasional Balai.

AuditService menulis sinkron pada PDO MySQL terpin dalam transaksi domain, menurunkan actor/entitas server-side dan menolak write di luar transaksi, actor palsu/inaktif/guest serta silent veto. Provisioning Admin awal dan perubahan password yang sudah tersedia memakai writer bersama; regresi HTTP/Livewire/konkurensi tetap diuji. T-57 modul/create/reset/import yang belum tersedia tetap wajib diuji pada task masing-masing, bukan dibuat sekaligus pada F1-10.

T-35/T-59 fondasi mencakup masked/versioned NIK HMAC (tanpa fallback, terpisah APP_KEY), rotasi independen APP_KEY, penolakan key invalid + rollback; phone/address Kader/PLKB/ketua kelompok dibandingkan sebelum masking, NULL/omission/whitespace/zero/false, same-mask changed, secret/metadata/reason/log/event/emergency dan HMAC palsu. Domain asli sintetis tetap utuh; tidak ada endpoint untuk membuka audit lengkap. UI CRUD/audit dan SDK pelacak error langsung diuji pada task terkait saat tersedia.

T-38 fondasi: model instance menolak update/delete/quiet/increment; trigger MySQL menolak raw update/delete/upsert/replace. Probe akun runtime sintetis sementara membuktikan INSERT/SELECT diizinkan, UPDATE/DELETE/TRUNCATE/ALTER/DROP TABLE/DROP TRIGGER ditolak; akun probe dibersihkan. Reverse/reinstall migration diverifikasi pada DB testing. Identitas operasional hosting target, pemisahan akun migration/restore, custody kunci dan retensi/restore T-73 tetap F7/F8 sebelum produksi. Ini bukan passed model-only atau klaim hosting sudah diverifikasi.

[Bukti perintah, hasil aktual, temuan red-green dan batas F1-10](evidence/F1-10-audit-service.md). Suite penuh lokal sebelum tambahan unit zero-normalization: **661 passed/6000 assertions**, exit 0, 504.28s; hasil paket akhir/CI dicatat di ledger tersebut. Seluruh pengujian memakai data sintetis dan guard MySQL db_sikad_balai_testing.


Verifikasi versi akhir F1-10: Laravel **13.40.0**, [CI SHA 423e69d](https://github.com/imda23/sikad_balai_batibati/actions/runs/43555871985) completed/success untuk formatter, Composer audit serta PHPUnit/assets. `php artisan test --compact` pada CI: **662 passed (6005 assertions)**, exit 0, 72.81s. Kegagalan audit pada run ced0cc9 adalah riwayat yang sudah ditutup pembaruan keamanan, bukan hasil akhir.


Regresi lokal sesudah Laravel 13.40.0 terpasang: paket audit/provisioning/password/throttle/konkurensi **173 passed (2770 assertions)**, exit 0, 261.23s. Seluruh temuan teknis ditutup; checkbox F1-10 dicentang berdasarkan delegasi pengguna dan bukti CI/local, tanpa review manusia tambahan. Cakupan FR-10 modul masa depan/hosting target tetap diuji pada task terkait.


F1-12 menambahkan pengujian recovery console, otorisasi prosedural, audit rollback, retained-session HTTP/Livewire, isolasi Admin lain, login password sementara dan kegagalan pascacommit. Hasil aktual serta perintah disimpan pada [ledger F1-12](evidence/F1-12-admin-recovery.md), tanpa mengulang matriks keamanan yang sudah tercakup tes sebelumnya. Uji prosedur dengan penanggung jawab/otorisasi nyata tetap F8.

## F1-13 - Regresi keamanan dua panel (14 November 2026)

Perintah aktual: `php artisan test --compact --no-ansi` → **679 passed (6199 assertions)**, exit **0**, **594.48s** pada MySQL lokal. `DatabaseConnectionTest` dan guard fixture memverifikasi koneksi MySQL/database testing; pengujian domain memakai `db_sikad_balai_testing`, bukan database development. Versi terpasang dikonfirmasi dengan `composer show --direct`: Laravel 13.40.0, Filament 5.11.1, PHPUnit 12.5.43. Hasil ini run lokal baru, bukan hasil CI F1-12 yang disalin.

| Cakupan | Tes existing yang dijalankan dalam suite |
|---|---|
| T-41/T-49: flag aktif/mati, Admin tetap tersedia, penolakan login/snapshot Kader saat flag dimatikan | `PanelFoundationTest`, `PanelAccessCheckpointTest`, `LoginSecurityCheckpointTest` |
| Akses silang HTTP/Livewire, akun nonaktif, perubahan role/identitas dan ownership/IDOR fondasi | `PanelAccessCheckpointTest`, `PolicyFoundationCheckpointTest`, `PolicyOwnershipTest`, `PasswordPageTest` |
| Username, error generik, tanpa remember-me, idle, logout, sesi nonaktif dan replay | `LoginSecurityCheckpointTest` |
| Dua throttle identitas/IP bersama lintas panel, jendela/cooldown tetap dan konkurensi MySQL | `LoginThrottleCheckpointTest`, `LoginThrottleStateTest`, `LoginThrottleConcurrencyTest` |
| Forced change HTTP/Livewire, revokasi sesi/perangkat, payload palsu, audit rollback dan kegagalan pascacommit | `PasswordSecurityCheckpointTest`, `PasswordMutationCheckpointTest`, `PasswordPageTest`, `PasswordConcurrencyTest`, `AdminRecoveryTest` |
| NIK HMAC, telepon/alamat/secret, redaksi log/event/emergency, audit atomik dan proteksi model/DB | `AuditRedactionTest`, `AuditServiceTest`, `AuditProtectionTest`, `AuditRedactorValueTest` |

Review teknis read-only memeriksa fixture serta middleware bersama kedua panel: status/role/password dibaca ulang dari database, middleware autentikasi persisten pada Livewire, flag diperiksa saat registrasi dan akses, serta kasus negatif mencakup snapshot lama dan request dimodifikasi. Tidak ditemukan kebutuhan perubahan kode untuk AC F1-13; tidak menambah tes duplikat, dependensi, migration atau file dokumentasi baru. Tidak ada perubahan perilaku baru yang membutuhkan siklus red-green; regresi negatif existing dijalankan ulang. Penutupan mengikuti delegasi pengguna mulai F1-10, bukan klaim persetujuan Balai.

Batas: kelulusan fondasi saat ini tidak meluluskan endpoint CRUD/profil/akun/impor yang belum tersedia, keputusan K-08, G0, hosting, HTTPS, browser visual, SDK pelacak error/monitoring produksi F1-15 atau 2FA F1-16. Tidak menjalankan CI baru, commit, push atau deployment. Pemeriksaan Git status/diff tertahan `dubious ownership`; konfigurasi ownership/safe.directory global tidak diubah. Perubahan task ini hanya dokumentasi; Pint/build tidak dijalankan karena PHP/aset tidak diubah.

## F1-15 - Log, pelacakan error dan uptime (15 November 2026)

NFR-12 dipenuhi pada cakupan persiapan aplikasi: stack `daily,errors`, feed error JSON untuk collector log terpusat, redaksi existing sebelum handler/event serta pelaporan exception dengan metadata teknis terbatas. Laravel 13.40.0, Filament 5.11.1, Monolog 3.12.1, PHPUnit 12.5.43 dan PHP CLI 8.5.11 dikonfirmasi lokal; tidak menambah dependensi. Peringatan kegagalan backup tetap tugas backup terkait. Rancangan/eksekusi dilanjutkan berdasarkan instruksi pengguna untuk menyelesaikan task, tanpa checkpoint tambahan.

`ObservabilityTest` memakai fixture sintetis tanpa akses DB: laporan exception membuang pesan/nama/email/secret/konteks form, mempertahankan jenis/file/baris, dan event log juga aman; feed JSON melalui default stack menolak warning serta menyaring NIK/telepon/alamat/password; `/up` publik tanpa cookie sesi; diagnosis gagal menghasilkan HTTP 500 JSON umum dan laporan aman. Probe sehat hanya membuktikan bootstrap, bukan DB/queue/backup. File log tes sementara ditutup dan dibersihkan.

Bukti perintah aktual:

- Awal `php artisan test --compact --no-ansi tests/Feature/ObservabilityTest.php`: **3 failed, 1 passed (11 assertions)**, exit 1, 55.88s; pesan mentah masih bocor dan channel error belum tersedia. Sesudah implementasi: **4 passed (29 assertions)**, exit 0, 11.27s.
- `php artisan test --compact --no-ansi tests/Feature/ObservabilityTest.php tests/Feature/AuditRedactionTest.php tests/Unit/AuditRedactorValueTest.php`: **35 passed (306 assertions)**, exit 0, 72.30s.
- Penguatan tes untuk melewati stack sempat gagal karena fixture menempatkan `NullHandler` sebelum error handler (handler null menghentikan propagasi). Sumber Monolog diperiksa; fixture diperbaiki menjadi stack `errors`, tanpa perubahan kode produksi. Rerun file tes: **4 passed (29 assertions)**, exit 0, 7.77s.
- Suite penuh pertama: **2 failed, 686 passed (6289 assertions)**, exit 1, 569.65s. Run ini telanjur memuat fixture `NullHandler` sebelum perbaikannya, dan menemukan false positive existing pada tes telepon pendek: pencarian `12` pada seluruh JSON record cocok dengan ID/timestamp. Timestamp `2026-11-15 08:12:00` dibuat deterministik untuk mereproduksi kegagalan (**1 failed, 6 passed / 76 assertions**, exit 1, 15.77s), kemudian assertion dibatasi pada seluruh tujuan data kontak (`data_sebelum`, `data_sesudah`, `alasan`), bukan metadata teknis record. Pemeriksaan masking dan penanda perubahan tetap dipertahankan; tidak mengubah redaktor produksi. Review teknis terpisah menyetujui batas assertion ini.
- Rerun `php artisan test --compact --no-ansi tests/Feature/AuditRedactionTest.php --filter=test_contact_changes_are_compared_before_masking`: **7 passed (77 assertions)**, exit 0, 47.01s. Sesudah formatter terakhir, `php artisan test --compact --no-ansi`: **688 passed (6297 assertions)**, exit **0**, **398.84s** pada MySQL testing. Ini hasil suite penuh versi final; kedua kegagalan run sebelumnya telah ditutup.
- `php vendor/bin/pint --dirty --format agent` tertahan ownership Git; fallback `php vendor/bin/pint bootstrap/app.php config/logging.php tests/Feature/ObservabilityTest.php tests/Feature/AuditRedactionTest.php --format agent` **passed**, exit 0. Konfigurasi Git global/ownership tidak diubah. `php artisan route:list --path=up --no-ansi` mengonfirmasi GET/HEAD health route; filter `--except-vendor` tidak menampilkan route bawaan framework ini.

Review teknis AI terpisah membaca perubahan PHP, tes, penyaring existing dan runbook; tidak menemukan temuan yang perlu diperbaiki. Tidak menjalankan CI, build aset, browser, deployment atau probe layanan eksternal. Konfigurasi staging/produksi, collector/alert serta monitor HTTPS dan simulasi gagal/pulih dirinci di [deployment guide](deployment_guide.md#f1-15-log-pelacakan-error-dan-uptime). Hosting/domain/collector/monitor dan penerima alert belum tersedia: pengujian target tetap F7/F8; hasil lokal bukan bukti uptime/alert produksi.

## F2 - Wilayah nasional dan RW/RT (15 November 2026)

F2-01 sampai F2-06 selesai untuk aplikasi lokal. Pelaksanaan mengikuti delegasi pengguna untuk melanjutkan antar-task tanpa checkpoint tambahan; persetujuan formal Balai/G0 tetap terpisah. Branch yang terbaca dari `.git/HEAD`: `fase/F1-15-observability`; tidak membuat commit, push, PR, merge atau deployment. `.ai/rules` tidak tersedia. Versi dikonfirmasi dengan `composer show --direct`: Laravel 13.40.0, Filament 5.11.1, PHPUnit 12.5.43; PHP CLI 8.5.11. Dokumentasi versi dicari melalui Laravel Boost sebelum implementasi.

### Implementasi dan keterlacakan

| Task | Implementasi dan bukti |
|---|---|
| F2-01 | `WilayahImporter` membaca tuple data, tidak menjalankan SQL sumber. Snapshot c2eff0881e3c75b8822f8c84ea9d23affc11aadb dan SHA-256 c4c3396d9380d4edee072af1d9dff83573b574d7cd00a6562cf82e200e954031 cocok dengan F1-01; header sumber menyatakan MIT. Tipe/FK tetap mengikuti migration F1: kode string VARCHAR(20), ascii/ascii_bin, InnoDB. Tidak mengganti metadata resmi yang berbeda antara README/header SQL. |
| F2-02 | Command `balai:import-wilayah {file} {--dry-run}` memeriksa checksum, pola kode, nama, duplikat, seluruh parent dalam dataset, jumlah empat tingkat dan sampel operasional sebelum upsert berurutan. Transaksi terpin mencakup semua chunk dan audit ringkasan `system:reference-import`; kegagalan audit rollback. Pengulangan tidak menghapus referensi, mengubah kode atau menggandakan baris. |
| F2-03 | `LocalAreaService` mengotorisasi Admin autentikasi, membaca ulang akun setelah lock, memvalidasi input dan kecamatan operasional, menormalisasi nomor setelah trim, serta memeriksa kunci tanpa nol depan. UNIQUE MySQL existing tetap pengaman akhir. Nomor tampilan dan ID relasi dipertahankan. |
| F2-04 | Data terpakai tidak dapat dihapus/dipindah induknya, termasuk RT anak, kelompok nonaktif dan penugasan berakhir/batal. Data kosong dapat dipindah dengan target valid. Status RW tidak mengubah RT; scope `Rt::eligible()` dan `validateLocation()` menolak RT/RW nonaktif atau hierarki salah untuk pilihan baru. Tidak mengakhiri/memindah histori otomatis. |
| F2-05 | Empat Resource nasional hanya daftar baca-saja; Resource RW/RT memiliki pencarian, filter, pagination stabil 25/50/100, tambah/edit halaman penuh dan hapus tunggal data belum terpakai. Tidak ada bulk delete. Select wilayah tidak preload seluruh referensi dan membatasi hasil 50; RT dapat dicari melalui RW/nama/kode Desa. Induk terpakai dibaca-saja dengan keterangan; service tetap memeriksa request dimodifikasi. |
| F2-06 | `LocalAreaTest`, `LocalAreaPageTest`, `LocalAreaConcurrencyTest`, `WilayahImportTest`, serta regresi constraint/policy/middleware F1 menguji jalur sukses/negatif dan audit. Semua masuk suite penuh final di bawah. |

File utama: `app/WilayahImporter.php`, `app/Console/Commands/ImportWilayah.php`, `app/LocalAreaService.php`, `app/LocalAreaTransaction.php`, scope pada `app/Models/Rt.php`, izin console khusus pada `app/AuditService.php`, Resource/Pages Admin di `Rws`, `Rts`, `Provinsis`, `KabupatenKotas`, `Kecamatans`, `DesaKelurahans`, empat file feature test di atas dan `tests/Fixtures/local_area_worker.php`. Tidak menambah migration atau dependensi. Policy, redaktor, PinnedMySqlConnection dan constraint existing digunakan kembali.

### Pengujian yang benar-benar dijalankan

- Awal `php artisan test --compact tests/Feature/LocalAreaTest.php tests/Feature/WilayahImportTest.php`: **10 failed (14 assertions)** karena API layanan/importer belum tersedia. Sesudah implementasi awal ditemukan fixture Admin belum aktif dan cleanup DB truncation belum diikuti; fixture/cleanup diselaraskan dengan tes existing, tanpa melonggarkan otorisasi produksi.
- UI awal `php artisan test --compact tests/Feature/LocalAreaPageTest.php`: **3 failed, 1 passed (27 assertions)** sebelum Resource lengkap. Setelah implementasi dan pemetaan error service ke state form `data.*`: **4 passed (65 assertions)**, exit 0, 76.44s.
- Review teknis read-only menemukan pencarian relationship bertingkat yang tidak didukung Select. Regresi `--filter=test_rw_search_matches_village_and_stale_inactive_parent_is_rejected` mereproduksi **1 failed (6 assertions)**, unknown column `desaKelurahan.nama`; query diperbaiki memakai grouped `whereHas` dan eager load, kemudian lulus dalam suite F2/final. Tes yang sama menolak RW yang dinonaktifkan sesudah form dibuka, tanpa RT/audit parsial.
- Pengujian audit importer sebelum integrasi audit: `php artisan test --compact tests/Feature/WilayahImportTest.php tests/Feature/LocalAreaConcurrencyTest.php` menghasilkan **1 failed, 5 passed (52 assertions)**; kegagalan membuktikan impor semula tidak rollback saat audit gagal. Sesudah audit terpin ditambahkan, tes lulus. Izin baru dibatasi console tanpa principal login, subject Provinsi dan pasangan tepat `system:reference-import`/`wilayah.imported`; tes negatif principal login ditambahkan dan lulus dalam suite final.
- Paket F2 `php artisan test --compact tests/Feature/LocalAreaTest.php tests/Feature/WilayahImportTest.php tests/Feature/LocalAreaPageTest.php tests/Feature/LocalAreaConcurrencyTest.php`: **18 passed (196 assertions)**, exit 0, 67.59s, sebelum tiga tes tambahan terakhir (pagination/empat referensi, principal impor dan histori RW). Tes dua proses memakai Admin berbeda, barrier dan `performance_schema.data_lock_waits`: proses kedua benar-benar menunggu parent Desa/RW; tepat satu nomor 001/01 tersimpan dan satu audit, penolakan berupa validasi, bukan deadlock/timeout tak tertangani.
- Setelah tiga tes tambahan dan formatter: `php artisan test --compact --no-ansi` **709 passed (6567 assertions)**, exit **0**, **648.14s** pada `db_sikad_balai_testing`. Ini suite final, mencakup seluruh tes baru, constraint MySQL dan regresi audit/autentikasi/dua panel existing. Tidak memakai database development untuk fixture tes.
- `php vendor/bin/pint --dirty --format agent` tertahan ownership Git. Fallback `php vendor/bin/pint` dengan seluruh file/direktori PHP yang diubah secara eksplisit, lalu `tests/Feature/LocalAreaTest.php --format agent`, exit **0**; suite final dijalankan sesudahnya. Git global/ownership tidak diubah.
- `php artisan route:list --path=admin --except-vendor --no-ansi`: empat referensi nasional hanya index; RW/RT memiliki index/create/edit. `npm.cmd run build`: exit **0**, Vite 7.3.7, 61 modul, manifest/CSS/JS dihasilkan (6.62s).

### Impor aktual development dan pengulangan

Sebelum perubahan DB, Boost schema menunjukkan development `db_sikad_balai` hanya tabel scaffold; query agregat mengonfirmasi **0 akun**. `php artisan migrate --no-interaction --no-ansi` menjalankan 16 migration F1 yang sudah tersedia, semuanya DONE, tanpa migrate:fresh/reset/seed akun. Migration penyesuaian users sendiri menolak jika ada akun existing. Tidak membaca isi session atau identitas pribadi.

Berkas publik diunduh ke temporary directory dari URL SHA tetap yang tercatat pada bukti F1-01; checksum dihitung kembali dan cocok. Perintah aktual PowerShell:

```powershell
php artisan balai:import-wilayah "$env:TEMP/sikad-wilayah-c2eff088.sql" --dry-run --no-interaction
php artisan balai:import-wilayah "$env:TEMP/sikad-wilayah-c2eff088.sql" --no-interaction --no-ansi
php artisan balai:import-wilayah "$env:TEMP/sikad-wilayah-c2eff088.sql" --no-interaction --no-ansi
```

Dry-run exit **0**. Kedua impor exit **0**, dengan waktu aktual **15 November 2026 13:18:52 WITA** dan **13:21:34 WITA**. Query read-only Laravel Boost terpisah sesudah masing-masing impor membuktikan jumlah tetap **38 provinsi, 514 kabupaten/kota, 7.285 kecamatan, 83.762 desa/kelurahan** (total **91.599**), **14 desa** pada 63.01.05 dan **0 akun**. Audit impor bertambah dari **1 menjadi 2**, dengan aktor sistem yang benar. Sampel Benua Raya `63.01.05.2001` dan Kait-kait Baru `63.01.05.2014` terhubung ke kecamatan `63.01.05`, kabupaten `63.01` dan provinsi `63`. SQL sumber tidak dieksekusi dan tidak dimasukkan repo.

### Review, pending dan batas bukti

Review teknis AI terpisah membaca layanan, importer, transaksi, audit dan UI: temuan pencarian RT ditutup; review lanjutan tidak menemukan defect penting tersisa dan meminta tes principal impor, yang sudah ditambahkan/lulus. Penutupan mengikuti mandat pengguna, bukan klaim review/persetujuan formal Balai. Tidak menjalankan CI baru, browser visual/keyboard/mobile, benchmark hosting atau deployment; pemeriksaan tersebut tetap fase terkait.

**Pending Balai / DG-1:** demo belum dilakukan, keputusan tertulis K-08 dan metrik adopsi belum tersedia; verifikasi referensi resmi sebelum operasional tetap pending. Konfirmasi F0 atas kecamatan/14 desa dan WITA dipertahankan, untuk dikonfirmasi kembali saat demo. G0, F0-09/F0-11 serta keputusan operasional lain tetap terbuka. Tidak memproses identitas nyata atau membuat akun Admin baru. Import CSV RW/RT/data awal K-09 belum tersedia pada F2; jalur itu kelak harus menggunakan aturan service yang sama. Validasi pilihan RW/RT pada modul PLKB/Kader/kelompok dan cakupan T-67 di luar RW/RT tetap diuji pada F3–F5, bukan dinyatakan lulus dari F2.

## F3 - PLKB dan penugasan Desa (15 November 2026)

### Cakupan dan delegasi

Pengguna meminta F3-01 sampai F3-07 diselesaikan berurutan tanpa menunggu instruksi antar-task, lalu mengonfirmasi koreksi ID rentang. Review teknis, tes negatif dan bukti aktual tetap wajib mengikuti delegasi sejak F1-10. Ini tidak menutup persetujuan Balai/G0. Model, FK, CHECK dan generated UNIQUE dari F1 digunakan kembali; tidak ada migration/dependensi baru atau impor identitas nyata.

| Task | Implementasi dan pemeriksaan |
|---|---|
| F3-01 | Resource PLKB create/edit halaman penuh, pencarian/filter/paginasi, NIK tersamar pada daftar, field K-02 tervalidasi di service, NIP nullable-unique dan alasan koreksi NIK/NIP. Omission update dipertahankan; pengosongan opsional menjadi NULL. |
| F3-02 | Histori penugasan PLKB–Desa melalui model relasional, tanggal mulai/akhir, alasan dan label Aktif/Berakhir/Dibatalkan. Satu PLKB dapat membina beberapa Desa dan satu Desa memiliki beberapa PLKB. |
| F3-03 | Pembuatan/pengakhiran memakai transaksi MySQL dan lock PLKB lalu Desa; konflik pasangan memakai interval inklusif serta current locking read. Tanggal maksimal hari ini WITA, backdating beralasan; penugasan ulang setelah akhir lama diterima. |
| F3-04 | Nonaktif ditolak jika masih ada tugas sah aktif; pembatalan tidak dihitung aktif. Hard-delete PLKB tanpa histori diaudit; yang memiliki histori tetap ditolak policy/FK. |
| F3-05 | Policy fondasi digunakan, status/role/forced-change dibaca ulang di service, payload asing ditolak, mutasi/audit pada koneksi pinned yang sama. Audit gagal me-rollback identitas, penugasan, akhir, batal dan delete. |
| F3-06 | `balai:import-plkb {plkb\|penugasan} {path}` memakai template K-09 dan service yang sama. Default dry-run rollback termasuk audit; `--commit` menyimpan seluruh berkas valid, idempoten dan laporan penolakan tanpa nilai pribadi. Aktor `system:import`, alasan `impor data awal`; sumber/laporan sintetis temporary dihapus oleh tes. |
| F3-07 | Pembatalan Admin beralasan mempertahankan ID/relasi/tanggal, tanpa edit/delete/restore histori; pengganti melalui pembuatan biasa. Constraint F1 dan pengujian MySQL dipakai kembali. |

### Pengujian dan review

- Tes awal menunjukkan metode domain belum tersedia; dua tes halaman juga gagal saat scaffold belum memiliki schema/handler. Kesalahan fixture role diperbaiki terpisah dan tidak dihitung sebagai bukti penolakan domain.
- Paket F3 sebelum dua penambahan terakhir: `php artisan test --compact --no-ansi tests/Feature/PlkbTest.php tests/Feature/PlkbImportTest.php tests/Feature/PlkbPageTest.php tests/Feature/PlkbConcurrencyTest.php`: **18 passed (316 assertions)**, exit **0**, **63.09s**. Setelah tes tanggal WITA/tampilan Januari Indonesia: paket domain+halaman **9 passed (188 assertions)**, exit **0**, **38.56s**.
- Lima kasus dua proses MySQL memakai Admin berbeda, barrier dan `performance_schema.data_lock_waits`; proses kedua terbukti menunggu induk PLKB. Dua pembuatan konflik tepat satu sukses; pembatalan dahulu memungkinkan pengganti; pembuatan yang diperiksa saat konflik ditolak; kedua urutan penonaktifan/pembuatan tidak menghasilkan tugas aktif pada PLKB nonaktif. Histori/audit dan hasil akhir diperiksa; timeout/deadlock bukan hasil domain yang diterima.
- Review teknis terpisah menemukan risiko snapshot REPEATABLE READ pada impor banyak baris. Pemeriksaan konflik/dependensi/matching dan konteks redaksi parent kini memakai current locking read. Regresi dua koneksi membuat snapshot lama lalu commit histori/tugas aktif pesaing sebelum baris berikutnya: histori overlap dan nonaktif keliru ditolak, seluruh baris impor/audit di-rollback. Kedua temuan review dinyatakan tertutup pada pemeriksaan ulang; tidak ada temuan Important/Critical tambahan.
- Redaksi mempertahankan tanggal domain valid sebagai tanggal, bukan nomor telepon. Tes negatif awal membuktikan tanggal audit sebelumnya tersamar keliru. NIK, telepon dan alamat tetap tersamar, termasuk alamat parent PLKB yang diketik pada alasan pembatalan; nilai operasional tidak diubah.
- `php vendor/bin/pint --dirty --format agent` tertahan ownership Git. Fallback formatter dengan seluruh file/direktori PHP F3 secara eksplisit exit **0**; konfigurasi global/ownership Git tidak diubah. `npm.cmd run build` exit **0**, **61 modul**, **9.12s**. Route-list mengonfirmasi PLKB index/create/edit dan penugasan index/create, tanpa route edit/delete/restore histori.
- Checkpoint integrasi sesudah formatter: `php artisan test --compact --no-ansi` **729 passed (6913 assertions), 1 skipped**, exit **0**, **687.16s**. Yang dilewati hanya browser opt-in, yang dijalankan terpisah di bawah.
- Setelah checkpoint integrasi, dua tes feedback dialog tambahan mereproduksi **2 failed (18 assertions)**: error tanggal dari service tidak memakai path schema dialog, dan dialog pembatalan kedaluwarsa tidak memberi notifikasi. Callback kini memetakan error field ke state path schema, memberi notifikasi konflik lalu halt untuk error rekaman, dan mempertahankan aksi yang sudah mounted agar dapat mencapai validasi backend terkini; aksi normal pada histori terminal tetap disembunyikan. Otorisasi/transaksi service tidak dilonggarkan. Tes feedback **2 passed (23 assertions)**, exit **0**, **18.61s**, kemudian formatter dan paket regresi akhir seluruh F3 **22 passed (365 assertions)**, exit **0**, **72.31s**. Perintah akhir menambahkan `tests/Feature/PlkbActionFeedbackTest.php` ke empat file paket F3 di atas. Review terpisah menutup temuan feedback/visibility tanpa temuan Important/Critical tersisa. Suite integrasi penuh di atas mendahului perubahan feedback UI terakhir; paket F3 terakhir menguji perubahan itu beserta seluruh domain/impor/konkurensi F3.

### Pemeriksaan browser lokal

`SIKAD_BROWSER_CHECK=1` lalu `php artisan test --compact tests/Feature/PlkbBrowserTest.php`: **1 passed (10 assertions)**, exit **0**, **102.51s**. Browser bawaan tidak menyediakan tool eksekusi di sesi ini; fallback memakai Chrome **157.0.8103.51** terpasang dan CDP native Node, tanpa dependensi tambahan, dengan profil temporary tersendiri. Percobaan koneksi awal tertahan sebelum halaman; percobaan berikutnya menemukan selector fixture login yang keliru. Keduanya diperbaiki sebelum run lulus di luar sandbox.

Screenshot sementara `sikad-f3-browser-desktop.png`, `sikad-f3-browser-focus.png`, `sikad-f3-browser-mobile.png` diperiksa langsung: daftar Admin **1440×1000**, form **390×844**, NIK daftar tersamar/status teks, label/wajib terlihat, lima perpindahan Tab menuju kontrol berlabel dan fokus terlihat pada input tanggal, tanpa luapan horizontal root pada viewport tersebut. Ini pemeriksaan dasar alur PLKB Admin dengan data sintetis, bukan sertifikasi aksesibilitas, pengujian semua perangkat atau UI pribadi Kader. Tes browser opt-in terpisah dari suite otomatis/CI; tidak memprovisikan akun development.

### Pending Balai dan batas

- Daftar resmi jabatan, status kepegawaian, pangkat/golongan dan pendidikan; konfirmasi baseline wajib/opsional K-02 dan periode K-04 pada demo terkait. Sementara memakai teks tervalidasi, tanpa enum resmi buatan.
- Pemetaan/kesesuaian sumber operasional dan berita acara impor tetap memerlukan Balai setelah G0. Template/prototipe sintetis bukan pengesahan sumber nyata.
- DG-1/K-08/metrik adopsi, G0/F0-11, hosting F0-09 dan verifikasi produksi tetap pending sesuai task masing-masing. DG-2 menunggu kelompok F4; tidak mengklaim demo/UAT, benchmark target, CI baru, commit/push atau deployment.


## F4 - Identitas Kader dan penugasan Wilayah (16 November 2026)

Pelaksanaan F4-01 sampai F4-10 memakai data sintetis pada MySQL `db_sikad_balai_testing`, branch existing `fase/F3-plkb-penugasan`, revisi dasar `687b2fe` ditambah perubahan workspace F4 (tanpa commit baru). PHP **8.5.11**, Laravel **13.40.0**, Filament **5.11.1**, PHPUnit **12.5.43** diperiksa dari CLI/Composer. Boost MCP/search-docs tidak tersedia pada sesi ini; API dicocokkan dengan kode paket terpasang dan dokumentasi resmi Laravel 13/Filament 5. Direktori `.ai/rules` tidak tersedia.

### Rancangan, lingkup dan bukti per-task

Delegasi pengguna sejak F1-10 di CHANGELOG dan permintaan eksekusi berurutan F4 menjadi kewenangan melanjutkan tanpa approval manusia baru. Rancangan/tes negatif tetap disiapkan sebelum implementasi; review teknis terpisah dilakukan sebelum penutupan. Tidak mengklaim review manusia baru atau persetujuan Balai. Perubahan UI/font/login yang sudah ada pada workspace dipertahankan.

| Tugas | Hasil implementasi dan pengujian |
|---|---|
| F4-01 | `KaderService::save/delete`, resource `Kaders` dan halaman tambah/ubah/detail; validasi K-06, NIK teks unik 16 digit, domisili empat tingkat nasional konsisten, domisili luar kecamatan diperbolehkan. Input turunannya direset saat induk berubah; pilihan searchable dibatasi 50, daftar dipaginasi. Opsional kosong menjadi NULL dan update parsial mempertahankan field yang tidak dikirim. `KaderTest`, `KaderPageTest`, fondasi identifier/policy/schema pada suite penuh. |
| F4-02 | Koreksi NIK memerlukan alasan, mempertahankan ID/riwayat; audit before/after memakai masker + HMAC/version. Telepon/alamat tersamar, termasuk nilai parent yang disalin ke alasan penugasan. `KaderTest` membuktikan perubahan fingerprint dan tidak tersimpannya nilai lengkap. |
| F4-03 | Resource `PenugasanKaderWilayahs` dengan tambah halaman penuh, riwayat/filter Kader/jenis/status, target PPKBD per Desa dan Sub PPKBD per RW aktif dalam kecamatan operasional. Domisili tetap terpisah. `KaderPageTest` dan tes scope/jenis/RW nonaktif di `KaderTest`. |
| F4-04 | Scope aktif akhir NULL dan batal NULL, maksimal satu aktif per Kader dan target. Constraint generated UNIQUE F1 dipakai kembali, tanpa migration duplikat. `CoreDomainSchemaTest` memeriksa UNIQUE/CHECK/FK MySQL; `KaderTest` serta enam kasus `KaderConcurrencyTest` menguji service/locking. |
| F4-05 | `replace` atomik, target tetap/Kader berbeda, mulai baru > mulai lama, akhir lama H-1; konflik historis Kader ATAU target memakai interval inklusif, termasuk tanggal akhir = mulai baru. `KaderTest` dan aksi Livewire memeriksa penolakan tanggal sama, histori serta rollback. |
| F4-06 | `correct/end/cancel` khusus Admin, alasan wajib, tanggal mulai/akhir maksimal hari ini WITA, akhir >= mulai. Koreksi tidak mengganti relasi; pembatalan mempertahankan tanggal/ID/relasi, tanpa delete/restore/edit histori batal, pengganti melalui assign. Seluruh mutasi dan audit satu PDO/transaksi; audit gagal rollback. `KaderTest`, `KaderPageTest`, `KaderConcurrencyTest`; bukan persetujuan manusia/Balai. |
| F4-07 | Policy existing dipakai oleh resource dan service; aktor Admin aktif/forced flag dibaca ulang dengan lock. Tes guest/role/ownership/panel dari fondasi, penolakan stale Admin/non-Admin di service dan komponen Livewire yang sudah mounted setelah aktor berganti ke Kader. Histori/dependensi melarang delete identitas. Audit gagal tidak meninggalkan perubahan parsial. |
| F4-08 | `transfer` atomik mempertahankan Kader, menutup target lama H-1, memeriksa kedua target, menolak target baru terisi tanpa menutup tugas lama. Tes PPKBD → Sub PPKBD, antar-RW, kembali ke PPKBD; aksi Livewire dan histori diperiksa. |
| F4-09 | Tes sebelum **15:59:59 UTC** dan tepat **16:00:00 UTC** (pergantian hari WITA), tanggal mulai/akhir masa depan, inklusivitas akhir hari ini dan pergantian H-1 pada tengah malam. `KaderTest` dan helper `BalaiDateTest`; timestamp audit tetap memakai fondasi zona Balai. |
| F4-10 | `KaderImporter` dan `balai:import-kader {kader\|penugasan} {path}`, dry-run default, atomic commit, matching idempoten, laporan nomor baris/field tanpa nilai pribadi, aktor `system:import`. Pemetaan Sub PPKBD dari Desa + nomor RW ternormalisasi; tanggal historis dan akhir beralasan. `KaderImportTest` memeriksa dry-run, commit, pengulangan, NULL, overlap/tanggal, rollback seluruh berkas/audit failure, header dan larangan importer ketika terautentikasi. Tidak membuat akun login. |

Urutan lock service: aktor Admin, Kader menurut ID menaik, Desa menurut kode, RW menurut ID, lalu rekaman penugasan; semua operasi mutasi terkait memakai pola sama dan transaksi terpin dengan retry deadlock terbatas. Validasi konflik memakai current locking read, bukan snapshot historis transaksi. Enam kasus dua proses MySQL memakai dua Admin berbeda dan barrier: konflik Kader sama, target Desa sama dengan Kader berbeda, Kader sama pada Desa berbeda, target RW sama, pembatalan commit sebelum pengganti, dan pengganti diperiksa saat pembatalan belum terjadi. `performance_schema.data_lock_waits` membuktikan proses kedua benar-benar menunggu induk bersama; exit/result/histori/audit diperiksa. Tepat satu pembuatan konflik berhasil; kedua operasi boleh berhasil hanya pada urutan pembatalan dahulu. Timeout/deadlock tak tertangani bukan hasil yang diterima.

File utama: `app/KaderService.php`, `app/KaderImporter.php`, `app/Console/Commands/ImportKader.php`, dua direktori resource Admin di atas, scope `PenugasanKaderWilayah`, perluasan whitelist/konteks `AuditService/AuditRedactor`, factory sintetis Kader dan tes/fixture F4. Skema/dependensi/feature flag tidak berubah. Panduan Admin dan template impor diperbarui sesuai perilaku aktual.

### Pengujian yang dijalankan dan review

- Baseline terkait: `php artisan test --compact --no-ansi tests/Feature/CoreDomainSchemaTest.php tests/Feature/PolicyOwnershipTest.php tests/Unit/BalaiDateTest.php` → **108 passed / 617 assertions**, exit **0**, **128.78s**.
- Sebelum implementasi service: `KaderTest` → **11 failed / 44 assertions**, karena metode save/assign/delete belum tersedia. Scaffold halaman juga mereproduksi dua kegagalan schema/validasi; command impor awal belum terdaftar. Kesalahan setup BOM/sintaks dan urutan pengiriman snapshot pada tes diperbaiki terpisah, bukan bukti red aturan domain.
- Implementasi awal → 8 passed/3 failed karena pemanggilan helper tanggal mencoba me-resolve `DateTimeZone` tanpa zona; caller kini memakai zona aplikasi. Paket domain kemudian **11 passed**; paket domain/UI/impor/konkurensi **24 passed / 403 assertions**, exit **0**, **70.16s** sebelum tambahan pengujian akhir.
- Review teknis menemukan pencarian NIK CSV belum ditrim sebelum matching idempoten. Tes pengulangan NIK berspasi gagal sebelum fix, kemudian lulus. Tes Sub PPKBD juga membuktikan nama kolom pembanding RW harus `nomor_key`, bukan `nomor_normal`; diperbaiki setelah red. Kedua kasus awal **2 failed / 12 assertions**.
- Tes tambahan mereproduksi bypass tanggal masa depan pada riwayat identik yang sudah ada: expected exit 1, actual 0. Importer kini memanggil validator periode service sebelum melewati rekaman identik; tidak menggandakan aturan tanggal terpisah. `KaderImportTest` sesudah fix **6 passed / 69 assertions**, exit **0**, **17.98s**.
- Aksi Livewire ganti/pindah/koreksi, tanggal sama, feedback dialog kedaluwarsa, dan larangan edit/delete/restore histori diuji. Review ulang read-only menyatakan tidak ada temuan Critical/Important tersisa; review tidak mengklaim menjalankan ulang browser/DB.
- Checkpoint integrasi: `php artisan test --compact --no-ansi` → **758 passed / 7399 assertions, 2 skipped**, exit **0**, **518.89s**. Dua skip adalah browser opt-in F3/F4; F4 dijalankan terpisah di bawah.
- Paket akhir setelah tambahan tes tengah malam, otorisasi komponen mounted, redaksi alasan parent dan header/auth importer: `php artisan test --compact --no-ansi tests/Feature/KaderTest.php tests/Feature/KaderPageTest.php tests/Feature/KaderImportTest.php tests/Feature/KaderConcurrencyTest.php` → **30 passed / 485 assertions**, exit **0**, **67.02s**. Suite penuh di atas mendahului tambahan terakhir pada tes; kode produk tidak berubah setelah checkpoint itu.
- `php vendor/bin/pint --dirty --format agent` awal ditolak ownership Git di sandbox; perintah yang sama di luar sandbox berhasil, run akhir **passed**, exit **0**. Konfigurasi Git global tidak diubah. `npm.cmd run build` → exit **0**, **61 modul**, **12.97s**. Route-list mengonfirmasi identitas index/create/detail/edit; histori hanya index/create, tanpa edit/delete/restore.

### Pemeriksaan browser lokal

`SIKAD_BROWSER_CHECK=1`, lalu `php artisan test --compact --no-ansi tests/Feature/KaderBrowserTest.php` → **1 passed / 10 assertions**, exit **0**, **89.29s** di luar sandbox. Percobaan sandbox tertahan saat menunggu server port 8020, proses tes/server yang diverifikasi dihentikan; run itu bukan kelulusan atau kegagalan UI. Tool eksekusi Browser/Node REPL tidak tersedia pada sesi ini; fallback mengikuti fixture F3: Chrome lokal **157.0.8103.51**, CDP native Node, profil sementara terpisah, tanpa dependensi baru.

Screenshot sementara di `%TEMP%/sikad-f4-browser-{desktop,focus,mobile}.png` diperiksa langsung: daftar Admin **1440×1000**, form Admin **390×844**, NIK daftar tersamar, field berlabel, lima perpindahan Tab menuju kontrol terlihat/berlabel dan fokus pada tanggal. Root halaman tidak meluap horizontal pada viewport tersebut; form sempit satu kolom. Lingkungan ini memakai locale/tema sistem existing (kontrol bawaan berbahasa Inggris, mode gelap); pemeriksaan bukan bukti kepatuhan seluruh token/locale, zoom 200%, semua browser atau sertifikasi aksesibilitas. Konsolidasi UI global tetap F7-05; tidak mengklaim pemeriksaan fitur pribadi Kader yang belum dibangun pada fase ini.

### Pending Balai dan batas penerimaan

- **DG-2 pending Balai:** demo F3+F4, konfirmasi K-04 (interval inklusif/H-1/penolakan tanggal sama/koreksi salah input) dan K-06 (wajib/opsional serta nilai pilihan jenis kelamin). Pilihan `Laki-laki/Perempuan` adalah baseline developer, bukan enum resmi yang sudah disahkan.
- Format berkas operasional/peta kolom K-09 dan sumber data awal menunggu Balai. Template yang diuji sintetis; pemrosesan data nyata tetap setelah G0.
- G0, DG-1/K-08, hosting/operasional serta UAT tetap terbuka. F4-01 sampai F4-10 selesai secara teknis; exit fase F4+DG-2 belum terpenuhi sampai demo/keputusan dicatat. Tidak ada klaim CI baru, commit/push/merge/deployment, benchmark hosting atau persetujuan formal Balai.

## F5 - Kelompok dan keanggotaan Poktan (17 November 2026)

### Cakupan dan dasar pelaksanaan

Pengguna meminta F5-01 sampai F5-09 dikerjakan berurutan hingga selesai tanpa menunggu instruksi antar-task; keputusan Balai dicatat pending. Mandat ini meneruskan delegasi teknis sejak F1-10, tanpa mengesahkan baseline Balai atau G0. Pengembangan memakai data sintetis dan database `db_sikad_balai_testing`, menggunakan tabel/model/constraint/policy F1 tanpa migration atau dependensi baru. Rencana pelaksanaan: domain kelompok dan tes negatif; domain keanggotaan/transfer/batal dan tes; lima submenu serta histori; importer; pengujian dua Admin MySQL; review teknis; browser dan regresi penuh.

| Task | Implementasi dan cakupan bukti |
|---|---|
| F5-01 | Satu tabel/model lima jenis existing; kode SIGA manual teks unik maksimal 100, nol depan dipertahankan. |
| F5-02 | Lima resource tipis dengan schema/table/page bersama; jenis konstanta kelas resource dan query sesuai submenu. Create/edit halaman penuh; spoof jenis Livewire tidak mengubah jenis, URL edit jenis lain 404. |
| F5-03 | Service memvalidasi wajib/opsional, scope kecamatan, hierarki/status RW/RT; NULL untuk opsional kosong. Peringatan nama serupa pada jenis/Desa sama tanpa menolak kode berbeda. Constraint MySQL F1 digunakan kembali. |
| F5-04 | Koreksi kode beralasan dengan audit; nonaktif ditolak saat anggota aktif; kelompok dengan histori tidak dapat dihapus. Delete kelompok tanpa histori diaudit dan rollback bila audit gagal. |
| F5-05 | Maksimal satu Poktan aktif per Kader lintas jenis; periode inklusif tanpa overlap, tanggal maksimal hari ini WITA, backdating beralasan. |
| F5-06 | Transfer Kader sama ke kelompok berbeda, akhir lama H-1 dan mulai baru > mulai lama; seluruhnya atomik. Penugasan Wilayah tetap dapat aktif bersamaan. Koreksi periode tidak mengubah relasi. |
| F5-09 | Pembatalan Admin beralasan menyimpan waktu/alasan tanpa mengubah ID/relasi/tanggal; lock Kader lalu kelompok, transfer mengunci ID kelompok menaik. Histori Dibatalkan, tanpa delete/restore/edit relasi; scope aktif dan konflik mengecualikan batal. |
| F5-07 | Domain, HTTP/Livewire, policy, audit/redaksi/rollback, constraint dan sembilan urutan dua proses MySQL bersinkronisasi; rincian hasil di bawah. |
| F5-08 | `balai:import-poktan {kelompok|keanggotaan} {path}`: default dry-run, commit seluruh berkas valid, matching idempoten, laporan nomor baris/field tanpa nilai pribadi. Service sama, audit `system:import`; template dan pemetaan pada import_data_awal.md. |

### Tes negatif, hasil bertahap dan review

- Run domain awal `php artisan test --compact tests/Feature/PoktanTest.php`: 6 failed/24 assertions karena rules/save/assign/cancel belum tersedia. Run halaman awal 2 failed/1 passed/18 assertions karena scaffold belum memiliki schema/handler. Run importer awal setelah kesalahan import class pada fixture diperbaiki: 3 failed/12 assertions karena headers dan command belum tersedia. Kesalahan fixture tidak dihitung sebagai bukti penolakan domain.
- Review teknis AI terpisah menemukan koreksi dapat membuka kembali anggota pada kelompok nonaktif dan pemilihan RT baru di bawah RW lama nonaktif. Tes reproduksi keduanya menghasilkan 2 failed/10 assertions sebelum perbaikan. Service kini memeriksa target saat hasil koreksi aktif dan RW aktif saat RT berubah; lokasi/histori lama tetap dapat dikoreksi. Kedua regresi lulus dalam paket berikutnya.
- Importer semula ditolak allowlist AuditService. Integrasi izin sistem dibatasi tepat subject KelompokKegiatan/KeanggotaanPoktan dan aksi create/update kelompok/create keanggotaan, console tanpa principal. Konteks redaksi keanggotaan mencakup identitas Kader serta kontak/alamat kelompok; ID kelompok dicatat pada before/after audit. Tes principal login dan kegagalan audit tetap menolak/rollback.
- Paket domain+halaman+impor+konkurensi sebelum tambahan tiga tes terakhir: 24 passed/402 assertions, exit 0, 114.87s. Setelah tambahan spoof/mounted action, tengah malam/redaksi dan impor RW/RT, paket domain+halaman+impor `php artisan test --compact --no-ansi tests/Feature/PoktanTest.php tests/Feature/PoktanPageTest.php tests/Feature/PoktanImportTest.php`: 18 passed/303 assertions, exit 0, 137.60s. Tiga kesalahan import class tes tambahan diperbaiki sebelum hasil ini.
- Sembilan kasus dua proses MySQL memakai Admin berbeda, penghalang stdin dan bukti `performance_schema.data_lock_waits`: pembuatan konflik; batal dahulu/pengganti dahulu; dua urutan nonaktif/tambah anggota; dua transfer sama; dua urutan transfer/batal; Kader sama pada kelompok berbeda. Hasil diperiksa melalui exit validasi/sukses, jumlah histori/audit dan maksimal satu aktif. Deadlock/timeout tak tertangani bukan kelulusan.
- `npm.cmd run build`: exit 0, Vite 7.3.7, 61 modul, 20.50s. `php artisan route:list --path=admin --except-vendor --no-ansi`: 41 rute, lima kelompok memiliki index/create/edit; keanggotaan hanya index/create tanpa endpoint edit/delete histori.
- Perintah wajib `php vendor/bin/pint --dirty --format agent` tertahan ownership Git (`--dirty` tidak tersedia). Formatter dijalankan pada seluruh file/direktori PHP yang diubah secara eksplisit dengan `--format agent`, exit 0. Tidak mengubah ownership atau konfigurasi Git global.

### Batas cakupan dan keputusan Balai

- DG-3 pending Balai: demo lima jenis/anggota, konfirmasi K-03 dan K-04, format kode SIGA resmi, daftar pilihan PLKB dan kesesuaian sumber/peta kolom impor K-09. Nama ketua/pembina tetap teks, tanpa menambah field/FK/format resmi.
- Bagian Register dari T-52/T-69 tetap diuji pada F6-01; F5 membuktikan sumber data/relasi, scope aktif dan histori pembatalan, bukan Register yang belum dibangun. Fitur pribadi Kader tetap kelompok K-08; tidak diaktifkan oleh perubahan ini.
- Data nyata/G0, DG-1/DG-2/K-08, hosting, benchmark target, UAT dan deployment tetap terbuka. Tidak ada persetujuan formal Balai, impor nyata, commit/push/merge atau CI baru dari pengerjaan ini.

### Pemeriksaan Chrome lokal

`SIKAD_BROWSER_CHECK=1`, lalu `php vendor/bin/phpunit --no-progress tests/Feature/PoktanBrowserTest.php`: **1 passed / 10 assertions**, exit **0**, **33.266s**, Chrome **157.0.8103.51**, di luar sandbox. Tool eksekusi Browser/Node REPL tidak tersedia; fallback mengikuti fixture proyek, memakai CDP native Node dan Chrome terpasang tanpa dependensi baru. Server PHP langsung memakai router Laravel pada port loopback 8021 dan environment testing, menggantikan supervisor Artisan yang tertahan pada percobaan awal; server/profil temporary ditutup sesudah tes.

Percobaan sandbox berhenti pada timeout CDP `Page.enable`; percobaan berikutnya menemukan pemeriksaan label fixture tidak mengenali nama aksesibel tombol clear Select. Pemeriksaan kini menerima label field atau aria-label/aria-labelledby/title. Pengurutan submenu tambahan sempat menyebabkan 500 sesudah login karena import kelas terlewat, dibuktikan melalui respons browser dan metadata log; import diperbaiki sebelum run lulus. Percobaan yang gagal tidak dihitung sebagai kelulusan.

Screenshot `%TEMP%/sikad-f5-browser-{desktop,focus,mobile}.png` diperiksa langsung, dengan hasil JSON temporary terpisah. Desktop 1440x1000 menampilkan lima submenu, pencarian, kode/nama/Desa, jumlah anggota aktif, tanggal Indonesia dan status bertulisan. Form 390x844 satu kolom, label dan submit tersedia; root tidak meluap horizontal pada dua viewport tersebut. Lima perpindahan Tab mencapai kontrol terlihat dengan label/nama aksesibel; screenshot fokus memperlihatkan border fokus RT. Ini pemeriksaan terbatas Admin, bukan sertifikasi aksesibilitas atau pemeriksaan seluruh kontrol/perangkat/zoom 200%. Tema sistem gelap dan terjemahan kontrol bawaan existing tetap terlihat; konsolidasi UI global/locale di F7-05. Fitur pribadi Kader belum dibangun pada fase ini.

### Temuan pembacaan snapshot pada pemeriksaan akhir

Pemeriksaan akhir menemukan validasi target transfer/koreksi dapat memakai snapshot REPEATABLE READ sebelum menunggu lock kelompok. Dua tes MySQL bersinkronisasi membuktikan kedua transaksi salah diterima setelah kelompok dinonaktifkan: `php artisan test --compact --no-ansi tests/Feature/PoktanConcurrencyTest.php --filter='target deactivated|group deactivated'` menghasilkan **2 failed / 22 assertions**, 19.60s. Status target/scope kini dibaca dengan locking current read; pemeriksaan anggota aktif sebelum nonaktif, RW aktif untuk RT baru, serta konteks kelompok pada audit juga memakai current read. Setelah perbaikan, paket konkurensi **11 passed / 173 assertions**, exit **0**, 60.24s. Satu skenario tambahan memulai snapshot lama pada koneksi impor, lalu menunggu anggota baru commit sebelum mencoba menonaktifkan kelompok; hasilnya diverifikasi pada run final. Total skenario konkurensi final menjadi 12.

Run suite penuh pertama dihentikan untuk menangani temuan ini dan tidak dianggap bukti kelulusan. Run suite penuh final dimulai ulang setelah perbaikan dan formatter; kode produk tidak diubah selama run final.

### Hasil integrasi final

`php artisan test --compact --no-ansi` sesudah perbaikan current read dan formatter: **792 passed / 7928 assertions, 3 skipped**, exit **0**, **625.29s**. Tiga skip adalah browser opt-in PLKB/Kader/Poktan; browser Poktan dijalankan terpisah dan lulus seperti di atas. Run ini mencakup 12 skenario konkurensi F5, constraint MySQL existing, kebijakan dua panel, audit/redaksi/rollback, serta regresi F1-F4. Database development tidak digunakan untuk fixture tes. Tidak ada kode produk yang berubah sesudah run ini.

Setelah suite penuh, tes halaman yang sama diperluas untuk membuktikan dua kelompok dengan nama/jenis/Desa sama dan kode berbeda tetap dapat disimpan dengan peringatan; `php artisan test --compact --no-ansi tests/Feature/PoktanPageTest.php --filter=test_five_submenus_create_edit_isolate_kind_and_warn_on_similar_name` menghasilkan **1 passed / 55 assertions**, exit **0**, **50.51s** setelah Pint (passed). Ini penambahan assertion pada tes, tanpa perubahan kode produk.


## F6 - Register dan dashboard Admin (17 November 2026)

Implementasi lokal memakai data sintetis: lima submenu Register bersumber dari keanggotaan yang sama, tanpa route create/edit atau aksi mutasi. Query server membatasi jenis dan mengecualikan pembatalan pada seluruh filter; default/reset Aktif, histori kelompok nonaktif tersedia, satu baris per periode, NIK tersamar, Desa dari lokasi kelompok, urutan nama lalu ID keanggotaan. Dashboard memuat enam penghitung, grafik lima jenis dengan tabel pendamping pembaca layar, serta daftar Kader/kelompok terbaru. Widget memeriksa Admin aktif pada backend; tidak membuka fitur Kader K-08. Statistik/grafik dimuat langsung tanpa polling otomatis.

Bukti pengujian awal: AdminRegisterDashboardTest 4 passed/42 assertions; kemudian cakupan diperluas untuk seluruh submenu, penghitung bukan nol, akun nonaktif, penugasan berakhir/batal dan nama sama. `php artisan test --compact`: 797 passed / 8018 assertions, 4 skipped, exit 0, 1634.57s. Empat skip adalah browser opt-in (termasuk F6 yang dijalankan terpisah). Kode produk tidak berubah selama run integrasi. Assertion keamanan tambahan pada tes F6 diverifikasi ulang terpisah setelah suite penuh. AdminRegisterBrowserTest opt-in Chrome 157.0.8103.51: 1 passed/10 assertions, 210,47 detik. Desktop 1440x1000 dan mobile Admin 390x844 tidak memiliki overflow halaman; Register memakai gulir tabel sendiri. Screenshot dashboard, desktop dan mobile diperiksa dari direktori temporer `sikad-f6-browser-*`. Navigasi Tab memeriksa lima kontrol bernama dan terlihat: hanya smoke check, bukan bukti seluruh checklist keyboard/fokus atau sertifikasi aksesibilitas. Kader mobile tidak diubah pada F6 Admin.

Harness browser diperbaiki agar tidak memuat ulang dashboard selama redirect login masih memproses widget; percobaan awal timeout tidak dihitung lulus. Durasi tes lokal bukan benchmark staging/NFR. Pint --dirty --format agent dijalankan dengan pengecualian kepemilikan Git hanya pada proses, tanpa mengubah konfigurasi global. Review independen tidak menemukan cacat kode terkonfirmasi; temuan cakupan penghitung bernilai nol ditindaklanjuti dengan fixture bukan nol.

Pending Balai: DG-1/DG-2/DG-3, keputusan K-08, demo DG-4, kebutuhan ekspor/cetak, kanal password sementara dan format impor awal. Tidak ada deployment, impor nyata, penetapan SLA atau penutupan G0.

Verifikasi akhir assertion F6 sesudah suite dan Pint: `php artisan test --compact --no-ansi tests/Feature/AdminRegisterDashboardTest.php` menghasilkan **5 passed / 83 assertions**, exit **0**, **29.75s**. Mencakup penghitung bukan nol, akun nonaktif, penugasan berakhir/batal, kelima submenu dan histori kelompok nonaktif, reset filter, lokasi kelompok, masking, urutan nama sama, route mutasi tidak tersedia, URL Admin dan widget Livewire ditolak untuk Kader ketika flag aktif. Tidak ada perubahan kode produk sesudah suite penuh.

## K-08 — Panel pribadi dan akun Kader (18 November 2026)

Pengujian sintetis MySQL melalui PHPUnit untuk KaderAccountsTest, KaderPersonalTest, PanelFoundationTest, PanelAccessCheckpointTest, PasswordSecurityCheckpointTest dan PasswordPageTest menghasilkan **116 lulus, 955 assertion, 1 browser opt-in dilewati**, exit 0. Sebelum implementasi, tes halaman pribadi gagal karena dashboard belum menampilkan identitas pemilik, dan tes provisioning gagal karena operasi belum tersedia.

- **F1-11/F6-05** memverifikasi pembuatan dari identitas yang ada, normalisasi dan penolakan username duplikat pada aksi Livewire, audit perubahan akun, rollback reset saat audit gagal, password sementara pada efek sukses pertama tanpa nilai di snapshot/halaman ulang, dan penolakan sesi lama setelah nonaktif lalu aktif kembali. Hash password mengikat sesi untuk reset. Penanda generasi sesi yang nullable memutus sesi tanpa mengubah kredensial saat akun dinonaktifkan. Pengujian cakupan akun dijalankan tanpa akun nyata.
- **F6-03/F6-04** memverifikasi dashboard/profil/riwayat HTTP, data pemilik tetap dipilih ketika URL memuat ID lain, data Poktan lain tidak muncul pada HTTP atau refresh Livewire, histori batal tetap terlihat, NIK disamarkan, dan akses tetap tersedia tanpa penugasan Wilayah aktif. Perubahan password memakai alur existing, dengan regresi akses, forced change dan sesi.
- **Review teknis** memeriksa otorisasi, transaksi, revokasi sesi, pesan validasi per field, kunci dua paginator dan ketersediaan gaya pada panel. Pint dengan daftar berkas eksplisit lulus setelah opsi --dirty tertahan ownership Git.
- **Pending Balai:** keputusan tertulis K-08, demo DG-4, kanal penyerahan password sementara, kebutuhan ekspor/cetak, dan format impor awal. Flag produksi tetap mati secara default.
- **Browser K08-01:** Chrome headless lulus terpisah (**1 tes, 7 assertion**, exit 0, 132,605 detik). Pada desktop Admin 1440×1000, halaman akun tidak meluap, reset membuka dialog password sementara, tombol Tutup mendapat fokus, dan Escape menutup dialog serta menghapus teks rahasia. Pada Kader 390×844, Enter membuka Profil Saya, NIK tampil tersamar, halaman tidak meluap, dan keadaan kosong Riwayat dapat dibuka. Ini smoke test dua viewport. Percobaan awal startup/navigasi timeout dan tidak dihitung lulus.

## Konsolidasi F7 — 21 November 2026

Lingkungan lokal memakai PHP 8.5.11, Laravel 13.40.0, Filament 5.11.1, PHPUnit 12.5.43 dan database MySQL sintetis `db_sikad_balai_testing`. Basis checkout `52dfd87` dengan perubahan UI yang sudah ada di working tree. Status pada matriks mengacu pada cakupan yang disebutkan.

Suite awal `php vendor/bin/phpunit --colors=never` memeriksa 807 tes dalam 13:58, dengan 7.994 assertion, 4 kegagalan, 2 error dan 5 browser opt-in dilewati, exit 1. Enam kasus membuat atau mengimpor Kader dengan fixture domisili acak di luar Bati-Bati. PRD FR-01/US-02 membatasi domisili baru atau perubahan domisili ke Bati-Bati. Fixture positif dipindahkan ke wilayah sintetis Bati-Bati, tes negatif domisili luar ditambahkan, dan aturan aplikasi dipertahankan. Retest `KaderTest`, `KaderPageTest` dan `KaderImportTest` menghasilkan 24 tes, 392 assertion, exit 0.

Regresi final setelah Pint dengan `SIKAD_PROFILE_LISTS=1` menghasilkan **88 tes lulus, 1.002 assertion, exit 0 dalam 101,772 detik**. Perintah `php vendor/bin/phpunit --colors=never` dijalankan dengan sembilan berkas Feature: `AdminListPerformanceTest`, `AdminRegisterDashboardTest`, `AuditLogPageTest`, `AuditProtectionTest`, `KaderTest`, `KaderPageTest`, `KaderImportTest`, `KaderPersonalTest` dan `PanelAccessCheckpointTest`. Tes gabungan pencarian/filter Audit Log sebelumnya gagal sebelum implementasi. F7-04 tetap terbuka untuk cakupan manual P0 yang belum lengkap.

| Fase target | Skenario | Status dan bukti |
|---|---|---|
| F7 | T-01/02/55/56/61, wilayah nasional dan RW/RT | Skenario lokal terdokumentasi pada [F2](#f2---wilayah-nasional-dan-rwrt-15-november-2026). |
| F7 | T-07/08/24/25/53/68, PLKB dan penugasan Desa | Skenario lokal terdokumentasi pada [F3](#f3---plkb-dan-penugasan-desa-15-november-2026). |
| F7 | T-03/04/05/28/33/34/37/44–48, Kader dan penugasan Wilayah | Skenario lokal terdokumentasi pada [F4](#f4---identitas-kader-dan-penugasan-wilayah-16-november-2026). |
| F7 | T-06/09/10/26/27/29/52/62/67/69/70, Poktan dan integritas lintas modul | Skenario lokal terdokumentasi pada [F5](#f5---kelompok-dan-keanggotaan-poktan-17-november-2026). Efek terhadap Register diperiksa oleh `AdminRegisterDashboardTest`. |
| F7 | T-11/11a/11b, Register | Bukti lokal filter, sumber kolom, masking, histori dan urutan pada [F6](#f6---register-dan-dashboard-admin-17-november-2026). Paginasi lintas halaman setiap jenis masih perlu bukti khusus. |
| F7 | T-12/13/14/16/40/58/66/71, fitur Kader | Cakupan sintetis pada [K-08](#k-08--panel-pribadi-dan-akun-kader-18-november-2026). Cakupan MVP menunggu keputusan tertulis Balai. |
| F7 | T-19 (idle/throttle), T-21/22/23/36/41/49/54/63/64/65/72, autentikasi dan kedua panel | Cakupan fondasi pada [F1-13](#f1-13---regresi-keamanan-dua-panel-14-november-2026), [pemulihan Admin](evidence/F1-12-admin-recovery.md) dan [provisioning](evidence/F1-06-final-review.md). Flag mati tetap diuji. |
| F7 | T-20/47/52/53 dan F-10, konkurensi | Kasus pada `PlkbConcurrencyTest`, `KaderConcurrencyTest` dan `PoktanConcurrencyTest` lulus pada suite awal. Dua worker menguji lock wait, kedua urutan pembatalan/pengganti, keadaan akhir dan audit. |
| F7 | T-17/35/38/43/46/57/59/73, Audit Log dan redaksi | `AuditLogPageTest`, `AuditServiceTest`, `AuditRedactionTest`, `AuditProtectionTest`, `UserAuditSchemaTest` serta tes rollback tiap modul. MySQL menolak DELETE pada setiap usia di sekitar dua tahun. Probe kredensial sintetis terpisah membuktikan SELECT/INSERT berfungsi dan mutasi/DDL audit ditolak. Tidak ditemukan job aplikasi yang menghapus audit. Verifikasi kredensial runtime dan prosedur retensi instansi menunggu target. |
| F7 | T-39/50/51/60/78, impor sintetis, tanggal dan normalisasi | `PlkbImportTest`, `KaderImportTest`, `PoktanImportTest`, tes domain dan `BalaiTimezoneTest`. Bukti per modul historis tersedia. Cakupan kombinasi tiap jalur Livewire dan batas tengah malam masih perlu dicocokkan dengan AC. |
| F7 | T-74, CSRF/output/query/error | `PanelAccessCheckpointTest` mengaktifkan pemeriksaan CSRF pada HTTP Livewire kedua panel dan membuktikan permintaan tanpa token ditolak serta token valid diterima. `AuditLogPageTest` memeriksa markup sintetis ditampilkan sebagai teks dan NIK tersamar. `ObservabilityTest` mencakup error tanpa rahasia. Skenario input menyerupai SQL dan output pada seluruh permukaan terkait masih parsial. |
| F7 | T-77, repositori dan build; T-42, advisori | `composer audit --locked --no-interaction --format=summary` exit 0, tidak ada advisori. `npm.cmd run build` exit 0, Vite 7.3.7 menghasilkan manifest dan bundle. Berkas tracked untuk pola `.env*`, dump/CSV/SQL/arsip dan berkas kunci diperiksa, hanya contoh environment ditemukan. Visibilitas repo, pemeriksaan rahasia seluruh isi/riwayat dan hasil CI untuk working tree ini belum terverifikasi. |
| F7 | F-01–F-09, alur Filament | Bukti lokal tersebar pada tes panel, resource dan akun di atas. Pemetaan tes saja tidak menutup skenario manual yang masih terbuka. |
| F7 | F-11 dan T-75, UX dan query | Lima smoke test Chrome lulus. Profil lokal merekam pertumbuhan query per baris pada Kader, PLKB dan Poktan. Paginasi daftar dan batas opsi desa diuji. Tanggal Indonesia diuji pada Audit Log, Register dan profil/riwayat Kader. |
| F7 | T-30, staging dan benchmark | Terblokir oleh F0-09/F7-11. [Profil K-05 v1](performance.md#profil-skenario-f7-v1) tersedia. |
| F8 | T-18/31/32, T-19 (HTTPS target), T-38 (verifikasi ulang akun target) | Belum dijalankan. Mencakup backup/restore, UAT/serah terima, TLS/header target dan hak runtime/migration/restore. |
| F8 | T-72 (provisioning target), T-73 (restore dan kunci), T-76 (backup/error/uptime target), T-77 (operasional CI/runbook), T-78 (impor nyata), T-79 (privasi/G0) | Belum dijalankan. Cakupan sintetis fase sebelumnya tetap dirujuk di atas. |

**Review F7-10.** Dua checkpoint manusia dapat ditelusuri pada [F1-02 skema](evidence/F1-02-final-review.md), [F1-03 constraint](evidence/F1-03-final-review.md), [F1-04 akses panel](evidence/F1-04-final-review.md), [F1-05 policy](evidence/F1-05-final-review.md), [F1-06 provisioning](evidence/F1-06-final-review.md), [F1-07 password/sesi](evidence/F1-07-final-review.md), [F1-08 login](evidence/F1-08-final-review.md) dan [F1-09 throttle](evidence/F1-09-final-review.md). Bukti F1-10 dan modul berikutnya mencatat delegasi dan review teknis. Untuk lintas modul, bukti dua checkpoint manusia atas audit/redaksi/rollback, locking pada wilayah dan Poktan, akun Kader, dan impor sintetis belum lengkap. Review teknis F7 memperkuat fixture hierarki Bati-Bati, verifikasi penolakan DELETE pada tiap umur audit dan pemeriksaan pagination/opsi relasi. F7-10 tetap terbuka sesuai PRD §15.2.

**Konfigurasi F7-07.** Kedua panel memakai guard `web`, middleware sesi/akun aktif dan pemeriksaan password terkini. Handler log membatasi rincian exception, dan tes observabilitas mencakup respons health/error. `composer validate --strict --no-interaction` menyatakan manifest valid. `.env.example` memakai debug untuk pengembangan; runbook menetapkan `APP_DEBUG=false` dan URL HTTPS untuk target. Atribut cookie pada respons target, HSTS, perlindungan frame, `X-Content-Type-Options`, dan respons error di balik konfigurasi proxy target belum diperiksa.

### Profil daftar lokal F7-05

`SIKAD_PROFILE_LISTS=1` menjalankan `AdminListPerformanceTest` melalui PHPUnit. Profil memuat komponen Livewire awal pada MySQL, dengan pengaturan halaman 25 baris pada dua volume fixture. Volume K-05 berisi 1.000 Kader, 200 kelompok, 50 PLKB, 10.000 audit dan 1.000 keanggotaan Register BKB. Data kecil berisi satu baris tiap daftar. Angka HTML mengukur komponen dalam harness tes. Cache jaringan, rendering browser dan durasi transfer tidak diukur.

| Daftar | Query kecil → K-05 | Ulangan maksimum bentuk query | Ukuran HTML kecil → K-05 |
|---|---:|---:|---:|
| Kader | 18 → 258 | 10 → 130 | 67.435 → 349.893 byte |
| PLKB | 13 → 157 | 8 → 80 | 57.692 → 325.819 byte |
| Kelompok BKB | 14 → 158 | 8 → 80 | 71.431 → 382.990 byte |
| Register BKB | 6 → 6 | 1 → 1 | 64.943 → 360.509 byte |
| Audit Log | 4 → 4 | 1 → 1 | 51.796 → 263.669 byte |

Pada volume K-05, halaman kedua memuat 25 record dengan ID berbeda dari halaman pertama pada kelima daftar. Pilihan desa domisili di form Kader mengembalikan 1 lalu 50 hasil yang tetap di dalam kecamatan terpilih, dengan 1 query pada masing-masing volume. JSON opsi berukuran 87 lalu 4.238 byte pada run tersebut.

Pertumbuhan query perlu ditindaklanjuti sebelum F7-05 ditutup. Pembacaan kode memperlihatkan query ulang akun aktif dan keberadaan record pada policy aksi per baris, walau relasi daftar sudah eager-loaded. Perubahan pada jalur tersebut perlu tetap membuktikan penolakan role, kepemilikan record, dan pencabutan sesi di HTTP serta Livewire. Data di atas adalah diagnostik lokal.

Regresi tanggal Register gagal pada tampilan NULL karena placeholder memakai byte Windows-1252; placeholder diperbaiki menjadi `—` dalam UTF-8. Tes profil dan riwayat Kader menguji nama bulan Indonesia. Tes `AuditLogPageTest` menguji timestamp dengan jam pada zona Balai. Format DATE tersimpan dan date picker mengikuti alur yang ada.

**Peramban F7-05.** `SIKAD_BROWSER_CHECK=1` dan `SIKAD_K08_BROWSER_CHECK=1`, lalu `php vendor/bin/phpunit --filter 'AdminRegisterBrowserTest|test_browser_admin_password_dialog_and_kader_mobile_profile' --colors=never --debug`, menghasilkan dua tes lulus, exit 0. Chrome headless menguji Register pada desktop 1440×1000 dan Admin sempit 390×844, dengan navigasi Tab melalui lima kontrol dan tanpa overflow halaman. Screenshot Register desktop diperiksa; tabel menggunakan gulir horizontal sendiri. Alur akun menguji fokus dialog Admin, penutupan dengan Escape dan penghapusan password sementara dari tampilan. Pada Kader 390×844, Enter membuka profil, NIK tersamar dan halaman tidak meluap. Percobaan awal tertahan pada startup server dan dihentikan. Percobaan ulang sukses dengan izin menjalankan server dan Chrome lokal. Cakupan ini masih berupa smoke test.

Tiga tes opt-in tambahan, `KaderBrowserTest`, `PlkbBrowserTest` dan `PoktanBrowserTest`, lulus dengan **30 assertion**, exit 0 dalam 118,232 detik. Ketiganya mencakup tampilan formulir Admin desktop dan sempit serta navigasi fokus dan label dari lima langkah Tab. Validasi domain tetap tercakup pada feature test Livewire.

Run ulang `AdminRegisterBrowserTest` dengan pencatatan waktu lulus dengan **10 assertion**, exit 0 dalam 49,896 detik. Satu sampel desktop Chrome 157.0.8103.80 pada loopback mencatat first contentful paint 1.844 ms, DOMContentLoaded 1.939 ms, load 2.041 ms, dan akhir unduh aset terakhir 1.911 ms untuk 14 entri link/script/CSS yang terukur. Pencarian tanpa hasil memerlukan 2.699 ms dari sebelum input sampai keadaan kosong terlihat, termasuk debounce dan polling browser. Angka ini bersifat diagnostik lokal. Temuan pertumbuhan query dan pemeriksaan UX di luar alur yang diuji tetap tercatat pada F7-05.

### Verifikasi lanjutan F-11 — 10 Desember 2026

**Status parsial.** Pengujian memakai akun dan data sintetis pada MySQL `db_sikad_balai_testing`, dengan browser headless di Windows dan viewport sempit sebagai simulasi layar ponsel.

- **Admin.** Konfirmasi pengembalian R1/PUS menyebut desa, periode, dan tujuan koreksi. Pada zoom Chrome 200%, pembatalan menjaga catatan di formulir dan status laporan di database. Dialog kata sandi sementara menampilkan username penerima, menerima fokus, dan membersihkan kata sandi dari tampilan saat ditutup dengan Escape.
- **Kader.** Pada viewport Chrome 390 × 844, Enter membuka profil, NIK tampil tersamar, dan riwayat TPK hanya memuat milik akun yang masuk. Pada Register R1/PUS, Escape membatalkan hapus baris. Membatalkan peringatan saat menekan **Kembali** mempertahankan isian yang belum dikirim.
- **Kedua panel.** Pada zoom Chrome 200%, ketiga kolom wajib ubah kata sandi tetap berlabel, tombol simpan tercapai lewat Tab, dan kesalahan kata sandi lama tampil serta terhubung ke kolomnya. Skenario Register Admin, Data Kader, PLKB, dan Poktan juga lulus di Chrome.

| Bukti pengujian | Hasil dan cakupan |
|---|---|
| `R1PusTest` dan `KaderAccountsTest`, dengan Chrome opt-in | **8 tes, 123 asersi** untuk regresi perubahan R1/PUS dan dialog akun pada tahap tersebut. |
| `LocalAreaPageTest`, `AdminRegisterDashboardTest`, `PlkbActionFeedbackTest`, `PasswordPageTest`, `KaderAccountsTest`, dan `BalaiDateTest`, dengan Chrome opt-in | **49 tes, 671 asersi**, termasuk validasi, filter, pagination, tanggal, dan skenario browser kedua panel. |
| `AdminRegisterBrowserTest` dengan Edge 158 | **1 tes, 10 asersi**. Register Admin 1440 × 1000 dan 390 × 844, lima kontrol terlihat dan bernama saat dinavigasi dengan Tab, serta pesan pencarian kosong. Percobaan awal melewati batas waktu saat login. Pengulangan lulus setelah fixture menunggu kedua input siap. |
| `AdminRegisterBrowserTest` dengan Firefox 161 | **1 tes, 12 asersi**. Register Admin pada dua viewport yang sama, lima kontrol dapat dicapai dengan Tab, dan pesan pencarian kosong. Pada lebar 390 px, login Kader berhasil, profil terbuka lewat Enter, halaman tidak melebar, dan NIK tersamar. Fixture memakai WebDriver BiDi bawaan Firefox. |

Untuk mengulang, gunakan `SIKAD_K08_BROWSER_CHECK=1` untuk skenario gabungan Chrome dan `SIKAD_BROWSER_CHECK=1` untuk `AdminRegisterBrowserTest`. `SIKAD_BROWSER_BINARY` memilih executable Edge atau Firefox lokal. Lihat [skenario Chrome kedua panel](../tests/Fixtures/kader_browser.mjs), [skenario Register Chromium](../tests/Fixtures/admin_register_browser.mjs), dan [skenario Firefox](../tests/Fixtures/firefox_register_browser.mjs).

**Ditunda.** F-11 dan F7-05 tetap terbuka. Safari memerlukan lingkungan uji yang belum tersedia. Versi mayor kedua untuk setiap browser sasaran PRD serta alur keyboard, loading, validasi, zoom, dan tampilan tanggal di luar skenario di atas belum diverifikasi. Hasil ini mendukung checklist MVP NFR-07.
