# Backup & Recovery — Sistem Informasi Balai Penyuluhan KB

**Versi:** 0.8 | **Status:** SOP rancangan; wajib diuji dan disesuaikan dengan hosting aktual sebelum go-live.

## Kebijakan
- Recovery akun Admin darurat tetap membutuhkan persetujuan tertulis offline (PRD FR-08). Setelah commit akun+audit, seluruh sesi lama Admin terkait dicabut; login ulang dengan password sementara lalu wajib ganti sebelum fitur. Pengguna lain tidak terdampak; audit gagal rollback tanpa pencabutan sesi. Verifikasi penolakan sesi lama HTTP/Livewire juga bila pembersihan storage gagal, tanpa memberi sesi lama akses form ganti password. Jangan simpan password di berita acara/log; verifikasi T-64 dan review manusia sebelum prosedur dipakai.
- Pemulihan/serah terima mencakup kunci HMAC audit NIK yang terpisah dari APP_KEY dan kunci enkripsi backup (PRD FR-10). Simpan rahasia pada lokasi berizin terpisah dari dump/backup; catat ID versi non-rahasia, pemegang akses Balai dan rujukan prosedur tanpa nilai kunci. Rincian rotasi/retensi versi lama ditetapkan sebelum produksi; jangan menulis ulang audit historis atau menggunakan APP_KEY sebagai fallback bila kunci audit tidak tersedia.
- Keputusan pengguna 3 November 2026: K-11 tetap usulan, menunggu verifikasi kemampuan hosting, biaya dan keputusan Balai tercatat. Tambahan mingguan/bulanan tidak wajib untuk implementasi atau go-live sebelum disetujui; minimum NFR-04 tetap wajib dan harus diuji. Setelah persetujuan, selaraskan konfigurasi, prosedur dan pengujian.
- **Disepakati (NFR-04):** backup database MySQL **otomatis setiap hari**; pertahankan minimal **7 backup harian terakhir**; simpan **terpisah dari server/database utama**, terenkripsi, akses minimum, dan log sukses/gagal.
- **Usulan perubahan (K-11, belum disetujui):** tambahkan 4 backup mingguan dan 6 backup bulanan (atau setara dari provider). Alasan: kerusakan atau penghapusan data yang baru diketahui lebih dari seminggu tidak dapat dipulihkan dengan 7 harian; basis data kecil sehingga biaya storage rendah.
- Retensi **Audit Log ≥2 tahun** dijaga oleh database hidup dan backup berlapis; 7 harian saja tidak cukup untuk menjaminnya.
- Instansi memiliki kontrol akses pemulihan; developer hanya membantu deployment awal.

## Prosedur backup
1. Scheduler/cron memulai job backup sesuai jadwal yang dikonfigurasi.
2. Buat dump konsisten dengan mekanisme MySQL/provider yang sesuai (jangan menyertakan password di argumen command yang tercatat).
3. Enkripsi sebelum dikirim ke penyimpanan offsite; lindungi key enkripsi di tempat terpisah.
4. Verifikasi hasil upload, ukuran/checksum dan kemampuan membaca metadata backup.
5. Catat timestamp, status, ukuran, lokasi penyimpanan dan error tanpa mencatat secret.
6. Hapus versi lebih lama sesuai retensi **hanya setelah** backup terbaru diverifikasi.
7. Jika gagal, kirim peringatan (email/pesan) ke penanggung jawab teknis dan ulangi sesuai SOP; jangan diam-diam menganggap backup berhasil. Mekanisme peringatan diuji (F8-11).

## Restore drill (lingkungan uji)
1. Dapatkan otorisasi instansi; pilih titik backup yang sesuai.
2. Siapkan database **sandbox kosong** terisolasi, jangan langsung overwrite produksi.
3. Ambil backup, verifikasi integritas, dekripsi dengan kunci berizin.
4. Restore ke sandbox; cek tabel, FK, jumlah record, beberapa riwayat Kader/PLKB, **kolom generated/constraint "aktif" dan isi Audit Log**, serta rekaman Dibatalkan dan auditnya. Login Admin dengan akun uji aman; login Kader hanya bila KADER_PANEL_ENABLED aktif. Bila mati, wajib buktikan /kader dan role Kader ditolak, termasuk sesi lama/Livewire.
5. Verifikasi aset Livewire/Filament, status sesi, dan keamanan direktori aplikasi setelah pemulihan.
6. Dokumentasikan tanggal, versi backup, operator, hasil dan durasi.
7. Hapus data hasil uji secara aman setelah verifikasi.

