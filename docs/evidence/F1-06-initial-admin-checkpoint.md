# F1-06 - Rancangan r1 dan checkpoint provisioning Admin awal

Tanggal: 13 November 2026. Branch: fase/F1-06-initial-admin.
Status: pengguna menyatakan "setuju" atas rancangan r1 pada 13 November 2026. Dicatat sebagai checkpoint sebelum implementasi; hasil akhir tetap harus direview sebelum Done.

## Sumber, tujuan dan pendekatan

Rujukan: AGENTS.md checkpoint PRD bagian 15.2; PRD FR-08/FR-10; tasks F1-06/F1-07/F1-08/F1-10/F8-04; security dan testing T-54/T-57. Tidak mengubah PRD/schema_database atau dependency.

Tujuan F1-06 adalah prosedur teknis Admin pertama, bukan UI tambah Admin atau pemulihan akun. Saat ini DatabaseSeeder tidak membuat akun dan UserPolicy melarang generic create User. Laravel 13.39.0, Symfony Console 8.1.10 dan PHPUnit 12.5.43 dikonfirmasi dari composer.lock; API command/console testing/transaksi diperiksa melalui Boost dan source terpasang.

Pilih command interaktif dengan action terpisah, bukan seeder default: command mempunyai batas terminal/konfirmasi yang jelas, sedangkan db:seed/CI tidak boleh diam-diam membuat akun atau mencetak rahasia. Tidak menambahkan password default, akun tetap atau credential pada .env/repo. Penggunaan operasional tetap F8-04 setelah keamanan F1, target DB/hosting, G0 dan kanal serah kredensial siap; persiapan sekarang hanya kode dan fixture sintetis.

## Kontrak r1 yang diusulkan

### Command dan penyerahan password

- Command balai:provision-admin {username}; tidak ada opsi password, role, force-reset, alamat email atau data pribadi. Username memakai Username/CoreIdentifierValidator F1-03: normalisasi bersama, 3-30 ASCII, unik, tanpa pemotongan/transliterasi.
- Hanya terminal interaktif yang layak: input/output terminal diperiksa, target environment/database ditampilkan tanpa credential, operator mengonfirmasi dengan default Tidak. --no-interaction, output diarahkan ke pipe/file, atau pembatalan harus gagal sebelum pembuatan/generasi/penyerahan password. Tidak menyediakan bypass --force.
- Action hanya untuk jalur teknis console; bukan service yang dapat dipanggil bebas dari request web. Tidak membuat route/Resource baru atau melonggarkan UserPolicy create Admin.
- Password sementara dihasilkan acak runtime (usulan 32 karakter), tidak diterima lewat argv/.env dan tidak di-hard-code. Simpan hash Laravel; plaintext tidak masuk audit/log/error/fixture source. Penyerahan ke terminal hanya sekali dan hanya setelah commit nyata.
- Objek hasil mempunyai password privat yang hanya bisa dikonsumsi sekali; pengambilan kedua ditolak. Jalur debug/JSON/serialize yang diuji tidak mengekspor plaintext/hash; jangan mencatat objek credential. Parameter penerima rahasia ditandai SensitiveParameter bila relevan. Tidak ada file credential sementara atau pengiriman email/notifikasi.
- Jika penyerahan terminal gagal setelah commit, jangan mengklaim rollback atau mengulang/reset akun otomatis. Kembalikan kegagalan generik tanpa secret; akun tetap ada dan pemulihan mengikuti prosedur offline yang direview pada F1-12. Penggunaan produksi baru dilakukan setelah prosedur pemulihan/keamanan terkait siap.

### Pembuatan akun dan transaksi

