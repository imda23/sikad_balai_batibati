# F1-08 - Hasil aktual untuk checkpoint akhir manusia

Tanggal: 13 November 2026. Branch: fase/F1-08-username-login.
Status: checkpoint akhir disetujui pengguna pada 13 November 2026 melalui "ya setuju" sebagai jawaban atas persetujuan hasil akhir F1-08. F1-08 selesai dan dicentang; batas hasil tetap berlaku.

## Persetujuan dan cakupan

Pengguna menyetujui [rancangan r1 dan bukti negatif](F1-08-login-security-checkpoint.md) melalui "Saya setujui rancangan r1 F1-08". Acuan FR-08/US-18, F1-08, T-19/T-54 serta AGENTS.md/security/architecture. Persetujuan rancangan terpisah dari checkpoint akhir hasil aktual.

## Hasil implementasi

- app/Filament/Login.php menjadi halaman login native Filament yang sama pada kedua panel. Form username/password, normalisasi/validator Username bersama, password tidak ditrim, pesan gagal generik pada data.username. Email, role/ID, remember dan argumen palsu bukan alternatif kredensial; input tipe/format/panjang invalid ditolak. Password dibersihkan pada respons sukses/gagal maupun update-only snapshot. Tidak ada registrasi/reset via email.
- Guard web memakai driver session-only dan SessionOnlyGuard turunan SessionGuard. Memaksa remember=false pada login, tidak membaca recaller cookie, dan logout menghapus token legacy tanpa menerbitkan pengganti. Native session identity, HMAC stamp, event dispatcher, cookie jar, request rebinding dan timebox tetap dikonfigurasi sesuai AuthManager terpasang. Auto-rehash login tetap mati sesuai F1-07.
- Setelah parent authenticate berhasil, guard save dan read-back melalui Store clone membuktikan identity/HMAC stamp/baseline tersimpan. write=false/throw tidak mengembalikan sukses; autentikasi diakhiri, pesan tetap generik. NullSessionHandler hanya mencegah penyimpanan ulang pada sisa request gagal, bukan driver normal atau fallback untuk meneruskan akses.
- EnsureActiveSession persistent mendahului Authenticate lewat prioritas Laravel eksplisit. Menggunakan fresh User pada write PDO, baseline timestamp server integer valid, penolakan >=1800 detik serta baseline hilang/invalid/masa depan. Aktivitas sah memperbarui sesi terkait; payload klien tidak memasok waktu. Config lifetime tetap 30 menit, .env.example diselaraskan; override lama SESSION_LIFETIME tidak memperpanjang kebijakan.
- Akun nonaktif teramati mendapat 403 pertama dan seluruh payload sesi user_id terkait dikosongkan sebelum physical delete. Penghapusan gagal tidak menghidupkan payload lama; akun lain tidak tersentuh. Kegagalan pengosongan DB sendiri ditolak 503 dan sesi request diakhiri. Logout tetap memakai controller Filament dan menolak replay HTTP/Livewire. Middleware password/forced route F1-07 tetap berlaku setelah pemeriksaan sesi.

Fixture actingAs dan sesi manual lama kini memasok baseline sebagaimana guard login asli; tes stamp invalid tetap mencapai pemeriksaan password. Assertion driver diperbarui session-only dengan instanceof SessionGuard; tidak menghapus assertion role/ownership/password/audit. Tidak membuat model/kolom/dependency baru atau mengubah PRD/schema_database.

## Bukti pengujian aktual

| Perintah/tahap | Hasil |
|---|---|
| Checkpoint sebelum implementasi bersama regresi panel | 30 failed, 50 passed/604 assertions, exit 1, 76.32s |
| Negatif direct remember dan snapshot update-only | 3 failed/28 assertions, exit 1, 14.43s |
| Filter login/remember/generic sesudah Page/guard | 27 passed/289 assertions, exit 0, 107.09s |
| Negatif baseline invalid setelah fixture memakai session ID yang benar | 5 failed/45 assertions, exit 1, 15.15s |
| Checkpoint sesudah middleware awal | 4 failed, 42 passed/478 assertions, exit 1, 65.65s; urutan middleware belum tepat |
| Filter inactive sesudah priority fix | 6 passed/66 assertions, exit 0, 32.58s |
| Negatif persistence login write=false/throw | 2 failed/18 assertions, exit 1, 14.32s |
| LoginSecurityCheckpointTest + PanelAccessCheckpointTest + PanelFoundationTest + PasswordSecurityCheckpointTest + PasswordPageTest + PasswordMutationCheckpointTest | 218 passed/2130 assertions, exit 0, 155.05s |
| Tambahan expired forced form dan flag berubah | 4 passed/49 assertions, exit 0, 20.84s |
| Reproduksi token legacy pada native logout sebelum fix | 1 failed/10 assertions, exit 1, 15.63s |
| Regresi token legacy setelah fix | 1 passed/11 assertions, exit 0, 14.92s |
| php vendor/laravel/pint/builds/pint --dirty --format agent terakhir | result passed, exit 0 |
| Suite penuh setelah fix logout, sebelum tambahan boundary/cookie | 566 passed/4198 assertions, exit 0, 227.79s |
| Login boundary 3/30, awalan 30 + suffix, cookie raw/HMAC | 10 passed/100 assertions, exit 0, 21.15s |
| php artisan test --compact --no-ansi sesudah Pint terakhir dan seluruh tambahan | **574 passed (4282 assertions)**, exit 0, 260.45s |

