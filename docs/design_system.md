# Design System — Filament 5 Dua Panel

**Status:** pedoman UI dengan fondasi visual disepakati pengguna pada 15 November 2026; bukan penetapan branding resmi Balai. **Rujukan bisnis:** [PRD](PRD.md).

## Acuan visual dan penerapan

Gunakan [referensi desain](../design/sikad/project/README.md) dan artboard terkait di `design/sikad/project` sebagai acuan karakter visual dan komposisi. Jika mockup berbeda dengan keputusan visual di dokumen ini, ikuti dokumen ini. Kebutuhan, kewenangan dan cakupan tetap mengikuti PRD; data sintetis dan perilaku simulasi mockup bukan kebutuhan aplikasi.

Ketentuan berikut adalah pedoman penerapan, bukan bukti bahwa tema, font lokal atau seluruh layout sudah diterapkan dan diuji. Jangan membuat dokumen `design.md` paralel yang menduplikasi spesifikasi ini.

## Warna dan permukaan

| Token semantik | Nilai | Penggunaan |
|---|---|---|
| Latar utama | `#FFFFFF` | Latar halaman |
| Primer | `#2369AF` / `rgb(35, 105, 175)` | Tombol utama, tautan, menu aktif dan indikator fokus |
| Teks utama | `#1E293B` | Judul, label dan isi |
| Teks pendukung | `#475569` | Bantuan dan metadata |
| Border | `#E2E8F0` | Pemisah dan batas permukaan; kontrol tetap perlu batas yang jelas |
| Permukaan pendukung | `#F8FAFC` | Pengelompokan informasi |

Tombol primer menggunakan teks putih. Navy `#0C2740` dari referensi boleh dipakai untuk area identitas login, dengan teks terang yang terbaca. Status berhasil, peringatan dan kesalahan memakai warna semantik Filament disertai label; jangan mengandalkan warna saja. Periksa kontras pada pasangan warna aktual, termasuk hover, disabled, error dan fokus.

## Tipografi

Gunakan `Roboto, Helvetica, Arial, sans-serif`. Sediakan Roboto sebagai aset lokal proyek, sertakan lisensinya, dan jangan bergantung pada Google Fonts atau layanan font eksternal. Fallback tetap berfungsi selama pemuatan font. Gunakan bobot 400 untuk isi, 500 untuk label/tombol, 600 untuk judul bagian dan 700 untuk judul halaman.

| Elemen | Ukuran acuan |
|---|---|
| Isi utama dan input | `1rem` (16 px) |
| Label, navigasi, tabel dan bantuan | `0.875rem` (14 px); boleh `1rem` untuk keterbacaan |
| Judul bagian | `1.25–1.5rem` (20–24 px) |
| Judul halaman desktop | `1.75rem` (28 px) |
| Judul halaman mobile | `1.5rem` (24 px) |

Nilai piksel adalah acuan pada ukuran akar browser 16 px, bukan alasan mengunci preferensi ukuran pengguna. Gunakan `rem`, tinggi baris isi/bantuan 1,5 dan judul 1,2–1,3. Jangan memakai teks penting 10–12 px hanya untuk menyerupai mockup. Ini pilihan desain proyek, bukan klaim standar ukuran font pemerintah.

## Spasi dan komponen

- Gunakan skala jarak 4/8/12/16/24/32/48 px melalui token tema/utilitas terpusat.
- Jarak label ke input 8 px, antar-field 24 px dan antar-kelompok informasi 24–32 px.
- Padding panel 24 px desktop dan 16 px mobile. Gunakan border tipis dan radius konsisten 8 px untuk kontrol serta 12 px untuk panel.
- Tinggi input dan tombol utama minimal 44 px sebagai pilihan kenyamanan proyek; kontrol ikon memiliki area sentuh yang memadai dan nama aksesibel.
- Label tetap terlihat di atas field; placeholder tidak menggantikan label. Bantuan dan error ditempatkan dekat field, tanpa menampilkan ulang rahasia.
- Tampilkan loading, hasil berhasil/gagal dan keadaan kosong dengan penjelasan yang sesuai. Pisahkan tindakan berbahaya dari tindakan rutin.