1. Tolak jika sudah ada satu Admin, aktif maupun nonaktif. Pengulangan tidak menambah Admin, mereset password, mengaktifkan akun lama atau mempromosikan Kader. F1-06 hanya bootstrap pertama; bukan jalur pembuatan Admin tambahan.
2. Tolak collision username setelah normalisasi, termasuk yang dimiliki akun Kader. Jangan memakai updateOrCreate/upsert untuk mengubah akun yang ada.
3. Akun baru: name teknis Admin Balai, username normal, role admin, kader_id NULL, status_aktif=true, wajib_ganti_password=true, email/email_verified_at/remember_token NULL. Password acak di-hash. Status aktif adalah rancangan akun hasil provisioning, bukan persetujuan membuat akun operasional pada sesi ini; enforcement forced change/login username tetap F1-07/F1-08.
4. User dan audit bootstrap wajib satu transaksi/koneksi MySQL. Audit gagal menggagalkan akun. Audit hanya user_id NULL, actor_username_snapshot system:bootstrap, entitas users dan ID target, aksi bootstrap yang tetap, alasan sistem yang tetap, before NULL dan after berisi role/status_aktif/wajib_ganti_password. Tidak menerima alasan bebas yang dapat menyelundupkan password/NIK/kontak dan tidak memasukkan password/hash/token/username target pada JSON audit.
5. Action menolak jika sudah ada transaksi luar. Dengan demikian transaksi yang dikomitnya benar-benar selesai sebelum lock dilepas/credential dapat diserahkan; tidak menganggap savepoint/nested commit sebagai commit akhir.
6. Tidak menambahkan Audit Service umum/HMAC/redaksi PII pada F1-06. Audit bootstrap sengaja berisi metadata akun non-rahasia saja; generalisasi audit tetap F1-10. Model audit append-only dan constraint yang ada dipertahankan.

### Serialisasi dua proses bootstrap

Gunakan named advisory lock MySQL pada koneksi yang sama, dengan nama aplikasi/database-specific maksimal 64 karakter; misalnya sikad.bootstrap. ditambah 48 karakter hash nama DB. GET_LOCK dengan timeout terbatas/0 menolak ketika sibuk, tanpa fallback tanpa lock. Di dalam transaksi, verifikasi session masih memegang lock sebelum pemeriksaan Admin dan penulisan; reconnect tidak boleh melanjutkan penulisan tanpa kepemilikan lock. Lock dipegang sampai commit/rollback nyata dan dilepas secara eksplisit dalam finally; cleanup gagal ditangani tanpa mengklaim bahwa commit sudah dibatalkan.

