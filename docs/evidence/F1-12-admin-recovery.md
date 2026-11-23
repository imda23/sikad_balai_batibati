# F1-12 - Pemulihan Admin darurat

Tanggal: 14 November 2026. Branch: fase/F1-12-admin-recovery, base ea56894 (F1-10). Pengguna mendelegasikan penyelesaian task tanpa checkpoint manusia tambahan; otorisasi operasional tertulis Pimpinan Balai/G0 tetap berlaku. Seluruh akun/rujukan pengujian sintetis; tidak menjalankan pemulihan akun operasional.

## Rencana dan AC T-64

Gunakan command `balai:recover-admin {username}` pada terminal input/output interaktif. Operator berwenang memeriksa persetujuan tertulis offline yang cocok dengan Admin dan environment/database target, memasukkan ID arsip non-PII dan mengonfirmasi pemeriksaan tersebut. Ini pemeriksaan prosedural oleh operator, bukan verifikasi tanda tangan digital/keaslian surat otomatis. Tanpa konfirmasi/rujukan atau pada web/noninteraktif, tolak. Hanya Admin aktif existing; bukan pembuatan/aktivasi akun dan bukan role Pimpinan.

Action RecoverAdmin mengikuti pola transaksi PDO terpin yang sudah dipakai ChangeOwnPassword: lock User dan periksa ulang role/status/username, hash password sementara acak 32 karakter, set forced change, kosongkan remember token, tulis audit system:recovery sinkron dengan reason berisi ID persetujuan. Audit gagal/veto menggagalkan transaksi tanpa revokasi. Setelah commit, hapus seluruh storage sesi target; kegagalan cleanup tetap aman karena middleware membandingkan stamp password dengan DB terbaru pada HTTP/Livewire termasuk halaman password. Admin lain tidak berubah. Secret diserahkan sekali melalui ProvisioningTerminal/InitialAdminCredentials existing setelah commit; kegagalan pascacommit dibedakan dari rollback.

File implementasi: app/Actions/RecoverAdmin.php, app/Console/Commands/RecoverAdminCommand.php dan perluasan pasangan actor/action sistem terbatas pada app/AuditService.php. Tanpa migration, dependency baru atau halaman publik. Tes di tests/Feature/AdminRecoveryTest.php memakai PHPUnit/MySQL nyata dengan guard db_sikad_balai_testing dan cleanup, meniru helper sesi yang sudah ada. Dokumentasi detail hanya pada ledger ini; task/testing/runbook diberi ringkasan dan tautan.

## Hasil aktual

- Sebelum implementasi, `php artisan test --compact --no-ansi tests/Feature/AdminRecoveryTest.php`: **3 failed (21 assertions)**, exit 1, 32.59s. Stub belum menghasilkan credential, belum menolak tanpa otorisasi dan belum rollback audit veto. Sesudah implementasi: **3 passed (34 assertions)**, exit 0, 15.76s.
- Penambahan cakupan sesi/target/command menemukan typo nama terminal: **1 failed, 5 passed (62 assertions)**, exit 2, 43.49s; perbaikan mengembalikan ProvisioningTerminal existing. Sesudah cakupan interaktif/Livewire/rollback sesi: **10 passed (111 assertions)**, exit 0, 21.15s.
- Penambahan login riil password lama/sementara dan boundary web/principal: file yang sama **12 passed (139 assertions)**, exit 0, 20.46s.
- Review teknis read-only dengan Ponytail-review menegaskan transaksi, scope dan hash revocation; meminta penguatan tes Livewire retained-session (POST langsung sebelum GET menginvalidasi) dan kompatibilitas/traceability ID persetujuan. Ditindaklanjuti sebelum penutupan. Review ini bukan persetujuan manusia atau Balai.

Versi framework terpasang diverifikasi composer show: Laravel 13.40.0; dependency lain tidak diubah. Boost search-docs dipakai untuk sesi dan console input. AGENTS.md serta skill/skills-lock.json yang belum di-commit adalah perubahan permintaan pengguna sebelumnya dan tidak ditimpa oleh task ini.