## Insiden produksi
- Bekukan penulisan aplikasi bila perlu, catat waktu insiden dan dampak.
- Tentukan restore point dan estimasi kehilangan data (target RPO/RTO ada di PRD §11 K-05 dan belum terbukti sebelum drill).
- Minta persetujuan pihak instansi sebelum overwrite data produksi.
- Backup keadaan saat ini bila aman, lalu restore terkontrol dan verifikasi integritas serta hak akses.
- Audit sebab insiden, lakukan rotasi credential jika terindikasi kompromi; bila ada indikasi kebocoran data pribadi, jalankan prosedur insiden di PRD §16.2.

## Checklist go-live
- [ ] Jadwal backup berhasil 3 kali berturut-turut (kriteria uji operasional yang diusulkan)
- [ ] Lokasi offsite benar-benar berbeda dari server utama
- [ ] Backup terenkripsi, kunci dapat dipulihkan oleh instansi
- [ ] Retensi sesuai keputusan (7 harian; mingguan/bulanan bila K-11 disetujui) diverifikasi
- [ ] Alert/log kegagalan diperiksa dan diuji
- [ ] Restore drill berhasil (Admin; Kader login bila aktif, penolakan akses bila mati) dan berita acara tersimpan
- [ ] Data awal hasil impor tercakup dalam backup pertama setelah impor

## Keputusan terbuka
Vendor storage, jadwal harian spesifik, mekanisme alert, frekuensi restore drill, keputusan K-11 dan pemegang kunci cadangan ditentukan saat kesiapan produksi.


## F1-10: retensi audit dan pemulihan versi kunci

Retensi audit minimum dua tahun sesuai PRD, terpisah dari retensi backup harian tujuh hari. Aplikasi tidak menyediakan purge/update/delete histori; jangan memangkas audit hanya karena backup tua dihapus. Pemeriksaan usia dua tahun dan restore end-to-end tetap F7-03/F8-06/T-73.

Kunci HMAC audit, APP_KEY dan kunci enkripsi backup disimpan sebagai rahasia berbeda di bawah kendali Balai. Gunakan ID versi non-rahasia untuk menunjuk versi audit; daftar versi, waktu aktivasi dan custodian disimpan di inventaris operasional tanpa nilai kunci. Sebelum produksi, Balai menetapkan petugas utama/cadangan dan akses least privilege; nama petugas/lokasi secret manager belum ditentukan dan tidak dikarang sebagai keputusan instansi.

Rotasi: simpan versi lama secara aman, buat kunci audit baru secara independen, tetapkan ID versi baru yang belum dipakai, jalankan uji sintetis determinisme/masking/rollback lalu aktifkan konfigurasi baru secara terkoordinasi (termasuk refresh cache konfigurasi dan restart proses panjang). Audit baru memakai versi baru; audit lama tidak ditulis ulang. Rotasi APP_KEY tidak mengganti HMAC audit bila kunci audit tetap, tetapi dampak APP_KEY terhadap sesi/enkripsi aplikasi harus ditangani dalam prosedur terpisah. Jangan menggunakan ID lama untuk kunci berbeda.

Pertahankan akses aman ke versi lama selama audit yang memakai versi tersebut masih dipertahankan (sekurangnya dua tahun) dan selama salinan backup/restore berizin yang masih berlaku membutuhkannya; jangan menghapus versi hanya karena tujuh backup harian berganti. Penghapusan kunci membutuhkan pemeriksaan seluruh retensi aktif dan keputusan pemegang sistem; tidak ada penghapusan otomatis baru. Jika audit/kunci berisiko kompromi, bekukan mutasi terkait dan ikuti prosedur insiden, tanpa mengganti histori atau membocorkan nilai rahasia.

Restore menggunakan akun khusus, bukan akun runtime. Pulihkan audit historis beserta actor snapshot/metadata versi tanpa modifikasi, pulihkan akses rahasia dari penyimpanan Balai yang terpisah dari repo/berkas backup publik, lalu verifikasi trigger/grant runtime kembali. Bila kunci yang dibutuhkan hilang/invalid, mutasi NIK tetap ditolak; jangan melakukan fallback APP_KEY/hash tanpa kunci. Bukti restore target, custody, pilihan vendor dan pemisahan kunci backup operasional tetap checklist F8 sebelum data nyata/go-live, bukan hasil uji F1-10.
