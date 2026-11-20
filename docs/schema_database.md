# Skema Database — Sistem Informasi Balai Penyuluhan KB Kecamatan

**Nama berkas:** `schema_database.md`  
**Status:** Rancangan skema v0.8 — konsisten dengan baseline PRD v0.8; belum berupa migration yang telah dieksekusi  
**DBMS:** MySQL  
**Framework:** Laravel 13.x / Eloquent ORM  
**Dokumen terkait:** `PRD.md` (kebutuhan produk, hak akses, user stories, acceptance criteria)

> **Batas dokumen:** Dokumen ini hanya mengatur struktur data dan integritas database. Ketentuan fitur dan alur antarmuka berada di PRD. Nama tabel/kolom, tipe data, dan strategi constraint masih perlu divalidasi saat implementasi. Tidak mencakup modul yang pembahasannya ditunda.

## 1. Prinsip desain

1. Gunakan `BIGINT UNSIGNED` auto-increment untuk ID internal entitas operasional; NIK dan kode SIGA bukan primary key internal.
2. Simpan kode wilayah referensi sebagai **string**, bukan angka, agar format dan nol di depan tetap terjaga.
3. Dataset awal referensi wilayah berasal dari [cahyadsn/wilayah](https://github.com/cahyadsn/wilayah), diimpor ke MySQL; struktur fisik perlu dipetakan ke skema dataset aktual. Referensi Provinsi–Desa/Kelurahan read-only di UI Admin.
4. Data RW/RT operasional dikelola Admin melalui CRUD. Referensi baru atau perubahan domisili Kader dibatasi ke 14 desa Kecamatan Bati-Bati. Alamat lama tetap dapat dibaca jika referensinya masih tersedia.
5. Gunakan foreign key dengan kebijakan `RESTRICT`/`NO ACTION` pada data bersejarah agar penghapusan tidak memutus relasi.
6. Setiap tabel operasional memiliki `created_at` dan `updated_at`, kecuali tabel referensi impor yang mengikuti sumber.
7. Tanggal penugasan historis boleh diisi mundur, dengan validasi konflik periode. Penugasan Wilayah, PLKB dan keanggotaan Poktan aktif jika `tanggal_berakhir IS NULL AND dibatalkan_at IS NULL`.
8. Penamaan dan panjang kolom di bawah adalah rancangan awal, bukan format resmi SIGA atau skema final dataset wilayah.

## 2. Inventaris 14 tabel inti

| No. | Tabel | Fungsi |
|---:|---|---|
| 1 | `provinsi` | Referensi provinsi |
| 2 | `kabupaten_kota` | Referensi kabupaten/kota |
| 3 | `kecamatan` | Referensi kecamatan |
| 4 | `desa_kelurahan` | Referensi desa/kelurahan |
| 5 | `rw` | RW operasional Balai |
| 6 | `rt` | RT operasional Balai |
| 7 | `plkb` | Identitas petugas lapangan |
| 8 | `penugasan_plkb` | Riwayat wilayah binaan PLKB |
| 9 | `kader` | Identitas tunggal Kader |
| 10 | `penugasan_kader_wilayah` | Penugasan PPKBD/Sub PPKBD |
| 11 | `kelompok_kegiatan` | Semua BKB/BKR/BKL/UPPKA/PIK-R |
| 12 | `keanggotaan_poktan` | Riwayat keanggotaan Kader di Poktan |
| 13 | `users` | Akun login Admin/Kader |
| 14 | `audit_logs` | Jejak perubahan administratif |

Tabel teknis Laravel seperti `sessions`, `cache`, `jobs`, dan `migrations` tidak dihitung sebagai tabel inti. Tabel tambahan mungkin diperlukan untuk kebutuhan operasional yang belum diputuskan.

## 3. ERD logis (Mermaid)

```mermaid
erDiagram
    PROVINSI ||--o{ KABUPATEN_KOTA : memiliki
    KABUPATEN_KOTA ||--o{ KECAMATAN : memiliki
    KECAMATAN ||--o{ DESA_KELURAHAN : memiliki
    DESA_KELURAHAN ||--o{ RW : memiliki
    RW ||--o{ RT : memiliki

    PLKB ||--o{ PENUGASAN_PLKB : bertugas
    DESA_KELURAHAN ||--o{ PENUGASAN_PLKB : dibina

    KADER ||--o{ PENUGASAN_KADER_WILAYAH : memiliki
    DESA_KELURAHAN |o--o{ PENUGASAN_KADER_WILAYAH : lokasi_PPKBD
    RW |o--o{ PENUGASAN_KADER_WILAYAH : lokasi_Sub_PPKBD

    DESA_KELURAHAN ||--o{ KELOMPOK_KEGIATAN : lokasi
    RW |o--o{ KELOMPOK_KEGIATAN : lokasi_opsional
    RT |o--o{ KELOMPOK_KEGIATAN : lokasi_opsional

    KADER ||--o{ KEANGGOTAAN_POKTAN : anggota
    KELOMPOK_KEGIATAN ||--o{ KEANGGOTAAN_POKTAN : memiliki

    KADER |o--o| USERS : akun_kader
    USERS |o--o{ AUDIT_LOGS : aktor
```

**Catatan ERD:** `users.kader_id` nullable untuk Admin dan unik untuk akun Kader; relasi Kader–Users bersifat opsional di kedua sisi. `audit_logs.user_id` dapat nullable untuk mempertahankan log kejadian sistem, dan snapshot identitas aktor disimpan terpisah. Kolom lokasi PPKBD/Sub PPKBD saling eksklusif.

## 4. Kamus data per tabel

**Konvensi:** PK = primary key, FK = foreign key, UQ = unique, NN = NOT NULL, NULL = opsional. Panjang `VARCHAR` adalah usulan.

Field opsional yang kosong disimpan `NULL`, termasuk teks opsional kosong/hanya whitespace setelah normalisasi service (PRD §5). Kolom opsional menerima NULL; tanggal/relasi tetap harus valid jika terisi. Field wajib bersyarat (misalnya alasan berakhir/batal) tetap ditolak bila syaratnya terpenuhi tetapi kosong. Omission pada update parsial tidak menghapus nilai; `0`/`false` bukan kosong. Audit memakai nilai domain setelah normalisasi, sebelum redaksi.

### 4.1 `provinsi`

| Kolom | Tipe usulan | Aturan |
|---|---|---|
| `kode` | VARCHAR(20) | PK, kode referensi |
| `nama` | VARCHAR(150) | NN |

### 4.2 `kabupaten_kota`

| Kolom | Tipe usulan | Aturan |
|---|---|---|
| `kode` | VARCHAR(20) | PK |
| `provinsi_kode` | VARCHAR(20) | FK → `provinsi.kode`, NN |
| `nama` | VARCHAR(150) | NN |

### 4.3 `kecamatan`

| Kolom | Tipe usulan | Aturan |
|---|---|---|
| `kode` | VARCHAR(20) | PK |
| `kabupaten_kota_kode` | VARCHAR(20) | FK → `kabupaten_kota.kode`, NN |
| `nama` | VARCHAR(150) | NN |

### 4.4 `desa_kelurahan`

| Kolom | Tipe usulan | Aturan |
|---|---|---|
| `kode` | VARCHAR(20) | PK |
| `kecamatan_kode` | VARCHAR(20) | FK → `kecamatan.kode`, NN |
| `nama` | VARCHAR(150) | NN |

> Tabel 4.1–4.4 adalah **model logis**. Dataset sumber dapat memiliki satu tabel wilayah hierarkis; pada implementasi dapat dipetakan lewat impor/transformasi atau model baca yang sesuai.

### 4.5 `rw`

**Immutability induk terpakai (FR-01):** `desa_kelurahan_kode` tidak boleh berubah bila RW memiliki RT anak atau referensi operasional/histori (termasuk nonaktif/batal). FK RESTRICT saja tidak mencegah perubahan induk ini; service harus memeriksa dependensi dan menolak update, tanpa memindahkan relasi/histori. RW tanpa anak/referensi tetap boleh dipindah jika seluruh validasi target terpenuhi.

**Keunikan ternormalisasi (PRD FR-01):** UNIQUE teks mentah saja tidak cukup: nomor `1`/`01`/`001` dalam Desa yang sama harus bertabrakan. Simpan nomor tampilan sebagai teks; buat kunci pembanding ternormalisasi yang mengabaikan nol depan setelah trim, dengan UNIQUE gabungan Desa + kunci pembanding. Pilih generated column atau pendekatan constraint setara pada F1-01/F1-03; verifikasi MySQL nyata sebelum migration final. Tidak mengubah kode wilayah.

| Kolom | Tipe usulan | Aturan |
|---|---|---|
| `id` | BIGINT UNSIGNED | PK |
| `desa_kelurahan_kode` | VARCHAR(20) | FK → `desa_kelurahan.kode`, NN |
| `nomor_rw` | VARCHAR(10) | NN |
| `status_aktif` | BOOLEAN | NN, default true |
| `created_at`, `updated_at` | TIMESTAMP | Laravel |

**UQ wajib:** (`desa_kelurahan_kode`, kunci pembanding nomor RW ternormalisasi). UNIQUE teks mentah (`desa_kelurahan_kode`, `nomor_rw`) saja tidak memenuhi FR-01. Nomor baru atau yang diubah berisi 1-3 digit dan disimpan sebagai teks agar format seperti `001` terjaga.

### 4.6 `rt`

**Immutability induk terpakai (FR-01):** `rw_id` tidak boleh berubah bila RT direferensikan data operasional/histori, termasuk kelompok nonaktif. Service memeriksa dependensi; FK RESTRICT saja tidak cukup. RT tanpa referensi boleh dipindah ke RW valid jika hierarki/status/keunikan nomor memenuhi aturan.

**Status independen, kelayakan berjenjang (FR-01):** perubahan `rw.status_aktif` tidak mengubah `rt.status_aktif`. RT layak untuk pilihan operasional baru hanya jika status RT dan RW induk aktif; relasi/histori lama tidak dihapus atau diakhiri otomatis. Pengaktifan RW mempertahankan status tiap RT sebelumnya. Service memvalidasi ulang induk/anak saat penulisan, bukan hanya memfilter pilihan UI.

**Keunikan ternormalisasi (PRD FR-01):** nomor `1`/`01`/`001` pada RW yang sama harus bertabrakan. Pertahankan teks tampilan, gunakan UNIQUE gabungan RW + kunci pembanding yang mengabaikan nol depan setelah trim, dengan pendekatan sama seperti RW. Nomor sama pada RW berbeda tetap diperbolehkan. Kunci pembanding wajib konsisten antara service dan database.

| Kolom | Tipe usulan | Aturan |
|---|---|---|
| `id` | BIGINT UNSIGNED | PK |
| `rw_id` | BIGINT UNSIGNED | FK → `rw.id`, NN |
| `nomor_rt` | VARCHAR(10) | NN |
| `status_aktif` | BOOLEAN | NN, default true |
| `created_at`, `updated_at` | TIMESTAMP | Laravel |

**UQ wajib:** (`rw_id`, kunci pembanding nomor RT ternormalisasi). UNIQUE teks mentah saja tidak memenuhi FR-01. Nomor baru atau yang diubah berisi 1-3 digit. RT yang dinonaktifkan tidak boleh dipilih untuk pencatatan operasional baru.

### 4.7 `plkb`

| Kolom | Tipe usulan | Aturan |
|---|---|---|
| `id` | BIGINT UNSIGNED | PK |
| `nik` | CHAR(16) | NN, UQ, 16 digit |
| `nip` | VARCHAR(30) | NULL, UQ untuk nilai non-NULL; tidak boleh string kosong |
| `nama_lengkap` | VARCHAR(150) | NN |
| `jenis_kelamin` | VARCHAR(20) | NN |
| `tempat_lahir` | VARCHAR(100) | NN |
| `tanggal_lahir` | DATE | NN |
| `alamat` | TEXT | NN |
| `no_hp` | VARCHAR(20) | NN |
| `pangkat_golongan` | VARCHAR(100) | NULL, opsional K-02 |
| `jabatan` | VARCHAR(100) | NN |
| `status_kepegawaian` | VARCHAR(100) | NN |
| `pendidikan_terakhir` | VARCHAR(100) | NULL, opsional K-02 |
| `tanggal_mulai_tugas` | DATE | NN |
| `status_aktif` | BOOLEAN | NN |
| `created_at`, `updated_at` | TIMESTAMP | Laravel |

**Catatan:** Atribut `wilayah_binaan` yang disepakati dalam UI adalah pilihan multi-desa dan disimpan secara relasional di `penugasan_plkb`, bukan kolom teks berulang di `plkb`.

### 4.8 `penugasan_plkb`

**Pembatalan sesuai PRD FR-05:** `dibatalkan_at` dan `alasan_pembatalan` mengikuti kamus data di bawah; alasan wajib non-kosong bila dibatalkan (service dan constraint MySQL yang sesuai). Aktif hanya jika `tanggal_berakhir IS NULL AND dibatalkan_at IS NULL`; generated STORED UNIQUE per pasangan PLKB–Desa memakai kondisi ini. Seluruh overlap mengecualikan entri batal. Pertahankan ID/relasi/tanggal asli dan histori Dibatalkan tanpa edit relasi/delete/restore. Audit aktor/alasan/before-after atomik dengan pembatalan. Tetap 14 tabel inti.

| Kolom | Tipe usulan | Aturan |
|---|---|---|
| `id` | BIGINT UNSIGNED | PK |
| `plkb_id` | BIGINT UNSIGNED | FK → `plkb.id`, NN |
| `desa_kelurahan_kode` | VARCHAR(20) | FK → `desa_kelurahan.kode`, NN |
| `tanggal_mulai` | DATE | NN |
| `tanggal_berakhir` | DATE | NULL selama aktif |
| `dibatalkan_at` | TIMESTAMP | NULL; waktu pembatalan entri keliru |
| `alasan_pembatalan` | TEXT | NULL; wajib non-kosong jika dibatalkan |
| `alasan_berakhir` | TEXT | NULL bila belum berakhir; wajib non-kosong jika berakhir |
| `created_at`, `updated_at` | TIMESTAMP | Laravel |

Satu PLKB dapat memiliki banyak wilayah binaan; satu desa dapat memiliki banyak PLKB. Tidak boleh ada penugasan aktif atau periode bertabrakan untuk pasangan PLKB–Desa yang sama. Penugasan aktif harus diakhiri sebelum PLKB dinonaktifkan.

### 4.9 `kader`

| Kolom | Tipe usulan | Aturan |
|---|---|---|
| `id` | BIGINT UNSIGNED | PK |
| `nik` | CHAR(16) | NN, UQ, 16 digit |
| `nama_lengkap` | VARCHAR(150) | NN |
| `jenis_kelamin` | VARCHAR(20) | NN (K-06) |
| `tempat_lahir` | VARCHAR(100) | NULL (opsional, K-06) |
| `tanggal_lahir` | DATE | NN (K-06), tidak di masa depan |
| `no_telepon` | VARCHAR(20) | NULL (opsional, K-06); format dasar bila diisi |
| `provinsi_domisili_kode` | VARCHAR(20) | FK → `provinsi.kode`, NN (K-06) |
| `kabupaten_kota_domisili_kode` | VARCHAR(20) | FK → `kabupaten_kota.kode`, NN (K-06) |
| `kecamatan_domisili_kode` | VARCHAR(20) | FK → `kecamatan.kode`, NN (K-06) |
| `desa_kelurahan_domisili_kode` | VARCHAR(20) | FK → `desa_kelurahan.kode`, NN (K-06) |
| `rw_domisili` | VARCHAR(10) | NULL, opsional K-06; teks, bukan FK RW operasional |
| `rt_domisili` | VARCHAR(10) | NULL, opsional K-06; teks, bukan FK RT operasional |
| `alamat_lengkap_tambahan` | TEXT | NULL, opsional K-06 |
| `created_at`, `updated_at` | TIMESTAMP | Laravel |

Domisili baru atau perubahan domisili Kader wajib berada di Kecamatan Bati-Bati. Hierarki pilihan provinsi–desa harus divalidasi. Koreksi NIK tidak mengubah `id` maupun riwayat.

### 4.10 `penugasan_kader_wilayah`

| Kolom | Tipe usulan | Aturan |
|---|---|---|
| `id` | BIGINT UNSIGNED | PK |
| `kader_id` | BIGINT UNSIGNED | FK → `kader.id`, NN |
| `jenis_penugasan` | ENUM('PPKBD','SUB_PPKBD') | NN |
| `desa_kelurahan_kode` | VARCHAR(20) | FK → `desa_kelurahan.kode`, nullable |
| `rw_id` | BIGINT UNSIGNED | FK → `rw.id`, nullable |
| `tanggal_mulai` | DATE | NN |
| `tanggal_berakhir` | DATE | Nullable |
| `dibatalkan_at` | TIMESTAMP | Nullable; waktu pembatalan entri keliru |
| `alasan_pembatalan` | TEXT | Nullable; wajib non-kosong saat dibatalkan |
| `alasan_berakhir` | TEXT | NULL bila belum berakhir; wajib non-kosong jika berakhir |
| `created_at`, `updated_at` | TIMESTAMP | Laravel |

**Aturan lokasi:** `PPKBD` → desa wajib, RW null; `SUB_PPKBD` → RW wajib, desa null (desa diturunkan dari RW). Satu Kader maksimal satu penugasan wilayah aktif. Maksimal satu PPKBD aktif per desa dan satu Sub PPKBD aktif per RW. Riwayat tanggal tidak boleh bertabrakan untuk posisi atau Kader yang sama.

**Usulan pengaman "aktif" (diverifikasi di F1-03 pada MySQL Laragon):** dua kolom generated STORED dengan indeks UNIQUE, misalnya `kader_aktif_key = IF(tanggal_berakhir IS NULL AND dibatalkan_at IS NULL, kader_id, NULL)` dan `target_aktif_key = IF(tanggal_berakhir IS NULL AND dibatalkan_at IS NULL, CONCAT(jenis_penugasan, ':', COALESCE(desa_kelurahan_kode, rw_id)), NULL)`. Nilai NULL tidak bertabrakan, sehingga hanya baris aktif yang dibatasi. Ini hanya pengaman untuk "satu aktif"; overlap pada periode historis (backdating) tetap dicek oleh service dengan penguncian (§6.2). Status aktif Wilayah = `tanggal_berakhir IS NULL AND dibatalkan_at IS NULL`. Entri batal dikecualikan dari seluruh pemeriksaan overlap. Pada `keanggotaan_poktan`, UNIQUE per Kader juga mensyaratkan akhir NULL dan batal NULL (lihat bagian 4.12). Pada `penugasan_plkb`, UNIQUE per pasangan PLKB-Desa juga mensyaratkan akhir NULL dan batal NULL (lihat bagian 4.8).

Pembatalan hanya untuk entri penugasan Kader Wilayah yang keliru, bukan pengakhiran tugas yang benar-benar terjadi. Hanya Admin boleh membatalkan dengan alasan wajib: isi `dibatalkan_at` dan `alasan_pembatalan`, pertahankan tanggal asli, kunci Kader lalu target dalam urutan tetap, dan simpan aktor serta before/after di audit dalam transaksi yang sama. Kegagalan audit menggagalkan seluruh transaksi. Rekaman tetap terlihat pada histori berlabel "Dibatalkan", tetapi tidak dihitung sebagai aktif, pengisi target, agregat aktif, atau konflik periode (termasuk periode historis). Tidak ada penghapusan atau pemulihan entri batal pada MVP; pengganti dibuat melalui alur penugasan biasa. Review manusia atas otorisasi, locking dan audit wajib sebelum implementasi area kritis.

### 4.11 `kelompok_kegiatan`

| Kolom | Tipe usulan | Aturan |
|---|---|---|
| `id` | BIGINT UNSIGNED | PK |
| `kode_kelompok` | VARCHAR(100) | NN, UQ; kode resmi SIGA diinput Admin |
| `nama_kelompok` | VARCHAR(150) | NN |
| `jenis_kelompok` | ENUM('BKB','BKR','BKL','UPPKA','PIK-R') | NN, dari submenu |
| `desa_kelurahan_kode` | VARCHAR(20) | FK → `desa_kelurahan.kode`, NN |
| `rw_id` | BIGINT UNSIGNED | FK → `rw.id`, nullable |
| `rt_id` | BIGINT UNSIGNED | FK → `rt.id`, nullable |
| `alamat_sekretariat` | TEXT | NULL, opsional K-03 |
| `tanggal_pembentukan` | DATE | NN |
| `nama_ketua` | VARCHAR(150) | NULL, opsional K-03; teks, bukan FK Kader |
| `no_hp_ketua` | VARCHAR(20) | NULL, opsional K-03 |
| `status_aktif` | BOOLEAN | NN |
| `nama_pembina` | VARCHAR(150) | NULL, opsional K-03; teks, bukan FK Kader |
| `keterangan` | TEXT | NULL, opsional K-03 |
| `created_at`, `updated_at` | TIMESTAMP | Laravel |

RW dan RT opsional. Jika RT diisi, RW wajib diisi; jika RW diisi, harus berada di desa terpilih; RT harus berada di RW terpilih. Satu tabel melayani lima jenis Poktan. Kode SIGA dapat dikoreksi dengan alasan dan audit tanpa mengubah ID. Kelompok tidak dapat dinonaktifkan saat masih memiliki anggota aktif.

### 4.12 `keanggotaan_poktan`

**Pembatalan sesuai PRD FR-04:** `dibatalkan_at` dan `alasan_pembatalan` mengikuti kamus data di bawah; alasan wajib non-kosong jika dibatalkan (validasi service dan constraint MySQL yang sesuai). Aktif hanya jika `tanggal_berakhir IS NULL AND dibatalkan_at IS NULL`; generated STORED UNIQUE per Kader memakai kondisi ini. Seluruh pemeriksaan overlap mengecualikan baris batal. ID, Kader, kelompok dan tanggal asli entri batal dipertahankan; tidak boleh delete/restore atau mengganti relasinya. Audit pembatalan atomik dengan mutasi, dengan aktor/before-after/alasan. Tidak menambah tabel inti.

| Kolom | Tipe usulan | Aturan |
|---|---|---|
| `id` | BIGINT UNSIGNED | PK |
| `kader_id` | BIGINT UNSIGNED | FK → `kader.id`, NN |
| `kelompok_kegiatan_id` | BIGINT UNSIGNED | FK → `kelompok_kegiatan.id`, NN |
| `tanggal_mulai` | DATE | NN |
| `tanggal_berakhir` | DATE | Nullable |
| `dibatalkan_at` | TIMESTAMP | NULL; waktu pembatalan entri keliru |
| `alasan_pembatalan` | TEXT | NULL; wajib non-kosong jika dibatalkan |
| `alasan_berakhir` | TEXT | NULL bila belum berakhir; wajib non-kosong jika berakhir |
| `created_at`, `updated_at` | TIMESTAMP | Laravel |

Satu Kader maksimal satu keanggotaan Poktan aktif, namun dapat sekaligus mempunyai satu penugasan Wilayah aktif. Pindah Poktan: akhiri keanggotaan lama, lalu buat catatan baru. Hanya kelompok aktif yang dapat menerima keanggotaan baru.

### 4.13 `users`

**Constraint role–Kader wajib (FR-08):** CHECK `(role = 'admin' AND kader_id IS NULL) OR (role = 'kader' AND kader_id IS NOT NULL)`, ditambah role NN/enum dua nilai, FK `kader_id` dan UNIQUE nullable. Admin boleh banyak akun dengan kader_id NULL; setiap akun Kader wajib mengacu satu identitas yang ada dan tidak dipakai akun lain. Berlaku juga bila flag mati. Validasi/otorisasi backend tetap wajib; uji raw INSERT/UPDATE pada MySQL nyata agar CHECK terbukti enforced. Ketidakcocokan environment harus dilaporkan untuk keputusan, bukan fallback service-only.

MVP tidak memakai remember-me (PRD FR-08). Jangan menambahkan kolom `remember_token` demi fitur Ingat saya; jika skema bawaan/paket terpasang mempertahankan kolom teknis itu, dokumentasikan kebutuhannya dan pastikan tidak dipakai menerbitkan/memulihkan login persisten. Keberadaan kolom teknis tidak memberikan otorisasi untuk mengaktifkan fitur.

| Kolom | Tipe usulan | Aturan |
|---|---|---|
| `id` | BIGINT UNSIGNED | PK |
| `kader_id` | BIGINT UNSIGNED | FK → `kader.id`, UQ, nullable untuk Admin |
| `username` | VARCHAR(30) | NN, UQ, panjang 3–30 setelah normalisasi FR-08 |
| `password` | VARCHAR(255) | NN, hash Laravel |
| `role` | ENUM('admin','kader') | NN |
| `status_aktif` | BOOLEAN | NN |
| `wajib_ganti_password` | BOOLEAN | NN, default sesuai alur akun |
| `session_version` | VARCHAR(32) | Nullable. Penanda generasi sesi, dirotasi saat akun Kader dinonaktifkan |
| `created_at`, `updated_at` | TIMESTAMP | Laravel |

Aturan: `role='kader'` harus memiliki `kader_id`; `role='admin'` tidak memakai `kader_id`. Tidak ada registrasi publik atau tambah Admin di UI. Akun Kader dibuat dari identitas Kader yang sudah ada; satu Kader maksimal satu akun. Akun nonaktif tidak dapat login dan sesi aktif harus dicabut. Penugasan tidak otomatis berakhir saat akun dinonaktifkan. Login memakai `username`. Jika Filament/Laravel membutuhkan kolom `email`, buat nullable dan **tidak dipakai** untuk autentikasi atau reset password. Kolom Laravel autentikasi lain (mis. `remember_token`) ditambahkan hanya jika diperlukan oleh implementasi.

**Username:** simpan hasil trim spasi tepi lalu huruf kecil sesuai PRD FR-08. Nilai non-kosong hanya berisi ASCII `a-z`, `0-9`, `.`, `_`, `-`; spasi tengah/aksen/emoji/karakter lain ditolak tanpa transliterasi atau penghapusan karakter. Fungsi normalisasi yang sama dipakai provisioning/create/update/login/limiter. Pilihan collation, UNIQUE dan constraint karakter MySQL yang sesuai diverifikasi pada F1-03; variasi kapital/spasi tepi tidak boleh menjadi akun berbeda. Panjang setelah normalisasi 3 sampai 30 karakter, disimpan pada VARCHAR(30). Validasi service dan constraint panjang MySQL yang sesuai menolak nilai di luar batas tanpa pemotongan input (FR-08).

### 4.14 `audit_logs`

**Perlindungan database wajib (FR-10):** akun runtime hanya INSERT/SELECT pada audit_logs tanpa UPDATE/DELETE/DDL/kemampuan menonaktifkan pengaman, atau trigger setara yang terbukti menolak perubahan/penghapusan oleh akun runtime. Model/service tetap melarang mutasi. Kredensial migration/restore/pemeliharaan terpisah, tidak tersedia bagi proses aplikasi. Verifikasi raw UPDATE/DELETE dan upaya bypass relevan memakai akun runtime pada MySQL/hosting target; kemampuan DBA penuh bukan ancaman yang diklaim ditangani oleh pengaman runtime ini.

**Metadata HMAC:** data NIK dalam JSON menyimpan nilai tersamar, HMAC dan identitas versi kunci non-rahasia. Rahasia kunci audit disimpan di luar database/repo, terpisah dari APP_KEY dan kunci backup (FR-10); tidak menambah tabel inti atau menyimpan kunci di JSON. Audit historis tidak ditulis ulang saat pergantian kunci; versi memungkinkan penelusuran ke kunci yang sesuai menurut prosedur operasional.

**Redaksi telepon/alamat (FR-10):** JSON audit hanya menyimpan nama field, nilai sebelum/sesudah tersamar dan boolean `berubah`, bukan telepon/alamat lengkap. Telepon terisi: paling banyak 4 digit terakhir, sisanya disamarkan; nilai kurang dari 4 digit disamarkan seluruhnya. Alamat terisi: `[alamat disamarkan]`. Bedakan NULL (termasuk input kosong setelah normalisasi)/terisi. Hitung `berubah` sebelum masking agar perubahan dengan hasil masker sama tetap tercatat. Tidak menambah kolom/tabel; gunakan struktur JSON terdefinisi dan redaksi sebelum INSERT, bukan hanya masking UI.

**Atomisitas wajib (FR-10):** audit mutasi kritis ditulis sinkron pada koneksi/transaksi database yang sama dengan perubahan domain; kegagalan INSERT audit menggagalkan seluruh mutasi. Bukan audit wajib yang diantrekan setelah commit. Berlaku juga pada akun dan command/impor. Audit tidak menyimpan password sementara/hash password/token. Efek eksternal DB hanya setelah commit dan memiliki penanganan gagal tersendiri; tidak boleh menjanjikan rollback efek eksternal melalui transaksi DB.

| Kolom | Tipe usulan | Aturan |
|---|---|---|
| `id` | BIGINT UNSIGNED | PK |
| `user_id` | BIGINT UNSIGNED | FK → `users.id`, nullable jika aktor sistem |
| `actor_username_snapshot` | VARCHAR(100) | Identitas historis aktor |
| `aksi` | VARCHAR(100) | NN |
| `nama_entitas` | VARCHAR(100) | NN |
| `id_entitas` | VARCHAR(100) | NN; identitas rekaman terkait |
| `data_sebelum` | JSON | Nullable |
| `data_sesudah` | JSON | Nullable |
| `alasan` | TEXT | Nullable; wajib pada aksi tertentu |
| `created_at` | TIMESTAMP | NN |

Admin hanya boleh membaca Audit Log melalui UI; tidak boleh mengubah/menghapus. Jangan catat password, password sementara, hash password, token, atau rahasia lain dalam JSON audit. **Nilai NIK dalam `data_sebelum`/`data_sesudah` disimpan tersamar** (6 digit awal + 4 digit akhir) bersama hash HMAC berkunci untuk membuktikan perubahan; NIK lengkap tidak disimpan di audit. Retensi minimal dua tahun. Model Eloquent audit dibuat tanpa operasi update/delete; perlindungan DB wajib melalui hak akun runtime INSERT/SELECT tanpa izin mutasi/DDL atau trigger setara sesuai ketentuan perlindungan database di atas. Ketersediaan mekanisme ini di hosting target diverifikasi pada F0-09/F7.

## 5. Matriks relasi dan kardinalitas

| Relasi | Kardinalitas | Catatan |
|---|---|---|
| Provinsi → Kabupaten/Kota | 1:N | Referensi nasional |
| Kabupaten/Kota → Kecamatan | 1:N | Referensi nasional |
| Kecamatan → Desa/Kelurahan | 1:N | Referensi nasional |
| Desa/Kelurahan → RW | 1:N | RW lokal Balai |
| RW → RT | 1:N | RT lokal Balai |
| PLKB → Penugasan PLKB | 1:N | Riwayat |
| Desa/Kelurahan → Penugasan PLKB | 1:N | Wilayah binaan |
| Kader → Penugasan Kader Wilayah | 1:N | PPKBD/Sub PPKBD |
| Kader → Keanggotaan Poktan | 1:N | Riwayat Poktan |
| Kelompok Kegiatan → Keanggotaan Poktan | 1:N | Banyak Kader sepanjang waktu |
| Kader → Users | 1:0..1 | Satu akun maksimal |
| Users → Audit Logs | 1:N | Aktor, nullable untuk sistem |

## 6. Constraint dan validasi lintas tabel

1. **Unique:** `kader.nik`, `plkb.nik`, `users.username`, `users.kader_id` (nullable), `kelompok_kegiatan.kode_kelompok`; nomor RW ternormalisasi per Desa dan nomor RT ternormalisasi per RW (lihat §4.5/§4.6).
2. **Validasi NIK:** tepat 16 karakter numerik; gunakan string, bukan integer.
3. **Tanggal:** `tanggal_berakhir >= tanggal_mulai` jika diisi; alasan berakhir wajib jika tanggal berakhir diisi.
   Tanggal akhir yang diisi juga maksimal hari ini di zona Balai, termasuk pengakhiran, koreksi dan impor (PRD K-04). Periode bertanggal akhir hari ini sudah ditutup secara administratif; tanggal akhir tetap inklusif untuk pemeriksaan histori/overlap.
   Tanggal mulai pada ketiga tabel penugasan/keanggotaan tidak boleh melewati hari ini di zona Balai (PRD K-04/K-10). Validasi service berlaku pada pembuatan, pergantian/perpindahan, koreksi dan impor; jangan mengandalkan batas input UI saja.
4. **Kader Wilayah:** tidak boleh ada periode penugasan Kader yang bertabrakan; satu PPKBD per desa dan satu Sub PPKBD per RW pada waktu yang sama.
5. **Poktan:** tidak boleh ada dua keanggotaan Poktan aktif atau periode keanggotaan Kader yang bertabrakan.
6. **PLKB:** tidak boleh ada dua penugasan aktif/bertumpang tindih untuk pasangan PLKB–Desa yang sama.
7. **Hierarki:** RW harus sesuai desa; RT harus sesuai RW; lokasi operasional hanya di kecamatan Balai. Domisili Kader tidak dibatasi kecamatan Balai.
8. **Status:** PLKB hanya bisa dinonaktifkan jika semua penugasan wilayah binaan aktif telah diakhiri. Kelompok hanya bisa dinonaktifkan jika semua keanggotaan aktif diakhiri. Status akun Kader independen dari status penugasan.
9. **Penghapusan:** data RW, RT, PLKB, Kader, dan Kelompok Kegiatan dengan relasi/riwayat tidak boleh dihapus permanen; data yang belum digunakan boleh dihapus setelah validasi.
10. **Transaksi bersamaan:** validasi konflik periode tidak cukup hanya dengan pemeriksaan di UI. Gunakan transaksi database dan strategi locking/constraint yang aman agar dua request bersamaan tidak menghasilkan penugasan aktif ganda.
11. **Koreksi:** perubahan NIK, kode SIGA, username, tanggal penugasan, dan perubahan status tertentu wajib menyimpan alasan serta audit nilai sebelum/sesudah.
12. **Audit & backup:** retensi Audit Log minimal dua tahun; backup database harian otomatis dengan tujuh cadangan harian terbaru, disimpan terpisah dari database utama.

### 6.1 Periode, status dan pembatalan

- Pada penugasan Wilayah, PLKB dan Poktan, keluarkan baris dengan `dibatalkan_at IS NOT NULL` sebelum memeriksa konflik pada lingkup relasi terkait. DATE inklusif dengan `tanggal_berakhir=NULL` berarti belum berakhir. Rentang A dan B bertabrakan bila `A.mulai <= COALESCE(B.akhir, '9999-12-31')` dan `B.mulai <= COALESCE(A.akhir, '9999-12-31')`. Penggantian baru harus punya `mulai_baru > mulai_lama`, dengan `akhir_lama = mulai_baru - 1 hari`; koreksi diproses terpisah.
- Tanggal mulai/akhir maksimal hari ini, status administratif, H-1 dan koreksi mengikuti PRD K-04/K-10; hitung hari ini melalui satu helper berzona Balai, uji batas tengah malam. Alasan non-kosong saat batal wajib pada service dan constraint MySQL yang sesuai. Rincian kolom/pembatalan ada di §4.8, §4.10 dan §4.12.

### 6.2 Transaksi dan urutan penguncian

- Hasil konkurensi mengikuti urutan serial sah (PRD §9): dua pembuatan saling konflik tepat satu berhasil; pembatalan dan pengganti boleh keduanya berhasil bila pembatalan commit lebih dahulu dan pengganti lolos validasi. Jika pembuatan diperiksa dahulu saat konflik masih ada, penolakannya sah. Tidak boleh aktif ganda/overlap sah atau histori/audit parsial. Tes dua urutan dengan proses/koneksi MySQL nyata, bukan menganggap semua pasangan operasi wajib hanya satu berhasil.

- **Wilayah:** untuk penugasan Wilayah, kunci dalam urutan tetap: baris `kader`, lalu baris target (`desa_kelurahan` untuk PPKBD atau `rw` untuk Sub PPKBD; pada pemindahan Kader antar target, kunci kedua target diurutkan menurut jenis lalu kode/ID). Mengunci baris induk diperlukan karena `lockForUpdate` pada baris penugasan yang belum ada tidak mengunci apa pun. Kolom generated UNIQUE (lihat §4.10) menjadi pengaman terakhir, bukan pengganti penguncian.
- **Poktan:** kunci Kader lalu kelompok; transfer mengunci kelompok lama/baru menurut ID menaik, sesuai PRD FR-04. **PLKB:** kunci PLKB lalu Desa; nonaktif PLKB mengunci induk sebelum memeriksa tugas aktif, sesuai FR-05. Audit atomik mengikuti §4.14/PRD FR-10.
- Validasi ulang setelah lock dan uji dua koneksi/proses MySQL nyata; pastikan perilaku isolation level, generated STORED + UNIQUE serta CHECK ditegakkan. Mengunci baris penugasan saja tidak cukup untuk insert pertama.

### 6.3 Hierarki silang

- **Constraint wajib kelompok:** tambahkan UNIQUE gabungan `rw(id, desa_kelurahan_kode)` dan `rt(id, rw_id)` (atau candidate key setara yang didukung MySQL terpilih). `kelompok_kegiatan` memakai composite FK (`rw_id`, `desa_kelurahan_kode`) → `rw(id, desa_kelurahan_kode)` dan (`rt_id`, `rw_id`) → `rt(id, rw_id)` dengan kebijakan RESTRICT/NO ACTION, tanpa cascade pemindahan/penghapusan histori.
- **Nullability tetap:** Desa NN, RW/RT nullable. CHECK wajib memastikan `rt_id IS NULL OR rw_id IS NOT NULL`, karena composite FK dengan komponen NULL tidak menjamin RT mewajibkan RW. Kombinasi Desa saja dan Desa+RW valid tetap diperbolehkan; Desa/RW/RT tidak cocok ditolak DB maupun service.
- F1-01/F1-03 memverifikasi candidate key, tipe/charset/collation FK induk-anak, urutan migration dan CHECK enforced pada MySQL nyata. Jika lingkungan tidak mendukung, laporkan konflik dan minta keputusan, jangan memakai fallback service-only tanpa keputusan tercatat. Validasi service tetap wajib untuk status aktif/kecamatan/pesan domain; constraint hierarki tidak menggantikannya.
- FK tunggal tidak membuktikan kesesuaian provinsi–desa domisili atau desa–RW–RT operasional; validasi backend tetap wajib. RT baru hanya layak bila RT dan RW induk aktif (§4.6).

## 7. Indeks yang disarankan

- `penugasan_plkb`: (`plkb_id`, `tanggal_berakhir`), (`desa_kelurahan_kode`, `tanggal_berakhir`).
- `penugasan_kader_wilayah`: (`kader_id`, `tanggal_berakhir`), (`jenis_penugasan`, `desa_kelurahan_kode`, `tanggal_berakhir`), (`jenis_penugasan`, `rw_id`, `tanggal_berakhir`).
- `keanggotaan_poktan`: (`kader_id`, `tanggal_berakhir`), (`kelompok_kegiatan_id`, `tanggal_berakhir`).
- `kelompok_kegiatan`: (`jenis_kelompok`, `status_aktif`, `desa_kelurahan_kode`).
- `audit_logs`: (`created_at`), (`user_id`, `created_at`), (`nama_entitas`, `id_entitas`).

Indeks ini membantu pencarian tetapi **tidak dengan sendirinya** menjamin larangan overlap periode. Implementasi constraint khusus harus dirancang dan diuji pada MySQL yang dipilih.

## 8. Catatan implementasi Laravel

- Impor data awal K-09 memakai Services yang sama tanpa tabel bisnis tambahan; audit memakai `user_id` NULL dan `actor_username_snapshot` = `system:import`.
- Penamaan tabel/model/migration mengikuti kamus data, termasuk `keanggotaan_poktan`; kolom wajib Kader mengikuti K-06 dan §4.9. Pilihan resmi PLKB/kode SIGA dan lokasi aktual tetap memerlukan verifikasi Balai.

- Urutan migration: referensi wilayah → RW → RT → PLKB/Kader/Kelompok → penugasan dan keanggotaan → users → audit_logs (sesuaikan ketergantungan aktual).
- Siapkan command/seeder impor referensi wilayah dengan pemeriksaan versi dan integritas sumber. Jangan hardcode data wilayah yang belum diverifikasi.
- Gunakan service/action Laravel untuk mengakhiri penugasan dan membuat pengganti dalam transaksi terkontrol.
- Validasi otorisasi Admin/Kader melalui middleware, policy, dan query scoping; Kader hanya dapat melihat riwayat miliknya sendiri.
- Gunakan `foreignId` untuk ID internal dan tipe string yang identik pada kedua sisi foreign key kode wilayah.
- Pastikan password sementara hanya ditampilkan/disalurkan secara aman dan tidak tersimpan di audit maupun log aplikasi.
- Pengaturan backup dan retensi log adalah persyaratan operasional, bukan alasan menambahkan tabel inti baru tanpa kebutuhan.

## 9. Kesesuaian dua panel dan batas dokumen

Skema bisnis tetap **14 tabel inti**. Kedua panel menggunakan tabel `users` yang sama dengan `role`, `status_aktif`, dan `kader_id` untuk kaitan identitas. Filament Resources tidak memerlukan duplikasi tabel tiap panel. Sebelum migrations final, cocokkan kebutuhan kolom autentikasi Laravel/Filament dan migration teknis tambahan terhadap paket terpasang. Jangan membuat `admin_users`/`kader_users` terpisah tanpa perubahan kebutuhan.

Kolom `users.role='kader'` dan `users.kader_id` tetap ada walau panel ditunda K-08; tidak memerlukan migrasi ulang. PRD menentukan kebutuhan bisnis, skema menentukan struktur/integritas; perubahan bisnis ditinjau dampaknya pada migration dan pengujian. Tidak ada tambahan tabel histori kredensial/metadata tanpa kebutuhan yang disepakati.

## 10. Checklist sebelum migration final

1. **Dataset dan FK:** Pemeriksaan sumber, versi, lisensi, struktur dan pemetaan kode dataset wilayah adalah prasyarat F1-01/F1-02. Catat versi dataset yang dipilih serta keputusan tipe, panjang, charset/collation FK induk dan anak sebelum migration inti difinalkan. F2 membangun dan menguji importer memakai hasil pemeriksaan ini, lalu mencatat tanggal impor aktual; belum ada dataset/versi/collation yang dinyatakan terverifikasi.
2. **Runtime DB:** verifikasi versi MySQL Laragon/produksi, tipe/panjang/charset/collation FK identik, generated STORED + UNIQUE, CHECK benar-benar enforced dan isolation level melalui dua koneksi nyata.
3. **Keunikan:** verifikasi NIK, NIP nullable-unique, username ternormalisasi 3–30, kode SIGA teks maksimal 100 serta kunci nomor RW/RT ternormalisasi sesuai §4/§6. Batas kode SIGA adalah teknis, bukan standar resmi.
4. **Hierarki:** implementasikan composite FK dan CHECK wajib §6.3; verifikasi enforcement pada MySQL F1-01/F1-03. Validasi service dan tes tetap wajib; ketidakcocokan lingkungan harus dilaporkan untuk keputusan, bukan fallback diam-diam.
5. **Domain:** verifikasi aturan wajib/opsional terhadap PRD K-02/K-03/K-06, interval inklusif/H-1/pembatalan, alasan dan audit atomik. Daftar resmi jabatan/status/pangkat/pendidikan dan format SIGA tetap perlu konfirmasi Balai.
6. **Konfigurasi:** kecamatan operasional pada F0-10 dan zona Balai K-10; jangan membuat data/identitas/status verifikasi lapangan palsu.
7. **Paket dan bukti:** cocokkan kolom/tabel teknis autentikasi dengan paket terpasang (§9), jalankan constraint/konkurensi sesuai testing.md dan simpan hasil nyata. Rancangan ini belum berupa migration yang dijalankan; dataset/FK dan tes belum terverifikasi.
