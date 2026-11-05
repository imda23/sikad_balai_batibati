# SIKAD Bati-Bati — Mockup Panel Admin & Kader

Rancangan eksplorasi antarmuka untuk ditinjau sebelum implementasi. Dibuat pada 4 November 2026 menggunakan skill claude-design dan panduan dataviz. Bukan source Laravel/Filament atau bukti bahwa fitur aplikasi sudah diimplementasikan.

## Dasar rancangan

- [PRD](../../../docs/PRD.md): navigasi Admin, FR-01–FR-10, AC terkait, batas MVP dan keputusan K-08.
- [Design system](../../../docs/design_system.md): pola Filament 5, create/edit halaman penuh, status bertulisan, NIK tersamar, Register/Audit baca-saja dan format tanggal Indonesia.
- Visual usulan: latar slate terang, permukaan putih, aksi utama sky blue, radius 7–12 px dan tipografi sans-serif sistem. Ini bukan branding atau logo resmi Balai.
- Mark grafik memakai #0284c7. Validator palette dataviz dijalankan pada mode light dan seluruh pemeriksaan yang berlaku lulus (exit 0). Satu seri jumlah kelompok memakai warna yang sama pada lima jenis; kategori tidak dibedakan melalui warna saja.

## Layar pada kanvas

| Artboard | Isi |
|---|---|
| Main.dc.html | Dashboard Admin, empat kartu ringkasan, grafik/tabel kelompok, penugasan aktif, Kader dan kelompok terbaru |
| Kader.dc.html | Daftar identitas, pencarian lokal dan kategori Wilayah/Poktan |
| TambahKader.dc.html | Form halaman penuh dengan field wajib/opsional serta contoh validasi |
| DetailKader.dc.html | Identitas, dua kategori penugasan aktif dan histori termasuk pembatalan |
| PLKB.dc.html | Daftar petugas, wilayah binaan M:N dan penjelasan pengakhiran/pembatalan |
| Kelompok.dc.html | Kartu Pendaftaran → BKB; jenis BKB tetap mengikuti submenu, dengan contoh form tambah halaman penuh |
| Register.dc.html | Register → BKB; filter Aktif/Berakhir/Semua, jenis mengikuti submenu dan tanpa aksi mutasi |
| Audit.dc.html | Filter aksi dan rincian sebelum/sesudah serta alasan, baca-saja |
| Wilayah.dc.html | Referensi nasional baca-saja, RW/RT dan contoh validasi nomor/hierarki/status |
| Login.dc.html | Login username Admin, tampil/sembunyi password, tanpa remember-me atau reset email |
| DashboardMobile.dc.html | Adaptasi dashboard 390 × 844, menu ringkas dan konten yang bergulir |
| KaderMobile.dc.html | Adaptasi daftar Kader dalam kartu ringkas, pencarian dan kategori |
| ManajemenAkun.dc.html | Master Data → Manajemen Akun: akun Kader existing, contoh buat akun, ubah username, reset password dan status beralasan |
| ProfilAdmin.dc.html | Akun → Profil Saya: informasi Admin sendiri, password lama/baru/konfirmasi dan keluar |
| LoginKader.dc.html | Login username panel Kader terpisah dari Admin; tidak ada remember-me/reset email |
| DashboardKader.dc.html | Profil dan penugasan pribadi; variasi tanpa penugasan aktif melalui Tweaks |
| ProfilKader.dc.html | Identitas/kontak sendiri baca-saja, NIK tersamar dan tautan ubah password |
| RiwayatKader.dc.html | Histori milik sendiri dengan filter jenis/status, termasuk entri dibatalkan |
| PasswordKader.dc.html | Ubah password sukarela sendiri; tidak mengubah identitas/kontak |
| DashboardKaderMobile.dc.html | Dashboard pribadi 390 × 844, menu Kader dan variasi tanpa penugasan aktif |
| KelompokBKR.dc.html | Kartu Pendaftaran → BKR; halaman dan form sesuai jenis submenu |
| RegisterBKR.dc.html | Register → BKR; baca-saja, filter Aktif/Berakhir/Semua |
| KelompokBKL.dc.html | Kartu Pendaftaran → BKL; halaman dan form sesuai jenis submenu |
| RegisterBKL.dc.html | Register → BKL; baca-saja, filter Aktif/Berakhir/Semua |
| KelompokUPPKA.dc.html | Kartu Pendaftaran → UPPKA; halaman dan form sesuai jenis submenu |
| RegisterUPPKA.dc.html | Register → UPPKA; baca-saja, filter Aktif/Berakhir/Semua |
| KelompokPIKR.dc.html | Kartu Pendaftaran → PIK-R; halaman dan form sesuai jenis submenu |
| RegisterPIKR.dc.html | Register → PIK-R; baca-saja, filter Aktif/Berakhir/Semua |

## Asumsi dan batas

