# F1-02 - Sisa struktur domain dan checkpoint manusia

Tanggal: 12 November 2026. Branch: fase/F1-02-core-schema.
Status: delapan tabel independen selesai secara lokal; users/audit menunggu checkpoint pra-implementasi. F1-02 keseluruhan belum selesai dan checkbox tetap terbuka.

## Hasil pekerjaan independen

Delapan migration baru berikut melengkapi empat tabel referensi sebelumnya:
- 2026_11_12_160008_create_rw_table.php
- 2026_11_12_160016_create_rt_table.php
- 2026_11_12_160020_create_plkb_table.php
- 2026_11_12_160023_create_kader_table.php
- 2026_11_12_160025_create_kelompok_kegiatan_table.php
- 2026_11_12_160028_create_penugasan_plkb_table.php
- 2026_11_12_160030_create_penugasan_kader_wilayah_table.php
- 2026_11_12_160032_create_keanggotaan_poktan_table.php

Model dan factory sesuai nama tabel tersedia; relasi ke referensi dan inversenya ditambahkan. Kode FK tetap VARCHAR(20)/ascii_bin, ID BIGINT UNSIGNED, InnoDB. Kolom/nullability mengikuti kamus data. DATE memakai immutable_date:Y-m-d untuk menjaga bentuk tanggal saat serialisasi. Timestamp teknis/penyimpanan audit tetap harus diverifikasi pada implementasi terkait, bukan dianggap selesai dari cast ini.

RW/RT memiliki generated nomor_key untuk keunikan 1/01/001 setelah trim spasi biasa dan penghapusan nol depan; nomor tampilan dipertahankan. Kunci kelompok memakai candidate key RW/Desa dan RT/RW, composite FK dan CHECK RT membutuhkan RW. Tiga tabel histori memiliki generated UNIQUE aktif, tanggal akhir >= mulai dan alasan wajib untuk berakhir/batal. Generated aktif mengecualikan akhir non-NULL maupun pembatalan. Wilayah memisahkan target UNIQUE PPKBD Desa/Sub PPKBD RW dan CHECK lokasi eksklusif. Banyak PLKB pada Desa yang sama dan satu PLKB pada banyak Desa tetap diperbolehkan.

Belum ada service/validator domain, locking, overlap historis, otorisasi, UI/endpoint atau impor. Aturan kecamatan operasional, hierarki domisili lintas-field, immutability induk RW/RT terpakai, normalisasi whitespace umum, tanggal maksimal hari ini dan redaksi/audit tetap tugas terkait. Tidak mengklaim seluruh F1-03 atau keamanan domain selesai hanya dari schema ini.

Factory menggunakan nama/nomor/identitas sintetis: NIK berawalan 000000, teks identitas bertanda Sintetis, kode kelompok SINTETIS-*. Itu bukan kode SIGA/enum resmi. DomainSintetisSeeder merupakan fixture graph lokal/testing, tidak dipanggil DatabaseSeeder, tidak membuat akun dan tidak boleh dipakai untuk operasi/impor produksi. Tidak mengimpor snapshot nasional atau memakai data pribadi.

## Bukti pengujian aktual

Artisan make:model --factory, make:migration, make:test --phpunit dan make:seeder dijalankan dengan --no-interaction. Tiga migration scaffold serta empat migration referensi yang sudah dipublikasikan tidak diedit. Migration baru hanya dijalankan pada database testing sintetis melalui LazilyRefreshDatabase dengan guard environment, driver, nama database aktual dan MySQL non-MariaDB sebelum migrate:fresh.

| Tahap / perintah | Hasil aktual |
|---|---|
| php artisan test --compact tests/Feature/CoreDomainSchemaTest.php sebelum implementasi | exit 1, 40 failed/160 assertions, 12.88s; stub belum memiliki pemetaan tabel/field/relasi |
| Perintah sama setelah implementasi awal | exit 1, 40 failed/160 assertions, 209.00s; migration kelompok gagal MySQL 1059 karena nama indeks otomatis terlalu panjang |
| php artisan test --compact --stop-on-failure tests/Feature/CoreDomainSchemaTest.php setelah nama indeks diperbaiki | exit 0, 40 passed/253 assertions, 20.05s |
| Sesudah penambahan cakupan review awal, perintah terarah sama | exit 0, 47 passed/298 assertions, 21.41s |
| Sesudah enam kombinasi lokasi dan fixture seeder lengkap, perintah terarah sama | exit 0, 51 passed/323 assertions, 19.26s |
| php vendor/laravel/pint/builds/pint --dirty --format agent | exit 0; imports/format diperbaiki |
| php artisan test --compact setelah Pint | exit 1, **98 passed, 6 failed (618 assertions)**, 33.34s |
| git diff --check | exit 0 |

Hanya enam tes CoreSchemaCheckpointTest yang gagal pada suite terakhir. Empat kasus menolak kaitan role–Kader invalid belum memiliki constraint pada probe, dua kasus menolak mutasi instance AuditLog belum memiliki implementasi. Kegagalan ini dipertahankan untuk checkpoint; tidak di-skip atau dihapus agar suite terlihat hijau. Detail bukti red dan expected result: [rancangan r1](F1-02-core-checkpoint.md).

MySQL 1059 diperiksa melalui metadata statement history pada db_sikad_balai_testing, tanpa mengambil record pribadi. Nama indeks otomatis kelompok melebihi batas identifier; indeks gabungan baru diberi nama eksplisit pendek. Percobaan menghentikan proses tes tidak menemukan proses yang cocok karena run telah selesai; bukan penghentian proses aplikasi lain. Pengujian ulang dilakukan sesudah run sebelumnya berakhir. Tidak mengubah kolom/pengaman untuk mengatasi error.

## Review AI

Review read-only menemukan dua celah penting tes: kode induk '99' dapat terbuat oleh factory acak, dan target UNIQUE/lokasi Wilayah belum diuji secara khusus. Keduanya ditutup: fixture FK kini menggunakan hierarki tetap 00/00.00/00.00.00/00.00.00.0001 dan recycle agar 99... pasti tidak ada; kasus beda-Kader/satu target dan enam kombinasi lokasi invalid serta Sub PPKBD valid ditambahkan. Reviewer mengonfirmasi penyelesaian kedua temuan dan tidak menemukan defect baru dalam tambahan. Review ini bukan review manusia untuk users/audit.

## Keputusan dan bagian yang menunggu

Ruling: permintaan pengguna menuntaskan F1-02 mengizinkan menyelesaikan seluruh cakupan tugas, tetapi tidak membatalkan checkpoint keamanan AGENTS.md. Karena belum ada persetujuan pra-implementasi r1, penyesuaian users dan proteksi audit instance belum dikerjakan. AuditLog hanya stub Artisan untuk menghasilkan bukti red pada fixture probe; tidak ada tabel audit_logs aplikasi atau akun baru yang dibuat.

Progres struktur: 12 tabel domain siap; users scaffold masih perlu disesuaikan, audit_logs belum dimigrasikan. Dokumen [checkpoint r1](F1-02-core-checkpoint.md) memuat rancangan, enam hasil red dan expected result. Review kode/tes/hasil aktual kedua tetap diperlukan sesudah implementasi kritis sebelum F1-02 dicentang. Tidak menganggap persetujuan snapshot wilayah atau permintaan umum 'selesaikan F1-02' sebagai kedua review tersebut.

Tidak ada merge main atau deployment. Hasil suite saat ini belum lulus dan tidak dinyatakan PASS. Menunggu jawaban checkpoint manusia, bukan memilih untuk memotong cakupan lagi.
