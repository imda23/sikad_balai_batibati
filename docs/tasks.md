# Implementation Tasks — Sistem Informasi Balai Penyuluhan KB

**Versi:** 0.8 | **Tanggal baseline:** 27 Oktober 2026 | **Status terkini 17 November 2026:** F1-01 sampai F1-10 dan F1-12 sampai F1-15 selesai berdasarkan bukti pada masing-masing task; F1-11 mengikuti kelompok K-08 dan F1-16 selesai lokal; F2-01 sampai F2-06, F3-01 sampai F3-07, F4-01 sampai F4-10 dan F5-01 sampai F5-09 selesai teknis dengan bukti pada testing.md; DG-1/DG-2/DG-3 dan keputusan PLKB pending Balai. F0-09 hosting, F0-11 bukti permintaan kelembagaan dan task berikutnya tetap terbuka. Prototipe hanya memakai data sintetis; G0 belum ditutup.
**Basis:** `PRD.md` §15–§16, `architecture.md`, `schema_database.md`, `security.md`, `testing.md`; stack Laravel 13 + Filament 5 dua panel + MySQL + Laragon Windows.

## Prioritas pengerjaan website - 15 November 2026

Fokus saat ini adalah CRUD dan fitur website lokal dengan data sintetis. Urutan kerja utama:

1. **F2 - Wilayah dan RW/RT:** importer referensi, pilihan wilayah yang dapat dicari, CRUD RW/RT dan validasi hierarki; lanjut DG-1.
2. **F3 - PLKB:** CRUD identitas, penugasan Desa, pengakhiran/pembatalan dan histori, termasuk importer modul.
3. **F4 - Kader dan penugasan Wilayah:** CRUD identitas, koreksi, pergantian/pemindahan dan histori, termasuk importer modul; DG-2 setelah F3 dan F4 selesai.
4. **F5 - Kelompok dan keanggotaan:** CRUD lima jenis kelompok, keanggotaan, transfer dan histori, termasuk importer modul; lanjut DG-3.
5. **F6 Admin:** Register baca-saja dan dashboard menggunakan data aktual; kemudian kelompok fitur Kader.
6. **Kelompok fitur Kader [K-08]:** provisioning/manajemen akun oleh Admin, dashboard pribadi, profil, riwayat dan ubah password sendiri; lanjut DG-4. Tetap modular di balik flag, mengikuti keputusan Balai; permintaan fokus fitur bukan persetujuan formal K-08.
7. **F7 lalu F8:** konsolidasi pemeriksaan, staging/benchmark target, kesiapan operasional dan produksi sesuai gerbang yang berlaku.

Urutan ini tidak menghapus prasyarat keamanan F0/F1 atau dependensi domain. F3 lalu F4 adalah urutan kerja default; izin paralel setelah fondasi stabil tetap mengikuti dependency map. F1-16 (P1) selesai dan diaktifkan di lingkungan lokal dengan bukti pengujian pada tugasnya.

### Cara mempercepat pengerjaan

- Selesaikan satu alur kecil secara utuh: tabel/form/aksi, validasi backend, policy, service/transaksi, audit dan tes terkait. Kelompokkan task yang satu alur dalam satu pengerjaan; jangan membuat semua Resource sekaligus atau meninggalkan halaman tanpa perilaku lengkap.
- Gunakan komponen standar Filament dan fondasi autentikasi, audit serta monitoring yang sudah tersedia. F7-01 menyempurnakan F1-14; F8-11 mengaktifkan dan memverifikasi fondasi F1-15 pada layanan target, bukan membangunnya ulang.
- Pertahankan halaman penuh create/edit dan konvensi desain yang sudah ditetapkan. Dahulukan alur yang berfungsi; penyempurnaan visual khusus menyusul, sementara label/error, akses keyboard dan responsivitas dasar tetap diperhatikan sejak fitur dibangun.
- Jalankan tes terarah yang mencakup perubahan selama pengerjaan, termasuk tes negatif dan MySQL untuk constraint/konkurensi. Jalankan suite penuh pada checkpoint integrasi sebelum keluar fase; gunakan kembali tes existing tanpa duplikasi. Kegagalan atau perubahan lintas modul dapat memerlukan pengujian lebih luas.
- Delegasi pengguna yang berlaku sejak F1-10 mencakup penyelesaian kelompok task kecil tanpa persetujuan tambahan pada setiap langkah. Review teknis, tes negatif, bukti hasil dan penutupan temuan tetap wajib; persetujuan formal Balai dan G0 tetap terpisah.

### Pekerjaan operasional yang menunggu tahap kesiapan produksi

F0-09 dan F0-11/G0 tetap terbuka sesuai bukti; konfirmasi hosting dilakukan ketika target tersedia karena dapat memengaruhi kompatibilitas stack. Hosting yang belum tersedia tidak menghalangi pengembangan sintetis. F7-11/F7-06 menunggu hosting target; aktivasi collector/monitor eksternal, deployment, backup/restore operasional, impor nyata, UAT dan serah terima mengikuti F7/F8. Jangan mengganti benchmark target dengan hasil lokal atau menandai task operasional selesai sebelum diverifikasi. Seluruh gerbang yang berlaku tetap wajib sebelum produksi; data nyata tetap menunggu G0.

## Cara menggunakan checklist

**Override alur kerja mulai F1-10:** pengguna mendelegasikan penyelesaian satu task tanpa review/persetujuan manusia tambahan, sebagaimana AGENTS.md/CHANGELOG. Rujukan checkpoint manusia pada baseline di bawah tetap menjadi riwayat; tes negatif, review teknis, hasil aktual dan bukti sebelum checkbox tetap wajib. Delegasi tidak menutup persetujuan formal Balai/G0 atau verifikasi hosting.

