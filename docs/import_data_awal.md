# Rencana Impor Data Awal (K-09)

**Versi:** 0.8 | **Status:** rencana; format sumber data Balai belum diverifikasi. Pengembangan memakai data **sintetis**; data nyata hanya setelah gerbang G0 (berita acara persetujuan).

## Tujuan dan prinsip
Memuat data awal Balai (Kader, PLKB, kelompok, penugasan, keanggotaan) tanpa mengetik satu per satu, dengan aturan domain yang sama seperti UI.
- Command Artisan teknis, bukan fitur UI. **Dry-run adalah default**; penulisan butuh opsi eksplisit.
- Memakai Services/aturan domain (validasi NIK, hierarki wilayah, overlap tanggal, H-1) — tidak ada insert langsung ke tabel.
- Transaksi per berkas; baris invalid dilaporkan beserta alasan; tidak ada data parsial dari satu berkas.
- Idempoten pada kunci alami (NIK, kode kelompok); menjalankan ulang tidak menggandakan data.
- Audit dengan aktor `system:import` dan alasan "impor data awal"; NIK tersamar di audit.
- Tidak membuat akun login. Akun dibuat Admin sesudahnya (bila K-08 Opsi A).
- Berkas sumber tidak di-commit, disimpan di lokasi terbatas, dan dihapus aman setelah verifikasi.

## Urutan impor
1. Referensi wilayah nasional (tugas F2) dan RW/RT (`rw_rt.csv`).
2. PLKB, lalu penugasan PLKB.
3. Kader, lalu penugasan Wilayah.
4. Kelompok kegiatan, lalu keanggotaan Poktan.

## Aturan umum berkas
UTF-8, pemisah koma, baris pertama header, tanggal `YYYY-MM-DD`, boolean `1`/`0`. **NIK, NIP, kode kelompok, nomor RW/RT dan kode wilayah harus berupa teks** (jangan biarkan Excel menghapus nol di depan atau mengubahnya menjadi notasi ilmiah): simpan dari Excel sebagai CSV UTF-8 dengan kolom berformat teks, atau awali dengan tanda kutip.

## Template kolom
| Berkas | Kolom |
|---|---|
| `rw_rt.csv` | desa_kode, nomor_rw, nomor_rt (opsional) |
| `plkb.csv` | nik, nip, nama_lengkap, jenis_kelamin, tempat_lahir, tanggal_lahir, alamat, no_hp, pangkat_golongan, jabatan, status_kepegawaian, pendidikan_terakhir, tanggal_mulai_tugas, status_aktif |
| `penugasan_plkb.csv` | nik_plkb, desa_kode, tanggal_mulai, tanggal_berakhir, alasan_berakhir |
| `kader.csv` | nik, nama_lengkap, jenis_kelamin, tempat_lahir, tanggal_lahir, no_telepon, provinsi_domisili_kode, kabupaten_kota_domisili_kode, kecamatan_domisili_kode, desa_kelurahan_domisili_kode, rw_domisili, rt_domisili, alamat_lengkap_tambahan |
| `penugasan_kader_wilayah.csv` | nik_kader, jenis_penugasan, desa_kode, rw_nomor, tanggal_mulai, tanggal_berakhir, alasan_berakhir |
| `kelompok.csv` | kode_kelompok, nama_kelompok, jenis_kelompok (BKB/BKR/BKL/UPPKA/PIK-R), desa_kode, nomor_rw, nomor_rt, alamat_sekretariat, tanggal_pembentukan, nama_ketua, no_hp_ketua, status_aktif, nama_pembina, keterangan |
| `keanggotaan_poktan.csv` | nik_kader, kode_kelompok, tanggal_mulai, tanggal_berakhir, alasan_berakhir |

Kolom wajib mengikuti PRD (K-02 PLKB, K-03 kelompok, K-06 Kader). Pilihan jabatan/status/pangkat PLKB mengikuti daftar yang ditinjau Balai; sampai tersedia, teks tervalidasi. Kode SIGA diisi dari sumber resmi Balai, tidak dibuat sistem.

## Command PLKB (F3)

Gunakan header persis dan urutan kolom template di atas. Impor identitas terlebih dahulu, kemudian penugasan. Perintah berikut tersedia untuk berkas sintetis lokal; pemrosesan sumber nyata tetap menunggu G0 dan prosedur Balai.

```powershell
php artisan balai:import-plkb plkb "lokasi/plkb.csv" --no-interaction
php artisan balai:import-plkb penugasan "lokasi/penugasan_plkb.csv" --no-interaction
```

Keduanya default **dry-run**, memvalidasi melalui service domain dan rollback transaksi termasuk audit. Tambahkan `--commit` hanya untuk menyimpan seluruh berkas valid. Baris invalid membatalkan seluruh berkas; laporan hanya nomor baris dan nama field yang perlu diperiksa, tanpa nilai identitas/kontak. Audit commit menggunakan `system:import` dengan alasan `impor data awal`; command tidak membuat akun.

Identitas dicocokkan berdasarkan NIK; pengulangan identik tidak menambah identitas/audit. Penugasan dicocokkan berdasarkan PLKB, Desa dan tanggal mulai; riwayat sah identik dilewati, sedangkan perubahan periode/alasan rekaman yang sama ditolak untuk ditangani melalui alur administratif. Periode baru tetap divalidasi terhadap seluruh histori sah. Pemetaan `nik_plkb` → identitas PLKB dan `desa_kode` → `desa_kelurahan_kode` mengikuti template. Alasan backdating memakai alasan impor di atas; tanggal masa depan tetap ditolak.