## Layout Admin dan Kader

Admin dioptimalkan untuk bekerja di komputer: sidebar terlihat pada layar lebar, tabel mudah dipindai dan form maksimal dua kolom hanya untuk field pendek yang berkaitan. Urutan konten mengikuti tugas: judul/konteks, pencarian/filter atau isian, hasil/informasi, lalu tindakan yang relevan.

Kader dioptimalkan untuk ponsel: konten satu kolom, navigasi ringkas yang dapat dibuka/tutup dan informasi pribadi tersusun vertikal. Tetap batasi fitur sesuai PRD serta feature flag; desain mobile tidak mengaktifkan panel Kader.

Pada layar sempit, sidebar menjadi menu buka/tutup, form menjadi satu kolom dan kartu tersusun mengikuti ruang. Login mengutamakan form dengan pengantar diringkas. Dialog mengikuti lebar layar dan dapat digulir. Jangan mengecilkan seluruh tampilan desktop atau mengurangi ukuran teks utama untuk memuat konten.

Untuk tabel lebar, prioritaskan kolom identitas utama dan gunakan area gulir horizontal tersendiri dengan konteks/label kolom tetap jelas. Jangan membuat seluruh halaman melebar atau menghilangkan informasi bisnis wajib. Gunakan pola kartu mobile dari referensi jika lebih sesuai untuk daftar pribadi.

## Konsistensi dan pemeriksaan visual

Terapkan token melalui tema Filament/CSS terpusat dan gunakan komponen yang sudah tersedia. Samakan tema login dan kedua panel; hindari override per halaman yang menduplikasi aturan bersama.

Periksa Admin pada desktop dan Kader pada mobile, serta akses Admin pada layar sempit. Periksa teks, batas kontrol, keyboard, fokus, label/error, status bertulisan, loading, keadaan kosong, tabel lebar dan dialog. Uji pembesaran teks/zoom 200% agar isi serta tindakan tetap dapat digunakan. Catat ukuran viewport, perangkat/browser, langkah dan hasil aktual; jangan mengklaim responsif atau aksesibel hanya dari pemeriksaan source. Pemeriksaan ini mendukung checklist MVP di bawah, bukan klaim sertifikasi formal atau kelulusan AC sebelum ada bukti.

## Teknologi dan prinsip

Gunakan **Filament 5** (Livewire, Tailwind CSS 4) untuk kedua panel. Jangan membuat komponen AdminLTE 4 / Bootstrap 5 sebagai fondasi layout. Bahasa Indonesia, responsif, aksesibilitas keyboard, kontras terjaga. Gunakan fitur tema/tokens Filament dan kustomisasi CSS terpusat seperlunya.

## Dua panel

- `/admin`: sidebar Dashboard; Master Data Wilayah, PLKB, Kader, Akun; Dallap Kartu Pendaftaran dan Register; Audit Log; Profil; Logout.
- `/kader`: Dashboard pribadi; Profil Saya; Riwayat Penugasan Saya; Ubah Password; Logout.
- Resource dan widget berbeda per panel; warna/branding dapat tetap konsisten. Jangan memperlihatkan menu yang ditunda.
- Panel `/kader` dibuat modular di balik feature flag `KADER_PANEL_ENABLED` (keputusan K-08 terbuka); desain komponennya sederhana karena Kader hanya membaca. Prioritaskan tampilan mobile untuk panel Kader.

## Pola UI

**Tanggal:** tampilan menggunakan `3 November 2026` (hari tanpa nol depan, nama bulan lengkap bahasa Indonesia, tahun empat digit), termasuk tabel/detail/riwayat/Register. Timestamp audit mempertahankan jam di zona Balai (K-10); tanggal kosong `—`. Date picker mengikuti kemampuan paket terpasang dengan label/petunjuk yang jelas; jangan mewajibkan ketikan nama bulan atau mengubah format penyimpanan DATE. Uji contoh hari/bulan berbeda agar locale konsisten, termasuk mobile.

