# Deployment Guide — Managed Hosting

**Versi:** 0.8 | **Status:** prosedur rencana; perintah aktual harus diuji sesuai provider, versi PHP dan izin shell. Hosting/domain dikuasai instansi, developer membantu deployment awal. Laragon hanya untuk development lokal Windows.

## Prasyarat

**Audit database wajib (FR-10):** hosting harus mendukung pembatasan runtime INSERT/SELECT pada audit_logs tanpa UPDATE/DELETE/DDL/kemampuan menonaktifkan pengaman, atau trigger setara yang terbukti menolak perubahan oleh runtime. Pisahkan kredensial migration/restore/pemeliharaan dari aplikasi. Verifikasi sejak F0-09/F1 dan ulangi pada target F8 melalui T-38; bila tidak mendukung, catat blocker untuk keputusan tanpa fallback model-only diam-diam. Retensi minimal dua tahun/prosedur pemeliharaan tetap berlaku; tidak ada fitur hapus audit pada UI.

**Staging F7 (keputusan pengguna 3 November 2026):** sebelum benchmark, jalankan F7-11 untuk staging terpisah pada hosting target. Pisahkan aplikasi, database, kredensial dan storage dari produksi; hanya fixture sintetis K-05. Verifikasi isolasi, HTTPS, login/panel/Livewire, catat runtime/resource/perbedaan konfigurasi. Hosting belum tersedia memblokir benchmark staging; hasil lokal tidak menggantikannya. F8 tetap menyiapkan dan memverifikasi produksi; G0 tetap wajib sebelum data nyata.

1. Instansi menyediakan akun managed hosting, domain, akses berizin dan penanggung jawab perpanjangan/billing (tercatat dalam berita acara, PRD §16.1).
2. **Konfirmasi paket hosting dilakukan di F0 (F0-09)**: PHP sesuai Laravel 13 dan Filament 5 (Filament minimal PHP 8.2 per PRD §14; verifikasi versi aktual), ekstensi PHP, MySQL, Composer/SSH atau deployment workflow, cron, HTTPS, storage writable, backup off-server, hak DB untuk melindungi `audit_logs`.
3. Dependensi Laravel 13/Livewire kompatibel, kebutuhan Tailwind CSS 4.1+; aset Filament/custom theme **dibangun di CI/lokal** dan hasilnya (`public/build`) dideploy, karena hosting sering tidak menyediakan Node.
4. Siapkan `.env` produksi di server saja; jangan commit. Database produksi tidak sama dengan dev/test.
5. Pastikan sumber dataset wilayah telah diverifikasi dan data awal Balai disetujui (gerbang G0 terpenuhi sebelum data nyata).
6. Tetapkan konfigurasi: `APP_TIMEZONE` sesuai zona Balai (K-10), `BALAI_KECAMATAN_KODE`, `KADER_PANEL_ENABLED` sesuai keputusan K-08.

## Langkah rilis awal (template, bukan skrip universal)
1. Backup/snapshot jika server berisi data; catat versi rilis dan jadwal maintenance.
2. Deploy commit/tag yang sudah diuji; jalankan `composer install --no-dev --optimize-autoloader` pada lingkungan sesuai (atau deploy `vendor/` dari CI bila tidak ada Composer di server).
3. Atur `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://...`, kredensial DB dan key aplikasi. `APP_KEY` harus dibuat dan disimpan aman; **jangan regenerate key produksi yang sudah digunakan**. Simpan juga kunci HMAC audit dengan aman.
4. Pastikan document root menunjuk folder `public/`, bukan root repository. Atur permission storage dan cache sesuai panduan vendor.
5. Jalankan migrasi **setelah backup dan pemeriksaan**: `php artisan migrate --force`.
6. Jalankan import referensi wilayah hanya via command teknis tervalidasi, bukan tombol UI. Provision Admin awal via prosedur terkontrol tanpa password default publik.
7. **Impor data awal** (K-09, `import_data_awal.md`) hanya setelah G0: dry-run, tinjau laporan bersama Balai, lalu commit.
8. Jalankan cache konfigurasi/rute/view jika kompatibel: `php artisan optimize`.
9. Jadwalkan Laravel scheduler sesuai dukungan provider (umumnya cron memanggil `php artisan schedule:run` tiap menit); verifikasi backup harian dan offsite upload.
10. Aktifkan HTTPS dan redirect; periksa header keamanan; uji login **kedua panel** (`/admin`, `/kader` bila aktif); bila flag mati wajib buktikan akses /kader dan role Kader ditolak termasuk sesi lama/Livewire; periksa CRUD terbatas, hak akses, state Livewire, log, backup, pemantauan uptime dan pelacak error.
11. Catat berita acara deployment, versi, operator, lokasi dokumentasi dan prosedur rollback.

