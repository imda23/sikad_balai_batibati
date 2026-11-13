# F1-09 - Rancangan r1 dan checkpoint throttle K-01

Tanggal: 13 November 2026. Branch: fase/F1-09-login-throttle.
Status terkini: rancangan r1 dan hasil akhir disetujui pengguna. Persetujuan akhir 13 November 2026 melalui "setuju" atas pertanyaan hasil akhir F1-09; F1-09 selesai dan dicentang. Ledger berikut mempertahankan riwayat checkpoint.

## Dasar dan kondisi sekarang

PRD §11 K-01, FR-08/US-18, tasks F1-09, security/architecture, testing T-21/T-22/T-54 menetapkan 5 gagal/15 menit per username dan 30 gagal/15 menit per IP, lalu cooldown 15 menit. Username dinormalisasi bersama, termasuk akun tidak dikenal; counter lintas panel, tidak digabung username+IP. Window dan cooldown berbeda; sukses hanya membersihkan identitas. Tidak mengubah PRD/schema_database atau batas K-08/G0.

Versi terpasang diperiksa melalui composer show: Laravel 13.39.0 dan Filament 5.11.1; Livewire 4.4.8/PHPUnit 12.5.43 dari lock/pemeriksaan sebelumnya. Boost search-docs cache atomic locks/rate limiter dan source terpasang dipakai untuk rancangan. Login F1-08 memanggil parent authenticate Filament; rateLimit(5) bawaan menggunakan key component/method/IP, decay 60 detik dan menghitung semua percobaan, termasuk sukses. Ini bukan K-01. State parent di cache database tidak otomatis menjadi dua counter K-01.

## Pendekatan r1 yang disetujui

Satu layanan LoginThrottle bersama dipanggil Login kedua panel. Gunakan cache database dan atomic locks Laravel pada dua kunci identitas/IP dalam urutan deterministik. Alternatif memakai RateLimiter hit/availableIn saja tidak memisahkan window/cooldown; dua limiter dengan state terpisah tetap dibutuhkan. Redis menambah prasyarat layanan yang belum dipilih; tidak dibutuhkan untuk baseline MySQL proyek. Pendekatan ini disetujui pengguna bersama r1 pada 13 November 2026.

- Konfigurasi balai.login_throttle: identity_attempts=5, ip_attempts=30, window_seconds=900, cooldown_seconds=900. Store database bersama pada MySQL, tanpa kolom/migration/dependency baru. Jangan memakai array/file lokal sebagai state produksi bersama atau mengubah .env aktual. Konfigurasi invalid, cache/lock gagal atau state korup harus menolak login secara aman, tanpa fallback bypass.
- Key versi dan domain dipisahkan untuk identity/IP, HMAC dari identitas ternormalisasi/IP server agar kunci cache tidak memuat nilai mentah; gunakan fasilitas hash_hmac PHP dan APP_KEY aplikasi, bukan kunci audit NIK F1-10. Tidak membocorkan key/APP_KEY/password/token/IP mentah dalam log/artefak. APP_KEY rotation mengganti namespace secara efektif dan juga memerlukan prosedur sesi/operasional; jangan mengklaim continuity limiter lintas rotasi kunci.
- Per state: count, window_ends_at, blocked_until sebagai timestamp server. Kegagalan pertama membuka window; berikutnya tidak menggeser akhirnya. Pada now >= window_ends_at tanpa cooldown, state count lama dibuang. Ambang memulai blocked_until=now+900; expiry penyimpanan tidak boleh memotong cooldown ke akhir window lama. Pada now >= blocked_until, counter kembali awal; pembatas lain tetap utuh. Klien tidak memasok waktu/count/IP dari state Livewire.
- Usulan definisi saat blokir: bila salah satu pembatas sudah aktif, tolak sebelum validasi password dan jangan menghitung permintaan itu sebagai kegagalan autentikasi baru pada kedua counter. Ini menjaga akhir cooldown tetap dan tidak membuat window baru akibat retry yang belum memverifikasi kredensial. Counter lain tidak dihapus/direset; expiry masing-masing tetap independen. Perincian ini diajukan eksplisit untuk persetujuan r1, bukan diklaim keputusan pengguna sebelumnya.
- Login yang benar-benar gagal (termasuk role silang/status nonaktif/flag Kader mati/akun tidak dikenal) menambah pembatas yang berlaku. Format/panjang/tipe username invalid tetap error generik dan dihitung IP, tanpa membuat identitas fiktif untuk array/objek. Username valid memakai Username::normalize/rules bersama, tidak berubah berdasarkan keberadaan akun. Input/password tidak dicetak dan password tidak dinormalisasi.
- Sukses berarti autentikasi dan persistensi sesi berhasil sesuai F1-08; bersihkan hanya state identitas itu, termasuk tidak menghapus counter/window IP. Write=false/throw atau kegagalan lain tidak dilaporkan sebagai sukses dan tidak mereset identitas. Hindari hit ganda karena dua event Attempting native Filament. Penolakan generic tidak mengungkap pembatas/keberadaan akun.
- Lock per identitas/IP diambil dalam urutan total tetap dan dilepas pada seluruh jalur; perubahan state/pemeriksaan dilakukan di bawah lock agar dua proses tidak melampaui ambang atau kehilangan hit. Hash/auth/persistensi normal harus tetap dalam batas konsistensi keputusan; tentukan lease/timeout yang memadai dan uji kegagalan tanpa menambah jaminan performa/SLA karangan.
- Selaraskan rateLimit bawaan setelah K-01 benar-benar terpasang: jangan meninggalkan batas 5 percobaan/IP/60 detik yang memblokir sukses atau memotong batas IP30, dan jangan membuka jalur authenticate alternatif tanpa K-01. Tetap turunan halaman Filament, tanpa controller login kedua. MFA challenge/rate limit P1 tetap dievaluasi pada tugasnya; tidak menghapus keamanan challenge jika kelak diaktifkan.

