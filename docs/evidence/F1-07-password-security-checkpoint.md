# F1-07 - Rancangan r1 dan checkpoint keamanan password

Tanggal: 13 November 2026. Branch: fase/F1-07-password-security.
Status terkini: rancangan r1/r1b dan hasil akhir telah disetujui pengguna. Persetujuan akhir 13 November 2026: "Saya setujui hasil akhir F1-07"; F1-07 selesai dan dicentang. Ledger berikut mempertahankan riwayat checkpoint.

Ruang persetujuan pertama: rancangan keseluruhan r1 serta implementasi pengamanan sesi/forced routing yang sudah memiliki bukti negatif di bawah. Mutasi password, audit dan locking belum mempunyai tes perilaku red; sebelum mengimplementasikan bagian itu, siapkan tes negatif dan bukti red lalu checkpoint manusia tambahan. Persetujuan awal tidak otomatis menutup checkpoint mutasi/audit/locking atau checkpoint akhir Done.

## Tujuan dan acuan

FR-08/US-18, K-07/K-08, tugas F1-07, testing T-23/T-54/T-57/T-65, architecture dan security: pengguna mengganti password sendiri dengan aman; password sementara tidak memberi akses fitur sebelum diganti. Akun dan audit harus atomik, hanya sesi pelaku yang dipertahankan setelah perubahan, sesi lama ditolak meskipun cleanup storage gagal. PRD/schema_database/dependency tidak diubah; tidak membuat akun operasional atau memakai data nyata.

Paket diperiksa dengan composer show --direct: Laravel 13.39.0, Filament 5.11.1, PHPUnit 12.5.43. Livewire 4.4.8 pada lock terpasang. API panel middleware persistent, session authentication dan form diperiksa melalui Boost search-docs serta source terpasang. Session driver konfigurasi bawaan adalah database; tes checkpoint HTTP memakai driver testing yang ada. Tes storage sesudah persetujuan harus memakai session database nyata pada MySQL testing.

## Kondisi sebelum implementasi dan pendekatan

Username unik/normalisasi dan hash telah tersedia pada F1-03/F1-06; UserPolicy mempunyai changePassword hanya untuk akun sendiri. Panel sudah memeriksa role/status/flag pada HTTP/Livewire. Belum ada form/service perubahan password, pemeriksaan forced change atau penanganan revokasi khusus F1-07.

Satu pendekatan memenuhi kebutuhan yang sudah ditetapkan: Filament Page khusus password, Action transaksi akun/audit dan middleware keamanan sesi persistent. EditProfile bawaan mencakup atribut profil dan belum memenuhi seluruh kontrak audit/forced change/regenerasi; service akun tetap diperlukan. Penghapusan row sessions saja tidak memenuhi syarat saat storage gagal. Tidak mengusulkan tabel/kolom versi sesi baru: hash password yang ada dan penanda HMAC sesi dari guard menjadi pembeda kredensial.

Source SessionGuard Laravel 13 login sudah menyimpan password_hash_web melalui hashPasswordForCookie. Middleware AuthenticateSession bawaan dapat mengisi penanda yang belum ada dan membaca password dari principal di memori. Dua perilaku ini tidak cukup untuk kontrak sesi lama: r1 memerlukan pemeriksaan penanda yang sudah ada terhadap akun DB terkini, tanpa mengadopsi hash baru otomatis. HMAC sesi ini adalah mekanisme autentikasi Laravel, bukan kunci/HMAC NIK audit F1-10.

## Rancangan perilaku yang diusulkan

### 1. Batas sesi dan forced change

