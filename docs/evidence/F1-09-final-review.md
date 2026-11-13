# F1-09 - Hasil aktual untuk checkpoint akhir manusia

Tanggal: 13 November 2026. Branch: fase/F1-09-login-throttle.
Status: checkpoint akhir disetujui pengguna pada 13 November 2026 melalui "setuju" atas pertanyaan persetujuan hasil akhir F1-09. F1-09 selesai dan dicentang; batas hasil tetap berlaku.

## Persetujuan dan hasil

Pengguna menyetujui [rancangan r1 dan bukti negatif](F1-09-login-throttle-checkpoint.md) melalui "saya setujui" atas pertanyaan rancangan F1-09. R1 mencakup keputusan bahwa retry ketika salah satu pembatas sedang cooldown ditolak sebelum validasi dan tidak menambah kedua counter; expiry lain tidak dihapus/direset. Persetujuan ini bukan persetujuan otomatis hasil akhir.

- LoginThrottle bersama dua panel memakai config/balai.php: identitas 5 gagal, IP 30 gagal, window 900 detik dan cooldown 900 detik. Username valid dinormalisasi bersama termasuk akun tidak dikenal; username invalid hanya dihitung IP. Kunci HMAC berversi/domain identity/IP tidak memuat username/IP mentah; nilai state hanya count/window_ends_at/blocked_until. Tidak memakai kunci audit NIK.
- Window dibuka saat gagal pertama dan tidak bergeser. Expiry tepat >= akhir window/cooldown membuang hit lama; ambang dekat akhir window tetap mendapat cooldown penuh baru. Sukses autentikasi dan persistensi sesi hanya menghapus identitas. IP/cooldown lain tidak dihapus; retry selama blocked tidak memanggil callback atau memperpanjang akhir.
- Cache database MySQL bersama, dua lock per key dalam urutan deterministik, lease 30 detik dan tunggu maksimal 3 detik. Kepemilikan/expiry diperiksa sebelum dan sesudah callback serta transaksi; lock dilepas pada seluruh jalur. Konfigurasi invalid, state korup, cache failure, put/forget/release false dan outer transaction data/lock menolak login secara aman.
- Dua counter diperbarui dalam transaksi PDO yang dipin menggunakan PinnedMySqlConnection yang sudah ada. Identity deletion/read-back berada pada PDO sama. Source connection diperiksa ulang sesudah callback dan dipulihkan finally. Autentikasi/persistensi native di luar transaksi counter; lock objects tetap memakai koneksi native yang sudah committed. Reconnect saat counter write tidak dapat meninggalkan state parsial.
- Login Filament F1-08 membungkus seluruh authenticate (termasuk field/argumen invalid) dalam K-01. Pembatas native authenticate 5 percobaan/IP/60 detik hanya dilewati dalam private scope wrapper; metode lain/MFA challenge tidak dihapus. Enam sukses tidak dianggap enam gagal. Bila cache clearing gagal setelah sesi login sempat tersimpan, Page mengakhiri autentikasi, mempertahankan pesan generik dan membersihkan password sesuai F1-08.

File utama: app/LoginThrottle.php, app/LoginThrottleFailure.php, app/Filament/Login.php dan config/balai.php. Tes memakai tiga kelas LoginThrottle* serta worker fixtures/login_throttle_worker.php. Tidak mengubah model/migration/PRD/schema_database/dependency, .env aktual atau fitur Kader pribadi.

## Tes yang benar-benar dijalankan

| Tahap/perintah | Hasil aktual |
|---|---|
| Checkpoint HTTP sebelum implementasi | 12 failed, 6 passed/1024 assertions, exit 1, 80.99s |
| Checkpoint + F1-08 + fondasi panel sesudah Pint | 12 failed, 78 passed/1784 assertions, exit 1, 140.23s |
| State/config/corrupt/lease sebelum service | 9 failed/63 assertions, exit 1, 31.55s |
| Atomic put=false/outer transaction sebelum service | 2 failed/14 assertions, exit 1, 12.26s |
| Dua worker sebelum isi service | 2 failed/16 assertions, exit 1, 17.64s |
| State dan dua worker setelah service | 13 passed/143 assertions, exit 0, 25.44s |
| Checkpoint HTTP dan seluruh LoginSecurityCheckpointTest | 87 passed/1765 assertions, exit 0, 128.36s |
| Koneksi lock terpisah sebelum validasi | 1 failed, 2 passed/25 assertions, exit 1, 10.69s |
| Sesudah validasi koneksi lock | 3 passed/25 assertions, exit 0, 14.23s |
| Explicit reconnect counter sebelum fix | 1 failed, 2 passed/22 assertions, exit 1, 13.84s |
| Probe reconnect ke effective store connection sebelum pin | 1 failed/8 assertions, exit 1, 12.66s |
| State dan dua worker setelah pin + silent failure coverage | 19 passed/191 assertions, exit 0, 28.10s |
| Late cache failure HTTP setelah setup mock diperbaiki | 1 passed/14 assertions, exit 0, 15.18s |
| Mutation-check tanpa acquisition/ownership, tes worker identity | 1 failed/9 assertions, exit 1, 16.73s; source asli restored True |
| php vendor/laravel/pint/builds/pint --dirty --format agent | result fixed, exit 0; formatter sebelum suite penuh |
| php artisan test --compact --no-ansi setelah formatter dan seluruh perubahan terakhir | **614 passed (5551 assertions)**, exit 0, 334.00s |