## Rollback
Jangan menjalankan `migrate:fresh` atau `db:wipe` pada produksi. Jika rilis gagal, hentikan perubahan, pulihkan kode versi sebelumnya dan evaluasi kompatibilitas migrasi. Restore DB hanya melalui prosedur recovery yang disetujui dan backup terverifikasi.

## Pemisahan Laragon dan hosting
Laragon hanya untuk **development lokal Windows**, bukan target hosting produksi. Proses rilis menggunakan kode dari repositori privat, environment produksi baru, migration terkontrol setelah backup, konfigurasi HTTPS/cron, dan restore drill. Jangan menyalin `.env` lokal, berkas CSV impor atau dump data asli ke Git. Pastikan kredensial produksi dan tagihan domain/hosting dikelola penanggung jawab instansi; developer yang menerima delegasi pengerjaan boleh membantu setup dan serah terima.

## Serah terima
Berikan kontrol hosting/domain dan pengelolaan billing kepada instansi, dokumentasi instalasi, pemulihan, runbook pemeliharaan (pembaruan keamanan, rotasi kredensial, penambahan Admin) dan penanggung jawab teknis eksternal yang tercatat. Jangan menaruh password dalam dokumen Markdown.

## TBD sebelum go-live
Provider/domain, prosedur deploy vendor, mekanisme penyimpanan offsite, retensi log backup, kanal serah kredensial, dan nama penanggung jawab instansi.

## Pemeriksaan awal F0-09 (12 November 2026)

Status: pengguna mengonfirmasi pada 12 November 2026 bahwa hosting belum dipilih. Menunggu pemilihan penyedia/paket dan bukti kemampuan target. Belum ada akses atau pengujian hosting; hasil Laragon/CI tidak menggantikannya. Jangan membeli paket atau mengubah dependency hanya berdasarkan daftar ini.

Baseline composer.lock: Laravel v13.39.0 membutuhkan PHP ^8.3, Filament v5.11.1 ^8.2, Livewire v4.4.8 ^8.1; constraint root ^8.3. PHP 8.5 adalah runtime lokal/CI yang sudah diuji, bukan bukti semua versi yang diizinkan constraint sudah diuji. Versi PHP web, CLI, dan cron target harus diperiksa terpisah.

| Pemeriksaan | Kriteria dan bukti yang diperlukan | Status target |
|---|---|---|
| Penyedia/paket | Nama paket, tautan spesifikasi dan konfirmasi kemampuan yang tidak dipublikasikan | Belum dipilih; konfirmasi pengguna 12 November 2026 |
| PHP dan ekstensi | Cocok lockfile; jalankan composer check-platform-reqs --no-dev pada target. Native requirement produksi: ctype, dom, fileinfo, filter, hash, iconv, intl, json, libxml, mbstring, openssl, pcre, session, tokenizer, xmlreader, zip; koneksi MySQL juga membutuhkan PDO/pdo_mysql | Belum diverifikasi |
| Hash password F1-07 | Argon2id harus tersedia pada password_algos() PHP web, CLI dan cron. Hash baru memakai konfigurasi Argon Laravel (default memory 65536 KiB/time 4/threads 1); verifikasi kemampuan resource target. Bcrypt lama masih dapat diverifikasi; auto-rehash login dimatikan untuk menjaga atomic password+audit. Biaya ringan PHPUnit/worker sintetis bukan konfigurasi produksi | Lokal/CI teruji; target belum diverifikasi |
| Database | MySQL nyata; lokal/CI memakai 8.0.30. Versi target, CHECK/composite FK/generated columns dan collation harus diuji pada tugas skema, tanpa menganggap MariaDB setara | Belum diverifikasi |
| Deployment | SSH/Composer yang diizinkan atau mekanisme artifact CI yang dapat dipasang dan menjalankan langkah deployment terkontrol; document root public/ | Belum diverifikasi |
| Build frontend | Node di hosting boleh tidak tersedia: build CI/lokal sudah terbukti pada F0-06/F0-07/F0-08; mekanisme pengiriman hasil build dan aset Filament ke target masih perlu dibuktikan | Build tersedia; target belum diverifikasi |
| Scheduler | Cron setiap menit dengan PHP CLI yang sesuai; bukti eksekusi scheduler dan log | Belum diverifikasi |
| HTTPS/Livewire | Sertifikat/redirect, routing dan request Livewire berjalan pada target | Belum diverifikasi |
| Storage | storage/ dan bootstrap/cache/ writable oleh runtime; storage staging/produksi terpisah | Belum diverifikasi |
| Backup | Otomatis harian, minimal 7 harian, terenkripsi di luar server utama; akses pemulihan Balai dan bukti restore drill | Belum diverifikasi |
| Perlindungan audit | Akun runtime hanya INSERT/SELECT pada audit_logs tanpa mutasi/DDL/kemampuan melepas pengaman, atau trigger setara yang terbukti; akun migration/restore terpisah. Bukti pengujian negatif pada tugas terkait | Belum diverifikasi; wajib |
| Staging dan kepemilikan | Isolasi aplikasi/DB/kredensial/storage; kontrol hosting/domain/billing pada Balai | Belum diverifikasi |

