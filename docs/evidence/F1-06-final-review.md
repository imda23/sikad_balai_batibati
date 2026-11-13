# F1-06 - Hasil aktual untuk checkpoint akhir manusia

Tanggal: 13 November 2026. Branch: fase/F1-06-initial-admin.
Status: checkpoint akhir disetujui pengguna pada 13 November 2026; F1-06 selesai dan checkbox dicentang.

## Dasar dan persetujuan

Pengguna menjawab "setuju" atas [rancangan r1, expected result dan bukti negatif](F1-06-initial-admin-checkpoint.md) pada 13 November 2026. Ini checkpoint sebelum implementasi menurut AGENTS.md, bukan persetujuan otomatis atas hasil akhir. Acuan: tasks F1-06, PRD FR-08/US-18, testing T-72/T-70/T-54, security dan architecture. PRD, schema_database dan dependency tidak diubah.

## Implementasi untuk direview

- Command `balai:provision-admin {username}` hanya berjalan dengan input interaktif dan STDIN/STDOUT berupa terminal, menampilkan target environment/database tanpa credential, lalu meminta konfirmasi default Tidak. Tidak menyediakan opsi password, role atau force; tidak ada UI tambah Admin dan seeder default tetap tidak membuat akun.
- Action console-only memakai normalisasi/validasi username F1-03. Menolak Admin yang sudah ada, termasuk nonaktif, serta collision dengan username Kader tanpa reset, promosi atau upsert. Akun baru bernama Admin Balai, role admin, kader_id NULL, aktif, wajib_ganti_password=true, tanpa email/remember token. Password acak 32 karakter di-hash melalui Laravel.
- Lock bernama MySQL eksklusif per database, tanpa fallback cache/TTL. Transaksi harus top-level dan MySQL; outer transaction Laravel maupun PDO ditolak. Alias koneksi sementara privat mengikat semua model/transaksi ke PDO asli pemilik lock; InitialAdminConnection menolak penggantian PDO, disconnect dan reconnect saat aktif. Identitas PDO dan kepemilikan lock diperiksa. Cleanup rollback sisa transaksi, release pada PDO asli, lalu menghapus alias, extension dan konfigurasi sementara.
- User dan AuditLog disimpan sinkron dalam satu transaksi fisik. Audit hanya actor system:bootstrap, aksi admin.initial_provisioned, entitas/id, role/status/forced flag dan alasan tetap; tidak menyimpan username target, password atau hash. Kegagalan audit membatalkan akun; tidak menelan exception untuk melanjutkan provisioning.
- Credential privat dikonsumsi sekali; debug/JSON/serialisasi tidak menampilkan password dan clone ditolak. Penyerahan hanya setelah commit nyata dan lock release. Terminal diperiksa ulang sebelum menulis password langsung sekali ke STDOUT; tidak lewat logger atau Symfony output. Kegagalan output/after-commit ditangani sebagai kemungkinan akun sudah tersimpan, tanpa klaim rollback, retry/reset otomatis atau raw exception/previous.

File utama: app/Actions/ProvisionInitialAdmin.php, app/Console/Commands/ProvisionInitialAdminCommand.php, app/InitialAdminConnection.php, app/InitialAdminCredentials.php, app/InitialAdminProvisioningFailure.php dan app/ProvisioningTerminal.php. Skeleton dibuat melalui Artisan. Tidak menambah tabel, mengubah policy atau menjalankan provisioning operasional.

## Tes yang benar-benar dijalankan

| Perintah/tahap | Hasil aktual |
|---|---|
| InitialAdminProvisioningCheckpointTest sebelum implementasi awal | 13 failed, 2 passed/106 assertions, exit 1, 21.50s; prasyarat command/action belum tersedia |
| Checkpoint diperluas sebelum isi perilaku | 23 failed, 2 passed/179 assertions, exit 2, 22.52s |
| InitialAdminConcurrencyTest sebelum implementasi handle | 2 failed/14 assertions, exit 1, 11.79s; belum bukti perilaku konkurensi |
| Dua file F1-06 setelah implementasi awal | 27 passed/323 assertions, exit 0, 27.46s |
| Tambahan filter terminal/opsi/after-commit | 6 passed/63 assertions, exit 0, 16.52s |
| Suite awal sebelum temuan reconnect callback model | 378 passed/2194 assertions, exit 0, 82.99s; belum mencakup temuan berikut |
| Checkpoint --filter=test_reconnect_during_model_creation_cannot_leave_an_unaudited_admin sebelum perbaikan | 2 failed/16 assertions, exit 1, 19.09s; satu akun tertinggal setelah audit gagal |
| Filter reconnect/lock/after-commit setelah perbaikan | 5 passed/53 assertions, exit 0, 17.89s |
| php artisan test --compact tests/Feature/InitialAdminProvisioningCheckpointTest.php tests/Feature/InitialAdminConcurrencyTest.php | 34 passed/396 assertions, exit 0, 44.39s |
| php vendor/laravel/pint/builds/pint --dirty --format agent terakhir | result passed, exit 0 |
| php artisan test --compact setelah perbaikan dan Pint terakhir | **380 passed (2214 assertions)**, exit 0, 142.08s |

