# PRODUCT REQUIREMENTS DOCUMENT (PRD)

## Sistem Informasi Balai Penyuluhan KB Kecamatan

- **Versi:** 0.8 — baseline Filament dua panel + fase pengembangan + hasil review PM/IT (lihat `docs/CHANGELOG.md`)
- **Tanggal:** 27 Oktober 2026
- **Status:** Baseline teknis v0.8; pengerjaan proyek didelegasikan kepada pengembang, persetujuan operasional/serah terima dicatat terpisah (lihat §16 dan `docs/persetujuan_balai_template.md`)
- **Cakupan:** satu Balai, satu kecamatan operasional, beberapa desa/kelurahan
- **Rujukan visual:** SIGA Kemendukbangga; bukan integrasi otomatis atau duplikasi fitur SIGA

> **Status aturan:** **Disepakati** = kebutuhan yang dikonfirmasi; **Baseline teknis developer** = keputusan implementasi untuk melanjutkan pekerjaan setelah penyerahan pengerjaan oleh Balai; **Perlu verifikasi lapangan** = data/kebijakan instansi belum tersedia; **Ditunda** = di luar MVP; **Keputusan terbuka (gerbang)** = keputusan yang harus diambil pihak berwenang sebelum pekerjaan terkait dilanjutkan (mis. K-08). Delegasi pengerjaan tidak sama dengan pengalihan kepemilikan akun, data, atau kewenangan administratif Balai.

## 1. Ringkasan dan tujuan

Website internal untuk mengelola referensi wilayah, RW/RT, PLKB, identitas dan penugasan Kader, kelompok kegiatan BKB/BKR/BKL/UPPKA/PIK-R, akun, dashboard, dan riwayat/audit. Tujuan: menghindari data identitas ganda, menjaga riwayat penugasan, memastikan hak akses, dan memudahkan administrasi Balai. Bukan pengganti SIGA nasional.

**Ukuran keberhasilan MVP (rancangan AC):** seluruh skenario penerimaan prioritas P0 yang berlaku pada §9 lulus (fitur Kader bersyarat K-08; flag mati tetap wajib diuji); tidak ada akses silang Kader; data riwayat tidak hilang akibat perubahan penugasan; backup dan uji pemulihan terdokumentasi sebelum go-live.

**Ukuran keberhasilan adopsi (ditetapkan bersama Balai, lihat §16.4):** persentase Kader/PLKB/Poktan yang sudah terdata dibanding data awal Balai; jumlah duplikat NIK/kode yang tertolak sistem; waktu Admin menyiapkan rekap keanggotaan per jenis kelompok dibanding cara lama; jumlah permintaan koreksi data per bulan.

## 2. Pengguna dan hak akses

| Pihak | Login | Hak utama |
|---|---|---|
| Admin | Ya | CRUD wilayah lokal, PLKB, Kader, kelompok; kelola penugasan, akun Kader; dashboard; Register baca-saja; Audit Log baca-saja |
| Kader | Ya | Dashboard pribadi, Profil Saya, Riwayat Penugasan Saya; tidak melihat master data/identitas orang lain |
| PLKB | Tidak | Hanya entitas data dan penugasan wilayah binaan |
| Pimpinan Balai | Tidak | Persetujuan offline untuk pemulihan Admin darurat |
| Pendukung teknis | Tidak sebagai role aplikasi | Pemeliharaan teknis melalui prosedur terotorisasi |

**Aturan:** hanya role `admin` dan `kader`; tidak ada registrasi publik. Penugasan aktif tidak otomatis memberikan akses ketika akun nonaktif. Kader tanpa penugasan aktif tetap dapat mengakses profil/riwayat miliknya jika akun aktif. Hak Kader bersifat baca-saja kecuali mengubah password sendiri (K-07); apakah panel Kader termasuk MVP menunggu keputusan K-08.

## 3. Ruang lingkup MVP dan pengecualian

### 3.1 Termasuk MVP

1. Login, logout, ubah password, password sementara wajib diganti, middleware otorisasi.
2. Referensi wilayah Bati-Bati baca-saja; CRUD RW dan RT lokal melalui Data Wilayah.
3. CRUD PLKB dan pengelolaan riwayat penugasan wilayah binaan.
4. CRUD identitas Kader; penugasan PPKBD/Sub PPKBD; keanggotaan Poktan dan riwayat.
5. CRUD Kelompok Kegiatan melalui lima submenu Dallap → Kartu Pendaftaran.
6. Dallap → Register → Kader Kelompok Kegiatan baca-saja dari data keanggotaan.
7. Manajemen akun Kader oleh Admin; profil dan riwayat pribadi Kader.
8. Dashboard berdasarkan peran; Audit Log Admin baca-saja.
9. Backup, dokumentasi deployment, keamanan dasar, dan pengujian penerimaan.
10. Impor data awal Balai melalui command teknis terkontrol (bukan fitur UI), sesuai K-09 dan `docs/import_data_awal.md`.

### 3.2 Ditunda / bukan cakupan MVP

- **Yan KB** dan **Laporan Internal Kantor**: navigasi konseptual boleh didokumentasikan tetapi implementasi ditunda sampai ada keputusan lanjutan.
- **Laporan Kegiatan Poktan** dan **Laporan Dallap**: dikeluarkan dari agenda implementasi aktif; tidak dibuat menu/form/proses baru tanpa instruksi eksplisit.
- Tidak ada integrasi resmi SIGA/Kemendagri real-time, pendaftaran publik, akun PLKB, atau role Pimpinan.
- Tidak menambah atribut kelompok yang hanya terlihat pada referensi SIGA (SK, sumber dana, media sosial, dll.).
- Ekspor/cetak Register atau daftar (Excel/PDF) tidak termasuk MVP. Kebutuhan ini sangat mungkin muncul dari Balai; dicatat sebagai calon permintaan perubahan dan ditanyakan pada demo DG-4 (§15.5), bukan dibangun diam-diam.

## 4. Navigasi

### Admin

```text
Dashboard
Master Data
  Data Wilayah
  Data Petugas Lapangan (PLKB)
  Data Kader
    Kader Wilayah (PPKBD / Sub PPKBD)
    Kader Kelompok Kegiatan (Poktan)
  Manajemen Akun
Dallap
  Kartu Pendaftaran
    Kelompok Kegiatan
      BKB | BKR | BKL | UPPKA | PIK-R
  Register (READ)
    Kader Kelompok Kegiatan
      BKB | BKR | BKL | UPPKA | PIK-R
Pengaturan
  Audit Log (READ)
Akun
  Profil Saya
  Keluar
```
**Ditunda, tidak perlu ditampilkan sebagai menu aktif:** Yan KB; Laporan → Laporan Internal Kantor.

### Kader

```text
Dashboard
Akun
  Profil Saya
    Riwayat Penugasan Saya
  Keluar
```
Menu operasional lain bergantung pada penugasan dan fitur yang kelak disetujui; **tidak boleh dihasilkan secara spekulatif**. Saat tidak ada penugasan aktif, hanya akses pribadi yang berlaku.

## 5. Kebutuhan fungsional dan aturan bisnis

**Nilai opsional kosong:** field opsional yang tidak diisi disimpan sebagai `NULL`, bukan teks kosong. Untuk input teks opsional, `""` atau hanya whitespace dinormalisasi ke `NULL`; nilai terisi tetap divalidasi sesuai field, tanpa mengubah password/rahasia atau menganggap `0`/`false` sebagai kosong. Berlaku pada pembuatan/perubahan serta command/impor melalui service yang sama. Pada update parsial, field yang tidak dikirim tidak otomatis dihapus; field opsional yang sengaja dikosongkan menjadi `NULL`. Field wajib atau wajib bersyarat tetap ditolak bila kosong. Wajib/opsional mengikuti K-02/K-03/K-06 dan aturan domain terkait.

Audit membandingkan nilai setelah normalisasi domain dan sebelum redaksi: input kosong dan `NULL` pada field opsional tidak menjadi dua keadaan bisnis berbeda. Simpan nilai tersamar/penanda perubahan sesuai FR-10; jangan menyimpan teks kosong sebagai nilai domain baru hanya demi audit.

### FR-01 Referensi wilayah, RW dan RT

- **Induk RW/RT yang sudah digunakan:** RW yang memiliki RT anak atau sudah direferensikan data operasional/histori tidak boleh diubah Desa/Kelurahan induknya; RT yang sudah direferensikan tidak boleh diubah RW induknya. Termasuk referensi pada kelompok nonaktif dan penugasan historis/dibatalkan; status nonaktif atau pembatalan tidak membuat referensi tersebut menjadi belum pernah dipakai. Data yang belum memiliki anak/referensi boleh dipindah bila hierarki, kecamatan operasional, status dan keunikan nomor pada induk baru valid. Tolak perubahan induk terpakai pada backend, termasuk request dimodifikasi dan jalur impor yang tersedia; jangan memindahkan relasi atau menulis ulang histori otomatis. RW/RT domisili Kader berupa teks tidak ikut aturan FK ini.

- **RW nonaktif dan status RT:** menonaktifkan RW tidak mengubah `status_aktif` RT anak. RT hanya dapat dipilih untuk entri operasional baru bila RT dan RW induknya sama-sama aktif; validasi backend wajib menolak pilihan RT di bawah RW nonaktif, termasuk request dimodifikasi. Mengaktifkan kembali RW tidak mengaktifkan RT yang sebelumnya nonaktif. Relasi dan histori yang sudah tersimpan tetap utuh dan dapat ditampilkan; perubahan status induk tidak mengakhiri penugasan atau keanggotaan secara otomatis. Ketentuan ini tidak berlaku pada RW/RT domisili Kader yang berupa teks.
- **Kesetaraan nomor RW/RT:** `1`, `01` dan `001` dianggap nomor yang sama. Keunikan RW berlaku per Desa/Kelurahan; RT per RW. Format teks dengan nol depan tetap dapat disimpan/ditampilkan, tetapi pemeriksaan unik menggunakan nilai pembanding yang mengabaikan nol depan setelah trim spasi tepi. Berlaku pada create/update dan jalur impor yang tersedia; jangan mengandalkan validasi UI saja. Aturan ini tidak mengubah kode referensi wilayah, kode SIGA atau RW/RT domisili Kader yang berupa teks bebas.
- Hierarki `provinsi → kabupaten/kota → kecamatan → desa/kelurahan` diimpor dari dataset komunitas `cahyadsn/wilayah` berbasis referensi Kemendagri; **sumber, versi, lisensi, struktur dan pemetaan kode wajib diperiksa sebelum F1-01/F1-02; hasilnya diverifikasi kembali saat impor F2**. Impor hanya Kalimantan Selatan, Tanah Laut, Bati-Bati dan 14 desanya. Admin membaca referensi tersebut dan mengelola RW/RT melalui halaman Data Wilayah.
- Data operasional hanya dalam kecamatan Balai. Domisili baru atau perubahan domisili Kader dibatasi ke 14 desa Kecamatan Bati-Bati. Kecamatan operasional ditetapkan sebagai **konfigurasi aplikasi** (kode kecamatan), bukan tabel baru; nilainya dikonfirmasi Balai pada F0 (prototipe memakai kode placeholder yang terdokumentasi).
- Admin CRUD RW dalam Desa/Kelurahan dan RT dalam RW. Nomor RW unik per Desa; nomor RT unik per RW; kode/nomor disimpan sebagai teks bila diperlukan untuk menjaga nol awal.
- RW/RT yang sudah digunakan tidak dihapus permanen; nonaktifkan. Referensi nonaktif tidak tersedia untuk penugasan/entri baru.
- Pembaruan dataset nasional hanya melalui prosedur teknis manual, setelah validasi dan backup; tidak ada tombol update dataset di Admin.

### FR-02 Identitas Kader

**13 atribut:** NIK, nama lengkap, jenis kelamin, tempat lahir, tanggal lahir, nomor telepon, provinsi domisili, kabupaten/kota domisili, kecamatan domisili, desa/kelurahan domisili, RW domisili, RT domisili, alamat lengkap tambahan (opsional).
- Field wajib/opsional identitas Kader mengikuti **K-06**.
- NIK 16 digit unik, disimpan sebagai teks, bukan primary key. Tidak ada verifikasi otomatis Dukcapil.
- Domisili empat tingkat menggunakan referensi nasional; RW dan RT domisili berupa teks (bukan FK RW/RT operasional Balai).
- Satu identitas Kader dapat memiliki satu penugasan Wilayah aktif **dan** satu keanggotaan Poktan aktif sekaligus, tetapi tidak lebih dari satu aktif pada masing-masing kategori.
- Admin boleh mengoreksi NIK dengan alasan wajib, menjaga ID/riwayat, serta audit nilai sebelum/sesudah.
- Kader yang memiliki riwayat/dependensi tidak boleh dihapus permanen; identitas yang belum digunakan dapat dihapus oleh Admin sesuai audit.

