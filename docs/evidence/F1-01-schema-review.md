# F1-01 Schema Review and Migration Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task after the applicable decisions and human checkpoints. This document authorizes no critical implementation by itself.

**Goal:** Menetapkan peta 14 tabel, keputusan fisik FK, kandidat dataset dan verifikasi yang diperlukan sebelum migration inti.
**Architecture:** Empat tabel wilayah dipetakan dari dataset hierarkis; tabel domain InnoDB terpisah dari sumber SQL. Users scaffold disesuaikan melalui migration baru; constraint tidak menggantikan service, policy, locking atau audit.
**Tech Stack:** Laravel 13.39.0, Filament 5.11.1, Livewire 4.4.8, PHP 8.5.11, MySQL 8.0.30, PHPUnit 12.5.43.
**Spec:** docs/PRD.md, docs/schema_database.md, docs/architecture.md, docs/security.md, docs/testing.md dan AGENTS.md.

Tanggal pemeriksaan: 12 November 2026. Status: review/rancangan tersedia; F1-01 belum selesai. Pemilihan dataset dan pembuktian constraint fisik masih terbuka. Tidak mengubah PRD/skema, migration, model, akun atau database.

## Global constraints

- Tetap 14 tabel inti; hanya Admin/Kader; satu users, satu database, dua panel. Tidak menambah tabel histori/akun baru.
- Data sintetis saja. G0 belum terpenuhi. Hosting belum dipilih; F0-11 belum memiliki bukti pengiriman permintaan.
- Kecamatan operasional 63.01.05, seluruh 14 desa, WITA/Asia/Makassar sudah dikonfirmasi pengguna.
- Migration yang telah dijalankan bersama tidak diedit; tidak membaca atau mengonversi identitas akun lama tanpa otorisasi dan klasifikasi data.
- Implementasi kritis mensyaratkan checkpoint manusia atas rancangan/tes negatif/bukti red sebelum implementasi, lalu review hasil aktual sebelum Done. Dokumen ini bukan checkpoint atau bukti red.

## Pemeriksaan sumber yang benar-benar dilakukan

GitHub API publik mengembalikan default branch master dan HEAD **c2eff0881e3c75b8822f8c84ea9d23affc11aadb**, commit date 2026-11-10T01:08:25Z. Tiga file diambil dari SHA itu, hanya dalam memori; SQL tidak dijalankan atau dimasukkan repository.

| Berkas | Byte | SHA-256 |
|---|---:|---|
| README.md | 38092 | c79b340c7e67601d61a1b99f31b21518ee10a8e9072a577c819911ebc2d17de6 |
| LICENSE | 1071 | bd2e18e40a01567ce518c9b866041ad212838dd51df3596e0b97425b52e3fdcb |
| db/wilayah.sql | 2947579 | c4c3396d9380d4edee072af1d9dff83573b574d7cd00a6562cf82e200e954031 |

