# F1-03 - Rancangan dan checkpoint constraint/validasi identitas

Tanggal: 12 November 2026. Revisi rancangan: r1. Branch: fase/F1-03-constraints-validation.
Status: rancangan r1 disetujui pada 12 November 2026; checkpoint akhir disetujui pengguna pada 13 November 2026 melalui jawaban "saya setujui F1-03". [Hasil aktual](F1-03-final-review.md) diterima dan F1-03 selesai.

## Tujuan dan acceptance criteria

Rujukan: PRD FR-02/FR-05/FR-06/FR-08 dan aturan input kosong; schema_database bagian 4.7/4.9/4.11/4.13 serta bagian 6; testing T-54/T-63 dan pengujian constraint domain. Tidak mengubah PRD atau kamus skema.

- NIK Kader/PLKB berupa string tepat 16 digit ASCII, mempertahankan nol depan dan UNIQUE per tabel. Tidak menambah pemeriksaan Dukcapil atau keunikan lintas tabel yang tidak diminta.
- Username dinormalisasi oleh satu helper: trim whitespace tepi lalu huruf kecil; panjang 3-30, hanya ASCII a-z/0-9/./_/- tanpa transliterasi, penghapusan karakter internal atau pemotongan. Tanda baca boleh di posisi mana pun. Password tidak disentuh.
- Backend memakai nilai username normal untuk pemeriksaan unik; update hanya mengecualikan model tersimpan yang tepercaya, tidak ID mentah dari request. Database hanya menerima bentuk normal, sehingga raw INSERT/UPDATE tidak bisa menyimpan variasi kapital/spasi sebagai akun terpisah. Jalur login/limiter akan memakai helper yang sama pada F1-08/F1-09, belum ditutup oleh F1-03.
- NIP opsional: input teks kosong/whitespace menjadi NULL, nilai terisi tetap teks maksimum 30 dan unik. Jangan mengarang panjang atau enum resmi NIP. Kode SIGA wajib terisi, maksimum 100, unik, tidak digenerate, tidak dipaksa numerik atau dipotong. Batas 100 adalah teknis, bukan format resmi SIGA.
- Pertahankan CHECK role/kader_id, FK/UNIQUE akun, composite FK hierarki, nomor RW/RT ternormalisasi dan generated UNIQUE aktif dari F1-02. Validasi backend terkait mengembalikan kegagalan validasi sebelum penulisan; SQL tetap pengaman terakhir.

## Pendekatan yang diusulkan

Gunakan validasi backend bersama dan constraint SQL tambahan. Validasi hanya di form tidak memenuhi F1-03; constraint saja tidak menyediakan normalisasi/pesan domain yang dipakai command/service. Tidak memakai trigger yang diam-diam memperbaiki input. Pertahankan collation dan kunci yang telah disetujui; nilai nonkanonis dari raw SQL ditolak, sedangkan input aplikasi dinormalisasi sebelum validasi/penulisan.

File yang direncanakan setelah review: migration baru dalam database/migrations untuk CHECK identitas; helper app/Username.php dan validator app/CoreIdentifierValidator.php (mengikuti penempatan helper app/BalaiDate.php tanpa folder dasar baru); wiring model yang diperlukan agar jalur penyimpanan instance memakai normalisasi yang sama; tes terarah tambahan dalam tests/Feature serta pembaruan bukti/tasks/testing/CHANGELOG/README. Nama/jumlah helper dapat dirapikan selama tanggung jawab dan kontrak tetap sama.

Validator memeriksa format/keunikan identifier, integritas pasangan role/kader_id dan keberadaan/hierarki FK sesuai data yang diterima; konteks model pada update berasal dari pemanggil tepercaya. Ini bukan otorisasi pengguna. Field opsional yang tidak dikirim pada update parsial tidak dihapus; yang sengaja dikosongkan menjadi NULL. Penolakan nilai tidak valid tidak mengubah record lama. Jangan menambahkan endpoint atau menerima mass assignment role/status. Pembatasan status/lokasi operasional dan layanan mutasi lengkap diuji saat dihubungkan pada tugas domain terkait.

Migration baru menambahkan constraint tanpa mengganti nilai lama otomatis. Data yang melanggar tidak diperbaiki/diimpor diam-diam; kegagalan dilaporkan aman tanpa nilai pribadi. Verifikasi enforcement pada MySQL Laragon; jangan memakai fallback service-only jika CHECK/regexp tidak didukung. Perubahan ini belum dijalankan di development/staging/produksi.

## Tes negatif sebelum implementasi

CoreIdentifierConstraintTest menggunakan LazilyRefreshDatabase, dengan guard APP_ENV testing, driver mysql dan nama DB db_sikad_balai_testing sebelum reset. Fixture sepenuhnya sintetis. Exception SQL ditangkap tanpa mencetak payload/hash akun.

| Kelompok | Hasil aktual sebelum implementasi | Expected setelah implementasi |
|---|---|---|
| Raw INSERT dan UPDATE username: 2 karakter, kosong, kapital, spasi tepi, spasi tengah, @ | 12 kasus diterima; tes gagal | Ditolak CHECK MySQL 3819; tidak ada insert/perubahan record |
| Raw INSERT/UPDATE username 31 karakter | 2 kasus ditolak; tes lulus | Tetap ditolak 1406 tanpa pemotongan |
| Raw UPDATE NIK Kader/PLKB: 15 digit atau huruf | 4 kasus diterima; tes gagal | Ditolak CHECK 3819; nilai lama tetap |
| Raw UPDATE NIP kosong/whitespace | 2 kasus diterima; tes gagal | Ditolak CHECK 3819; aplikasi lebih dulu menormalisasi kosong ke NULL |
| Raw UPDATE kode SIGA kosong/whitespace | 2 kasus diterima; tes gagal | Ditolak CHECK 3819 |
| Raw INSERT username valid panjang 3/30 | 2 kasus diterima; tes lulus | Tetap diterima; termasuk ._- tanpa aturan posisi tambahan |