### FR-03 Penugasan Kader Wilayah

- PPKBD pada Desa/Kelurahan; Sub PPKBD pada RW. Maksimal satu penugasan Wilayah aktif per Kader, satu PPKBD aktif per Desa, satu Sub PPKBD aktif per RW.
- Penugasan harus dalam kecamatan Balai. Tanggal mulai wajib; tanggal akhir tidak sebelum tanggal mulai; backdating diperbolehkan untuk kejadian aktual; interval penugasan tidak boleh tumpang tindih secara tidak sah.
- Pergantian: akhiri penugasan lama dengan tanggal akhir/alasan, lalu buat penugasan baru dalam transaksi atomik. Riwayat lama tetap ada. Penugasan ulang menggunakan identitas/akun lama.
- **Pemindahan dari sisi Kader** (mis. Kader yang sama dari PPKBD Desa A menjadi Sub PPKBD RW B, atau pindah antar Desa) memakai alur yang sama: akhiri penugasan aktif Kader pada H-1, buat penugasan baru dengan `mulai_baru > mulai_lama`, dalam satu transaksi yang mengunci Kader dan target lama/baru. Jika target baru sudah berpetugas aktif, pergantian target tersebut harus dilakukan lebih dulu atau ditolak dengan pesan jelas.
- Koreksi tanggal/riwayat membutuhkan alasan dan audit sebelum/sesudah; tidak boleh membuat interval bertumpuk atau dua petugas pada target sama di tanggal sama. Aturan periode inklusif, H-1 dan penolakan pergantian pada tanggal mulai lama (DATE-01) mengikuti K-04; entri keliru ditangani melalui koreksi/pembatalan beralasan, bukan membuat akhir sebelum mulai. Baseline teknis ini tetap dikonfirmasi dengan Balai.

- Pembatalan hanya untuk entri penugasan Kader Wilayah yang keliru, bukan pengakhiran tugas yang benar-benar terjadi. Hanya Admin boleh membatalkan dengan alasan wajib: isi `dibatalkan_at` dan `alasan_pembatalan`, pertahankan tanggal asli, kunci Kader lalu target dalam urutan tetap, dan simpan aktor serta before/after di audit dalam transaksi yang sama. Kegagalan audit menggagalkan seluruh transaksi. Rekaman tetap terlihat pada histori berlabel "Dibatalkan", tetapi tidak dihitung sebagai aktif, pengisi target, agregat aktif, atau konflik periode (termasuk periode historis). Tidak ada penghapusan atau pemulihan entri batal pada MVP; pengganti dibuat melalui alur penugasan biasa. Review manusia atas otorisasi, locking dan audit wajib sebelum implementasi area kritis.
- Penugasan Wilayah aktif hanya jika `tanggal_berakhir IS NULL AND dibatalkan_at IS NULL`.

### FR-04 Keanggotaan Poktan Kader

- Jenis BKB, BKR, BKL, UPPKA, PIK-R; maksimal satu keanggotaan Poktan aktif per Kader pada satu waktu.
- Keanggotaan hanya pada kelompok aktif dalam kecamatan Balai.
- Pindah kelompok: tutup keanggotaan lama dengan tanggal akhir dan alasan, buat yang baru dengan tanggal mulai, dalam satu transaksi; tidak boleh tumpang tindih, riwayat tetap tersedia.
- Koreksi histori dengan alasan dan audit. Register Dallap membaca sumber data yang sama tanpa duplikasi.

- **Pembatalan entri keliru:** jika Kader atau kelompok salah dipilih, Admin membatalkan entri dengan alasan wajib lalu membuat entri benar melalui alur keanggotaan biasa; bukan mengganti Kader/kelompok pada entri lama. Simpan `dibatalkan_at` dan `alasan_pembatalan`, pertahankan ID, relasi dan tanggal asli, serta tampilkan label Dibatalkan pada histori Master Data (dan riwayat pribadi bila panel Kader aktif). Tidak ada delete/restore entri batal pada MVP. Pembatalan berbeda dari pengakhiran keanggotaan yang benar-benar terjadi.
- Pembatalan mengunci Kader lalu kelompok terkait dan menulis audit aktor/before-after dalam transaksi yang sama; kegagalan audit menggagalkan seluruh pembatalan. Seluruh mutasi keanggotaan terkait memakai urutan lock yang sama; transfer mengunci kelompok lama/baru menurut ID menaik. Entri batal tidak dihitung sebagai aktif, anggota kelompok, agregat aktif atau konflik periode, dan tidak muncul pada seluruh filter Register (termasuk Semua). Register menampilkan keanggotaan sah; histori batal diperiksa melalui Master Data. Pengganti tetap harus lolos konflik dengan entri sah. Review manusia dan tes negatif/konkurensi wajib sebelum implementasi area kritis.

### FR-05 PLKB

**15 atribut konseptual:** NIK, NIP, nama lengkap, jenis kelamin, tempat lahir, tanggal lahir, alamat, nomor HP, pangkat/golongan, jabatan, status kepegawaian, pendidikan terakhir, tanggal mulai tugas, wilayah binaan, status aktif.
- NIK 16 digit unik; NIP atribut terpisah. Wilayah binaan bukan kolom teks jamak, melainkan relasi `penugasan_plkb` PLKB–Desa/Kelurahan (M:N). Tidak boleh ada pasangan aktif duplikat.
- Pengakhiran penugasan: tanggal akhir, alasan, aktor Admin dan waktu audit; riwayat dipertahankan.
- Sebelum PLKB dinonaktifkan, seluruh penugasan aktif harus diakhiri. PLKB yang sudah punya riwayat tidak boleh dihapus permanen; yang belum mempunyai dependensi dapat dihapus oleh Admin.
- Pilihan baku pangkat, jabatan, status kepegawaian, pendidikan, dan wajib/opsional atribut selain NIK **perlu konfirmasi instansi**; jangan mengarang enum resmi.

- **Pembatalan penugasan keliru:** bila petugas atau Desa salah dipilih, hanya Admin boleh membatalkan dengan alasan wajib, lalu membuat entri benar melalui alur biasa. Simpan `dibatalkan_at` dan `alasan_pembatalan`, pertahankan ID/relasi/tanggal asli dengan label Dibatalkan pada histori; tanpa menimpa petugas/Desa atau delete/restore entri batal. Pembatalan berbeda dari pengakhiran tugas aktual.
- Pembatalan mengunci PLKB lalu Desa, memvalidasi ulang dan menyimpan audit aktor/alasan/before-after bersama mutasi dalam satu transaksi; audit gagal berarti rollback. Pembuatan/pengakhiran memakai urutan lock sama; nonaktif PLKB mengunci induk PLKB sebelum memeriksa tugas aktif. Entri batal dikecualikan dari aktif, agregat aktif, konflik periode dan pemeriksaan tugas aktif saat nonaktif PLKB. Pengganti harus memenuhi status petugas/lokasi dan konflik entri sah. Review manusia serta tes negatif/konkurensi wajib sebelum implementasi area kritis.

### FR-06 Kelompok Kegiatan

- **Integritas lokasi berlapis:** selain validasi backend, constraint database gabungan wajib memastikan RW kelompok berada pada Desa terpilih dan RT berada pada RW terpilih. Desa tetap wajib; RW/RT tetap opsional, tetapi RT terisi mewajibkan RW. Foreign key biasa yang hanya membuktikan setiap ID ada tidak cukup. Rancangan fisik dan enforcement diverifikasi pada MySQL sebelum migration final; ketidakcocokan lingkungan harus dilaporkan, bukan diam-diam menurunkan perlindungan ke validasi UI/service saja.

**14 atribut konseptual:** ID internal otomatis, kode kelompok, nama kelompok, jenis kelompok otomatis dari submenu, Desa/Kelurahan, RW opsional, RT opsional, alamat sekretariat, tanggal pembentukan, nama ketua (teks), nomor HP ketua, status aktif, nama pembina (teks), keterangan.
- Lima submenu menggunakan satu entitas/komponen UI bersama; `jenis_kelompok` ditetapkan sistem dari submenu, tidak dipilih manual.
- `kode_kelompok` **diisi manual menggunakan kode resmi yang telah ada di SIGA**, wajib unik, tidak digenerate otomatis. Koreksi kode membutuhkan alasan, audit sebelum/sesudah, dan tidak mengubah ID internal.
- Desa/Kelurahan wajib dan harus dalam kecamatan Balai. RW/RT opsional; bila RT diisi, RW wajib diisi; validasi RT berada di RW dan RW berada di Desa terpilih.
- Sebelum kelompok dinonaktifkan, seluruh keanggotaan Kader aktif harus diakhiri. Kelompok dengan riwayat keanggotaan tidak boleh dihapus permanen; kelompok tanpa dependensi dapat dihapus oleh Admin.
- Nama ketua dan pembina adalah teks bebas, **bukan FK Kader**. Tidak ada field SIGA tambahan tanpa persetujuan.

### FR-07 Dallap Register

- Admin dapat melihat daftar Kader Poktan per jenis BKB/BKR/BKL/UPPKA/PIK-R; data bersumber dari identitas dan keanggotaan yang ada.
- **Status dan filter:** tampilan bawaan hanya keanggotaan aktif (`tanggal_berakhir IS NULL AND dibatalkan_at IS NULL`). Filter status keanggotaan menyediakan **Aktif**, **Berakhir**, dan **Semua**; reset filter mengembalikan pilihan Aktif. Status ini adalah status keanggotaan, bukan status akun Kader atau status kelompok. Keanggotaan berakhir tetap dapat dilihat meskipun kelompok sudah nonaktif.
- Satu baris Register mewakili satu rekaman keanggotaan, sehingga riwayat beberapa periode Kader yang sama tidak digabung atau dihilangkan. Filter status tetap dibatasi jenis kelompok sesuai submenu dan tidak mengubah data.
- **Kolom Register:** nama Kader, NIK tersamar, nama kelompok, kode kelompok, Desa/Kelurahan lokasi kelompok, status keanggotaan, tanggal mulai dan tanggal akhir. Desa merujuk lokasi kelompok, bukan domisili Kader; tanggal diambil dari periode keanggotaan terkait. Tanggal akhir NULL ditampilkan sebagai tanda `—`, bukan tanggal buatan.
- Tidak ada create/edit/delete identitas atau keanggotaan dari layar Register; perubahan hanya melalui Master Data.
- **Urutan bawaan Register:** nama Kader A–Z pada semua pilihan filter status dan jenis kelompok. Untuk nama yang sama, gunakan ID keanggotaan menaik sebagai pengurut tambahan agar pagination stabil; ID tersebut tidak perlu menjadi kolom tampilan.

### FR-08 Akun, login, profil

- **Ubah password sendiri pada sesi normal:** Admin dan Kader wajib memasukkan password lama yang benar, password baru minimal 12 karakter dan konfirmasinya. Password lama kosong/salah atau konfirmasi tidak cocok ditolak backend, termasuk request Livewire dimodifikasi, tanpa mengubah password atau flag akun; jangan log input rahasia. Operasi hanya untuk akun pengguna yang sedang login, bukan ID akun dari request. Kader tetap tidak boleh mengubah identitas/kontak; panel pribadi bersyarat K-08. Ketentuan ini mengatur perubahan sukarela pada sesi normal, bukan menyamakan alur forced change password sementara dengan perubahan sukarela.
- **Sesi sesudah perubahan password sukarela:** setelah password dan audit wajib berhasil commit, pertahankan hanya sesi pengguna yang melakukan perubahan dengan regenerasi ID sesi; ID lama tidak boleh dapat digunakan kembali. Cabut seluruh sesi lain akun itu di semua perangkat, tanpa mencabut sesi pengguna lain. Sesi yang dipertahankan memakai kredensial/keadaan autentikasi terbaru dan tetap mengikuti idle 30 menit tanpa remember-me. Kegagalan validasi/audit tidak mengubah password atau mencabut sesi; kegagalan pembersihan storage setelah commit tidak boleh membolehkan sesi lain/ID lama digunakan. Rancangan pembeda sesi aktif dan sesi direvokasi direview manusia sesuai driver/paket; ini tidak melonggarkan aturan reset/pemulihan darurat yang mewajibkan login baru dan forced change.