Risiko terbuka: kecocokan target belum dapat disimpulkan. Jika paket tidak memenuhi syarat wajib, catat kemampuan yang gagal dan ajukan pilihan paket/vendor lain atau usulan penyesuaian stack untuk keputusan; jangan melemahkan audit atau mengubah versi dependency diam-diam. F0-09 tetap belum dicentang sampai kemampuan target dikonfirmasi. Pengembangan sintetis dapat berlanjut, tetapi benchmark staging F7-11/F7-06 dan produksi F8 memerlukan lingkungan target yang memenuhi syarat.

Penerimaan Kader bersyarat keputusan tertulis K-08 pada DG-1. Fondasi F0/F1 tidak menutup keputusan tersebut; semua langkah masih belum dijalankan.


## F1-10: konfigurasi audit sebelum staging/produksi

Audit wajib sinkron melalui `App\AuditService::record` di transaksi milik service domain memakai `PinnedMySqlConnection`; jangan memakai queue, raw INSERT, atau memanggil model audit dari input HTTP. Service domain tetap wajib policy/ownership/validasi. Writer menurunkan aktor dari autentikasi dan DB terkini, entitas dari model, menolak transaksi/koneksi yang tidak sesuai dan silent veto. Bootstrap console menggunakan identitas sistem yang dibatasi; impor/pemulihan/modul masa depan harus diintegrasikan dan diuji pada task masing-masing.

`AUDIT_HMAC_KEY` berisi `base64:` diikuti encoding 32 byte acak kriptografis; `AUDIT_HMAC_KEY_VERSION` ID non-rahasia 1-64 karakter, diawali huruf, sisanya huruf/angka/titik/garis bawah/tanda hubung. Tidak ada nilai default/fallback ke APP_KEY. Siapkan di secret manager milik Balai, berbeda dari APP_KEY dan kunci enkripsi backup. Jangan mencetak nilai kunci di terminal yang direkam, log, tiket, repo atau percakapan. `.env.example` hanya placeholder kosong; tidak ada kunci operasional yang dibuat pada F1-10. Audit tanpa NIK tetap dapat mencatat alur akun; mutasi yang memerlukan HMAC NIK ditolak bila konfigurasi hilang/invalid.

Migration baru memasang trigger BEFORE UPDATE/DELETE `audit_logs_deny_update` dan `audit_logs_deny_delete`. Jalankan migration dengan kredensial migration terpisah yang memiliki TRIGGER/DDL; jangan memberikan kredensial tersebut ke proses web/worker. Runtime harus menggunakan grant per tabel: audit hanya SELECT/INSERT, tabel domain sesuai kebutuhan. Grant MySQL bersifat aditif: grant ALL/DDL pada database/global tidak dapat dibatasi hanya dengan REVOKE tingkat tabel. Runtime tidak boleh mempunyai UPDATE/DELETE audit, DROP/TRUNCATE, ALTER, TRIGGER, CREATE atau kemampuan memberikan hak/menonaktifkan pengaman. Akun DBA dapat memelihara sistem; trigger tidak diklaim mencegah DBA yang memiliki DDL.

Sebelum deployment, ulangi probe memakai **identitas runtime target**, bukan root: INSERT/SELECT audit sukses; UPDATE/DELETE/raw upsert/replace terhadap histori gagal; TRUNCATE/ALTER/DROP TABLE/DROP TRIGGER ditolak; kegagalan INSERT audit menggagalkan transaksi domain. Periksa grant efektif/inherited dan pisahkan akun restore/pemeliharaan. Tidak ada fallback model-only jika hosting tidak mendukung. Bukti F1-10 adalah MySQL lokal/testing dengan akun probe sintetis sementara; hosting belum dipilih sehingga verifikasi target tetap F0-09/F7-09/F8.

