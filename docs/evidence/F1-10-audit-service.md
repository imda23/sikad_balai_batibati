# F1-10 — Rancangan, rencana dan bukti audit service

Tanggal mulai: 14 November 2026. Branch: fase/F1-10-audit-service.
Dasar eksekusi: pengguna meminta satu task selesai tanpa review/persetujuan manusia tambahan; instruksi ini mengesampingkan gerbang lama, bukan izin data nyata atau penutupan G0. PRD/schema_database tidak diubah; delegasi dicatat pada AGENTS.md dan CHANGELOG.

## Kebutuhan dan rancangan

FR-10, schema §4.14, T-35/T-38/T-57/T-59 dan F1-10: audit actor snapshot/entitas/alasan/before-after disaring, NIK 6 awal+4 akhir+HMAC+versi, telepon maksimal4 digit akhir (kurang4 semuanya disamarkan), alamat placeholder, perubahan dihitung sebelum masking. Kunci audit rahasia terpisah APP_KEY/backup, tanpa fallback; hilang/invalid menolak operasi yang membutuhkan HMAC.

Gunakan AuditRedactor bersama, AuditService sinkron dalam transaksi/koneksi domain, dan boundary final getAttributesForInsert AuditLog (sesudah event creating, dibungkus performInsert) agar saveQuietly tetap disaring. Unknown metadata dibuang, secret fields tidak disimpan; alasan/teks disaring dengan nilai sensitif dari snapshot dan konteks subject serta pola NIK/telepon/alamat/secret. Payload NIK terstruktur dari klien tidak dipercaya sebagai HMAC sah. Log processor Monolog3 menyaring context/message/exception tanpa membuang data mentah ke pelacak error.

AuditService menyelesaikan aktor dari autentikasi yang cocok dengan User pelaku, atau aktor sistem console yang dikenal untuk bootstrap; perlu integrasi khusus pada task impor. Actor snapshot berasal DB terkini, bukan state klien. Entitas/ID berasal Model subject. Service menolak write di luar transaksi, memastikan save/audit tidak diveto diam-diam, dan tidak mengantrekan audit wajib. Hubungkan ProvisionInitialAdmin dan ChangeOwnPassword yang sudah memakai transaksi PDO terpin; fitur modul masa depan wajib memakai service ini.

Model instance sudah menolak update/delete. Tambahkan migration baru dengan trigger BEFORE UPDATE/DELETE yang menolak mutasi raw/upsert/replace; jangan mengubah migration lama. Probe runtime sintetis sementara hanya pada db_sikad_balai_testing membuktikan INSERT/SELECT diizinkan dan UPDATE/DELETE/TRUNCATE/DDL tidak diizinkan. Probe dibersihkan finally, password acak tidak dicetak/disimpan. Akun aplikasi operasional/hosting belum diprovisikan; kemampuan target tetap F0-09/F8, bukan klaim lulus produksi. DBA berwenang penuh bukan ancaman yang diklaim dicegah.

Kunci audit ditentukan lewat konfigurasi rahasia audit.hmac_key (base64: 32 byte) dan audit.key_version non-rahasia. Contoh env kosong saja; testing memakai kunci acak sementara, bukan kunci operasional. Tidak ada fallback, penyimpanan kunci di audit, pengubahan histori ketika rotasi atau generator yang mencetak kunci pada percakapan/log. Pemisahan kunci backup diverifikasi lagi saat mekanisme backup dipilih F8.

Versi: Laravel13.39.0, Filament5.11.1, PHPUnit12.5.43, Pint1.32.1, Monolog3.12.1 diverifikasi composer. Boost schema default belum mempunyai audit_logs (development belum dimigrasi); skema diperiksa pada migration existing dan schema_database; tes memverifikasi struktur MySQL testing dengan guard sebelum mutation. Boost search-docs dan source installed dipakai untuk API.

## Rencana implementasi inline

Constraints: hanya data sintetis; tanpa dependency/PRD/schema baru; tanpa Resource UI F1-14, operasi akun atau deployment. Gunakan struktur app/tests/docs yang ada dan Artisan untuk class/test/migration. Review teknis agen tidak disebut review manusia; hasil akhir task ditentukan bukti tes sesuai delegasi pengguna.

