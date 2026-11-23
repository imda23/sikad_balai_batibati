# F1-07 - Hasil aktual untuk checkpoint akhir manusia

Tanggal: 13 November 2026. Branch: fase/F1-07-password-security.
Status: checkpoint akhir disetujui pengguna pada 13 November 2026 melalui "Saya setujui hasil akhir F1-07". F1-07 selesai dan dicentang; batas hasil di bawah tetap berlaku.

## Dasar dan persetujuan

Pengguna menyetujui [r1 sesi/forced routing](F1-07-password-security-checkpoint.md) melalui "setuju", lalu [r1b mutasi/audit/locking](F1-07-password-mutation-checkpoint.md) melalui "setuju rancangan r1b" pada 13 November 2026. Kedua checkpoint mencakup rancangan dan expected/actual negatif sebelum isi perilaku terkait, termasuk penolakan reuse password sementara saat forced. Persetujuan tersebut bukan persetujuan otomatis atas hasil akhir.

Acuan: AGENTS.md, FR-08/FR-10, F1-07 dan bagian T-65/T-57 terkait password. Username/constraint F1-03, panel F1-04 dan policy F1-05 dipertahankan. PRD/schema_database/dependency tidak diubah; tidak membuat akun operasional, menjalankan migrasi development/staging/produksi, mengolah data nyata atau menutup G0.

## Implementasi untuk direview

- EnsureCurrentPasswordSession persistent pada kedua panel memeriksa identitas original, role/status/flag serta password DB terkini melalui write PDO. Stamp HMAC web yang hilang, raw, invalid atau tidak cocok ditolak; request biasa tidak mengadopsi password DB baru otomatis. Forced hanya mengizinkan route password/logout yang tepat; bundle password/dashboard tetap diperiksa per route. Kegagalan logout/session invalidation tidak meneruskan akses.
- ChangeOwnPassword menargetkan akun autentikasi saja, memakai UserPolicy, menolak principal ID yang diubah dan field/argumen target/role/forced/identitas klien. Password lama benar, baru string minimal 12 tanpa komposisi dan konfirmasi cocok; forced membaca flag terkini di DB dan menolak penggunaan ulang password sementara. Password tidak ditrim, termasuk payload Livewire bersarang.
- Transaksi MySQL top-level dan lockForUpdate users, recheck state/stamp di bawah lock, hash/forced flag serta audit sinkron pada PDO yang sama. PinnedMySqlConnection menolak reconnect/penggantian PDO; InitialAdminConnection menjadi adapter kompatibel. Outer transaction Laravel/PDO ditolak. Gagal audit, veto save User atau veto create audit membatalkan seluruh perubahan sebelum efek sesi. Guard veto yang sama ditambahkan pada provisioning F1-06 setelah reproduksi regresinya.
- Audit account.password_changed memuat aktor/snapshot, entitas/id, alasan tetap, mode dan transisi forced. Tidak menyimpan password, konfirmasi, hash, stamp atau ID sesi. Raw exception/previous tidak dibawa keluar dari operasi sensitif.
- Sesudah commit nyata, ID sesi pelaku diregenerasi, autentikasi/stamp diperbarui dan sesi dipersistensikan. Read-back memakai Store yang dikosongkan dan dibaca ulang agar handler write=false tidak dianggap sukses; juga diuji pada session encryption. Sesi lain akun terkait/ID lama tetap ditolak oleh stamp kredensial, termasuk ketika physical cleanup gagal. Akun lain tetap aktif. Gagal regenerasi/persistensi setelah commit memaksa login ulang tanpa klaim rollback password.
- PasswordPage bersama menyediakan form Filament bagi Admin dan fondasi keamanan Kader di balik flag. Input hanya password lama/baru/konfirmasi; state dibersihkan pada sukses/gagal maupun update tanpa save. Error field tidak mengulang nilai, notifikasi statis, exception flashing mengecualikan payload password/Livewire. Tidak menambah profil/identitas/kontak/dashboard/riwayat atau manajemen akun Kader yang ditunda K-08.
- Hash baru menggunakan Argon2id native Laravel/PHP agar seluruh frasa sandi panjang diperiksa. Bcrypt lama tetap dapat diverifikasi dan dimigrasikan melalui perubahan password yang dikunci/diaudit. Auto-rehash login dimatikan setelah reproduksi race yang dapat menimpa password baru. Work factor produksi tetap default Laravel Argon (memory 65536 KiB, time 4, threads 1); biaya ringan hanya PHPUnit/worker sintetis. Target hosting masih perlu membuktikan dukungan Argon2id.

