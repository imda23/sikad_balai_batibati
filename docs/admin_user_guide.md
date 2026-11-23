# Panduan Admin — Sistem Informasi Balai Penyuluhan KB

**Versi:** 0.8 | **Status:** panduan alur berdasarkan PRD; screenshot dan nama tombol final dilengkapi setelah UI selesai. UI belum diuji.

## Masuk dan keamanan akun
1. Buka domain HTTPS instansi, halaman `/admin`, dan login menggunakan **username** dan password yang diberikan (bukan email).
2. Jika menggunakan password sementara, ganti sebelum menggunakan fitur lain.
3. Gunakan Profil Saya untuk mengubah password Admin sendiri dengan konfirmasi password saat ini. Password minimal 12 karakter; gunakan frasa sandi yang mudah diingat tetapi panjang.
4. Keluar setelah selesai; jangan membagikan kredensial.
5. Setelah beberapa kali gagal login, akun/alamat IP akan ditunda sementara; tunggu hingga jeda selesai.

## Menu utama
- **Dashboard:** ringkasan jumlah Kader, PLKB, kelompok, akun aktif, PPKBD/Sub PPKBD dan grafik kelompok.
- **Master Data → Data Wilayah:** referensi Kemendagri hanya dilihat; RW/RT dapat dikelola, dengan nomor unik per induk.
- **Master Data → PLKB:** kelola identitas dan wilayah binaan; sebelum menonaktifkan PLKB, akhiri semua penugasan aktif beserta alasan/tanggal.
- **Master Data → Data Kader → Kader Wilayah:** kelola identitas, penugasan PPKBD/Sub PPKBD dan riwayat. Pergantian petugas mengakhiri tugas lama lalu menetapkan petugas baru. Memindahkan satu Kader ke tugas lain memakai alur yang sama.
- **Master Data → Data Kader → Kader Kelompok Kegiatan:** tetapkan/pindahkan keanggotaan Poktan; maksimal satu aktif per Kader.
- **Dallap → Kartu Pendaftaran:** tambah/edit/detail kelompok BKB/BKR/BKL/UPPKA/PIK-R. Kode SIGA diinput manual dan harus unik.
- **Dallap → Register:** lihat daftar Kader Poktan, tanpa aksi tambah/edit/hapus. Ekspor/cetak belum tersedia.
- **Master Data → Manajemen Akun** *(tersedia bila panel Kader diaktifkan, keputusan K-08)*: buat akun untuk Kader yang sudah ada, reset password sementara, aktif/nonaktif akun dengan alasan.
- **Pengaturan → Audit Log:** lihat riwayat tindakan administratif; tidak dapat diedit/hapus lewat UI. NIK pada log ditampilkan tersamar.

## Alur Kader dan penugasan Wilayah yang tersedia (F4)

1. Buka **Master Data → Kader**, lalu tambah identitas pada halaman penuh. Isi NIK, nama, jenis kelamin, tanggal lahir dan domisili empat tingkat. Pilih wilayah dari provinsi ke Desa/Kelurahan; mengganti induk mengosongkan pilihan turunannya. RW/RT domisili adalah teks bebas dan boleh berbeda dari wilayah penugasan.
2. Daftar menyamarkan NIK; **Detail/Ubah** hanya untuk Admin yang berwenang. Koreksi NIK memerlukan alasan, mempertahankan ID dan seluruh riwayat. Identitas dengan akun atau riwayat tidak dapat dihapus.
3. Buka **Master Data → Penugasan Wilayah**, lalu tambah penugasan pada halaman penuh. Pilih Kader, jenis PPKBD beserta Desa/Kelurahan atau Sub PPKBD beserta RW aktif. Tanggal sebelum hari ini memerlukan alasan pencatatan. Target harus dalam kecamatan operasional.
4. Gunakan **Ganti Kader** pada penugasan aktif untuk mengganti petugas pada target yang sama. Gunakan **Pindahkan Kader** untuk memindahkan petugas yang sama ke target/jenis lain. Keduanya memerlukan alasan dan tanggal mulai baru setelah tanggal mulai lama; sistem menutup tugas lama pada sehari sebelumnya (H-1) dan menyimpan tugas baru sekaligus. Target terisi atau periode Kader yang bertumpuk ditolak tanpa perubahan parsial.
5. **Koreksi periode** hanya mengubah tanggal/alasan riwayat sah. **Akhiri penugasan** untuk tugas yang benar-benar dijalankan; tanggal akhir tidak boleh di masa depan atau sebelum mulai. **Batalkan entri keliru** untuk kesalahan petugas/target, dengan alasan wajib dan tanggal asli dipertahankan. Entri batal tetap terlihat berlabel **Dibatalkan**, tanpa edit/hapus/restore; buat pengganti lewat tambah penugasan.
6. Gunakan filter Kader, jenis dan status pada riwayat; tautan **Riwayat Wilayah** pada daftar identitas membuka filter Kader terkait. Status penugasan independen dari akun dan keanggotaan Poktan.