- **Integritas role dan identitas:** backend dan CHECK database wajib menegakkan `(role = 'admin' AND kader_id IS NULL) OR (role = 'kader' AND kader_id IS NOT NULL)`. `kader_id` non-NULL tetap FK ke identitas Kader yang ada dan UNIQUE agar satu identitas maksimal satu akun. Aturan tidak berubah saat flag Kader mati. Constraint bukan izin mengubah role/kaitan identitas: otorisasi backend tetap wajib, tidak ada tambah Admin lewat UI atau pengalihan akun lewat parameter yang dipalsukan. Verifikasi enforcement MySQL sebelum migration final; laporkan ketidakcocokan untuk keputusan, bukan fallback diam-diam.

- **Tanpa Ingat saya pada MVP:** kedua panel tidak menyediakan login persisten/remember-me. Jangan menerbitkan atau menerima cookie/token remember-me untuk memulihkan autentikasi; field/request yang dimodifikasi tidak boleh mengaktifkannya. Setelah sesi berakhir atau idle 30 menit, pengguna harus login kembali dengan kredensial; tidak ada pemulihan otomatis melalui remember-me. Logout, reset password dan nonaktif akun tetap mengikuti pencabutan akses yang berlaku.

- **Username:** normalisasi dengan satu fungsi bersama: trim spasi tepi, lalu huruf kecil; simpan dan tampilkan bentuk normal. Panjang 3–30 karakter setelah normalisasi, hanya ASCII `a-z`, `0-9`, `.`, `_`, `-`. Spasi tengah, aksen, emoji dan karakter lain ditolak; jangan memotong, menghapus karakter terlarang atau mentransliterasi agar input terlihat valid. Tidak ada aturan tambahan posisi tanda baca.
- **Konsistensi identitas login:** provisioning Admin, pembuatan/perubahan akun, pemeriksaan unik, login kedua panel dan kunci limiter identitas memakai normalisasi/validator yang sama. `KaderAni`, `kaderani` dan ` kaderani ` dianggap satu identitas; duplikat ditolak backend dan constraint DB. Input login invalid tetap mendapat pesan generik dan tercakup limiter IP K-01. Password tidak mengikuti normalisasi, whitelist karakter atau batas panjang username.
- Username unik, bukan NIK; satu akun per Kader. Admin membuat akun dengan memilih Kader yang belum memiliki akun; tidak ada tombol Tambah Admin.
- Password sementara dihasilkan acak, ditampilkan satu kali kepada Admin untuk disampaikan melalui kanal aman, disimpan dalam hash; wajib diganti saat login pertama atau setelah reset. Minimal 12 karakter untuk password baru.
- Admin dapat mengubah username Kader dengan alasan, audit nilai lama/baru; Admin dapat reset password Kader, mengaktifkan/menonaktifkan akun dengan alasan dan audit. Akun nonaktif tidak dapat login dan sesi yang ada dicabut; penugasan tidak otomatis berakhir.
- Admin pertama diprovisikan melalui Seeder/prosedur aman tanpa kredensial default yang dibagikan; Admin mengubah password sendiri melalui Profil Saya dengan verifikasi password lama.
- Pemulihan Admin darurat dilakukan secara teknis dengan persetujuan tertulis offline Pimpinan Balai; tanpa role baru di aplikasi, tanpa mencatat password di formulir, dan dengan audit.
- **Akses sesudah pemulihan Admin:** setelah transaksi pemulihan dan audit berhasil commit, seluruh sesi lama Admin tersebut dicabut di semua perangkat; Admin harus login dengan password sementara baru lalu menggantinya sebelum mengakses fitur, termasuk request Livewire. Sesi pengguna lain tidak dicabut. Password lama tidak dapat login; jangan menerbitkan remember-me atau mencatat password sementara di audit/log/berita acara. Jika audit gagal, perubahan akun rollback dan pencabutan sesi tidak dilakukan. Penanganan pencabutan sesi pascacommit harus memastikan sesi lama tidak dapat digunakan lagi meskipun penghapusan fisik sesi gagal; forced change saja tidak cukup untuk mengizinkan sesi lama masuk ke halaman ganti password. Rancangan revokasi backend dan tesnya direview manusia sebelum implementasi; rincian teknis mengikuti paket/session driver terpasang.
- Session idle timeout 30 menit; logout mengakhiri sesi. Admin hanya mengelola akun Kader dari UI.
- Login memakai **username** (bukan email); tidak ada reset password via email. Aturan password: minimal 12 karakter tanpa aturan komposisi rumit; panduan menganjurkan frasa sandi dan tersedia tombol tampil/sembunyi agar tidak memicu lonjakan permintaan reset. Admin: aktifkan autentikasi dua faktor bila didukung Filament 5 (P1, verifikasi saat F1).
- Kader tidak dapat mengubah identitas atau kontak sendiri; hanya password sendiri (K-07). Koreksi dilakukan Admin dengan audit.
- Pembatasan percobaan login kedua panel mengikuti K-01; nilai ambang dan perilaku counter ditetapkan hanya pada bagian tersebut.

### FR-09 Dashboard

- **Admin:** total Kader, PLKB aktif, kelompok aktif, akun Kader aktif; grafik batang jumlah kelompok per lima jenis; jumlah PPKBD/Sub PPKBD aktif; tabel Kader dan kelompok terbaru. Angka berasal dari database.
- **Kader:** profil singkat, penugasan Wilayah aktif, keanggotaan Poktan aktif, status akun, tautan Profil Saya dan Riwayat Penugasan Saya; tidak menampilkan data Kader lain/agregat kecamatan.

### FR-10 Audit Log

- **Kunci HMAC NIK:** gunakan kunci rahasia khusus audit, terpisah dari `APP_KEY`, password dan kunci enkripsi backup. Simpan pada konfigurasi rahasia di luar repo; jangan memakai fallback ke APP_KEY, mencatat atau menampilkan nilainya. Sertakan identitas versi kunci non-rahasia pada metadata HMAC agar audit historis tetap dapat ditelusuri saat kunci berubah. Perubahan APP_KEY tidak boleh mengubah HMAC audit dengan kunci audit yang sama. Kunci audit tidak tersedia/tidak valid menggagalkan mutasi yang memerlukan HMAC, mengikuti rollback audit wajib; jangan membuat HMAC kosong/tanpa kunci atau menyimpan NIK lengkap sebagai pengganti. Penguasaan dan pemulihan kunci audit menjadi bagian serah terima Balai; prosedur rotasi/retensi versi lama dirinci sebelum produksi, tanpa menulis ulang audit historis.

- **Telepon/alamat pada audit:** jangan menyimpan nomor telepon atau alamat lengkap dalam audit. Untuk field telepon/kontak dan alamat Kader, PLKB maupun kelompok/ketua, simpan nama field, representasi tersamar sebelum/sesudah dan penanda boolean `berubah` hasil perbandingan nilai sebelum redaksi. Baseline redaksi: telepon terisi menampilkan paling banyak 4 digit terakhir (jika kurang dari 4 digit, samarkan seluruhnya), alamat terisi diganti `[alamat disamarkan]`; NULL (termasuk input kosong setelah normalisasi) dibedakan dari nilai terisi. Penanda perubahan tetap benar walau hasil masking sebelum/sesudah sama. Jangan menaruh nilai lengkap pada alasan bebas, metadata, notifikasi audit atau log/pelacak error. Data operasional asli tetap mengikuti hak akses modul; kebijakan ini tidak mengubah datanya.
- **Kegagalan audit pada mutasi kritis:** perubahan domain dan audit wajib berhasil dalam transaksi database yang sama. Berlaku pada pembuatan/pergantian/pemindahan/pengakhiran/pembatalan/koreksi penugasan dan keanggotaan, koreksi NIK/kode kelompok, serta provisioning/pembuatan/perubahan username/reset password/perubahan status akun dan mutasi sensitif lain yang wajib diaudit. Audit gagal berarti rollback seluruh perubahan terkait; tidak boleh melanjutkan tanpa audit atau mengantrekan audit wajib untuk setelah commit. Berlaku lintas UI/HTTP/Livewire dan command/impor.
- Password sementara hanya ditampilkan/disalurkan setelah transaksi pembuatan/reset dan audit berhasil commit, tanpa menyimpannya dalam audit/log. Efek di luar transaksi DB seperti pencabutan sesi, cache dan notifikasi tidak dijalankan sebelum commit; bila efek pascacommit gagal, tangani secara eksplisit tanpa mengklaim transaksi DB ikut rollback. Kegagalan audit tidak boleh mengubah password/status akun atau mencabut sesi lama. Pemeriksaan status akun/forced password change pada setiap request tetap wajib dan tidak bergantung hanya pada penghapusan sesi.
- Admin melihat log baca-saja di Pengaturan → Audit Log; tidak dapat edit/hapus log lewat UI.
- Catat aktor, aksi, jenis/ID entitas, waktu, alasan dan before/after bila relevan; **jangan simpan password, token, atau rahasia**. Nilai NIK pada before/after disimpan **tersamar** (mis. 6 digit awal + 4 digit akhir) disertai hash berkunci (HMAC) agar perubahan terbukti tanpa menyimpan NIK lengkap di log retensi 2 tahun.
- Audit Log tidak dapat diubah/dihapus oleh aplikasi: perlindungan model/service dan database sama-sama wajib. Akun database runtime aplikasi hanya boleh INSERT/SELECT pada audit_logs (tanpa UPDATE/DELETE/DDL atau kemampuan menonaktifkan pengaman), atau mekanisme trigger setara yang benar-benar menolak mutasi oleh akun runtime. Pilih dan buktikan mekanismenya pada hosting target sejak F0-09/F1; ketidakmampuan hosting adalah blocker yang harus diputuskan, bukan alasan memakai model-only diam-diam. Kredensial migration/restore/pemeliharaan berizin terpisah dari runtime dan tidak tersedia bagi aplikasi; tindakan pemeliharaan mengikuti retensi minimal dua tahun serta prosedur instansi, bukan fitur hapus audit UI. Ini tidak mengklaim melindungi data dari administrator database yang berwenang penuh.
- Simpan setidaknya dua tahun, terpisah dari kebijakan retensi backup tujuh hari. Akses dibatasi Admin/teknis berwenang.

## 6. User Stories dan Acceptance Criteria

| ID | User story | Acceptance criteria yang dapat diuji | Prioritas |
|---|---|---|---|
| US-01 | Sebagai Admin, saya ingin melihat wilayah nasional dan mengelola RW/RT | Nasional read-only; RW unik per Desa, RT unik per RW; FK/hierarki valid; referensi terpakai tidak hard-delete | P0 |
| US-02 | Sebagai Admin, saya ingin mendaftarkan Kader satu kali | NIK 16 digit unik; duplikat ditolak; domisili baru atau perubahan domisili dibatasi ke 14 desa Bati-Bati; penugasan luar kecamatan ditolak | P0 |
| US-03 | Sebagai Admin, saya ingin menunjuk PPKBD/Sub PPKBD | Satu tugas Wilayah aktif per Kader; satu petugas aktif per target; perubahan tersimpan atomik | P0 |
| US-04 | Sebagai Admin, saya ingin mengganti/mengakhiri penugasan | Alasan dan tanggal wajib; histori dapat dilihat; interval tidak tumpang tindih; audit ada | P0 |
| US-05 | Sebagai Admin, saya ingin menugaskan Kader ke Poktan | Maksimal satu Poktan aktif per Kader; perpindahan menutup lama dan membuat baru atomik; histori tetap | P0 |
| US-06 | Sebagai Admin, saya ingin mengelola PLKB | NIK unik; beberapa Desa per PLKB dan beberapa PLKB per Desa; tidak ada pasangan aktif duplikat | P0 |
| US-07 | Sebagai Admin, saya ingin mengakhiri penugasan PLKB | Tanggal akhir/alasan/aktor tercatat; nonaktif PLKB ditolak selama penugasan aktif | P0 |
| US-08 | Sebagai Admin, saya ingin membuat kelompok BKB/BKR/BKL/UPPKA/PIK-R | Jenis otomatis sesuai submenu; kode manual unik; Desa wajib; RT hanya boleh jika RW valid | P0 |
| US-09 | Sebagai Admin, saya ingin menjaga histori kelompok | Nonaktif ditolak jika ada anggota aktif; kelompok dengan riwayat tidak dapat hard-delete; koreksi kode diaudit | P0 |
| US-10 | Sebagai Admin, saya ingin melihat Register Dallap | Data benar per jenis; bawaan Aktif; filter Aktif/Berakhir/Semua sesuai tanggal akhir, satu baris per keanggotaan; reset kembali Aktif; tidak ada aksi mutasi | P0 |
| US-11 | Sebagai Admin, saya ingin mengelola akun Kader | Akun hanya untuk Kader terdaftar dan belum punya akun; username unik; password sementara sekali tampil dan wajib diganti | P0 |
| US-12 | Sebagai Admin, saya ingin menonaktifkan/reset akun Kader | Alasan dan audit ada; sesi lama dicabut; login ditolak saat nonaktif; penugasan tidak berubah | P0 |
| US-13 | Sebagai Kader, saya ingin melihat profil dan riwayat sendiri | Tidak dapat membuka data Kader lain dengan URL langsung/API; riwayat pribadi tersedia meski tanpa tugas aktif | P0 |
| US-14 | Sebagai Admin, saya ingin melihat dashboard | Nilai kartu/grafik sesuai data aktual; hanya Admin bisa mengakses agregat | P1 |
| US-15 | Sebagai Kader, saya ingin melihat dashboard pribadi | Hanya informasi sendiri, tanpa statistik kecamatan | P0 |
| US-16 | Sebagai Admin, saya ingin memeriksa audit | Perubahan penting tercatat; log baca-saja; tidak berisi rahasia | P0 |
| US-17 | Sebagai pengelola instansi, saya ingin memulihkan data | Backup harian terenkripsi dan terpisah; tujuh backup harian terakhir tersedia; prosedur restore diuji | P0 |
| US-18 | Sebagai pengguna, saya ingin login dengan aman | HTTPS, password hash, session idle 30 menit, pembatasan percobaan login sesuai K-01 (§11, baseline developer) | P0 |