## Cakupan file dan tes

Sebelum persetujuan hanya tests/Feature/LoginThrottleCheckpointTest.php serta dokumentasi ini/README/testing/tasks/CHANGELOG diubah. Sesudah persetujuan, layanan app/LoginThrottle.php dan config/balai.php serta app/Filament/Login.php dalam cakupan; bila perlu class hasil/exception kecil pada struktur app yang ada. Pakai Artisan untuk class baru. Tidak mengubah User/schema_database, audit NIK, service status akun F6-05 atau fitur pribadi Kader.

Tes checkpoint memakai native HTTP login GET dan snapshot Livewire bertanda tangan, bukan controller palsu atau method/class yang belum ada. Guard/cookie jar/session manager dibersihkan untuk setiap percobaan; IP berasal REMOTE_ADDR sintetis dokumentasi (192.0.2.0/24 dan 198.51.100.0/24). Waktu freezeTime/travel/travelBack. Cache dan session database MySQL pada db_sikad_balai_testing; guard testing/mysql/nama DB tepat sebelum truncate/cleanup. Tidak memakai Cache::flush terhadap store operasional.

| Tes/AC | Expected |
|---|---|
| Lima gagal username sama dari IP berbeda | Kredensial benar berikutnya tetap ditolak selama cooldown |
| Kapital/spasi tepi dan dua panel | Satu identitas/kunci bersama |
| 899/900/901 detik setelah ambang | Ditolak sebelum; diterima tepat/sesudah expiry bila pembatas lain bebas |
| Ambang pada detik 899 window | Cooldown penuh baru melewati akhir window awal |
| Empat gagal sampai detik 899, lalu window habis | Counter lama habis tepat detik 900, bukan sliding |
| Retry pada cooldown | Tidak memperpanjang atau membangkitkan ulang kegagalan lama |
| Enam login sukses tanpa kegagalan, satu IP | Tetap diterima; limiter menghitung gagal |
| 30 username tidak dikenal/invalid, satu IP | Login lain ditolak setelah batas IP, termasuk sesudah limiter lama 60 detik habis |
| 29 gagal, sukses, satu gagal pada IP sama | Sukses tidak menghapus IP; ambang ke-30 tetap memblokir |
| Override identity_attempts=2 | Batas mengikuti konfigurasi, bukan angka dalam UI |

Kontrak berikut wajib ditambah sebelum perilaku terkait diisi dan diverifikasi setelah integrasi: dua proses MySQL dengan barrier/observasi lock (termasuk 4 ke ambang 5 dan 29 ke 30), cooldown berbeda identitas/IP dan expiry masing-masing, reset identitas saat sukses, state korup/cache/lock/persistence failure, IP dari proxy/header palsu sesuai trust konfigurasi, input envelope/argumen palsu, flag aktif/mati dan no-secret response/log/cache. Tidak mengklaim tes boundary yang lulus pada kode tanpa limiter sebagai bukti K-01; kontrol tersebut akan menangkap implementasi sliding/reset yang salah sesudah fitur ada. Perubahan material rancangan ditinjau ulang sebelum implementasi terkait.

## Hasil aktual dan checkpoint manusia

