# F0-10 - Pemeriksaan awal wilayah operasional

Tanggal: 12 November 2026. Status terkini: F0-10 selesai setelah konfirmasi pengguna dan pengujian konfigurasi. Catatan pemeriksaan awal di bawah dipertahankan sebagai riwayat; belum ada impor data.

## Temuan referensi publik

Kandidat wilayah: Kecamatan Bati-Bati, Kabupaten Tanah Laut, Kalimantan Selatan. Portal bridging Kementerian Pertanian mencantumkan kode Kemendagri 63.01.05 (kode BPS berbeda: 6301040); jangan menukar kedua sistem kode.

Sumber pemerintah: https://sipedas.pertanian.go.id/bridgingkecamatan/index?page=245&sort=kodec_dagri

Dataset komunitas yang dirujuk PRD: https://github.com/cahyadsn/wilayah
Berkas yang dibaca melalui web, tanpa dieksekusi/diimpor: https://raw.githubusercontent.com/cahyadsn/wilayah/master/db/wilayah.sql

Baris kecamatan dan 14 desa pada berkas tersebut:

| Kode | Nama pada sumber |
|---|---|
| 63.01.05 | Bati Bati |
| 63.01.05.2001 | Benua Raya |
| 63.01.05.2002 | Bati-Bati |
| 63.01.05.2003 | Ujung |
| 63.01.05.2004 | Liang Anggang |
| 63.01.05.2005 | Bentok Kampung |
| 63.01.05.2006 | Bentok Darat |
| 63.01.05.2007 | Banyu Irang |
| 63.01.05.2008 | Nusa Indah |
| 63.01.05.2009 | Pandahan |
| 63.01.05.2010 | Padang |
| 63.01.05.2011 | Ujung Baru |
| 63.01.05.2012 | Sambangan |
| 63.01.05.2013 | Kait-kait |
| 63.01.05.2014 | Kait-kait Baru |

## Batas verifikasi dan tindak lanjut

- Daftar ini kandidat referensi publik, belum konfirmasi daftar operasional Balai atau pemilihan versi dataset untuk impor.
- README repository saat diakses menyebut Kepmendagri 300.2.2-2430 Tahun 2025; header SQL yang tersaji melalui web menyebut 300.2.2-2138 Tahun 2025 dan last edit 2026-02-13. Perbedaan metadata/caching perlu diperiksa terhadap commit sumber yang dipin pada F1-01; tidak menyatakan salah satunya versi final.
- SQL sumber memakai MyISAM dan DROP TABLE; tidak dieksekusi. Model fisik/FK/transaksi aplikasi tetap harus dirancang dan diuji sesuai skema/F1, bukan menyalin DDL sumber langsung.
- F1-01 tetap memverifikasi sumber/versi/lisensi/pemetaan dan tipe/panjang/charset/collation FK sebelum migration inti. Pemeriksaan F0-10 ini tidak menggantikannya.
- Setelah cakupan dikonfirmasi, tambahkan konfigurasi BALAI_KECAMATAN_KODE beserta tes konfigurasi dan template environment. Tidak mengubah PRD/skema tanpa permintaan.
- Tidak ada tes aplikasi dijalankan pada tahap pencatatan referensi ini; belum ada perubahan kode, dependency, database, akun atau data pribadi.

## Konfirmasi dan implementasi

Pengguna menyatakan melalui percakapan proyek: "Ya balai melayani seluruh 14 desa di kecamatan bati-bati". Cakupan pengembangan ditetapkan seluruh daftar 14 desa di atas, bukan subset. Konfirmasi ini bukan berita acara G0 atau bukti pemilihan versi dataset nasional.

config/balai.php kini membaca BALAI_KECAMATAN_KODE dengan default string 63.01.05; konsumsi melalui config('balai.kecamatan_kode'). .env.example dan .env.testing.example memuat nilai yang sama. .env/.env.testing aktual tidak ditimpa; kode fallback membuat checkout lokal yang belum menambahkan variabel tetap memakai cakupan yang dikonfirmasi. Environment deployment dapat mengganti nilai; setiap perubahan wilayah operasional berikutnya harus dicatat dan diverifikasi. Setelah perubahan environment yang memakai config cache, bangun ulang cache sesuai prosedur deployment. Tidak menyimpan daftar desa sebagai konfigurasi duplikat; referensi database diimpor pada F2 setelah verifikasi F1.

Bukti aktual:
- php artisan make:test --phpunit BalaiConfigurationTest --no-interaction: berhasil membuat feature test.
- Sebelum implementasi: php artisan test --compact tests/Feature/BalaiConfigurationTest.php -> exit 1, 2 failed/2 assertions; nilai konfigurasi null untuk kode default maupun override.
- Sesudah implementasi: perintah sama -> exit 0, 2 passed/2 assertions. Override memakai kode sintetis 00.00.00, menguji pembacaan config file dengan environment pengganti tanpa mengubah environment file. Nilai server dipulihkan melalui finally.
- php vendor/laravel/pint/builds/pint --dirty --format agent -> exit 0, memperbaiki line_ending pada tes baru.
- Setelah Pint: php artisan test --compact -> exit 0, 8 passed/31 assertions, 7.50s.
- git diff --check -> exit 0.

Tidak ada migration, query data pribadi, impor, akun, perubahan dependency atau perubahan PRD/skema. Verifikasi dataset/collation F1-01 dan pengamanan ownership F1 tetap belum selesai.

## CI setelah push

Commit 834ea3829b8d4ced2963362147760cb8b71162f4 berhasil di-push. [Run 43169743333](https://github.com/imda23/sikad_balai_batibati/actions/runs/43169743333) completed/success melalui API terautentikasi. Job PHPUnit and assets (131019924411), Composer audit (131019924656), PHP formatting (131019924843) seluruhnya success. Repository tetap private. Tidak ada merge main.