- Kedua panel tetap memakai guard web. Authenticate/role/status/flag F1-04 tetap berlaku, dilanjutkan pemeriksaan sesi dan forced change pada HTTP dan setiap update Livewire. Rute login guest tetap dapat diakses; Kader flag mati tidak memperoleh rute/akses. Periksa urutan middleware agar pemeriksaan bawaan tidak lebih dahulu mengisi penanda sesi yang hilang.
- Baca password/status/role/forced flag akun dari DB pada setiap batas request yang dilindungi; abaikan perubahan flag/ID di memori atau state klien. Penanda password sesi harus sudah ada dan cocok dengan kredensial terkini, dalam format HMAC guard terpasang. Penanda kosong/invalid/hilang atau hash DB berubah berarti login ulang, bukan sesi baru yang otomatis dipercaya. Browser diarahkan ke login; request JSON/Livewire tidak terautentikasi ditolak 401.
- Inisialisasi penanda hanya melalui login sah dan pembaruan sesi pelaku setelah commit perubahan password. Middleware tidak menyegarkan penanda sesi lama dari password DB yang baru. Cache principal tidak menjadi sumber kebenaran. Jika pemeriksaan DB gagal, jangan memberikan akses.
- Akun forced hanya boleh mengakses halaman /admin/ubah-password atau /kader/ubah-password sesuai panel dan logout yang terotorisasi. Dashboard/fitur/aksi komponen lain diarahkan ke halaman password sebelum operasi dijalankan. Allowlist memakai route/page server yang sah, bukan substring path, parameter redirect atau flag klien. Livewire memverifikasi komponen/path asal pada middleware persistent dan otorisasi action; bundle komponen/aksi lain tidak boleh menyelundupkan mutasi.
- Halaman password tidak membentuk redirect loop. Logout tetap berfungsi tanpa harus lebih dulu mengganti password. Keadaan forced/nonaktif yang berubah sesudah halaman dibuka diperiksa lagi sebelum save.

### 2. Form dan otorisasi perubahan

- Filament Page sederhana berbahasa Indonesia, Password lama, Password baru, Konfirmasi password baru, tombol tampil/sembunyi dan bantuan frasa sandi. Identitas/kontak/username/role/ID target bukan input yang dapat disimpan. Untuk forced, pesan halaman menjelaskan password sementara wajib diganti; status forced ditentukan server.
- Mode normal memerlukan password lama benar, password baru string minimal 12 karakter dan konfirmasi cocok. Password tidak ditrim/dinormalisasi atau diberi aturan komposisi. Forced memerlukan pembuktian password sementara yang sedang berlaku dan konfirmasi baru; kegagalan tidak menghapus forced flag. Untuk memastikan penggantian sementara benar-benar terjadi, r1 mengusulkan menolak penggunaan ulang password yang sedang berlaku pada mode forced; ini usulan perilaku untuk direview, bukan keputusan PRD yang sudah disetujui.
- Action hanya menyelesaikan akun yang sedang terautentikasi; tidak menerima User/ID target dari form. Gunakan UserPolicy changePassword dan periksa ulang role/status/flag serta penanda sesi pada baris akun terkunci. Field tambahan id/user_id/role/kader_id/name/contact/forced flag ditolak tanpa mutasi. Memalsukan snapshot atau memanggil service langsung tidak melewati otorisasi.
- Halaman password bersama menjadi fondasi keamanan dua panel dengan fixture sintetis. Pada F1, Admin mendapat akses ubah password sendiri; Kader hanya alur keamanan password di balik flag, tanpa Profil Saya/dashboard/riwayat pribadi atau manajemen akun Kader produksi. Integrasi fitur pribadi Kader tetap F6-04 dan urutan K-08.

### 3. Transaksi, audit dan rahasia

- Action memakai top-level transaction MySQL nyata, lockForUpdate pada users terkait, satu koneksi fisik untuk perubahan password+forced flag dan audit sinkron. Tolak outer transaction yang dapat menunda commit serta reconnect/penggantian PDO yang memisahkan penulisan; mekanisme pin PDO F1-06 menjadi acuan. Dua perubahan bersamaan harus memeriksa ulang penanda/password terkini di bawah lock; sesi yang kalah ditolak.
- Setelah validasi/otorisasi, buat hash baru dengan fasilitas Laravel; clear wajib_ganti_password hanya bersama password dan audit yang berhasil commit. Akun lain dan atribut selain password/forced flag tidak berubah. Tidak mengaktifkan akun nonaktif atau membuat/reset akun melalui alur ini.
- Audit metadata aman mencatat aktor/snapshot, aksi perubahan password sendiri, entitas users/id, mode normal/forced dan transisi forced flag bila relevan. Tidak mencatat plaintext lama/baru/konfirmasi, hash, penanda sesi, token, cookie atau payload form. General audit/redaksi PII/HMAC NIK tetap F1-10.
- Kegagalan validasi/audit membatalkan password/flag/audit, tanpa regenerasi/pencabutan sesi atau pesan sukses. Jangan memaparkan QueryException/previous/parameter SQL yang dapat membawa hash; parameter rahasia diberi SensitiveParameter dan ditangani dengan error aman. Tidak memakai logger/report pada exception yang membawa payload sensitif.
- Form dibersihkan sebelum response/dehidrasi pada sukses maupun gagal; tidak memantulkan password ke HTML, snapshot Livewire, flash input, audit, notifikasi atau log. Tes memakai canary acak dan assertion boolean agar kegagalan tidak mencetak secret. Periksa bootstrap exception flashing untuk nama field bersarang yang benar; jangan menganggap input type=password otomatis meredaksi state server.