- [x] Task 1: negatif redaksi/model/log/kunci dan SQL mutation dahulu; buktikan red. Isi AuditFailure/Redactor/config dan boundary insert; tambah Monolog processor. Uji NULL/whitespace/omission, same-mask changed, versi/APP_KEY independen, secret/nested/forged-HMAC/reason/log.
- [x] Task 2: negatif service/transaksi/actor/silent veto/rollback, integrasikan kedua aksi akun yang ada; pertahankan test HTTP/Livewire/konkurensi/afterCommit/reconnect sebelumnya. Tidak mengendurkan test atau membuat domain mutasi baru.
- [x] Task 3: trigger migration, raw SQL/bulk/quiet mutation dan runtime least-privilege probe nyata, cleanup dan rollback migration; dokumen deployment/retensi kunci/backup. Pint, suite MySQL penuh, review independen/read-only, tutup temuan red-green, commit/push/CI dan PR kecil. Centang hanya setelah bukti tersedia, tanpa gerbang persetujuan manusia baru.

## Ledger dan hasil aktual

Diisi dengan perintah/hasil yang benar-benar dijalankan. Hosting target/G0 tetap terbuka; tidak ada data nyata, akun operasional atau klaim kepatuhan produksi.


### Bukti red-green dan review teknis

- Negatif awal: `php artisan test --compact --no-ansi tests/Feature/AuditRedactionTest.php tests/Feature/AuditProtectionTest.php` -> **21 failed (148 assertions)**, exit 1, 77.11s. Gagal pada redaksi/HMAC/log dan SQL mutation yang belum diterapkan, bukan kegagalan setup MySQL.
- Service sebelum implementasi (stub tanpa pencatatan): `php artisan test --compact --no-ansi tests/Feature/AuditServiceTest.php` -> **6 failed (41 assertions)**, exit 2, 28.00s; assertion transaksi/veto/key/actor gagal dan jalur sukses tidak mengembalikan audit. Fixture aktor kemudian diperjelas aktif agar veto/key benar-benar mencapai insert; tidak melemahkan assertion.
- Integrasi akun: `php artisan test --compact --no-ansi tests/Feature/AuditServiceTest.php tests/Feature/InitialAdminProvisioningCheckpointTest.php tests/Feature/PasswordMutationCheckpointTest.php` -> **91 passed (1098 assertions)**, exit 0, 134.33s. Ini regresi antara, bukan bukti versi akhir.
- Celah event model/log dibuktikan dahulu: filter `creating_listener|log_event` -> **2 failed (15 assertions)**, exit 1, 20.94s. Boundary insert dipindahkan sesudah event creating; event log disaring sebelum diteruskan ke dispatcher global. Paket tiga file audit berikutnya -> **30 passed (292 assertions)**, exit 0, 37.70s, termasuk probe runtime SELECT/INSERT berhasil dan enam percobaan mutasi/DDL ditolak; akun probe dihapus finally.
- Review teknis read-only `/root/review_f110` menemukan dua masalah Important: map sensitif hilang saat rekursi log dan emergency logger melewati tap channel. Tes negatif `nested_log|emergency_fallback` -> **2 failed (15 assertions)**, exit 1, 43.08s. Perbaikan shared map + AuditLogManager + dispatcher delegation; filter `nested_log|emergency_fallback|log_event` -> **3 passed (26 assertions)**, exit 0, 16.96s.
- Review ulang read-only: kedua temuan teratasi, tidak ada temuan Critical/Important baru. Ini review AI teknis, bukan persetujuan manusia/instansi. Pengguna sudah mendelegasikan alur tanpa gerbang manusia mulai F1-10.

Tidak ada Resource audit/future CRUD/purge yang dibuat. T-57/T-59 modul yang belum dibangun tetap diuji saat modul terkait tersedia; F1-10 menyediakan boundary bersama dan integrasi alur akun yang ada. Runbook custody/rotasi/retensi dan grant target tersedia di deployment_guide/backup_recovery; operasi target belum dijalankan.

- Service lintas domain/aktor: `php artisan test --compact --no-ansi tests/Feature/AuditServiceTest.php` -> **11 passed (113 assertions)**, exit 0, 72.02s. Kontak sintetis Kader/PLKB/ketua kelompok tetap utuh pada domain; audit tersamar dan changed true meski hasil mask sama. Aktor palsu/inaktif/guest ditolak, snapshot memakai username DB terkini.
- Suite penuh antara setelah formatter: `php artisan test --compact --no-ansi` -> **651 passed (5923 assertions)**, exit 0, 474.47s. Ini sebelum tambahan tes batas akhir berikut, bukan bukti versi akhir.
- Tambahan batas: filter `actor_snapshot|log_extra|removed_subject|client_supplied` -> **3 failed, 1 passed (28 assertions)**, exit 1, 14.23s. NIK pada snapshot aktor disamarkan tanpa mengubah ID entitas, map log context/extra disatukan, snapshot penghapusan menandai before berubah. Tes forged-HMAC sudah menolak payload array. Sesudah perbaikan, AuditRedactionTest + AuditProtectionTest -> **31 passed (299 assertions)**, exit 0, 102.81s; termasuk reverse/reinstall migration pada DB testing dengan pemulihan trigger finally.