- Filter `document_reference|reference_that_would` pada AdminRecoveryTest sebelum perbaikan -> **2 failed (13 assertions)**, exit 2, 22.60s: nomor surat berslash ditolak dan rujukan panjang numerik diam-diam dimasker. Validasi diperbaiki menjadi ID ASCII 3-64 karakter (alfanumerik awal, /._- diperbolehkan) yang tidak berubah oleh redactor. Rujukan yang berpotensi PII/kehilangan traceability ditolak sebelum mutasi; redactor umum tidak dilemahkan.
- Tes stale Livewire diperkuat: snapshot dashboard dan halaman password, storage cleanup sengaja gagal, sesi lama dibuktikan masih ada, lalu POST langsung sebelum GET mana pun dapat menginvalidasi cookie. Ditambah kegagalan handoff/log pascacommit agar tidak diklaim rollback.

- Cakupan 17 kasus sempat menghasilkan **3 failed, 14 passed (182 assertions)**, exit 2, 26.53s karena injeksi koneksi cleanup yang rusak terjadi sebelum guard sesi diinisialisasi, bukan pada cleanup pascacommit yang dimaksud. Fixture diperbaiki: inisialisasi guest guard dengan koneksi sesi sah, baru injeksikan kegagalan cleanup. Tanpa perubahan guard produksi, `php artisan test --compact --no-ansi tests/Feature/AdminRecoveryTest.php` -> **17 passed (194 assertions)**, exit 0, 34.04s. Kasus Livewire benar-benar memakai sesi stale yang masih tersimpan; dashboard dan halaman password masing-masing diuji.

## Verifikasi stabil sebelum CI

Formatter `php vendor/bin/pint --dirty --format agent`: fixed, exit 0. Sesudah formatter, paket terarah:

`php artisan test --compact --no-ansi tests/Feature/AdminRecoveryTest.php tests/Feature/AuditServiceTest.php tests/Feature/InitialAdminProvisioningCheckpointTest.php tests/Feature/PasswordMutationCheckpointTest.php tests/Feature/PasswordPageTest.php`

Hasil **133 passed (1660 assertions)**, exit 0, **392.59s**. Ini verifikasi MySQL lokal pada source stabil; suite penuh dijalankan lewat CI pada commit yang sama, bukan diulang lokal untuk bukti yang sama. Review read-only final memeriksa actual formatted source/test dan menyatakan tidak ada blocker konkret tersisa. `php artisan balai:recover-admin --help` memverifikasi signature; hanya help yang dijalankan di environment lokal, bukan pemulihan akun operasional.

## Hasil akhir dan penutupan

Commit implementasi `6441d2b4abcfc852ec267309daaef117f7f87bb1`, [CI 43578624785](https://github.com/imda23/sikad_balai_batibati/actions/runs/43578624785): **completed/success** untuk seluruh job PHP formatting, Composer audit dan PHPUnit/assets, diverifikasi melalui API pada SHA yang tepat. Log job 132398329196: `php artisan test --compact` -> **679 passed (6199 assertions)**, exit 0, **93.90s** pada MySQL nyata CI. Build aset dan audit dependensi ikut lulus; tidak perlu mengulang suite penuh lokal pada kode yang sama.

F1-12 selesai berdasarkan hasil tersebut, regresi lokal 133 passed/1660 assertions dan review teknis final tanpa blocker. Checkbox dicentang tanpa persetujuan manusia tambahan sesuai delegasi pengguna. Tidak ada akun operasional dipulihkan, surat persetujuan asli diperiksa, credential nyata dicatat atau migration/dependency baru dibuat. Pembuktian otorisasi dan penyerahan operasional tetap prosedur Balai/F8; G0/hosting tetap terbuka. Perubahan penutupan berikut hanya dokumentasi.