### 4. Sesi sesudah commit

- Tidak meregenerasi ID atau mengubah stamp sebelum password+audit benar-benar commit. Sesudah commit, regenerasi ID sesi pelaku dengan penghancuran ID lama, set autentikasi/penanda ke kredensial terkini hanya pada sesi baru. Akun lain tetap masuk; sesi lain akun terkait/ID lama membawa stamp lama dan ditolak pada HTTP/Livewire walaupun row storage masih ada.
- Bersihkan row sessions lain akun terkait secara terarah setelah commit pada driver database, tanpa mencabut sesi pengguna lain. Kegagalan cleanup fisik ditangani terpisah: revokasi logis tetap berlaku. Jangan menyatakan password rollback jika kegagalan terjadi sesudah commit.
- Jika regenerasi/persistensi sesi pelaku gagal, jangan memperbarui stamp pada ID lama atau memberi sukses yang mempertahankannya; paksa login ulang dan gunakan pesan aman bahwa password mungkin sudah tersimpan. Tidak mengembalikan hash/password ke klien atau otomatis mencoba ulang mutasi.
- Penggantian password ini tidak memakai mekanisme reset/recovery yang mempertahankan sesi: F1-12 tetap mewajibkan login baru setelah recovery. Idle 30 menit dan larangan remember-me F1-08 tidak dilonggarkan atau diklaim sudah selesai.

## File dan lingkup perubahan setelah disetujui

Calon file: app/Actions/ChangeOwnPassword.php, helper sesi/koneksi akun dalam app bila diperlukan, app/Http/Middleware untuk pemeriksaan sesi/forced change, kedua PanelProvider, Filament Page password Admin serta komponen keamanan bersama/Kader yang dibatasi flag, view Filament minimal di resources/views, dan bootstrap/app.php bila perlu melindungi flash input. Perubahan pada helper bersama F1-06 hanya bila diperlukan, dengan regresi provisioning/lock yang sama. Tidak menambah dependency, tabel atau mengubah policy menjadi izin lintas akun.

Tests/Feature/PasswordSecurityCheckpointTest.php sudah dibuat melalui Artisan; tambahan tes action/Livewire/storage/konkurensi dan fixture worker akan dibuat setelah rancangan disetujui, dengan tes negatif sebelum isi perilaku. Perubahan helper fixture lama hanya untuk menyediakan penanda autentikasi yang sesuai login asli; jangan melemahkan ekspektasi 403/IDOR/nonaktif/flag mati. Docs tasks/testing/README/CHANGELOG dan evidence diperbarui; PRD/schema_database tetap.

## Bukti negatif aktual sebelum implementasi

Perintah: php artisan test --compact tests/Feature/PasswordSecurityCheckpointTest.php, dibatasi Select-Object -Last dengan exit $LASTEXITCODE. Hasil **12 failed, 4 passed (76 assertions)**, exit 1, 26.29s. Tidak membuat stub service/middleware; tes mencapai HTTP panel dan update Livewire yang sudah ada. Guard sebelum refresh memastikan environment testing, mysql dan database tepat db_sikad_balai_testing. LazilyRefreshDatabase cukup untuk checkpoint baca ini; bukan bukti commit/storage sesi T-65.

| Kasus, masing-masing Admin dan Kader | Actual sebelum implementasi | Expected r1 |
|---|---|---|
| Forced mengakses dashboard | HTTP 200 | Redirect ke halaman password panel sendiri |
| Forced flag DB diaktifkan setelah snapshot dashboard terbuka | Update Livewire tidak mengarahkan ke password | Redirect sebelum refresh/aksi berjalan |
| Sesi terautentikasi tanpa stamp | HTTP 200 | 401 JSON/login ulang browser |
| Hash DB diganti tetapi principal/sesi lama dipakai pada HTTP | HTTP 200 | 401 |
| Hash DB diganti lalu snapshot lama dikirim melalui Livewire | HTTP 200 | 401 |
| Halaman password untuk forced | HTTP 404 | HTTP 200 tanpa loop |
| Kontrol akun normal dengan stamp terkini | HTTP 200, passed | Tetap 200 |
| Kontrol guest membuka login | HTTP 200, passed | Tetap 200 |