**Catatan K-08:** US-11, US-12, US-13 dan US-15 (serta pengujian terkait) bergantung pada keputusan cakupan panel Kader (K-08, §11). Bila ditunda, keempatnya ditandai Ditunda di `docs/CHANGELOG.md`.

**AC pembatalan US-03/US-04:** non-Admin atau alasan kosong ditolak; histori/audit utuh; posisi bebas tanpa konflik tanggal dari entri batal; kegagalan audit rollback; pembatalan versus penugasan serentak diuji pada MySQL nyata. Semua masih belum dijalankan.

**Aturan umum AC:** penolakan validasi harus menghasilkan pesan jelas dan tidak menyimpan data parsial; operasi multi-record harus rollback jika salah satu langkah gagal; semua aksi administratif sensitif harus diperiksa pada backend, bukan hanya menyembunyikan tombol.

## 7. UI dan inventaris layar

- **Format tanggal tampilan:** gunakan hari tanpa nol depan, nama bulan lengkap bahasa Indonesia dan tahun empat digit, misalnya `3 November 2026`, pada daftar/detail/riwayat/Register serta bagian tanggal audit di kedua panel. Timestamp audit tetap menampilkan jam sesuai zona Balai K-10; keputusan ini tidak menghapus informasi waktu. Nilai tanggal kosong tampil `—`. DATE tetap disimpan sesuai skema; input form mengikuti kemampuan date picker paket terpasang dengan label/petunjuk yang jelas dan validasi server, tanpa memaksa pengguna mengetik nama bulan secara manual.

- Stack UI: Laravel Filament 5 Panel Builder dengan Livewire dan Tailwind CSS 4; dua panel: Admin `/admin` dan Kader `/kader`; halaman tambahan Blade hanya jika memang dibutuhkan. Responsif, Bahasa Indonesia, layout konsisten. Tidak menggunakan AdminLTE 4 sebagai kerangka UI.
- Form Tambah/Edit menggunakan **halaman tersendiri**, bukan modal. Detail bersifat read-only; hapus/nonaktif memakai konfirmasi dengan informasi dampak.
- Tabel mendukung pencarian, filter yang relevan, pagination, empty state, validasi form, notifikasi berhasil/gagal; kontrol cetak yang pernah disebut dalam draf lama **tidak dijadikan fitur wajib** sebelum disetujui.
- Halaman kelompok: lima daftar berdasarkan jenis; kolom nomor, kode, nama, Desa/Kelurahan, status, aksi. Provinsi/Kabupaten/Kecamatan tampil sebagai konteks Balai, filter Desa aktif.
- Form kelompok: bagian Identitas (kode, nama, Desa, RW, RT, alamat sekretariat, ketua, HP ketua) dan Informasi (tanggal pembentukan, pembina, status, keterangan). Jenis otomatis.
- **Inventaris layar utama yang sudah teridentifikasi:** 19 Admin (termasuk Profil Admin), 3 Kader, 2 umum = **24 tampilan utama estimatif**; Audit Log menambah satu tampilan Admin (**25 estimasi**) bila dihitung terpisah. Jumlah ini bukan batas akhir dan tidak menghitung Tambah/Edit/Detail sebagai halaman tersendiri.
- Layar dan menu yang ditunda tidak termasuk estimasi MVP.

## 8. Kebutuhan nonfungsional

| ID | Ketentuan | Status |
|---|---|---|
| NFR-01 | Laravel 13, Filament 5 (Livewire, Tailwind CSS 4), MySQL, Eloquent; dua panel `/admin` dan `/kader`; lokal Laragon Windows (pastikan service memakai MySQL, bukan MariaDB tanpa keputusan perubahan) | Disepakati; kompatibilitas versi dependensi diverifikasi saat implementasi |
| NFR-02 | GitHub repository private; `.env`, kredensial, backup, dan PII nyata tidak di-commit | Disepakati |
| NFR-03 | Hosting managed milik/dikendalikan instansi; developer membantu deployment awal; HTTPS dan cron/scheduler tersedia | Disepakati; vendor/domain belum dipilih |
| NFR-04 | Backup MySQL otomatis harian, simpan 7 backup harian terakhir, **lokasi berbeda dari server utama**, terenkripsi, akses terbatas, log sukses/gagal, panduan restore | Disepakati (minimum 7 harian); usulan tambahan retensi mingguan/bulanan: K-11; kapabilitas provider harus diverifikasi |
| NFR-05 | Audit Log minimal 2 tahun | Disepakati |
| NFR-06 | Validasi server-side, CSRF, RBAC/policies, password hashing, proteksi IDOR, output escaping, transaksi DB untuk perpindahan | Rancangan implementasi keamanan yang wajib diverifikasi dalam pengujian |
| NFR-07 | Checklist aksesibilitas dasar MVP: alur utama dapat dijalankan dengan keyboard, fokus terlihat/tidak terjebak, label dan error jelas, status bertulisan bukan warna saja, serta layout responsif desktop/mobile | Baseline pengguna; pengujian manual/komponen F-11 wajib, tanpa target standar/sertifikasi formal pada MVP |
| NFR-08 | Query berindeks pada NIK, username, kode kelompok, FK, dan tanggal aktif; pagination server-side untuk daftar besar | Rancangan implementasi; ambang latency/beban belum disahkan |
| NFR-09 | Dev dan production database terpisah; data uji sintetis, bukan data pribadi nyata | Disepakati |
| NFR-10 | Dokumen serah terima: README, deployment, panduan Admin, backup/recovery; kepemilikan akun hosting/domain instansi | Disepakati |
| NFR-11 | Privasi: inventaris data pribadi, dasar/otorisasi pemrosesan, retensi, prosedur insiden dan peran pengendali/pelaksana terdokumentasi (§16.2) | Baseline developer; wajib dikonfirmasi Balai (termasuk telaah hukum UU PDP) |
| NFR-12 | Observabilitas minimal: pelacakan error, pemantauan uptime sederhana, peringatan kegagalan backup; log tanpa PII/secret | Baseline developer |
| NFR-13 | Rantai pasok: `composer audit` dan pembaruan dependensi di CI; versi terkunci dan dicatat | Baseline developer |

**Baseline teknis pengembang untuk pengujian:** p95 daftar/dashboard ≤2,5 detik, simpan ≤3 detik, 20 pengguna serentak, 5xx <1%, fixture sintetis ≥1.000 Kader/200 kelompok/50 PLKB/10.000 audit; RPO target ≤24 jam dan RTO uji ≤8 jam. Ini bukan SLA kontraktual. Uptime, biaya, provider dan kebutuhan operasional nyata tetap diverifikasi.

## 9. Rencana pengujian dan penerimaan

1. **Unit/feature test:** validasi NIK, uniqueness, wilayah hierarkis, keanggotaan/penugasan aktif, transisi status, login/reset.
2. **Otorisasi:** Admin vs Kader; URL langsung, ID tampering, akses Register mutasi, akun nonaktif, session revocation.
3. **Integritas/konkurensi:** dua pembuatan yang saling konflik pada Kader/target/pasangan sama hanya boleh menghasilkan satu keberhasilan, tanpa data parsial. Untuk jenis operasi berbeda seperti pembatalan dan pembuatan pengganti, hasil harus setara suatu urutan eksekusi berurutan yang sah: keduanya boleh berhasil bila pembatalan memperoleh lock dan commit lebih dahulu sehingga pembuatan berikutnya valid; bila pembuatan diperiksa lebih dahulu dan masih konflik, pembuatan boleh ditolak. Tidak boleh ada aktif ganda, overlap sah, histori hilang atau audit parsial. Berlaku pada Wilayah, PLKB dan Poktan sesuai aturan relasinya; jangan mewajibkan tepat satu berhasil untuk semua pasangan operasi.
4. **Audit:** koreksi NIK/kode kelompok, username, perubahan status, pergantian penugasan, reset akun; nilai rahasia tidak masuk log.
5. **Dashboard:** agregasi sesuai fixture database; Kader tidak melihat data orang lain.
6. **Backup/restore:** backup terenkripsi di lokasi terpisah, tujuh versi harian, pemulihan ke lingkungan uji dan pemeriksaan konsistensi.
7. **UAT Admin Balai:** jalankan skenario US-01 s.d. US-18 yang relevan dengan data uji; catat bukti, masalah, hasil perbaikan, dan persetujuan.

**Go-live hanya setelah:** semua P0 lulus; kredensial awal aman; backup dan restore teruji; domain/hosting berada di bawah kontrol instansi; panduan operasional diserahkan; baseline §11 diterapkan dan diuji; persetujuan penerimaan/serah terima dicatat.

## 10. Dependensi, risiko, dan mitigasi

| Risiko/dependensi | Mitigasi |
|---|---|
| Dataset wilayah komunitas tidak sesuai versi referensi resmi terbaru | Catat sumber/versi/tanggal, validasi mapping dan sampel sebelum import; perbarui manual terkontrol |
| Kode kelompok SIGA tidak tersedia/duplikat | Admin memperoleh kode yang valid dari sumber internal; sistem menolak duplikat, tidak menciptakan kode pengganti |
| Balai tidak memiliki staf IT khusus | Managed hosting, dokumentasi serah terima, penanggung jawab instansi, prosedur dukungan teknis terpisah |
| Kehilangan data atau akses | Backup terpisah terenkripsi, uji restore, prosedur recovery Admin offline |
| Data pribadi Kader/PLKB | Akses minimum, repository private, tanpa data nyata di testing, audit, masking di tampilan yang sesuai |
| Riwayat rusak saat perpindahan bersamaan | Transaksi DB, locking/constraint yang tepat, tes konkurensi |
| Data awal Balai belum masuk sistem (adopsi rendah) | K-09: impor terkontrol dari CSV, template dan dry-run; diverifikasi bersama Balai |
| Hosting tidak kompatibel dengan Laravel 13/Filament 5 | Konfirmasi paket hosting di F0 (F0-09), bukan di F8; catat opsi bila tidak cocok |
| Persetujuan Balai hanya lisan | Berita acara (G0, §16.1) sebelum data nyata; penanggung jawab Balai bernama |
| Pengembang tunggal / tidak ada pemeliharaan setelah serah terima | §16.3: penanggung jawab teknis lanjutan, runbook, repositori dapat diteruskan |
| Aturan bisnis baseline developer ternyata salah | Demo antar fase DG-1..DG-4 (§15.5) dengan data sintetis |

## 11. Keputusan K-01 s.d. K-11 — baseline teknis untuk konfirmasi Balai

**Status:** K-01 s.d. K-07, K-09 dan K-10 adalah **baseline implementasi oleh pengembang**; K-08 adalah keputusan cakupan terbuka oleh Balai; K-11 tetap **usulan**, bukan baseline implementasi wajib. Tidak diklaim sebagai persetujuan formal instansi. Jika informasi lapangan berbeda, catat keputusan dan perbarui dokumen + pengujian sebelum rilis.

### K-01 — Pembatasan login (baseline developer)