Run awal `php artisan test --compact --no-ansi tests/Feature/LoginThrottleCheckpointTest.php`: **12 failed, 6 passed (1024 assertions)**, exit 1, 80.99s. Seluruh failure berupa assertion perilaku, tanpa error setup: akun masih terautentikasi ketika identitas/IP semestinya diblokir, atau tidak terautentikasi pada login sukses keenam karena pembatas native. Enam kontrol lulus pada expiry/window/retry; itu belum membuktikan implementasi K-01 karena counter K-01 belum ada. Pada uji IP, limiter native sudah menolak sebagian request sebelum password diperiksa; hasil membuktikan integrasi K-01 belum terpenuhi, bukan bahwa 30 validasi password sudah terjadi.

Pint `php vendor/laravel/pint/builds/pint --dirty --format agent` result fixed/exit 0, hanya line ending tes baru. Regresi checkpoint bersama F1-08/fondasi panel dijalankan setelahnya; hasil dicatat setelah runner selesai. Tidak menganggap CI green F1-08 sebagai current suite green sesudah tes negatif baru ditambahkan. Tidak push artefak red sebagai implementasi selesai. Output disaring pada summary/failure dan exit runner dipertahankan; password/token/ID sesi tidak disimpan pada artefak bukti.

Verifikasi sesudah Pint: `php artisan test --compact --no-ansi tests/Feature/LoginThrottleCheckpointTest.php tests/Feature/LoginSecurityCheckpointTest.php tests/Feature/PanelFoundationTest.php` menghasilkan **12 failed, 78 passed (1784 assertions)**, exit 1, 140.23s. Seluruh 72 regresi login/sesi F1-08 dan fondasi panel lulus; dua belas failure tetap checkpoint K-01. Enam kontrol checkpoint lain lulus. Tidak menjalankan suite penuh atau CI baru; kode produk belum diubah.

| Reviewer | Tanggal/revisi | Hasil | Bukti |
|---|---|---|---|
| Pengguna percakapan proyek | 13 November 2026 / r1 | Disetujui melalui "saya setujui" atas pertanyaan rancangan F1-09 | Dokumen ini, LoginThrottleCheckpointTest dan percakapan proyek |

Sesudah r1 disetujui: rencana implementasi/ledger, perluasan negatif sebelum setiap perilaku, implementasi kecil, Pint dan regresi termasuk F1-08/F1-07, suite penuh MySQL, review independen dan penutupan temuan, CI implementasi serta review akhir manusia sebelum checkbox F1-09 dicentang. Audit login umum/redaction tetap F1-10; jangan mengarang event audit baru sebelum kontrak audit terkait ditinjau.

## Rencana implementasi dan ledger

Goal: satu K-01 dua panel sesuai r1. Architecture: LoginThrottle::handle(mixed $username, string $ip, Closure $attempt):mixed membungkus autentikasi/persistensi native, state cache database dengan dua lock urut; Login hanya melewati limiter native authenticate ketika berada dalam wrapper K-01. Tech stack sesuai versi di atas. Spec: dokumen ini. Eksekusi inline di branch tugas yang telah ada, ledger di sini sesuai pola proyek; tanpa direktori dasar/worktree/dependency baru.

Constraints: window/cooldown 900, identitas5/IP30 dari config; username valid dinormalisasi, malformed tetap dihitung IP; hanya sukses persistensi menghapus identitas; no-secret; tidak mengubah PRD/skema atau fitur Kader; final human review sebelum Done.

Review focus: lease lock kedaluwarsa saat callback berjalan; put/forget/release false; state korup; callback native memancarkan dua Attempting; reset identitas dan IP yang mempunyai expiry berbeda. Tambahkan negatif sebelum mengisi perilaku terkait.

- [x] Task 1: API callable service/settings, negatif state/cache/config/lease/concurrency, deterministic locks/window/cooldown serta fail-closed diimplementasikan dan diverifikasi.
- [x] Task 2: wrapper Login seluruh input/argumen dan penyelarasan native authenticate, expiry independen, reset identity, proxy palsu, late persistence/cache failure serta no-secret response diuji. Regresi login F1-08 tetap lulus.
- [x] Task 3: dua worker/barrier, mutation check, Pint, suite penuh dan review independen/red-green temuan selesai. Implementasi 50d501a di-push; seluruh job CI success dan draft PR #2 tersedia. Hasil akhir siap direview manusia; checkbox F1-09 tetap kosong sampai disetujui.