Perintah tes memakai `php artisan test --compact --no-ansi` dengan path/filter sesuai tabel. PowerShell menyaring ringkasan/failure dan mempertahankan exit runner. DatabaseTruncation memakai guard environment testing/driver mysql/DB tepat db_sikad_balai_testing sebelum truncate/cleanup. Fixture hanya sintetis; cookie/session manager dan guard direset antar-request untuk benar-benar membaca sesi database. Waktu dikendalikan freezeTime/travel/travelBack. Tidak menulis rahasia atau ID sesi pada artefak ini.

Setup timestamp awal sempat memakai Store baru tanpa ID lama; lima false positive tidak dipakai sebagai bukti keberhasilan. Sesudah setId dan assertion identitas dari payload, semua lima tes gagal benar sebelum isi middleware. Kesalahan BOM/endpoint/header pada checkpoint awal juga dipisahkan dari red perilaku.

## Review dan penutupan temuan

Review read-only independen menemukan Important native logout merotasi token remember legacy. Reproduksi dan hasil red-green tercatat di atas; cycleRememberToken kini menghapus token melalui provider. Reviewer mengonfirmasi finding tertutup, tanpa Critical/Important tambahan pada pemeriksaan urutan middleware, revokasi, idle, secret clearing dan persistence. Reviewer tidak menjalankan tes/DB atau mengedit file. Review AI tidak menggantikan persetujuan akhir manusia.

## Batas bukti dan pekerjaan berikutnya

rateLimit(5) bawaan Filament tetap berjalan; dua penghitung/jendela/cooldown K-01, reset identitas/IP dan audit login masih F1-09/F1-10. Tidak mengklaim K-01 selesai. Reset/pemulihan operasional serta service status akun F6-05/F1-12 belum dibuat: service tersebut wajib mengikat status/audit/revokasi, termasuk nonaktif lalu aktif tanpa request di antaranya. Observasi request pada F1-08 tidak mendeteksi histori transisi DB yang sudah berlalu. Saat DB tidak dapat ditulis, request gagal tertutup; jangan mengklaim seluruh sesi sudah durable revoked. Fitur pribadi Kader tetap urutan K-08.

Sesi lama sebelum guard/baseline baru membutuhkan login ulang; tidak diadopsi otomatis. Tidak menjalankan migration development/staging/produksi, akun operasional, data nyata, browser/UAT manual, deployment atau benchmark/SLA. Dukungan Argon2id/HTTPS dan cookie secure pada hosting tetap F0-09/F8. G0 tetap terbuka. Tidak mengubah biaya hashing atau mekanisme audit atomik password F1-07.

## Checkpoint akhir manusia

| Reviewer | Tanggal/revisi | Hasil | Bukti |
|---|---|---|---|
| Pengguna percakapan proyek | 13 November 2026 / implementasi 2e4372b, bukti 459d5eb | Disetujui melalui "ya setuju" atas pertanyaan persetujuan hasil akhir F1-08 | Dokumen ini, rancangan r1, draft PR, bukti CI dan persetujuan eksplisit dalam percakapan proyek |

Checkpoint akhir manusia sesuai AGENTS.md telah terpenuhi, terpisah dari persetujuan rancangan r1. Checkbox F1-08 dicentang berdasarkan hasil aktual dan persetujuan akhir pengguna. Penutupan hanya dokumentasi, tanpa tes ulang aplikasi, perubahan kode, merge/deploy atau akun operasional.

## Bukti CI dan draft PR

Implementasi commit **2e4372b371a3583d36122e488ab0b337476cebb4** berhasil di-push ke fase/F1-08-username-login. [Run 43386753288](https://github.com/imda23/sikad_balai_batibati/actions/runs/43386753288) completed/success untuk SHA tersebut, diverifikasi melalui GitHub API. Job PHP formatting, Composer audit dan PHPUnit and assets seluruhnya completed/success, termasuk build aset pada CI. Tidak mengklaim build lokal yang tidak dijalankan.

[Draft PR #1](https://github.com/imda23/sikad_balai_batibati/pull/1) tersedia, base fase/F1-07-password-security agar diff hanya mencakup F1-08. Review akhir manusia disetujui 13 November 2026; PR tetap draft dan belum digabung; tidak merge/deploy atau memprovisikan akun. Pembaruan bukti CI sesudah commit implementasi hanya dokumentasi, tanpa perubahan kode atau pengujian ulang aplikasi.
