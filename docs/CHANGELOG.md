# CHANGELOG dokumen

## 7 Desember 2026 — Prioritas Tim TPK dan status DG-2

- Pengguna memprioritaskan penyelesaian fitur Tim TPK dan menunda kelanjutan DG-2.
- Gladi bersih DG-2 dengan data sintetis menghasilkan 42 tes lulus dan 704 asersi. Pemeriksaan tampilan di Chrome belum menghasilkan bukti verifikasi.
- DG-2 tetap terbuka. Konfirmasi pengguna masih diperlukan untuk validasi PLKB (K-02), aturan periode dan koreksi penugasan (K-04), kolom dan pilihan identitas Kader (K-06), serta penggunaan format impor aplikasi sebagai acuan sementara (K-09). Saat DG-2 dilanjutkan, keputusan yang masih terbuka dikonfirmasi langsung kepada pengguna tanpa menunggu rapat Balai. Pemrosesan data nyata tetap menunggu G0.

## 21 November 2026 — Konsolidasi F7

- Audit Log Admin menerima pencarian metadata dan filter aksi. Pengujian mencakup kombinasi keduanya, pagination stabil, akses baca-saja dan NIK tersamar.
- Enam kegagalan awal regresi Kader ditelusuri ke fixture domisili di luar Bati-Bati. Fixture positif mengikuti FR-01/US-02 dan penolakan domisili baru di luar Bati-Bati diuji. Daftar hasil, batas pengujian dan temuan pertumbuhan query tersedia pada [konsolidasi F7](testing.md#konsolidasi-f7--21-november-2026).
- [Profil benchmark K-05 v1](performance.md#profil-skenario-f7-v1) disusun. Staging dan benchmark terblokir hingga hosting dan akses F0-09 tersedia. Bukti checkpoint manusia lintas modul pada F7-10 masih terbuka.
- **Pending Balai:** cakupan K-08, demo DG-4, kanal kredensial, kebutuhan ekspor/cetak, format data awal dan keputusan operasional yang masih terbuka. Penerapan retensi dan verifikasi akun DB target menunggu hosting.

## 18 November 2026 — Implementasi sintetis fitur Kader K-08

- Panel pribadi dan manajemen akun Admin tersedia di balik KADER_PANEL_ENABLED, dengan akses berbasis identitas login, NIK tersamar, audit akun, password sementara sekali tampil, dan pencabutan sesi saat reset/nonaktif.
- **Pending Balai:** keputusan tertulis K-08 pada DG-1 serta demo DG-4 untuk menentukan kanal aman penyerahan password sementara, kebutuhan ekspor/cetak dan format impor data awal. Feature flag tetap mati secara default.

## 17 November 2026 - F6 Admin: Register dan dashboard selesai teknis

- F6-01/F6-02/F6-06 selesai teknis lokal: lima submenu Register baca-saja dengan filter periode, masking NIK, lokasi kelompok, urutan stabil dan pengecualian pembatalan; dashboard database dengan enam penghitung, grafik lima jenis, tabel pembaca layar dan daftar terbaru. Akses Admin aktif ditegakkan pada resource dan widget Livewire.
- Verifikasi: suite MySQL 797 passed/8018 assertions, 4 browser opt-in skipped, exit 0; tes F6 final 5 passed/83 assertions; Chrome F6 1 passed/10 assertions pada desktop 1440x1000 dan mobile Admin 390x844. Screenshot diperiksa; keyboard hanya smoke check. Pint --dirty --format agent lulus. Review independen tidak menemukan cacat kode; cakupan penghitung bukan nol diperkuat. Bukti dan batas di testing.md bagian F6.
- Pending Balai: DG-1/DG-2/DG-3, K-08 dan demo DG-4, kebutuhan ekspor/cetak, kanal password sementara dan format impor awal. Fitur Kader tetap kelompok K-08; tidak ditandai selesai atau ditunda tanpa keputusan tertulis.
- Tidak ada perubahan skema/dependensi, deployment, impor nyata atau penutupan G0. Perubahan login/tema yang sudah ada di workspace dipertahankan. Hasil lokal bukan benchmark staging atau sertifikasi aksesibilitas.

## 17 November 2026 - F5-01 sampai F5-09 selesai teknis; DG-3 pending Balai

- Lima jenis kelompok memakai tabel/model/constraint/policy F1 dan schema/table bersama, dengan jenis dikunci dari kelas submenu. Form tambah/ubah halaman penuh, hierarki/status wilayah, peringatan nama serupa, kode SIGA manual unik dan koreksi beralasan tersedia. Nonaktif/delete menjaga keanggotaan dan histori.
- Keanggotaan maksimal satu Poktan aktif per Kader, dapat bersamaan dengan tugas Wilayah. Transfer H-1, pengakhiran, koreksi periode dan pembatalan Admin beralasan memakai lock Kader lalu kelompok berurutan ID serta audit atomik. Entri batal mempertahankan relasi/tanggal, tanpa delete/restore; scope aktif/konflik mengecualikannya.
- `balai:import-poktan` memuat kelompok/keanggotaan melalui service yang sama, default dry-run, commit seluruh berkas valid, idempoten dan laporan tanpa nilai pribadi. Pemetaan nomor RW/RT dan cara pakai dicatat pada `import_data_awal.md`; tidak membuat akun atau memproses sumber nyata.
- Review dan tes negatif menutup pembukaan kembali anggota pada kelompok nonaktif, pemilihan RT baru di bawah RW nonaktif, serta snapshot lama MySQL saat transfer/koreksi/impor menunggu lock. Validasi kritis dan konteks audit memakai current read. Dua regresi konkurensi dibuktikan gagal sebelum perbaikan; suite final mencakup 12 urutan dua proses MySQL dengan barrier dan bukti lock-wait.
- Suite penuh final **792 passed / 7928 assertions, 3 skipped**, exit 0; Chrome F5 terpisah **1 passed / 10 assertions**; sesudah tambahan assertion peringatan nama sama/kode berbeda **1 passed / 55 assertions**, tanpa perubahan kode produk setelah suite penuh. Build aset dan formatter eksplisit lulus; `--dirty` tertahan ownership Git. [Bukti aktual dan batas](testing.md#f5---kelompok-dan-keanggotaan-poktan-17-november-2026).
- **Pending Balai / DG-3:** demo, pengesahan K-03/K-04, format kode SIGA resmi, daftar pilihan PLKB dan kesesuaian sumber/peta kolom K-09. G0, DG-1/DG-2/K-08, hosting dan keputusan operasional tetap terbuka. Register/agregat dashboard tetap F6; tidak ada migration/dependensi baru, CI baru, commit/push/merge atau deployment.

## 16 November 2026 - F4-01 sampai F4-10 selesai teknis; DG-2 pending Balai

- Identitas Kader tambah/ubah/detail halaman penuh, domisili nasional bertingkat, koreksi NIK beralasan dengan masker/HMAC dan perlindungan delete histori tersedia. Penugasan PPKBD/Sub PPKBD memiliki riwayat/filter, pergantian/pemindahan H-1 atomik, koreksi periode, pengakhiran dan pembatalan beralasan tanpa menghilangkan histori. Constraint F1/policy/transaksi/audit dipakai kembali; tidak menambah migration atau dependensi.
- `balai:import-kader` menyediakan identitas/penugasan CSV dengan dry-run default, commit seluruh berkas valid, pengulangan idempoten dan laporan tersanitasi; tidak membuat akun login. Normalisasi NIK sebelum lookup, nomor RW ternormalisasi dan validasi periode sebelum melewati riwayat identik ditutup dengan regresi red-green.
- [Bukti per-task dan perintah aktual](testing.md#f4---identitas-kader-dan-penugasan-wilayah-16-november-2026): checkpoint suite penuh **758 passed/7399 assertions, 2 skipped**, paket akhir F4 **30 passed/485 assertions**, Chrome lokal terpisah **1 passed/10 assertions**, Pint dan build exit 0. Enam skenario dua Admin memakai dua proses MySQL/barrier dan bukti lock-wait nyata; review teknis akhir tanpa temuan Critical/Important tersisa. Delegasi pengguna sejak F1-10 tetap berlaku; tidak mengarang review manusia atau persetujuan Balai baru.
- **Pending Balai:** demo DG-2 F3+F4, konfirmasi baseline K-04/K-06 termasuk nilai pilihan jenis kelamin, dan format sumber/peta kolom impor K-09. `Laki-laki/Perempuan` adalah baseline developer yang diuji, bukan daftar resmi yang telah disahkan. Sumber nyata tetap setelah G0; K-08, hosting, UAT dan gerbang lain tetap terbuka.
- F4-01 sampai F4-10 dicentang berdasarkan bukti teknis; fase F4+DG-2 belum ditutup. Pemeriksaan UI lokal terbatas pada alur Admin desktop/sempit, label dan fokus; locale/tema global existing serta konsolidasi UX tetap diperiksa pada F7-05. Tidak commit/push/merge/deploy atau mengubah perubahan UI awal pengguna.

## 15 November 2026 - F3-01 sampai F3-07 selesai; keputusan Balai pending

- Pengguna mengonfirmasi cakupan F3-01–F3-07 dan mendelegasikan pengerjaan berurutan hingga selesai tanpa menunggu instruksi antar-task. Implementasi memakai fondasi model/constraint/policy/audit F1: CRUD PLKB halaman penuh, penugasan M:N bertanggal, akhir/batal beralasan, perlindungan nonaktif/delete dan histori yang tetap utuh.
- Command `balai:import-plkb` untuk identitas dan penugasan memakai service domain, dry-run default, commit seluruh berkas valid, matching idempoten, laporan nomor baris/field tanpa nilai pribadi serta aktor audit `system:import`. Cara pakai/pemetaan prototipe dicatat di `import_data_awal.md`; tidak memproses identitas nyata atau membuat akun development.
- Checkpoint integrasi **729 passed/6913 assertions**, satu browser opt-in dilewati; Chrome lokal terpisah **1 passed/10 assertions** dan screenshot desktop/mobile/fokus diperiksa. Setelah temuan feedback dialog terakhir diperbaiki, paket regresi F3 **22 passed/365 assertions**; Pint eksplisit dan build aset exit 0. [Bukti per-task, perintah, review dan batas](testing.md#f3---plkb-dan-penugasan-desa-15-november-2026).
- Review menutup pembacaan snapshot lama MySQL pada impor, konteks redaksi parent dan feedback dialog error/konflik. Mutasi/audit tetap atomik; dialog yang sudah mounted mencapai validasi backend terkini, tanpa memperluas hak akses. Tidak ada temuan Important/Critical tersisa pada review akhir.
- **Pending Balai:** daftar resmi jabatan/status kepegawaian/pangkat/pendidikan, konfirmasi baseline K-02/K-04 dan kesesuaian sumber/peta kolom operasional setelah G0. Teks tervalidasi mengikuti baseline; tidak membuat enum resmi atau menganggap fixture sintetis sebagai data sumber.
- DG-1/K-08/metrik adopsi, G0/F0-11, hosting F0-09 dan keputusan operasional tetap terbuka. DG-2 menunggu F4. Tidak ada migration/dependensi baru, CI baru, commit/push atau deployment.

## 15 November 2026 - F2-01 sampai F2-06 selesai; DG-1 pending Balai

- Importer checksum/idempotent, referensi nasional baca-saja, CRUD RW/RT tervalidasi/audit dan pengujian MySQL/Livewire selesai. Suite penuh final **709 passed/6567 assertions**, Pint fallback eksplisit dan build aset exit 0. Impor development dua kali pada 15 November 2026 mempertahankan **91.599 referensi**; audit impor 1 → 2, akun tetap 0. [Bukti per-task, perintah, hasil dan batas](testing.md#f2---wilayah-nasional-dan-rwrt-15-november-2026).
- Pengguna mendelegasikan F2-01 sampai F2-06 untuk dikerjakan berurutan hingga selesai tanpa checkpoint tambahan; tes negatif, review teknis dan bukti aktual tetap wajib. Ini bukan persetujuan formal Balai/G0.
- Snapshot referensi prototipe tetap c2eff0881e3c75b8822f8c84ea9d23affc11aadb, checksum SQL c4c3396d9380d4edee072af1d9dff83573b574d7cd00a6562cf82e200e954031. Ketidaksesuaian metadata keputusan resmi pada README/header SQL tidak diselesaikan dengan asumsi; verifikasi kesesuaian referensi resmi sebelum impor operasional tetap pending.
- **Pending Balai / DG-1:** demo bersama Balai belum dilaksanakan; keputusan tertulis K-08 dan metrik adopsi PRD §16.4 belum tersedia. Kecamatan 63.01.05/14 desa dan zona Asia/Makassar tetap mengikuti konfirmasi F0-10/F0-12, untuk dikonfirmasi kembali pada demo. Belum ada keputusan menunda atau mengaktifkan fitur pribadi Kader.
- G0, bukti permintaan F0-11, hosting F0-09 dan keputusan operasional lain tetap terbuka. Referensi geografis publik tidak memuat identitas Kader/PLKB; seluruh tes domain menggunakan fixture sintetis.

## 15 November 2026 - prioritas CRUD dan fitur website

- Atas instruksi pengguna, tasks.md memprioritaskan F2 wilayah/RW/RT, F3 PLKB, F4 Kader/penugasan, F5 kelompok/keanggotaan, F6 Admin, lalu fitur Kader bersyarat K-08 sebelum F7/F8. ID, checkbox, bukti dan dependensi tetap dipertahankan.
- Pengerjaan dikelompokkan per alur kecil lengkap dengan komponen standar Filament, keamanan/audit dan tes terarah; suite penuh pada checkpoint integrasi sebelum keluar fase. Fondasi audit/monitoring digunakan kembali.
- Operasional yang memerlukan hosting tetap terbuka sampai lingkungan tersedia; tidak menghalangi pengembangan sintetis dan tidak membebaskan gerbang produksi atau G0. Keputusan formal K-08 tetap kewenangan Balai.
- Ringkasan status F1 diselaraskan dengan checkbox dan bukti F1-14/F1-15 yang sudah tercatat. Tidak mengubah API, skema, kode, dependensi atau persyaratan PRD.

## 15 November 2026 - F1-15 observabilitas tanpa SDK tambahan

- Melanjutkan berdasarkan instruksi pengguna sampai selesai: pelacakan error menggunakan feed JSON harian yang dibaca collector log terpusat, tanpa perubahan dependensi. Stack contoh `daily,errors`, feed minimal error, retensi maksimum 14 file per channel, locking dan permission file baru `0600`.
- Pelaporan exception Laravel hanya menyimpan pesan tetap dan jenis/file/baris; pesan mentah, trace/argumen, custom context serta request tidak dikirim. Log eksplisit tetap wajib tanpa PII bebas dan melewati penyaring existing. Diagnostik disederhanakan untuk mencegah bocornya form/SQL/secret.
- Runbook deployment memuat konfigurasi staging/produksi, collector/alert, monitor HTTPS `/up`, smoke sintetis, simulasi gagal/pulih staging serta batas bukti. Hosting/layanan belum tersedia: tidak mengklaim collector/monitor aktif, SLA, kesiapan produksi, penutupan G0 atau task backup.
- Bukti pengujian dan batas verifikasi dicatat pada bagian F1-15 di `testing.md`; tidak melakukan deployment, membuat kredensial operasional, commit atau push.
- Suite MySQL final setelah formatter: **688 passed (6297 assertions)**, exit 0, 398.84s; F1-15 dicentang. False positive tes kontak pendek pada timestamp direproduksi lalu diperbaiki tanpa mengubah redaktor produksi; review teknis terpisah tanpa temuan. Aktivasi layanan target tetap F7/F8.

## 12 November 2026 - F0-07 dipublikasikan; tes CI gagal dan akses log tertahan

- Setelah persetujuan pengguna, membuat tujuh commit per tugas F0-01 sampai F0-07 dan push branch fase/F0-07-ci, tanpa merge main. Head publikasi ddef531; .env/.env.testing tidak dimasukkan. Normalisasi LF/spasi akhir bukti serta staging template diperbaiki sebelum commit, tanpa menulis ulang riwayat.
- [Run GitHub pertama 43147099320](https://github.com/imda23/sikad_balai_batibati/actions/runs/43147099320): PHP formatting success, Composer audit success, PHPUnit and assets failure pada langkah Run PHPUnit. Hasil lokal tetap 6 passed/29 assertions; tidak dianggap kelulusan hosted CI.
- Akses API kemudian HTTP 401 dan git fetch gagal Authentication failed/Invalid username or token. Integrasi GitHub tersedia tetapi belum terpasang/terhubung. Detail tes dan diagnosis menunggu autentikasi yang diperbarui atau log pengguna; tidak membuat fix berdasarkan dugaan atau melemahkan tes.
- [Bukti F0-07](evidence/F0-07-ci.md) memuat hash/run/job dan batas hasil. F0-07 tetap belum dicentang. Catatan hasil dibuat lokal setelah akses remote ditolak; tidak ada merge atau perubahan G0/K-08.

## 12 November 2026 - F0-07 konfigurasi CI siap lokal, run GitHub pending

- Membuat .github/workflows/ci.yml: job format, PHPUnit/build dengan service MySQL 8.0.30 dan audit independen. Memakai PHP 8.5, Composer 2.11.1, Node 26, lockfile, permissions contents:read, checkout tanpa credential persisten dan action SHA terverifikasi dari API rilis resmi.
- Membuat .github/dependabot.yml untuk PR pembaruan mingguan Composer/npm/Actions; tanpa auto-merge atau perubahan dependency aplikasi. Aktivasi menunggu konfigurasi tersedia pada default branch.
- Lokal: Pint --repair --format agent passed (exit 0, tanpa perubahan PHP), composer validate valid, composer audit --locked JSON advisories/abandoned kosong, PHPUnit 6 passed/29 assertions. YAML berhasil diparse dan review AI tidak menemukan Critical/Important/Minor. [Bukti dan batas pemeriksaan](evidence/F0-07-ci.md).
- F0-07 tetap belum dicentang: belum ada commit/push/run workflow GitHub. Hasil lokal tidak diklaim sebagai CI passed. Tidak membuat credential produksi, migration, perubahan DB/source/dependency, commit/push atau keputusan G0/K-08.

## 12 November 2026 - F0-06 build assets dan server HTTP lokal

- Menjalankan npm.cmd run build: exit 0, Vite 7.3.7, 61 modul, manifest/CSS/JS tersedia di public/build. Tidak install/update paket, mengubah source/config aplikasi atau lockfile. npm.cmd dipakai tanpa mengubah execution policy PowerShell.
- Menjalankan Artisan server loopback port 8001 dengan --env=testing, flag Kader true hanya pada proses, no-reload dan tries=1. Halaman awal dan kedua login HTTP 200; semua 12 CSS/JS lokal yang dirujuk serta 7 font lokal juga 200. Tidak melakukan login/aksi Livewire atau membaca data pribadi.
- Server uji dihentikan dan socket membuktikan port sudah tidak mendengarkan. Build output tetap diabaikan Git; git diff --check exit 0 dengan peringatan CRLF/LF. [Bukti lengkap F0-06](evidence/F0-06-assets.md); README berisi perintah Windows yang benar-benar diuji.
- F0-06 selesai, F0 belum lulus. Tidak menjalankan PHPUnit/Pint ulang karena tidak ada perubahan source; hasil suite terbaru tetap F0-05 (6 tes/29 assertion). HMR, composer run dev, browser visual/JS, CI dan keamanan F1 belum terbukti. Tidak ada migration, commit/push, perubahan G0 atau keputusan K-08.

## 12 November 2026 - F0-05 fondasi dua panel Filament

- Memakai Filament 5.11.1/Livewire 4.4.8 terpasang dan dokumentasi versi via Laravel Boost; membuat KaderPanelProvider/config balai/PanelFoundationTest dengan Artisan tanpa install/update dependency. Admin tetap /admin, Kader /kader; provider Kader hanya meregistrasikan panel saat flag config true.
- Memisahkan discovery Admin ke App\Filament\Admin dan Kader Pages/Widgets ke App\Filament\Kader, tanpa Resources di panel Kader. KADER_PANEL_ENABLED default false pada config/template; ini bukan penundaan K-08 oleh Balai. Local environment/User tidak diubah.
- Tes sebelum implementasi: 2 gagal assertion missing Kader route/registry, 1 lulus. Sesudah implementasi: 3 passed/21 assertions. Pint --dirty --format agent exit 0; suite setelah formatter 6 passed/29 assertions. Route:list flag aktif menampilkan tiga rute Kader, flag mati tidak ada; guest HTTP juga membuktikan 404.
- Review AI read-only tidak menemukan Critical/Important/Minor; bukan checkpoint manusia F1. [Bukti red/green, generator, route-list dan batas keamanan](evidence/F0-05-panels.md). F0-05 ditandai selesai hanya sebagai fondasi; F0 belum lulus.
- Login masih bawaan Filament; role/status/flag canAccessPanel, Policies, username, throttle, remember-me, forced change, sesi dan IDOR/Livewire autentikasi belum diimplementasikan/diuji. F1 tetap mensyaratkan review manusia. Tidak membuat akun/model/migration, membaca data pribadi, commit atau push.

## 12 November 2026 - F0-04 MySQL development/testing dan tes koneksi

- Mempertahankan development db_sikad_balai; koneksi MySQL 8.0.30 loopback dibuktikan lewat metadata Laravel Boost. Membuat db_sikad_balai_testing kosong tanpa migration/seeder/salinan data development; metadata akhir testing nol tabel.
- Default koneksi dan template memakai MySQL. Membuat .env.testing lokal yang diabaikan Git dengan kredensial di memori/key testing tersendiri, serta .env.testing.example tanpa rahasia. .env development tidak diubah.
- Tes DatabaseConnectionTest dibuat dengan Artisan dan dijalankan sebelum perubahan: gagal expected mysql/actual sqlite. Setelah konfigurasi berhasil 1 tes/6 assertion. Pemeriksaan environment proses tercemar menemukan env force=true belum mengalahkan $_SERVER; berdasarkan paket terpasang mengganti empat target XML menjadi server variables.
- Pemeriksaan ulang dengan APP_ENV=production, DB_CONNECTION=sqlite, DB_DATABASE development dan DB_URL development menghasilkan suite 3 passed/8 assertions, exit 0. Pint --dirty --format agent exit 0 memperbaiki line ending dua file PHP; tes dijalankan ulang sesudahnya.
- Review AI read-only melalui requesting-code-review tidak menemukan Critical/Important/Minor; bukan pengganti review manusia area kritis domain. [Bukti lengkap red/green, output dan batas cakupan](evidence/F0-04-mysql.md).
- F0-04 selesai; F0 belum lulus. CI/dua panel/constraint/konkurensi belum diuji. Tidak membaca data pengguna, mengubah dependency, membuat commit/push atau meluluskan G0/K-08.

## 12 November 2026 - F0-03 repository private terverifikasi

- Pengguna memberikan URL repository imda23/sikad_balai_batibati. Origin sudah terkonfigurasi dan cocok; git remote get-url origin exit 0. Tidak menambah/mengganti remote.
- GitHub API anonim mengembalikan 404; pembacaan ulang memakai kredensial Git tersimpan mengonfirmasi full_name=imda23/sikad_balai_batibati, private=true, visibility=private dan default_branch=main. Token hanya dipakai di memori, tidak ditampilkan/disimpan.
- Memperbarui [bukti F0-03](evidence/F0-03-repository.md), README dan tasks; F0-03 kini selesai berdasarkan bukti lokal dan metadata private. Catatan menunggu remote sebelumnya dipertahankan sebagai riwayat. Fase F0 belum lulus.
- Tidak mengubah visibility GitHub, safe.directory, ownership atau dependency/kode aplikasi; tidak membuat commit/push. Berikutnya F0-04 untuk koneksi serta pemisahan MySQL development/testing.

## 12 November 2026 - F0-03 perlindungan repository lokal; remote menunggu

- Git berhasil di luar sandbox; penolakan ownership berasal dari identitas sandbox. Membuat branch fase/F0-03-repository tanpa mengubah safe.directory/ownership/PATH atau membuat commit/push.
- Mempertahankan scaffold dan .env.example; enam field rahasia template kosong/null. Memperluas .gitignore untuk environment, key/kredensial/password sementara, sumber impor/spreadsheet, dump dan backup. git check-ignore diuji sebelum/sesudah; template tetap tidak diabaikan.
- git ls-files menghasilkan 153 path tanpa kecocokan nama sensitif yang diperiksa; ini pemeriksaan nama, bukan pemindaian isi/histori. git diff --check exit 0 dengan peringatan normalisasi CRLF/LF. [Bukti lokal, perintah dan batas pemeriksaan](evidence/F0-03-repository.md).
- Remote belum terkonfigurasi dan gh tidak tersedia. Meminta URL/tujuan repository kepada pengguna; status private belum dapat dibuktikan. F0-03 tetap belum selesai, bukan passed penuh. Tidak mengubah dependency/kode aplikasi/.env atau menjalankan migration/tes fitur.

## 12 November 2026 - F0-02 verifikasi stack lokal

- Menggunakan skill filament-development, filament-pro dan testing-best-practices serta dokumentasi versi melalui Laravel Boost. Mempertahankan versi terkunci tanpa mengubah dependency/config/kode aplikasi.
- 148 paket Composer cocok versi lockfile; composer check-platform-reqs dan composer validate --no-check-publish exit 0. Paket frontend inti cocok lockfile; Node 26.3.0 memenuhi engines Vite/plugin. Artisan Laravel 13.39.0 dan PHPUnit 12.5.43 berjalan pada PHP Laragon 8.5.11.
- Perintah php vendor/phpunit/phpunit/phpunit tests/Unit/ExampleTest.php menghasilkan OK (1 test, 1 assertion), exit 0. Ini hanya bukti runner; tes contoh tautologis bukan bukti fitur/domain. php -m membuktikan ekstensi native termasuk intl/pdo_mysql; Pint --help diperiksa tanpa menjalankan formatter.
- [Bukti aktual dan batas pemeriksaan](evidence/F0-02-stack.md) mencatat constraint, sumber dokumentasi, output, peringatan Git serta kegagalan awal encoding Python/quoting PHP dan pemeriksaan penggantinya. F0-02 ditandai selesai untuk lokal; build, DB MySQL, dua panel, CI dan hosting tetap belum terbukti. Tidak ada branch/commit dibuat.

## 12 November 2026 - F0-01 inventaris ulang dengan bukti baru

- Menjalankan inventaris CLI: PHP Laragon 8.5.11, Composer 2.11.1 memakai PHP tersebut, Node v26.3.0/npm 11.16.0 Windows dan binary MySQL Laragon 8.0.30. Proses mysqld terdeteksi; koneksi DB belum diuji.
- npm.ps1 ditolak execution policy; npm.cmd --version berhasil tanpa mengubah policy. Git/Composer melaporkan dubious ownership; tidak mengubah safe.directory/ownership/PATH atau membuat branch/commit. Status Git dan private repository tetap belum terverifikasi.
- Menyimpan perintah, keluaran aktual (SID disamarkan), exit code batch dan batas bukti pada [evidence/F0-01-environment.md](evidence/F0-01-environment.md). Hanya F0-01 ditandai selesai; tugas lain dan exit F0 tetap belum selesai. README diselaraskan.
- Tidak mengubah kode aplikasi/dependency/config, membaca .env, menjalankan migration/build/PHPUnit atau mengakses data pribadi. Kompatibilitas paket dan koneksi DB tetap tugas F0-02/F0-04; G0 dan K-08 tidak berubah.

## 12 November 2026 - PHPUnit, pembaruan README dan pengulangan F0

- Pengguna menetapkan AGENTS.md sebagai acuan tes: gunakan PHPUnit. Keputusan ini menggantikan pilihan Pest pada 2 November 2026; entri lama tetap menjadi riwayat, bukan aturan aktif. PRD, testing, tasks, architecture dan README diselaraskan tanpa mengubah kebutuhan/AC atau skema.
- README diperbarui berdasarkan berkas yang tersedia: scaffold Laravel, provider Admin, manifest/lockfile, dependency dan tes contoh. Versi lockfile dicatat sebagai versi terkunci, bukan bukti runtime/kompatibilitas. Provider Kader/config balai belum tersedia, discovery Admin masih bawaan, phpunit.xml masih SQLite dan CI belum tersedia pada folder .github; verifikasi serta penyesuaiannya tetap tugas F0 terkait.
- Pengguna meminta pengulangan tahap awal karena docs/evidence/F0-01-environment.md tidak tersedia. Status selesai F0-01 ditarik dan checklist dikembalikan belum selesai. Catatan 4 November dipertahankan sebagai historis; inventaris/versi/hasilnya tidak dipakai untuk meluluskan putaran ulang. Aplikasi yang ada tidak dihapus atau dibuat ulang.
- Perubahan hanya dokumentasi. Tidak ada dependency/config/kode aplikasi diubah, migration/build/tes aplikasi dijalankan, atau tugas F0 dinyatakan selesai. Pengulangan inventaris CLI/koneksi DB akan menghasilkan bukti baru; G0 dan keputusan K-08 tetap terbuka.

## 4 November 2026 - F0-01 inventaris lingkungan lokal (historis)

> Status selesai pada entri ini ditarik pada 12 November 2026 karena berkas bukti tidak tersedia; lihat keputusan pengulangan F0 di atas.

- Memverifikasi PHP CLI Laragon 8.5.11 dan php.ini/PHP_BINARY; Composer 2.11.1 memakai PHP tersebut. Node aktif 26.3.0/npm 11.16.0 berasal dari instalasi Windows; Node Laragon alternatif 26.13.0 tersedia. PATH tidak diubah.
- Memverifikasi klien dan binary server MySQL Laragon 8.0.30. Proses mysqld tidak terdeteksi; koneksi DB belum diuji dan tetap tugas F0-04. Kompatibilitas paket tetap tugas F0-02.
- Menyimpan perintah/keluaran dan batas bukti pada `docs/evidence/F0-01-environment.md` (rujukan historis; berkas tidak tersedia saat peninjauan ulang), memperbarui README/inventaris tasks.md serta menandai hanya F0-01 selesai. F0 berstatus berjalan; gerbang fase belum lulus. Inventaris 2 November dipertahankan sebagai catatan historis.
- Pemeriksaan ini tidak memasang paket, mengubah konfigurasi lingkungan atau menjalankan tes aplikasi/build/migration. Tidak ada commit/PR dibuat.

## 3 November 2026 - pemeriksaan akhir konsistensi dokumentasi

- Memperjelas T-28: contoh H/H+1 memakai tanggal historis, dengan H+1 maksimal hari ini zona Balai; tidak memberikan pengecualian penjadwalan masa depan atau mengubah K-04.
- Memisahkan tanggung jawab pemeriksaan izin/kepemilikan objek pada Policies/Gates dari penyaringan query daftar/detail/agregat melalui scope. Keduanya tetap wajib; Policy tidak otomatis menyaring query.
- Memperjelas prioritas T-77: kontrol repository/rahasia dan prosedur terkait tetap P0; hasil composer audit tetap dicatat terpisah pada T-42 P1.
- Menyelaraskan catatan performance.md dengan browser sasaran dan baseline uji K-05; perangkat minimum serta komitmen provider tetap menunggu konfirmasi.
- Pemeriksaan struktur delapan dokumen sebelum perubahan: 92 ID skenario tes dan 96 ID tugas/gerbang tercakup pada 47 baris keterlacakan; seluruh bukti masih Belum ada dan checkbox implementasi belum dicentang. Pemeriksaan Python terhadap ID, tautan berkas lokal, pasangan code fence dan jumlah kolom tabel berhasil (exit 0). Ini pemeriksaan dokumentasi, bukan hasil tes aplikasi/benchmark/MySQL/UAT.
- Pemeriksaan status Git ditolak oleh pemeriksaan kepemilikan direktori (dubious ownership); konfigurasi Git tidak diubah. Tidak ada commit dibuat.

## 3 November 2026 - keputusan pengguna: aksesibilitas dasar MVP

- Pengguna memilih A: checklist dasar keyboard, fokus terlihat/tidak terjebak, label/error jelas, status bukan warna saja dan layout responsif; tidak menambahkan target standar/sertifikasi formal pada MVP.
- PRD NFR-07, design_system, architecture, F7-05, matriks NFR-07 dan AC F-11 diselaraskan. Checklist tetap wajib diuji dan temuan penghalang alur utama diperbaiki; default Filament bukan bukti passed. Perluasan standar formal memerlukan perubahan kebutuhan tersendiri, bukan keputusan terbuka yang memblokir MVP saat ini.
- Baseline pengguna, bukan persetujuan UAT Balai atau klaim sertifikasi. Hanya dokumentasi; implementasi/tes UI/aplikasi belum dijalankan, checkbox tetap belum selesai.

## 3 November 2026 - keputusan pengguna: melengkapi rencana tes kebutuhan jelas

- Pengguna memilih A: lengkapi rencana tes sekarang tanpa mengubah kebutuhan. Tambahkan T-66–T-79 untuk Kader tanpa tugas aktif, delete/dependensi/histori, pengakhiran PLKB aktual, koreksi kode+audit, race anggota/nonaktif kelompok, password sementara sekali tampil, provisioning Admin, retensi audit, CSRF/XSS/SQLi, N+1/pagination, alert/monitoring, repo/rantai pasok, impor per template dan pemeriksaan privasi/insiden.
- AC T-24/T-25 (validasi/CRUD PLKB) dan F-11 (keyboard/label/status/responsif) diperinci berdasarkan aturan yang sudah ada. Matriks terpusat dan cara memakai tasks diselaraskan; rencana tes bukan fitur baru atau bukti passed.
- Detail yang masih perlu keputusan tetap pending: dukungan/keputusan 2FA, kanal password, rotasi/retensi versi kunci, kebijakan privasi/retensi nonaktif dan penelaahan Balai, vendor/kanal monitoring, pemetaan impor yang belum lengkap serta target aksesibilitas formal. Tidak menetapkan standar hukum/SLA/angka query/format SIGA baru atau menganggap konfigurasi yang belum ada sudah teruji.
- Seluruh skenario tetap planned; bukti matriks tetap Belum ada. Tidak ada kode/migration, tes aplikasi/MySQL, benchmark, restore, UAT atau pesan ke pihak lain dijalankan; checkbox implementasi tetap belum selesai.
- Verifikasi aktual PowerShell here-string ke Python exit 0: `PASS: 14 new test plans T-66..T-79 with detailed AC; all 81 T cases + 11 Filament cases remain planned.` Matriks 47 baris merujuk seluruh 96 ID tugas/gerbang dan 92 ID tes tanpa ID hilang/tidak dikenal; checkbox dibandingkan snapshot sebelumnya tetap sama, bukti tetap Belum ada, tabel/fence Markdown valid. Ini pemeriksaan dokumentasi, bukan eksekusi rencana tes aplikasi.

## 3 November 2026 - keputusan pengguna: sesi setelah ganti password sukarela

- Pengguna memilih A: pertahankan sesi yang digunakan setelah regenerasi ID sesi dan commit password+audit, cabut seluruh sesi lain akun tersebut; ID lama ditolak dan pengguna lain tidak terdampak.
- PRD FR-08, security, architecture, desain, F1-07 dan AC T-65 diselaraskan; matriks tetap memakai T-65. Idle 30 menit/tanpa remember-me berlaku. Audit/validasi gagal tidak merevokasi; pembersihan storage pascacommit gagal tetap tidak membuka akses sesi lain/ID lama.
- Ini khusus perubahan sukarela sesi normal, bukan reset/pemulihan darurat yang tetap login baru/forced change. Rancangan driver/paket direview manusia sebelum implementasi.
- Baseline pengguna, bukan persetujuan formal Balai. Hanya dokumentasi; implementasi/tes aplikasi belum dijalankan, tidak menambah ID tes atau menandai checkbox selesai.

## 3 November 2026 - keputusan pengguna: verifikasi password lama dua role

- Pengguna memilih A: perubahan password sendiri pada sesi normal oleh Admin maupun Kader mewajibkan password lama benar, password baru minimal 12 karakter dan konfirmasi. Scope akun dari autentikasi; request dimodifikasi/IDOR ditolak tanpa mutasi atau kebocoran rahasia.
- PRD FR-08, security, architecture, desain, F1-07 dan T-65 diselaraskan; matriks US-13/US-18/NFR-06/K-07 diperbarui. Fitur pribadi Kader tetap K-08, fondasi sintetis tetap diuji; forced change password sementara dibedakan dari perubahan sukarela.
- Tidak menetapkan perubahan kebijakan sesi pascaganti password dari pilihan ini. Baseline pengguna, bukan persetujuan formal Balai. Hanya dokumentasi; kode/tes aplikasi belum dijalankan, checkbox tetap belum selesai.

## 3 November 2026 - keputusan pengguna: revokasi sesi pemulihan Admin

- Pengguna memilih A: recovery Admin darurat mencabut semua sesi lama akun terkait, mewajibkan login baru dengan password sementara dan forced change sebelum fitur; pengguna lain tidak terdampak. Persetujuan tertulis offline tetap wajib, tanpa endpoint publik/role baru.
- PRD FR-08, security, architecture, F1-12, backup/recovery dan T-64 diselaraskan; matriks keterlacakan US-18/NFR-06 diperbarui. Audit gagal rollback tanpa revokasi; bila pembersihan storage sesi setelah commit gagal, mekanisme backend tetap menolak sesi lama, termasuk form ganti password. Detail driver/paket direview sebelum implementasi.
- Celah recovery Admin kini punya rencana tes bernomor, bukan berarti sudah diimplementasikan/diuji atau bukti persetujuan tersedia. Tidak membuat password/kunci nyata. Hanya dokumentasi; tes aplikasi belum dijalankan, checkbox tetap belum selesai.

## 3 November 2026 - keputusan pengguna: matriks keterlacakan terpusat

- Pengguna memilih A: satu matriks kebutuhan/US → tugas → tes → bukti di testing.md, dirujuk PRD §12 dan cara memakai tasks. Meliputi 18 US/10 FR, 13 NFR, 11 keputusan K serta G0/DG-1–DG-4.
- Pemetaan membedakan rencana tes bernomor, prosedur manual dan cakupan parsial/celah. Seluruh bukti hasil/keputusan masih Belum ada; tidak mengubah status implementasi/tes atau mengesahkan keputusan Balai.
- Celah eksplisit antara lain penghapusan identitas/histori, pengakhiran PLKB, audit sukses koreksi kode/race nonaktif kelompok, sekali tampil password sementara, Kader tanpa tugas, recovery Admin/2FA, retensi audit, tes CSRF/XSS/SQLi rinci, aksesibilitas, N+1, privasi/insiden dan alert operasional. Rincian/bukti ditutup pada tugas terkait sebelum Done, bukan diasumsikan dari ID umum.
- Hanya dokumentasi; tidak menambah fitur/ID tes/tugas, tidak menjalankan tes aplikasi/MySQL/benchmark/restore/UAT, checkbox tetap belum selesai.
- Verifikasi aktual: pemeriksaan Python melalui PowerShell exit 0. `PASS: 47 rows map all 96 task/gate IDs and 76 test IDs (65 T + 11 Filament); no unknown/unmapped IDs.` Seluruh 18 US/10 FR/13 NFR/11 keputusan/5 gerbang terpetakan sebagai rencana, bukti tetap Belum ada dan celah parsial eksplisit. Pemeriksaan tautan anchor, struktur tabel/fence juga berhasil; bukan bukti tes aplikasi lulus.

## 3 November 2026 - keputusan pengguna: perlindungan audit database wajib

- Pengguna memilih A: perlindungan Audit Log pada aplikasi dan database sama-sama wajib, bukan bersyarat dukungan hosting. Runtime hanya INSERT/SELECT pada audit_logs tanpa UPDATE/DELETE/DDL/kemampuan menonaktifkan pengaman, atau trigger setara yang terbukti menolak mutasi runtime.
- PRD FR-10, skema §4.14, security, architecture, F0-09/F1-10/F7-09, deployment guide dan T-38 diselaraskan. Kredensial migration/restore/pemeliharaan terpisah dari aplikasi; verifikasi awal dan hosting target. Ketidakmampuan hosting menjadi blocker untuk keputusan, bukan fallback model-only diam-diam.
- Retensi minimal dua tahun dan pemeliharaan terotorisasi tetap berlaku; tidak mengklaim proteksi terhadap DBA berwenang penuh atau membuat fitur hapus audit UI. Baseline pengguna, bukan persetujuan formal Balai/pilihan vendor hosting.
- Hanya dokumentasi; belum ada konfigurasi akun/trigger/kode atau tes aplikasi/MySQL dijalankan, checkbox tetap belum selesai.

## 3 November 2026 - keputusan pengguna: constraint role dan identitas akun

- Pengguna memilih A: backend dan CHECK database menegakkan Admin tanpa kader_id/Kader wajib kader_id, disertai FK dan UNIQUE satu akun per identitas. Berlaku saat flag Kader aktif maupun mati.
- PRD FR-08, skema users §4.13, arsitektur, keamanan, F1-03/F1-04 dan T-63 diselaraskan. Constraint tidak menggantikan otorisasi; tidak ada tambah Admin UI atau pemindahan role/ownership melalui request dimodifikasi.
- Enforcement MySQL wajib dibuktikan; ketidakcocokan dilaporkan untuk keputusan, bukan fallback diam-diam. Baseline pengguna, bukan persetujuan formal Balai. Hanya dokumentasi; migration/kode/tes aplikasi/MySQL belum dijalankan, checkbox tetap belum selesai.

## 3 November 2026 - keputusan pengguna: constraint hierarki lokasi kelompok wajib

- Pengguna memilih A: validasi backend dan constraint database gabungan untuk Desa–RW–RT kelompok. Composite FK RW/Desa dan RT/RW memakai candidate key gabungan, RESTRICT/NO ACTION; CHECK RT NULL atau RW non-NULL diperlukan karena komponen FK nullable.
- PRD FR-06, skema §6.3/checklist migration, arsitektur, keamanan, F1-01/F1-03/F5-03 dan T-62 diselaraskan. Desa tetap wajib, RW/RT tetap opsional. Status aktif/kecamatan tetap divalidasi service.
- Keputusan composite FK yang sebelumnya opsional kini wajib; verifikasi tipe/collation/enforcement MySQL sebelum migration final. Ketidakcocokan lingkungan harus dilaporkan untuk keputusan, tidak fallback service-only diam-diam.
- Baseline pengguna, bukan persetujuan formal Balai. Hanya dokumentasi; belum ada migration/kode atau tes aplikasi/MySQL dijalankan, checkbox tetap belum selesai.

## 3 November 2026 - keputusan pengguna: induk RW/RT terpakai tidak boleh dipindah

- Pengguna memilih A: RW/RT yang sudah digunakan tidak boleh dipindah ke induk lain. RW dengan RT anak juga dilindungi; referensi historis/nonaktif/batal tetap dianggap terpakai, bukan alasan membolehkan perpindahan.
- PRD FR-01, skema, architecture, security, desain, F2-04 dan T-61 diselaraskan. Data tanpa anak/referensi boleh dipindah jika target/hierarki/status/kecamatan/keunikan valid; tidak memindahkan relasi atau menulis ulang histori otomatis. T-55 perpindahan berlaku hanya untuk entri yang boleh dipindah; teks domisili Kader tidak ikut aturan FK ini.
- Baseline pengguna, bukan persetujuan formal Balai. Hanya dokumentasi; kode/tes aplikasi/MySQL belum dijalankan, checkbox tetap belum selesai.

## 3 November 2026 - keputusan pengguna: pembatalan dan pengganti boleh sama-sama berhasil

- Pengguna memilih A: bila pembatalan commit lebih dahulu, pembuatan pengganti berikutnya boleh berhasil; keduanya sah selama pengganti lolos aturan domain. Pembuatan yang diperiksa dahulu saat masih konflik boleh ditolak.
- PRD §9, skema §6.2, architecture, F7-03 dan testing (pendekatan/T-20/AC T-20-T-47-T-52-T-53) diselaraskan: tepat satu berhasil hanya untuk dua pembuatan konflik, operasi berbeda mengikuti urutan serial sah. Uji dua urutan dengan penghalang sinkronisasi MySQL, periksa aktif/overlap/histori/audit, bukan meluluskan deadlock/timeout tak tertangani.
- Tidak menambah ID tes atau mengubah status. Baseline pengguna, bukan persetujuan formal Balai. Hanya dokumentasi; belum ada kode atau tes aplikasi/konkurensi MySQL dijalankan, checkbox tetap belum selesai.

## 3 November 2026 - keputusan pengguna: format tanggal bahasa Indonesia

- Pengguna memilih A: tanggal tampilan `3 November 2026` (hari tanpa nol depan, nama bulan Indonesia lengkap, tahun empat digit). Berlaku pada tabel/detail/riwayat/Register kedua panel dan bagian tanggal audit; timestamp tetap memuat jam zona Balai, tanggal kosong `—`.
- PRD §7, design_system, architecture, F7-05 dan AC F-11 diselaraskan. Penyimpanan DATE/aturan K-10 tidak berubah; date picker mengikuti paket terpasang dengan petunjuk jelas tanpa memaksa ketikan nama bulan.
- Baseline pengguna, bukan persetujuan formal Balai. Hanya dokumentasi; implementasi/tes aplikasi belum dijalankan, tidak menambah ID tes atau menandai checkbox selesai.

## 3 November 2026 - keputusan pengguna: tanpa Ingat saya pada MVP

- Pengguna memilih A: tidak menyediakan remember-me pada login Admin/Kader. UI dan backend dinonaktifkan; request dimodifikasi/cookie/token tidak boleh menerbitkan atau memulihkan autentikasi persisten. Sesi berakhir/idle 30 menit mewajibkan kredensial lagi.
- PRD FR-08, skema users, arsitektur panel, keamanan, desain login, F1-08 dan AC T-19 diselaraskan. Kolom teknis remember_token bila dipertahankan paket bukan izin mengaktifkan fitur. Logout/reset/nonaktif tetap mengikuti pencabutan akses yang berlaku.
- Baseline pengguna, bukan persetujuan formal Balai. Hanya dokumentasi; belum ada implementasi atau tes aplikasi dijalankan, checkbox tetap belum selesai. Tidak menambah ID tes.

## 3 November 2026 - keputusan pengguna: kunci HMAC audit khusus

- Pengguna memilih A: HMAC perubahan NIK memakai kunci khusus terpisah dari APP_KEY; tidak menggunakan kunci backup/password. Konfigurasi rahasia di luar repo/DB audit/log, tanpa fallback APP_KEY.
- PRD FR-10, metadata JSON skema, architecture, security, F1-10, AC T-35 dan backup/recovery diselaraskan. Metadata mencantumkan ID versi non-rahasia; kunci tidak tersedia/tidak valid menggagalkan mutasi terkait, bukan menyimpan NIK lengkap/hash tanpa kunci.
- Kunci masuk pemulihan dan serah terima Balai; prosedur rotasi/retensi versi lama dirinci sebelum produksi tanpa menulis ulang audit historis. Belum menetapkan jadwal rotasi atau membuat kunci nyata.
- Baseline pengguna, bukan persetujuan formal Balai atau bukti review implementasi. Hanya dokumentasi; kode/tes aplikasi belum dijalankan, checkbox tetap belum selesai.

## 3 November 2026 - keputusan pengguna: jendela penghitung login tetap

- Pengguna memilih A: jendela hitung 15 menit sejak kegagalan pertama per kunci identitas/IP, tanpa bergeser akibat percobaan berikutnya. Tepat expiry, hitungan lama kedaluwarsa; kegagalan berikutnya memulai jendela baru.
- PRD K-01, security, architecture, F1-09 dan AC T-21/T-22 diselaraskan. Cooldown terpisah dimulai saat ambang tercapai dan tidak dipotong expiry jendela hitung; percobaan selama blokir tidak membuka/memperpanjang jendela pembatas tersebut. Login sukses hanya mereset identitas, bukan IP.
- Tidak mengubah ambang, durasi cooldown, ID tes atau status. Baseline pengguna, bukan persetujuan formal Balai. Hanya dokumentasi; implementasi/tes aplikasi belum dijalankan, checkbox tetap belum selesai.

## 3 November 2026 - keputusan pengguna: cooldown login tidak diperpanjang

- Pengguna memilih A: percobaan selama blokir tidak memperpanjang cooldown 15 menit dari awal blokir. Berlaku pada identitas dan IP secara independen di kedua panel; salah satu yang masih aktif tetap menolak akses.
- PRD K-01, security, architecture, F1-09 dan AC T-21/T-22 diselaraskan. Saat cooldown pembatas selesai, penghitungnya mulai jendela baru agar kegagalan sebelum/selama blokir tidak langsung memblokir ulang; keadaan pembatas lain tidak dihapus.
- Baseline pengguna, bukan persetujuan formal Balai. Hanya dokumentasi; belum ada implementasi atau tes aplikasi dijalankan, checkbox tetap belum selesai. Tidak menambah ID tes atau mengubah ambang login.

## 3 November 2026 - keputusan pengguna: field opsional kosong menjadi NULL

- Pengguna memilih A: field opsional tak diisi disimpan NULL, bukan string kosong. Whitespace teks opsional menjadi NULL; field wajib/bersyarat tetap wajib, omission pada update parsial tidak menghapus nilai, 0/false dan password/rahasia tidak dianggap teks kosong.
- PRD §5, kamus data K-02/K-03/K-06, arsitektur, keamanan, desain, F1-03 dan T-60 diselaraskan; jalur UI/Livewire/command/impor memakai aturan domain sama. Kolom yang sebelumnya bertanda —/opsional tanpa NULL kini eksplisit mengikuti baseline yang sudah ada, tanpa perubahan wajib/opsional.
- Audit membandingkan nilai domain setelah normalisasi sebelum redaksi; NULL dan input kosong bukan keadaan bisnis berbeda. Aturan lama membedakan NULL/kosong/terisi diselaraskan dengan keputusan ini; nilai terisi tetap disamarkan sesuai FR-10.
- Baseline pengguna, bukan persetujuan formal Balai. Hanya dokumentasi; belum ada migration/kode atau tes aplikasi/MySQL dijalankan, checkbox tetap belum selesai.

## 3 November 2026 - keputusan pengguna: rincian operasi benchmark difinalkan F7

- Pengguna memilih A: rincian halaman/aksi benchmark, pembagian bobot dalam kategori baca/tulis, data sasaran dan urutan aktivitas ditetapkan pada F7 sebelum pengujian berdasarkan fitur yang tersedia.
- PRD K-05, performance, F7-06 dan AC T-30 diselaraskan. Profil skenario berversi mencatat tanggal/revisi aplikasi/keputusan K-08 serta harus sesuai baseline yang sudah disepakati. Profil belum lengkap/tercatat berarti benchmark belum siap, bukan passed; perubahan baseline perlu keputusan tersendiri.
- Pilihan ini menetapkan waktu finalisasi, bukan angka pembagian operasi atau pelaksanaan benchmark. Hanya dokumentasi; benchmark/tes aplikasi belum dijalankan, checkbox tetap belum selesai. Bukan SLA/persetujuan formal Balai.

## 3 November 2026 - keputusan pengguna: role benchmark bersyarat K-08

- Pengguna memilih A: 5 Admin + 15 Kader bila panel Kader aktif, atau 20 Admin bila panel ditunda tertulis K-08 dan flag mati. Total tetap 20 pengguna sintetis; keputusan/flag/akun dicatat pada hasil benchmark.
- PRD K-05, performance, F7-06 dan AC T-30 diselaraskan. Kader baca milik sendiri, seluruh perubahan data oleh Admin. Bobot global aktivitas tetap 80/20, bukan berdasarkan jumlah akun per role; penjadwalan harus konsisten dengan hak akses.
- K-08 belum diputuskan tidak berarti ditunda; keputusan cakupan tetap kewenangan Balai. Pembagian operasi dalam kategori baca/tulis masih terbuka.
- Hanya dokumentasi; benchmark/tes aplikasi belum dijalankan, checkbox tetap belum selesai. Ini baseline pengguna, bukan SLA atau persetujuan formal Balai atas K-08.

## 3 November 2026 - keputusan pengguna: jeda benchmark 2–5 detik

- Pengguna memilih A: jeda acak 2–5 detik antaraktivitas per pengguna simulasi. Baseline distribusi seragam, algoritme/seed dicatat; jeda sesudah aktivitas selesai baik sukses maupun gagal pada pemanasan dan pengukuran.
- PRD K-05, performance, F7-06 dan AC T-30 diselaraskan. Jeda tidak masuk durasi request/p50/p95, tidak memperpanjang fase pengukuran atau menggantikan cooldown K-01. Tidak menetapkan uji utama tanpa jeda.
- Pembagian operasi dan distribusi role masih terbuka; jeda tidak lagi menunggu keputusan. Baseline pengguna, bukan SLA/persetujuan formal Balai. Hanya dokumentasi, benchmark/tes aplikasi belum dijalankan dan checkbox tetap belum selesai.

## 3 November 2026 - keputusan pengguna: proporsi benchmark 80/20

- Pengguna memilih A: 80% aktivitas baca dan 20% perubahan data, dihitung dari jumlah aktivitas bisnis, bukan pengguna atau request. Total tetap 20 pengguna serentak; aktivitas baca/tulis berjalan dalam fase sama.
- PRD K-05, performance, F7-06 dan AC T-30 diselaraskan. Jadwal aktivitas berbobot 80/20; jumlah terjadwal/dicoba/berhasil/gagal dilaporkan per kategori, termasuk kegagalan. Sampel latency request tetap terpisah karena satu aktivitas dapat menghasilkan beberapa request.
- Pembagian operasi dalam kategori, jeda dan distribusi role belum ditentukan. Baseline pengguna, bukan SLA/persetujuan formal Balai. Hanya dokumentasi; benchmark/tes aplikasi belum dijalankan dan checkbox tetap belum selesai.

## 3 November 2026 - keputusan pengguna: aktivitas benchmark campuran

- Pengguna memilih A: profil uji beban gabungan, mayoritas membaca daftar/dashboard dan sebagian mengubah data. Total tetap 20 pengguna serentak; baca/tulis berjalan dalam fase sama, hasil latency dipisahkan per jenis operasi.
- PRD K-05, performance, F7-06 dan AC T-30 diselaraskan. Tidak menetapkan proporsi numerik, pembagian operasi, jeda antaraksi atau distribusi role dari pilihan ini; rincian tersebut menunggu keputusan sebelum eksekusi. Keamanan role/flag/ownership tetap berlaku.
- Baseline pengguna, bukan SLA/persetujuan formal Balai. Hanya dokumentasi; benchmark/tes aplikasi belum dijalankan, checkbox tetap belum selesai.

## 3 November 2026 - keputusan pengguna: durasi benchmark awal

- Pengguna memilih A: pemanasan 5 menit lalu pengukuran 15 menit dengan 20 pengguna serentak. Sampel dipisah; p50/p95 dan rasio HTTP 5xx penerimaan hanya memakai fase pengukuran, error pemanasan tetap dilaporkan.
- PRD K-05, performance, F7-06 dan AC T-30 diselaraskan; catat waktu fase, jumlah sampel per operasi, kondisi cache dan kegagalan masing-masing fase. Tidak mengubah target latency/5xx atau volume fixture; durasi ini baseline, bukan SLA.
- Hanya dokumentasi; belum ada benchmark/tes aplikasi dijalankan, tidak ada status atau checkbox implementasi ditandai selesai. Keputusan pengguna bukan persetujuan formal Balai.

## 3 November 2026 - keputusan pengguna: batas waktu respons HTTP/Livewire

- Pengguna memilih A: target respons diukur dari klien saat request mulai dikirim sampai seluruh respons selesai diterima, termasuk jaringan/server/transfer. Bukan TTFB atau waktu server saja; request awal/jenis aksi Livewire diukur dengan kelompok sampel terpisah.
- Rendering browser, aset dan waktu tampilan selesai diperbarui diperiksa terpisah pada UX F7-05 tanpa menetapkan ambang UI baru. APM/log server hanya pendukung diagnosis, bukan pengganti metrik klien.
- PRD K-05, performance, F7-05/F7-06, AC T-30 dan architecture diselaraskan. Angka target/beban K-05 tidak berubah; tidak menambah ID tes/tugas atau mengubah status.
- Baseline pengguna, bukan SLA/persetujuan formal Balai. Hanya dokumentasi; benchmark/tes aplikasi belum dijalankan dan checkbox tetap belum selesai.

## 3 November 2026 - keputusan pengguna: konsolidasi struktur dokumen

- Pengguna memilih A: aturan terbaru digabung ke bagian normatifnya, pengulangan dihapus dan riwayat keputusan dipertahankan di CHANGELOG. Tidak mengubah keputusan bisnis, cakupan MVP, ID tugas/tes atau status pelaksanaan.
- PRD menggabungkan aturan username di FR-08, periode/status di K-04, retensi usulan di K-11; rujukan limiter hanya ke K-01. Label pilihan/tanggal percakapan dikeluarkan dari aturan aktif; rincian historis tetap pada entri di bawah. Bagian §15.4 kini bernama Urutan dan prasyarat lintas fase dengan nomor tetap.
- Skema menggabungkan lampiran sinkronisasi ke kamus data, §6.1 periode/pembatalan, §6.2 transaksi/locking, §6.3 hierarki, §8 implementasi, §9 dua panel dan §10 checklist migration. Kolom pembatalan PLKB/Poktan yang sudah disepakati kini tercantum langsung pada tabel kamus data; tetap 14 tabel inti.
- Rujukan skema lama §12/§14 dipindahkan ke §6.1/§6.2, §14.2 ke §6.3, §13 ke §9 dan §15 ke §10; rujukan aktif pada architecture/tasks diperbarui. Rujukan pada entri historis CHANGELOG tetap merekam lokasi saat keputusan dibuat.
- Architecture memindahkan isi unik lampiran ke stack/modul/integritas, design_system mengganti Catatan v0.8 dengan bagian tematik (login, data sensitif, wilayah, pembatalan). Security menggabungkan aturan username; tasks mengurangi pengulangan urutan Kader. Performance dirapikan format heading/tabel.
- Testing memiliki satu matriks T-01–T-59 termasuk T-11a/T-11b (61 ID), AC panjang T-53–T-59 terkelompok dengan rincian T-54, serta matriks Filament terpisah. Seluruh skenario tetap planned; checklist implementasi tidak ditandai selesai.
- Pemeriksaan hanya terhadap struktur/preservasi isi dokumen; bukan tes aplikasi, MySQL, benchmark, restore, review manusia implementasi atau persetujuan Balai.
- Verifikasi aktual: skrip konsolidasi Python exit 0; pemeriksaan independen PowerShell here-string ke Python exit 0 dengan `PASS: 246 document integrity assertions`. Bukti mencakup 61 definisi tes T dan 11 skenario Filament dengan skenario/expected result terjaga, 96 checkbox tugas berstatus sama, 14 kamus tabel inti, struktur tabel/fence/anchor Markdown dan rujukan skema aktif. K-01/K-05/K-06/K-08/K-09/K-10 dibandingkan dengan snapshot sebelum konsolidasi dan hanya berbeda whitespace. Skrip bantu sementara dihapus setelah pemeriksaan; tidak menjadi fitur atau alat uji aplikasi.

## 3 November 2026 - keputusan pengguna: telepon/alamat audit disamarkan

- Pengguna memilih A: audit telepon/alamat hanya menyimpan representasi tersamar dan penanda perubahan. Baseline masker: telepon maksimal 4 digit terakhir (kurang dari 4 digit disamarkan seluruhnya); alamat terisi `[alamat disamarkan]`, NULL/kosong dibedakan. Boolean berubah dihitung sebelum redaksi.
- PRD FR-10, skema JSON audit, arsitektur, keamanan, desain, F1-10 dan T-59 diselaraskan. Berlaku pada Kader, PLKB dan kelompok/ketua; jangan bocorkan melalui metadata/alasan/log. Data operasional asli tidak diubah; aturan NIK tersamar + HMAC tetap terpisah.
- Baseline pengguna, bukan persetujuan formal Balai atau bukti review implementasi. Hanya dokumentasi; belum ada kode/migration atau tes aplikasi dijalankan, checkbox tetap belum selesai.

## 3 November 2026 - keputusan pengguna: NIK pribadi Kader tetap tersamar

- Pengguna memilih A: profil Kader sendiri menampilkan NIK tersamar. Berlaku juga pada dashboard/riwayat panel Kader dan HTML/respons/state Livewire; tidak ada aksi membuka NIK lengkap.
- NIK lengkap hanya tersedia pada detail/edit Admin berwenang; input baru form tambah Admin tetap diperlukan. Daftar/Register/audit tetap tersamar. Format 6 digit awal + 4 digit akhir, bagian tengah disamarkan.
- PRD K-07, keamanan, desain, arsitektur, F6-04 dan T-58 diselaraskan. Fitur pribadi tetap bersyarat K-08, pengujian penolakan flag mati tetap wajib.
- Baseline pengguna, bukan persetujuan formal Balai. Hanya dokumentasi; kode/tes aplikasi belum dijalankan, checkbox implementasi tetap belum selesai.

## 3 November 2026 - keputusan pengguna: rollback jika audit kritis gagal

- Pengguna memilih A: kegagalan audit menggagalkan seluruh perubahan kritis, bukan hanya pembatalan. PRD FR-10, skema, arsitektur, keamanan, F1-10 dan T-57 diselaraskan; berlaku pada penugasan/keanggotaan, koreksi identitas/kode, akun dan command/impor.
- Audit wajib sinkron satu transaksi/koneksi DB dengan domain; tidak boleh fallback sukses tanpa audit atau antre audit wajib setelah commit. Password sementara hanya ditampilkan setelah commit. Efek eksternal sesi/cache/notifikasi dijalankan setelah commit dengan penanganan gagal tersendiri, tanpa klaim rollback DB; pemeriksaan status/forced change tiap request tetap wajib.
- Baseline pengguna, bukan persetujuan formal Balai atau bukti review implementasi. Hanya dokumentasi; belum ada kode/migration atau tes aplikasi/MySQL dijalankan, checkbox implementasi tetap belum selesai.

## 3 November 2026 - keputusan pengguna: review manusia dua checkpoint

- Pengguna memilih A: rancangan dan tes negatif direview manusia sebelum implementasi area kritis; kode, tes dan bukti hasil direview manusia sebelum tugas Done. F7-10 menjadi review konsolidasi.
- PRD §15.2, tasks (aturan lintas tugas/F7-10/templat bukti), testing, architecture, security dan AGENTS.md diselaraskan. Catat reviewer/tanggal/revisi/hasil/temuan dan rujukan bukti aman; review ulang perubahan material. Review AI tidak menggantikan manusia.
- Area kritis mencakup otorisasi, locking, throttle, audit/redaksi, akun/forced change dan impor. Tanpa checkpoint terkait jangan mulai implementasi kritis atau menyatakan Done; pekerjaan independen tetap dapat berjalan.
- Hanya dokumentasi; keputusan ini bukan bukti review tugas implementasi telah dilakukan. Tes aplikasi tidak dijalankan, checkbox implementasi tetap belum selesai.

## 3 November 2026 - keputusan pengguna: F0-11 terpisah dari G0

- Pengguna memilih A: F0-11 selesai setelah permintaan persetujuan terbukti disampaikan. G0 baru terpenuhi setelah berita acara lengkap sesuai PRD §16.1 tersedia dan diverifikasi; jawaban lisan/permintaan saja tidak cukup.
- F0 dan pengembangan sintetis boleh lanjut sambil menunggu. Data nyata dan pelaksanaan F8 tetap mensyaratkan G0. Bukti persetujuan disimpan di lokasi berizin di luar repo, catatan proyek hanya merujuk bukti/status verifikasi yang aman.
- PRD, tasks (termasuk aturan ringkas), testing, architecture dan pengantar templat persetujuan diselaraskan; checklist G0 terpisah ditambahkan tanpa menandai selesai. Templat kosong bukan bukti G0. Keputusan ini bukan bukti permintaan atau persetujuan Balai telah tersedia.
- Hanya dokumentasi diubah; pemeriksaan bukti G0 dan tes aplikasi belum dijalankan.

## 3 November 2026 - keputusan pengguna: staging sebelum benchmark F7

- Pengguna memilih A: staging terpisah pada hosting target tersedia sebelum benchmark F7, dengan fixture sintetis. Aplikasi/DB/kredensial/storage dipisahkan dari produksi; runtime/resource dan perbedaan konfigurasi dicatat.
- Tambahkan F7-11 sebagai prasyarat F7-06 (ID dipertahankan, urutan dependensi menentukan eksekusi). PRD §15.4, arsitektur, performance, deployment guide dan T-30 diselaraskan. Isolasi serta smoke test dibuktikan sebelum benchmark; hosting belum siap berarti blocked, hasil lokal bukan pengganti.
- F8 tetap memverifikasi produksi/operasional; G0 tidak diperlukan untuk fixture sintetis dan tetap wajib untuk data nyata. Baseline pengguna, bukan bukti pengadaan hosting atau persetujuan formal Balai.
- Hanya dokumentasi; staging belum disiapkan, smoke test/benchmark belum dijalankan dan checkbox implementasi tetap belum selesai.

## 3 November 2026 - keputusan pengguna: pembagian gerbang P0 F7/F8

- Pengguna memilih A: F7 menutup P0 fitur, integritas dan keamanan; P0 operasional, backup/restore dan UAT ditutup F8 sebelum go-live. Seluruh P0 yang berlaku tetap wajib lulus sebelum rilis.
- PRD §15.1/tabel fase, tasks F7-04/exit F7/exit F8, testing dan architecture diselaraskan. T-18/T-31/T-32 ditargetkan F8; skenario gabungan seperti T-19 memiliki bukti per bagian/fase. Bagian F8 belum diuji tidak diberi status passed saat F7.
- Keputusan tidak memindahkan pengamanan fitur ke akhir proyek atau mengubah G0/K-08. Baseline pengguna, bukan persetujuan formal Balai. Hanya dokumentasi; tes aplikasi/restore/UAT belum dijalankan dan checkbox implementasi tetap belum selesai.

## 3 November 2026 - keputusan pengguna: status RT independen dari RW

- Pengguna memilih A: RW nonaktif tidak mengubah status RT anak; kelayakan RT untuk entri operasional baru mensyaratkan RT dan RW induk aktif. Aktifkan RW kembali tidak mengaktifkan RT yang sebelumnya nonaktif.
- PRD FR-01, skema, arsitektur, keamanan, desain, F2-04 dan T-56 diselaraskan. Histori/relasi lama dipertahankan tanpa pengakhiran penugasan/keanggotaan otomatis; aturan tidak berlaku pada teks domisili Kader.
- Baseline pengguna, bukan persetujuan formal Balai. Hanya dokumen berubah; belum ada kode/migration atau tes aplikasi dijalankan, checkbox tetap belum selesai.

## 3 November 2026 - keputusan pengguna: kesetaraan nomor RW/RT

- Pengguna memilih A: 1/01/001 dianggap nomor sama pada induk sama (RW per Desa, RT per RW). Format tampilan nol depan tetap boleh dipertahankan; kunci pembanding mengabaikan nol depan setelah trim spasi tepi.
- PRD FR-01, skema, arsitektur, desain, F2-03 dan T-55 diselaraskan. UNIQUE teks saja harus dilengkapi constraint keunikan ternormalisasi; desain fisik diverifikasi pada F1-01/F1-03. Tidak berlaku pada kode wilayah/SIGA atau RW/RT domisili Kader.
- Baseline pengguna, bukan persetujuan formal Balai. Hanya dokumentasi; migration/kode dan tes aplikasi/MySQL belum dijalankan, checkbox tetap belum selesai.

## 3 November 2026 - keputusan pengguna: panjang username 3–30

- Pengguna memilih A: panjang username minimal 3 dan maksimal 30 setelah normalisasi. Tolak panjang di luar batas tanpa pemotongan; berlaku pada provisioning/create/update/login. Password tidak mengikuti batas ini.
- PRD FR-08, skema users.username VARCHAR(30), arsitektur, keamanan, desain, F1-07 dan AC T-54 diselaraskan. Kapasitas username 100 pada rancangan sebelumnya digantikan keputusan ini; actor_username_snapshot tetap kolom historis terpisah.
- Baseline pengguna, bukan persetujuan formal Balai. Hanya dokumentasi, belum ada migration/kode atau tes aplikasi/MySQL dijalankan, checkbox implementasi tetap belum selesai.

## 3 November 2026 - keputusan pengguna: karakter username terbatas

- Pengguna memilih A: setelah trim spasi tepi dan normalisasi kapitalisasi, username hanya ASCII a-z, angka, titik, garis bawah dan tanda hubung; non-kosong. Spasi tengah/aksen/emoji/karakter lain ditolak tanpa penghapusan atau transliterasi. Tidak menetapkan posisi tanda baca atau mengubah batas panjang yang ada.
- PRD FR-08, skema, arsitektur, keamanan, desain, F1-07 dan AC T-54 diselaraskan. Pilihan karakter yang sebelumnya terbuka kini ditetapkan; collation/constraint MySQL tetap harus diverifikasi. Password tidak mengikuti aturan karakter username.
- Baseline pengguna, bukan persetujuan formal Balai. Hanya dokumentasi; belum ada implementasi atau tes aplikasi/MySQL dijalankan, checkbox tetap belum selesai.

## 3 November 2026 - keputusan pengguna: username tanpa pembedaan kapital

- Pengguna memilih A: username mengabaikan kapitalisasi dan spasi tepi. Bentuk normal trim lalu huruf kecil disimpan/ditampilkan; satu fungsi untuk provisioning, create/update, unik, login kedua panel dan kunci limiter identitas. Password tidak ikut dinormalisasi.
- PRD FR-08/K-01, skema, arsitektur, keamanan, desain, F1-07 dan rencana uji T-54 diselaraskan. Collation/constraint harus diverifikasi pada MySQL; pilihan aksen/karakter lain belum diputuskan oleh pilihan ini.
- Baseline pengguna, bukan persetujuan formal Balai. Hanya dokumentasi berubah; belum ada implementasi, tes aplikasi atau constraint MySQL dijalankan, checkbox tetap belum selesai.

## 3 November 2026 - keputusan pengguna: K-11 tetap usulan

- Pengguna memilih A: 4 backup mingguan dan 6 bulanan tetap usulan sampai kemampuan hosting, biaya dan keputusan Balai tercatat. Minimum 7 backup harian NFR-04 tetap wajib.
- PRD membedakan baseline K-01–K-07/K-09/K-10, keputusan cakupan K-08, dan usulan K-11; pernyataan umum yang menjadikan K-11 baseline implementasi diperbaiki. Backup/recovery, F8-05 dan T-18 diselaraskan: retensi tambahan hanya wajib setelah disetujui.
- Keputusan pengguna bukan persetujuan formal Balai atas K-11. Hanya dokumentasi berubah; tidak ada konfigurasi backup/tes aplikasi atau restore dijalankan, tidak ada status implementasi ditandai selesai.

## 3 November 2026 - keputusan pengguna: pembatalan penugasan PLKB keliru

- Pengguna memilih A: salah petugas/Desa dibatalkan dengan alasan lalu dibuat entri benar; histori Dibatalkan dipertahankan tanpa menimpa relasi/delete/restore.
- PRD FR-05, skema, arsitektur, keamanan, desain, F3-07 dan T-53 diselaraskan. Tambahkan dua kolom pembatalan pada penugasan_plkb tanpa tabel inti baru. Aktif seluruh penugasan/keanggotaan kini akhir NULL dan batal NULL; konflik mengecualikan batal.
- Lock PLKB lalu Desa; nonaktif PLKB mengunci induk sebelum memeriksa tugas aktif. Audit pembatalan atomik, gagal audit rollback.
- Baseline pengguna, bukan persetujuan formal Balai. Hanya dokumentasi; belum ada migration/kode atau tes aplikasi dijalankan, checkbox implementasi tetap belum selesai.

## 3 November 2026 - keputusan pengguna: pembatalan keanggotaan Poktan keliru

- Pengguna memilih A: salah Kader/kelompok ditangani dengan pembatalan beralasan dan pembuatan entri benar; relasi lama tidak ditimpa. Histori Dibatalkan dipertahankan, tanpa delete/restore.
- PRD FR-04 menjadi acuan: pembatalan Admin, lock Kader lalu kelompok (urut ID kelompok pada transfer), audit satu transaksi; batal dikecualikan dari aktif, agregat, konflik dan seluruh filter Register. Histori batal tetap di Master Data/riwayat pribadi bila panel aktif.
- Skema tetap 14 tabel: tambahkan dua kolom pembatalan pada keanggotaan_poktan dan sesuaikan generated UNIQUE. Definisi aktif Poktan kini akhir NULL dan batal NULL; PLKB tetap akhir NULL. Pernyataan historis sebelumnya pada CHANGELOG tidak menjadi aturan terkini.
- Arsitektur, keamanan, desain, F5-09 dan T-52 diselaraskan. Ini baseline pengguna, bukan persetujuan formal Balai. Hanya dokumen berubah; migration/kode belum dibuat, tes belum dijalankan, checkbox tetap belum selesai.

## 3 November 2026 - keputusan pengguna: urutan Register A–Z

- Pengguna memilih opsi A: urutan bawaan Register berdasarkan nama Kader A–Z. ID keanggotaan menaik digunakan sebagai pengurut tambahan untuk nama sama agar pagination stabil.
- PRD FR-07, design_system, F6-01 dan rencana uji T-11b diselaraskan. Keputusan percakapan ini bukan bukti persetujuan formal Balai.
- Hanya dokumentasi diubah; T-11b belum dijalankan, tanpa perubahan status implementasi.

## 3 November 2026 - keputusan pengguna: kolom Register dengan periode

- Pengguna memilih opsi B: nama Kader, NIK tersamar, nama/kode kelompok, Desa/Kelurahan, status keanggotaan, tanggal mulai dan tanggal akhir. Desa adalah lokasi kelompok; tanggal adalah periode keanggotaan pada baris terkait, akhir NULL tampil `—`.
- PRD FR-07, design_system, F6-01 dan rencana uji T-11a diselaraskan. Tidak ada perubahan skema atau fitur ekspor/cetak.
- Keputusan pengguna dalam percakapan, bukan bukti persetujuan formal Balai. Hanya dokumentasi diubah; tes aplikasi belum dijalankan dan checkbox implementasi tetap belum selesai.

## 3 November 2026 - keputusan pengguna: filter status Register

- Pengguna memilih opsi B: Register menampilkan keanggotaan aktif secara bawaan, dengan filter untuk keanggotaan berakhir. Opsi status Aktif/Berakhir/Semua; reset kembali Aktif, tetap per jenis kelompok dan baca-saja.
- Satu baris per rekaman keanggotaan; status mengikuti tanggal akhir, bukan status akun/kelompok. Histori kelompok nonaktif tetap dapat diperiksa.
- PRD FR-07/US-10, design_system, F6-01 dan T-11 diselaraskan; pemisah kosong yang memutus tabel T-50/T-51 dirapikan. Keputusan pengguna bukan bukti persetujuan formal Balai.
- Hanya dokumentasi; T-11 tetap planned, tidak ada tes aplikasi dijalankan atau checkbox implementasi ditandai selesai.

## 3 November 2026 - keputusan pengguna: tanggal akhir maksimal hari ini

- Pengguna memilih opsi A untuk pengakhiran: tanggal akhir penugasan Wilayah, PLKB–Desa dan keanggotaan Poktan maksimal hari ini di zona Balai, termasuk koreksi dan impor. Tidak ada penjadwalan pengakhiran masa depan pada MVP.
- Tetap mengikuti tanggal akhir >= mulai, alasan wajib dan audit. Definisi aktif administratif tetap berbasis akhir NULL (dan batal NULL pada Wilayah); histori/overlap tetap memakai tanggal akhir inklusif.
- PRD, skema, arsitektur, tasks dan testing diselaraskan; T-51 masih rencana, belum dijalankan. Keputusan percakapan ini bukan bukti persetujuan formal Balai. Tidak ada kode/migration atau checkbox implementasi yang diubah.

## 3 November 2026 - keputusan pengguna: tanggal mulai maksimal hari ini

- Pengguna memilih opsi A dalam review bertahap: tidak mengizinkan penugasan/pergantian dengan tanggal mulai di masa depan. Berlaku untuk Kader Wilayah, PLKB–Desa dan keanggotaan Poktan, termasuk perpindahan, koreksi dan impor, memakai zona Balai K-10.
- PRD K-04, skema, arsitektur, tasks dan testing diselaraskan; T-50 ditambahkan sebagai rencana uji. Backdating tetap diperbolehkan dengan aturan yang sudah berlaku.
- Keputusan ini adalah baseline dari pengguna dalam percakapan, bukan persetujuan formal Balai. Batas tanggal akhir kemudian diputuskan maksimal hari ini (lihat entri tindak lanjut di atas).
- Hanya dokumentasi diubah. Tidak ada kode/migration atau tes aplikasi dijalankan; tidak ada status implementasi yang ditandai selesai.

## 2 November 2026 - tindak lanjut dua ketidakkonsistenan instruksi

- `AGENTS.md`: ganti urutan fitur `[K-08]` yang masih berbunyi "paling akhir" menjadi setelah seluruh fitur Admin F6 selesai dan sebelum F7. Tegaskan fondasi/keamanan bersama tetap F0/F1 dengan data sintetis, flag aktif/mati diuji, dan keputusan cakupan tetap di Balai pada DG-1.
- `README.md`: perbaiki urutan lokal menjadi pemeriksaan dataset/keputusan FK sebelum finalisasi migration inti, migration membuat tabel sebelum impor, lalu impor melalui importer F2 yang tersedia dan diuji. Pengujian memakai Pest dengan perintah aktual hasil F0; urutan masih rencana, bukan bukti eksekusi.
- Hanya dokumentasi berubah; tidak ada aplikasi/migration atau pengujian aplikasi dijalankan. Status implementasi dan keputusan lapangan tetap seperti sebelumnya.

## 2 November 2026 - penyelarasan dokumentasi atas keputusan pengguna

Keputusan berasal dari instruksi pengguna dalam sesi ini, bukan berita acara atau hasil demo Balai. Tidak ada aplikasi/migration dibuat atau tes aplikasi dijalankan.

- Pest dipilih; pemasangan, versi dan kompatibilitas belum diverifikasi. Inventaris awal F0-01/F0-02 dicatat di tasks.md tanpa menandai selesai.
- Fondasi dua panel menggunakan data sintetis: F0 membuktikan kerangka /admin dan /kader dengan KADER_PANEL_ENABLED aktif; F1 membuktikan keamanan bersama, flag aktif/mati, akses silang HTTP/Livewire, akun nonaktif, forced password change dan throttle. Fitur [K-08] dikerjakan setelah seluruh fitur Admin F6 selesai dan sebelum F7, di balik flag. K-08 tetap kewenangan Balai pada DG-1; bila ditunda, catat tugas/US terkait sebagai Ditunda berdasarkan keputusan tertulis di CHANGELOG, bukan selesai.
- Konflik urutan "paling akhir" diselesaikan menjadi setelah Admin F6 dan sebelum F7. ID F1-11/F6-03/04/05 dipertahankan tetapi dipindahkan ke kelompok fitur [K-08]; fondasi/pengamanan bersama tetap F0/F1.
- Dependensi F4 dikoreksi dari F0-F3 menjadi F0-F2. F3/F4 boleh paralel setelah migration bersama stabil; DG-2 menunggu keduanya selesai.
- Prasyarat F1-01/F1-02: periksa sumber, versi, lisensi, struktur dan pemetaan kode dataset wilayah. Catat versi dataset dan keputusan tipe/panjang/charset/collation FK induk-anak sebelum migration inti difinalkan. F2 membangun dan menguji importer berdasarkan hasil tersebut, serta mencatat tanggal impor aktual. Semua keputusan dataset/FK masih belum terverifikasi.
- Pembatalan hanya untuk entri penugasan Kader Wilayah yang keliru, bukan pengakhiran tugas yang benar-benar terjadi. Hanya Admin boleh membatalkan dengan alasan wajib: isi `dibatalkan_at` dan `alasan_pembatalan`, pertahankan tanggal asli, kunci Kader lalu target dalam urutan tetap, dan simpan aktor serta before/after di audit dalam transaksi yang sama. Kegagalan audit menggagalkan seluruh transaksi. Rekaman tetap terlihat pada histori berlabel "Dibatalkan", tetapi tidak dihitung sebagai aktif, pengisi target, agregat aktif, atau konflik periode (termasuk periode historis). Tidak ada penghapusan atau pemulihan entri batal pada MVP; pengganti dibuat melalui alur penugasan biasa. Review manusia atas otorisasi, locking dan audit wajib sebelum implementasi area kritis.
- Konflik definisi aktif diselesaikan: Wilayah akhir NULL dan batal NULL, PLKB/Poktan tetap akhir NULL. Generated UNIQUE, query aktif dan pemeriksaan konflik mengecualikan entri Wilayah batal.
- Penerimaan, deployment dan restore: login Kader bila aktif; bila mati wajib bukti penolakan akses. T-44 sampai T-49 ditambahkan; semua belum dijalankan dan seluruh checkbox implementasi tetap kosong.

**Tetap terbuka:** K-08 oleh Balai pada DG-1, G0, K-11, hosting/domain/kecamatan/zona waktu, kode SIGA dan pilihan PLKB, konfirmasi baseline K-02/03/04/06, metrik adopsi, kanal kredensial, UAT/serah terima. Belum ada bukti kesepakatan lapangan baru. Versi dataset/lisensi/pemetaan dan keputusan FK belum terverifikasi. Detail impor RW/RT, pemetaan CSV dan alasan backdating impor ditangani pada kelompok dokumentasi berikutnya.

Entri versi di bawah adalah catatan historis; urutan kerja terbaru mengikuti keputusan di atas.


## v0.8 — 27 Oktober 2026 (hasil review PM/IT)

**Tabel versi dokumen (semua v0.8):** PRD, schema_database, architecture, security, testing, tasks, performance, deployment_guide, backup_recovery, admin_user_guide, design_system, README, AGENTS. Baru: CHANGELOG, import_data_awal, persetujuan_balai_template, pertanyaan_balai.

### Perubahan utama
1. **Persetujuan tertulis dan penanggung jawab:** PRD §13 dan §16.1 diperluas; templat berita acara dibuat; gerbang G0 (tidak ada data nyata sebelum berita acara); F0-11.
2. **Panel Kader (K-08):** dicatat sebagai **keputusan terbuka**; pekerjaan Kader diberi tanda `[K-08]`, dikerjakan terakhir dan di balik `KADER_PANEL_ENABLED`; ditanyakan pada DG-1. K-07: Kader baca-saja (selain ubah password), menyelesaikan konflik lama PRD vs security.md.
3. **Impor data awal (K-09):** command teknis dengan dry-run; tugas F3-06, F4-10, F5-08, F8-08; `import_data_awal.md`.
4. **Hosting dan kecamatan dimajukan ke F0** (F0-09, F0-10); **demo antar fase DG-1..DG-4** (PRD §15.5).
5. **Rapikan dokumen:** semua dokumen v0.8; catatan tempelan "v0.6/v0.7" digabung ke isi; angka K-01/K-05 hanya di PRD (dokumen lain merujuk ID); pemetaan US pada testing.md diperbaiki (T-02→US-01, T-03→US-02, T-04→US-03, T-05→US-04, T-06→US-05); tabel Troubleshooting admin guide diperbaiki; typo dependensi F0–F0 dan "Livewire upload" dihapus; **K-06** (field wajib Kader) ditambahkan dan skema Kader diperbarui; status K-01 diseragamkan sebagai baseline developer.

### Perubahan lain dari review
- K-10 zona waktu dan helper tanggal; K-11 usulan retensi backup berlapis (belum disetujui).
- Pemindahan Kader antar target penugasan (FR-03, F4-08, T-34); kunci baris induk dan kolom generated UNIQUE "aktif" (schema §4.10, §14).
- Login berbasis username (kustomisasi halaman login Filament); audit NIK tersamar + HMAC; audit tanpa update/delete; Audit Log dasar dimajukan ke F1.
- Privasi (UU 27/2022), pemeliharaan pasca serah terima, metrik adopsi (PRD §16); NFR-11, NFR-12, NFR-13; 2FA Admin P1.
- Pendekatan uji konkurensi, test-first area kritis, tes T-33..T-43; AGENTS.md diperluas (konvensi, larangan data nyata, aturan tes).
- Ekspor/cetak dicatat sebagai calon permintaan perubahan (ditanyakan di DG-4).

### Keputusan terbuka
| ID | Keputusan | Penentu | Ditanyakan pada |
|---|---|---|---|
| K-08 | Panel Kader masuk MVP atau ditunda | Balai | DG-1 |
| K-11 | Retensi backup mingguan/bulanan | Balai/biaya hosting | DG-4 / F8 |
| G0 | Berita acara persetujuan | Balai | F0-11 |
| — | Kecamatan operasional, hosting, kode SIGA, daftar pilihan PLKB | Balai | F0-09/F0-10, DG-3 |
| K-02/K-03/K-04/K-06 | Konfirmasi baseline developer | Balai | DG-2, DG-3 |
| — | Kebutuhan ekspor/cetak | Balai | DG-4 |

### Log demo dan keputusan (diisi saat pelaksanaan)
| Tanggal | Demo/Gerbang | Peserta | Temuan/Keputusan | Dampak pada dokumen |
|---|---|---|---|---|
| — | — | — | — | — |

## v0.7 — 21 Oktober 2026
Penambahan PRD §15 (fase), tasks.md, AGENTS.md; baseline K-01..K-05.

## v0.6
Pindah ke Filament 5 dua panel; catatan Filament ditambahkan ke dokumen pendukung.

### F0-07 - Perbaikan baseline environment tes panel

Log pengguna memungkinkan reproduksi dua kegagalan hosted. Dotenv memuat ulang flag false dari file environment saat refreshApplication; phpunit.xml kini menetapkan baseline server KADER_PANEL_ENABLED=false force=true sebelum bootstrap awal. Provider/assertion/dependency tetap. Red: dua tes panel gagal; green: 3 tes/21 assertions, suite 6 passed/29 assertions pada file environment yang sama. Environment lokal dipulihkan; CI hosted setelah fix belum terbukti dan F0-07 tetap pending. Lihat docs/evidence/F0-07-ci.md.

### F0-07 - CI hosted lulus setelah perbaikan

Commit a18748a berhasil di-push; [run 43166518872](https://github.com/imda23/sikad_balai_batibati/actions/runs/43166518872) completed/success untuk formatter, PHPUnit/assets dan Composer audit. Autentikasi GitHub pulih. F0-07 ditandai selesai dengan bukti hosted; fase F0 keseluruhan masih berjalan. Dependabot belum diaktifkan di default branch dan tidak ada merge main. Status pending pada catatan sebelumnya dipertahankan sebagai riwayat.

### F0-08 - Smoke test route panel dan build aset

12 November 2026: tes fondasi PHPUnit 3 passed/21 assertions dan build Vite exit 0 (61 modul). Flag Kader aktif/mati, dua login, redirect tamu dan discovery terpisah diperiksa pada environment sintetis. F0-08 selesai dengan bukti docs/evidence/F0-08-smoke.md. Tidak mengubah source/dependency, tidak memproses data nyata, tidak menyatakan pengamanan F1 atau seluruh fase F0 selesai.

### F0-09 - Pemeriksaan awal kebutuhan hosting

12 November 2026: belum ada nama penyedia/paket target di dokumen. Matriks kemampuan dan risiko ditambahkan ke deployment_guide.md berdasarkan composer.lock dan aturan operasional yang sudah ditetapkan. PHP root/Laravel ^8.3; runtime yang sudah diuji 8.5. Belum ada pengujian target, pengadaan, akses akun atau perubahan dependency. F0-09 tetap belum selesai; menunggu informasi penyedia/paket dan bukti kemampuan wajib, termasuk audit database serta backup off-server.

### F0-09 - Konfirmasi pengguna: hosting belum dipilih

12 November 2026, melalui percakapan proyek: pengguna menyatakan "Belum memilih hosting". F0-09 tetap tertunda, bukan selesai; matriks kebutuhan tetap menjadi acuan pemilihan. Tidak memilih vendor, membeli paket, atau mengubah stack. Pengembangan sintetis dapat berlanjut; verifikasi staging/produksi menunggu target tersedia.

### F0-10 - Kandidat wilayah menunggu konfirmasi

12 November 2026: referensi publik pemerintah dan dataset PRD menunjukkan kandidat Bati-Bati 63.01.05 dan 14 desa. Cakupan operasional belum dikonfirmasi, konfigurasi belum diubah, F0-10 tetap belum selesai. Perbedaan metadata README/header SQL sumber dicatat untuk pemeriksaan commit sumber pada F1-01; tidak memilih versi dataset final atau menjalankan SQL. Lihat docs/evidence/F0-10-wilayah.md.

### F0-10 - Cakupan seluruh 14 desa dikonfirmasi

12 November 2026: pengguna mengonfirmasi seluruh 14 desa Kecamatan Bati-Bati. Kode 63.01.05 ditetapkan melalui config/balai.php dan BALAI_KECAMATAN_KODE pada template environment; tidak menimpa environment aktual. PHPUnit red 2 gagal, green 2 passed/2 assertions; setelah Pint suite 8 passed/31 assertions. F0-10 selesai. Pemilihan versi dataset/FK tetap F1-01 dan impor F2; G0 belum terpenuhi. Tidak mengubah PRD/skema, dependency atau data pribadi.

### F0-11 - Draf permintaan berita acara disiapkan

12 November 2026: draf pesan pengantar dan petunjuk pencatatan bukti pengiriman ditambahkan ke persetujuan_balai_template.md. Draf mengacu PRD v0.8 dan cakupan seluruh 14 desa yang sudah dikonfirmasi pengguna; keputusan K-08/K-10/K-11 dan identitas penanggung jawab tidak diisi. Belum ada bukti pengiriman; F0-11 tetap belum selesai dan G0 belum terpenuhi. Tidak mengirim pesan kepada pihak lain atau memproses data pribadi. Perubahan dokumentasi saja; tes aplikasi tidak dijalankan.

### F0-12 - WITA dan helper tanggal

12 November 2026: pengguna mengonfirmasi WITA (Asia/Makassar). APP_TIMEZONE/default konfigurasi dan helper App\BalaiDate ditambahkan, memakai DateTimeImmutable dan DateTimeZone tanpa dependency baru. Hari ini dikonversi dari instant ke zona Balai; H-1 dihitung dari tanggal H, menolak input DATE invalid. Red 10 gagal; green terarah 10 passed/12 assertions; setelah Pint suite 18 passed/43 assertions. F0-12 selesai. Tidak mengubah data/timestamp lama, PRD atau skema; F0-09/F0-11 dan exit F0 belum selesai.

### F1-01 - Review skema dan kandidat sumber wilayah

12 November 2026: peta 14 tabel, dependensi migration baru, rancangan FK VARCHAR(20)/ascii/ascii_bin, candidate key composite dan generated aktif disusun tanpa mengubah PRD/schema_database.md. Snapshot komunitas c2eff0881e3c75b8822f8c84ea9d23affc11aadb diperiksa beserta MIT/checksum. README menyebut 2430/2025, header SQL pada SHA sama 2138/2025; belum dipilih sebagai versi resmi/final. Pemeriksaan pola 91.599 tuple: 0 duplikat, 0 format invalid, 0 induk hilang; 14 desa Bati-Bati tersedia. Boost mengonfirmasi scaffold/MySQL 8.0.30/REPEATABLE-READ dan collation yang tersedia, tanpa membaca record akun/PII. Tidak menjalankan migration/SQL sumber/PHPUnit atau implementasi kritis. [Bukti dan rencana](evidence/F1-01-schema-review.md). F1-01 tetap terbuka; pemilihan snapshot dan pembuktian constraint/checkpoint manusia belum lengkap.

### F1-01 - Snapshot prototipe disetujui dan kompatibilitas dibuktikan

12 November 2026: pengguna menyetujui snapshot c2eff088 khusus prototipe dengan keterbatasan metadata README/SQL tercatat. SHA/checksum tetap dipin; kesesuaian resmi wajib diverifikasi sebelum impor final/operasional. Keputusan kode PK/FK VARCHAR(20)/ascii/ascii_bin, ID BIGINT UNSIGNED/InnoDB dan peta 14 tabel dicatat tanpa mengubah PRD/skema. PHPUnit probe sintetis MySQL: red 8 gagal/1 lulus/47 assertions, green 9 passed/60 assertions; setelah Pint suite 27 passed/103 assertions. F1-01 review selesai; belum membuat migration/model domain, belum uji concurrency atau constraint users/audit/otorisasi. Persetujuan snapshot bukan checkpoint manusia keamanan. [Bukti lengkap](evidence/F1-01-schema-review.md).

### F1-02 - Kelompok pertama referensi wilayah

12 November 2026: empat migration baru serta model/factory provinsi, kabupaten_kota, kecamatan, desa_kelurahan dibuat sesuai keputusan PK/FK F1-01, tanpa mengubah migration scaffold atau PRD/skema. Relasi string dua arah/nasional dan FK penolakan parent dibuktikan pada MySQL testing. Seeder sintetis terpisah dibatasi local/testing, tanpa akun atau impor nasional. Red fondasi 15 gagal/61 assertions; green akhir terarah 20 passed/168 assertions; setelah Pint suite 47 passed/271 assertions. Dua temuan minor review AI cakupan sudah ditutup; bukan checkpoint manusia keamanan. [Bukti](evidence/F1-02-wilayah-reference.md). F1-02 tetap parsial; sepuluh tabel/penyesuaian inti lain belum diimplementasikan.

### F1-02 - Menuntaskan bagian independen, checkpoint users/audit menunggu

12 November 2026: pengguna meminta F1-02 dituntaskan sampai checkbox dicentang. Delapan struktur domain, model/factory/relasi dan fixture seeder lokal/testing dilanjutkan; bersama referensi menjadi 12 struktur. Bug nama indeks otomatis MySQL1059 diperbaiki dengan nama pendek; dua temuan review tes ditutup. CoreDomainSchemaTest 51 passed/323 assertions; suite setelah Pint 98 passed, 6 failed/618 assertions. Enam red di CoreSchemaCheckpointTest dipertahankan sebagai bukti sebelum implementasi kaitan role-Kader dan larangan mutasi instance audit. [Rancangan r1](evidence/F1-02-core-checkpoint.md) sudah dimintakan review manusia; belum ada persetujuan atau implementasi kritis. [Bukti aktual](evidence/F1-02-core-progress.md). F1-02 tetap terbuka sesuai checkpoint AGENTS.md; permintaan umum penyelesaian bukan pengganti review rancangan dan hasil aktual. Tidak mengubah PRD/skema, dependency, akun atau data pribadi.

### F1-02 - Implementasi users/audit sesudah persetujuan r1

12 November 2026: pengguna menjawab "ok, ikuti AGENTS.md" atas permintaan persetujuan rancangan r1; dicatat sebagai checkpoint pra-implementasi. Dua migration baru melengkapi users/audit, relasi/factory disesuaikan, default seeder tidak memprovisikan akun, koneksi MySQL ber-offset WITA eksplisit. Temuan review bypass increment/decrement instance audit direproduksi 8 red lalu 8 green; kedua jalur internal diblokir dan reviewer menyatakan temuan ditutup. Setelah Pint suite 132 passed/843 assertions. [Hasil aktual untuk review akhir](evidence/F1-02-final-review.md). F1-02 belum dicentang karena checkpoint manusia sebelum Done masih menunggu; bukan menganggap persetujuan pra-implementasi sebagai review hasil. Tidak mengubah PRD/skema/dependency atau memproses data pribadi.

### F1-02 - Persetujuan manusia akhir dan penyelesaian

12 November 2026: pengguna percakapan proyek menyatakan "Ya saya setujui" setelah penjelasan hasil dan konsekuensi persetujuan. Dicatat sebagai checkpoint akhir kode/tes/hasil aktual serta penutupan temuan untuk implementasi b496185, melengkapi persetujuan rancangan r1. [Bukti review akhir](evidence/F1-02-final-review.md): suite setelah Pint 132 passed/843 assertions dan CI run 43208662679 seluruh job success. Checkbox F1-02 dicentang; README, testing dan catatan checkpoint diselaraskan. Pembaruan ini hanya dokumentasi, tanpa pengujian ulang aplikasi. Persetujuan terbatas pada F1-02, tidak menutup F1-03 dan tugas keamanan lain atau gerbang G0.

### F1-03 - Rancangan r1 dan bukti negatif identitas

12 November 2026: branch fase/F1-03-constraints-validation dibuat dari F1-02 yang disetujui. Ditambahkan CoreIdentifierConstraintTest: setelah Pint 20 failed, 4 passed/98 assertions pada MySQL testing sintetis. [Rancangan r1](evidence/F1-03-identifier-checkpoint.md) mengusulkan helper normalisasi/validator bersama dan CHECK tambahan, mempertahankan FK/generated aktif yang ada. Checkpoint manusia sebelum implementasi identitas akun masih menunggu; F1-03 tetap terbuka. Tidak mengubah kode produk, PRD/skema, dependency, akun operasional atau data nyata.

### F1-03 - Implementasi sesudah persetujuan rancangan r1

12 November 2026: pengguna menyatakan "Ya saya setujui rancangan r1"; dicatat sebagai checkpoint pra-implementasi. Migration baru menambah lima CHECK identitas, helper Username dan CoreIdentifierValidator menyediakan normalisasi/validasi bersama, User/Plkb dihubungkan melalui mutator. FK/generated aktif F1-02 dipertahankan. Red dan perbaikan whitespace FK opsional dibuktikan; setelah Pint suite 213 passed/1146 assertions. Review AI tidak menemukan Critical/Important; dua cakupan tes Minor dicatat. [Hasil aktual untuk checkpoint akhir manusia](evidence/F1-03-final-review.md); F1-03 belum dicentang. Tidak mengubah PRD/skema/dependency atau memproses data pribadi nyata.

Bukti hosted CI F1-03: implementasi cd3764e berhasil di-push; [run 43222322667](https://github.com/imda23/sikad_balai_batibati/actions/runs/43222322667) seluruh job success. Tidak melakukan merge/deployment. Pembaruan pencatatan CI hanya dokumentasi; checkpoint akhir manusia belum disetujui.

### F1-03 - Persetujuan akhir manusia dan penyelesaian

13 November 2026: pengguna percakapan proyek menyatakan "saya setujui F1-03" setelah menerima hasil aktual, batas cakupan dan dua tambahan cakupan tes Minor. Dicatat sebagai checkpoint akhir untuk implementasi cd3764e, melengkapi persetujuan rancangan r1 pada 12 November 2026. [Bukti hasil akhir](evidence/F1-03-final-review.md): suite setelah Pint 213 passed/1146 assertions dan CI run 43222322667 seluruh job success. Checkbox F1-03 dicentang; README/testing/checkpoint diselaraskan. Tambahan cakupan Minor tetap dicatat untuk tindak lanjut. Pembaruan ini hanya dokumentasi tanpa pengujian ulang aplikasi; tidak menutup F1-04 dan tugas keamanan berikutnya atau gerbang G0.

### F1-04 - Rancangan r1 dan tes negatif akses panel

13 November 2026: dibuat branch fase/F1-04-panel-access sesudah F1-03 disetujui. [Rancangan r1](evidence/F1-04-panel-access-checkpoint.md) mengusulkan FilamentUser::canAccessPanel default-deny, keadaan akun terkini dari DB, guard web bersama dan pemeriksaan Livewire persisten. Tes awal 11 failed, 8 passed/89 assertions membuktikan fallback local yang mengizinkan akses silang/nonaktif serta Livewire setelah nonaktif; di testing akun sah belum dapat masuk. Pint exit 0. Belum mengubah kode produk/PRD/skema/dependency, belum menerapkan otorisasi dan belum ada checkpoint pra-implementasi manusia. F1-04 tetap terbuka; semua fixture sintetis.

### F1-04 - Implementasi setelah persetujuan rancangan r1

13 November 2026: pengguna menyatakan "Ya saya setujui rancangan r1"; dicatat sebagai checkpoint pra-implementasi F1-04. User mengimplementasikan kontrak FilamentUser dengan query keadaan DB terkini, menolak unknown panel/akun hilang/ID principal berubah, serta membatasi akses role/status/identitas/flag. Dua provider memakai guard web eksplisit dan Authenticate persisten. Red diperluas 24 failed/15 passed; tes panel green 42 passed/250 assertions. Temuan cakupan role DB ditutup dengan 2 passed/26 assertions. Setelah Pint suite penuh 254 passed/1401 assertions. [Hasil aktual untuk review akhir](evidence/F1-04-final-review.md); checkbox belum dicentang. Tidak mengubah PRD/skema/dependency, menambah Resource atau memproses data nyata.

Bukti CI F1-04: implementasi 8dce214 di-push; [run 43292240727](https://github.com/imda23/sikad_balai_batibati/actions/runs/43292240727) seluruh job success. Pembaruan bukti hanya dokumentasi, tanpa perubahan kode atau pengujian ulang suite lokal. Tidak merge/deployment; checkpoint akhir manusia masih menunggu.

### F1-04 - Persetujuan akhir dan penyelesaian

13 November 2026: pengguna menjawab "lanjut" langsung atas pertanyaan persetujuan hasil akhir F1-04. Dicatat sebagai persetujuan menutup tugas dan melanjutkan tahap berikutnya, melengkapi persetujuan rancangan r1. [Bukti hasil akhir](evidence/F1-04-final-review.md) merujuk implementasi 8dce214, suite 254 passed/1401 assertions dan CI run 43292240727 seluruh job success. Checkbox F1-04 dicentang; dokumentasi diselaraskan tanpa perubahan kode atau pengujian ulang. Tidak menutup F1-05 dan tugas keamanan berikutnya atau gerbang G0.

### F1-05 - Rancangan r1 dan bukti negatif Policies/Gates

13 November 2026: branch fase/F1-05-policies dibuat sesudah F1-04 disetujui dan dicentang. [Rancangan r1](evidence/F1-05-policy-checkpoint.md) mengusulkan registry 14 model, default-deny Gate/policies, batas read-only dan ownership scopes. Tes awal 42 failed, 2 passed/131 assertions membuktikan registry/izin belum tersedia dan fallback Filament dapat memberi allowed pada operasi terlarang. Belum mengubah kode produk, membuat Resource/endpoint bisnis atau menerapkan otorisasi; checkpoint pra-implementasi manusia masih menunggu. Semua fixture sintetis.

### F1-05 - Implementasi sesudah persetujuan rancangan r1

13 November 2026: jawaban "lanjut" atas pertanyaan persetujuan r1 dicatat sebagai checkpoint sebelum implementasi. Registry 14 model, enam policy, Gate default-deny, helper konteks akun terkini dan tiga named ownership scopes ditambahkan. Temuan review Important named Gate fallback direproduksi 8 failed/2 passed lalu diperbaiki menjadi 10 passed/52 assertions; policy tetap mendapat prioritas. Sesudah Pint suite penuh 346 passed/1818 assertions. [Hasil aktual untuk review akhir](evidence/F1-05-final-review.md); F1-05 belum dicentang. Tidak mengubah PRD/skema/dependency, menambah Resource/endpoint bisnis atau memproses data nyata.

Bukti CI F1-05: implementasi 9a05697 berhasil di-push; [run 43303244352](https://github.com/imda23/sikad_balai_batibati/actions/runs/43303244352) seluruh job success. Pencatatan bukti hanya dokumentasi tanpa perubahan kode atau pengujian ulang lokal. Tidak merge/deployment; checkpoint akhir manusia belum disetujui.

### F1-05 - Persetujuan akhir manusia dan penyelesaian

13 November 2026: pengguna percakapan proyek menyatakan "Saya setujui" atas hasil akhir F1-05. Dicatat sebagai checkpoint akhir kode/tes/hasil aktual dan penutupan temuan untuk implementasi 9a05697, melengkapi persetujuan rancangan r1. [Bukti hasil akhir](evidence/F1-05-final-review.md): suite setelah Pint 346 passed/1818 assertions dan CI run 43303244352 seluruh job success. Checkbox F1-05 dicentang; README/testing/checkpoint diselaraskan. Pembaruan hanya dokumentasi tanpa pengujian ulang aplikasi. Tidak menutup F1-06 dan tugas keamanan berikutnya atau gerbang G0.

### F1-06 - Rancangan r1 dan tes kontrak sebelum implementasi

13 November 2026: dibuat branch fase/F1-06-initial-admin sesudah F1-05 disetujui. [Rancangan r1](evidence/F1-06-initial-admin-checkpoint.md) mengusulkan command interaktif dan action bootstrap, password acak sekali-serah setelah commit, audit metadata atomik, named lock MySQL dan penolakan Admin/collision/nested transaction. Tes awal 13 failed, 2 passed/106 assertions; 13 kegagalan adalah command/action belum tersedia, bukan eksploit/proof behavioral negative yang telah dieksekusi. DatabaseTruncation dipilih agar tes commit nyata tidak tertutup outer transaction; guard dan cleanup hanya DB testing. Belum mengubah kode produk/PRD/skema/dependency, menerapkan provisioning atau membuat akun operasional. Checkpoint manusia masih menunggu.

### F1-06 - Implementasi sesudah persetujuan rancangan r1

13 November 2026: jawaban pengguna "setuju" dicatat sebagai checkpoint sebelum implementasi. Command/action provisioning console-only interaktif, password acak sekali-serah sesudah commit, audit metadata atomik dan named lock MySQL tersedia. Review menemukan reconnect callback model dapat meninggalkan Admin tanpa audit; direproduksi 2 failed/16 assertions, diperbaiki dengan alias penulis immutable pada PDO asli. Dua file khusus 34 passed/396 assertions, termasuk dua worker MySQL bersaing. Setelah Pint suite penuh 380 passed/2214 assertions, exit 0. [Hasil aktual untuk checkpoint akhir](evidence/F1-06-final-review.md); checkbox F1-06 tetap kosong sampai review akhir manusia. Tidak mengubah PRD/skema/dependency, membuat akun operasional atau menutup forced-change F1-07/general audit F1-10/gerbang G0.

Bukti CI F1-06: implementasi 203ba3b berhasil di-push; [run 43328005984](https://github.com/imda23/sikad_balai_batibati/actions/runs/43328005984) seluruh job success, diverifikasi melalui API. Pencatatan hanya dokumentasi; tidak menjalankan ulang suite lokal atau merge/deployment. Checkpoint akhir manusia masih menunggu.

### F1-06 - Persetujuan akhir manusia dan penyelesaian

13 November 2026: pengguna percakapan proyek menjawab "setuju" atas pertanyaan persetujuan hasil akhir F1-06. Dicatat sebagai checkpoint akhir kode/tes/hasil aktual dan penutupan temuan untuk implementasi 203ba3b, melengkapi persetujuan rancangan r1. [Bukti hasil akhir](evidence/F1-06-final-review.md): suite setelah Pint 380 passed/2214 assertions dan CI run 43328005984 seluruh job success. Checkbox F1-06 dicentang; README/testing/checkpoint diselaraskan. Pembaruan hanya dokumentasi tanpa pengujian ulang aplikasi. Tidak membuat akun operasional atau menutup F1-07, tugas keamanan berikutnya, F8-04 maupun gerbang G0.

### F1-07 - Rancangan r1 dan bukti negatif sebelum implementasi

13 November 2026: sesuai permintaan melanjutkan F1-07, branch fase/F1-07-password-security dibuat setelah F1-06 ditutup. [Rancangan r1](evidence/F1-07-password-security-checkpoint.md) mengusulkan Filament Page/service password sendiri, transaksi akun+audit, validasi sesi terhadap kredensial DB terkini, forced change persistent HTTP/Livewire serta regenerasi/revokasi sesudah commit. Tes awal 12 failed, 4 passed/76 assertions memperlihatkan batas keamanan belum tersedia, dengan kontrol normal/login lulus. Belum mengubah kode produk, dependency, PRD/schema_database, membuat akun operasional atau menutup keputusan K-08/G0. Persetujuan rancangan manusia masih menunggu; F1-07 belum dicentang.

Setelah Pint, checkpoint F1-07 bersama regresi panel: 12 failed, 48 passed/352 assertions; seluruh regresi lulus. Review AI read-only menegaskan batas bukti: persetujuan awal hanya mengizinkan pengamanan sesi/forced routing yang sudah memiliki red; mutasi password/audit/locking memerlukan negatif dan checkpoint manusia terkait sebelum implementasi. Usulan menolak penggunaan ulang password sementara pada forced dicatat dalam r1 untuk keputusan pengguna, belum menjadi keputusan final. Checkpoint disimpan lokal tanpa klaim CI green atau push implementasi.

### F1-07 - Persetujuan r1 dan implementasi bagian sesi/forced routing

13 November 2026: pengguna menyatakan "setuju" atas r1 pengamanan sesi/forced routing, termasuk penolakan reuse password sementara saat forced. EnsureCurrentPasswordSession memeriksa stamp HMAC terhadap password DB terkini melalui write PDO, menolak stamp hilang/raw/invalid serta stale principal, dan mengarahkan forced ke route password tepat sambil mempertahankan logout. Dipasang persistent pada kedua panel setelah Authenticate; Page password hanya tujuan baca-saja tanpa mutasi. Red diperluas 20 failed/12 passed sebelum middleware, kemudian 47 passed/271 assertions termasuk bundle dan cleanup failure. Sesudah Pint suite penuh 427 passed/2485 assertions, exit 0. Review tidak menemukan Critical/Important konkret. [Bukti dan batas](evidence/F1-07-password-security-checkpoint.md); mutasi password/audit/locking belum diimplementasikan, F1-07 belum dicentang. Tidak mengubah PRD/skema/dependency atau membuat akun operasional.

Bukti CI bagian sesi F1-07: commit 5e2eeac berhasil di-push; [run 43342081726](https://github.com/imda23/sikad_balai_batibati/actions/runs/43342081726) seluruh job success, diverifikasi melalui API. Hasil ini bukan kelulusan checkpoint mutasi/password atau seluruh F1-07. Pencatatan hanya dokumentasi tanpa merge/deploy atau pengujian ulang kode bagian sesi.

### F1-07 - Checkpoint r1b sebelum mutasi password/audit/locking

13 November 2026: [r1b](evidence/F1-07-password-mutation-checkpoint.md) disiapkan sesuai batas persetujuan awal. ChangeOwnPassword hanya kontrak callable body kosong tanpa UI caller; belum mengimplementasikan mutasi. Tes awal 26 failed/208 assertions tanpa error setup. Sesudah Pint dan penguatan audit failure/fixture, tes mutasi bersama regresi sesi 26 failed, 48 passed/489 assertions, exit 1, 44.82s; seluruh tes sesi tetap lulus. Review read-only tidak menemukan blocker rancangan; sawAuditFailure menutup kemungkinan tes audit lulus karena error sebelum sink. Artefak red disimpan lokal, tidak termasuk CI green 5e2eeac. R1b dan checkpoint akhir manusia masih menunggu; tidak membuat akun operasional, mengubah PRD/skema/dependency atau menutup F1-07/G0.

### F1-07 - Implementasi sesudah persetujuan r1b

13 November 2026: pengguna menyatakan "setuju rancangan r1b". Action password sendiri dengan audit atomik/row lock/pin PDO, sesi pelaku baru setelah commit dan read-back persistensi, revokasi logis serta form Filament dua panel diimplementasikan. Password tetap utuh termasuk spasi/suffix panjang; hash baru Argon2id native, kompatibilitas bcrypt lama melalui konfigurasi Laravel. Auto-rehash login dimatikan sesudah review menemukan race yang dapat menimpa password baru; reproduksi dua proses 1 failed/13 menjadi 1 passed/18 assertions. Silent veto model User/audit ditutup dengan guard hasil persistence pada password/provisioning, 4 passed/46 assertions. Tidak ada paket/tabel/PRD/schema_database yang berubah.

Sesudah Pint terakhir suite MySQL penuh **505 passed/3542 assertions**, exit 0, 194.85s; termasuk HTTP/Livewire, sesi DB terenkripsi, cleanup/persistence failure, callback afterCommit/reconnect, dua worker/lock wait nyata, secrets redaction dan regresi F1-02 sampai F1-06. [Hasil aktual dan batas](evidence/F1-07-final-review.md) disiapkan untuk review akhir manusia; F1-07 belum dicentang. Hosting F0-09/F8 perlu memverifikasi Argon2id native di web/CLI/cron; biaya ringan PHPUnit/worker hanya testing sintetis. Tidak merge/deploy, membuat akun operasional atau menutup G0/K-08/tugas keamanan berikutnya.

Bukti CI F1-07 lengkap: implementasi a8241a0 berhasil di-push; [run 43376864915](https://github.com/imda23/sikad_balai_batibati/actions/runs/43376864915) seluruh job success, diverifikasi melalui API. Kode/tes/hasil aktual/penutupan temuan siap untuk checkpoint akhir manusia; checkbox tetap kosong sampai hasil akhir disetujui. Pencatatan bukti hanya dokumentasi tanpa pengujian ulang lokal atau merge/deploy.


### F1-07 - Persetujuan akhir manusia dan penutupan

13 November 2026: pengguna menyatakan "Saya setujui hasil akhir F1-07" setelah [kode/tes/hasil aktual dan penutupan temuan](evidence/F1-07-final-review.md) disajikan. Bukti implementasi a8241a0: suite MySQL setelah Pint 505 passed/3542 assertions, exit 0, serta [CI 43376864915](https://github.com/imda23/sikad_balai_batibati/actions/runs/43376864915) seluruh job success. Checkpoint akhir AGENTS.md terpenuhi dan checkbox F1-07 dicentang. Status pending sebelumnya adalah riwayat. Perubahan penutupan hanya dokumentasi; tidak menjalankan ulang tes aplikasi, membuat akun operasional, merge/deploy atau menutup G0/K-08 maupun tugas keamanan berikutnya.


### F1-08 - Checkpoint login username dan sesi sebelum implementasi

13 November 2026: [rancangan r1 dan bukti negatif](evidence/F1-08-login-security-checkpoint.md) disiapkan. LoginSecurityCheckpointTest dibuat melalui Artisan; DatabaseTruncation dengan guard testing/mysql/db_sikad_balai_testing, sesi database nyata, request HTTP/Livewire bertanda tangan, waktu terkendali dan fixture sintetis. Setelah Pint exit 0/result fixed (line ending), tes khusus 30 failed, 6 passed/320 assertions, exit 1, 45.82s. Form masih email; email dapat login, remember=true menerbitkan token, cookie lama memulihkan principal di halaman login, idle 1800/1801 detik masih diterima, sesi teramati nonaktif hidup kembali sesudah reaktivasi. Kontrol renewal sebelum batas, logout/replay dan penolakan cookie pada fitur sudah lulus. Dua belas kasus generic-error belum melewati form email lama; bukan bukti semua cabang username terjangkau. Kesalahan setup BOM/endpoint/header sudah diperbaiki dan tidak dihitung sebagai red fitur. Kode produk/PRD/skema/dependency belum diubah; checkpoint manusia sebelum implementasi masih menunggu, F1-08 belum dicentang. Throttle K-01 tetap F1-09; tidak memprovisikan akun atau memproses data nyata.

Verifikasi checkpoint bersama PanelAccessCheckpointTest dan PanelFoundationTest: `php artisan test --compact --no-ansi tests/Feature/LoginSecurityCheckpointTest.php tests/Feature/PanelAccessCheckpointTest.php tests/Feature/PanelFoundationTest.php` menghasilkan **30 failed, 50 passed/604 assertions**, exit 1, 76.32s. Seluruh 44 regresi panel lulus; failure hanya checkpoint F1-08. Suite penuh/CI baru belum dijalankan.


### F1-08 - Implementasi sesudah persetujuan r1

13 November 2026: pengguna menyatakan "Saya setujui rancangan r1 F1-08". Login native Filament bersama, Username helper, SessionOnlyGuard tanpa remember/recaller, timestamp server >=1800 detik dan revokasi payload akun nonaktif teramati diimplementasikan. Prioritas middleware diperbaiki setelah empat failure membuktikan Authenticate mendahului cleanup. Login persistence read-back menutup write=false/throw. Review independen menemukan token legacy dirotasi pada logout; red 1 failed/10 assertions, fix menghapus token, green 1 passed/11 assertions. Reviewer mengonfirmasi tertutup tanpa Critical/Important tambahan. [Hasil aktual dan batas](evidence/F1-08-final-review.md). Fixture sesi lama mendapat baseline eksplisit; assertion keamanan dipertahankan. Service status F6-05 wajib integrasi revokasi atomik, K-01 tetap F1-09. Tidak mengubah PRD/skema/dependency atau membuat akun operasional; checkpoint akhir manusia masih menunggu.

Verifikasi final lokal F1-08: sesudah Pint terakhir result passed/exit 0 dan tambahan boundary username/cookie raw-HMAC, `php artisan test --compact --no-ansi` menghasilkan **574 passed/4282 assertions**, exit 0, 260.45s. Suite penuh sebelumnya 566 passed/4198 assertions (227.79s) merupakan run sebelum tambahan terakhir; filter tambahan 10 passed/100 assertions (21.15s). Tidak mengklaim build lokal atau CI baru sebelum bukti tersedia. Review akhir manusia masih menunggu.

CI F1-08 implementasi **2e4372b371a3583d36122e488ab0b337476cebb4**: [run 43386753288](https://github.com/imda23/sikad_balai_batibati/actions/runs/43386753288) completed/success untuk PHP formatting, Composer audit dan PHPUnit and assets, diverifikasi melalui GitHub API. [Draft PR #1](https://github.com/imda23/sikad_balai_batibati/pull/1), base fase/F1-07-password-security, tersedia untuk review kecil per tugas. Checkpoint akhir manusia masih menunggu; F1-08 belum dicentang. Pembaruan bukti CI hanya dokumentasi tanpa tes ulang aplikasi, merge/deploy atau akun operasional.


### F1-08 - Persetujuan akhir manusia dan penutupan

13 November 2026: pengguna menjawab "ya setuju" atas pertanyaan persetujuan [hasil akhir F1-08](evidence/F1-08-final-review.md). Review kode/tes/hasil aktual dan penutupan temuan disetujui; checkpoint akhir AGENTS.md terpenuhi dan checkbox F1-08 dicentang. Bukti implementasi 2e4372b: suite MySQL setelah Pint 574 passed/4282 assertions, exit 0; CI 43386753288 seluruh job success. Status menunggu sebelumnya merupakan riwayat. Penutupan hanya dokumentasi tanpa tes ulang aplikasi, perubahan kode, merge/deploy atau akun operasional. Draft PR #1 tetap belum digabung; batas F6-05/K-01/G0 dan tugas berikutnya tetap berlaku.


### F1-09 - Checkpoint throttle K-01 sebelum implementasi

13 November 2026: [rancangan r1 dan expected/actual](evidence/F1-09-login-throttle-checkpoint.md) disiapkan. LoginThrottleCheckpointTest dibuat melalui Artisan; HTTP login/snapshot Livewire asli, cache/session database MySQL testing terpisah, IP dan akun sintetis, waktu terkendali serta guard truncate/cleanup. Run awal 12 failed, 6 passed/1024 assertions, exit 1, 80.99s. Batas username lintas IP/panel, cooldown dan IP30 belum terpenuhi; native rateLimit(5) menghitung semua percobaan/IP/60 detik termasuk sukses. Pint fixed/exit 0 hanya line ending. Kode produk/PRD/skema/dependency belum diubah; implementasi kritis dan checkbox F1-09 menunggu persetujuan r1. Counter saat blokir, atomic lock dan seluruh batas bukti dijelaskan eksplisit pada rancangan. Tidak mengklaim concurrency/cache-failure/CI baru sudah diuji.

Verifikasi sesudah Pint: `php artisan test --compact --no-ansi tests/Feature/LoginThrottleCheckpointTest.php tests/Feature/LoginSecurityCheckpointTest.php tests/Feature/PanelFoundationTest.php` menghasilkan **12 failed, 78 passed/1784 assertions**, exit 1, 140.23s. Seluruh 72 regresi login/sesi F1-08 dan fondasi panel lulus; failure hanya checkpoint F1-09, enam kontrol checkpoint juga lulus. Tidak menjalankan suite penuh/CI atau mengubah kode produk sebelum persetujuan r1.


### F1-09 - Implementasi setelah persetujuan r1

13 November 2026: pengguna menyatakan "saya setujui" atas rancangan r1 F1-09. LoginThrottle bersama, state window/cooldown database, dua lock urut, wrapper native authenticate dan config K-01 tersedia. Native 5 percobaan/IP/60 detik diselaraskan hanya dalam private scope. Dua Important (lock connection outer transaction dan explicit reconnect counter) direproduksi red lalu ditutup dengan validasi koneksi dan pin PDO yang sudah ada; reviewer mengonfirmasi tanpa Critical/Important tersisa. State + dua worker 19 passed/191 assertions; HTTP + F1-08 87 passed/1765 assertions; late cache failure 1 passed/14 assertions. Mutation tanpa locking gagal, source restored True. [Hasil aktual, perintah, batas dan ledger](evidence/F1-09-final-review.md). Suite penuh/CI dicatat setelah selesai dan checkpoint akhir manusia masih menunggu; tidak mengubah PRD/skema/dependency, memprovisikan akun atau memproses data nyata.

Verifikasi final lokal F1-09 setelah Pint dan perubahan terakhir: `php artisan test --compact --no-ansi` **614 passed/5551 assertions**, exit 0, 334.00s. Termasuk seluruh regresi F1-02 sampai F1-08 dan dua proses MySQL K-01/password/provisioning. CI implementasi dicatat setelah push; checkpoint akhir manusia masih menunggu dan F1-09 belum dicentang.

CI F1-09 implementasi **50d501a1b399ad734fce5ce690da84316ed0d562**: [run 43395651903](https://github.com/imda23/sikad_balai_batibati/actions/runs/43395651903) completed/success untuk PHP formatting, Composer audit dan PHPUnit and assets, diverifikasi melalui GitHub API. [Draft PR #2](https://github.com/imda23/sikad_balai_batibati/pull/2), base fase/F1-08-username-login, tersedia. Checkpoint akhir manusia masih menunggu dan F1-09 belum dicentang. Pembaruan bukti CI hanya dokumentasi tanpa tes ulang aplikasi, merge/deploy atau akun operasional.


### F1-09 - Persetujuan akhir manusia dan penutupan

13 November 2026: pengguna menjawab "setuju" atas pertanyaan persetujuan [hasil akhir F1-09](evidence/F1-09-final-review.md). Review kode/tes/hasil aktual dan penutupan temuan disetujui; checkpoint akhir AGENTS.md terpenuhi dan checkbox F1-09 dicentang. Bukti implementasi 50d501a: suite MySQL setelah formatter 614 passed/5551 assertions, exit 0; CI 43395651903 seluruh job success. Status menunggu sebelumnya merupakan riwayat. Penutupan hanya dokumentasi tanpa tes ulang aplikasi, perubahan kode, merge/deploy atau akun operasional. Draft PR #2 tetap belum digabung; batas hosting/UAT/audit umum/G0 dan tugas berikutnya tetap berlaku.


### Delegasi alur kerja mulai F1-10 - 14 November 2026

Pengguna secara eksplisit meminta task berikutnya diselesaikan satu per satu tanpa review/persetujuan manusia lagi dan hasil dilaporkan setelah selesai. Instruksi percakapan terbaru ini mengesampingkan gerbang review manusia lama untuk alur kerja agen; bukan persetujuan formal Balai atau penutupan G0. Tetap wajib red-green, pengujian/formatter/CI, review teknis, penyelesaian temuan dan bukti sebelum checkbox. Override dicatat pada AGENTS.md; PRD/schema_database tidak diubah. Scope MVP/K-08/data sintetis/kepemilikan sistem tetap berlaku; tidak melakukan merge/deploy. [Rancangan dan ledger F1-10](evidence/F1-10-audit-service.md).


### F1-10 - Implementasi audit service (14 November 2026)

AuditRedactor/AuditService bersama tersedia; dua aksi akun existing memakai audit sinkron dalam transaksi/PDO terpin. Boundary model final sesudah event creating memvalidasi metadata, menyaring snapshot/reason, menolak secret/metadata liar/forged-HMAC dan menyamarkan NIK actor; model/trigger MySQL menjaga histori. HMAC memakai kunci audit terpisah/versioned tanpa fallback; nomor telepon/alamat memiliki boolean berubah pre-mask, NULL/omission dibedakan dan zero/false dipertahankan. LogManager menyaring handler/event, channel on-demand/emergency dan salinan metadata bertingkat/context-extra. Probe runtime sintetis serta reverse/reinstall migration diuji; tidak memprovisikan akun operasional, mengubah PRD/schema atau menambah UI F1-14.

Seluruh temuan review teknis ditutup dengan red-green termasuk kompatibilitas prefix username. Suite lokal 661 passed/6000 assertions, exit 0 sebelum tambahan unit zero; paket akhir 31 passed/277 assertions, exit 0. [Rancangan, perintah, hasil dan batas](evidence/F1-10-audit-service.md). Formatter/CI akhir dicatat sesudah verifikasi commit; checkbox F1-10 belum ditutup sebelum bukti CI. Runbook deployment/backup merinci kunci/custody/retensi minimum dua tahun dan akun migration/restore terpisah. Hosting target/G0/kunci backup operasional dan restore tetap F7/F8, bukan klaim produksi siap.


### F1-10 - Penutupan temuan Composer audit

CI commit ced0cc9 meluluskan formatter serta PHPUnit/assets (662 passed/6005 assertions, 59.49s), tetapi Composer audit menemukan advisori baru GHSA-63hm-g96r-2m2q pada Laravel 13.39.0. Mengikuti delegasi pengguna untuk penyelesaian task tanpa persetujuan tambahan, agen menerapkan pembaruan keamanan terkecil framework existing ke 13.40.0 dalam constraint ^13.0: tidak menambah paket atau mengubah composer.json. Dry-run/diff mengonfirmasi hanya satu paket. [Advisori resmi](https://github.com/laravel/framework/security/advisories/GHSA-63hm-g96r-2m2q); penggunaan Concurrency::run tidak ditemukan pada aplikasi, tetapi audit CI tetap dipertahankan.

Instalasi Windows mengalami kegagalan penghapusan file sementara; paket parsial diamankan pada recovery vendor yang jalurnya diverifikasi dan instalasi diulang melalui Git resmi. Audit lockfile setelah perubahan: advisories/abandoned/filter/cooldown kosong, exit 0; manifest valid. Verifikasi runtime/regresi dan CI final dicatat pada [ledger F1-10](evidence/F1-10-audit-service.md). Ini perbaikan keamanan penutupan task, bukan penutupan gerbang data/hosting.


### F1-10 selesai - 14 November 2026

Checkbox F1-10 dicentang berdasarkan bukti dan delegasi pengguna; tidak meminta atau mengarang review/persetujuan manusia baru. [CI implementasi 423e69d](https://github.com/imda23/sikad_balai_batibati/actions/runs/43555871985) seluruh job success; PHP/asset suite **662 passed/6005 assertions**, exit 0, 72.81s pada Laravel 13.40.0. Regresi lokal final audit/provisioning/password/throttle/konkurensi **173 passed/2770 assertions**, exit 0, 261.23s; audit lockfile bersih, manifest valid dan formatter exit 0. Seluruh temuan teknis ditutup; pemulihan vendor selesai dan direktori recovery/temp dibersihkan dengan target terverifikasi. [Ledger lengkap](evidence/F1-10-audit-service.md), [draft PR #3](https://github.com/imda23/sikad_balai_batibati/pull/3). Status CI/audit gagal dan pending sebelumnya merupakan riwayat yang sudah ditutup, bukan hasil akhir. Penutupan ini dokumentasi saja; G0, hosting/custody/restore target dan modul berikutnya tetap berlaku, tanpa merge/deployment.


### F1-12 selesai - 14 November 2026

Pemulihan Admin aktif melalui command console interaktif tersedia dengan rujukan persetujuan offline, audit system:recovery dan password sementara sekali-serah sesudah transaksi/PDO terpin commit. Audit gagal rollback; hash-session guard existing menolak seluruh sesi lama, termasuk password/Livewire ketika cleanup storage gagal. Tidak menambah role, endpoint publik, migration atau dependensi. Rujukan surat yang akan disamarkan ditolak sebelum mutasi agar traceability tidak hilang. Seluruh temuan teknis ditutup dan checkbox dicentang berdasarkan [bukti lokal/CI](evidence/F1-12-admin-recovery.md), sesuai delegasi pengguna tanpa approval manusia tambahan. SOP pemeriksaan surat/kanal penyerahan tetap kewenangan Balai/F8; pengujian sintetis bukan pemulihan akun operasional atau penutupan G0.

### F1-13 selesai - 14 November 2026

Regresi keamanan menggunakan tes sintetis existing pada MySQL lokal: `php artisan test --compact --no-ansi` → **679 passed (6199 assertions)**, exit 0, 594.48s. Mencakup kedua panel, flag aktif/mati, akses silang HTTP/Livewire, revokasi sesi, throttle, forced change serta redaksi audit/log. Review teknis read-only tidak menemukan kebutuhan perubahan kode untuk AC task; status T-41/T-49 dan checkbox F1-13 diperbarui. [Pemetaan tes, hasil dan batas](testing.md#f1-13---regresi-keamanan-dua-panel-14-november-2026). Perubahan hanya dokumentasi, tanpa tes duplikat, commit/push/CI baru atau deployment; G0, K-08, hosting dan modul mendatang tetap terbuka.