Penyaring log terpasang pada LogManager untuk channel terkonfigurasi, on-demand dan emergency, sebelum handler serta event MessageLogged. Object/exception context tidak diserialisasi mentah; secret fields disamarkan, nilai PII terstruktur disaring termasuk salinannya dalam metadata bertingkat. Tetap jangan memasukkan data pribadi/rahasia ke pesan bebas. Integrasi pelacak error langsung di luar pipeline Laravel, tujuan log dan alert produksi harus diuji tersendiri pada F1-15/F8; jangan mengklaim sanitasi SDK pihak ketiga yang belum dipasang.


## F1-15: log, pelacakan error dan uptime

Pelacakan error memakai feed JSON harian bawaan Monolog, tanpa SDK/dependensi tambahan. Collector milik hosting/instansi membaca `storage/logs/errors-*.log` melalui akses server terbatas dan mengirimkannya ke layanan log terpusat; jangan membuka file log melalui web. Pengadaan/aktivasi collector, akun layanan, penerima alert dan monitor eksternal menunggu hosting F7/F8. F1-15 menyiapkan aplikasi dan prosedur, bukan membuktikan layanan eksternal sudah aktif.

Pada **masing-masing** staging dan produksi, gunakan konfigurasi berikut di environment server (staging memakai `APP_ENV=staging`):

```dotenv
APP_ENV=production
APP_DEBUG=false
LOG_CHANNEL=stack
LOG_STACK=daily,errors
LOG_LEVEL=warning
LOG_DAILY_DAYS=14
```

Perbarui environment lama secara eksplisit: perubahan `.env.example` tidak mengubah `.env` existing. Jalankan `php artisan config:cache --no-interaction` setelah konfigurasi server diperbarui, lalu restart worker/proses berumur panjang sesuai provider. `daily` menerima warning ke atas; `errors` hanya error ke atas, satu objek JSON per baris. Keduanya berotasi harian dengan maksimum 14 file per channel, bukan retensi audit dua tahun. File baru meminta mode `0600` serta locking; verifikasi permission/ACL efektif pada target, direktori nonpublik, ruang disk, dan akses collector terotorisasi. Permission file existing tidak otomatis diperbaiki. Pisahkan sumber, label environment, storage dan kredensial staging/produksi.

Exception yang dilaporkan melalui handler Laravel menghasilkan pesan tetap `Application exception` dengan `exception_type`, `file` relatif proyek dan `line`. Jangan kirim pesan exception mentah, previous exception, trace/argumen, SQL/bindings, request, header/cookie, identitas pengguna atau `context()` exception. Kelas/file/baris menjadi kunci pengelompokan error; beri label environment dan versi rilis dari konfigurasi collector, tanpa data pengguna. Diagnostik ini sengaja tidak menyimpan isi pesan/stack trace; investigasi memakai kode rilis dan reproduksi sintetis. Jangan memasang SDK/reporter langsung yang melewati handler ini tanpa review dan tes redaksi baru. Laravel tetap mengabaikan exception yang tidak perlu dilaporkan, seperti kegagalan validasi biasa.

Log eksplisit aplikasi tetap melewati penyaring F1-10 (NIK/kontak/alamat/secret dan objek). Gunakan pesan tetap dan metadata teknis yang diizinkan; jangan log isi form, nama, tanggal lahir, email atau dump request. Penyaring teks bukan pendeteksi semua PII dalam kalimat bebas. Konfigurasi collector agar hanya membaca feed yang sudah disaring, tanpa enrichment request, local variables, attachment atau pengumpulan data pengguna. Batasi akses dashboard dan retensi layanan; jangan mengirim data operasional ke layanan yang belum disetujui instansi.

Siapkan monitor HTTPS eksternal terpisah untuk setiap environment, GET `/up`, header `Accept: application/json`, tanpa login/cookie/token/query data. Baseline teknis: interval 60 detik, timeout 10 detik, sukses hanya HTTP 200 dengan JSON `{"status":"up"}`, alert setelah dua kegagalan berturut-turut dan notifikasi pemulihan ke penanggung jawab yang ditetapkan. Non-200, timeout, masalah DNS/TLS atau body berbeda dianggap gagal; jangan menerima redirect/login sebagai sehat. Angka ini konfigurasi awal developer, bukan SLA Balai. Endpoint hanya membuktikan aplikasi boot; tidak menguji DB, queue, cron atau backup. Kegagalan backup tetap harus dipantau pada task backup terkait.

