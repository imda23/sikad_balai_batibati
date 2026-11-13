# F1-08 - Rancangan r1 dan checkpoint login/sesi

Tanggal: 13 November 2026. Branch: fase/F1-08-username-login.
Status: rancangan dan tes checkpoint disiapkan; implementasi autentikasi menunggu review manusia sesuai AGENTS.md. F1-08 belum dicentang.

## Tujuan dan acuan

FR-08/US-18, F1-08, security/architecture dan T-19/T-54: Admin dan Kader login dengan username; logout, idle 30 menit, akun nonaktif dan larangan remember-me berlaku pada HTTP serta Livewire. Fondasi Kader sintetis tetap di balik KADER_PANEL_ENABLED. Tidak membuat fitur pribadi Kader, akun operasional, registrasi/reset email atau mengubah PRD/skema/dependency.

Paket terpasang diperiksa melalui composer show --direct: Laravel 13.39.0, Filament 5.11.1, PHPUnit 12.5.43; Livewire 4.4.8 dari pemeriksaan sebelumnya. Boost search-docs digunakan untuk autentikasi, remember-me, sesi dan testing. Detail API diverifikasi pula pada source terpasang Login, LogoutController, SessionGuard dan DatabaseSessionHandler. Pencarian Boost terlalu luas untuk sebagian detail kustomisasi; source terpasang menjadi bukti API konkret, bukan namespace dari ingatan.

## Kondisi sekarang

- Kedua provider masih memanggil login() bawaan: form email dan checkbox remember. Login Filament menerima remember dari state dan mempunyai rateLimit(5) bawaan. canAccessPanel sudah memeriksa role/status/flag; forced routing dan stamp HMAC password sudah tersedia pada F1-07.
- config/session.php mempunyai default lifetime 120 menit dan override environment. DatabaseSessionHandler menganggap expired bila last_activity lebih kecil dari ambang, sehingga lifetime saja tidak memastikan penolakan tepat detik ke-1800.
- SessionGuard bawaan dapat membaca cookie recaller sebelum middleware password. Middleware F1-07 menolak akses fitur bila stamp hilang, tetapi halaman login tetap dapat memulihkan principal dari cookie tersebut.
- Penolakan akun nonaktif sekarang tidak otomatis mengakhiri sesi yang ditolak; sesudah status aktif kembali, sesi lama bisa diterima lagi. Ini berbeda dari kewajiban revoke.

## Pendekatan dan keputusan yang diusulkan

Gunakan satu turunan halaman Login Filament untuk kedua panel, guard web bersama, dan pengamanan sesi backend yang tetap kompatibel dengan SessionGuard. Ini usulan implementer, belum merupakan persetujuan pengguna. Controller/Blade login terpisah akan menggandakan pipeline Filament dan tidak diperlukan; menyembunyikan checkbox saja tidak memenuhi larangan cookie/token. Tidak menambah paket autentikasi.