Field opsional yang dikosongkan disimpan NULL oleh server (PRD §5); tampilkan sebagai belum diisi/tanda `—`, bukan teks literal NULL. Penanda wajib/opsional mengikuti K-02/K-03/K-06; pengosongan tidak boleh melewati alasan wajib bersyarat.

| Elemen | Ketentuan |
|---|---|
| Resource | Satu sumber data model, resource dan pages khusus panel Admin |
| Form | Create/Edit sebagai **halaman penuh**; validasi server-side, penanda wajib, feedback per kolom, field sensitif terbatas |
| List/Table | Search, filter, sort bila relevan, pagination dan state kosong; NIK dimask di daftar |
| Register Poktan | Bawaan filter status keanggotaan Aktif; opsi Aktif/Berakhir/Semua, reset kembali Aktif. Satu baris per rekaman keanggotaan sah (bukan batal); label status eksplisit, termasuk histori pada kelompok nonaktif. Tetap per jenis submenu dan baca-saja |
| Kolom Register | Nama Kader, NIK tersamar, nama kelompok, kode kelompok, Desa/Kelurahan lokasi kelompok, status keanggotaan, tanggal mulai dan tanggal akhir; akhir NULL ditampilkan `—`. Periode mengikuti rekaman keanggotaan terkait |
| Urutan Register | Bawaan nama Kader A–Z pada semua filter status/jenis; nama sama diurutkan menurut ID keanggotaan menaik agar pagination stabil |
| Detail | Infolist/read-only; tidak memunculkan tombol edit untuk role yang tidak berhak |
| Status | Label eksplisit Aktif/Nonaktif, tidak hanya warna |
| Action kritis | Konfirmasi, alasan jika perlu, transaksi serta audit dari service |
| Wilayah | Cascading provinsi/kab/kec/desa; RW/RT sesuai lokasi yang dipilih |
| Navigasi | Jenis BKB/BKR/BKL/UPPKA/PIK-R dari submenu, diverifikasi juga pada server |
| Feedback | Success, error, loading, forbidden, not found dan konflik bisnis yang informatif |

## Tema dan aksesibilitas

**Target MVP:** checklist dasar NFR-07, bukan target standar/sertifikasi formal. Uji alur utama menggunakan keyboard, fokus terlihat/tidak terjebak, label dan pesan error jelas, status dengan teks selain warna, serta tampilan responsif desktop/mobile melalui AC F-11. Catat perangkat/browser, langkah, expected/actual dan bukti sintetis; temuan yang menghalangi alur utama harus diperbaiki sebelum penerimaan. Kontras tetap diperiksa sesuai pedoman visual yang ada tanpa mengarang ambang/tingkat sertifikasi baru; perluasan ke standar formal memerlukan keputusan perubahan kebutuhan tersendiri.

- Terapkan token warna semantik dan spacing dari Filament/Tailwind, bukan variabel `--bs-*` atau kelas Bootstrap.
- Logo/branding resmi hanya jika aset dan izin tersedia.
- Uji desktop/mobile, keyboard dan focus indicator, label form, pesan validasi, serta state Livewire saat save.
- Jika butuh halaman khusus, buat Filament custom Page atau view Blade sesuai pola dua panel; jangan campur layout AdminLTE.

## Login dan username

- Setelah perubahan password sukarela berhasil, pengguna tetap masuk pada perangkat/sesi tersebut; tampilkan pemberitahuan bahwa sesi lain akun itu telah dicabut, tanpa menampilkan rahasia. ID sesi diperbarui oleh backend. Jangan memakai pesan sukses bila transaksi/audit gagal; reset/pemulihan darurat tetap meminta login ulang (FR-08).