File utama: app/Actions/ChangeOwnPassword.php, app/PasswordSession.php, app/PasswordChangeFailure.php, app/PinnedMySqlConnection.php, adapter InitialAdminConnection dan guard persistence ProvisionInitialAdmin, app/Filament/PasswordPage.php beserta kedua Page/view, bootstrap/app.php dan config/hashing.php. Tidak ada kode password hashing buatan sendiri atau paket baru.

## Tes yang benar-benar dijalankan

| Perintah/tahap | Hasil aktual |
|---|---|
| Checkpoint r1 awal sebelum middleware | 12 failed, 4 passed/76 assertions; perluasan 20 failed, 12 passed/154 assertions |
| Bagian sesi/forced routing r1 sesudah Pint | Suite 427 passed/2485 assertions, exit 0, 128.97s; CI 5e2eeac success |
| Checkpoint mutasi r1b sebelum isi action, bersama regresi sesi | 26 failed, 48 passed/489 assertions, exit 1, 44.82s |
| Action/pin/audit awal bersama regresi provisioning | 59 passed, 2 failed/742 assertions, exit 1, 83.69s; hanya rotasi sesi belum diisi |
| Reproduksi suffix bcrypt >72 byte | 1 failed/9 assertions, exit 1, 28.95s |
| Konfigurasi hash sebelum perbaikan | 2 failed, 1 passed/6 assertions, exit 1, 4.95s |
| Session handoff/failure sebelum diisi, setelah koreksi setup | 6 failed, 1 passed/71 assertions, exit 1, 23.79s |
| PasswordHashConfigurationTest + PasswordMutationCheckpointTest sesudah isi service/sesi/hash | 38 passed/481 assertions, exit 0, 48.62s |
| Form availability sebelum form diisi | 2 failed/20 assertions, exit 1, 45.04s |
| PasswordPageTest setelah selector snapshot root diperbaiki | 18 passed/270 assertions, exit 0, 70.85s |
| PasswordConcurrencyTest dua role | 2 passed/44 assertions, exit 0, 27.20s |
| Mutation-check lock sengaja dimatikan, tes Admin | 1 failed/11 assertions, exit 1, 41.47s; source asli dipulihkan dalam finally dan diverifikasi |
| Reproduksi race login bcrypt pada barrier Validated | 1 failed/13 assertions, exit 1, 21.31s |
| Race login setelah auto-rehash dimatikan | 1 passed/18 assertions, exit 0, 25.42s |
| Suite penuh awal dengan satu asumsi setup cleanup salah | 491 passed, 1 failed/3383 assertions, exit 1, 251.73s |
| Setup destroy=false diperkuat agar cleanup kedua juga gagal | 1 passed/12 assertions, exit 0, 23.92s |
| Veto write User/audit pada password sebelum guard | 2 failed/16 assertions, exit 1, 16.31s |
| Veto write provisioning sebelum guard | 1 failed, 1 passed/18 assertions, exit 1, 17.33s |
| Kedua kelompok veto setelah guard | 4 passed/46 assertions, exit 0, 19.28s |
| Standalone protected fields dan stale forced state | 9 passed/110 assertions, exit 0, 25.98s |
| php vendor/laravel/pint/builds/pint --dirty --format agent terakhir | result passed, exit 0 |
| php artisan test --compact sesudah perbaikan/formatter terakhir | **505 passed (3542 assertions)**, exit 0, 194.85s |

Tes Windows memakai Select-Object -Last atau Select-String pada ringkasan/failure dengan exit $LASTEXITCODE; status runner dipertahankan. Assertions mencakup guard/setup, bukan jumlah aturan bisnis. Guards sebelum refresh/truncate/cleanup memverifikasi bound environment testing, driver mysql dan DB tepat db_sikad_balai_testing. DatabaseTruncation dipakai untuk commit/sesi nyata, tidak memakai outer transaction yang menutupi commit. Fixture semuanya sintetis; worker stdout hanya status, tidak password/hash/ID sesi.

Koreksi setup tidak dipakai sebagai bukti red fitur: cookie JSON awal belum dikirim dan panel Kader belum diboot aktif; selector UI awal memilih Topbar (14 error/4 passed), kemudian dipilih Page root yang benar. Selector regresi juga diperkuat memilih Dashboard/Page root. Pada test destroy=false, cleanup kedua sebelumnya masih menghapus row lama; injeksi kedua cleanup kini gagal sehingga penolakan ID lama dibuktikan dengan row masih tersimpan. Ekspektasi keamanan tidak dilemahkan.

## Cakupan dan penutupan temuan