Daftar resmi jabatan/status/pangkat/pendidikan dan kesesuaian sumber Balai tetap **pending Balai**. Format template adalah kontrak prototipe, bukan pengesahan format sumber operasional.

## Command Kader dan Wilayah (F4)

Gunakan header persis dan urutan kolom tabel di atas. Command tersedia tanpa membuat akun login:

```powershell
php artisan balai:import-kader kader "lokasi/kader.csv" --no-interaction
php artisan balai:import-kader penugasan "lokasi/penugasan_kader_wilayah.csv" --no-interaction
```

Default dry-run memvalidasi seluruh berkas dan rollback data serta audit; `--commit` menyimpan hanya bila seluruh baris valid. Impor ulang identik tidak menggandakan data/audit. Laporan gagal memuat nomor baris dan nama field, tanpa nilai pribadi. Format sumber operasional tetap pending Balai; data nyata hanya setelah G0.

Identitas dicocokkan melalui NIK yang ditrim, tetap teks 16 digit. Domisili boleh di luar kecamatan operasional; hierarki empat kode wajib konsisten. Nilai jenis kelamin baseline `Laki-laki`/`Perempuan` menunggu konfirmasi K-06; kolom opsional kosong disimpan NULL. Koreksi NIK existing melalui UI Admin beralasan, bukan mengganti NIK dalam berkas impor yang akan dianggap identitas baru.

Penugasan menggunakan `PPKBD` dengan `desa_kode` dan `rw_nomor` kosong, atau `SUB_PPKBD` dengan `desa_kode` induk RW dan `rw_nomor` wajib. RW harus sudah tersedia dan aktif; `1`, `01`, `001` menunjuk nomor RW sama. Penyimpanan Sub PPKBD hanya memakai FK RW, bukan menggandakan FK Desa. Target wajib dalam kecamatan operasional. Cocokkan ulang melalui Kader/jenis/target/tanggal mulai; perubahan periode/alasan pada riwayat sah yang sama ditolak agar ditangani melalui koreksi administratif. Entri batal tetap tersimpan dan tidak menghalangi pengganti melalui alur normal. Tanggal masa depan atau overlap Kader/target ditolak. Alasan backdating dicatat sebagai `impor data awal`; tanggal akhir historis tetap membutuhkan `alasan_berakhir`.

## Command kelompok dan keanggotaan Poktan (F5)

Gunakan header persis dan urutan kolom template di atas. Impor kelompok lebih dahulu, kemudian keanggotaan:

```powershell
php artisan balai:import-poktan kelompok "lokasi/kelompok.csv" --no-interaction
php artisan balai:import-poktan keanggotaan "lokasi/keanggotaan_poktan.csv" --no-interaction
```

Default dry-run memvalidasi seluruh berkas dan rollback data beserta audit. Tambahkan `--commit` untuk menyimpan seluruh berkas valid. Laporan invalid hanya memuat nomor baris dan nama field; satu baris invalid membatalkan seluruh berkas. Aktor audit `system:import`, alasan `impor data awal`; command tidak membuat akun.

Kelompok dicocokkan melalui kode SIGA yang ditrim, tetap teks maksimal 100 karakter dengan nol depan dipertahankan. Kode baru dianggap kelompok baru; koreksi kode existing dilakukan melalui UI Admin beralasan. Jenis existing tidak dapat diubah. `desa_kode` dipetakan ke Desa operasional; `nomor_rw`/`nomor_rt` opsional dipetakan ke FK pada induk yang sesuai, sehingga `1`, `01`, `001` menunjuk nomor sama. RT terisi mensyaratkan RW. Pilihan operasional baru memerlukan RW/RT aktif; lokasi lama tetap dapat dipertahankan untuk koreksi identitas kelompok.

Keanggotaan dipetakan melalui `nik_kader` dan `kode_kelompok`, lalu dicocokkan dengan tanggal mulai. Impor identik tidak menggandakan data/audit. Riwayat sah dengan periode/alasan berbeda ditolak untuk koreksi administratif; entri batal tidak ditimpa dan pengganti melalui alur biasa. Kelompok tujuan harus aktif dalam kecamatan operasional. Tanggal mulai/akhir maksimal hari ini WITA; periode inklusif tidak boleh bertumpuk bagi Kader sama, termasuk lintas jenis kelompok. Penugasan Wilayah terpisah tetap dapat aktif bersamaan.

Format sumber operasional, kesesuaian kode SIGA resmi, dan baseline K-03/K-04 tetap pending Balai pada DG-3. Berkas sintetis bukan bukti sumber resmi; data nyata tetap menunggu G0.

## Prosedur
1. Minta data sumber dari Balai (setelah G0) dan petakan ke template; Balai menandatangani kesesuaian peta kolom.
2. Jalankan dry-run per berkas; tinjau laporan: jumlah baris valid/invalid/duplikat, alasan penolakan.
3. Balai memperbaiki data sumber atau menyetujui pengecualian; ulangi dry-run sampai bersih.
4. Jalankan commit di staging dengan salinan data, verifikasi jumlah dan sampel dengan Balai.
5. Jalankan commit di produksi setelah backup; verifikasi lagi; catat berita acara impor.
6. Hapus aman berkas sumber dan laporan yang berisi data pribadi.

## Penerimaan (T-39)
Dry-run tidak menulis; commit valid; ulang idempoten; baris invalid dilaporkan tanpa data parsial; aturan domain sama seperti UI (overlap, H-1, hierarki, NIK); audit tercatat; tidak ada NIK lengkap di log.