Perintah: php artisan test --compact tests/Feature/CoreIdentifierConstraintTest.php. Run awal: exit 1, **20 failed, 4 passed (98 assertions)**, 77.99s. Kegagalan adalah assertion "The database accepted an invalid identifier.", bukan error bootstrap/fixture. Pint exit 0 memperbaiki import; pengulangan tes setelah formatter: exit 1, 20 failed, 4 passed (98 assertions), 15.64s. Kegagalan tetap pada penerimaan identifier invalid.

## Rencana verifikasi setelah persetujuan

1. Lengkapi tes backend normalisasi/validasi dengan batas 2/3/30/31, variasi kapital/spasi, karakter non-ASCII/emoji, input bukan string, tanpa pemotongan; pertahankan password dan nol depan. Rekam red sebelum helper diimplementasikan.
2. Implementasikan helper/validator bersama dan CHECK melalui migration baru; tambah INSERT domain selain UPDATE dan uji NULL/keunikan/update record sendiri, role/kader/FK invalid. Uji penolakan tidak mengubah data lama.
3. Jalankan tes terarah serta regresi CoreDomainSchemaTest, UserAuditSchemaTest dan WilayahReferenceTest pada MySQL. Tidak mengklaim uji dua proses/otorisasi atau overlap historis hanya dari generated UNIQUE; layanan locking/konkurensi memiliki checkpoint sendiri.
4. Jalankan Pint dan suite penuh; review temuan serta hasil aktual manusia sebelum mencentang F1-03. Login/limiter/provisioning dan seluruh matriks T-54/T-63 belum dianggap selesai oleh tes helper/DB.

## Catatan review manusia

| Checkpoint | Reviewer/tanggal/revisi | Hasil | Rujukan |
|---|---|---|---|
| Sebelum implementasi identitas akun | Pengguna percakapan proyek / 12 November 2026 / r1 | Disetujui: "Ya saya setujui rancangan r1" | Rancangan dan red aktual di dokumen ini; CoreIdentifierConstraintTest |
| Sebelum Done F1-03 | Pengguna percakapan proyek / 13 November 2026 / cd3764e | Disetujui: "saya setujui F1-03" | [Kode, tes, penutupan temuan dan CI](F1-03-final-review.md); percakapan proyek |

AGENTS.md: "Tanpa checkpoint terkait, jangan mulai implementasi kritis atau menandai tugas selesai; lanjutkan pekerjaan independen yang sudah diizinkan." Persetujuan akhir F1-02 tidak otomatis menyetujui rancangan F1-03.

## Rencana eksekusi r1 setelah persetujuan

Spec: rancangan r1 pada dokumen ini. Laravel 13.39.0, Filament 5.11.1, PHPUnit 12.5.43; tidak mengubah dependency. Implementasi inline pada branch F1-03 yang sudah tersedia.

- [x] Langkah 1: perluas tes raw INSERT domain dan tes validator/model dengan red lebih dulu. Tes tidak menambah endpoint dan tidak menyentuh data nyata.
- [x] Langkah 2: migration baru add_identifier_checks_to_core_tables menambahkan CHECK NIK, username normal, NIP nonblank/NULL dan SIGA nonblank. Pertahankan semua kunci F1-02. Jalankan CoreIdentifierConstraintTest.
- [x] Langkah 3: app/Username.php menyediakan normalisasi bersama; app/CoreIdentifierValidator.php menyediakan validasi user/kader/plkb/group termasuk FK dan hierarki terkait. User memakai mutator username; Plkb memakai mutator NIP kosong ke NULL. Event model tidak menggantikan constraint atau otorisasi; validator harus dipanggil service/aksi domain berikutnya. Jalankan CoreIdentifierValidationTest.
- [x] Langkah 4: Pint, seluruh suite MySQL, review perubahan, penutupan temuan, commit/push branch dan verifikasi CI. Hasil aktual direview dan disetujui pengguna pada 13 November 2026; checkbox F1-03 dicentang.

Review focus: karakter kontrol/Unicode/whitespace; update parsial dengan FK lama; duplikat setelah normalisasi; input bukan string dan nol depan; jalur bulk/raw/quiet yang melewati event; kegagalan migration tanpa mengubah data lama; constraint SQL dan backend tetap terpisah dari otorisasi/locking.

Ledger: persetujuan r1 dicatat sebelum implementasi perilaku. Baseline red setelah Pint 20 failed, 4 passed/98 assertions. Helper dibuat dengan Artisan; tes ditulis sebelum isi perilakunya.

Ledger hasil: red diperluas 62 failed/4 passed (155 assertions); model username invalid 12 failed/12 assertions. Setelah implementasi dua file 78 passed/285 assertions. Temuan whitespace FK opsional direproduksi 1 failed/2 passed (17 assertions), diperbaiki menjadi 3 passed/18 assertions. Pint exit 0. Suite penuh setelah formatter: 213 passed/1146 assertions, exit 0, 97.36s. Review AI read-only tidak menemukan Critical/Important; dua cakupan Minor dicatat pada hasil akhir. Review AI bukan pengganti manusia. Tidak ada penyimpangan material dari rancangan r1.

Ledger verifikasi akhir: implementasi cd3764e di-push dan CI run 43222322667 seluruh job success. Kode/tes/review AI/CI tersedia; checkpoint akhir manusia disetujui pada 13 November 2026.