- Review metadata final: event creating tidak boleh menyisipkan teks bebas/secret pada aksi, nama entitas, ID atau actor. Filter `final_insert_rejects` -> **4 failed (28 assertions)**, exit 1, 48.04s; sesudah validasi identifier tepat sebelum SQL -> **4 passed (28 assertions)**, exit 0, 39.28s. ID entitas tetap opaque, tidak dimasker sebagai telepon/NIK hanya berdasarkan panjangnya. Review kompatibilitas prefix username sah ditindaklanjuti dengan tes tersendiri.

- Kompatibilitas actor: `valid_username_prefixes` -> **1 failed (6 assertions)**, exit 2, 14.60s pada validasi terlalu ketat; pattern diselaraskan dengan Username::rules, ditambah namespace sistem eksplisit. Filter `valid_username_prefixes|final_insert_rejects` -> **5 passed (37 assertions)**, exit 0, 48.95s. Review read-only terakhir menyatakan seluruh temuan tertutup, tanpa Important/Critical tersisa.
- Formatter akhir: `php vendor/bin/pint --dirty --format agent` -> result fixed, exit 0. Tidak ada perubahan PHP berikutnya sebelum suite penuh akhir.

- Suite penuh setelah seluruh perbaikan review/formatter: `php artisan test --compact --no-ansi` -> **661 passed (6000 assertions)**, exit 0, 504.28s. Selanjutnya satu pemeriksaan unit normalisasi menambahkan kasus string nol ber-spasi; bukan perubahan aturan/domain baru.
- `php artisan test --compact --no-ansi tests/Unit/AuditRedactorValueTest.php` -> **1 failed (1 assertions)**, exit 1, 3.91s: Elvis operator mengubah hasil trim `0` menjadi NULL. Normalisasi diganti pemeriksaan eksplisit empty string, mempertahankan zero/false dan menolak UTF-8 invalid tanpa exception mentah. Paket unit/redaction dijalankan sesudahnya; suite CI akan memverifikasi seluruh versi akhir termasuk tambahan tes ini.

- Paket sesudah perbaikan zero: `php artisan test --compact --no-ansi tests/Unit/AuditRedactorValueTest.php tests/Feature/AuditRedactionTest.php` -> **31 passed (277 assertions)**, exit 0, 21.98s. Perubahan terakhir hanya normalisasi nilai; seluruh suite versi akhir diverifikasi lagi pada CI, tanpa mengklaim suite lokal 661 sudah memuat tes unit tambahan.

- Formatter sesudah tambahan unit: `php vendor/bin/pint --dirty --format agent` -> fixed, exit 0 (AuditRedactor dan unit hanya line ending/style). Rerun unit sesudah formatter: `php artisan test --compact --no-ansi tests/Unit/AuditRedactorValueTest.php` -> **1 passed (5 assertions)**, exit 0, 2.51s. Tidak ada perubahan PHP setelah ini sebelum commit implementasi.


### CI dan pembaruan keamanan framework