- Rencana tes rinci untuk celah kebutuhan yang sudah ditetapkan kini tersedia pada testing.md (T-66–T-79, AC T-24/T-25 dan F-11) dan [matriks terpusat](testing.md#keterlacakan). Bangun/jalankan skenario pada tugas/fase yang dipetakan, dengan tes negatif dan review manusia sebelum implementasi area kritis; F7 hanya konsolidasi. Rencana lengkap bukan bukti passed. Kanal/password, 2FA, retensi/privasi instansi dan konfigurasi vendor yang masih perlu keputusan tetap dicatat pending pada bagian terkait, bukan dikarang agar tes tampak lengkap.

- Gunakan [matriks keterlacakan terpusat](testing.md#keterlacakan) untuk memetakan kebutuhan/US/NFR/keputusan/gerbang ke tugas, tes dan bukti. Perbarui baris terkait ketika AC/kode/tes berubah; jangan menganggap cakupan parsial atau daftar ID tes sebagai bukti passed. Lengkapi rincian tes/prosedur pada tugas terkait sebelum Done, kemudian konsolidasikan melalui F7-04/F8-13.

- **Review area kritis dua tahap (PRD §15.2):** sebelum implementasi, review manusia atas rancangan/tes negatif dan expected result, dengan bukti tes gagal karena perilaku belum diimplementasikan; sebelum Done, review manusia atas kode/tes/hasil aktual dan penutupan temuan. Berlaku pada policy, locking, throttle, audit/redaksi, akun/forced change dan impor di fase terkait. Catat reviewer/tanggal/revisi/hasil/rujukan bukti aman; perubahan material ditinjau ulang. Tanpa checkpoint, jangan mulai implementasi kritis atau menandai tugas selesai. Review AI bukan pengganti; F7-10 hanya konsolidasi.
- `[ ]` belum dilakukan; `[x]` hanya setelah ada bukti kode dan pengujian yang benar-benar berhasil. Simpan commit/PR, perintah pengujian, dan hasilnya pada catatan pelaksanaan fase.
- Gunakan **satu tugas atau satu kelompok kecil** per permintaan AI; jangan menghasilkan semua fitur sekaligus. Bila ada konflik, hentikan bagian terkait dan laporkan, jangan mengambil asumsi diam-diam.
- `[BLOCKER-LAPANGAN]` membutuhkan informasi/persetujuan instansi sebelum produksi; prototipe dengan data sintetis dapat berlanjut.
- `[K-08]` = bergantung keputusan cakupan panel Kader (PRD §11). Kerjakan setelah Admin F6 dan sebelum F7; fondasi F0/F1 lebih awal, di balik `KADER_PANEL_ENABLED`.
- `[P1]` = prioritas lebih rendah dari P0.
- Pengamanan bersifat **lintas fase**; setiap form/aksi harus memiliki server-side validation, policy, audit (bila sensitif), dan tes negatif saat dibangun. Area kritis dikerjakan test-first (lihat `testing.md`).
- **Gerbang G0:** data pribadi nyata tidak boleh diproses sebelum berita acara lengkap PRD §16.1 diverifikasi melalui checklist G0. F0-11 hanya permintaan persetujuan, bukan bukti G0 terpenuhi.

## F0 — Setup proyek, uji kompatibilitas, dan konfirmasi lapangan awal

**Rujukan:** NFR-01/02/09/12/13, ADR-UI-01/02, K-10, PRD §16.1. **Dependensi:** tidak ada.

- [x] **F0-01** — Inventaris ulang selesai 12 November 2026: PHP Laragon 8.5.11, Composer 2.11.1 memakai PHP Laragon, Node v26.3.0/npm 11.16.0 Windows, binary MySQL 8.0.30 dan proses server terdeteksi. [Perintah, keluaran dan batas bukti](evidence/F0-01-environment.md). npm.ps1 diblokir PowerShell; npm.cmd berhasil. Git ditolak dubious ownership; F0-03 belum selesai. Kompatibilitas/koneksi DB tetap F0-02/F0-04.
- [x] **F0-02** — Stack lokal terverifikasi 12 November 2026: 148 paket Composer cocok lockfile, check-platform-reqs dan validate exit 0; Laravel 13.39.0, Filament 5.11.1, Livewire 4.4.8, Tailwind 4.3.4, PHPUnit 12.5.43. Tes contoh unit runner: OK (1 test, 1 assertion). [Versi, constraint, perintah, keluaran dan batas bukti](evidence/F0-02-stack.md). Build, koneksi MySQL, dua panel dan hosting tetap tugas terkait.
- [x] **F0-03** — Scaffold/Git lokal tersedia; branch fase/F0-03-repository dibuat. .env.example diperiksa tanpa rahasia, .gitignore diperluas dan diuji; nama 153 tracked files diperiksa (bukan pemindaian isi/histori). Origin cocok https://github.com/imda23/sikad_balai_batibati.git; GitHub API terautentikasi mengonfirmasi private=true dan visibility=private pada 12 November 2026. [Bukti lokal dan metadata remote](evidence/F0-03-repository.md). Tidak mengubah safe.directory/ownership, menimpa remote, commit atau push.
- [x] **F0-04** — MySQL 8.0.30 terhubung: development db_sikad_balai dipertahankan, testing db_sikad_balai_testing dibuat kosong. Template bebas rahasia, .env.testing diabaikan Git; PHPUnit memakai server variables agar environment proses tidak mengalihkan target. Tes koneksi red (SQLite), lalu green (6 assertion); suite akhir 3 passed/8 assertions termasuk environment tercemar. Pint dijalankan. [Bukti perintah dan batas uji](evidence/F0-04-mysql.md). Tidak ada migration/data domain atau commit/push.
- [x] **F0-05** — Fondasi Filament /admin dan /kader selesai; Kader diregistrasikan hanya saat config balai.kader_panel_enabled bernilai true, env KADER_PANEL_ENABLED default false. Discovery Admin/Kader terpisah; Kader tanpa Resources. Tes red 2 gagal/1 lulus, green fondasi 3 passed/21 assertions; suite setelah Pint 6 passed/29 assertions. Rute Kader aktif/mati diperiksa. [Bukti dan batas keamanan](evidence/F0-05-panels.md). Login bawaan/akun belum dipakai; canAccessPanel role/status/flag, username, Policies dan keamanan pengguna tetap F1 dengan checkpoint manusia. Tidak menutup keputusan K-08.
- [x] **F0-06** — npm.cmd run build exit 0 (Vite 7.3.7, 61 modul); manifest/file build diverifikasi. Artisan server loopback dengan --env=testing dan flag Kader aktif memberi HTTP 200 pada /, /admin/login, /kader/login; 12 CSS/JS lokal dan 7 font lokal merespons 200. Server uji dihentikan dan port dilepas. Perintah Windows/hasil/batas uji dicatat pada README dan [bukti F0-06](evidence/F0-06-assets.md). HMR/browser visual, CI dan keamanan F1 belum diuji; source/dependency tidak diubah.
- [x] **F0-07** — Selesai: workflow format, PHPUnit/build assets MySQL 8.0.30 dan Composer audit berhasil pada [run 43166518872](https://github.com/imda23/sikad_balai_batibati/actions/runs/43166518872), commit a18748a. Baseline flag PHPUnit diperbaiki setelah reproduksi dua kegagalan; lokal 6 passed/29 assertions. [Bukti aktual](evidence/F0-07-ci.md). Dependabot mingguan dikonfigurasi; aktivasi menunggu file berada di default branch. Belum merge main.
- [x] **F0-08** — Smoke test PHPUnit route panel selesai: 3 passed/21 assertions, flag aktif/mati dan discovery terpisah. npm.cmd run build exit 0, 61 modul, manifest/CSS/JS dihasilkan. [Perintah, output dan batas bukti](evidence/F0-08-smoke.md). Menggunakan environment sintetis tanpa akun/data nyata; bukan uji keamanan F1 atau browser visual.
- [ ] **F0-09** — [BLOCKER-LAPANGAN] Konfirmasi paket managed hosting target: versi PHP dan ekstensi, MySQL, akses SSH/Composer, Node (atau bukti build dari CI cukup), cron, HTTPS, storage writable, kemampuan backup off-server dan perlindungan DB audit wajib (runtime INSERT/SELECT tanpa izin mutasi/DDL atau trigger setara; akun migration/restore terpisah). Catat kecocokan terhadap `composer.lock`; bila tidak cocok, tulis risiko dan opsi (ganti paket/vendor atau sesuaikan versi). Pemeriksaan awal 12 November 2026: pengguna mengonfirmasi hosting belum dipilih; [matriks kebutuhan dan risiko](deployment_guide.md#pemeriksaan-awal-f0-09-12-november-2026) disiapkan dari lockfile. Tetap menunggu konfirmasi target, belum lulus.
- [x] **F0-10** — Pengguna mengonfirmasi seluruh 14 desa Kecamatan Bati-Bati pada 12 November 2026. Kode 63.01.05 ditetapkan lewat BALAI_KECAMATAN_KODE/config balai.kecamatan_kode dan dua template environment. Tes red 2 gagal, green 2 passed/2 assertions; suite setelah Pint 8 passed/31 assertions. [Daftar desa, sumber, konfirmasi dan bukti](evidence/F0-10-wilayah.md). Versi dataset/FK tetap diverifikasi pada F1-01; bukan persetujuan G0 atau impor data.
- [ ] **F0-11** — Minta berita acara persetujuan ruang lingkup dan penetapan penanggung jawab Balai (`persetujuan_balai_template.md`); catat bukti permintaan (tanggal, kanal dan rujukan bukti yang aksesnya sesuai). Tugas ini selesai ketika permintaan terbukti disampaikan, bukan ketika G0 terpenuhi. Jangan menyalin data pribadi/kredensial ke repo. Penantian jawaban tidak memblokir pengembangan sintetis. Draf pesan pengantar tersedia pada template; status pengiriman dan metadata bukti masih menunggu konfirmasi, tugas belum dicentang.
- [ ] **G0** — [BLOCKER-DATA-NYATA/F8] Verifikasi berita acara lengkap sesuai PRD §16.1: pihak berwenang, penanggung jawab, pemegang kredensial, ruang lingkup, status keputusan yang diterima, tanda tangan dan tanggal. Catat hasil pemeriksaan serta rujukan bukti di penyimpanan berizin; jangan commit dokumen bertanda tangan/data pribadi atau kredensial. Hanya setelah bukti lengkap dan sah tersedia, tandai G0 terpenuhi. Permintaan, jawaban lisan atau F0-11 selesai tidak cukup. G0 bukan prasyarat pengembangan sintetis, tetap wajib sebelum pemrosesan data nyata dan pelaksanaan F8.
- [x] **F0-12** — Pengguna mengonfirmasi WITA/Asia/Makassar. APP_TIMEZONE/config app.timezone dan helper App\BalaiDate tersedia; today berzona Balai, dayBefore memakai tanggal H yang diberikan. Tes batas tengah malam/pergantian tahun/tahun kabisat/input invalid: red 10 gagal, green 10 passed/12 assertions; suite setelah Pint 18 passed/43 assertions. [Bukti dan batas cakupan](evidence/F0-12-timezone.md). Validasi/transaksi penugasan dan timestamp audit tetap tugas domain.

**Exit criteria:** Kerangka aplikasi dan dua panel berjalan pada Laragon dengan flag aktif dan data sintetis; dependency serta smoke test terverifikasi; hasil F0-09/F0-10 tercatat (atau risiko ditulis); berkas persetujuan telah diminta.

## F1 — Skema awal, autentikasi dan keamanan dua panel

**Rujukan:** FR-08, FR-10; US-11/12/16/18; K-01, K-07, K-08. **Dependensi:** F0 (blocker lapangan boleh tertunda untuk prototipe).

- [x] **F1-01** — Review 14 tabel, dependensi migration, NIP/SIGA/tanggal, candidate key/composite FK dan generated aktif selesai. Pengguna menyetujui snapshot c2eff088 khusus prototipe dengan metadata versi berbeda dicatat; sumber/MIT/checksum/pemetaan 91.599 kode diperiksa. PK/FK wilayah VARCHAR(20)/ascii/ascii_bin identik, ID BIGINT UNSIGNED/InnoDB. Probe MySQL 8.0.30: red 8 gagal/1 lulus, green 9 passed/60 assertions; suite setelah Pint 27 passed/103 assertions. [Rancangan, keputusan dan batas bukti](evidence/F1-01-schema-review.md). Migration aplikasi/constraint lengkap tetap F1-02/F1-03; checkpoint manusia area kritis belum dipenuhi, bukan ditutup persetujuan snapshot. Verifikasi kesesuaian referensi resmi sebelum impor final/operasional tetap wajib.
- [x] **F1-02** — Migration/model/relasi seluruh 14 tabel inti dan fresh MySQL testing sudah diimplementasikan. Checkpoint pra-implementasi r1 disetujui pengguna; users/audit selesai dan temuan review ditutup. Setelah Pint suite 132 passed/843 assertions, exit 0; [CI b496185](https://github.com/imda23/sikad_balai_batibati/actions/runs/43208662679) seluruh job success. [Hasil aktual untuk review manusia terakhir](evidence/F1-02-final-review.md). Checkpoint akhir kode/tes/hasil aktual disetujui pengguna pada 12 November 2026 melalui jawaban "Ya saya setujui"; ini bukan penutupan F1-03/F1-04/F1-10 atau keamanan produksi.
- [x] **F1-03** — Constraint SQL dan validator bersama NIK, username, kode SIGA, NIP serta FK/hierarki sudah diimplementasikan sesudah persetujuan rancangan r1; kunci generated UNIQUE aktif F1-02 dipertahankan. Setelah Pint suite MySQL 213 passed/1146 assertions, exit 0; [CI cd3764e](https://github.com/imda23/sikad_balai_batibati/actions/runs/43222322667) seluruh job success. [Hasil aktual dan batas cakupan](evidence/F1-03-final-review.md). Checkpoint akhir disetujui pengguna pada 13 November 2026 melalui jawaban "saya setujui F1-03"; login/limiter/provisioning/otorisasi tetap tugas terkait.
  CHECK role/kader_id akun wajib bersama FK dan UNIQUE (FR-08, skema §4.13, T-63); verifikasi raw INSERT/UPDATE MySQL dan validasi backend, tetap berlaku saat flag mati.
  Composite FK lokasi kelompok wajib sesuai skema §6.3: candidate key gabungan RW/Desa dan RT/RW, FK gabungan dari kelompok, CHECK RT memerlukan RW, RESTRICT/NO ACTION. RW/RT tetap opsional; verifikasi tipe/collation/urutan migration/enforcement MySQL, T-62. Ketidakcocokan dilaporkan untuk keputusan, bukan fallback service-only.
  Ikuti normalisasi nilai opsional kosong menjadi NULL (PRD §5), nullability K-02/K-03/K-06 dan kolom alasan bersyarat. Terapkan bersama pada service UI/Livewire/command/impor; omission update parsial bukan pengosongan, 0/false bukan kosong. Audit membandingkan nilai domain ternormalisasi sebelum redaksi. Verifikasi T-60 pada modul terkait tanpa mengubah field wajib.
- [x] **F1-04** — User mengimplementasikan FilamentUser::canAccessPanel default-deny, role/status/identitas dari DB terkini, flag Kader ketat dan guard web dua panel; HTTP/Livewire diperiksa ulang. Rancangan r1 disetujui pengguna; setelah Pint suite 254 passed/1401 assertions, exit 0; [CI 8dce214](https://github.com/imda23/sikad_balai_batibati/actions/runs/43292240727) seluruh job success. [Hasil aktual dan penutupan temuan](evidence/F1-04-final-review.md). Checkpoint akhir disetujui pengguna pada 13 November 2026 melalui jawaban "lanjut" atas pertanyaan persetujuan hasil akhir; policies/provisioning/forced change/login username/revokasi storage sesi tetap tugas terkait.
  Integritas role/kader_id ditegakkan service/validator dan CHECK + FK + UNIQUE pada F1-03 (skema §4.13). Admin tanpa kader_id, Kader wajib identitas valid satu akun; flag mati tidak menghapus aturan. Uji T-63 raw SQL dan request HTTP/Livewire dimodifikasi; otorisasi role/ownership tetap default-deny, review manusia dua checkpoint.
- [x] **F1-05** — Policies/Gates default-deny untuk 14 model, ownership scopes dan batas read-only diimplementasikan setelah persetujuan r1. Temuan fallback named Gate direproduksi red lalu diperbaiki green; setelah Pint suite MySQL 346 passed/1818 assertions, exit 0, termasuk regresi HTTP/Livewire panel; [CI 9a05697](https://github.com/imda23/sikad_balai_batibati/actions/runs/43303244352) seluruh job success. [Hasil aktual dan penutupan temuan](evidence/F1-05-final-review.md). Checkpoint akhir disetujui pengguna pada 13 November 2026 melalui jawaban "Saya setujui"; integrasi Resource/aksi bisnis tetap pada tugas modul terkait.
- [x] **F1-06** — Command interaktif/action provisioning Admin awal tersedia setelah [rancangan r1](evidence/F1-06-initial-admin-checkpoint.md) disetujui pengguna pada 13 November 2026. Password acak sekali-serah setelah commit, akun/audit atomik dan named lock MySQL; Admin yang sudah ada ditolak, tidak ada UI tambah Admin. Temuan reconnect callback model direproduksi red lalu diperbaiki dengan PDO penulis tetap. Setelah Pint suite MySQL 380 passed/2214 assertions, exit 0; [CI 203ba3b](https://github.com/imda23/sikad_balai_batibati/actions/runs/43328005984) seluruh job success. [Hasil aktual](evidence/F1-06-final-review.md); checkpoint akhir disetujui pengguna pada 13 November 2026 melalui jawaban "setuju", tanpa akun operasional.
- [x] **F1-07** — Terapkan username unik, hash password, password minimal 12 karakter (tanpa aturan komposisi), forced change untuk password sementara dan ubah password sendiri.
  [R1 sesi/forced routing](evidence/F1-07-password-security-checkpoint.md) dan [r1b mutasi/audit/locking](evidence/F1-07-password-mutation-checkpoint.md) disetujui pengguna pada 13 November 2026. Form/service password sendiri, audit atomik, pin PDO/row locking, rotasi/persistensi sesi dan revokasi logis tersedia; Argon2id native dengan verifikasi bcrypt lama tanpa auto-rehash login. Temuan race rehash dan silent veto ditutup red-green. Setelah Pint suite MySQL **505 passed/3542 assertions**, exit 0; [CI a8241a0](https://github.com/imda23/sikad_balai_batibati/actions/runs/43376864915) seluruh job success. [Hasil aktual dan batas](evidence/F1-07-final-review.md); checkpoint akhir disetujui pengguna pada 13 November 2026 melalui "Saya setujui hasil akhir F1-07"; F1-07 selesai. Fitur pribadi Kader tetap K-08; login/idle/throttle/audit umum/recovery masih tugas terkait.
  Sesudah perubahan sukarela password+audit commit, regenerasi ID sesi pelaku dan pertahankan hanya sesi itu; semua sesi lain akun terkait/ID lama ditolak, akun pengguna lain tidak terdampak. Audit/validasi gagal tidak merevokasi; kegagalan pembersihan storage pascacommit tidak boleh membuka akses. Review mekanisme sesuai driver/paket dan uji T-65; reset/recovery tetap login ulang.
  Pada perubahan sukarela sesi normal, Admin/Kader wajib password lama benar + password baru minimal 12 + konfirmasi; scope akun dari autentikasi dan tolak pemalsuan ID/state. Bedakan forced change; uji T-65 termasuk negative/IDOR/Livewire dan redaksi rahasia, review manusia dua checkpoint (halaman pribadi produksi tetap K-08).
  Username disimpan/ditampilkan setelah trim spasi tepi dan huruf kecil (FR-08); helper yang sama untuk provisioning, service akun, unique, login dua panel dan limiter K-01 (F1-03/F1-06/F1-08/F1-09/F6-05). Verifikasi T-54, termasuk constraint MySQL; tes negatif limiter/otorisasi dahulu. Jangan normalisasi password.
  Validator bersama hanya menerima ASCII a-z/0-9/titik/garis bawah/tanda hubung dan non-kosong setelah normalisasi; tolak spasi tengah/aksen/emoji tanpa menghapus atau mentransliterasi. T-54 mencakup provisioning/create/update/login, request dimodifikasi dan constraint MySQL terkait.
  Panjang username 3–30 setelah normalisasi; selaraskan VARCHAR(30), validasi/constraint DB dan bantuan form. T-54 menguji panjang 2/3/30/31, tanpa pemotongan input, pada provisioning/create/update/login serta request dimodifikasi.
- [x] **F1-08** — Terapkan login berbasis **username** pada kedua panel (kustomisasi halaman login Filament, pesan error generik, tanpa reset via email), logout, idle session 30 menit, blokir dan revoke session untuk akun nonaktif.
  [Rancangan r1 dan checkpoint negatif](evidence/F1-08-login-security-checkpoint.md) disetujui pengguna 13 November 2026 melalui "Saya setujui rancangan r1 F1-08". Login username bersama, guard web session-only, idle >=1800 detik dan revokasi payload akun nonaktif teramati tersedia; finding logout token legacy ditutup red-green. [Hasil aktual dan batas](evidence/F1-08-final-review.md); checkpoint akhir manusia disetujui 13 November 2026 melalui "ya setuju" atas pertanyaan persetujuan hasil akhir F1-08. Service status akun tetap wajib integrasi revokasi pada F6-05; limiter K-01 tetap F1-09.
  Setelah Pint terakhir suite MySQL penuh **574 passed/4282 assertions**, exit 0, 260.45s. [CI implementasi 2e4372b](https://github.com/imda23/sikad_balai_batibati/actions/runs/43386753288) seluruh job success; [draft PR #1](https://github.com/imda23/sikad_balai_batibati/pull/1). Persetujuan hasil akhir manusia telah dicatat; F1-08 selesai dan dicentang.
  Nonaktifkan remember-me pada UI dan backend kedua panel: parameter/request dimodifikasi maupun cookie/token tidak boleh menerbitkan/memulihkan autentikasi persisten. Sesi berakhir/idle mewajibkan kredensial lagi; verifikasi T-19, logout/reset/nonaktif tetap mencabut akses.
- [x] **F1-09** — Terapkan dua throttle K-01 (nilai dari konfigurasi) pada kedua panel; periksa dan selaraskan rate limit bawaan Filament (test-first).
  [Rancangan r1 dan checkpoint negatif](evidence/F1-09-login-throttle-checkpoint.md) disetujui pengguna 13 November 2026 melalui "saya setujui". Layanan bersama, state window/cooldown terpisah, dua lock database dan pin PDO untuk counter atomik tersedia; limiter native authenticate diselaraskan dalam private scope K-01. Temuan koneksi lock terpisah dan explicit reconnect ditutup red-green. [Hasil aktual dan batas](evidence/F1-09-final-review.md); checkpoint akhir manusia disetujui 13 November 2026 melalui "setuju" atas pertanyaan persetujuan hasil akhir F1-09; tugas selesai dan dicentang.
  Suite MySQL setelah formatter terakhir **614 passed/5551 assertions**, exit 0, 334.00s; [CI implementasi 50d501a](https://github.com/imda23/sikad_balai_batibati/actions/runs/43395651903) seluruh job success dan [draft PR #2](https://github.com/imda23/sikad_balai_batibati/pull/2) tersedia. Persetujuan hasil akhir manusia F1-09 telah dicatat pada 13 November 2026.
  Penghitung memakai jendela tetap 15 menit sejak gagal pertama per kunci identitas/IP; kegagalan berikutnya tidak menggeser expiry. Setelah expiry, gagal baru membuka jendela baru. Cooldown terpisah dimulai saat ambang tercapai, tidak berakhir lebih cepat karena jendela hitung habis. Uji T-21/T-22 sebelum/tepat/sesudah expiry jendela, ambang dekat akhir jendela, reset identitas saat sukses dan IP tetap utuh.
  Cooldown identitas/IP tetap dari awal blokir, tidak diperpanjang percobaan selama blokir lintas panel. Keduanya independen; setelah cooldown pembatas selesai, mulai penghitung jendela baru hanya untuk pembatas itu. Tes T-21/T-22 memakai waktu terkendali sebelum/tepat/sesudah expiry dan memastikan pembatas lain yang masih aktif tetap menolak. Review manusia dua checkpoint tetap wajib.
- [x] **F1-10** — Siapkan Audit Service: actor snapshot, entitas, reason, before/after disaring; **NIK tersamar + HMAC**; tanpa secret; model audit tanpa update/delete.
  Perlindungan model/service dan database audit sama-sama wajib (FR-10/T-38); konfigurasi akun runtime terbatas/trigger setara dan kredensial migration/restore terpisah. Ketidakmampuan hosting menjadi blocker, bukan fallback model-only.
  HMAC NIK memakai kunci audit khusus, terpisah dari APP_KEY/kunci backup; konfigurasi rahasia di luar repo, tanpa fallback. Simpan hanya ID versi non-rahasia pada metadata; kunci hilang/tidak valid menggagalkan mutasi terkait. T-35 memverifikasi independensi dari APP_KEY, versi, redaksi dan rollback; runbook pemulihan/rotasi dirinci sebelum produksi tanpa menulis ulang audit historis.
  Redaksi telepon/alamat audit sesuai FR-10: representasi sebelum/sesudah tersamar + boolean berubah (hitung sebelum masking), NULL (hasil normalisasi input kosong) dibedakan dari nilai terisi. Telepon paling banyak 4 digit terakhir, alamat terisi `[alamat disamarkan]`; lintas Kader/PLKB/kelompok/ketua, termasuk metadata/alasan/log. Uji negatif T-59 dahulu dan review teknis; tanpa aksi membuka nilai lengkap dari audit.
  Terapkan FR-10 pada semua mutasi kritis di modul terkait: audit sinkron satu transaksi/koneksi DB, gagal audit = rollback domain. Uji negatif T-57 sebelum implementasi dan review teknis sesuai delegasi pengguna. Password sementara/efek eksternal hanya setelah commit; kegagalan pascacommit tidak diklaim sebagai rollback DB dan ditangani tersendiri. Berlaku pada UI/Livewire/command/impor.
  **Selesai 14 November 2026** berdasarkan delegasi pengguna tanpa persetujuan manusia tambahan; seluruh temuan review teknis ditutup red-green. [Ledger perintah/hasil/batas](evidence/F1-10-audit-service.md). Laravel 13.40.0; [CI implementasi 423e69d](https://github.com/imda23/sikad_balai_batibati/actions/runs/43555871985) seluruh job success: formatter, Composer audit dan PHPUnit/assets; suite penuh **662 passed/6005 assertions**, exit 0, 72.81s. Regresi MySQL lokal sesudah update framework **173 passed/2770 assertions**, exit 0, 261.23s. [Draft PR #3](https://github.com/imda23/sikad_balai_batibati/pull/3) tersedia; hosting/custody target dan integrasi modul masa depan tetap task terkait.
- [x] **F1-12** — Uji pemulihan Admin darurat melalui prosedur offline terotorisasi tanpa halaman publik atau akun Pimpinan.
  Setelah akun+audit commit, cabut semua sesi lama Admin terkait (seluruh perangkat/Livewire), login ulang dengan password sementara dan forced change sebelum fitur; password lama ditolak, akun lain tidak terdampak. Audit gagal rollback tanpa revokasi. Sesi lama tetap ditolak bila pembersihan storage gagal; forced change tidak boleh menjadi akses sesi lama ke form password. Review rancangan revokasi/session driver dan tes negatif sebelum implementasi; T-64 serta checkpoint sebelum Done.
  Selesai 14 November 2026: command interaktif `balai:recover-admin`, transaksi/audit sinkron dan revokasi seluruh sesi lama tersedia; review teknis ditutup. [Bukti tes lokal, suite penuh CI dan batas operasional](evidence/F1-12-admin-recovery.md); [runbook](deployment_guide.md#f1-12-pemulihan-admin-darurat-melalui-terminal). Pengujian sintetis tidak menggantikan persetujuan tertulis offline atau menjalankan recovery akun operasional.
- [x] **F1-13** — Jalankan tes negatif, session revocation, throttling, forced change, audit/log redaction di MySQL dan kedua panel. Fixture sintetis wajib membuktikan flag aktif/mati dan akses silang HTTP/Livewire (T-41/T-49).
  Selesai 14 November 2026: suite MySQL lokal `php artisan test --compact --no-ansi` **679 passed (6199 assertions)**, exit 0, 594.48s. Menggunakan tes sintetis existing tanpa perubahan PHP/dependensi atau tes duplikat. [Pemetaan cakupan, review teknis dan batas bukti](testing.md#f1-13---regresi-keamanan-dua-panel-14-november-2026). Hosting, SDK pelacak error dan modul mendatang tetap task terkait; bukan penutupan seluruh fase F1/G0.
- [x] **F1-14** — Halaman Audit Log Admin dasar (read-only, daftar + pagination) agar audit dapat diperiksa sejak modul pertama.
  Selesai 14 November 2026: Resource daftar khusus Admin memakai policy baca-saja existing, aktor snapshot, waktu zona Balai berbahasa Indonesia, aksi/entitas/ID/alasan dan pagination 25/50/100 dengan urutan waktu lalu ID menurun. Tes awal gagal karena halaman belum ada; setelah implementasi dan Pint, `php artisan test --compact --no-ansi tests/Feature/AuditLogPageTest.php tests/Feature/PanelFoundationTest.php tests/Feature/PolicyFoundationCheckpointTest.php tests/Feature/AuditProtectionTest.php` **58 passed (286 assertions)**, exit 0, 42.80s. Review teknis AI terpisah tanpa temuan; hanya route GET/HEAD daftar yang terdaftar. Suite penuh, pemeriksaan visual browser dan hosting belum dijalankan untuk perubahan ini.
- [x] **F1-15** — Konfigurasi log dan pelacak error dengan penyaringan PII/secret; pemantauan uptime sederhana disiapkan untuk staging/produksi.
  Selesai 15 November 2026: stack log harian dan feed JSON error untuk collector terpusat tanpa SDK tambahan; handler exception hanya melaporkan jenis/file/baris tanpa pesan mentah, request atau context form. Endpoint `/up` teruji sehat/gagal tanpa kebocoran detail; [runbook target](deployment_guide.md#f1-15-log-pelacakan-error-dan-uptime) memuat konfigurasi, collector/alert dan monitor HTTPS. Setelah formatter, suite MySQL penuh **688 passed (6297 assertions)**, exit 0, 398.84s; false positive tes telepon pendek ditutup dengan reproduksi deterministik dan assertion pada payload audit. Review teknis terpisah tanpa temuan. [Bukti dan batas](testing.md#f1-15---log-pelacakan-error-dan-uptime-15-november-2026). Collector/monitor eksternal dan penerimaan alert belum diaktifkan karena hosting belum tersedia; verifikasi operasional tetap F7/F8, bukan klaim produksi siap.
- [x] **F1-16** `[P1]` — Verifikasi dukungan autentikasi dua faktor Filament 5 untuk Admin; aktifkan bila memungkinkan dan catat keputusan.
  **Keputusan teknis 18 November 2026:** dukungan terverifikasi pada Filament **5.11.1**. Untuk Admin, pilih TOTP dari aplikasi autentikator, kode pemulihan sekali pakai, dan pendaftaran wajib sebelum akses fitur. Filament menyediakan provider TOTP, kode pemulihan, dan opsi pendaftaran wajib. [Dokumentasi MFA Filament 5](https://filamentphp.com/docs/5.x/users/multi-factor-authentication).

  **Implementasi lokal.** Migrasi faktor telah diterapkan dan `BALAI_ADMIN_TWO_FACTOR_ENABLED=true` aktif di lingkungan lokal. Admin memasukkan ulang password dan kode TOTP pada satu kolom enam digit, atau memakai satu kode cadangan. Password dan kode login dibersihkan dari snapshot Livewire. Pendaftaran atau penggantian autentikator memverifikasi password dan TOTP baru, lalu mengganti faktor dan kode cadangan dalam satu transaksi.

  **Pemulihan offline.** Perintah `balai:recover-admin` mengikuti persetujuan tertulis Pimpinan Balai. Reset password dan faktor serta pencatatan audit dilakukan dalam satu transaksi. Perubahan kredensial mencabut sesi lama akun sasaran dan membatalkan tantangan 2FA yang masih tertunda. Setelah login dengan password sementara, Admin harus mengganti password dan mendaftarkan ulang autentikator sebelum mengakses fitur.

  **Review dan pengujian 9 Desember 2026.** Review menemukan bahwa sesi yang hanya memakai password dapat mewarisi pendaftaran faktor dari sesi lain. Perbaikan mengikat tantangan dan sesi ke revisi autentikator yang diverifikasi. Review ulang mengonfirmasi penutupan temuan tersebut. Empat tes dengan 2FA aktif lulus (100 assertion), mencakup reset, ganti password sementara, pendaftaran ulang, sesi lain tanpa bukti 2FA, login TOTP, dan kode cadangan sekali pakai. Baseline sebelum penguatan sesi mencakup 157 tes lulus (2 uji opt-in dilewati, 2.349 assertion) untuk login dua panel, pemulihan, limiter, dan keamanan sesi. PHPUnit memakai 2FA nonaktif secara default agar pengujian baseline independen dari `.env` lokal.

  Chrome headless lulus setelah penguatan sesi (1 tes, 11 assertion). Akun sintetis memasukkan ulang password dan satu kode TOTP di browser, lalu berhasil membuka dashboard dengan sesi yang baru diverifikasi. Percobaan gabungan sebelumnya mencapai batas waktu Chrome, kemudian uji browser dijalankan terpisah dan lulus. Bukti ini berlaku untuk lingkungan lokal dan database pengujian.

**Exit criteria:** Migration dan keamanan bersama dua panel lulus dengan fixture sintetis dan flag aktif/mati; Audit Log dasar terlihat. F1-11 bukan prasyarat exit F1 karena dipindahkan ke kelompok fitur [K-08].

## F2 — Wilayah nasional dan RW/RT lokal

**Rujukan:** FR-01; US-01; K-10. **Dependensi:** F0–F1 untuk pekerjaan yang bergantung.

- [x] **F2-01** - Rancang dan uji importer menggunakan hasil pemeriksaan dataset pra-migration F1-01/F1-02; verifikasi kecocokan terhadap keputusan FK dan catat tanggal impor aktual. Pemeriksaan sumber/versi/lisensi/struktur/pemetaan awal sudah menjadi prasyarat F1.
- [x] **F2-02** — Buat importer berulang aman (idempotent), validasi parent FK serta sample kode; national reference hanya read-only dari UI Admin.
- [x] **F2-03** — Buat CRUD RW per Desa dan RT per RW dengan validasi hierarki serta keunikan DB dan FormRequest/schema Filament; validasi kecamatan operasional dari konfigurasi.
  Terapkan kesetaraan nomor 1/01/001 per induk (FR-01): simpan format tampilan, tetapi gunakan kunci pembanding tanpa nol depan setelah trim pada service dan UNIQUE DB. Sertakan create/update serta jalur impor yang tersedia; rancang constraint pada F1-01/F1-03 dan uji T-55 dengan MySQL nyata.
- [x] **F2-04** — Buat status aktif/nonaktif dan tolak hard-delete RW/RT yang telah dipakai referensi/riwayat.
  Tolak perubahan Desa induk RW dengan RT anak/referensi dan perubahan RW induk RT yang direferensikan, termasuk data nonaktif/histori/batal (FR-01). Data tanpa anak/referensi boleh dipindah dengan validasi target; jangan memindahkan relasi/histori otomatis. Uji backend/request dimodifikasi/jalur impor tersedia melalui T-61; aturan keunikan perpindahan T-55 hanya berlaku bila perpindahan memang diizinkan.
  Status RT tetap independen saat RW nonaktif/aktif kembali; pilihan operasional RT baru mensyaratkan RT dan RW induk aktif (FR-01). Validasi ulang pada service termasuk request dimodifikasi; histori/relasi lama tidak diakhiri otomatis. Verifikasi T-56 dan terapkan konsisten pada pilihan lokasi modul terkait.
- [x] **F2-05** — Bangun Resource/tabel pencarian/filter/paginasi dengan create/edit halaman penuh di panel Admin; pilihan wilayah memakai select yang dapat dicari (bukan memuat seluruh referensi).
- [x] **F2-06** — Uji impor ulang, konflik unik, invalid hierarchy, akses Kader dan referensi dipakai.
  Bukti F2-01–F2-06: [catatan pelaksanaan dan batas cakupan](testing.md#f2---wilayah-nasional-dan-rwrt-15-november-2026). Suite penuh final 709 passed/6567 assertions; impor nasional development pada 15 November 2026 pukul 13:18:52 dan 13:21:34 WITA, jumlah tetap 91.599 baris. DG-1 belum dilaksanakan.
- [ ] **DG-1** — Demo ke Balai (data sintetis): login Admin, wilayah, RW/RT. Minta keputusan tertulis Balai atas **K-08** (tetap terbuka sampai bukti tersedia), konfirmasi kecamatan operasional dan zona waktu, tetapkan metrik adopsi (PRD §16.4). Catat di `CHANGELOG.md`.

**Exit criteria:** Wilayah nasional read-only, RW/RT valid, tes negatif P0 lulus, hasil DG-1 tercatat.

## F3 — PLKB dan penugasan Desa

**Rujukan:** FR-05; US-06/07; K-02. **Dependensi:** F0–F2.

- [x] **F3-01** — Implementasi model/form/table CRUD PLKB dengan field wajib sesuai K-02; NIP opsional unik, tidak mengarang pilihan enum resmi.
- [x] **F3-02** — Buat relasi penugasan PLKB–Desa many-to-many bertanggal, reason dan histori.
- [x] **F3-03** — Buat service atomic buat/akhiri penugasan, tolak overlap pasangan PLKB–Desa; lock pada DB MySQL (kunci baris induk).
- [x] **F3-04** — Implementasi nonaktif PLKB hanya jika semua penugasan aktif selesai; proteksi hard-delete histori.
- [x] **F3-05** — Tambahkan policy, audit perubahan sensitif dan uji validasi, race condition, penugasan ulang, serta akses silang.
- [x] **F3-07** — Pembatalan penugasan PLKB keliru khusus Admin (FR-05): alasan wajib, kolom pembatalan, generated UNIQUE pasangan aktif akhir NULL dan batal NULL; lock PLKB lalu Desa, audit atomik. Histori Dibatalkan tanpa edit relasi/delete/restore; pengganti lewat alur biasa. Batal dikecualikan dari konflik/agregat aktif dan pemeriksaan nonaktif PLKB. Tes negatif T-53 dahulu, buktikan gagal tanpa implementasi, review manusia sebelum implementasi; constraint/konkurensi memakai MySQL nyata.
- [x] **F3-06** — Command impor PLKB dan penugasan PLKB–Desa dari CSV (K-09): dry-run default, aturan domain via Services, laporan baris ditolak, idempoten.

  Bukti F3-01–F3-07: [catatan pelaksanaan dan batas cakupan](testing.md#f3---plkb-dan-penugasan-desa-15-november-2026). Checkpoint integrasi 729 passed/6913 assertions, 1 browser opt-in skipped; browser terpisah 1 passed/10 assertions. Sesudah perbaikan feedback dialog terakhir, paket regresi seluruh F3 22 passed/365 assertions; formatter/build berhasil. Daftar resmi atribut PLKB, konfirmasi baseline dan pengesahan sumber operasional tetap pending Balai; G0 tidak ditutup.

**Exit criteria:** PLKB dan penugasan valid, histori/konkurensi/akses diuji; impor diuji dengan CSV sintetis.

## F4 — Identitas Kader dan Kader Wilayah

**Rujukan:** FR-02/03; US-02/03/04; K-04, K-06. **Dependensi:** F0–F2. F3/F4 boleh paralel setelah migration bersama stabil; DG-2 menunggu keduanya.

Rencana eksekusi F4 (16 November 2026): gunakan `KaderService` untuk identitas (`save/delete`) dan seluruh mutasi Wilayah (`assign/replace/transfer/correct/end/cancel`), transaksi PDO terpin dan audit existing. Urutan lock: Admin, Kader menurut ID, Desa menurut kode, RW menurut ID, lalu rekaman penugasan; seluruh jalur termasuk impor mengikuti urutan tersebut. Konflik periode inklusif diperiksa untuk Kader ATAU target, kecuali entri batal. Form identitas dan tambah penugasan halaman penuh; histori terpisah dengan filter Kader/status dan aksi beralasan. `KaderImporter`/`balai:import-kader` mengikuti dry-run, atomic commit dan laporan tersanitasi F3. Tes domain negatif dahulu, lalu HTTP/Livewire, raw constraint dan dua worker MySQL (dua Admin, kedua urutan pembatalan/pengganti), batas tengah malam dan impor; akhiri dengan suite regresi, Pint, build dan review teknis. Delegasi pengguna tanpa approval tambahan tetap berlaku sesuai CHANGELOG sejak F1-10; K-04/K-06/DG-2/format sumber nyata tetap pending Balai, bukan persetujuan formal.

- [x] **F4-01** — Buat CRUD identitas Kader sesuai **K-06** (field wajib/opsional): NIK 16 digit unik, domisili empat wilayah nasional, RW/RT domisili berupa teks, alamat tambahan opsional.
- [x] **F4-02** — Implementasi koreksi NIK dengan alasan, audit before/after (NIK tersamar + HMAC), menjaga ID dan seluruh riwayat.
- [x] **F4-03** — Buat form/riwayat penugasan PPKBD per Desa dan Sub PPKBD per RW, dengan target dalam kecamatan operasional.
- [x] **F4-04** — Implementasi satu penugasan Wilayah aktif/Kader; satu PPKBD aktif/Desa dan satu Sub PPKBD aktif/RW (service + kolom generated UNIQUE).
- [x] **F4-05** — Buat service atomic pergantian, interval inklusif, akhir lama = mulai baru H-1; penolakan tanggal sama dan overlap.
- [x] **F4-06** - Koreksi periode/backdating, pengakhiran tugas aktual, dan pembatalan entri keliru khusus Admin dengan dibatalkan_at/alasan wajib; lock induk urutan tetap dan audit aktor/before-after satu transaksi (gagal audit = rollback). Histori "Dibatalkan" dipertahankan, dikecualikan dari aktif/target/overlap. Tanpa delete/restore, pengganti lewat alur biasa. Tes negatif dahulu T-44 sampai T-48; review manusia wajib sebelum implementasi.
- [x] **F4-07** — Buat policy, audit dan feature/concurrency tests dengan 2 Admin; history tak hilang pada reassignment.
- [x] **F4-08** — Service **pemindahan Kader antar target** (PPKBD↔Sub PPKBD, antar Desa/RW): kunci Kader dan kedua target dalam urutan tetap, H-1, penolakan bila target baru terisi; tes T-34.
- [x] **F4-09** — Verifikasi tes tanggal di sekitar tengah malam zona Balai (T-37).
- [x] **F4-10** — Command impor identitas Kader dan penugasan Wilayah dari CSV (K-09), termasuk tanggal mulai historis.
- [ ] **DG-2** — Setelah F3 dan F4 keduanya selesai: demo ke Balai: PLKB, Kader, penugasan. Validasi K-02, K-04 (termasuk kasus tanggal sama dan koreksi salah-input), K-06; minta contoh format data awal untuk impor.

**Exit criteria:** Identitas dan pergantian Wilayah konsisten, H-1/overlap/konkurensi lulus, hasil DG-2 tercatat.

## F5 — Kelompok Kegiatan dan keanggotaan Poktan

**Rujukan:** FR-04/06; US-05/08/09; K-03. **Dependensi:** F0–F4.

- [x] **F5-01** — Buat satu model/tabel kelompok untuk BKB/BKR/BKL/UPPKA/PIK-R; kode SIGA manual unik `VARCHAR(100)` dengan leading zeros aman.
- [x] **F5-02** — Bangun lima daftar/submenu Filter jenis, create/edit halaman penuh, dan kunci jenis di server-side tanpa parameter bisa dipalsukan.
- [x] **F5-03** — Validasi nama/jenis/desa/tanggal/status wajib, RW/RT opsional hierarkis, RT wajib terkait RW; peringatan nama+jenis+desa mirip.
  Gunakan juga composite FK/CHECK hasil F1-03; validasi backend tetap wajib untuk hierarki/status/kecamatan dan pesan jelas. Uji request dimodifikasi serta raw INSERT/UPDATE MySQL melalui T-62.
- [x] **F5-04** — Implementasi koreksi kode SIGA beralasan + audit, nonaktif kelompok hanya setelah keanggotaan aktif diakhiri; histori restrict delete.
- [x] **F5-05** — Buat keanggotaan Kader–Poktan dengan max satu Poktan aktif/Kader dan periode bertanggal tanpa overlap.
- [x] **F5-06** — Buat service transfer atomik dan riwayat; Kader dapat bersamaan memegang satu tugas wilayah dan satu anggota Poktan.
- [x] **F5-09** — Pembatalan keanggotaan Poktan keliru khusus Admin sesuai FR-04: alasan wajib, kolom pembatalan, generated UNIQUE akhir NULL dan batal NULL; lock Kader lalu kelompok (kelompok menurut ID untuk transfer), audit atomik. Pertahankan histori berlabel Dibatalkan tanpa delete/restore/edit relasi; pengganti lewat alur biasa. Entri batal tidak masuk konflik/agregat aktif/Register. Tulis tes negatif T-52 dahulu, buktikan gagal tanpa implementasi, lalu implementasi setelah review manusia; uji constraint dan konkurensi MySQL nyata.
- [x] **F5-07** — Uji duplicate code, ID spoofing jenis, hierarchy, nonaktif, transaction rollback, race condition, policy dan audit.
- [x] **F5-08** — Command impor kelompok kegiatan dan keanggotaan Poktan dari CSV (K-09).
- [ ] **DG-3** — Demo ke Balai: kelompok lima jenis dan keanggotaan. Validasi K-03, format kode SIGA, daftar pilihan PLKB.

**Pelaksanaan 17 November 2026:** F5-01 sampai F5-09 selesai teknis mengikuti delegasi pengguna, dengan model/tabel/constraint/policy F1 digunakan kembali. Lima submenu berbagi schema/table dan jenis dikunci server; kelompok, periode, transfer H-1, koreksi, pembatalan, audit atomik dan importer CSV tersedia. Suite penuh final **792 passed / 7928 assertions, 3 skipped**, exit 0; browser Chrome F5 terpisah **1 passed / 10 assertions**; tambahan assertion nama sama dengan kode berbeda **1 passed / 55 assertions**. Build aset dan formatter eksplisit lulus; `--dirty` tertahan ownership Git. [Bukti per-task, tes negatif, penutupan temuan review, 12 urutan dua proses MySQL dan batas pemeriksaan](testing.md#f5---kelompok-dan-keanggotaan-poktan-17-november-2026).

**DG-3 pending Balai:** demo belum dilaksanakan; konfirmasi K-03/K-04, format kode SIGA resmi, daftar pilihan PLKB dan kesesuaian sumber/peta kolom impor K-09 belum tersedia. Mandat pengerjaan tidak menjadi persetujuan formal Balai atau G0. Exit fase F5+DG-3 belum terpenuhi sampai keputusan/demo dicatat. Register dan agregat dashboard tetap F6.

**Exit criteria:** Lima jenis kelompok dan keanggotaan Poktan valid, audit/histori/konkurensi lulus, hasil DG-3 tercatat.

## F6 — Register dan dashboard Admin

**Rujukan:** FR-07/08/09; US-10/11/12/13/14/15; K-07, K-08. **Dependensi:** F0–F5.

- [x] **F6-01** — Buat Register Dallap baca-saja dari keanggotaan Poktan per jenis; bawaan Aktif, filter Aktif/Berakhir/Semua berdasarkan tanggal akhir, reset kembali Aktif. Satu baris per keanggotaan, histori kelompok nonaktif tetap tersedia; tidak ada create/edit/delete/aksi mutasi termasuk via Livewire. Uji T-11 mencakup filter, isolasi jenis dan larangan mutasi.
  Kolom wajib sesuai FR-07: nama Kader, NIK tersamar, nama/kode kelompok, Desa/Kelurahan lokasi kelompok, status keanggotaan, tanggal mulai dan tanggal akhir (NULL tampil `—`). Verifikasi sumber data dan masking melalui T-11.
  Urutan bawaan nama Kader A–Z, lalu ID keanggotaan menaik untuk nama sama; verifikasi urutan dan pagination stabil melalui T-11b.
- [x] **F6-02** — Buat dashboard Admin: total Kader, PLKB/kelompok/akun aktif, grafik 5 jenis, PPKBD/Sub, terbaru.
- [x] **F6-06** - Uji agregasi dashboard Admin, URL langsung/IDOR/Livewire dan Register read-only; pengujian fitur Kader menyusul pada kelompok [K-08].
  Bukti teknis lokal 17 November 2026: suite MySQL 797 passed/8018 assertions, 4 browser opt-in skipped; tes F6 terbaru 5 passed/83 assertions; browser F6 1 passed/10 assertions, desktop dan mobile Admin diperiksa; Pint lulus. Lihat bagian F6 di [testing.md](testing.md#f6---register-dan-dashboard-admin-17-november-2026). DG-4/K-08 tetap pending Balai, bukan penutupan fase operasional.
- [ ] **DG-4** — Demo ke Balai: Register, dashboard, akun. Tanyakan kebutuhan **ekspor/cetak**, kanal password sementara, dan format impor data awal.

**Exit criteria Admin F6:** Register read-only dan dashboard Admin benar. Fitur Kader menyusul pada kelompok [K-08]; DG-4 setelah kelompok selesai atau ditunda tertulis, dengan demo akun Kader hanya bila aktif.

## Kelompok fitur Kader [K-08] - setelah Admin F6, sebelum F7

Fondasi dua panel menggunakan data sintetis: F0 membuktikan kerangka /admin dan /kader dengan KADER_PANEL_ENABLED aktif; F1 membuktikan keamanan bersama, flag aktif/mati, akses silang HTTP/Livewire, akun nonaktif, forced password change dan throttle. Fitur [K-08] dikerjakan setelah seluruh fitur Admin F6 selesai dan sebelum F7, di balik flag. K-08 tetap kewenangan Balai pada DG-1; bila ditunda, catat tugas/US terkait sebagai Ditunda berdasarkan keputusan tertulis di CHANGELOG, bukan selesai.

ID asal dipertahankan untuk keterlacakan; penempatan di kelompok ini menentukan urutan eksekusi.

- [x] **F1-11** `[K-08]` — Layanan pembuatan/reset akun Kader dengan password sementara acak satu kali tampil dan wajib diganti; akun hanya untuk Kader existing tanpa akun.
- [x] **F6-03** `[K-08]` — Buat dashboard Kader: hanya data miliknya, status akun dan penugasan aktif; tidak ada statistik umum.
- [x] **F6-04** `[K-08]` — Buat halaman Profil Saya (baca-saja; ubah password sendiri) dan Riwayat Penugasan Saya scoped dari user autentikasi, bukan ID request. Tolak perubahan identitas/kontak (K-07, T-40).
  NIK profil/dashboard/riwayat Kader tetap tersamar, termasuk payload/state Livewire dan properti tersembunyi; tidak ada aksi membuka NIK lengkap (K-07, T-58). Detail/edit Admin berwenang dan input baru pada form tambah mengikuti aturan Admin; daftar/Register/audit tetap tersamar.
- [x] **F6-05** `[K-08]` — Selesaikan Admin CRUD/manajemen akun Kader: ubah username beralasan, reset password aman, nonaktif akun independen dari penugasan.

- [x] **K08-01** - Uji akun, dashboard, profil, riwayat, IDOR HTTP/Livewire, Kader tanpa tugas, flag aktif/mati; atau catat penundaan tertulis untuk tugas terkait. Penolakan flag mati tetap wajib diuji.

**Bukti teknis:** implementasi F1-11/F6-03/F6-04/F6-05 tersedia pada flag aktif. Regresi terkait 116 lulus dan 955 assertion. Smoke test Chrome Admin desktop dan Kader mobile lulus terpisah dengan 7 assertion. Lihat [bukti K-08](testing.md#k-08--panel-pribadi-dan-akun-kader-18-november-2026).

**Pending Balai:** keputusan tertulis cakupan K-08 (DG-1) dan demo DG-4, termasuk kanal aman penyerahan password sementara, kebutuhan ekspor/cetak, dan format impor data awal. Flag tetap mati secara default. F7 mengikuti exit criteria kelompok ini.

**Exit criteria:** fitur Kader lulus bila aktif atau ditunda tertulis oleh Balai.

## F7 — Audit menyeluruh, hardening dan benchmark

**Rujukan:** FR-10; US-16/18; seluruh P0; NFR-06/07/08/12/13. **Dependensi:** F0–F6. Kelompok fitur [K-08] harus selesai atau ditunda tertulis sebelum F7.

**Konsolidasi 21 November 2026:** [hasil dan cakupan pengujian F7](testing.md#konsolidasi-f7--21-november-2026). F7-11 menunggu konfirmasi dan akses hosting F0-09. F7-06 menunggu staging serta keputusan K-08 untuk memilih komposisi pengguna pada [profil K-05 v1](performance.md#profil-skenario-f7-v1). F7-10 tetap terbuka sampai bukti review manusia yang diwajibkan dapat ditelusuri. Keputusan K-08, demo DG-4, kanal kredensial, kebutuhan ekspor/cetak, format data awal dan kebijakan operasional instansi tetap pending Balai.

- [x] **F7-01** — Sempurnakan halaman Audit Log: filter/search/pagination, tanpa edit/hapus dan tanpa ekspos secret/PII berlebihan (NIK tersamar).
  Pencarian metadata aktor, aksi, entitas dan ID dapat digabung dengan filter aksi. Urutan dan pagination stabil, alasan tersamar dalam HTTP dan Livewire, serta tidak ada aksi mutasi. [Bukti F7](testing.md#konsolidasi-f7--21-november-2026).
- [x] **F7-02** — Audit seluruh Policies/queries/resources termasuk akses ID langsung, panel crossing, custom Livewire action dan akun nonaktif.
  Pemeriksaan lokal meliputi pemetaan policy, query kepemilikan dan jenis Register, akses widget/halaman, otorisasi layanan mutasi dan proteksi sesi dua panel. [Cakupan pengujian dan temuan](testing.md#konsolidasi-f7--21-november-2026).
- [x] **F7-03** — Audit batas tanggal, race condition menggunakan MySQL asli, rollback, referential integrity, retention audit ≥2 tahun.
  Verifikasi T-20/T-47/T-52/T-53 sesuai PRD §9: dua pembuatan konflik tepat satu berhasil; pembatalan/pengganti boleh dua berhasil bila pembatalan commit dahulu, atau pembuatan ditolak jika diperiksa dahulu saat masih konflik. Uji dua urutan lock dengan penghalang sinkronisasi pada MySQL nyata, periksa keadaan akhir/histori/audit; deadlock/timeout tak tertangani bukan bukti lulus. Berlaku juga saat membangun modul terkait, bukan ditunda ke F7.
  Cakupan lokal mencakup kedua urutan konkurensi Wilayah, PLKB dan Poktan, serta proteksi audit pada tiga umur di sekitar batas dua tahun. Bukti pemulihan audit dan kunci versi lama ditargetkan F8. [Matriks bukti](testing.md#konsolidasi-f7--21-november-2026).
- [ ] **F7-04** — Jalankan semua P0 fitur, integritas dan keamanan yang berlaku untuk F0–F7 dari `testing.md` dan US terkait; simpan matriks fase target/status/bukti. Pisahkan bagian operasional/restore/UAT yang wajib ditutup F8 sebagai belum dijalankan pada F7, bukan passed. Fitur Kader hanya ditunda berdasarkan keputusan tertulis K-08; penolakan flag mati tetap wajib.
- [ ] **F7-05** — Uji UX responsif, keyboard, validasi error, performance/pagination/N+1 dengan fixture sintetis.
  Target aksesibilitas MVP adalah checklist dasar NFR-07/AC F-11: alur utama keyboard, fokus terlihat/tidak terjebak, label/error jelas, status bertulisan dan layout desktop/mobile. Catat langkah/perangkat/browser/expected/actual/bukti, perbaiki penghalang alur utama; tidak menambah standar/sertifikasi formal atau menganggap default paket sebagai bukti passed.
  Verifikasi format tanggal `3 November 2026` di kedua panel pada tabel/detail/riwayat/Register; timestamp audit tetap berjam di zona Balai, nilai kosong `—`. Date picker/input dan DATE penyimpanan tetap valid; uji locale/bulan, mobile dan batas zona waktu (PRD §7, F-11).
  Periksa waktu pemuatan aset/rendering/pembaruan UI secara terpisah dari benchmark HTTP K-05; catat hasil nyata tanpa menyatakan ambang UI numerik yang belum ditetapkan.
- [ ] **F7-11** — Siapkan staging terpisah pada hosting target sebelum F7-06 (dependensi: hasil konfirmasi dan akses hosting F0-09). Pisahkan aplikasi/DB/kredensial/storage dari produksi, gunakan fixture sintetis K-05, HTTPS dan konfigurasi aman. Catat versi/runtime, resource hosting dan perbedaan terhadap produksi; verifikasi isolasi dan smoke test login/panel/Livewire. Tanpa data nyata atau rahasia di repo; hosting belum tersedia berarti benchmark blocked, bukan passed dari hasil lokal.
- [ ] **F7-06** — Setelah F7-11 terbukti siap, benchmark staging (profil beban dan target K-05) pada **hosting yang sama dengan target**; ukur request awal dan Livewire. Catat identitas lingkungan/dataset/versi aplikasi dan hasil nyata. Hasil lokal hanya diagnostik, bukan pengganti kelulusan benchmark staging.
  Sebelum eksekusi, finalisasi rincian operasi berdasarkan fitur tersedia: halaman/aksi, bobot dalam kategori baca/tulis, data sasaran dan urutan aktivitas. Simpan profil skenario berversi, tanggal/revisi aplikasi/keputusan K-08, dan verifikasi konsistensi K-05. Profil belum lengkap/tercatat berarti benchmark belum siap, bukan passed; perubahan baseline perlu keputusan tercatat.
  Ukur dari klien uji: mulai mengirim request sampai seluruh respons diterima, per request awal/jenis aksi Livewire; pisahkan sampel p95. Catat alat/definisi metrik/jaringan; APM server/TTFB bukan pengganti pengukuran ini. Rendering/aset/UI diperiksa pada F7-05 secara terpisah.
  Ikuti durasi K-05: pemanasan 5 menit dan pengukuran 15 menit dengan 20 pengguna serentak. Pisahkan sampel/error tiap fase; p50/p95 dan rasio 5xx penerimaan hanya fase pengukuran. Catat waktu fase, jumlah sampel per operasi dan kondisi cache; error pemanasan tetap dilaporkan (T-30).
  Komposisi K-05: flag Kader aktif = 5 Admin + 15 Kader; ditunda tertulis K-08 dan flag mati = 20 Admin. Catat keputusan/flag/akun sintetis; Kader baca milik sendiri dan semua mutasi oleh Admin, dengan bobot aktivitas global tetap 80/20. Jangan menganggap K-08 belum diputuskan sebagai penundaan.
  Terapkan jeda acak seragam 2–5 detik per pengguna setelah tiap aktivitas selesai (sukses/gagal), pada kedua fase. Catat algoritme/seed; jeda tidak masuk p50/p95, tidak memperpanjang fase, dan tidak menggantikan cooldown K-01 (T-30).
  Gunakan satu profil 80% aktivitas baca/20% perubahan data, berdasarkan jumlah aktivitas bisnis (bukan pengguna/request); total 20 pengguna serentak. Jadwalkan menurut bobot tersebut dan catat jumlah terjadwal/dicoba/berhasil/gagal per kategori. Baca/tulis berjalan pada fase sama, latency request tetap terpisah. Pembagian operasi dalam kategori difinalkan pada F7 sebelum eksekusi sesuai profil skenario berversi (K-05/T-30).
- [ ] **F7-07** — Review keamanan konfigurasi Laravel/Filament, log sensitif, `.env`, asset build, header keamanan dan error exposure.
- [x] **F7-08** — Perbarui docs sesuai hasil faktual, catat ketidaksesuaian serta risiko residual sebelum deploy.
  [Matriks hasil](testing.md#konsolidasi-f7--21-november-2026), [profil K-05](performance.md#profil-skenario-f7-v1) dan [catatan keputusan](CHANGELOG.md#21-november-2026--konsolidasi-f7) memuat hasil lokal, temuan query, serta gerbang host/Balai.
- [ ] **F7-09** — Verifikasi audit tidak dapat diubah/dihapus pada model/service dan DB (keduanya wajib, T-38). Raw UPDATE/DELETE memakai kredensial runtime ditolak; runtime tidak memiliki DDL/kemampuan menonaktifkan pengaman. Verifikasi akun migration/restore/pemeliharaan terpisah, izin INSERT audit tetap berfungsi dan kegagalan audit tetap rollback. Pemeriksaan awal sejak F0-09/F1, F7 konsolidasi dan F8 verifikasi ulang target.
- [ ] **F7-10** — Review manusia konsolidasi lintas modul atas area kritis dan tes yang dihasilkan AI. Periksa bukti dua checkpoint pada setiap tugas terkait (rancangan/tes negatif sebelum implementasi; kode/tes/bukti hasil sebelum Done), penutupan temuan dan review ulang perubahan material. Tidak menggantikan review manusia pada fase awal.

**Exit criteria:** Semua P0 fitur, integritas data dan keamanan yang berlaku untuk F0–F7 lulus, constraint/konkurensi teruji di MySQL; benchmark dan risiko terdokumentasi. P0 operasional/restore/UAT F8 terdaftar sebagai belum dijalankan dengan fase target F8, bukan dianggap passed atau dihapus. Kelulusan F7 belum mengizinkan go-live.

## F8 — Deployment, backup, UAT, impor data nyata dan serah terima

**Rujukan:** US-17, NFR-03/04/05/10/11/12, K-09, K-11, PRD §16. **Dependensi:** F0–F7 dan **G0**.

- [ ] **F8-01** — [BLOCKER-LAPANGAN] Verifikasi ulang kecamatan/desa operasional, format SIGA resmi bila tersedia, daftar pilihan PLKB, pemegang hak akses hosting/domain dan kontak penerima (dikonfirmasi awal pada F0-10).
- [ ] **F8-02** — [BLOCKER-LAPANGAN] Pastikan managed hosting instansi sesuai hasil F0-09 (PHP/MySQL sesuai lockfile, HTTPS, cron, storage writable, backup off-server) dan kontrak/biaya.
- [ ] **F8-03** — Siapkan environment produksi terpisah, `APP_DEBUG=false`, HTTPS, izin file dan document root `/public`; deployment tanpa rahasia di repo; aset dibangun di CI/lokal.
- [ ] **F8-04** — Migration terkontrol, import wilayah terverifikasi, first Admin provisioning dan kanal serah kredensial yang aman.
- [ ] **F8-05** — Backup MySQL terenkripsi harian off-server, retensi sesuai NFR-04 (dan K-11 bila disetujui), log sukses/gagal serta peringatan kegagalan.
  K-11 tetap usulan; verifikasi hosting/biaya dan catat keputusan Balai. Tambahan 4 mingguan/6 bulanan hanya diterapkan dan menjadi acceptance criteria setelah disetujui; tanpa persetujuan, minimum 7 harian NFR-04 tetap wajib.
- [ ] **F8-06** — Uji restore ke lingkungan aman; catat RPO dan RTO hasil uji (target K-05), bukan asumsi.
- [ ] **F8-07** — Uji HTTPS, panel role, scheduler, asset build, semua P0 dan performa di hosting target.
- [ ] **F8-08** — **Impor data awal nyata** (K-09) hanya setelah G0: dry-run, tinjau laporan bersama Balai, commit, verifikasi jumlah/sampel, hapus aman berkas sumber.
- [ ] **F8-09** — [BLOCKER-LAPANGAN] Jalankan UAT bersama perwakilan Balai, tangani temuan, kumpulkan bukti persetujuan penerimaan.
- [ ] **F8-10** — Serahkan README, admin guide, deployment, backup/recovery, runbook pemeliharaan, akun domain/hosting di kontrol instansi; catat penanggung jawab teknis lanjutan dan siklus pembaruan keamanan (PRD §16.3).
- [ ] **F8-11** — Aktifkan pemantauan uptime dan pelacak error di produksi; uji peringatan kegagalan backup.
- [ ] **F8-12** — Dokumentasikan inventaris data pribadi, retensi dan prosedur insiden (PRD §16.2); konfirmasi dengan Balai.
- [ ] **F8-13** — Go-live hanya setelah seluruh gerbang F8 serta pemeriksaan keamanan & restore lulus.

**Exit criteria:** Hosting instansi siap, backup/restore teruji, data awal termuat dan terverifikasi, UAT dan serah terima terdokumentasi. Seluruh P0 yang berlaku telah lulus, termasuk P0 operasional F8 dan verifikasi fitur/keamanan pada hosting target; tidak ada P0 gagal/blocked/belum dijalankan yang masih berlaku saat go-live.

## Dependency map dan penundaan eksplisit

Ketentuan tanggal akhir untuk tugas penugasan/keanggotaan terkait: service menolak tanggal akhir melewati hari ini di zona Balai pada pengakhiran, koreksi dan impor; tanggal akhir tidak sebelum mulai dan alasan tetap wajib. Verifikasi dengan T-51, tanpa menandai tugas selesai sebelum bukti tes ada.
Ketentuan lintas tugas F3-03/F3-06, F4-03/F4-05/F4-06/F4-08/F4-10 dan F5-05/F5-06/F5-08: validasi tanggal mulai maksimal hari ini di zona Balai pada service, termasuk koreksi dan impor (PRD K-04, T-50). Tambahkan tes negatif sebelum implementasi area kritis. Bukti implementasi/pengujian PLKB dan Kader Wilayah tercatat pada F3/F4 di testing.md; bukti implementasi/pengujian F5 tercatat pada testing.md; pengesahan baseline/DG-3 tetap pending Balai.

`F0 → F1 → F2 → DG-1 → F3/F4 → DG-2 → F5 → DG-3 → F6 Admin → kelompok fitur [K-08] (atau ditunda tertulis) → DG-4 → F7 → F8`. F3 dan F4 boleh dikerjakan paralel **hanya** jika F1/F2 selesai dan migrasi stabil; F5 bergantung pada Kader serta wilayah.

- **Tidak dikerjakan pada MVP:** Yan KB, Laporan Internal Kantor, Laporan Kegiatan Poktan, Laporan Dallap, ekspor/cetak, akun PLKB/Pimpinan, integrasi SIGA real-time, registrasi publik.
- Form create/edit gunakan **halaman penuh Filament**, bukan modal default. Jangan membuat tambahan field SIGA yang tidak ada di PRD.
- Nomor/kode Kader internal dan kode SIGA tidak boleh dibuat seolah berasal dari sistem nasional.

## Templat catatan pelaksanaan tiap tugas

```text
ID tugas:
Tanggal / branch / commit:
Acceptance criteria / US:
File dibuat/diubah:
Perintah uji yang benar-benar dijalankan:
Hasil (pass/fail/blocked):
Bukti (log / screenshot / CI):
Review sebelum implementasi (bila kritis): reviewer / tanggal / revisi rancangan dan tes / expected result / bukti tes negatif gagal / hasil / rujukan bukti aman:
Review sebelum Done (bila kritis): reviewer / tanggal / revisi kode dan tes / hasil / penutupan temuan / rujukan bukti aman:
Masalah, keputusan, tindak lanjut:
```

## Status fase dan gerbang (diisi saat pelaksanaan)

| Fase/Gerbang | Status | Bukti gerbang selesai |
|---|---|---|
| G0 (persetujuan Balai) | Belum | — |
| F0 | Berjalan; F0-01 sampai F0-08 selesai | [Inventaris](evidence/F0-01-environment.md), [stack lokal](evidence/F0-02-stack.md), [repository private](evidence/F0-03-repository.md), [MySQL terpisah](evidence/F0-04-mysql.md), [fondasi panel](evidence/F0-05-panels.md), [build/server](evidence/F0-06-assets.md); [CI terbaru berhasil setelah perbaikan baseline flag](evidence/F0-07-ci.md); exit fase F0 belum terpenuhi |
| F1 | Berjalan; F1-01 sampai F1-10 dan F1-12 sampai F1-15 selesai; F1-16 selesai lokal, F1-11 pada kelompok K-08 | [Hasil F1-09](evidence/F1-09-final-review.md); tugas F1 berikutnya dan exit fase belum selesai |
| F2 + DG-1 | F2-01 sampai F2-06 selesai; DG-1 pending Balai | [Bukti importer, CRUD, MySQL/Livewire dan suite penuh](testing.md#f2---wilayah-nasional-dan-rwrt-15-november-2026); keputusan pada CHANGELOG |
| F3 | F3-01 sampai F3-07 selesai; keputusan resmi PLKB pending Balai | [Bukti CRUD, penugasan, impor, MySQL/Livewire/browser dan regresi](testing.md#f3---plkb-dan-penugasan-desa-15-november-2026) |
| F4 + DG-2 | F4-01 sampai F4-10 selesai teknis; DG-2 pending Balai | [Bukti domain, HTTP/Livewire, impor, enam kasus dua Admin MySQL dan browser](testing.md#f4---identitas-kader-dan-penugasan-wilayah-16-november-2026); exit fase menunggu DG-2 |
| F5 + DG-3 | F5-01 sampai F5-09 selesai teknis; DG-3 pending Balai | [Bukti domain, lima submenu, impor, 12 kasus konkurensi MySQL, browser dan regresi](testing.md#f5---kelompok-dan-keanggotaan-poktan-17-november-2026) |
| F6 + DG-4 | F6-01/02/06 selesai teknis; K-08 dan DG-4 pending Balai | Suite 797 passed, tes F6 5 passed, browser F6 1 passed; lihat testing.md |
| Kelompok fitur [K-08] | F1-11/F6-03/F6-04/F6-05/K08-01 selesai teknis; K-08 dan DG-4 pending Balai | [Bukti K-08](testing.md#k-08--panel-pribadi-dan-akun-kader-18-november-2026) |
| F7 | Berjalan; staging dan benchmark terblokir | [Hasil konsolidasi](testing.md#konsolidasi-f7--21-november-2026) |
| F8 | Belum dimulai | — |

> Membuat `tasks.md` dan bab fase **bukan bukti** bahwa aplikasi, migration atau tes sudah berjalan. Jangan menandai apa pun Done sebelum diverifikasi.

## Inventaris awal F0-01/F0-02 - 2 November 2026 (historis)

| Item | Temuan dan status verifikasi |
|---|---|
| Lingkungan | Konteks sesi: Laragon Windows, PowerShell, path proyek tersedia; instalasi/CLI Laragon belum diverifikasi |
| Root proyek | .vscode, docs, AGENTS.md, README.md; belum ada aplikasi, composer.lock atau manifest paket |
| Git | git status --short menghasilkan fatal: not a git repository; repository private/branch/CI belum terbukti |
| PHP Laragon, Composer, Node/npm, MySQL | Versi dan resolusi PATH belum diverifikasi |
| Laravel 13, Filament 5, Livewire, Tailwind | Stack rencana; paket terpasang, versi terkunci dan kompatibilitas belum terverifikasi |
| Pest (historis) | Pilihan saat inventaris 2 November; digantikan PHPUnit sesuai AGENTS.md dan keputusan pengguna 12 November 2026 |
| Hosting, G0, dataset/FK | Belum ada bukti baru dari Balai atau hasil pemeriksaan dataset/collation final |

Urutan fondasi dan fitur Kader mengikuti bagian "Kelompok fitur Kader [K-08]" serta PRD §15.4; inventaris ini tidak menyatakan implementasi atau tes sudah berjalan.

## Pembaruan inventaris F0-01 - 4 November 2026 (historis; perlu verifikasi ulang)

Catatan berikut dipertahankan sebagai riwayat, bukan bukti lingkungan saat ini. Pada 12 November 2026, pengguna meminta pengulangan dari tahap awal karena berkas bukti F0-01 tidak tersedia. Status selesai ditarik; versi dan hasil lama tidak dipakai untuk meluluskan putaran ulang.

| Item | Temuan dan status verifikasi |
|---|---|
| PHP CLI | 8.5.11, `C:\laragon\bin\php\php-8.5.11-Win32-vs17-x64\php.exe`; php.ini dari direktori sama; PHP_BINARY dan Composer membuktikan PHP Laragon digunakan |
| Composer | 2.11.1, `C:\ProgramData\ComposerSetup\bin\composer.bat`; memakai PHP 8.5.11 Laragon |
| Node/npm aktif | Node v26.3.0 dan npm 11.16.0 dari `C:\Program Files\nodejs`; Node Laragon alternatif v26.13.0 tersedia, PATH tidak diubah |
| MySQL | Klien dan binary server 8.0.30 dari Laragon; `mysqld` tidak terdeteksi berjalan, koneksi DB belum diuji |
| Root proyek | `.git` sekarang tersedia; aplikasi Laravel dan manifest/lockfile paket belum tersedia; remote private/branch/CI belum dibuktikan |
| Bukti dan tindak lanjut | Rujukan lama docs/evidence/F0-01-environment.md tidak tersedia pada 12 November 2026; ulangi F0-01 dengan bukti baru. F0-02 memverifikasi kompatibilitas, F0-04 menguji koneksi DB |

Pada catatan 4 November, F0-01 dinyatakan selesai sebagai inventaris saja; status itu tidak berlaku untuk putaran ulang 12 November. Pernyataan lama tentang belum adanya kode/build/tes adalah riwayat saat itu, bukan kondisi proyek saat ini. Scaffold dan lockfile kini tersedia, tetapi runtime, koneksi DB, build dan tes belum diverifikasi ulang. Mengulang tahap awal berarti memeriksa kondisi yang ada, bukan menghapus atau membuat ulang aplikasi.

## Inventaris ulang F0-01 - 12 November 2026

F0-01 selesai sebagai inventaris berdasarkan [bukti aktual](evidence/F0-01-environment.md). PHP/Composer menggunakan PHP Laragon; Node/npm berasal dari Windows, MySQL binary 8.0.30 tersedia dan proses mysqld terdeteksi. Koneksi DB belum diuji. npm.cmd berfungsi saat npm.ps1 diblokir execution policy. Git menolak kepemilikan direktori; branch/remote private belum diverifikasi dan konfigurasi Git tidak diubah. Tidak ada kode, migration/build atau tes aplikasi dijalankan, serta tidak ada branch/commit dibuat. F0-02/F0-03/F0-04 tetap belum selesai.