- Identitas ternormalisasi mengikuti FR-08 (trim spasi tepi dan huruf kecil), termasuk username tidak dikenal. Variasi kapital/spasi tepi tidak membentuk counter identitas baru; kedua panel memakai kunci identitas yang sama.
- Per identitas login ternormalisasi: **5 gagal / 15 menit**, lalu penundaan **15 menit**.
- Per IP: **30 gagal / 15 menit**, lalu penundaan **15 menit**, termasuk username tidak dikenal.
- **Jendela hitung tetap:** untuk masing-masing kunci identitas/IP yang belum diblokir, kegagalan pertama membuka jendela 15 menit. Kegagalan berikutnya dalam jendela menambah hitungan tanpa menggeser akhir jendela; bukan jendela bergeser 15 menit terakhir. Tepat saat jendela kedaluwarsa, hitungan lama tidak berlaku; kegagalan berikutnya menjadi hitungan pertama pada jendela baru. Ambang tercapai sebelum jendela berakhir memulai cooldown 15 menit dari saat ambang tercapai, meskipun melampaui akhir jendela hitung. Percobaan selama cooldown tidak membuka/memperpanjang jendela pembatas yang sedang diblokir; setelah cooldown selesai, kegagalan baru membuka jendela baru. Login sukses mereset hanya pembatas identitas sesuai aturan di bawah, bukan jendela IP.
- **Cooldown tidak diperpanjang:** saat pembatas identitas atau IP mulai memblokir, tetapkan waktu berakhir 15 menit dari awal blokir tersebut. Percobaan selama blokir ditolak tanpa menggeser waktu berakhir, baik pada panel yang sama maupun panel lain. Kedua pembatas independen: berakhirnya blokir identitas tidak menghapus blokir IP yang masih berlaku, dan sebaliknya; login tetap ditolak bila salah satunya aktif. Setelah cooldown berakhir, pembatas itu kembali menerima percobaan dengan penghitung jendela baru, bukan langsung diblokir ulang oleh kegagalan sebelum/selama blokir. Pembatas lain tetap mengikuti keadaannya sendiri.
- Dua pembatas berlaku bersama, kunci tidak dibedakan berdasarkan apakah akun ada; pencatatan aman tanpa password, tanpa pesan enumerasi akun.
- Percobaan sukses menghapus penghitung identitas tersebut; pemblokiran IP tidak dihapus oleh satu login sukses. Konfigurasi dapat diubah tanpa perubahan skema.
- Alternatif jeda 1 menit dari draf lama dinyatakan **superseded**; satu-satunya aturan untuk implementasi adalah K-01 di atas.

### K-02 — Validasi PLKB (baseline developer)

- **Wajib:** NIK 16 digit unik, nama lengkap, jenis kelamin, tempat/tanggal lahir, alamat, nomor HP, jabatan, status kepegawaian, tanggal mulai tugas, status aktif.
- **Opsional:** NIP, pangkat/golongan, pendidikan terakhir, wilayah binaan saat pembuatan awal (dapat ditetapkan kemudian).
- **NIP:** teks hingga 30 karakter, nullable; jika terisi harus unik (abaikan NULL). Jangan mengharuskan 18 digit sebelum Balai memverifikasi karakteristik NIP personelnya.
- **Pilihan jabatan, status kepegawaian, pangkat/golongan, pendidikan:** input terkontrol dengan opsi yang dikonfigurasi/ditinjau Balai, **jangan mengarang daftar kode resmi**. Sampai daftar resmi tersedia, gunakan teks tervalidasi dan dokumentasikan kebutuhan standarisasi.
- NIK tidak dianggap diverifikasi Dukcapil; nomor telepon divalidasi format dasar tanpa mengklaim nomor aktif.

### K-03 — Validasi kelompok kegiatan (baseline developer)

- **Wajib:** kode kelompok SIGA manual unik, nama kelompok, jenis dari submenu, Desa/Kelurahan, tanggal pembentukan, status aktif.
- **Opsional:** RW, RT, alamat sekretariat, nama ketua, HP ketua, nama pembina, keterangan.
- Jika RT diisi, RW wajib diisi dan RT harus berada di RW yang dipilih; RW harus berada di Desa terpilih.
- Nama kelompok boleh sama hanya bila **kode SIGA berbeda**; tampilkan peringatan jika nama dan Desa/jenis sama untuk mencegah salah entri, tetapi jangan menolak otomatis.
- Kode SIGA: simpan sebagai teks, pertahankan nol di depan, trim spasi tepi, panjang awal maksimum **100 karakter** (batas teknis usulan, bukan standar SIGA); tidak membuat kode otomatis, tidak mengasumsikan regex resmi yang belum diverifikasi.
- Perubahan kode SIGA membutuhkan alasan dan audit nilai sebelum/sesudah.

### K-04 — Periode penugasan dan keanggotaan (baseline developer)

- Tanggal mulai dan tanggal akhir menggunakan **DATE**, keduanya inklusif. Tanggal mulai serta tanggal akhir yang diisi maksimal hari ini menurut zona Balai (K-10); tanggal akhir tidak boleh sebelum mulai. Berlaku pada penugasan Wilayah, PLKB–Desa dan keanggotaan Poktan, termasuk pembuatan, pergantian/perpindahan, pengakhiran, koreksi dan impor. Tidak ada penjadwalan mulai/pengakhiran masa depan pada MVP.
- **Status administratif:** entri aktif hanya jika `tanggal_berakhir IS NULL AND dibatalkan_at IS NULL` pada ketiga jenis relasi. Tanggal akhir hari ini langsung menutup status administratif, meskipun hari tersebut tetap termasuk periode historis inklusif. Entri batal dikecualikan dari konflik periode dan agregat aktif.
- Akhiri periode lama pada **sehari sebelum** tanggal mulai periode pengganti; penugasan baru harus mulai sesudah tanggal mulai lama. Tidak ada dua periode bertabrakan bagi Kader/posisi/kelompok yang relevan.
- Jika pergantian diminta pada tanggal mulai yang sama, **tolak alur ganti otomatis** dan arahkan ke koreksi administratif beralasan; jangan buat periode dengan akhir sebelum mulai.
- Perpindahan keanggotaan Poktan memakai kaidah tanggal yang sama.
- Pemindahan Kader antar target penugasan Wilayah mengikuti FR-03.
- Penugasan PLKB–Desa dapat berulang sepanjang riwayat, tetapi tidak boleh memiliki periode bertabrakan untuk pasangan sama.
- Backdating diperbolehkan dengan alasan dan audit; validasi overlap menggunakan transaksi dan penguncian.

### K-05 — Target nonfungsional dan kesiapan operasional (baseline developer)

- **Target uji awal, bukan SLA:** p95 halaman daftar/dashboard **≤ 2,5 detik** dan operasi simpan **≤ 3 detik**, di staging dengan jaringan stabil; error HTTP 5xx **< 1%** selama pengujian.
- **Batas pengukuran waktu respons:** ukur dari klien uji saat request HTTP/Livewire mulai dikirim hingga seluruh respons selesai diterima. Mencakup perjalanan jaringan, pemrosesan server dan transfer respons; bukan hanya TTFB atau waktu handler server. Ukur request awal dan aksi Livewire terpisah per jenis operasi; jangan mencampur sampelnya menjadi satu persentil. Rendering browser, pemuatan aset dan waktu sampai tampilan selesai diperbarui diperiksa terpisah pada pengujian UX, tanpa otomatis memakai ambang p95 HTTP K-05. APM/log server hanya pelengkap diagnosis, bukan pengganti pengukuran dari klien. Nilai target/beban K-05 tidak berubah.
- **Profil beban uji awal:** 20 pengguna serentak, fixture sintetis ≥ 1.000 Kader, ≥ 200 kelompok, ≥ 50 PLKB, dan ≥ 10.000 baris audit. Target dapat disesuaikan setelah data volume nyata dan paket hosting diketahui.
- **Finalisasi operasi pada F7:** tetapkan rincian halaman/aksi, bobot operasi di dalam kategori baca/tulis, data sasaran dan urutan aktivitas berdasarkan fitur yang benar-benar tersedia, sebelum F7-06 dijalankan. Simpan profil skenario berversi beserta tanggal/revisi aplikasi dan keputusan cakupan K-08; profil harus memenuhi seluruh ketentuan K-05 yang sudah disepakati. Penundaan rincian ini bukan pembebasan prasyarat benchmark: tanpa profil lengkap yang tercatat, benchmark belum boleh dinyatakan siap/lulus. Perubahan target/beban/proporsi/role/durasi/jeda harus dicatat sebagai perubahan baseline, bukan diubah diam-diam saat menyusun skenario.
- **Komposisi role:** bila panel Kader aktif, 20 pengguna terdiri dari 5 Admin dan 15 Kader; bila panel ditunda berdasarkan keputusan tertulis K-08 dan flag mati, gunakan 20 Admin. Catat keputusan K-08, nilai flag dan komposisi akun sintetis pada hasil benchmark. Kader hanya membaca data sendiri; seluruh aktivitas perubahan data dilakukan Admin. Bobot global tetap 80% baca/20% perubahan data; komposisi role bukan persentase aktivitas dan penjadwalan harus menghasilkan bobot tersebut tanpa memberi izin tulis kepada Kader. Ketiadaan keputusan K-08 tidak dianggap penundaan: rencana tetap Opsi A modular sampai keputusan Balai dicatat.
- **Durasi uji awal:** pemanasan 5 menit, lalu fase pengukuran 15 menit dengan 20 pengguna serentak. Simpan data kedua fase terpisah; p50/p95 dan rasio HTTP 5xx untuk penerimaan dihitung dari fase pengukuran saja, bukan digabung dengan pemanasan. Catat kondisi cache, waktu mulai/akhir, jumlah sampel per operasi dan kegagalan pada kedua fase; pemanasan yang gagal tidak boleh disembunyikan atau dianggap bukti lulus. Durasi ini baseline uji, bukan SLA.
- **Jeda pengguna simulasi:** setelah satu aktivitas selesai (berhasil atau gagal), masing-masing pengguna menunggu jeda acak 2–5 detik sebelum aktivitas berikutnya, pada fase pemanasan maupun pengukuran. Gunakan distribusi seragam dalam rentang tersebut; catat algoritme dan seed acak untuk pengulangan. Jeda tidak termasuk durasi request/p50/p95, tidak menambah durasi fase pengukuran dan tidak menggantikan cooldown limiter K-01. Tidak ada pengujian utama tanpa jeda dari keputusan ini.
- **Campuran aktivitas:** satu profil beban gabungan dengan **80% aktivitas baca dan 20% perubahan data**, dihitung dari jumlah aktivitas, bukan jumlah pengguna atau request HTTP. Total tetap 20 pengguna serentak, bukan 20 per jenis aktivitas. Baca/tulis berjalan dalam fase pengukuran sama; latency tetap dipisahkan per jenis operasi. Satu aktivitas bisnis dapat menghasilkan beberapa request (misalnya membuka form lalu menyimpan), sehingga bobot aktivitas dan sampel request dilaporkan terpisah. Tetapkan bobot 80/20 pada jadwal aktivitas yang dijalankan; laporkan jumlah aktivitas terjadwal, dicoba, berhasil dan gagal per kategori, jangan menghitung hanya aktivitas sukses atau menghapus kegagalan agar proporsi tampak sesuai. Pembagian operasi dalam kategori difinalkan pada F7 sebelum benchmark sesuai profil skenario berversi; aturan role, flag Kader dan keamanan tetap berlaku.
- **RPO target:** maksimal 24 jam sesuai backup harian; **RTO target uji:** maksimal 8 jam setelah akses backup/hosting tersedia. Target RTO harus diuji, bukan dijanjikan sebelum restore drill.
- **Ketersediaan:** tidak menetapkan SLA angka hingga kontrak provider dipilih. Browser sasaran: dua versi mayor terbaru Chrome, Edge, Firefox, dan Safari; desktop serta mobile responsif.
- **Operasional:** kecamatan definitif, daftar Desa, pemilik domain/hosting, kontak pemegang kredensial, prosedur penyerahan password sementara dan berita acara UAT **tetap menunggu isian/persetujuan Balai**. Jangan membuat identitas, penyedia, atau tanggal palsu.

### K-06 — Field wajib identitas Kader (baseline developer; konfirmasi pada DG-2)

- **Wajib:** NIK 16 digit unik, nama lengkap, jenis kelamin, tanggal lahir (tidak di masa depan), provinsi/kabupaten-kota/kecamatan/desa-kelurahan domisili.
- **Opsional:** tempat lahir, nomor telepon (format dasar bila diisi), RW domisili dan RT domisili (teks), alamat lengkap tambahan.
- Pilihan jenis kelamin berupa input terkontrol; nilai persisnya dikonfirmasi saat demo.