Kegagalan snapshot/principal stale adalah kontrak fail-closed terhadap state DB, bukan klaim eksploit sesi produksi. Dua kegagalan 404 adalah halaman belum tersedia. Belum menguji save password, audit rollback, regenerasi sesi, cleanup gagal atau penyerahan endpoint; bagian itu tetap planned, bukan passed.

Pengulangan setelah php vendor/laravel/pint/builds/pint --dirty --format agent (result passed, exit 0), bersama PanelAccessCheckpointTest dan PanelFoundationTest: **12 failed, 48 passed (352 assertions)**, exit 1, 149.41s. Perintah: php artisan test --compact tests/Feature/PasswordSecurityCheckpointTest.php tests/Feature/PanelAccessCheckpointTest.php tests/Feature/PanelFoundationTest.php. Keluaran difilter Select-String pada FAILED/status/Tests/Duration dengan exit $LASTEXITCODE. Seluruh 44 tes regresi panel serta empat kontrol positif baru lulus; 12 kegagalan tetap perilaku F1-07 yang belum tersedia. Tidak menjalankan suite penuh atau mengklaim CI F1-07 green. Checkpoint disimpan sebagai commit lokal; push implementasi dilakukan setelah perilaku terkait green.

## Rencana verifikasi setelah persetujuan r1

1. Lengkapi negatif sebelum implementasi: password lama kosong/salah, baru 11/12 karakter termasuk tanpa komposisi dan spasi bermakna, konfirmasi salah, forced reuse, forged ID/role/state/komponen, guest/nonaktif/flag mati dan akses silang; kontrol positif hanya akun sendiri berubah.
2. Uji service+Filament action dan request Livewire yang dimodifikasi. Canary acak tidak muncul di response HTML/snapshot/notifikasi/log/audit pada validasi, audit failure, sukses dan exception; audit tidak menyimpan hash/stamp.
3. DatabaseTruncation dengan guard/cleanup hanya MySQL db_sikad_balai_testing untuk commit nyata. Session driver database, beberapa cookie jar/Store independen untuk akun sama dan akun lain. Sesudah commit, sesi pelaku ID baru tetap masuk, ID lama serta seluruh sesi lain akun terkait ditolak HTTP/Livewire. Injeksi gagal delete sesi dan gagal regenerasi/persistensi; audit/validasi gagal tidak merevokasi. Jangan menyebut tes array driver sebagai bukti storage nyata.
4. Uji dua koneksi/proses MySQL bersinkronisasi untuk perubahan bersamaan pada users terkait; tepat satu berhasil dari stamp awal, tidak ada audit/data parsial. Reconnect saat model callback tidak memindahkan penulisan keluar transaksi. Semua fixture sintetis dan worker tidak mencetak password/hash.
5. Sebelum implementasi Action mutasi/audit/locking, serahkan tes negatif tambahan dan actual red untuk checkpoint manusia terkait. Jangan melanjutkan implementasi bagian tersebut hanya berdasarkan persetujuan pengamanan sesi/forced routing. Perubahan material pada rancangan ditinjau ulang. Penolakan penggunaan ulang password sementara pada forced adalah usulan eksplisit r1 untuk disetujui bersama rancangan.
6. Pint, tes sempit sesudah tiap perubahan, regresi F1-03/F1-04/F1-05/F1-06 dan suite penuh, review temuan lalu perbaiki. Commit/push implementasi green dan verifikasi CI. Siapkan checkpoint akhir manusia sebelum F1-07 dicentang; rancangan tidak berarti hasil akhir otomatis disetujui.

## Checkpoint manusia

| Tahap | Reviewer/tanggal/revisi | Hasil | Bukti |
|---|---|---|---|
| Sebelum implementasi pengamanan sesi/forced routing | Pengguna percakapan proyek / 13 November 2026 / r1 | Disetujui: "setuju", termasuk penolakan reuse password sementara saat forced | Rancangan dan actual/expected tes negatif pada dokumen ini; percakapan proyek |
| Sebelum implementasi mutasi password/audit/locking | Pengguna percakapan proyek / 13 November 2026 / r1b | Disetujui: "setuju rancangan r1b" | [Kontrak, expected/actual dan batas bukti r1b](F1-07-password-mutation-checkpoint.md); percakapan proyek |
| Sebelum Done F1-07 | Belum tersedia | Belum direview | Disiapkan setelah implementasi dan verifikasi |