- Form ubah password sukarela Admin/Kader memuat Password lama, Password baru (minimal 12 karakter) dan Konfirmasi password baru; nilai rahasia tidak dipertahankan di notifikasi/log. Tampilkan kesalahan validasi yang jelas tanpa mengulang nilainya. Forced change password sementara dibedakan dari perubahan sukarela sesi normal (FR-08).

- Jangan tampilkan opsi Ingat saya pada kedua panel; setelah idle 30 menit/sesi berakhir, tampilkan alur login ulang yang jelas. Backend juga menolak pemulihan remember-me, bukan hanya menyembunyikan kontrol (FR-08).

- Halaman login memakai **username**, bukan email. Sediakan tombol tampil/sembunyi password dan teks bantuan frasa sandi (minimal 12 karakter) agar mengurangi permintaan reset ke Admin.
- Bantuan form: username 3–30 karakter setelah trim spasi tepi dan huruf kecil; hanya a–z, angka, titik, garis bawah dan tanda hubung, tanpa spasi tengah. Contoh `kader.ani`, `ani_01`, `kader-02`. Kapitalisasi tidak berpengaruh pada login; tampilkan bentuk normal. Validasi backend tetap wajib tanpa pemotongan/transliterasi, dengan pesan field pada pengelolaan akun dan pesan login gagal generik (FR-08).

## Data sensitif dan Audit Log

- Detail Audit Log menampilkan telepon tersamar (maksimal 4 digit terakhir), alamat sebagai `[alamat disamarkan]` dan penanda perubahan; jangan menyediakan aksi membuka nilai lengkap dari audit. Nilai NULL (hasil normalisasi input kosong) dibedakan dari nilai terisi. Redaksi sudah dilakukan sebelum penyimpanan, bukan hanya format UI (FR-10).
- Panel Kader tidak memiliki tombol buka NIK lengkap. Profil/dashboard/riwayat sendiri hanya menerima NIK tersamar dari server (6 digit awal + 4 digit akhir, tengah disamarkan); tidak ada NIK lengkap dalam state tersembunyi. Detail/edit Admin berwenang boleh menampilkan NIK lengkap, form tambah Admin boleh menerima input baru; daftar/Register/audit tetap tersamar (K-07).

## Pilihan wilayah dan status

- Pada edit RW yang memiliki RT/referensi dan edit RT yang sudah direferensikan, induk ditampilkan baca-saja dengan alasan tidak dapat dipindah karena sudah digunakan. Jangan menyembunyikan konteks lokasi lama atau menawarkan pemindahan histori otomatis; backend tetap menolak request dimodifikasi. Data tanpa anak/referensi mengikuti validasi perpindahan FR-01.

- RT di bawah RW nonaktif tidak tersedia untuk pilihan operasional baru, meski status RT sendiri Aktif. Tampilkan status RT dan konteks RW nonaktif dengan jelas pada daftar/detail; jangan menampilkan seolah status RT telah diubah. Histori/lokasi lama tetap terbaca. Mengaktifkan RW kembali tidak otomatis mengaktifkan RT nonaktif (FR-01).
- Form RW/RT menjelaskan bahwa 1, 01 dan 001 adalah nomor sama dalam induk sama. Format dengan nol depan boleh ditampilkan; pesan duplikat menyebut nomor sudah terdaftar pada Desa/RW tersebut. RW/RT domisili Kader tetap mengikuti aturan teks domisili terpisah.

## Pembatalan dan pengakhiran

- Penugasan PLKB salah petugas/Desa dibatalkan oleh Admin dengan alasan, histori tetap berlabel Dibatalkan dan pengganti dibuat lewat alur biasa. Bedakan dari Akhiri Penugasan untuk tugas aktual (PRD FR-05).
- Keanggotaan Poktan yang salah Kader/kelompok dibatalkan melalui aksi Admin beralasan, lalu dibuat pengganti. Histori tetap berlabel Dibatalkan tanpa delete/restore; entri batal tidak muncul pada Register, termasuk filter Semua (PRD FR-04).