1. Halaman login bersama memakai Username::normalize/rules, kredensial username/password dan pesan gagal generik yang sama pada field data.username. Format/panjang invalid, akun tidak dikenal, password salah, status nonaktif, role silang dan flag Kader mati tidak membentuk sesi. Email/ID/role dari klien bukan alternatif kredensial. Password tidak ditrim/dinormalisasi; field password tetap revealable bawaan. Secret dibersihkan sebelum snapshot/render, termasuk payload updates tanpa authenticate. Tidak mengubah hash/forced flag atau menulis audit sukses login yang belum ditetapkan pada F1-09/F1-10.
2. Backend menolak persistensi remember-me, termasuk payload yang dimodifikasi serta cookie lama raw hash/HMAC. Pilihan teknis yang direkomendasikan: turunan SessionGuard yang memaksa remember=false dan menolak recaller, didaftarkan melalui Auth extension; nama guard tetap web. Inisialisasi mengikuti AuthManager versi terpasang, termasuk request rebinding, event dispatcher, cookie jar, timebox dan kunci HMAC. Test konfigurasi driver lama yang secara spesifik mengasumsikan string session akan disesuaikan hanya bila diperlukan; kontrak session-backed/web bersama dan seluruh assertion keamanan tetap dipertahankan. Tidak mengaktifkan kembali auto-rehash login yang dinonaktifkan F1-07.
3. Batas idle backend adalah >=1800 detik sejak aktivitas autentikasi terakhir yang diterima server. Aktivitas sah memperbarui waktu sesi itu; waktu dari payload klien tidak dipercaya. Login memulai baseline dan regenerasi ID. Middleware persistent harus berjalan sebelum fitur/aksi Livewire, juga untuk form password forced. Lifetime penyimpanan diselaraskan 30 menit tanpa bergantung pada override lokal lama. Sesi tanpa baseline yang valid tidak boleh diadopsi diam-diam; fixture autentikasi lama yang relevan perlu baseline eksplisit tanpa melemahkan assertion.
4. Logout bawaan tetap digunakan bila membuktikan invalidasi, CSRF token baru dan penolakan replay. Akun nonaktif tetap ditolak backend; sesi yang teramati nonaktif diakhiri sebelum respons 403 pertama agar reaktivasi tidak menghidupkannya kembali. Cabut sesi lain akun yang sama secara terarah; akun lain tidak terdampak. Fresh lookup wajib menggunakan DB penulis. Kegagalan cleanup/invalidation tidak meneruskan akses; jangan membuat exception/log berisi rahasia.
5. Perubahan status akun melalui UI/service belum dibuat pada F1-08. F6-05 wajib menghubungkan pencabutan seluruh sesi dengan transaksi status/audit, termasuk kasus nonaktif lalu aktif kembali tanpa request di antaranya. Checkpoint ini tidak mengklaim observasi request dapat mendeteksi transisi DB yang sudah berlalu; jangan menambah observer mutasi/audit atau kolom diam-diam. Bila implementasi membutuhkan perubahan kontrak skema/revokasi material, ajukan revisi checkpoint sebelum menerapkannya.

Throttle K-01 tetap F1-09. Pada F1-08 pertahankan pembatas bawaan Filament, catat adanya rateLimit(5), dan jangan mengklaim ambang/jendela/cooldown K-01 sudah dipenuhi. Integrasi limiter terpusat dua panel dan audit login adalah pekerjaan berikutnya, bukan alasan menonaktifkan limiter sekarang. HTTPS/cookie secure target tetap verifikasi hosting/F8; HTTP Laragon bukan bukti HTTPS produksi.

## File dalam cakupan

- tests/Feature/LoginSecurityCheckpointTest.php: tes negatif/kontrol HTTP dan snapshot Livewire bertanda tangan, session database MySQL nyata.
- Setelah persetujuan: class Login bersama di app/Filament, guard session-only di app, middleware sesi di app/Http/Middleware, AppServiceProvider, kedua PanelProvider dan config/auth.php/config/session.php sesuai kebutuhan. Pakai Artisan untuk class baru; ikuti pola file sejenis. Tidak membuat direktori dasar baru.
- Tes regresi panel/password hanya diubah bila fixture membutuhkan baseline sesi eksplisit atau assertion driver di atas. Tambahkan kasus kegagalan persistence/cleanup, tipe input, batas username dan payload palsu sebelum mengisi perilakunya.
- README, docs/tasks.md, docs/testing.md, docs/security.md, docs/architecture.md dan docs/CHANGELOG.md mencatat implementasi serta bukti aktual; PRD/schema_database tidak diubah.

## Expected dan actual sebelum implementasi