Keluaran tes dibatasi Select-Object -Last dengan exit $LASTEXITCODE agar status runner tetap benar. Suite penuh mencakup regresi panel HTTP/Livewire, policies dan skema F1-02 sampai F1-05; bukti CI dicatat setelah push.

DatabaseTruncation dipakai agar commit nyata dapat diuji tanpa outer transaction. Guard sebelum reset/cleanup memastikan environment testing, driver mysql dan nama database tepat db_sikad_balai_testing. Parent dan worker hanya memakai data sintetis; cleanup menghapus fixture committed sebelum tes berikutnya. Tidak menjalankan migrasi pada development/staging/produksi.

## Cakupan dan temuan review

Kontrol positif membuktikan field akun, normalisasi username, Hash::check password acak, audit aman dan pembacaan dari koneksi lain sudah melihat commit sebelum penyerahan. Negatif mencakup Admin aktif/nonaktif, collision Kader, username invalid, web context, outer transaksi Laravel/PDO, audit failure, lock sibuk/hilang, reconnect sebelum penulisan maupun saat model creating, input/output terminal, konfirmasi ditolak, opsi terlarang, rahasia debug/serialisasi/clone, handoff failure dan after-commit failure.

InitialAdminConcurrencyTest menjalankan dua proses PHP/MySQL nyata dengan barrier READY/LOCKED/commit. Proses pertama menahan transaksi/lock sementara proses kedua ditolak busy; dua urutan username diuji. Hasil tepat satu Admin/satu audit, tidak ada password di stdout worker/stderr, lock tidak tertinggal. Worker hanya fixture tes dengan guard DB testing, bukan jalur provisioning operasional.

Review AI read-only menemukan satu Important: reconnect dari callback User::creating dapat memindahkan INSERT ke PDO baru autocommit sehingga kegagalan audit meninggalkan Admin. Direproduksi dengan dua jalur default/model connection. Diperbaiki dengan koneksi penulis privat immutable, bukan hanya pemeriksaan pin sebelum/sesudah query. Callback afterCommit pada tes diarahkan ke koneksi penulis yang sebenarnya. Review ulang tidak menemukan Critical/Important baru; semua tes F1-06 lulus. Review AI bukan pengganti review manusia.

## Batas hasil

Belum membuat akun operasional, mengeksekusi command pada terminal produksi atau menyerahkan credential nyata. Tes alur terminal memakai adapter fake untuk kontrol positif dan guard STDIN/STDOUT untuk penolakan; serah credential melalui terminal serta kanal Balai tetap verifikasi operasional F8-04. Jangan menaruh credential pada argumen shell, repo, log, tangkapan layar atau rekaman terminal. Tidak mengklaim penghapusan memori rahasia secara kriptografis.

Flag wajib_ganti_password=true adalah data akun; enforcement forced change F1-07 belum dibuat. Login username/idle F1-08, throttle F1-09, audit redaction/HMAC/permission runtime DB F1-10 dan recovery F1-12 tetap tugas berikutnya. Audit bootstrap minimal ini tidak menutup seluruh T-70 atau T-72 operasional. Tidak ada Resource bisnis, deployment, data nyata, perubahan gerbang G0 atau klaim kesiapan produksi/SLA.

## Checkpoint akhir manusia

| Reviewer | Tanggal/revisi | Hasil | Bukti |
|---|---|---|---|
| Pengguna percakapan proyek | 13 November 2026 / implementasi 203ba3b | Disetujui: "setuju" | Percakapan proyek; kode, tes, hasil aktual, penutupan temuan dan CI pada dokumen ini |

Jawaban pengguna "setuju" atas pertanyaan persetujuan hasil akhir melengkapi checkpoint rancangan r1 dan checkpoint akhir kode/tes/hasil aktual menurut AGENTS.md. F1-06 ditandai selesai pada 13 November 2026. Pencatatan persetujuan hanya dokumentasi tanpa pengujian ulang aplikasi; tidak menutup F1-07 dan tugas keamanan berikutnya, F8-04 atau gerbang G0.

## Bukti CI

Implementasi commit 203ba3b1d75cc502e21c8c79870bc91fea352941 berhasil di-push ke fase/F1-06-initial-admin. [GitHub Actions run 43328005984](https://github.com/imda23/sikad_balai_batibati/actions/runs/43328005984) completed/success, diverifikasi melalui API untuk SHA tersebut. Job PHP formatting, Composer audit dan PHPUnit and assets semuanya completed/success. Tidak melakukan merge atau deployment. Pencatatan bukti sesudah commit implementasi hanya dokumentasi; tidak mengubah kode atau menjalankan ulang suite lokal.
