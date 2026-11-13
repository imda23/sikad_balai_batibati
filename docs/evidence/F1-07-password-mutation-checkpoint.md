# F1-07 - Checkpoint r1b mutasi password, audit dan locking

Tanggal: 13 November 2026. Branch: fase/F1-07-password-security.
Status: menunggu checkpoint manusia sebelum implementasi mutasi. Bagian sesi/forced routing r1 sudah diimplementasikan pada 5e2eeac; F1-07 belum Done.

## Dasar persetujuan dan batas pekerjaan

Pengguna menyetujui [r1](F1-07-password-security-checkpoint.md), termasuk usulan menolak reuse password sementara ketika forced. R1 secara eksplisit membatasi implementasi pertama pada pengamanan sesi/forced routing; tes negatif mutasi/audit/locking dan checkpoint manusia berikutnya wajib mendahului isi perilaku tersebut. R1b ini melengkapi checkpoint itu, tanpa mengubah PRD/schema_database, dependency, scope K-08 atau G0.

Bagian r1 menghasilkan 47 passed/271 assertions pada tes khusus; setelah Pint suite penuh 427 passed/2485 assertions, exit 0, 128.97s. Middleware memastikan stamp HMAC guard cocok dengan password DB terkini pada HTTP/Livewire; forced hanya boleh route password/logout. Dua Page masih baca-saja, tidak ada form/save. Tidak membuat akun operasional.

## Kontrak yang direview

Action app/Actions/ChangeOwnPassword.php dibuat melalui Artisan dan hanya memiliki handle(#[SensitiveParameter] array $input): void dengan body kosong. Kerangka ini sengaja belum memvalidasi, menyimpan, mengunci, mengaudit atau memperbarui sesi; tidak dipanggil Page, route, command atau listener mana pun. Tidak menghasilkan respons sukses. Tujuannya agar tes mencapai kontrak callable dan gagal pada perilaku yang belum tersedia, bukan class/method hilang atau error setup. Kerangka disimpan lokal bersama tes checkpoint; tidak menjadi bagian commit implementasi green 5e2eeac.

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
| Sebelum mutasi password/audit/locking | Belum tersedia / r1b | Menunggu persetujuan | Kontrak, tes negatif, actual/expected dan batas pada dokumen ini |
| Sebelum Done F1-07 | Belum tersedia | Belum direview | Hasil akhir setelah seluruh implementasi/tes/temuan |

AGENTS.md: "Tanpa checkpoint terkait, jangan mulai implementasi kritis atau menandai tugas selesai; lanjutkan pekerjaan independen yang sudah diizinkan." R1b tidak menutup F1-08/F1-09/F1-10/F1-12, seluruh T-65, cakupan K-08 atau gerbang G0.

Review r1b dilakukan AI read-only tanpa menjalankan tes/DB. Tidak ada blocker rancangan baru. Temuan tes audit yang bisa menangkap error terlalu awal diperbaiki: listener injeksi kini menandai sawAuditFailure dan catch wajib membuktikannya sebelum assertion rollback/redaksi. Kontrol sukses juga wajib mencapai audit, melihat PDO transaksi aktif, kredensial lama dari pembaca terpisah dan ID sesi lama sebelum commit. Review AI bukan pengganti persetujuan manusia.

CI bagian sesi 5e2eeace86e686d133f56a9bd5ea3129dfbcb0ec: [run 43342081726](https://github.com/imda23/sikad_balai_batibati/actions/runs/43342081726) seluruh job success, diverifikasi melalui API. Bukti CI ini tidak mencakup kerangka/tes mutasi lokal yang masih red; jangan menggabungkan hasilnya sebagai satu suite green terkini.