Sebelum mengaktifkan pemakaian target, operator berizin wajib:

1. Verifikasi environment non-debug, konfigurasi cache, lokasi file dan permission. Hubungkan collector baca-saja dan atur pengelompokan berdasarkan jenis/file/baris serta environment/rilis, alert error baru dan kegagalan pengiriman/collector. Jangan menganggap file lokal sudah berarti alert terkirim.
2. Lakukan smoke sintetis di terminal target: `php artisan tinker --execute 'report(new \RuntimeException("F1-15 synthetic probe"));'`. Periksa satu event `Application exception` pada file harian **dan** layanan terpusat, serta penerimaan alert oleh operator. Jangan memasukkan PII/secret ke probe. Perintah ini hanya untuk operator target, belum dijalankan pada layanan eksternal oleh F1-15.
3. Buktikan `/up` sukses dari luar server. Di staging, simulasi downtime terjadwal lalu pemulihan; verifikasi alert gagal/pulih beserta waktunya. Jangan mematikan produksi untuk pengujian ini.
4. Catat tanggal, environment/rilis, identitas layanan non-rahasia, penerima yang bertanggung jawab, hasil redaksi/alert dan rujukan bukti di arsip berizin. Hosting/collector/monitor belum tersedia berarti verifikasi operasional masih pending F7/F8, bukan produksi siap. Tidak ada akun, secret layanan atau data nyata yang dibuat oleh persiapan ini.

## F1-12: pemulihan Admin darurat melalui terminal

Prosedur ini hanya untuk Admin aktif existing oleh petugas teknis berwenang dengan akses server/terminal tepercaya. Periksa persetujuan tertulis offline Pimpinan Balai yang menunjuk Admin dan environment/database target. Simpan dokumen asli serta bukti pemeriksaan pada arsip Balai dengan akses terbatas, bukan repo/log/percakapan. Delegasi pengerjaan agen bukan persetujuan operasional instansi; G0 tetap berlaku untuk data nyata.

1. Hentikan perekaman terminal/screen sharing dan pastikan input/output berupa terminal interaktif yang aman. Jalankan `php artisan balai:recover-admin USERNAME_ADMIN`, mengganti placeholder dengan username Admin yang disetujui. Command menampilkan environment/database dan meminta konfirmasi target.
2. Masukkan ID arsip persetujuan non-PII, 3-64 karakter ASCII alfanumerik ditambah `/._-`, diawali alfanumerik. Contoh sintetis `001/BA/2026`. ID harus dapat dicatat utuh oleh penyaring audit; bila ID asli berpotensi disamarkan (misalnya rangkaian angka panjang), gunakan ID arsip non-PII lain yang dipetakan ke dokumen asli dalam arsip Balai. Jangan memasukkan nama, NIK, kontak, password atau isi surat. Konfirmasikan bahwa persetujuan tertulis untuk Admin/target ini sudah diperiksa; jawaban default menolak.
3. Setelah akun dan audit commit, password sementara acak ditampilkan sekali melalui terminal aman. Serahkan melalui kanal aman yang disetujui Balai, tanpa menyalin ke log/berita acara. Admin login memakai password sementara lalu wajib menggantinya; seluruh sesi lama termasuk halaman password/Livewire ditolak, dan Admin lain tetap dapat memakai sesinya.
4. Jika operasi gagal sebelum commit, tidak ada credential diserahkan. Pesan akun mungkin sudah tersimpan/penyerahan belum selesai berarti status pascacommit/ambigu: periksa audit melalui petugas berwenang, verifikasi kembali persetujuan dan gunakan prosedur resmi untuk pemulihan berikutnya. Jangan menganggap password lama masih berlaku atau mengeksekusi ulang tanpa pemeriksaan. Kegagalan penghapusan storage tidak membuka sesi lama karena pemeriksaan hash password terbaru tetap berlaku.

Command menolak noninteraktif/redirected I/O; jangan menambahkan password atau opsi pemaksaan pada argumen command. Tidak ada endpoint reset publik, akun Pimpinan atau pembuatan/aktivasi Admin melalui command ini. Aplikasi mencatat referensi serta konfirmasi operator; tidak memverifikasi tanda tangan/keaslian surat secara kriptografis. Penanggung jawab, custody server, kanal penyerahan serta pembuktian prosedur operasional tetap diverifikasi pada F8. [Bukti pengujian F1-12](evidence/F1-12-admin-recovery.md).