AGENTS.md: "Tanpa checkpoint terkait, jangan mulai implementasi kritis atau menandai tugas selesai; lanjutkan pekerjaan independen yang sudah diizinkan." Persetujuan awal F1-07 mengizinkan pengamanan sesi/forced routing. Tidak ada akun operasional, perubahan keputusan K-08/G0, deployment atau klaim lulus seluruh T-65; mutasi password/audit/locking belum diimplementasikan.

Review independen rancangan dilakukan read-only tanpa tes/akses DB. Temuan batas checkpoint diselesaikan dengan memisahkan cakupan persetujuan awal dari mutasi/audit/locking yang belum memiliki bukti red. Review tidak menemukan blocker teknis lain. Pengguna kemudian menyetujui r1 melalui jawaban "setuju", termasuk usulan penolakan reuse password sementara saat forced; implementasinya menunggu checkpoint mutasi.

## Rencana implementasi bagian sesi/forced routing

For agentic workers: gunakan executing-plans secara inline. Goal: memenuhi batas HTTP/Livewire tanpa mengimplementasikan mutasi password sebelum checkpoint terkait. Spec: rancangan r1 pada dokumen ini, disetujui pengguna melalui "setuju" pada 13 November 2026. Tech stack: Laravel 13.39.0, Filament 5.11.1, Livewire 4.4.8, PHPUnit 12.5.43; MySQL testing saja. Architecture: middleware persistent memeriksa stamp guard terhadap akun DB terkini; Page Filament hanya menyediakan tujuan redirect aman sebelum mutasi disetujui.

Files/interfaces: app/Http/Middleware/EnsureCurrentPasswordSession.php dengan handle(Request, Closure): Response; dua PanelProvider mengganti AuthenticateSession eager dengan middleware ini setelah Authenticate, isPersistent=true. app/Filament/Admin/Pages/ChangePassword.php dan app/Filament/Kader/Pages/ChangePassword.php memakai slug ubah-password, view Filament minimal, tanpa service/save password pada bagian pertama. tests/Feature/PasswordSecurityCheckpointTest.php untuk batas sesi; PanelAccessCheckpointTest fixture mendapat stamp sesuai login SessionGuard asli tanpa mengubah assertion izin.

Global constraints: jangan mengubah PRD/schema_database/dependency atau membuat akun operasional; fitur Kader pribadi tetap K-08. Jangan mengimplementasikan Action mutasi/audit/locking sebelum checkpoint tambahan. Tidak memperbarui stamp secara otomatis pada request biasa; tidak menerima stamp raw hash/array/invalid. Logout dan login sah tetap berfungsi, tidak ada bypass berdasarkan URL query atau state klien.

Review focus: akses JSON versus browser, cleanup logout gagal tetap unauthenticated, role/status berubah setelah halaman terbuka, bundle/snapshot Livewire, stamp akun lain/invalid dan route password/logout yang tepat. Uji tambahan ditulis red sebelum perilaku terkait diisi.

- [x] Task 1: lengkapi negatif stamp invalid/browser/snapshot, forced logout dan route/password-page access; jalankan dan rekam actual red. Baseline sebelumnya 12 failed/48 passed dengan regresi panel, tidak dihapus.
- [x] Task 2: buat middleware dan Page melalui Artisan; pin pemeriksaan ke ID original/fresh DB, authenticate lebih dahulu, allowlist route tepat. Jalankan PasswordSecurityCheckpointTest sampai green; perbaikan fixture autentikasi lama hanya merepresentasikan login asli.
- [x] Task 3: Pint, regresi sempit lalu suite penuh, review read-only dan tutup temuan dengan red-green; commit/push bagian green dan verifikasi CI. F1-07 tetap belum Done.
- [x] Task 4: siapkan kontrak dan tes negatif mutasi/audit/locking sebelum mengisi perilaku; checkpoint tambahan manusia dengan expected/actual yang jelas. R1b disetujui pengguna; implementasi dan [hasil akhir](F1-07-final-review.md) tersedia, persetujuan akhir masih menunggu.

Ledger: tetap bekerja inline pada branch fase/F1-07-password-security sesuai alur workspace yang telah dipakai bersama pengguna; tidak membuat worktree/direktori dasar baru atau menginstal ulang dependency. Persetujuan pengguna sudah mencakup eksekusi bagian sesi/forced routing; tidak meminta persetujuan rencana yang sama lagi. Penolakan reuse pada forced kini disetujui bersama r1, implementasinya menunggu checkpoint mutasi.