Commit implementasi `ced0cc980894a010e2796e3c47a516bd914f2ba4`, [CI 43552300194](https://github.com/imda23/sikad_balai_batibati/actions/runs/43552300194): PHP formatting success; PHPUnit and assets success (**662 passed/6005 assertions**, 59.49s); Composer audit failure. Jadi run keseluruhan belum hijau walaupun pengujian aplikasi lulus. [Draft PR #3](https://github.com/imda23/sikad_balai_batibati/pull/3) memakai base fase/F1-09-login-throttle.

Penyebab audit: PKSA-yxbx-3c9s-cjt9 / GHSA-63hm-g96r-2m2q, Laravel Task Output Injection - Concurrency Process, low severity; Laravel 13.39.0 termasuk rentang terdampak dan versi perbaikan 13.40.0 menurut [advisori resmi](https://github.com/laravel/framework/security/advisories/GHSA-63hm-g96r-2m2q). Pencarian app/routes/tests tidak menemukan penggunaan Concurrency::run; ini tidak dijadikan alasan melewati/mematikan audit CI.

Sesuai delegasi pengguna untuk menuntaskan task tanpa persetujuan tambahan, pembaruan keamanan terkecil pada framework existing dalam constraint ^13.0 diterapkan sebagai perbaikan penutupan CI; bukan penambahan paket/major/dependency constraint baru. Dry-run `composer update laravel/framework:13.40.0 --with-dependencies --minimal-changes --dry-run --no-scripts --no-interaction --no-progress` -> 0 installs, 1 update, 0 removals, exit 0. Diff lock hanya enam baris metadata versi/ref/waktu framework; composer.json tetap. Review read-only API logging/model/pinned connection pada source 13.40 tidak menemukan inkompatibilitas konkret.

Percobaan update aktual menulis lock 13.40 namun exit 1 saat penghapusan file temp terkunci Windows (Gate.php dalam vendor/composer). Instalasi diulang dari lock menggunakan `composer install --prefer-dist --no-scripts --no-interaction --no-progress`; tidak mematikan antivirus atau menghapus vendor secara rekursif. Hasil instalasi/tes/audit dan CI berikutnya dicatat setelah selesai, bukan diasumsikan sukses.

- Pemulihan Windows: setelah percobaan dist/update/source-update/sinkronisasi filesystem tetap gagal pada file yang berbeda, direktori paket parsial dipindah secara native ke dua direktori recovery khusus di bawah vendor/laravel. Source/destination absolut diverifikasi tetap di workspace sebelum Move-Item. Fresh `composer install --prefer-source --no-scripts --no-interaction --no-progress` kemudian melakukan sync/clone source resmi ref 1449bf2410 dan mencapai optimized autoload. Tidak menonaktifkan antivirus, tidak menghapus seluruh vendor dan tidak menjalankan migration/scripts.
- `composer audit --locked --no-interaction --format=json` pada lock 13.40 -> advisories [], abandoned [], filter [], cooldown [], exit 0; `composer validate --no-check-publish --no-interaction` -> valid, exit 0. composer.json/constraint tetap; hanya Laravel framework yang diperbarui.

- Fresh source install selesai **exit 0**; `php artisan --version` -> Laravel Framework 13.40.0 dan `composer show laravel/framework --no-ansi` -> v13.40.0. Runtime CLI teramati PHP 8.5.11 (tetap major PHP 8.5). Direktori recovery hanya sementara dan dibersihkan setelah verifikasi.
- Commit keamanan `423e69db33c88fe7fb9c31226c10fec403e04d29`: [CI push 43555871985](https://github.com/imda23/sikad_balai_batibati/actions/runs/43555871985) dan [CI PR 43555876733](https://github.com/imda23/sikad_balai_batibati/actions/runs/43555876733) **completed/success**, diverifikasi API pada SHA yang tepat. Ketiga job (PHP formatting, Composer audit, PHPUnit and assets) success pada kedua run.
- Log job PHPUnit 132328472927 mengonfirmasi download/install Laravel 13.40.0 dan `php artisan test --compact` -> **662 passed (6005 assertions)**, **72.81s**, exit 0. MySQL nyata CI, assets build dan audit dependensi ikut lulus; ini bukti versi akhir setelah perbaikan normalisasi dan update framework, bukan reuse suite 661 versi sebelumnya.


### Penutupan F1-10 - 14 November 2026

Regresi lokal setelah Laravel 13.40 benar-benar terpasang:

`php artisan test --compact --no-ansi tests/Feature/AuditServiceTest.php tests/Feature/AuditProtectionTest.php tests/Feature/AuditRedactionTest.php tests/Feature/InitialAdminProvisioningCheckpointTest.php tests/Feature/PasswordMutationCheckpointTest.php tests/Feature/LoginThrottleCheckpointTest.php tests/Feature/LoginThrottleStateTest.php tests/Feature/LoginThrottleConcurrencyTest.php tests/Unit/AuditRedactorValueTest.php`

Hasil: **173 passed (2770 assertions)**, exit 0, **261.23s**. Audit/SQL/probe runtime, provisioning, password, throttle dan konkurensi tetap lulus pada MySQL lokal; suite penuh CI versi sama **662 passed/6005 assertions**, exit 0.

Enam direktori recovery/temp khusus F1-10 berhasil dihapus melalui native PowerShell (exit 0) sesudah target absolut diverifikasi tetap di workspace, bukan paket aktif dan bukan reparse point. Paket aktif/DB/app source tidak ikut dihapus; cache Git Composer standar dipertahankan. Tidak ada env/credential/data nyata/backup operasional yang dibuat atau di-commit.

Seluruh temuan teknis terselesaikan, formatter/audit/build/tests dan CI commit 423e69d lulus; F1-10 ditutup dan checkbox dicentang berdasarkan bukti serta delegasi pengguna, tanpa meminta persetujuan manusia baru. PR #3 tetap terpisah dari merge/deployment. Integrasi audit modul masa depan, UI F1-14/monitoring F1-15, grant/custody/restore target serta G0 tetap task/gerbang terkait, bukan klaim sudah lulus produksi. Pembaruan penutupan berikut hanya dokumentasi; tidak mengulang pengujian aplikasi untuk perubahan dokumen saja.
