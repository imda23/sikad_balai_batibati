# F1-03 - Hasil aktual untuk checkpoint akhir manusia

Tanggal: 12 November 2026. Branch: fase/F1-03-constraints-validation.
Status: checkpoint akhir disetujui pengguna pada 13 November 2026; F1-03 selesai dan checkbox dicentang.

## Dasar dan persetujuan

Pengguna percakapan proyek menyatakan "Ya saya setujui rancangan r1" atas [rancangan dan bukti red](F1-03-identifier-checkpoint.md). Ini persetujuan sebelum implementasi; persetujuan akhir terpisah dicatat pada checkpoint di bawah. Tidak mengubah PRD, schema_database, dependency atau gerbang G0.

## Kode dan perilaku yang direview

- Migration baru 2026_11_12_204307_add_identifier_checks_to_core_tables.php menambahkan lima CHECK: NIK Kader/PLKB tepat 16 digit ASCII, NIP NULL atau nonblank, kode SIGA nonblank dan username normal 3-30 karakter ASCII a-z/0-9/./_/-. Mempertahankan UNIQUE/FK, composite FK, CHECK role-Kader dan generated UNIQUE aktif F1-02. Sebelum DDL memeriksa pelanggaran pada seluruh tabel tanpa menampilkan isi record; tidak memperbaiki data lama diam-diam. down hanya melepaskan CHECK tambahan.
- Username::normalize memakai trim whitespace tepi (termasuk Unicode whitespace) dan lowercase ASCII, tanpa transliterasi/pemotongan atau penghapusan karakter internal. Username::validated dan rules dipakai bersama validator/model. User mutator memvalidasi sebelum SQL, termasuk pada updateQuietly; password tidak dinormalisasi.
- CoreIdentifierValidator::user/plkb/kader/group memvalidasi identifier, keunikan, pasangan role-Kader dan keberadaan/hierarki FK terkait. Update mengecualikan hanya model tersimpan yang diberikan pemanggil tepercaya; ID dari payload tidak dipakai untuk ignore. Ini validator, bukan mekanisme otorisasi.
- Update parsial menggabungkan keadaan record lama untuk validasi silang tetapi mengembalikan hanya field input tervalidasi; field yang tidak dikirim tidak dihapus. NIP dan FK opsional kosong/whitespace menjadi NULL; string 0 tetap nilai terisi. Plkb mutator memakai normalisasi NIP yang sama. Nilai NIP/SIGA terisi dipertahankan sebagai teks, tanpa enum/format resmi buatan.
- Parent kode bertipe tidak valid ditolak sebagai kesalahan validasi, tanpa dipakai sebagai binding array pada query. Domisili Kader diperiksa hierarkinya tanpa dibatasi ke kecamatan Balai.

## Verifikasi yang benar-benar dijalankan

| Perintah/tahap | Hasil aktual |
|---|---|
| php artisan test --compact tests/Feature/CoreIdentifierConstraintTest.php, sebelum implementasi | 20 failed, 4 passed/98 assertions, exit 1; bukti sebelum checkpoint r1 |
| Kedua file tes setelah diperluas, sebelum isi helper/constraint | 62 failed, 4 passed/155 assertions, exit 2; helper belum berperilaku dan DB masih menerima nilai invalid |
| CoreIdentifierValidationTest --filter=test_model_rejects_invalid_username_before_sql sebelum mutator | 12 failed/12 assertions, exit 1 |
| CoreIdentifierConstraintTest + CoreIdentifierValidationTest setelah implementasi awal | 78 passed/285 assertions, exit 0, 32.16s |
| Tes tambahan optional_foreign_keys/malformed_parent/siga_duplicate | red 1 failed, 2 passed/17 assertions; setelah perbaikan 3 passed/18 assertions, exit 0, 16.02s |
| php vendor/laravel/pint/builds/pint --dirty --format agent | exit 0; format CoreIdentifierValidator diperbaiki |
| php artisan test --compact setelah formatter terakhir | **213 passed (1146 assertions)**, exit 0, 97.36s |