- Seluruh nama, nomor, wilayah, NIP, tanggal dan angka adalah sintetis. Prefix `UJI-*` adalah placeholder yang tidak mengklaim kode SIGA resmi. Kode SIGA aplikasi tetap diisi manual dari sumber resmi.
- Kartu dashboard mencontohkan 248 identitas Kader, 12 PLKB aktif, 35 kelompok aktif dari 36 terdaftar, 186 akun Kader aktif, 14 PPKBD aktif dan 42 Sub PPKBD aktif. Grafik seluruh status: BKB 12, BKR 8, BKL 7, UPPKA 5, PIK-R 4; total 36. Daftar hanya berisi cuplikan contoh, bukan seluruh dataset agregat tersebut.
- Manajemen akun dan panel pribadi Kader mengasumsikan pratinjau Opsi A K-08 aktif. Keputusan Balai tetap terbuka. Tidak ada keputusan cakupan baru atau aktivasi feature flag aplikasi dari mockup ini.
- Waktu audit mencontohkan Asia/Makassar (WITA); ini tidak menggantikan konfirmasi zona waktu Balai K-10.
- Daftar/riwayat memakai NIK tersamar. Tidak ada data pribadi nyata, password tersimpan, permintaan API atau koneksi database. Jangan memasukkan kredensial nyata pada form mockup.
- Navigasi dan kontrol tertentu disediakan untuk eksplorasi dalam mode Play. Form simpan/login memperlihatkan respons simulasi dan tidak memproses transaksi nyata. Search/filter hanya mengolah cuplikan data lokal pada artboard.
- Cakupan adalah 28 layar representatif, bukan seluruh inventaris layar MVP. Tidak ada ekspor/cetak, Yan KB, laporan kegiatan/Dallap, akun PLKB/Pimpinan atau perluasan akses Kader.
- Dokumen kebutuhan dan checkbox tugas implementasi tidak diubah oleh pembuatan mockup.

## Pelengkapan panel dan menu akun

- Navigasi Admin desktop/mobile diperbarui: Master Data → Manajemen Akun, lalu Akun → Profil Saya dan Keluar. Manajemen Akun hanya untuk Kader; tidak ada tambah Admin melalui UI.
- Panel Kader menggunakan navigasi terpisah dan tidak memuat Master Data, Register, Audit Log atau agregat Balai. Profil/kontak tidak dapat diedit; NIK tetap tersamar pada seluruh contoh panel Kader.
- Pada dashboard Kader desktop/mobile, aktifkan `tanpaPenugasan` pada Tweaks untuk meninjau keadaan tanpa tugas aktif. Profil, riwayat dan ubah password tetap tersedia.
- Form pengelolaan akun/password hanya simulasi visual. Tidak ada credential sementara diterbitkan, password diperiksa/diubah, sesi dicabut atau audit database ditulis. Perubahan password yang ditampilkan adalah alur sukarela sesi normal; bukan klaim implementasi forced change.
- Menu Akun Admin berbeda dari Master Data → Manajemen Akun: yang pertama mengatur akun sendiri, yang kedua mengelola akun Kader.

## Dallap — satu submenu per kelompok

Kartu Pendaftaran dan Register masing-masing memiliki lima submenu terpisah: BKB, BKR, BKL, UPPKA dan PIK-R. Setiap submenu membuka artboard sendiri. Jenis tidak dipilih ulang melalui tab/dropdown pada isi halaman; mengikuti submenu yang sedang dibuka.

- Kartu Pendaftaran berisi daftar dan contoh form kelompok untuk jenis terkait.
- Register hanya menampilkan keanggotaan jenis terkait. Filter status Aktif/Berakhir/Semua tetap tersedia; reset mengembalikan Aktif tanpa berpindah jenis.
- Sidebar desktop serta menu mobile Admin menggunakan kelompok navigasi yang dapat dibuka/tutup. Submenu halaman saat ini ditandai aktif.
- Lima artboard pendaftaran dikelompokkan pada baris kanvas yang sama, diikuti baris lima artboard Register. Panel Kader dan keputusan K-08 tidak berubah.

## Membuka dan meninjau

Jalankan dari PowerShell jika editor belum hidup:

```powershell
node C:\Users\USER\.codex\skills\claude-design\scripts\artifact.mjs open C:\laragon\www\sikad_batibati\designs\sikad-admin
```

Gunakan kanvas untuk membandingkan layar; masuk mode Play untuk mencoba kontrol, atau edit teks/properti melalui editor. Ekspor tersedia melalui editor sesuai format yang didukungnya.

## Bukti pemeriksaan

```text
node C:\Users\USER\.codex\skills\claude-design\scripts\artifact.mjs check C:\laragon\www\sikad_batibati\designs\sikad-admin
boardCount: 28
problems: 0
exit: 0
```

Pemeriksaan bawaan memeriksa struktur kanvas/berkas. Script interaksi, tata letak hasil render, aksesibilitas browser, otorisasi backend dan tes aplikasi belum diuji. Ini tidak menandai AC aplikasi atau fase F0/F1 lulus.