Sumber: [repository pada SHA](https://github.com/cahyadsn/wilayah/tree/c2eff0881e3c75b8822f8c84ea9d23affc11aadb), [SQL](https://raw.githubusercontent.com/cahyadsn/wilayah/c2eff0881e3c75b8822f8c84ea9d23affc11aadb/db/wilayah.sql), [LICENSE](https://raw.githubusercontent.com/cahyadsn/wilayah/c2eff0881e3c75b8822f8c84ea9d23affc11aadb/LICENSE).

LICENSE berjudul MIT License; pertahankan lisensi dan atribusi jika mendistribusikan salinan sumber. Ini pemeriksaan deklarasi lisensi repository, bukan klaim legalitas setiap sumber resmi yang dirujuk.

**Ketidaksesuaian metadata terkonfirmasi pada SHA yang sama:** README menyebut Kepmendagri 300.2.2-2430 Tahun 2025, header SQL menyebut 300.2.2-2138 Tahun 2025 dan last edit 2026-02-13. Tidak memilih nomor resmi diam-diam. Pilihan yang diajukan: gunakan SHA/checksum ini sebagai snapshot teknis prototipe dengan keterbatasan tercatat, atau tunggu sumber yang metadata versinya konsisten. Kesesuaian terhadap referensi resmi terbaru belum terbukti dalam kedua kasus.

Pemeriksaan transient Python exit 0 membaca tuple kode/nama SQL dengan escaped apostrophe ganda: 91.599 tuple, 0 kode duplikat, 0 format kode di luar pola hierarki, 0 induk hilang. Distribusi panjang: 2 digit = 38 provinsi; 5 karakter = 514 kabupaten/kota; 8 = 7.285 kecamatan; 13 = 83.762 desa/kelurahan. Nama terpanjang hasil ekstraksi 44 karakter. Ini inspeksi statis pola tuple, bukan parser SQL penuh atau bukti impor/akurasi geografis.

Kecamatan 63.01.05 dan seluruh 14 kode desa pada bukti F0-10 ditemukan. SQL sumber membuat wilayah(kode VARCHAR(13), nama VARCHAR(100)) ENGINE=MyISAM dan memiliki DROP TABLE. Jangan mengeksekusi dump terhadap database aplikasi: ambil data tervalidasi melalui importer F2 ke tabel aplikasi InnoDB.

## Pemetaan dan keputusan fisik yang diusulkan

| Sumber | Tabel tujuan | Induk dari kode |
|---|---|---|
| panjang 2 | provinsi | Tidak ada |
| panjang 5 | kabupaten_kota | Dua karakter pertama |
| panjang 8 | kecamatan | Lima karakter pertama |
| panjang 13 | desa_kelurahan | Delapan karakter pertama |

Kode disalin persis sebagai string, tidak dibuang titik/nolnya. Parent harus sudah ada; kode malformed, duplikat, parent hilang dan nama terlalu panjang ditolak sebelum commit impor. Referensi nasional tetap penuh untuk domisili Kader lintas kecamatan; filter 63.01.05 hanya untuk lokasi operasional. RW/RT domisili tetap teks, bukan FK RW/RT operasional.

- Pilihan rancangan FK wilayah: **VARCHAR(20), CHARACTER SET ascii, COLLATE ascii_bin**, identik pada PK dan seluruh FK kode, mengikuti panjang usulan skema; bukan mengganti skema menjadi 13. Input dibatasi kode hierarkis kanonik, tanpa whitespace. Nama tetap VARCHAR(150), utf8mb4/utf8mb4_unicode_ci.
- ID internal dan seluruh FK ID: BIGINT UNSIGNED; engine InnoDB. Kandidat collation ascii_bin, utf8mb4_unicode_ci, utf8mb4_bin benar-benar tersedia pada server lokal melalui information_schema.COLLATIONS.
- Semua relasi histori menggunakan penolakan delete/update induk, tidak cascade. Pada kolom yang dipakai CHECK/generated, uji kombinasi FK dan aksi referensial di MySQL 8.0.30 sebelum memilih sintaks final; bila perlu gunakan NO ACTION default yang setara penolakan InnoDB, bukan cascade atau menghilangkan CHECK.
- Kode SIGA: tetap VARCHAR(100) teks, unik; panjang ini batas teknis, bukan format resmi. Pertahankan nilai input resmi; format/case-equivalence belum boleh dikarang. Kandidat utf8mb4_bin harus diselaraskan dengan validator dan keputusan koreksi di F1-03.
- NIP: VARCHAR(30) nullable + UNIQUE nilai terisi; kosong/whitespace menjadi NULL. Tidak mengarang aturan digit/panjang resmi. NIK: CHAR(16) ASCII, unik per tabel identitas, tepat 16 digit; tidak menambah keunikan lintas PLKB/Kader tanpa kebutuhan.
- Username: VARCHAR(30) ASCII/ascii_bin, unik setelah trim/lowercase; CHECK kanonik ASCII a-z/0-9/titik/garis bawah/tanda hubung, panjang 3-30. Tolak uppercase/whitespace/non-ASCII pada raw DB alih-alih hanya mengandalkan collation; service menormalisasi sesuai FR-08. Password tidak dinormalisasi.
- Nomor RW/RT: pertahankan VARCHAR(10) tampilan. Kandidat kunci STORED pembanding menghapus nol depan sesudah trim yang disepakati, semua nol menjadi '0'; UNIQUE induk+kunci. Definisi trim PHP/SQL serta input whitespace wajib diuji agar tidak berbeda. Jangan menerapkan normalisasi ini pada domisili/kode wilayah/SIGA.

Pilihan di atas adalah keputusan rancangan untuk review; belum DDL atau constraint yang terbukti enforced. Charset sumber tidak diasumsikan sama dengan tujuan. Tidak mengubah default collation server atau config/database.php pada tugas review ini.

## Peta migration 14 tabel dan dependensi

Nama berikut label/deskripsi migration yang akan dibuat dengan Artisan; timestamp filename dihasilkan saat F1-02, bukan dikarang di sini. Urutan untuk checkout kosong tetap menjalankan tiga migration scaffold yang ada terlebih dahulu, kemudian migration baru berikut. Rollback berurutan terbalik; transformasi akun berisi data tidak dijanjikan reversible.

| Urutan | Label migration/tabel | PK/FK dan indeks wajib |
|---:|---|---|
| 1 | create_provinsi_table | kode PK; tanpa induk |
| 2 | create_kabupaten_kota_table | kode PK; provinsi_kode FK |
| 3 | create_kecamatan_table | kode PK; kabupaten_kota_kode FK |
| 4 | create_desa_kelurahan_table | kode PK; kecamatan_kode FK |
| 5 | create_rw_table | id PK; desa FK; UNIQUE desa+nomor pembanding; UNIQUE(id,desa_kelurahan_kode) untuk composite FK |
| 6 | create_rt_table | id PK; rw_id FK; UNIQUE rw+nomor pembanding; UNIQUE(id,rw_id) untuk composite FK |
| 7 | create_plkb_table | id PK; nik UQ; nip nullable UQ |
| 8 | create_kader_table | id PK; nik UQ; empat FK domisili ke referensi; hierarki konsisten divalidasi backend |
| 9 | create_kelompok_kegiatan_table | id PK; kode_kelompok UQ; desa FK; composite FK (rw_id,desa_kode) dan (rt_id,rw_id); indeks jenis/status/desa |
| 10 | create_penugasan_plkb_table | id PK; PLKB+desa FK; UNIQUE generated pasangan aktif; indeks penugasan sesuai skema §7 |
| 11 | create_penugasan_kader_wilayah_table | id PK; Kader/desa/RW FK; lokasi eksklusif; UNIQUE generated Kader/target aktif; indeks riwayat |
| 12 | create_keanggotaan_poktan_table | id PK; Kader+kelompok FK; UNIQUE generated Kader aktif; indeks riwayat |
| 13 | align_users_with_balai_accounts | ALTER users scaffold, bukan CREATE users kedua: kader_id FK/UQ, username UQ, role/status/wajib_ganti_password dan CHECK kaitan role |
| 14 | create_audit_logs_table | id PK; user_id nullable FK; JSON redacted, snapshot aktor; created_at dan indeks user/waktu serta entitas |

Pada baris kelompok, desa_kode adalah singkatan penjelasan untuk kolom **desa_kelurahan_kode**, bukan nama kolom baru. Simpan nama kolom persis kamus data. FK indeks anak harus berawalan kolom dalam urutan yang sama; hindari indeks tunggal duplikat jika indeks gabungan sudah memenuhi.

Tabel teknis scaffold sessions/cache/cache_locks/jobs/job_batches/failed_jobs/migrations tidak menambah hitungan 14. password_reset_tokens sudah ada tetapi tidak mengaktifkan reset email; evaluasi penghapusan terpisah hanya bila tidak dibutuhkan paket. Tidak menambah tabel MFA atau session-version sebelum rancangan keamanan terkait memerlukannya dan direview.

## Users scaffold dan kompatibilitas paket

Boost database-schema summary mengonfirmasi sembilan tabel scaffold, tanpa domain. users memiliki name/email/email_verified_at/password/remember_token/timestamps. Tidak membaca record akun, session, cache atau job payload. Status isi data lokal tidak diasumsikan kosong.

Installed FilamentManager::getUserName memakai kontrak HasName jika tersedia, lalu fallback atribut name. Rancangan mempertahankan name sebagai kolom kompatibilitas scaffold; tidak menambah identitas bisnis baru. Email dibuat nullable pada migration penyesuaian bila masih dipertahankan, tidak untuk login/reset. remember_token yang sudah ada dapat dipertahankan sebagai kolom teknis sampai kebutuhan kompatibilitas diputuskan; F1-08 tetap wajib membuktikan tidak diterbitkan/dipulihkan. Tidak mengubah User model/auth pada F1-01.

Migration users tidak membuat username/password/role dari email atau identitas lama secara otomatis. F1-02 harus menolak transformasi data yang belum diklasifikasi; jalur lokal sintetis boleh migrate:fresh hanya pada DB testing terpisah yang diverifikasi. Migrasi dataset akun lama memerlukan rencana dan otorisasi terpisah. Akun baru baru dibuat lewat prosedur aman F1-06, setelah checkpoint.

## Constraint yang dirancang dan batasnya

- Tiga tabel periode memakai DATE, akhir >= mulai, alasan non-kosong saat akhir/batal. Status aktif hanya akhir NULL dan batal NULL. Generated STORED harus memakai kondisi itu, tanpa NOW/CURRENT_DATE.
- Wilayah: generated nullable kader_aktif_key = kader_id ketika aktif; target PPKBD nullable desa dan target Sub nullable RW memiliki UNIQUE terpisah. Ini menghindari penggabungan tipe string/angka pada satu target key. Tetap satu Kader aktif dan satu petugas aktif per target.
- PLKB: pasangan generated nullable plkb_aktif_key/desa_aktif_key berindeks UNIQUE bersama; kedua nilai NULL untuk baris nonaktif/batal. Banyak PLKB pada satu desa tetap boleh.
- Poktan: generated nullable kader_aktif_key berindeks UNIQUE, independen dari penugasan wilayah.
- Kelompok: composite FK ke rw(id,desa_kelurahan_kode), rt(id,rw_id); CHECK rt_id IS NULL OR rw_id IS NOT NULL. Desa saja/desa+RW tetap sah; NULL FK tidak boleh dianggap membuktikan seluruh hierarki.
- Users: role NN dua nilai + CHECK Admin/kader_id NULL atau Kader/kader_id non-NULL; FK dan UNIQUE tetap wajib saat flag mati.
- CHECK yang nilainya UNKNOWN akibat NULL dapat lolos: alasan bersyarat harus memeriksa IS NOT NULL dan panjang sesudah trim secara eksplisit. NN/enum/keunikan bukan pengganti ekspresi tersebut; uji INSERT dan UPDATE dengan NULL, string kosong dan whitespace.
- Audit tetap memerlukan runtime INSERT/SELECT tanpa mutasi/DDL atau trigger setara, akun migration terpisah, HMAC terpisah dari APP_KEY, redaksi sebelum INSERT dan transaksi atomik. Membuat tabel JSON/FK saja tidak memenuhi FR-10; mekanisme keamanan ini menunggu tes negatif dan review manusia F1-10/hosting.
- Overlap historis, kelayakan status/kecamatan, parent RW/RT terpakai, pencabutan sesi dan audit atomik tidak diselesaikan oleh generated UNIQUE/FK. Tetap service/locking/policy dan tes F1/domain.
- Batas tanggal hari ini tidak dimasukkan ke CHECK nondeterministik. Gunakan helper BalaiDate pada service untuk DATE; timestamp teknis harus mempunyai kebijakan tulis/baca zona eksplisit. APP_TIMEZONE WITA sendiri tidak membuktikan konsistensi penyimpanan timestamp MySQL. Uji round-trip UTC/WITA sebelum model timestamp/audit dipakai.

Referensi teknis: [MySQL FK](https://dev.mysql.com/doc/refman/8.0/en/create-table-foreign-keys.html), [MySQL CHECK](https://dev.mysql.com/doc/refman/8.0/en/create-table-check-constraints.html), dokumentasi Laravel 13 migrations melalui Boost. MySQL mensyaratkan kesesuaian tipe ID serta charset/collation string FK; CHECK membatasi ekspresi nondeterministik dan interaksi aksi referensial. Ini alasan menguji DDL aktual, bukan mengklaim dukungan dari versi saja.

## Review focus dan rencana tes negatif

| Risiko | Tes yang harus ada sebelum implementasi terkait | Expected result |
|---|---|---|
| Metadata dataset berbeda | WilayahDatasetTest: checksum/commit tidak cocok, format/parent invalid | Impor ditolak sebelum penulisan; dataset tidak diganti diam-diam |
| NULL composite FK melewati hierarki | KelompokHierarchyConstraintTest: RT tanpa RW, RW desa lain, RT RW lain; raw INSERT dan UPDATE | Constraint menolak; kombinasi opsional sah diterima (T-62) |
| Generated UNIQUE tidak mengecualikan batal | AssignmentActiveConstraintTest: dua aktif, ended/batal berulang; tiap jenis relasi | Duplikat aktif ditolak; histori/batal tidak memblokir pengganti |
| Canonical key berbeda antara DB/service | IdentifierConstraintTest: RW 1/01/001, username kapital/whitespace/non-ASCII, NIP kosong/NULL | Kunci bisnis konsisten; invalid ditolak tanpa truncation |
| Timestamp/DATE bergeser lintas zona | DatePersistenceTest: DATE tetap, timestamp round-trip UTC/WITA dan tengah malam | DATE tak bergeser; tampilan waktu sesuai Balai |

Tes tambahan wajib: ForeignKeyConstraintTest menolak hapus induk bersejarah dan parent hilang; UserRoleConstraintTest menolak Admin berkader/Kader tanpa kader/dua akun satu Kader serta menerima banyak Admin NULL (T-63); nullable NIP banyak NULL sah dan nilai terisi duplikat ditolak; NIK invalid ditolak; akhir sebelum mulai/alasan kosong ditolak. Bukti raw UPDATE sama pentingnya dengan INSERT. Keamanan request/IDOR/Livewire dan audit diuji pada tugas masing-masing, bukan diklaim tercakup tes DB.

## Langkah eksekusi berikutnya (belum dijalankan)

- [ ] Putuskan snapshot dataset dengan rujukan versi yang jujur; catat keputusan di CHANGELOG. Jangan finalkan importer/migration dari master yang bergerak.
- [ ] Siapkan tes negatif constraint MySQL dalam tests/Feature/ForeignKeyConstraintTest.php, KelompokHierarchyConstraintTest.php, AssignmentActiveConstraintTest.php, IdentifierConstraintTest.php dan UserRoleConstraintTest.php memakai Artisan --phpunit; fixture sintetis dan DB testing terpisah. Simpan kegagalan yang benar-benar berasal dari perilaku belum diimplementasikan.
- [ ] Untuk bagian kritis, lengkapi review manusia rancangan/tes/red sesuai AGENTS.md sebelum implementasi; jangan menganggap persetujuan snapshot dataset sebagai checkpoint keamanan.
- [ ] Uji kompatibilitas DDL minimal composite FK/CHECK/generated di MySQL testing 8.0.30; catat SHOW CREATE TABLE, constraint enforcement dan versi/isolation. Sintaks final/restriksi referensial ditentukan dari hasil, tanpa fallback service-only. Tidak memakai SQLite.
- [ ] F1-02: buat migration dengan label berurutan di atas dan model/factory berguna sesuai kamus data, tanpa resource/UI atau akun. Jangan mengedit tiga migration scaffold. Jalankan migrasi baru hanya setelah prasyarat terpenuhi.
- [ ] F1-03: lengkapi constraint/validator bersama dan jalankan tes negatif yang disiapkan, lalu concurrency dua koneksi/proses pada tugas locking. Unique aktif bukan bukti bebas overlap.
- [ ] Verifikasi aktual: php artisan test --compact dengan file tes terarah, Pint --dirty --format agent setelah PHP berubah; suite penuh dan CI sebelum menyatakan hasil akhir. Catat output aktual, bukan angka expected sebagai PASS.

## Bukti runtime dan status checkpoint

Boost read-only SELECT metadata: MySQL 8.0.30, isolation REPEATABLE-READ, charset server utf8mb4, collation server utf8mb4_0900_ai_ci, STRICT_TRANS_TABLES aktif. Tidak mengganti nilai server/DB atau menjalankan DDL/DML. Collation server ini berbeda dari pilihan per-kolom kode dan tidak otomatis mengesahkan FK.

Pengambilan sumber awal di sandbox gagal WinError 10013; diulang melalui akses jaringan yang disetujui, berhasil exit 0. Parser transient hanya membaca referensi publik; bukan importer aplikasi. Tidak ada tests aplikasi/PHPUnit, migration, constraint enforcement, atau concurrency yang dijalankan pada tugas review ini. Tidak diperlukan Pint karena tidak mengubah PHP.

| Checkpoint | Reviewer/tanggal/revisi/hasil/rujukan |
|---|---|
| Pemilihan snapshot dataset | Belum diputuskan |
| Review manusia area kritis sebelum implementasi | Belum tersedia; bukan ditutup oleh review AI |
| Bukti negatif constraint MySQL dan perbaikan | Belum dijalankan |
| Review manusia kode/tes/hasil sebelum Done area kritis | Belum tersedia |

F1-01 tetap terbuka sampai keputusan dataset/FK final dan bukti kompatibilitas yang relevan lengkap. F1-02 belum dimulai.