Konfirmasi K-04/K-06 dan demo DG-2 masih pending Balai. Modul Poktan, akun dan dashboard mengikuti fase masing-masing; uraian menu rencana di atas bukan bukti bahwa modul itu sudah tersedia.

## Aturan saat mengubah data
- NIK Kader/PLKB harus 16 digit unik; koreksi NIK Kader wajib alasan dan dicatat audit.
- Identitas Kader: NIK, nama, jenis kelamin, tanggal lahir dan domisili (provinsi sampai desa) wajib; tempat lahir, telepon, RW/RT domisili dan alamat tambahan opsional.
- Domisili Kader boleh di luar kecamatan, tetapi penugasan harus di wilayah Balai.
- RW/RT dan kelompok yang sudah memiliki histori tidak dapat dihapus permanen; gunakan nonaktif bila diperbolehkan.
- Kelompok tidak dapat dinonaktifkan bila masih ada anggota aktif; akhiri keanggotaan terlebih dahulu.
- Penugasan/keanggotaan yang telah selesai tidak dihapus; koreksi historis memerlukan alasan.
- Pergantian penugasan yang dimulai pada tanggal yang sama dengan tanggal mulai tugas lama ditolak otomatis; gunakan koreksi/pembatalan beralasan.
- Status akun Kader berbeda dari status penugasan. Menonaktifkan akun tidak otomatis mengakhiri tugas.
- Kader tidak dapat mengubah data identitas/kontaknya sendiri; perubahan dilakukan Admin dengan alasan.

## Troubleshooting awal
| Gejala | Tindakan |
|---|---|
| Kode kelompok duplikat | Periksa kode resmi yang sudah ada; jangan buat kode fiktif |
| Penugasan ditolak | Periksa tugas aktif, tanggal overlap, status wilayah/kelompok |
| Akun Kader tidak dapat dibuat | Pastikan identitas Kader ada dan belum punya akun |
| Data tidak dapat dihapus | Periksa histori dan gunakan proses nonaktif/akhiri tugas |
| Pengguna lupa password | Admin mereset password sementara; sampaikan lewat kanal aman, jangan chat publik |

## Modul yang belum tersedia pada MVP
Yan KB, Laporan Internal Kantor, Laporan Kegiatan Poktan, Laporan Dallap, serta ekspor/cetak bukan menu operasional aktif. Impor data awal dilakukan oleh pengelola teknis melalui prosedur terkontrol (`import_data_awal.md`), bukan lewat menu.

## Panel Kader (jika diaktifkan)
Kader login di `/kader` untuk dashboard pribadi, profil, riwayat penugasan dan ubah password; semuanya baca-saja kecuali password. Cakupan panel ini menunggu keputusan K-08.

## Saat ada masalah serius
Jangan membagikan dump database atau password melalui chat publik. Hubungi penanggung jawab teknis yang tercatat dalam berita acara serah terima. Pemulihan Admin darurat memerlukan persetujuan offline sesuai prosedur. Bila dicurigai ada kebocoran data pribadi, ikuti prosedur insiden (PRD §16.2).

## Pembatalan entri penugasan Wilayah yang keliru

Pembatalan hanya untuk entri penugasan Kader Wilayah yang keliru, bukan pengakhiran tugas yang benar-benar terjadi. Hanya Admin boleh membatalkan dengan alasan wajib: isi `dibatalkan_at` dan `alasan_pembatalan`, pertahankan tanggal asli, kunci Kader lalu target dalam urutan tetap, dan simpan aktor serta before/after di audit dalam transaksi yang sama. Kegagalan audit menggagalkan seluruh transaksi. Rekaman tetap terlihat pada histori berlabel "Dibatalkan", tetapi tidak dihitung sebagai aktif, pengisi target, agregat aktif, atau konflik periode (termasuk periode historis). Tidak ada penghapusan atau pemulihan entri batal pada MVP; pengganti dibuat melalui alur penugasan biasa. Review manusia atas otorisasi, locking dan audit wajib sebelum implementasi area kritis.

Gunakan pengakhiran bertanggal akhir untuk tugas yang memang dijalankan. Pembatalan tidak membuat tanggal akhir H-1 palsu. Periksa histori/audit lalu buat pengganti melalui alur biasa. Panduan masih rancangan dan belum diuji pada UI.