Ledger actual: kontrak callable service mengembalikan null sebelum implementasi; state/config/corrupt/lease **9 failed/63 assertions**, exit 1, 31.55s; tambahan atomic put=false/outer transaction **2 failed/14 assertions**, exit 1, 12.26s. Dua worker sebelum implementasi **2 failed/16 assertions**, exit 1, 17.64s: callback belum dijalankan, bukan error setup.

Setelah service/config/locks: state + dua worker **13 passed/143 assertions**, exit 0, 25.44s. Setelah wrapper Login dan penyelarasan native limiter: checkpoint HTTP + regresi F1-08 **87 passed/1765 assertions**, exit 0, 128.36s. RateLimit native dilewati hanya untuk authenticate dalam private scope K-01, bukan MFA/metode lain.

Review/read-only dan tes tambahan menemukan koneksi lock terpisah bertransaksi: **1 failed, 2 passed/25 assertions**, exit 1, 10.69s. Validasi effective lock connection MySQL/Laravel transaction/PDO transaction memperbaikinya: **3 passed/25 assertions**, exit 0, 14.23s. Forget=false/release=false juga diuji.

Review sendiri mereproduksi explicit reconnect callback sebelum INSERT cache: counter identitas dapat autocommit saat penulisan IP gagal (1 failed, 2 passed/22 assertions, exit 1, 13.84s). Probe diarahkan ke effective store connection agar tetap menjangkau transport sesudah pin: **1 failed/8 assertions**, exit 1, 12.66s. Perbaikan memakai PinnedMySqlConnection yang sudah ada hanya selama transaksi counter/deletion/read-back; source connection dipulihkan finally, autentikasi/persistensi native di luar transaksi, lock objects tetap native. Source PDO/transaction diperiksa ulang sesudah callback. State + dua worker kini **19 passed/191 assertions**, exit 0, 28.10s. Reviewer mengonfirmasi kedua Important tertutup, tanpa Critical/Important tersisa.

Ruling: pin PDO dan transaksi pendek dua counter menguatkan invariant atomik r1, tidak mengubah kebijakan pengguna atau skema. Outer transaction pada data/lock ditolak, bukan menggunakan nested transaction yang menunda persistence. Cache API put/forget/release false dan state readback diperiksa. Callback exception disaring tanpa previous/raw detail.

Tambahan HTTP forged proxy/argumen dan late cache failure: mock awal terlalu ketat untuk store(NULL), menghasilkan 1 failed, 2 passed/47 assertions (20.36s); ini setup, bukan red fitur. Mock meneruskan store lain ke manager asli; late cache failure setelah autentikasi/persistensi sekarang **1 passed/14 assertions**, exit 0, 15.18s, counter identitas tidak hilang dan row sesi autentikasi dicabut. Proxy/argumen palsu dua tes sudah lulus pada run kelompok sebelumnya.

Mutation-check menghapus acquisition dan ownership checks sementara: tes worker identity **1 failed/9 assertions**, exit 1, 16.73s. Source asli dipulihkan dalam finally dan diverifikasi True. Tidak memakai mutan sebagai implementasi. Pint dan suite penuh final berjalan sesudahnya; tidak mengklaim concurrency lewat sebelum barrier/threshold assertion benar-benar dijalankan.

Verifikasi final setelah Pint dan semua perubahan terakhir: `php artisan test --compact --no-ansi` **614 passed/5551 assertions**, exit 0, 334.00s. Termasuk seluruh regresi F1-02 sampai F1-08 dan konkurensi nyata MySQL. [Hasil aktual, review dan batas](F1-09-final-review.md) siap untuk checkpoint akhir manusia; CI implementasi dilengkapi setelah push. Tidak membuat akun operasional atau mengubah PRD/skema/dependency.

CI implementasi lengkap 50d501a1b399ad734fce5ce690da84316ed0d562: [run 43395651903](https://github.com/imda23/sikad_balai_batibati/actions/runs/43395651903) seluruh job completed/success, diverifikasi melalui API. [Draft PR #2](https://github.com/imda23/sikad_balai_batibati/pull/2), base branch F1-08, tersedia. Pembaruan bukti hanya dokumentasi, tanpa tes ulang aplikasi; checkpoint akhir manusia masih menunggu.


Penutupan 13 November 2026: pengguna menyatakan "setuju" atas pertanyaan persetujuan hasil akhir F1-09. Checkpoint akhir manusia terpenuhi dan checkbox F1-09 dicentang. Status menunggu pada ledger sebelumnya merupakan riwayat. [Hasil akhir dan batas](F1-09-final-review.md). Penutupan hanya dokumentasi tanpa tes ulang aplikasi, merge/deploy atau akun operasional.