Ledger actual sesi: perluasan sebelum isi middleware 20 failed, 12 passed/154 assertions, exit 1, 34.32s. Raw hash masih diterima; array stamp menyebabkan 500 dari middleware bawaan (bukan error setup). Sesudah implementasi 32 passed/164 assertions, exit 0, 29.97s; regresi PanelAccessCheckpointTest + PanelFoundationTest 44 passed/276 assertions, exit 0, 32.67s. Tambahan tes pernah mengalami salah kueri whereKey pada Query Builder (2 errors, 39 passed/207 assertions); diperbaiki menjadi where id, tidak dihitung sebagai bukti negatif fitur. Suite checkpoint diperluas termasuk bundle/cleanup: 47 passed/271 assertions, exit 0, 29.15s. Pint terakhir exit 0/result fixed (line endings fixture panel); belum mengimplementasikan save password.

Review read-only sesi tidak menemukan Critical/Important konkret. Kekurangan bukti bundle dan cleanup ditutup dengan tes dua urutan bundle halaman password/dashboard untuk dua panel serta exception logout/session destroy; query parameter yang menyamar sebagai route tidak membypass allowlist. Snapshot checksum yang dimodifikasi bukan fitur baru pada r1; validasi checksum tetap mekanisme Livewire, sedangkan tes memakai snapshot sah dengan state akun DB berubah dan request dimodifikasi. Kedua Page hanya tujuan redirect aman/baca-saja, tanpa form/save password dan tanpa menu fitur pribadi Kader.

Verifikasi suite penuh setelah Pint terakhir: php artisan test --compact menghasilkan **427 passed/2485 assertions**, exit 0, 128.97s. Keluaran difilter Select-String pada FAILED/Tests/Duration/exception dengan exit $LASTEXITCODE. Termasuk regresi F1-02 sampai F1-06 dan konkurensi provisioning MySQL. Tidak menjalankan mutasi password baru atau akun operasional. Bukti CI bagian green dicatat setelah push; checkpoint mutasi berikutnya disimpan terpisah dari commit implementasi green.

CI bagian sesi/forced routing: commit 5e2eeace86e686d133f56a9bd5ea3129dfbcb0ec berhasil di-push. [Run 43342081726](https://github.com/imda23/sikad_balai_batibati/actions/runs/43342081726) completed/success, diverifikasi melalui API; PHP formatting, Composer audit dan PHPUnit and assets semuanya completed/success. Ini hasil bagian sesi, bukan kelulusan F1-07 atau checkpoint mutasi berikutnya. Tidak merge/deploy.

Task 4: [artefak checkpoint mutasi r1b](F1-07-password-mutation-checkpoint.md) sudah siap pada commit lokal. Kontrak callable body kosong tanpa UI caller; tes final bersama regresi sesi 26 failed, 48 passed/489 assertions, exit 1, 44.82s. Tidak menutup Task 4/persetujuan mutasi atau seluruh F1-07 sebelum jawaban manusia. CI 5e2eeac tetap bukti bagian sesi sebelum artefak red baru ini.

Pembaruan sesudah checkpoint r1b: pengguna menyatakan "setuju rancangan r1b" pada 13 November 2026. Form/service mutasi, audit/pin/locking dan handoff sesi telah diimplementasikan; temuan rehash race serta silent veto ditutup. Setelah Pint suite penuh 505 passed/3542 assertions, exit 0, 194.85s. [Bukti akhir](F1-07-final-review.md); review akhir manusia masih menunggu, F1-07 belum dicentang. Catatan kerangka kosong/hasil red sebelumnya merupakan sejarah checkpoint, bukan status kode terbaru.

CI implementasi lengkap a8241a0: [run 43376864915](https://github.com/imda23/sikad_balai_batibati/actions/runs/43376864915) completed/success pada seluruh job, diverifikasi melalui API. Tidak menandai F1-07 Done sebelum checkpoint akhir manusia.


Penutupan 13 November 2026: pengguna menyatakan "Saya setujui hasil akhir F1-07". Checkpoint akhir manusia terpenuhi; F1-07 dicentang. Status menunggu/belum Done dalam ledger sebelumnya merupakan riwayat. [Hasil akhir, temuan tertutup dan batas](F1-07-final-review.md). Pencatatan hanya dokumentasi, tanpa pengujian ulang aplikasi, akun operasional, merge atau deployment.