Perintah tes disalurkan ke Select-Object -Last untuk membatasi keluaran terminal, dengan exit $LASTEXITCODE untuk mempertahankan status runner. Seluruh suite mencakup regresi CoreDomainSchemaTest, UserAuditSchemaTest dan WilayahReferenceTest dari F1-02. Assertions mencakup guard/setup, bukan jumlah aturan bisnis.

Tes memakai MySQL Laragon 8.0.30 pada db_sikad_balai_testing, dengan guard sebelum reset dan fixture sintetis. Read-only SELECT mengonfirmasi perilaku regexp: uppercase invalid=1, punctuation invalid=0, whitespace nonblank=0 setelah konversi charset eksplisit. Percobaan awal SELECT dengan CHAR(9) biner ditolak error 3995; diperbaiki dengan CONVERT(... USING utf8mb4), bukan fallback menghilangkan CHECK. Migration aktual dan penolakan raw INSERT/UPDATE kemudian terbukti melalui tes.

Tidak menjalankan migration di development/staging/produksi. Tidak ada akun operasional, data pribadi nyata, impor atau deployment.

## Review dan temuan

Review AI read-only terpisah tidak menemukan Critical/Important. Temuan sendiri whitespace FK opsional direproduksi red lalu diperbaiki green sebelum suite penuh. Tidak ada penyimpangan material dari rancangan r1.

Minor yang dicatat untuk tindak lanjut (bukan bug perilaku yang ditemukan):

- Tambahan tes penolakan konteks update model yang belum tersimpan; guard InvalidArgumentException sudah ada tetapi cabang ini belum diuji khusus.
- Tambahan variasi Unicode whitespace/kontrol/digit non-ASCII pada raw SQL. Backend memiliki cakupan non-ASCII; provider SQL saat ini memusatkan ASCII dan batas panjang. Jangan menyatakan semua kombinasi encoding telah diuji.

## Batas hasil

Validator ini adalah fondasi yang harus dipakai service/aksi domain berikutnya. Belum ada endpoint/Resource baru untuk memprovisikan atau mengoreksi akun/identifier. Login dua panel, limiter identitas, provisioning, policy/IDOR, audit koreksi, penguncian dan overlap historis tetap tugas terkait, dengan checkpoint sendiri. Hasil ini tidak menutup seluruh T-54/T-63 end-to-end atau uji konkurensi dua proses. Bulk/raw tidak memperoleh normalisasi helper: bentuk username nonkanonis ditolak DB; pemanggil aplikasi harus memakai validator sebelum menulis. Tidak ada klaim keamanan produksi.

## Checkpoint akhir manusia

| Reviewer | Tanggal/revisi | Hasil | Bukti |
|---|---|---|---|
| Pengguna percakapan proyek | 13 November 2026 / implementasi cd3764e | Disetujui: "saya setujui F1-03" | Percakapan proyek; kode, tes, output, temuan dan CI pada dokumen ini |

Persetujuan pengguna "saya setujui F1-03" melengkapi checkpoint rancangan r1 dan checkpoint akhir kode/tes/hasil aktual menurut AGENTS.md. F1-03 ditandai selesai pada 13 November 2026. Dua tambahan cakupan tes Minor tetap tercatat untuk tindak lanjut. Persetujuan ini terbatas pada F1-03, bukan penutupan tugas keamanan berikutnya atau gerbang G0.

## Bukti CI

Implementasi commit cd3764ed142ce93d1e9ea461b5a6f068d081ae8f berhasil di-push. [GitHub Actions run 43222322667](https://github.com/imda23/sikad_balai_batibati/actions/runs/43222322667) completed/success, diverifikasi melalui API terautentikasi: PHPUnit and assets, PHP formatting, dan Composer audit seluruhnya success. Tidak melakukan merge main atau deployment. Pembaruan bukti CI sesudah commit implementasi hanya dokumentasi; tidak mengubah kode atau menjalankan ulang suite lokal.