| Skenario dua panel | Expected | Actual yang harus direkam |
|---|---|---|
| Form login | username, tanpa email/remember/reset email | Form masih email/remember |
| Username kapital/spasi tepi, password dengan spasi bermakna | login akun sama, ID baru, password tidak berubah | Belum login melalui username |
| Payload email dengan password benar | guest; email tidak menjadi alternatif | Login email masih diterima |
| Payload remember=true | tidak ada token/cookie persisten; tidak boleh mengaktifkan remember | Token masih diterbitkan |
| Cookie recaller lama | tetap guest pada halaman login maupun fitur | Halaman login memulihkan principal; middleware password sudah menolak akses fitur |
| Salah/tidak dikenal/nonaktif/silang/format/panjang | satu pesan generik; guest | Belum memakai field/error username |
| Idle tepat 1800 dan 1801 detik | HTTP 401, butuh kredensial baru | HTTP masih 200 |
| Snapshot Livewire sesudah 1800 detik | 401, aksi tidak diteruskan | Masih 200 setelah setup request benar |
| Aktivitas pada 1799, lalu 1799 detik lagi | tetap aktif karena idle dihitung dari aktivitas terakhir | Kontrol yang sudah berjalan |
| Nonaktif teramati, lalu aktif kembali | sesi lama tetap 401 | Sesi lama kembali 200 |
| Logout dan replay snapshot/HTTP | sesi lama 401 | Kontrol yang sudah berjalan |

Fixture hanya sintetis dengan email example.test; guard sebelum truncate/cleanup memverifikasi environment testing, driver mysql dan database tepat db_sikad_balai_testing. DatabaseTruncation dipakai untuk sesi yang benar-benar tersimpan. Waktu memakai freezeTime/travel/travelBack; cookie jar dan guard/session manager direset antar-request agar tidak memakai principal memori. Rahasia tidak dicetak pada assertion token/password.

Setup awal UTF-8 BOM serta request ke endpoint/header Livewire yang keliru diperbaiki pada tes; hasilnya bukan bukti red fitur. Run valid 24 kasus sebelum perluasan generic-error: **18 failed, 6 passed (212 assertions)**, exit 1, 36.79s. Seluruh failure merupakan assertion perilaku; enam kontrol adalah cookie fitur ditolak, renewal sebelum idle dan logout/replay. Tidak menganggap kontrol tersebut membuktikan seluruh remember-me/idle sudah selesai.

Sesudah menambah 12 kasus pesan generik dan menjalankan Pint (result fixed, exit 0, hanya line ending file tes), perintah `php artisan test --compact --no-ansi tests/Feature/LoginSecurityCheckpointTest.php` menghasilkan **30 failed, 6 passed (320 assertions)**, exit 1, 45.82s. Output disaring pada FAILED/Tests/Duration/posisi assertion dan exit runner dipertahankan; tidak menyimpan dump HTML, password/token/hash atau ID sesi. Dua belas kasus generic-error saat ini berhenti pada assertion error data.username yang belum tersedia; ini bukan bukti seluruh cabang penolakan username sudah terjangkau. Perlu diverifikasi lagi setelah form username tersedia.

Verifikasi bersama regresi: `php artisan test --compact --no-ansi tests/Feature/LoginSecurityCheckpointTest.php tests/Feature/PanelAccessCheckpointTest.php tests/Feature/PanelFoundationTest.php` menghasilkan **30 failed, 50 passed (604 assertions)**, exit 1, 76.32s. Seluruh 44 regresi panel lulus; 30 failure tetap berasal dari checkpoint F1-08. Tidak menjalankan suite penuh atau CI baru; hasil ini bukan PASS keseluruhan.

## Checkpoint manusia

| Reviewer | Tanggal/revisi | Hasil | Bukti |
|---|---|---|---|
| Pengguna percakapan proyek | Belum tersedia / r1 | Menunggu persetujuan rancangan, expected/actual negatif dan batas cakupan | Dokumen ini dan LoginSecurityCheckpointTest |

Sesudah persetujuan r1, tulis rencana implementasi rinci; jalankan tes negatif tambahan sebelum perilakunya, implementasikan satu bagian setiap kali, Pint, regresi sempit lalu suite penuh MySQL, review kode/tes dan penutupan temuan, serta CI implementasi. Review akhir manusia wajib sebelum F1-08 dicentang. Artefak red checkpoint disimpan lokal; tidak dipakai untuk menyatakan CI green F1-07 sebagai current suite green.
