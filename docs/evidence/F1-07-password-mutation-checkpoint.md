# F1-07 - Checkpoint r1b mutasi password, audit dan locking

Tanggal: 13 November 2026. Branch: fase/F1-07-password-security.
Status terkini: rancangan r1/r1b dan hasil akhir telah disetujui pengguna. Persetujuan akhir 13 November 2026: "Saya setujui hasil akhir F1-07"; F1-07 selesai dan dicentang. Ledger berikut mempertahankan riwayat checkpoint.

## Dasar persetujuan dan batas pekerjaan

Pengguna menyetujui [r1](F1-07-password-security-checkpoint.md), termasuk usulan menolak reuse password sementara ketika forced. R1 secara eksplisit membatasi implementasi pertama pada pengamanan sesi/forced routing; tes negatif mutasi/audit/locking dan checkpoint manusia berikutnya wajib mendahului isi perilaku tersebut. R1b ini melengkapi checkpoint itu, tanpa mengubah PRD/schema_database, dependency, scope K-08 atau G0.

Bagian r1 menghasilkan 47 passed/271 assertions pada tes khusus; setelah Pint suite penuh 427 passed/2485 assertions, exit 0, 128.97s. Middleware memastikan stamp HMAC guard cocok dengan password DB terkini pada HTTP/Livewire; forced hanya boleh route password/logout. Dua Page masih baca-saja, tidak ada form/save. Tidak membuat akun operasional.

## Kontrak pada checkpoint praimplementasi