Tes menggunakan `php artisan test --compact --no-ansi` dengan path/filter terkait, output PowerShell Select-String pada summary/failure dan exit runner dipertahankan. Guard memverifikasi environment testing, driver mysql dan DB tepat db_sikad_balai_testing sebelum truncate/cleanup. Semua input sintetis, IP memakai blok dokumentasi, waktu freezeTime/travel/travelBack. Sesi/guard/cookie jar direset agar request tidak memakai principal memori. Cache operasional tidak di-flush.

Dua proses PHP/MySQL mempunyai READY/INSIDE/WAITING/release barrier. Pertama memegang dua row cache_locks ketika callback ditahan; kedua telah mencoba query lock namun tidak memasuki callback. Setelah pertama gagal mencapai ambang, kedua diblokir tanpa validasi, count tepat 5/30 dan seluruh lock dilepas. Ini bukan dua proses yang diam-diam berjalan serial tanpa observasi. Mutation-check juga memastikan hilangnya locking ditangkap; source dipulihkan finally.

Mock awal late cache failure tidak meneruskan store(NULL), menghasilkan 1 failed, 2 passed/47 assertions (20.36s); ini error setup, bukan bukti red fitur. Mock diperbaiki meneruskan store lain ke manager asli, sementara failing forget harus terbukti terjangkau setelah autentikasi/persistensi.

## Review dan penyelesaian temuan

Review independen Important: effective lock connection terpisah tidak diperiksa sehingga outer transaction dapat membuat lock tidak terlihat proses lain. Negatif mereproduksi, validasi driver/transactionLevel/PDO memperbaiki. Review sendiri Important: explicit reconnect callback sebelum query cache dapat mengganti PDO di tengah transaksi dan autocommit counter pertama saat counter kedua gagal. Probe effective store dan pin PDO menutupnya; first/second state tetap kosong setelah gagal.

Reviewer membaca perbaikan serta tes dan mengonfirmasi kedua temuan tertutup, tanpa Critical/Important tersisa. Forget=false/release=false dan late persisted-login failure ditambah sesuai masukan review. Minor indentation diselesaikan Pint. Reviewer tidak mengedit, menjalankan tes atau mengakses DB; review AI tidak menggantikan checkpoint akhir manusia.

## Batas bukti

Ini bukti lokal/CI sintetis fondasi K-01, bukan uji beban/SLA, UAT, HTTPS/proxy operasional atau jaminan hosting yang belum dipilih. Konfigurasi proxy dipercaya hanya setelah target F8 diketahui; spoof header pada konfigurasi saat ini diuji. Lease/tunggu lock adalah pengaman konsistensi, bukan janji latency. Cache database/cache_locks wajib writable oleh runtime sesuai tabel; hak Audit Log tetap terpisah sesuai F1-10.

Cache clear/APP_KEY rotation mengubah state/namespace limiter dan memerlukan prosedur operasional yang terkendali; tidak mengklaim continuity lintas operasi itu. Audit login umum/redaction/kunci NIK tetap F1-10, MFA tetap tugas P1, service status/recovery tetap F6-05/F1-12. Tidak memproses data nyata, membuat akun operasional, migration development/staging/produksi atau merge/deploy. K-08/G0 tetap berlaku. Build aset hanya diklaim setelah CI job terkait berhasil.

## Checkpoint akhir manusia

| Reviewer | Tanggal/revisi | Hasil | Bukti |
|---|---|---|---|
| Pengguna percakapan proyek | 13 November 2026 / implementasi 50d501a, bukti 5f1ef74 | Disetujui melalui "setuju" atas pertanyaan persetujuan hasil akhir F1-09 | Dokumen ini, r1, draft PR, bukti CI dan persetujuan eksplisit dalam percakapan proyek |

Checkpoint akhir manusia sesuai AGENTS.md telah terpenuhi, terpisah dari persetujuan rancangan r1. Checkbox F1-09 dicentang berdasarkan hasil aktual dan persetujuan pengguna. Penutupan hanya dokumentasi, tanpa tes ulang aplikasi, perubahan kode, merge/deploy atau akun operasional.

## Bukti CI dan draft PR

Implementasi **50d501a1b399ad734fce5ce690da84316ed0d562** berhasil di-push ke fase/F1-09-login-throttle. [Run 43395651903](https://github.com/imda23/sikad_balai_batibati/actions/runs/43395651903) completed/success untuk SHA tersebut, diverifikasi melalui GitHub API. PHP formatting, Composer audit dan PHPUnit and assets seluruhnya completed/success; build aset diverifikasi di CI, bukan diklaim berjalan lokal.

[Draft PR #2](https://github.com/imda23/sikad_balai_batibati/pull/2) memakai base fase/F1-08-username-login agar diff hanya F1-09. Checkpoint akhir manusia disetujui pada 13 November 2026; PR tetap draft dan belum digabung. Pembaruan bukti/penutupan hanya dokumentasi tanpa pengujian ulang aplikasi, merge/deploy atau akun operasional.
