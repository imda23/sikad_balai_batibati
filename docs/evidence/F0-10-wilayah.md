# F0-10 - Pemeriksaan awal wilayah operasional

Tanggal: 12 November 2026. Status: menunggu konfirmasi pengguna/Balai atas cakupan operasional. Nama repository bukan bukti penetapan wilayah. Belum menetapkan BALAI_KECAMATAN_KODE atau mengimpor data.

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
