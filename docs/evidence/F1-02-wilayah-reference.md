# F1-02 - Kelompok pertama: referensi wilayah

Tanggal: 12 November 2026. Branch: fase/F1-02-wilayah-reference.
Status: kelompok empat tabel referensi selesai; **F1-02 keseluruhan tetap parsial**.

## Scope dan acceptance criteria

Mengimplementasikan provinsi, kabupaten_kota, kecamatan, desa_kelurahan sesuai kamus data §4.1–4.4 dan keputusan F1-01. Tidak mengubah tiga migration scaffold, User, autentikasi, dependency atau PRD/skema. Tidak mengimplementasikan FK/constraint akun, policy, locking atau audit. Tidak ada endpoint/UI baru, sehingga pengujian otorisasi/IDOR tetap tugas fitur terkait.

Empat migration baru, berurutan induk ke anak:
- 2026_11_12_152803_create_provinsi_table.php
- 2026_11_12_152805_create_kabupaten_kota_table.php
- 2026_11_12_152811_create_kecamatan_table.php
- 2026_11_12_152815_create_desa_kelurahan_table.php

PK dan FK kode VARCHAR(20), ascii/ascii_bin; nama VARCHAR(150), utf8mb4_unicode_ci; engine InnoDB. Tidak menambah timestamp pada referensi. FK tidak cascade: default NO ACTION/RESTRICT MySQL menolak parent hilang maupun perubahan/penghapusan induk terpakai. down menghapus tabel masing-masing; urutan rollback migration terbalik menjaga dependensi. Rollback berisi data tetap destruktif dan belum diklaim teruji pada target hosting.

Model Provinsi/KabupatenKota/Kecamatan/DesaKelurahan memakai atribut Table Laravel 13 untuk nama tabel singular, key kode, keyType string, incrementing false dan timestamps false. Fillable mengikuti konvensi User terpasang. Relasi belongsTo/hasMany memakai key eksplisit dan return type konkret. Tidak ada global scope kecamatan operasional; referensi nasional diperlukan untuk domisili Kader lintas kecamatan.

Factory membuat kode/nama sintetis dan induk yang sesuai; kode tersebut bukan daftar kode resmi atau hasil impor. WilayahSintetisSeeder hanya membuat satu rantai factory dan menolak environment selain local/testing. Seeder tidak ditambahkan ke DatabaseSeeder, tidak membuat akun, dan bukan importer F2. Pemanggilan berulang dapat membuat rantai sintetis tambahan; tidak diklaim sebagai impor idempoten.

## Isolasi dan pelaksanaan migration

WilayahReferenceTest menggunakan LazilyRefreshDatabase. Hook beforeRefreshingDatabase memeriksa environment testing, driver MySQL, nama DB aktual tepat db_sikad_balai_testing, dan versi bukan MariaDB **sebelum** trait menjalankan migrate:fresh. Hook diverifikasi terhadap RefreshDatabase/LazilyRefreshDatabase versi terpasang. Reset mencakup migration scaffold dan empat migration baru pada database testing sintetis; database development bukan target.

Fixture dibuat per tes melalui factory; tidak memakai data pribadi, query record development, seeder default atau dataset nasional. Transaksi test di-rollback setelah kasus; migration testing tetap ada setelah run. Snapshot wilayah nasional c2eff088 yang disetujui belum diimpor. Tidak menjalankan migration pada staging/produksi.

## Perintah dan hasil aktual

Generator Artisan dijalankan dengan --no-interaction: make:test --phpunit WilayahReferenceTest; empat make:model --factory; make:seeder WilayahSintetisSeeder; empat make:migration sesuai label di atas. Perintah versi/parameter diperiksa melalui make:model --help dan API framework terpasang/Boost.

1. php artisan test --compact tests/Feature/WilayahReferenceTest.php sebelum implementasi: exit 1, **15 failed (61 assertions)**, 26.40s. Scaffold belum memetakan nama tabel singular/kode, belum memiliki kolom/FK dan relasi, serta seeder belum menolak produksi. Pesan mencakup table provinsis tidak ada, kolom kode belum tersedia, metadata kode berjumlah nol, dan exception seeder belum dilempar. Ini kegagalan fondasi belum diimplementasikan, bukan bukti negatif FK yang sudah lengkap.
2. Setelah implementasi, perintah sama: exit 0, **15 passed (117 assertions)**, 15.30s.
3. Pint --dirty --format agent exit 0, memperbaiki ordered_imports factory Kecamatan dan line_ending test. Suite php artisan test --compact: exit 0, **42 passed (220 assertions)**, 20.45s.
4. Sesudah tambahan cakupan review, tes terarah yang sama: exit 0, **20 passed (168 assertions)**, 9.75s.
5. php vendor/laravel/pint/builds/pint --dirty --format agent: exit 0, passed.
6. php artisan test --compact setelah formatter terakhir: exit 0, **47 passed (271 assertions)**, 17.43s.
7. git diff --check: exit 0.

Assertion mencakup guard database per kasus yang mengakses DB; jumlah assertion bukan jumlah aturan domain.

## Cakupan negatif dan metadata

- String key dengan nol/titik bertahan saat simpan/baca, relasi berfungsi dua arah pada empat tingkat.
- Dua kecamatan sintetis di luar kecamatan operasional tetap dapat dibaca; model tidak memfilter nasional secara implisit.
- INSERT dan UPDATE FK ke induk hilang ditolak MySQL 1452 pada tiga tingkat; nilai lama tetap setelah UPDATE ditolak.
- DELETE dan UPDATE kode induk terpakai ditolak 1451 pada tiga tingkat, relasi anak tetap utuh; kode duplikat ditolak 1062.
- Tujuh kolom kode (empat PK/tiga FK) diuji metadata VARCHAR(20)/ascii/ascii_bin. Empat nama diuji VARCHAR(150)/utf8mb4_unicode_ci; empat tabel InnoDB.
- Seeder sintetis berhasil pada testing dan ditolak melalui LogicException pada production.

## Review dan batas hasil

Review AI read-only melalui skill requesting-code-review tidak menemukan defect implementasi Critical/Important. Dua temuan minor cakupan (UPDATE kode induk serta metadata nama/engine) ditutup dengan tes tambahan; reviewer memeriksa tambahan dan tidak menemukan temuan tersisa. Reviewer tidak menjalankan tes atau mengubah berkas. Ini bukan checkpoint manusia keamanan.

F1-02 tetap belum dicentang: RW/RT, identitas PLKB/Kader, kelompok, tiga tabel penugasan/keanggotaan, penyesuaian users dan audit belum dibuat pada kelompok ini. Validasi kanonik kode/import, pembatasan operasional, UI read-only/otorisasi, constraint domain, concurrency, timestamp audit dan pengamanan akun tetap menunggu tugas terkait. Hosting, bukti permintaan F0-11 dan G0 tetap terbuka.

## CI setelah push kelompok referensi

Commit 34bc0db3edb10941d5752e863e2a981c8406cc06 berhasil di-push. [Run 43177112770](https://github.com/imda23/sikad_balai_batibati/actions/runs/43177112770) completed/success melalui API terautentikasi: PHP formatting (131043937184), PHPUnit and assets (131043937382), Composer audit (131043937461) seluruhnya success. Pembacaan status sempat timeout helper kredensial 25 detik; pengulangan dengan batas 45 detik berhasil, tanpa mengganti atau mencetak kredensial. Repository private terkonfirmasi; tidak ada merge main.