### K-07 — Hak Kader pada aplikasi (baseline developer)

- **NIK profil pribadi:** NIK pada seluruh tampilan panel Kader, termasuk dashboard, Profil Saya dan riwayat sendiri, tetap tersamar (6 digit awal + 4 digit akhir, bagian tengah diganti penanda). Jangan mengirim NIK lengkap lewat HTML, respons, payload/state Livewire atau properti tersembunyi panel Kader. NIK lengkap hanya tersedia pada detail/edit Admin yang berwenang (input NIK baru tetap melalui form tambah Admin); daftar, Register dan audit tetap tersamar. Tidak ada aksi membuka NIK lengkap pada panel Kader. Ketentuan panel Kader ini berlaku bila fitur aktif; penolakan flag mati tetap wajib.
- Kader membaca dashboard, profil dan riwayat penugasan miliknya sendiri, serta mengubah password sendiri. Kader **tidak** dapat mengubah identitas atau kontak; koreksi dilakukan Admin dengan audit.
- Perubahan hak edit kontak oleh Kader memerlukan perubahan kebutuhan, user story, validasi dan audit yang disetujui.

### K-08 — Cakupan panel Kader pada MVP (KEPUTUSAN TERBUKA)

- **Konteks:** Kader hanya membaca data miliknya, namun panel/akun Kader menambah beban: manajemen akun, reset password, throttling dua panel, tes IDOR/Livewire, dan permukaan serangan.
- **Opsi A (status quo):** panel Kader tetap bagian MVP.
- **Opsi B:** MVP hanya panel Admin; Kader tetap tercatat sebagai data tanpa akun. Kolom `users.role='kader'`/`kader_id` tetap ada di skema agar tidak perlu migrasi ulang; `KaderPanelProvider` dan manajemen akun Kader dinonaktifkan lewat feature flag `KADER_PANEL_ENABLED`. US-11, US-12, US-13, US-15 dan tes terkait ditandai Ditunda.
- **Keputusan:** diambil perwakilan Balai, ditanyakan pada DG-1 (§15.5) dan dicatat di berita acara/`docs/CHANGELOG.md`.
- **Selama belum diputuskan:** rencanakan Opsi A secara modular; fitur `[K-08]` setelah fitur Admin F6 dan sebelum F7, di balik feature flag. Fondasi dua panel dan pengamanan bersama tetap dibangun pada F0/F1 dengan data sintetis. Keputusan ini tidak menutup K-08.

### K-09 — Impor data awal (baseline developer; format sumber perlu verifikasi Balai)

- Command Artisan teknis (bukan UI) membaca CSV UTF-8 dengan template di `docs/import_data_awal.md`.
- Default **dry-run**; penulisan hanya dengan opsi eksplisit. Validasi memakai Services/aturan domain yang sama dengan UI (bukan insert langsung), transaksi per berkas, dan laporan baris yang ditolak beserta alasannya.
- Idempoten pada kunci alami (NIK, kode kelompok). Audit dengan aktor sistem dan alasan "impor data awal". Tidak membuat akun login.
- Berkas sumber tidak di-commit dan dihapus aman setelah verifikasi. Data nyata hanya setelah gerbang G0 (§16.1).

### K-10 — Zona waktu dan tanggal (baseline developer)

- Zona waktu bisnis aplikasi = zona Balai (WIB/WITA/WIT), dikonfirmasi di F0-12 dan diset eksplisit di konfigurasi.
- Kolom tanggal penugasan memakai DATE tanpa jam. "Hari ini" dan batas H-1 dihitung dengan satu helper berzona Balai, diuji di sekitar tengah malam. Timestamp teknis disimpan konsisten dan ditampilkan di zona Balai.

### K-11 — Retensi backup (USULAN perubahan atas NFR-04)

- **Minimum berlaku:** 7 backup harian sesuai NFR-04. Tambahan 4 mingguan dan 6 bulanan (atau setara provider) tetap **usulan**, menunggu verifikasi kemampuan hosting, biaya dan keputusan Balai tercatat; belum menjadi kewajiban implementasi atau syarat lulus/go-live. Usulan ini mengatasi kerusakan/penghapusan yang baru diketahui lebih dari seminggu pada basis data kecil. Bila disetujui, perbarui konfigurasi, prosedur dan expected result pengujian sebelum penerapan.
- Retensi Audit Log ≥2 tahun dijaga oleh database hidup dan backup berlapis, bukan oleh salah satunya. Diputuskan setelah kemampuan dan biaya storage provider diketahui.

### Gerbang rilis dan bukti delegasi

Pengembang memakai K-01 s.d. K-07, K-09 dan K-10 sebagai acuan prototipe/implementasi; K-08 menunggu keputusan cakupan, K-11 hanya usulan tambahan retensi. Sebelum data nyata dan rilis produksi: pastikan pihak berwenang di Balai mengetahui ruang lingkup, melakukan UAT dan menerima serah terima; simpan bukti persetujuan serta penanggung jawab hosting, domain, backup dan kredensial. Delegasi lisan tidak memindahkan kepemilikan sistem.

## 12. Keterlacakan ke dokumen lain