Test suite menggunakan request HTTP/Livewire sesungguhnya dengan snapshot bertanda tangan, update data dan calls yang dimodifikasi; beberapa sesi database/akun independen, driver terenkripsi, audit sink throw/false, model save veto, reconnect default/model saat updating, afterCommit exception dan handler destroy/write throw/false. Diuji current password kosong/salah, panjang 11/12 tanpa komposisi, konfirmasi/tipe salah, forced reuse, target/role/state palsu, field terlarang masing-masing, status/forced/flag DB berubah setelah form terbuka, serta response/snapshot/flash/log/audit tanpa canary plaintext/hash.

Dua proses MySQL memakai READY/LOCKED/BEGIN/commit dan performance_schema.data_lock_waits untuk memastikan proses kedua benar-benar menunggu row lock; bukan sekadar dua proses yang berjalan serial. Tepat satu perubahan/audit berhasil, stamp sesi lama pihak kedua ditolak. Mutation-check tanpa lock gagal sesuai tujuan, lalu source asli dipulihkan. Performance schema hanya alat observasi tes lokal/CI, bukan privilege runtime aplikasi produksi yang diminta.

Review AI read-only menemukan Important auto-rehash login: EloquentUserProvider dapat menyimpan model lama setelah perubahan password di sesi lain commit. Tes menahan worker pada Validated, mengganti password di proses lain, lalu melanjutkan login; sebelum fix password baru hilang. Setelah rehash_on_login=false, password baru bertahan, lama ditolak, audit tetap satu, sesi login terlambat mendapat 401 dan sesi pelaku 200. Review ulang menutup temuan tanpa Critical/Important tambahan.

Review sendiri menemukan silent model veto: Eloquent save/create dapat dibatalkan event tanpa exception. Direproduksi pada action password dan provisioning, lalu guard nilai save/exists/key memastikan rollback sebelum sesi/credential diberikan. Review independen memeriksa guard dan tes; tidak ada Critical/Important tambahan. Review AI tidak menggantikan checkpoint manusia.

## Batas hasil

Login UI username/idle 30 menit/remember-me F1-08, throttle K-01 F1-09 (termasuk T-23), audit umum/NIK HMAC/runtime DB permission F1-10 dan recovery F1-12 tetap tugas terkait. Hash bcrypt lama tidak di-rehash otomatis ketika login; konversinya melalui perubahan password atomik. T-65 fondasi diuji, integrasi Profil Saya F6-04 dan fitur Kader produksi tetap urutan K-08. Hasil ini tidak menutup seluruh T-57/FR-08/FR-10 atau semua IDOR modul.

Tidak menjalankan akun/prosedur password operasional, migrasi development/staging/produksi, browser/UAT manual, deployment, data nyata atau benchmark/SLA. Build aset diverifikasi pada CI ketika job berhasil; tidak mengklaim build lokal yang tidak dijalankan. Hosting belum dipilih dan Argon2id perlu diverifikasi pada PHP web/CLI/cron target F0-09/F8. G0 tetap terbuka.

## Checkpoint akhir manusia

| Reviewer | Tanggal/revisi | Hasil | Bukti |
|---|---|---|---|
| Pengguna percakapan proyek | 13 November 2026 / implementasi a8241a0, bukti CI 0b9a554 | Disetujui melalui "Saya setujui hasil akhir F1-07" setelah hasil kode/tes/CI dan penutupan temuan disajikan | Dokumen ini, r1/r1b, bukti CI implementasi dan persetujuan eksplisit dalam percakapan proyek |

Checkpoint akhir manusia sesuai AGENTS.md telah terpenuhi, terpisah dari persetujuan rancangan r1/r1b. Checkbox F1-07 dicentang berdasarkan hasil aktual dan persetujuan di atas. Pencatatan penutupan ini hanya mengubah dokumentasi; tidak menjalankan ulang tes aplikasi, membuat akun operasional, merge atau deployment.

## Bukti CI

Implementasi commit a8241a081022a9b6d7a6b245dcda1d8f1bafcb1a berhasil di-push ke fase/F1-07-password-security. [GitHub Actions run 43376864915](https://github.com/imda23/sikad_balai_batibati/actions/runs/43376864915) completed/success, diverifikasi melalui API untuk SHA tersebut. PHP formatting, Composer audit dan PHPUnit and assets semuanya completed/success, termasuk build aset dan tes MySQL pada job terakhir. Tidak merge atau deployment. Pencatatan bukti setelah commit implementasi hanya dokumentasi, tanpa perubahan kode atau pengujian ulang lokal.
