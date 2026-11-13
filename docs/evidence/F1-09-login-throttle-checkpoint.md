# F1-09 - Rancangan r1 dan checkpoint throttle K-01

Tanggal: 13 November 2026. Branch: fase/F1-09-login-throttle.
Status: rancangan dan tes negatif disiapkan; implementasi kritis menunggu persetujuan manusia. F1-09 belum dicentang.

## Dasar dan kondisi sekarang

PRD §11 K-01, FR-08/US-18, tasks F1-09, security/architecture, testing T-21/T-22/T-54 menetapkan 5 gagal/15 menit per username dan 30 gagal/15 menit per IP, lalu cooldown 15 menit. Username dinormalisasi bersama, termasuk akun tidak dikenal; counter lintas panel, tidak digabung username+IP. Window dan cooldown berbeda; sukses hanya membersihkan identitas. Tidak mengubah PRD/schema_database atau batas K-08/G0.

Versi terpasang diperiksa melalui composer show: Laravel 13.39.0 dan Filament 5.11.1; Livewire 4.4.8/PHPUnit 12.5.43 dari lock/pemeriksaan sebelumnya. Boost search-docs cache atomic locks/rate limiter dan source terpasang dipakai untuk rancangan. Login F1-08 memanggil parent authenticate Filament; rateLimit(5) bawaan menggunakan key component/method/IP, decay 60 detik dan menghitung semua percobaan, termasuk sukses. Ini bukan K-01. State parent di cache database tidak otomatis menjadi dua counter K-01.

## Pendekatan yang diusulkan

Satu layanan LoginThrottle bersama dipanggil Login kedua panel. Gunakan cache database dan atomic locks Laravel pada dua kunci identitas/IP dalam urutan deterministik. Alternatif memakai RateLimiter hit/availableIn saja tidak memisahkan window/cooldown; dua limiter dengan state terpisah tetap dibutuhkan. Redis menambah prasyarat layanan yang belum dipilih; tidak dibutuhkan untuk baseline MySQL proyek. Ini rekomendasi implementer untuk review, belum keputusan pengguna.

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
| Pengguna percakapan proyek | Belum tersedia / r1 | Menunggu review rancangan serta expected/actual negatif sebelum implementasi | Dokumen ini dan LoginThrottleCheckpointTest |

Sesudah r1 disetujui: rencana implementasi/ledger, perluasan negatif sebelum setiap perilaku, implementasi kecil, Pint dan regresi termasuk F1-08/F1-07, suite penuh MySQL, review independen dan penutupan temuan, CI implementasi serta review akhir manusia sebelum checkbox F1-09 dicentang. Audit login umum/redaction tetap F1-10; jangan mengarang event audit baru sebelum kontrak audit terkait ditinjau.