**Matriks terpusat:** [keterlacakan kebutuhan/US → tugas → tes → bukti](testing.md#keterlacakan) dipelihara di testing.md. Matriks juga mencakup NFR, keputusan K dan gerbang; pemetaan bukan bukti implementasi/passed. PRD/skema tetap sumber kebutuhan/integritas. Cakupan parsial harus ditutup dan dibuktikan sebelum tugas terkait dinyatakan selesai.

- `docs/schema_database.md`: tabel, FK, indeks, constraint, ERD, strategi uniqueness aktif dan migrasi.
- `docs/architecture.md`: modul Laravel, service/policy, transaksi, arsitektur deployment.
- `docs/security.md`: kontrol keamanan dan rate limiting baseline K-01.
- `docs/design_system.md`: token dan komponen UI.
- `docs/testing.md`: test case rinci dari US/AC di §6 dan §9.
- `docs/performance.md`: baseline, metrik dan target uji pengembang.
- `docs/tasks.md`: backlog implementasi per fase, dependensi, status pengerjaan dan bukti pengujian; dibuat mulai v0.7.
- `AGENTS.md`: instruksi AI agar mengikuti dokumen tanpa menambah scope.
- `docs/CHANGELOG.md`: riwayat versi dokumen, keputusan, dan daftar keputusan terbuka.
- `docs/import_data_awal.md`: rencana dan template impor data awal (K-09).
- `docs/persetujuan_balai_template.md`: templat berita acara persetujuan dan penanggung jawab.
- `docs/pertanyaan_balai.md`: daftar pertanyaan satu halaman untuk Balai.

## 13. Persetujuan dokumen

| Peran | Nama | Jabatan/kontak | Tanggal | Status |
|---|---|---|---|---|
| Pengembang pelaksana | — | — | — | Baseline implementasi v0.8 |
| Pejabat Balai pemberi persetujuan ruang lingkup | — | — | — | Belum ada berita acara |
| Penanggung jawab Balai (data, UAT, serah terima) | — | — | — | Belum ditetapkan |
| Pemegang kredensial hosting/domain | — | — | — | Belum ditetapkan |
| Penanggung jawab teknis lanjutan pasca serah terima | — | — | — | Belum ditetapkan |

Isian tabel ini dilengkapi dari berita acara bertanda tangan (`docs/persetujuan_balai_template.md`); jangan diisi dengan nama atau tanggal karangan.

**Kesimpulan status:** v0.8 menjadi baseline teknis untuk mulai implementasi dengan data sintetis. Persetujuan UAT, kecamatan aktual, daftar desa operasional, kepemilikan domain/hosting, serta daftar pilihan resmi PLKB tetap diverifikasi sebelum produksi.

## 14. Keputusan arsitektur antarmuka (v0.6, diperbarui v0.8; disepakati pengembang)

- **ADR-UI-01:** Menggunakan **Filament 5 Panel Builder**, **dua panel dalam satu aplikasi Laravel** dan **satu basis data MySQL**. Panel `/admin` hanya untuk Admin; panel `/kader` hanya untuk Kader. Masing-masing memiliki dashboard, halaman login dan menu sendiri.
- Hak masuk panel ditentukan oleh `FilamentUser::canAccessPanel()` dan status akun; akses aksi/data ditentukan lagi oleh Policies, tenant-/owner-scoped query bila sesuai, dan pemeriksaan di Services. Sidebar yang tidak menampilkan resource **bukan** pengamanan yang cukup.
- Admin menggunakan Filament Resources/Pages/Tables/Forms untuk modul CRUD; **Kader hanya dashboard, profil dan riwayat penugasan miliknya** pada MVP. Tidak menambahkan fitur laporan baru.
- Form tambah/edit tetap **halaman terpisah** menggunakan Filament resource pages; tindakan destruktif memakai konfirmasi dan alasan jika perlu. Filter jenis kelompok dari navigasi harus diverifikasi server-side agar jenis tidak dapat dipalsukan.
- Filament adalah lapisan antarmuka, **tidak mengubah** batas modul bisnis, 14 tabel inti yang dirancang, keunikan NIK/kode SIGA, riwayat penugasan, atau kebijakan keamanan K-01—K-05.
- **Konfirmasi teknis sebelum instalasi:** Cocokkan versi Laravel 13, Filament 5, PHP (Filament minimal 8.2), Livewire dan Tailwind CSS 4.1+ terhadap paket aktual dan managed hosting. Gunakan Laragon Windows untuk development, bukan Herd.
- **ADR-UI-02 (v0.8):** `KaderPanelProvider` dibuat modular di balik feature flag `KADER_PANEL_ENABLED` agar keputusan K-08 dapat diambil tanpa pembongkaran. Login memakai username (kustomisasi halaman login Filament); kolom `email` tidak dipakai untuk autentikasi/reset.

## 15. Fase Pengembangan MVP (baseline v0.8)

**Tujuan bab:** mengurutkan implementasi berdasarkan ketergantungan dan risiko. Fase **bukan** penambahan fitur baru ataupun kalender/janji tanggal selesai. Setiap fase berakhir setelah exit criteria dan tes terkait terpenuhi. Pelaksanaan per tugas tercatat pada `docs/tasks.md`.

| Fase | Nama | Cakupan & hasil utama | Jejak kebutuhan | Gerbang selesai / Exit Criteria |
|---|---|---|---|---|
| F0 | Persiapan dan pembuktian stack | Laragon Windows, PHP/Composer/Node/MySQL, Laravel 13, Filament 5, dua panel dengan route `/admin` dan `/kader`, repositori dan CI dasar (termasuk `composer audit`), konfirmasi paket hosting, kecamatan operasional (konfigurasi), zona waktu, dan berita acara persetujuan (G0) | NFR-01/02/09, NFR-12/13, ADR-UI-01/02, K-10 | Aplikasi dapat dijalankan; versi dependensi tercatat; kerangka dua panel dapat diakses dengan flag aktif pada lingkungan sintetis; PHPUnit dipakai sesuai AGENTS.md, pemasangan dan kompatibilitasnya diverifikasi di F0; tes awal lulus; hasil konfirmasi hosting tercatat (atau risiko dan opsi ditulis); berkas persetujuan Balai diminta |
| F1 | Fondasi keamanan, identitas akun dan skema | Pemeriksaan dataset pra-migration, migration inti, koneksi wilayah awal, model/relasi, policy, `canAccessPanel`, seeder Admin aman, login username dua panel, password sementara, throttling, audit dasar dan halaman Audit Log dasar (read-only) | US-11/12/16/18, FR-08/10 | Role silang ditolak termasuk Livewire; login, logout, wajib ganti password dengan fixture sintetis, audit dan tes isolasi berjalan; flag mati menolak akses Kader; tanpa fitur akun Kader produksi atau data nyata |
| F2 | Referensi wilayah dan RW/RT | Import referensi nasional tervalidasi, CRUD RW/RT lokal, validasi hirarki, pembatasan nonaktif/hapus | US-01, FR-01 | Referensi nasional read-only; unik RW/Desa, RT/RW; FK dan data historis aman; tes P0 lulus |
| F3 | PLKB dan wilayah binaan | CRUD PLKB, NIP opsional unik, penugasan banyak-ke-banyak PLKB–Desa dengan sejarah, akhiri/nonaktif terkontrol | US-06/07, FR-05 | Validasi field dan pasangan aktif, alasan/tanggal, penguncian konkurensi dan audit lulus |
| F4 | Identitas dan penugasan Kader Wilayah | CRUD identitas Kader, domisili nasional + RW/RT teks, PPKBD/Sub PPKBD, koreksi, pergantian, riwayat | US-02/03/04, FR-02/03 | Tidak ada NIK/target aktif ganda; H-1 dan pembatalan berlaku; histori terjaga; tes konkurensi lulus |
| F5 | Poktan dan keanggotaan | Kelompok lima jenis menggunakan satu model/Resource berfilter, kode SIGA manual unik, keanggotaan satu aktif per Kader, perpindahan dan riwayat | US-05/08/09, FR-04/06 | Jenis tak dapat dipalsukan; data wilayah valid; perpindahan atomik; deaktivasi aman; tes P0 lulus |
| F6 | Fitur Admin, lalu kelompok fitur Kader bersyarat | Register read-only dan dashboard Admin selesai dahulu; kemudian seluruh fitur `[K-08]` (akun, dashboard, profil dan riwayat pribadi) sebelum F7 | US-10/11/12/13/14/15, FR-07/08/09 | Register tidak dapat dimutasi; statistik cocok fixture; fitur Kader dan IDOR diuji bila aktif, atau ditunda berdasarkan keputusan tertulis dan akses Kader ditolak |
| F7 | Pengujian menyeluruh dan hardening | finalisasi Audit Log Admin read-only (filter/pagination), lintas-modul E2E/feature tests, security review, beban staging, perbaikan dan dokumentasi | US-16/18, P0 fitur/integritas/keamanan F0-F7, NFR-06/07/08 | P0 fitur/integritas/keamanan yang berlaku lulus; constraint/konkurensi di MySQL; tes race condition serta negatif/Livewire terdokumentasi; target performa terukur, bukan diklaim otomatis |
| F8 | Deployment, pemulihan dan serah terima | Managed hosting instansi, HTTPS, scheduler, backup terpisah, uji restore, manual Admin, UAT dan berita acara | US-17, NFR-03/04/05/09/10 | Seluruh P0 yang berlaku lulus termasuk operasional F8; restore teruji; domain/hosting/kredensial di bawah instansi; UAT disetujui; keputusan lapangan diverifikasi; baru go-live |

### 15.1 Aturan pelaksanaan lintas fase

**Gerbang P0 per fase:** F7 wajib meluluskan seluruh P0 fitur, integritas data dan keamanan yang berlaku untuk F0–F7, dengan MySQL untuk constraint/konkurensi. P0 operasional yang memerlukan lingkungan produksi/serah terima, backup dan restore serta UAT ditutup di F8. Bukti keamanan fitur tidak boleh ditunda ke F8 dengan alasan pengujian operasional. Skenario gabungan diberi bukti per bagian/fase; bagian F8 yang belum dijalankan tidak boleh ditandai passed di F7. Seluruh P0 yang berlaku tetap wajib lulus sebelum go-live, dengan penundaan fitur Kader hanya berdasarkan keputusan tertulis K-08; penolakan flag mati tetap wajib.

1. **Keamanan tidak boleh ditunda:** autentikasi, policy, query scope, validasi, audit dan pengujian negatif harus hadir sejak modul terkait dikembangkan. F7 hanya mengonsolidasikan audit dan hardening.
2. **Database bertahap tetapi konsisten:** buat migration berdasar 14 tabel inti `schema_database.md`, pastikan dependensi FK dan indeks. Tidak menambah tabel bisnis atas asumsi Filament; tabel teknis Laravel sesuai kebutuhan paket.
3. **Dua panel tetap terpisah:** Resource/Admin di `/admin`; Kader hanya dashboard, profil dan riwayat di `/kader`. Akses server-side wajib diverifikasi termasuk action Livewire.
4. **Tanpa perluasan scope:** Yan KB dan Laporan Internal Kantor ditunda; Laporan Kegiatan Poktan serta Laporan Dallap tidak diimplementasikan. Kode SIGA resmi, klasifikasi PLKB dan rincian operasional yang belum tersedia tidak boleh dikarang.
5. **Checklist per fase:** tugas yang lengkap ditandai di `docs/tasks.md` setelah tes benar-benar dijalankan. Jangan menandai selesai hanya karena kode dihasilkan AI.
6. **Perubahan keputusan:** jika baseline bisnis berubah, revisi PRD, skema, arsitektur, keamanan, dan skenario tes sebelum melanjutkan tugas terdampak.

### 15.2 Definisi selesai (*Definition of Done*) tiap fitur

**Review manusia area kritis:** policy/otorisasi, locking/transaksi, throttling, audit/redaksi, provisioning/reset akun, forced password change dan impor memiliki dua checkpoint. (1) Sebelum implementasi, manusia meninjau rancangan dan tes negatif beserta expected result; buktikan tes gagal tanpa implementasi karena perilaku yang belum dipenuhi, bukan kesalahan setup. (2) Sebelum tugas dinyatakan selesai, manusia meninjau kode, tes dan bukti hasil aktual serta memastikan temuan diselesaikan. Catat reviewer, tanggal, versi/commit atau revisi artefak, hasil dan rujukan bukti yang aman pada catatan tugas. Perubahan material setelah review harus ditinjau ulang. Review AI tidak menggantikan review manusia; F7-10 adalah pemeriksaan konsolidasi, bukan kesempatan pertama mereview. Tanpa bukti checkpoint yang relevan, implementasi area kritis belum boleh dimulai atau tugas belum boleh ditandai selesai; pekerjaan sintetis lain yang independen boleh berlanjut.

Fitur baru dinyatakan **Done** hanya bila: (a) kebutuhan/AC dipetakan; (b) migration/model/policy/service/UI bila relevan dibuat; (c) validasi dan transaksi aman; (d) tes berhasil di lingkungan yang sesuai; (e) audit dan risiko PII dinilai; (f) dokumentasi diperbarui; (g) belum ada blocker P0 terkait fitur. **UAT dan kesiapan produksi** tetap menjadi gerbang terpisah di F8.

### 15.3 Batasan tahap pertama vibe coding

Mulai dari **F0** dan tugas **F1** yang tidak memerlukan data Balai nyata. Jangan langsung meminta AI membuat semua Resource sekaligus. Untuk setiap tugas, instruksikan AI membaca `AGENTS.md`, PRD, `schema_database.md` dan `architecture.md`, menyebut file yang akan diubah, menulis tes, serta melaporkan output perintah dan kendala nyata.

### 15.4 Urutan dan prasyarat lintas fase

**Staging sebelum benchmark:** siapkan staging terpisah pada hosting target sebelum F7-06, dengan aplikasi, database, kredensial dan penyimpanan terpisah dari produksi serta fixture sintetis profil K-05. Catat versi runtime, paket/resource hosting dan perbedaan konfigurasi terhadap produksi agar hasil benchmark dapat dinilai. Hosting yang belum tersedia memblokir benchmark staging, bukan digantikan klaim lulus dari hasil lokal. F8 tetap memverifikasi lingkungan produksi dan kesiapan operasional; staging sintetis tidak memerlukan G0 dan tidak mengizinkan penggunaan data nyata.

1. **Konfirmasi hosting dan kecamatan operasional pada F0** (F0-09, F0-10); F8 hanya memverifikasi ulang. Hosting menentukan versi PHP/ekstensi yang mungkin memaksa perubahan stack, dan staging F7 harus sama dengan hosting target.
2. **Halaman Audit Log dasar pada F1** (F1-14) agar audit dapat diperiksa sejak modul pertama; F7 hanya menyempurnakan.
3. **Impor data awal** dibangun bertahap bersama modulnya (F3-06, F4-10, F5-08) dan dijalankan pada data nyata hanya di F8 setelah G0.
4. Fondasi dua panel dibangun pada F0/F1 dengan data sintetis: F0 membuktikan kerangka `/admin` dan `/kader` saat `KADER_PANEL_ENABLED` aktif; F1 menguji keamanan bersama (login username, akses silang, status akun, forced password change, throttle, Policy dan Livewire), termasuk penolakan akses Kader saat flag mati. Ini bukan implementasi fitur Kader. Fitur `[K-08]` dikerjakan setelah seluruh fitur Admin F6 selesai dan sebelum F7, di balik flag. K-08 tetap keputusan Balai pada DG-1; bila Balai menunda, tugas dan US terkait ditandai Ditunda berdasarkan keputusan tertulis di CHANGELOG, bukan dianggap selesai.
5. Pemeriksaan sumber, versi, lisensi, struktur dan pemetaan kode dataset wilayah adalah prasyarat F1-01/F1-02. Catat versi dataset yang dipilih serta keputusan tipe, panjang, charset/collation FK induk dan anak sebelum migration inti difinalkan. F2 membangun dan menguji importer memakai hasil pemeriksaan ini, lalu mencatat tanggal impor aktual; belum ada dataset/versi/collation yang dinyatakan terverifikasi.
6. F3 dan F4 bergantung pada F0-F2 dan boleh paralel setelah migration bersama stabil; DG-2 menunggu keduanya selesai.
7. **Demo antar fase DG-1..DG-4** mengikuti §15.5; UAT tetap di F8.

### 15.5 Gerbang demo bersama Balai (data sintetis)

| Demo | Setelah | Tujuan validasi | Keputusan/pertanyaan yang ditutup |
|---|---|---|---|
| DG-1 | F2 | Login Admin, wilayah dan RW/RT | **K-08** (panel Kader), kecamatan operasional, zona waktu |
| DG-2 | F3 dan F4 selesai | PLKB, identitas Kader, penugasan Wilayah | K-02, K-04 (termasuk kasus tanggal sama), K-06, kebutuhan koreksi salah-input |
| DG-3 | F5 | Kelompok lima jenis dan keanggotaan | K-03, format kode SIGA, daftar pilihan PLKB |
| DG-4 | F6 | Register, dashboard, akun | Kebutuhan ekspor/cetak, kanal password sementara, format impor data awal |

Setiap demo dicatat: tanggal, peserta, temuan, keputusan dan dampaknya pada PRD/tasks (masuk `docs/CHANGELOG.md`). Demo bukan pengganti UAT di F8.

## 16. Tata kelola, privasi, dan pemeliharaan (v0.8)

### 16.1 Persetujuan dan penanggung jawab (gerbang G0)

- **Pemisahan permintaan dan persetujuan:** F0-11 selesai setelah permintaan berita acara terbukti disampaikan; hal ini tidak memenuhi G0. G0 dinilai terpisah setelah berita acara lengkap sesuai ketentuan di bawah tersedia dan diverifikasi. F0 serta pengembangan sintetis boleh dilanjutkan sambil menunggu; pemrosesan data pribadi nyata tetap dilarang sebelum G0. Bukti disimpan pada lokasi berizin, dengan rujukan/status verifikasi di catatan proyek; jangan commit dokumen bertanda tangan, data pribadi atau kredensial ke repo.
- **G0 harus terpenuhi sebelum data pribadi nyata dimasukkan** ke sistem mana pun: berita acara tertulis (`docs/persetujuan_balai_template.md`) yang memuat pejabat Balai pemberi persetujuan, penanggung jawab Balai bernama, pemegang kredensial hosting/domain, ruang lingkup MVP, keputusan K-01..K-11 yang diterima, dan tanda tangan/tanggal.

### 16.2 Privasi dan data pribadi

- Dokumentasikan inventaris data pribadi (NIK, nama, tempat/tanggal lahir, telepon, alamat Kader dan PLKB; NIP/jabatan PLKB), tujuan, pihak berakses, lokasi penyimpanan, retensi dan prosedur koreksi/penghapusan.
- Balai diposisikan sebagai pengendali data dan pengembang sebagai pelaksana teknis atas arahan Balai; peran dan kewajiban pelindungan data pribadi (termasuk UU No. 27 Tahun 2022) harus dikonfirmasi dengan penelaahan hukum oleh Balai. Dokumen ini bukan nasihat hukum.
- Siapkan prosedur insiden kebocoran data: siapa yang dihubungi, kapan, dan langkah penahanan.
- Penghapusan permanen Kader/PLKB yang belum dipakai hanya melalui Admin dengan audit; kebijakan retensi data nonaktif ditetapkan Balai.

### 16.3 Pemeliharaan setelah serah terima

- Tetapkan penanggung jawab teknis lanjutan (nama/instansi/kontak), siklus pembaruan keamanan Laravel/Filament/PHP, dan prosedur penambahan Admin baru serta pemulihan darurat.
- Pembayaran domain/hosting dan perpanjangan menjadi tanggung jawab instansi yang tercatat dalam berita acara.
- Serah terima mencakup repositori, runbook (deployment, backup/restore, rotasi kredensial), dan daftar dependensi beserta versinya, sehingga orang lain dapat meneruskan pekerjaan.

### 16.4 Metrik keberhasilan adopsi

Tetapkan bersama Balai pada DG-1/DG-2 target numerik untuk metrik di §1 (cakupan data terimpor, duplikat tertolak, waktu rekap, jumlah koreksi). Tidak ada target yang dijanjikan sebelum ada baseline cara kerja lama.

## 17. Glosarium

Glosarium menjelaskan istilah yang dipakai dalam PRD ini. Kepanjangan istilah program KB mengikuti penggunaan umum di lingkungan BKKBN; bila Balai memiliki rumusan resmi yang berbeda, rumusan Balai yang berlaku dan glosarium diperbarui.

### 17.1 Istilah program KB dan organisasi

| Istilah | Penjelasan |
|---|---|
| **Balai** | Balai Penyuluhan KB tingkat kecamatan; pemilik sistem dan data. Pada MVP: satu Balai, satu kecamatan operasional. |
| **BKKBN** | Badan Kependudukan dan Keluarga Berencana Nasional. |
| **KB** | Keluarga Berencana. |
| **PLKB** | Petugas/Penyuluh Lapangan KB. Pada sistem hanya sebagai entitas data dengan wilayah binaan; **tidak memiliki akun login**. |
| **NIP** | Nomor Induk Pegawai PLKB; atribut terpisah dari NIK, opsional dan unik bila diisi. |
| **Kader** | Relawan/petugas masyarakat yang dicatat identitas, penugasan wilayah dan keanggotaan kelompoknya. Dapat memiliki akun login (cakupan menunggu K-08). |
| **PPKBD** | Pembantu Pembina KB Desa; Kader yang ditugaskan di tingkat Desa/Kelurahan. Satu PPKBD aktif per Desa. |
| **Sub PPKBD** | Kader pembantu PPKBD yang ditugaskan di tingkat RW. Satu Sub PPKBD aktif per RW. |
| **Kader Wilayah** | Kader yang memegang penugasan PPKBD atau Sub PPKBD. Satu Kader maksimal satu penugasan Wilayah aktif. |
| **Poktan** | Kelompok Kegiatan; sebutan singkat untuk kelompok kegiatan KB (BKB, BKR, BKL, UPPKA, PIK-R) beserta anggotanya. |
| **Kader Kelompok Kegiatan** | Kader yang menjadi anggota Poktan. Satu Kader maksimal satu keanggotaan Poktan aktif. |
| **BKB** | Bina Keluarga Balita. |
| **BKR** | Bina Keluarga Remaja. |
| **BKL** | Bina Keluarga Lansia. |
| **UPPKA** | Usaha Peningkatan Pendapatan Keluarga Akseptor. |
| **PIK-R** | Pusat Informasi dan Konseling Remaja. |
| **Dallap** | Istilah menu mengikuti SIGA/BKKBN (umumnya dimaknai Pengendalian Lapangan). Pada MVP mencakup Kartu Pendaftaran kelompok dan Register baca-saja. |
| **Kartu Pendaftaran** | Data pendaftaran satu kelompok kegiatan (nama, jenis, Desa, kode SIGA, tanggal pembentukan, status). |
| **Register (Dallap Register)** | Daftar Kader per jenis Poktan yang bersumber dari data keanggotaan; baca-saja, tanpa tambah/ubah/hapus. |
| **SIGA** | Sistem informasi nasional BKKBN. Sistem ini **bukan** pengganti atau integrasi SIGA; kode SIGA kelompok hanya diinput manual dari sumber resmi Balai dan tidak dikarang. |
| **Yan KB** | Pelayanan KB; modul ditunda, bukan cakupan MVP. |
| **Laporan Internal Kantor / Laporan Kegiatan Poktan / Laporan Dallap** | Modul laporan yang dikeluarkan dari cakupan MVP. |
| **Pimpinan Balai** | Pihak pemberi persetujuan offline (mis. pemulihan Admin darurat); bukan akun login. |

### 17.2 Data dan wilayah

| Istilah | Penjelasan |
|---|---|
| **NIK** | Nomor Induk Kependudukan, 16 digit; disimpan sebagai teks, unik, bukan primary key. Tidak diverifikasi otomatis ke Dukcapil. |
| **Dukcapil** | Direktorat Jenderal Kependudukan dan Pencatatan Sipil; sumber verifikasi NIK yang **tidak** diintegrasikan pada MVP. |
| **Kemendagri** | Kementerian Dalam Negeri; sumber kode wilayah nasional (referensi baca-saja). |
| **Referensi wilayah** | Data provinsi, kabupaten/kota, kecamatan dan desa/kelurahan nasional hasil impor; hanya dapat dilihat Admin. |
| **Desa/Kelurahan** | Tingkat wilayah terkecil dari referensi nasional; tempat penugasan PLKB, PPKBD dan lokasi kelompok. |
| **RW / RT** | Rukun Warga / Rukun Tetangga; dikelola lokal oleh Admin di bawah Desa/Kelurahan; nomor unik per induk. |
| **Kecamatan operasional** | Kecamatan yang dilayani Balai; ditetapkan sebagai konfigurasi aplikasi dan menjadi batas penugasan data operasional. |
| **Penugasan** | Hubungan bertanggal antara petugas dan target (mis. PLKB–Desa, Kader–Desa/RW) beserta riwayat. |
| **Keanggotaan** | Hubungan bertanggal antara Kader dan Poktan beserta riwayat. |
| **Riwayat / histori** | Penugasan dan keanggotaan yang sudah selesai tetap disimpan; tidak dihapus permanen. |
| **Status aktif** | Penugasan Wilayah: `tanggal_berakhir IS NULL AND dibatalkan_at IS NULL`; Poktan: akhir NULL dan batal NULL; PLKB: akhir NULL dan batal NULL. Berbeda dari status akun. |
| **Status akun** | Aktif/nonaktif akun login; independen dari status penugasan. |
| **Koreksi** | Perubahan data historis atau sensitif (mis. NIK, kode SIGA, periode) yang wajib disertai alasan dan tercatat di audit. |
| **Pergantian** | Mengakhiri penugasan lama dan menetapkan petugas baru pada target yang sama dalam satu transaksi. |
| **Pemindahan** | Memindahkan satu Kader/anggota dari satu target ke target lain dengan alur yang sama seperti pergantian. |
| **H-1** | Aturan tanggal: penugasan lama berakhir sehari sebelum tanggal mulai penugasan baru. |
| **Periode inklusif** | Tanggal mulai dan tanggal akhir sama-sama termasuk dalam masa berlaku. |
| **Backdating** | Pencatatan dengan tanggal mulai di masa lalu; wajib alasan dan audit. |
| **Overlap** | Dua periode aktif yang bertumpuk untuk posisi/Kader yang sama; ditolak sistem. |

### 17.3 Akses, keamanan, dan privasi

| Istilah | Penjelasan |
|---|---|
| **Admin** | Satu-satunya role pengelola data; login di `/admin`. |
| **Panel (Admin / Kader)** | Antarmuka Filament terpisah: `/admin` untuk Admin, `/kader` untuk Kader. |
| **Policy** | Aturan otorisasi di backend per aksi dan model; wajib walau menu disembunyikan. |
| **IDOR** | Insecure Direct Object Reference: mengakses data orang lain dengan mengubah ID pada URL/parameter; harus diuji dan ditolak. |
| **Throttling / rate limiting (K-01)** | Pembatasan percobaan login per username dan per IP. |
| **Password sementara** | Password acak hasil pembuatan/reset akun oleh Admin; tampil sekali dan wajib diganti saat login pertama. |
| **Audit Log** | Catatan baca-saja atas tindakan administratif (aktor, aksi, entitas, alasan, waktu, sebelum/sesudah); tidak dapat diubah dari aplikasi. |
| **HMAC** | Hash berkunci; dipakai agar perubahan NIK terbukti di audit tanpa menyimpan NIK lengkap. |
| **NIK tersamar (masked)** | Penampilan sebagian digit NIK (mis. 6 digit awal dan 4 digit akhir) pada daftar dan audit. |
| **Data pribadi / PII** | Data yang dapat mengidentifikasi orang (NIK, nama, tanggal lahir, telepon, alamat). |
| **UU PDP** | Undang-Undang No. 27 Tahun 2022 tentang Pelindungan Data Pribadi; kewajiban rinci dikonfirmasi Balai melalui telaah hukum. |
| **Pengendali / pelaksana teknis** | Balai menentukan tujuan dan cara pemrosesan data (pengendali); pengembang memproses atas arahan Balai (pelaksana teknis). |
| **Feature flag `KADER_PANEL_ENABLED`** | Saklar konfigurasi untuk menyalakan/mematikan panel dan akun Kader (terkait K-08). |

### 17.4 Teknis dan operasi

| Istilah | Penjelasan |
|---|---|
| **MVP** | Minimum Viable Product; cakupan awal sistem sebagaimana §3. |
| **CRUD** | Create, Read, Update, Delete. |
| **Laravel 13** | Kerangka kerja backend PHP yang dipakai. |
| **Filament 5** | Panel builder di atas Laravel/Livewire/Tailwind untuk UI dua panel. |
| **Livewire** | Teknologi komponen interaktif yang dipakai Filament; aksinya juga harus dilindungi otorisasi server. |
| **Laragon** | Lingkungan development lokal Windows; **bukan** target produksi. |
| **Managed hosting** | Hosting produksi milik/di bawah kendali instansi. |
| **Migration / seeder** | Skrip pembuatan skema basis data / pengisian data awal teknis. |
| **Fixture sintetis** | Data uji buatan (bukan data orang nyata) untuk pengembangan, tes dan benchmark. |
| **Transaksi dan locking** | Teknik basis data agar perubahan atomik dan tidak bertabrakan saat dua Admin bekerja bersamaan. |
| **Idempoten** | Dijalankan berulang menghasilkan keadaan yang sama (tanpa data ganda). |
| **Dry-run** | Menjalankan proses (mis. impor) tanpa menulis ke basis data untuk melihat laporan hasil. |
| **Impor data awal (K-09)** | Pemuatan data Kader/PLKB/kelompok dari CSV lewat command teknis, bukan menu UI. |
| **Backup off-server** | Salinan basis data terenkripsi yang disimpan terpisah dari server utama. |
| **RPO / RTO** | Recovery Point Objective (batas data yang boleh hilang) / Recovery Time Objective (batas waktu pemulihan); target awal di K-05, belum SLA. |
| **SLA** | Service Level Agreement; komitmen layanan formal yang **belum** dijanjikan. |
| **p95** | Persentil ke-95 waktu respons: 95% permintaan lebih cepat dari nilai tersebut. |
| **Vibe coding** | Pengembangan dibantu AI coding agent dengan tugas kecil berurutan dan bukti tes (§15). |

### 17.5 Istilah dokumen dan proses

| Istilah | Penjelasan |
|---|---|
| **PRD** | Product Requirements Document; dokumen ini. |
| **FR-xx / NFR-xx** | Kebutuhan fungsional / nonfungsional bernomor. |
| **US-xx** | User Story bernomor beserta Acceptance Criteria (AC). |
| **AC** | Acceptance Criteria; syarat agar suatu fitur dianggap memenuhi kebutuhan. |
| **P0 / P1** | Prioritas pengujian: P0 wajib lulus sebelum go-live; P1 lebih rendah. |
| **ADR** | Architecture Decision Record; catatan keputusan arsitektur (§14). |
| **K-01 … K-11** | K-01–K-07, K-09 dan K-10 baseline; K-08 keputusan cakupan terbuka; K-11 usulan retensi tambahan (§11). |
| **Baseline developer** | Keputusan sementara pengembang agar pekerjaan berjalan; belum disetujui Balai. |
| **Keputusan terbuka (gerbang)** | Keputusan yang harus diambil pihak berwenang sebelum pekerjaan terkait dilanjutkan. |
| **F0 … F8** | Fase pengembangan (§15). |
| **DG-1 … DG-4** | Demo antar fase bersama Balai dengan data sintetis (§15.5). |
| **G0** | Gerbang persetujuan tertulis Balai; data nyata tidak boleh masuk sebelum terpenuhi (§16.1). |
| **UAT** | User Acceptance Test; pengujian penerimaan oleh perwakilan Balai. |
| **Definition of Done** | Kriteria selesai suatu fitur (§15.2). |
| **Go-live** | Pemakaian produksi oleh Balai setelah seluruh gerbang rilis terpenuhi. |
| **Serah terima** | Penyerahan dokumentasi dan kontrol hosting/domain kepada instansi. |