Pada checkpoint sebelum persetujuan r1b, Action app/Actions/ChangeOwnPassword.php dibuat melalui Artisan dan hanya memiliki handle(#[SensitiveParameter] array $input): void dengan body kosong. Kerangka ini belum memvalidasi, menyimpan, mengunci, mengaudit atau memperbarui sesi dan tidak dipanggil UI. Tujuannya agar tes mencapai kontrak callable dan gagal pada perilaku yang belum tersedia, bukan class/method hilang atau error setup. Implementasi sesudah persetujuan dan hasil akhir dijelaskan pada [bukti final](F1-07-final-review.md); commit sesi 5e2eeac tidak mencakup mutasi ini.

Input hanya current_password, password, password_confirmation. Target, role, mode normal/forced dan identitas akun diperoleh server dari autentikasi/DB, tanpa parameter akun yang bisa dipalsukan. UserPolicy changePassword tetap wajib; periksa ulang ID original, status/role/identitas, flag Kader dan stamp kredensial pada baris akun terkunci. Aktor guest/nonaktif/flag mati/ID principal berubah ditolak AuthorizationException; stamp sesi invalid memerlukan login ulang. Field tambahan user_id/id/role/forced flag/identitas/kontak ditolak ValidationException, bukan disimpan.

Aturan yang diimplementasikan setelah persetujuan: password lama benar untuk normal; password sementara terkini benar untuk forced, password baru string minimal 12 karakter, konfirmasi cocok. Tidak ada normalisasi/trim atau aturan komposisi. Pada forced password baru harus berbeda dari password sementara, sesuai persetujuan r1. Jangan menambahkan kebijakan reuse pada perubahan normal tanpa kebutuhan yang direview.

Action menggunakan top-level transaction MySQL nyata pada PDO penulis tetap, menolak outer transaction Laravel/PDO, lockForUpdate users terkait, memeriksa ulang state/stamp di bawah lock. Hash baru serta clear forced flag dan audit wajib commit bersama, satu koneksi fisik. Reconnect/model callback tidak boleh memindahkan INSERT/UPDATE ke koneksi autocommit; pin PDO/fail-closed mengikuti jaminan F1-06. Audit sinkron aksi account.password_changed, aktor/snapshot/id entitas, mode dan transisi forced bila relevan; tidak memuat plaintext/hash/stamp/token/ID sesi/payload input. General audit/redaksi PII/HMAC NIK tetap F1-10.

Sesi tidak diregenerasi/dicabut sebelum commit password+audit. Setelah commit, regenerasi ID pelaku, perbarui autentikasi/stamp pada ID baru dan persistensikan; semua sesi lain akun terkait/ID lama membawa stamp lama dan ditolak oleh middleware, termasuk bila delete fisik row sessions gagal. Akun lain tidak terdampak. Jika regenerasi/persistensi pelaku gagal, jangan menyimpan stamp baru pada ID lama, jangan mengklaim rollback password yang sudah commit; paksa login ulang dan keluarkan error aman. Exception wajib tidak membawa previous/SQL bindings/parameter rahasia ke log/response. Reset/recovery F1-12 tetap login ulang.

Form Filament akan ditambahkan setelah persetujuan r1b pada dua Page keamanan yang ada, dengan otorisasi/validasi di action. Tidak menambah Profil Saya/dashboard/riwayat Kader atau UI manajemen akun yang ditunda K-08. Password/konfirmasi dibersihkan sebelum dehidrasi/response pada sukses dan gagal; tidak menjadi flash input, snapshot, notifikasi atau audit. Periksa kembali nama field bersarang pada konfigurasi exception flashing. Mode diputuskan DB, tidak menerima toggle forced dari klien.

Periksa pula middleware TrimStrings pada payload bersarang Livewire: pengecualian field password harus mempertahankan spasi bermakna pada current_password/password/password_confirmation sampai action menerima nilainya. Tes service saja tidak membuktikan transport HTTP mempertahankan byte input; verifikasi request Livewire dan form sebelum menyatakan aturan tanpa normalisasi terpenuhi.

## Tes yang sudah dijalankan sebelum implementasi

PasswordMutationCheckpointTest dibuat dengan Artisan; DatabaseTruncation, guard sebelum reset/cleanup memastikan testing/mysql/db_sikad_balai_testing, hanya koneksi mysql yang ditruncate. Helper membuat password sintetis acak, login memakai SessionGuard nyata dengan session driver database, menyimpan sesi dan membuktikan row sessions/user_id ada sebelum action dipanggil. Kredensial tidak dicetak; assertion hash/stamp/ID sesi/canary memakai boolean.

Run awal: php artisan test --compact tests/Feature/PasswordMutationCheckpointTest.php, exit 1, **26 failed/208 assertions**, 31.18s. Keluaran difilter FAILED/Tests/Duration/exception, exit $LASTEXITCODE dipertahankan. Semua kegagalan adalah assertion perilaku pada method callable yang belum diisi; tidak ada namespace/method/DB setup error. Jumlah assertions mencakup guard/fixture, bukan jumlah aturan bisnis yang lulus.

Rerun final sesudah penguatan audit, fixture positif dan Pint (exit 0/result passed): php artisan test --compact tests/Feature/PasswordMutationCheckpointTest.php tests/Feature/PasswordSecurityCheckpointTest.php menghasilkan **26 failed, 48 passed (489 assertions)**, exit 1, 44.82s. Seluruh 47 tes sesi/forced routing tetap lulus dan satu kontrol fixture sesi database lulus; 26 kegagalan hanya kontrak mutasi yang belum diisi. Rerun sebelumnya sesudah Pint juga 26 failed, 48 passed/489 assertions, 36.11s, sebelum penanda sawAuditFailure diperkuat. Keluaran final dibatasi Select-Object -Last 7 dengan exit $LASTEXITCODE. Tidak menjalankan suite penuh dengan klaim green setelah checkpoint red ini ditambahkan.

| Kelompok | Actual kerangka kosong | Expected implementasi yang diminta |
|---|---|---|
| Password lama kosong/salah, baru 11 karakter/non-string, konfirmasi mismatch; dua role | 10 kasus tidak ditolak | ValidationException sesuai field, password/forced/audit/sesi tetap |
| Forced memakai password sementara yang sama; dua role | 2 kasus tidak ditolak | ValidationException password; forced tetap true |
| Payload target akun lain + role/forced palsu; dua role | 2 kasus tidak ditolak | Tolak payload, tidak mengubah kedua akun |
| Guest, Admin/Kader nonaktif, flag Kader mati, ID principal dirty | 5 kasus tidak ditolak | AuthorizationException; tidak ada perubahan akun/audit/sesi |
| Audit sink failure; dua role | 2 kasus tidak mencoba audit atau melaporkan kegagalannya | Password/forced rollback, ID/stamp sesi tetap, exception aman tanpa canary/previous |
| Outer transaction Laravel/PDO | 2 kasus tidak ditolak | LogicException sebelum mutasi/efek sesi |
| Kontrol sukses dua role | 2 kasus tidak mengeksekusi perubahan/audit | Password baru hash, forced clear, audit aman, ID sesi berubah setelah commit |
| Lock probe dua koneksi MySQL | Callback updating belum dijalankan, observed=false | Koneksi kedua mengamati lock users sedang dipegang sebelum UPDATE |

Batas bukti: body kosong tidak melakukan audit, update atau lock. Tes audit gagal saat operasi wajib tidak pernah dicoba; ini belum membuktikan rollback aktual. Probe sudah menyiapkan PDO kedua dan innodb_lock_wait_timeout=1, tetapi belum mencapai callback sehingga belum membuktikan lock/race yang bekerja. Dua kontrol sukses awal berhenti pada password tidak berubah; kontrol diperkuat untuk memastikan callback audit berjalan dalam transaksi, pembaca PDO lain masih melihat hash lama dan ID sesi belum berubah saat audit akan ditulis. Ekspektasi ini akan diuji sampai benar-benar terjangkau setelah implementasi, tanpa melemahkan tes.

## Penyelesaian sesudah persetujuan r1b

1. Implementasikan action/validasi/otorisasi, koneksi penulis tetap, audit sinkron dan efek sesi sesudah commit, serta form/save Filament. Jalankan negatif di atas berulang sampai mencapai cabang validasi/transaksi/audit yang benar; stub tidak boleh tersisa atau terhubung sebagai sukses palsu.
2. Lengkapi tes sebelum isi perilaku yang bersangkutan: normal/forced dua role, input password dengan spasi bermakna, batas 11/12 tanpa komposisi, unknown key masing-masing, request Livewire ID/mode/state palsu, akun berubah setelah halaman terbuka, serta snapshot/response/notifikasi/log/flash tanpa canary plaintext/hash.
3. Database session store nyata dengan cookie jar/sesi independen: hanya pelaku mendapat ID baru, semua sesi lain akun terkait dan ID lama ditolak pada HTTP/Livewire, akun lain tetap aktif. Audit/validasi gagal tidak merevokasi, cleanup delete gagal tetap menolak sesi lama, regenerasi/persistensi gagal setelah commit memaksa login ulang tanpa klaim rollback.
4. Jalankan lock probe sampai callback benar-benar terjangkau, lalu dua proses MySQL bersinkronisasi untuk dua sesi yang mengubah password bersamaan. Tepat satu operasi dari stamp awal berhasil, pihak kedua ditolak setelah membaca ulang di bawah lock; tidak ada audit parsial. Tambahkan failpoint reconnect di model callback dan audit sink serta after-commit failure. Jangan menganggap sekadar dua koneksi dibuat sebagai bukti konkurensi selesai.
5. Pint, tes sempit, regresi r1/F1-02 sampai F1-06 dan suite penuh; review serta tutup semua temuan, commit/push green lalu verifikasi CI. Serahkan checkpoint akhir kode/tes/hasil aktual untuk persetujuan manusia sebelum F1-07 dicentang. Tidak melakukan provisioning/password operasional atau deployment.

File calon: isi app/Actions/ChangeOwnPassword.php, helper transaksi/sesi/exception akun bila diperlukan dalam app, dua Page password dan view, bootstrap/app.php untuk flash redaction bila diperlukan, tests/Feature/PasswordMutationCheckpointTest.php beserta tes HTTP/Livewire/session/concurrency dan fixture worker. Jika helper transaksi F1-06 digeneralisasi, lakukan regresi provisioning dan review jaminan PDO yang sama. Tidak mengubah tabel/skema/dependency.

## Checkpoint manusia

| Tahap | Reviewer/tanggal/revisi | Hasil | Bukti |
|---|---|---|---|
| Sesi/forced routing | Pengguna percakapan proyek / 13 November 2026 / r1 | Disetujui: "setuju" | Rancangan r1, tes negatif dan kode 5e2eeac |
| Sebelum mutasi password/audit/locking | Pengguna percakapan proyek / 13 November 2026 / r1b | Disetujui: "setuju rancangan r1b" | Kontrak, tes negatif, actual/expected dan batas pada dokumen ini; percakapan proyek |
| Sebelum Done F1-07 | Belum tersedia | Belum direview | Hasil akhir setelah seluruh implementasi/tes/temuan |

AGENTS.md: "Tanpa checkpoint terkait, jangan mulai implementasi kritis atau menandai tugas selesai; lanjutkan pekerjaan independen yang sudah diizinkan." R1b tidak menutup F1-08/F1-09/F1-10/F1-12, seluruh T-65, cakupan K-08 atau gerbang G0.

Review r1b dilakukan AI read-only tanpa menjalankan tes/DB. Tidak ada blocker rancangan baru. Temuan tes audit yang bisa menangkap error terlalu awal diperbaiki: listener injeksi kini menandai sawAuditFailure dan catch wajib membuktikannya sebelum assertion rollback/redaksi. Kontrol sukses juga wajib mencapai audit, melihat PDO transaksi aktif, kredensial lama dari pembaca terpisah dan ID sesi lama sebelum commit. Review AI bukan pengganti persetujuan manusia.

CI bagian sesi 5e2eeace86e686d133f56a9bd5ea3129dfbcb0ec: [run 43342081726](https://github.com/imda23/sikad_balai_batibati/actions/runs/43342081726) seluruh job success, diverifikasi melalui API. Bukti CI ini tidak mencakup kerangka/tes mutasi lokal yang masih red; jangan menggabungkan hasilnya sebagai satu suite green terkini.

## Rencana implementasi r1b dan ledger

For agentic workers: executing-plans secara inline pada branch tugas yang sama. Goal: menyelesaikan perilaku r1b dan menyiapkan checkpoint akhir F1-07. Spec: r1/r1b yang disetujui pengguna; PHP 8.5, Laravel 13.39.0, Filament 5.11.1, Livewire 4.4.8, PHPUnit 12.5.43. Global constraints: MySQL/testing sintetis saja, tanpa perubahan PRD/skema/dependency; final Done tetap perlu review manusia.

Architecture/files: ChangeOwnPassword::handle(array):void mengotorisasi/validasi dan menulis akun+audit pada alias PDO tetap. PinnedMySqlConnection berbagi mekanisme pin dengan InitialAdminConnection (adapter kompatibel). PasswordSession menangani stamp, regenerasi/persistensi/verifikasi dan cleanup pascacommit; PasswordChangeFailure hanya metadata mayHaveCommitted. Filament PasswordPage abstrak menjadi form/save bersama dua Page panel; bootstrap menjaga field bersarang dari trim/flash.

Review focus: silent failure handler write sesi, exception afterCommit, callback reconnect saat updating, principal stale/forged ID, bundle Livewire serta spasi/snapshot/flash rahasia. Tambahkan negatif sebelum mengisi perilaku terkait. Jangan memperbarui stamp sebelum commit atau menampilkan sukses pada commit/persistensi yang tidak pasti.

- [x] Task 1: action + audit + pin PDO, validasi minimal 12/konfirmasi/current password/unknown keys/forced reuse dan role/status/flag. Jalankan PasswordMutationCheckpointTest yang sudah red dan regresi provisioning setelah generalisasi pin.
- [x] Task 2: negatif multi-sesi DB, delete/destroy/write failure dan afterCommit; implementasikan PasswordSession dan verifikasi read-back sesi baru sebelum sukses. Uji HTTP/Livewire beberapa sesi lama serta akun lain.
- [x] Task 3: negatif transport/form/save/IDOR/state/reset rahasia; isi PasswordPage/dua view dan bootstrap. Service tetap otoritas domain; Page tidak menerima target/mode dari klien.
- [x] Task 4: dua proses MySQL dengan barrier, reconnect callback, audit failure dan edge cases sampai terjangkau; Pint, suite penuh, review independen, tutup temuan red-green; commit/push/CI dan bukti akhir untuk review manusia. Persetujuan hasil akhir tetap menunggu.

Ledger: melanjutkan workspace/branch yang sudah disepakati, tanpa worktree baru, reinstall dependency atau permintaan persetujuan rencana yang sama. Database session driver adalah konfigurasi proyek dan target tes mutasi; penulisan sesi akan diverifikasi melalui Store baru/read-back agar handler write=false tidak dianggap sukses. Kunci/HMAC autentikasi guard tetap berbeda konsep dari kunci audit NIK F1-10.

Ledger implementasi awal: action transaksi/validasi/audit serta pin PDO bersama menghasilkan 59 passed, 2 failed/742 assertions bersama regresi provisioning; hanya rotasi sesi yang masih kosong. Pin diekstrak menjadi PinnedMySqlConnection, InitialAdminConnection tetap adapter kompatibel. Tes password panjang tambahan mereproduksi bcrypt mengabaikan perubahan setelah byte ke-72: 1 failed/9 assertions, exit 1, 28.95s. Tes konfigurasi hash sebelum perbaikan 2 failed, 1 passed/6 assertions, exit 1, 4.95s; runtime menyediakan Argon2id.

Ruling hashing: pilih Argon2id native melalui konfigurasi Laravel untuk hash baru agar frasa sandi panjang tidak dipotong diam-diam, dengan verifikasi bcrypt lama selama migrasi. Tidak menambah paket, kolom atau kebijakan panjang maksimum baru; ini pilihan implementasi fasilitas Hash Laravel pada r1b. Driver/kompatibilitas dan suffix panjang diuji eksplisit; work factor produksi mengikuti default Argon Laravel, parameter ringan hanya pada PHPUnit/worker sintetis. Tambahkan prasyarat Argon2id pada pemeriksaan hosting F0-09/F8 tanpa menganggap hosting sudah dipilih atau diverifikasi.

Ledger service/sesi: tes handler write=false/throw dan destroy throw serta multi-session awal memiliki dua masalah setup (cookie JSON tidak dikirim, panel Kader belum diboot aktif). Diperbaiki withCredentials dan flag sebelum bootstrap; run valid sebelum isi session handoff 6 failed, 1 passed/71 assertions, exit 1, 23.79s. Sesudah session rotation/persist-read-back serta Argon config: 38 passed/481 assertions, exit 0, 48.62s. Form availability sebelum diisi: 2 failed/20 assertions, exit 1, 45.04s. Rerun UI sempat memilih Topbar (14 errors/4 passed), selector diperbaiki memilih Page root data; run valid 18 passed/270 assertions, exit 0, 70.85s. Error setup tidak dihitung sebagai red fitur.

Konkurensi dua proses Admin/Kader dengan barrier dan performance_schema.data_lock_waits: 2 passed/44 assertions, exit 0, 27.20s. Mutation-check kekuatan tes menonaktifkan lockForUpdate hanya sementara: tes Admin gagal 1 failed/11 assertions karena tidak ada lock wait, exit 1, 41.47s; source asli dipulihkan dalam finally (verified true). Tidak memakai mutan tersebut sebagai implementasi atau mengubah data operasional.

Review kode independen menemukan Important pada rehash_on_login default Laravel: login bcrypt yang sudah tervalidasi dapat tertahan sebelum rehash, kemudian menimpa hash baru dari perubahan password di sesi lain tanpa audit. Direproduksi dua proses/event Validated: 1 failed/13 assertions, exit 1, 21.31s; password baru hilang setelah login dilanjutkan. Auto-rehash login dinonaktifkan; kompatibilitas verifikasi bcrypt tetap ada dan migrasi hash hanya melalui action perubahan password yang dikunci/diaudit. Login yang sempat memvalidasi kredensial lama tetap membawa stamp lama sehingga tidak boleh mengakses fitur setelah password berubah. Hasil green dicatat sesudah rerun; temuan wajib ditutup sebelum checkpoint akhir.

Penutupan: race login 1 passed/18 assertions, exit 0, 25.42s; reviewer mengonfirmasi finding tertutup. Silent model veto juga direproduksi (password 2 failed/16; provisioning 1 failed, 1 passed/18), lalu guard hasil save/exists/key menghasilkan 4 passed/46 assertions. Perubahan provisioning hanya menguatkan invariant audit atomik F1-06 yang sudah disetujui; tidak menambah jalur akun. Tes individual protected fields/stale forced state 9 passed/110 assertions. Setelah Pint terakhir result passed/exit 0, suite penuh **505 passed/3542 assertions**, exit 0, 194.85s. [Hasil akhir dan batas](F1-07-final-review.md) disiapkan untuk checkpoint manusia; bukti CI lengkap menyusul sesudah push.

CI implementasi lengkap a8241a0: [run 43376864915](https://github.com/imda23/sikad_balai_batibati/actions/runs/43376864915) seluruh job success, diverifikasi melalui API. Artefak kode/tes/hasil/penutupan temuan siap untuk checkpoint akhir manusia; F1-07 tetap belum dicentang. Pembaruan bukti CI hanya dokumentasi, bukan pengujian ulang lokal.


Penutupan 13 November 2026: pengguna menyatakan "Saya setujui hasil akhir F1-07". Checkpoint akhir manusia terpenuhi; F1-07 dicentang. Status menunggu/belum Done dalam ledger sebelumnya merupakan riwayat. [Hasil akhir, temuan tertutup dan batas](F1-07-final-review.md). Pencatatan hanya dokumentasi, tanpa pengujian ulang aplikasi, akun operasional, merge atau deployment.