[Dokumentasi resmi MySQL 8.0](https://dev.mysql.com/doc/refman/8.0/en/locking-functions.html) menyatakan lock ini eksklusif per session, tidak dilepas oleh commit/rollback, dan bekerja pada satu mysqld. Ini sesuai topologi satu MySQL proyek; dukungan aktual pada Laragon dan hosting tetap diuji, bukan diasumsikan. Jika tidak didukung, laporkan dan minta keputusan; jangan mengganti dengan cache array/file/TTL atau service-only diam-diam.

Dua proses yang mengikuti prosedur harus menghasilkan tepat satu akun Admin awal beserta satu audit; proses lain ditolak karena lock sibuk atau Admin sudah ada. Ini tidak mengklaim dapat mencegah DBA atau script lain yang sengaja melewati prosedur. Model/schema tetap membolehkan beberapa Admin menurut keputusan data yang sudah ada, tanpa menambah constraint bisnis baru.

## File yang direncanakan setelah persetujuan

- app/Console/Commands/ProvisionInitialAdminCommand.php dan app/Actions/ProvisionInitialAdmin.php, sesuai struktur yang sudah direncanakan architecture.
- Helper kecil untuk terminal aman dan objek credential sekali-konsumsi (dapat di root app mengikuti helper proyek); binding pada provider bila diperlukan. Nama/jumlah kelas dapat dirapikan tanpa mengubah kontrak.
- tests/Feature/InitialAdminProvisioningCheckpointTest.php, tambahan tes terminal/log/lock, serta fixture worker concurrency test-only bila diperlukan. Worker tidak mencetak password/hash dan tidak menjadi command/endpoint production.
- README, tasks/testing/CHANGELOG dan bukti review. Tidak mengubah UserPolicy agar UI boleh membuat Admin, tidak memasang dependency atau menjalankan provisioning operasional.

## Bukti tes aktual sebelum implementasi

InitialAdminProvisioningCheckpointTest memakai DatabaseTruncation, bukan transaksi pembungkus: action harus membuktikan commit nyata dan menolak nested transaction. Guard sebelum migrate:fresh/truncate dan cleanup memeriksa bound environment testing, driver mysql serta DB db_sikad_balai_testing. Hanya koneksi mysql tersebut yang boleh ditruncate. Cleanup setelah tiap kasus mencegah fixture yang sudah commit bocor ke tes lain. Tidak menyentuh DB development/staging/produksi.

Perintah awal php artisan test --compact tests/Feature/InitialAdminProvisioningCheckpointTest.php: exit 1, **13 failed, 2 passed (106 assertions)**, 21.50s.

| Kasus | Bukti saat ini | Expected setelah implementasi |
|---|---|---|
| Ketersediaan command dan penolakan --no-interaction | 2 tes gagal karena command belum terdaftar | Command tersedia; noninteraktif gagal tanpa user/audit/credential |
| Admin aktif/nonaktif sudah ada | 2 tes gagal pada prasyarat action belum ada | DomainException Initial Admin already exists.; akun/hash/status tetap, audit baru tidak ada |
| Username invalid (2/31 karakter, whitespace internal/kosong, non-string) | 5 tes gagal pada prasyarat action belum ada | ValidationException pada username, tanpa akun/audit |
| Collision username normal milik Kader | 1 tes gagal pada prasyarat action belum ada | Validasi menolak, tidak mengubah role/hash akun lama |
| Kegagalan audit | 1 tes gagal pada prasyarat action belum ada | User dan audit rollback; transaction level kembali 0 |
| Transaksi luar masih terbuka | 1 tes gagal pada prasyarat action belum ada | LogicException sebelum mutasi/penyerahan secret; transaksi pemanggil tidak ditutup diam-diam |
| Provisioning sah, metadata audit, hash, sekali-konsumsi setelah commit | 1 tes gagal pada prasyarat action belum ada | Satu Admin normal dan audit aman; plaintext dapat dikonsumsi sekali setelah commit dan cocok dengan hash |
| Seeder default dan larangan UI tambah Admin | 2 tes lulus | Tetap lulus |

Penting untuk penilaian bukti: 13 kegagalan di atas adalah assertion ketersediaan command/action. Tes belum dapat mencapai pemeriksaan perilaku provisioning karena prosedurnya memang belum ada. Ini bukan bukti bahwa akun saat ini bisa dibuat tanpa audit atau ada celah reset; jangan menyatakan negative case/konkurensi sudah lulus. Guard ketersediaan sengaja mencegah command yang tidak ada dianggap berhasil menolak input. Tidak ada implementasi yang sengaja dibuat tidak aman hanya untuk menghasilkan red.

Pint: php vendor/laravel/pint/builds/pint --dirty --format agent, exit 0/result passed. Pengulangan bersama UserAuditSchemaTest dan PolicyFoundationCheckpointTest: 13 failed, 74 passed (457 assertions), exit 1, 27.88s. Seluruh regresi akun/audit/policies lulus; 13 kegagalan tetap hanya kontrak provisioning yang belum tersedia. Perintah: php artisan test --compact tests/Feature/InitialAdminProvisioningCheckpointTest.php tests/Feature/UserAuditSchemaTest.php tests/Feature/PolicyFoundationCheckpointTest.php. Keluaran dibatasi Select-Object -Last dengan exit $LASTEXITCODE.

Tes tidak mencetak expected password/hash pada kegagalan: perbandingan hash memakai boolean hash_equals, pemeriksaan kebocoran memakai boolean str_contains. Tidak ada password sementara hard-coded pada source tes. Fixture akun kontrol dibuat lewat factory dan dibersihkan hanya pada DB testing.

## Rencana verifikasi sesudah persetujuan r1

1. Tambahkan tes terminal interaktif/konfirmasi/penyerahan gagal, larangan web/opsi password-role, redaksi error/log/serialize, lock sibuk/release/reconnect dan konkurensi dua proses MySQL bersinkronisasi. Jalankan tes sebelum isi perilaku yang bersangkutan; jangan mengganti ekspektasi keamanan agar lulus.
2. Implementasikan command/action secara bertahap. Jalankan seluruh negatif sampai benar-benar mencapai validasi/lock/transaksi/handoff, bukan hanya lulus karena command tidak ada atau guard terminal selalu menolak. Gunakan kontrol positif service dan terminal fake yang jelas pada tes supaya kasus penolakan tidak menutupi semua eksekusi.
3. Uji dua proses tanpa transaksi pembungkus pada DB testing dengan guard pada parent/worker. Tepat satu akun/audit, tidak ada password di stdout worker atau log; connection/lock dibersihkan. Uji kegagalan audit tidak menyerahkan credential dan tidak meninggalkan akun parsial.
4. Pint, regresi UserAuditSchemaTest/policies/panel dan suite penuh; review kode/hasil/temuan; commit/push green dan verifikasi CI. Siapkan hasil akhir untuk review manusia sebelum F1-06 dicentang. Tidak menjalankan command untuk akun nyata pada fase ini.

## Batas dan dependensi

F1-06 bukan aktivasi operasional F8-04, bukan pemulihan F1-12, forced-change UI/sesi F1-07, login username/idle F1-08, throttle F1-09 atau seluruh audit redaction/HMAC/DB runtime permissions F1-10. Field wajib_ganti_password=true belum menjadi bukti enforcement alur ganti password. Tidak mengirim credential melalui kanal Balai yang belum ditetapkan, tidak menulis secret ke repo/percakapan atau mengklaim kesiapan produksi. Default seeder dan seluruh fixture lain tetap tidak memprovisikan akun operasional. G0 tetap terbuka.

## Catatan checkpoint manusia

| Checkpoint | Reviewer/tanggal/revisi | Hasil | Bukti |
|---|---|---|---|
| Sebelum implementasi provisioning/locking/audit bootstrap | Pengguna percakapan proyek / 13 November 2026 / r1 | Disetujui: "setuju" | Rancangan, expected result dan batas red pada dokumen ini |
| Sebelum Done F1-06 | Pengguna percakapan proyek / 13 November 2026 / implementasi 203ba3b | Disetujui: "setuju" | [Kode/tes/hasil aktual, penutupan temuan dan CI](F1-06-final-review.md); percakapan proyek |

AGENTS.md: "Tanpa checkpoint terkait, jangan mulai implementasi kritis atau menandai tugas selesai; lanjutkan pekerjaan independen yang sudah diizinkan." Persetujuan akhir F1-05 tidak otomatis menyetujui rancangan F1-06.

## Rencana eksekusi r1 setelah persetujuan

Spec: rancangan r1 pada dokumen ini. Implementasi inline di fase/F1-06-initial-admin. Skeleton dibuat melalui Artisan; belum ada akun operasional.

- [x] Langkah 1: lengkapi tes terminal, rahasia, lock/reconnect dan dua worker dengan guard DB testing; rekam red sebelum isi perilaku.
- [x] Langkah 2: action dan command, helper terminal, credential privat sekali-konsumsi serta exception metadata commit. Pin PDO pemilik lock; verifikasi identitas PDO dan IS_USED_LOCK sebelum penulisan. Jangan memakai query lock yang dapat reconnect otomatis ke session baru. Release memakai PDO pemilik asli.
- [x] Langkah 3: tes sempit/konkurensi, Pint, suite penuh, review kode/temuan dan perbaikan red-green. Commit/push green, periksa CI, siapkan checkpoint akhir manusia sebelum Done. [Hasil aktual](F1-06-final-review.md): 380 passed/2214 assertions; CI implementasi 203ba3b run 43328005984 seluruh job success. Checkpoint akhir disetujui pengguna melalui jawaban "setuju" pada 13 November 2026.

Review focus: original PDO/lock lifetime, nested transaction dan after-commit failure, username collision sebelum password dibuat, audit sink failure tanpa akun parsial, tidak ada exception previous yang membocorkan hash/password, DTO debug/serialisasi/clone, terminal output sesudah commit dan kemampuan terminal diperiksa ulang, worker stdout hanya status/ID sintetis. Detail pin PDO melaksanakan syarat koneksi yang sama dan reconnect fail-closed pada r1, bukan perubahan cakupan.

Ledger red tambahan: tes checkpoint diperluas sebelum isi perilaku menghasilkan 23 failed, 2 passed/179 assertions, exit 2, 22.52s. Tes concurrency pertama mengalami benturan nama helper result dengan method final PHPUnit; helper diganti readWorkerResult dan import global yang tidak perlu dihapus. Run yang valid sesudah koreksi: 2 failed/14 assertions karena action handle belum diimplementasikan, exit 1, 11.79s. Error bootstrap awal tidak dipakai sebagai bukti concurrency.

Temuan review reconnect di callback model direproduksi setelah implementasi awal: 2 failed/16 assertions, exit 1, 19.09s, karena satu akun tertinggal tanpa audit. Perbaikan memakai InitialAdminConnection dan alias privat sementara yang mengikat seluruh query model/transaksi ke PDO pemilik lock serta menolak disconnect/penggantian PDO/reconnect pada koneksi penulis. Callback afterCommit diuji pada koneksi penulis tersebut. Filter reconnect/lock/after-commit: 5 passed/53 assertions, exit 0, 17.89s. Seluruh dua file F1-06: 34 passed/396 assertions, exit 0, 44.39s. Review ulang AI read-only tidak menemukan Critical/Important baru; bukan pengganti checkpoint manusia.
