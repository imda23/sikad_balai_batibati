# Security — Sistem Informasi Balai Penyuluhan KB

**Versi:** 0.8 | **Status:** baseline kontrol keamanan; konfigurasi produksi wajib diuji. Nilai ambang (limiter, durasi) berada di PRD §11 dan dibaca dari konfigurasi; dokumen ini tidak menyalinnya.

## Model ancaman

Aset: NIK, data domisili, kontak Kader/PLKB, riwayat tugas, akun, database dan backup. Ancaman utama: akses silang role/IDOR (termasuk manipulasi state Livewire), kebocoran rahasia, brute-force login, SQL injection, CSRF, XSS, perubahan histori tanpa audit, backup terbuka, kebocoran PII lewat log/audit, dependensi rentan.

## Autentikasi dan sesi

- Setelah perubahan password sukarela commit bersama audit, regenerasi ID sesi yang melakukan perubahan dan cabut semua sesi lain akun terkait (FR-08). ID sesi lama tidak berlaku; sesi pengguna lain tidak terdampak, idle 30 menit dan larangan remember-me tetap berlaku. Validasi/audit gagal tidak memicu revokasi; pembersihan storage pascacommit gagal tidak boleh membuka akses sesi lain/ID lama. Reset/pemulihan darurat tetap mewajibkan login baru, bukan memakai pengecualian sesi sukarela ini.

- Pada ubah password sukarela di sesi normal, Admin/Kader wajib memverifikasi password lama, password baru minimal 12 karakter dan konfirmasi (FR-08). Scope akun dari autentikasi, tolak pemalsuan ID akun/Livewire dan input kosong/salah tanpa mutasi atau log rahasia. Forced change password sementara tetap alur tersendiri; hak Kader atas identitas/kontak tidak bertambah.

- Recovery Admin darurat mengikuti persetujuan offline FR-08; setelah commit akun+audit, cabut semua sesi lama akun itu di seluruh perangkat tanpa mencabut sesi pengguna lain. Password lama ditolak; login baru memakai password sementara lalu forced change sebelum fitur/Livewire. Sesi lama tidak boleh sekadar diarahkan ke form ganti password: revokasi harus memblokirnya walau pembersihan storage sesi pascacommit gagal. Audit gagal berarti rollback tanpa pencabutan sesi; rahasia tidak masuk log/berita acara/remember-me.

- Opsi Ingat saya/remember-me dinonaktifkan pada Admin dan Kader (FR-08), bukan sekadar disembunyikan. Login tidak menerbitkan autentikasi persisten; cookie/token remember-me tidak dapat memulihkan sesi, termasuk request dimodifikasi. Sesi berakhir/idle 30 menit mewajibkan login ulang dengan kredensial; logout/reset/nonaktif tetap mencabut akses sesuai kebijakan.

- **Username (FR-08):** trim spasi tepi lalu huruf kecil, simpan/tampilkan hasil 3–30 karakter ASCII `a-z`, `0-9`, `.`, `_`, `-`. Satu fungsi normalisasi/validator dipakai provisioning/create/update/unique/login/limiter dua panel, termasuk akun tidak dikenal. Tolak spasi tengah/aksen/emoji/karakter atau panjang invalid tanpa penghapusan/transliterasi/pemotongan. Variasi kapital/spasi tepi tidak boleh membuat akun/counter baru; pesan login invalid tetap generik dan tercakup limiter IP K-01. Password tidak mengikuti normalisasi, whitelist atau batas panjang username.
- Hanya Admin/Kader; tidak ada registrasi publik atau akun PLKB. Login memakai **username**; tidak ada reset password via email.
- Username unik bukan NIK; password minimum 12 karakter tanpa aturan komposisi rumit (anjurkan frasa sandi, sediakan tombol tampil/sembunyi), di-hash dengan fasilitas Laravel; jangan pernah log plaintext.
- Password sementara acak, tampil sekali, disampaikan secara aman (kanal belum ditetapkan, lihat DG-4), wajib diganti; reset oleh Admin mencabut sesi lama.
- Idle timeout 30 menit; regenerasi session ID saat login; cookie secure/httpOnly/sameSite sesuai lingkungan HTTPS.
- Akun Kader nonaktif tidak dapat login dan sesi aktif dicabut; status tugas tidak otomatis mengubah status akun.
- **Rate limiting K-01** (PRD §11): dua pembatas bersamaan, per username ternormalisasi dan per IP; login sukses menghapus counter username itu, bukan counter IP. Jangan bocorkan apakah username terdaftar. Berlaku pada **kedua halaman login Filament**; periksa rate limit bawaan Filament agar konsisten.
- Cooldown K-01 berakhir pada waktu tetap dari awal blokir; percobaan selama blokir tidak memperpanjangnya, termasuk lintas panel. Pembatas identitas/IP independen: cooldown yang selesai hanya mereset penghitung pembatas tersebut; akses tetap ditolak jika pembatas lain masih aktif. Kegagalan sebelum/selama blokir tidak boleh langsung memblokir ulang pembatas yang cooldown-nya selesai.
- Penghitung K-01 memakai jendela tetap 15 menit sejak kegagalan pertama tiap kunci identitas/IP, tanpa menggeser akhir akibat kegagalan berikutnya. Tepat pada expiry, hitungan lama kedaluwarsa; kegagalan baru memulai jendela baru. Ambang yang tercapai memulai cooldown tersendiri dari waktu ambang tercapai, tidak dipotong expiry jendela hitung. Percobaan selama cooldown tidak membuka jendela baru untuk pembatas itu; login sukses hanya mereset pembatas identitas.
- **Autentikasi dua faktor untuk Admin (P1):** verifikasi dukungan Filament 5 pada F1-16 dan aktifkan bila memungkinkan; Admin memegang seluruh PII.

## Otorisasi

- Route dan aksi Admin dijaga middleware + policy backend, bukan sekadar sembunyikan menu.
- **K-07:** Kader hanya membaca profil/riwayat/dashboard sendiri dan mengubah password sendiri; tidak dapat mengubah identitas/kontak. Seluruh query Kader scoped ke `auth()->user()->kader_id`.
- Dallap Register dan Audit Log read-only; Kader dilarang mengakses keduanya.
- Akun Admin baru tidak dibuat lewat UI. Pemulihan Admin darurat mengikuti persetujuan offline dan prosedur teknis terbatas.
- Feature flag `KADER_PANEL_ENABLED` (K-08): bila mati, rute/panel Kader tidak tersedia dan role Kader ditolak.

## Validasi dan integritas

- Integritas users.role/kader_id wajib backend + CHECK DB, FK dan UNIQUE (FR-08/skema §4.13); Admin harus NULL, Kader wajib identitas valid yang belum berakun. Constraint tetap berlaku saat flag mati dan tidak memberi izin create Admin/ubah role/pindah ownership lewat request. Verifikasi MySQL nyata dan otorisasi negatif.

- Hierarki lokasi kelompok wajib dilindungi backend dan composite FK/CHECK database (PRD FR-06, skema §6.3): RW harus sesuai Desa, RT sesuai RW dan RT terisi mensyaratkan RW. RW/RT tetap opsional; validasi status aktif/kecamatan tetap server-side, bukan diasumsikan dijamin FK. Uji raw INSERT/UPDATE pada MySQL nyata.

- Tolak manipulasi induk RW/RT yang sudah direferensikan, termasuk histori/nonaktif/batal dan RW dengan RT anak, melalui HTTP/Livewire/service/command impor yang tersedia (FR-01). Validasi backend wajib; FK RESTRICT/field disabled bukan pengganti. Penolakan tidak boleh memindahkan relasi atau menghasilkan perubahan parsial.

- Field opsional kosong/hanya whitespace dinormalisasi ke NULL pada backend lintas jalur, bukan hanya middleware HTTP (PRD §5). Omission update parsial mempertahankan nilai, pengosongan eksplisit menjadi NULL; 0/false dan password/rahasia tidak ikut aturan teks kosong. Field wajib/wajib bersyarat kosong tetap ditolak. Audit memakai nilai domain setelah normalisasi.

- Pemilihan RT untuk entri operasional baru harus memvalidasi status aktif RT dan RW induknya di backend, termasuk ID yang dipalsukan lewat HTTP/Livewire (FR-01). Menyembunyikan pilihan RT tidak cukup; histori lama tetap dapat dibaca sesuai otorisasi.
- Pembatalan penugasan PLKB hanya Admin beralasan dengan pemeriksaan HTTP/Livewire, lock PLKB lalu Desa dan audit atomik; gagal audit rollback. Histori batal tidak dapat ditimpa relasinya/dihapus/dipulihkan (PRD FR-05).
- Pembatalan keanggotaan Poktan hanya oleh Admin dengan alasan wajib; otorisasi server pada HTTP/Livewire, lock Kader lalu kelompok, audit atomik dan rollback jika audit gagal. Entri batal tidak dapat dihapus/dipulihkan atau diganti relasinya; pengganti memakai alur biasa (PRD FR-04).
- Validasi server-side (FormRequest/schema Filament dan Services); unique NIK/username/kode; validasi lokasi berjenjang, status aktif, rentang tanggal, alasan perubahan.
- Gunakan query parameterized Eloquent/Query Builder, Blade escaped output, CSRF middleware, upload dibatasi jika kelak ditambahkan (tidak termasuk MVP).
- Transaksi dan locking untuk pergantian penugasan; hindari penghapusan cascading pada histori.
- Jangan mengekspos stack trace, `.env`, atau database dump di produksi; `APP_DEBUG=false`.
- NIP PLKB nullable-unique; kode SIGA string unik ≤100 termasuk nol di depan; perubahan identitas sensitif membutuhkan alasan dan audit.

## Audit dan privasi

- HMAC NIK memakai rahasia khusus audit terpisah dari APP_KEY/kunci backup/password (FR-10), disimpan dalam konfigurasi rahasia di luar repo/DB audit/log/percakapan. Tidak ada fallback APP_KEY; kunci hilang/tidak valid menggagalkan mutasi yang memerlukan HMAC dan rollback audit wajib. Metadata hanya memuat ID versi kunci non-rahasia. Serah terima dan pemulihan oleh Balai mencakup kunci audit; rotasi/retensi versi lama dirinci sebelum produksi tanpa menulis ulang histori audit.

- Telepon/alamat Kader, PLKB dan kelompok/ketua tidak boleh tersimpan lengkap dalam audit (FR-10). Redaksi server sebelum INSERT: telepon paling banyak 4 digit terakhir (kurang dari 4 digit disamarkan seluruhnya), alamat terisi `[alamat disamarkan]`; bedakan NULL (termasuk input kosong setelah normalisasi)/terisi. Simpan penanda `berubah` yang dihitung sebelum masking; cegah nilai asli masuk metadata/alasan bebas/pesan audit/log/pelacak error. NIK tetap memakai aturan tersamar + HMAC tersendiri.
- NIK profil Kader sendiri tetap tersamar, termasuk dashboard/riwayat dan seluruh HTML/respons/state Livewire panel Kader; jangan memuat NIK lengkap dalam properti tersembunyi atau mengandalkan masking CSS. Format 6 digit awal + 4 digit akhir, bagian tengah disamarkan. NIK lengkap hanya pada detail/edit Admin berwenang, dengan pengecualian input baru di form tambah Admin; daftar/Register/audit tetap tersamar (PRD K-07).
- Mutasi kritis gagal bila audit wajib gagal (FR-10): tulis domain dan audit sinkron pada transaksi/koneksi DB yang sama, tanpa fallback sukses tanpa audit. Termasuk koreksi identitas/kode, seluruh perubahan penugasan/keanggotaan, akun dan impor. Password sementara hanya ditampilkan setelah commit; jangan melakukan pencabutan sesi/notifikasi sebelum commit. Tangani kegagalan efek eksternal pascacommit secara eksplisit; status/forced change diperiksa tiap request, termasuk Livewire.
- Audit actor, aksi, record, timestamp, alasan, old/new bila relevan; hindari password, token, secret dan dump PII yang tidak perlu.
- **NIK pada audit disimpan tersamar** (6 digit awal + 4 digit akhir) disertai hash HMAC berkunci; NIK lengkap tidak masuk log audit (retensi ≥2 tahun).
- Audit Log read-only di UI, model/service dan database wajib: batasi akun runtime ke INSERT/SELECT pada audit_logs tanpa UPDATE/DELETE/DDL/kemampuan menonaktifkan pengaman, atau trigger setara yang terbukti menolak mutasi runtime (FR-10). Kredensial migration/restore/pemeliharaan terpisah dan tidak tersedia bagi aplikasi; verifikasi kemampuan hosting sejak F0-09. Tidak ada fallback model-only tanpa keputusan; audit bukan pengganti backup atau proteksi terhadap DBA berwenang penuh.
- NIK disamarkan di daftar; ekspor data sensitif tidak tersedia kecuali disetujui kemudian.
- Log aplikasi dan pelacak error difilter agar tidak memuat nilai NIK, password, token atau isi form sensitif.
- F1-15: handler pelaporan exception hanya mencatat pesan tetap, jenis exception, file dan baris; pesan mentah, trace/argumen, request serta context exception tidak diteruskan. Feed JSON channel `errors` tetap melewati penyaring log F1-10. Log eksplisit wajib memakai pesan tetap/metadata teknis tanpa dump form atau PII bebas; redaksi bukan pendeteksi semua nama/email dalam teks. Aktivasi collector/monitor target dan bukti alert tetap F7/F8; prosedur ada pada deployment guide.
- Data uji sintetis; GitHub private, `.gitignore` melindungi `.env`, dump, backup, berkas CSV impor, file credential.
- **Privasi (PRD §16.2):** inventaris data pribadi, tujuan, akses, retensi, peran pengendali (Balai) dan pelaksana teknis (developer), prosedur insiden, dan penelaahan hukum oleh Balai (termasuk UU No. 27 Tahun 2022). Data nyata hanya setelah G0.

## Hosting, backup dan rantai pasok

- HTTPS wajib; least-privilege akun database dan hosting; akses administratif dengan MFA jika didukung vendor.
- Backup harian terenkripsi, retensi sesuai NFR-04 (dan usulan K-11), disimpan terpisah, akses dibatasi; log sukses/gagal dan uji restore berkala.
- Rahasia enkripsi backup disimpan terpisah dari backup, dan dapat diakses pihak instansi yang berwenang saat recovery.
- `composer audit` dan pembaruan dependensi otomatis di CI; kebijakan patch keamanan Laravel/Filament/PHP didokumentasikan di runbook pemeliharaan (PRD §16.3).
- Header keamanan dasar (HSTS, X-Content-Type-Options, frame protection) diperiksa di hosting target.

## Security acceptance tests

Review manusia atas rancangan/tes negatif dilakukan sebelum implementasi area kritis; review kode/tes/bukti hasil dilakukan sebelum tugas selesai. Simpan identitas reviewer, tanggal, revisi, temuan/penutupan dan rujukan bukti aman; perubahan material ditinjau ulang. Review AI dan review konsolidasi F7 tidak menggantikan checkpoint awal (PRD §15.2).

1. Kader A tidak dapat melihat/edit Kader B via URL atau parameter ID, termasuk state/aksi Livewire yang dimodifikasi.
2. Non-Admin mendapat 403 pada seluruh endpoint master, register, audit.
3. Akun nonaktif dan sesi lama ditolak.
4. Password sementara harus diganti; reset tidak mencetak password ke log.
5. CSRF dan input XSS/SQLi ditangani; error produksi tidak bocorkan konfigurasi.
6. Aksi sensitif diaudit dan rollback transaksi tidak meninggalkan data parsial.
7. Restore backup diuji tanpa membuka data produksi ke lingkungan tidak aman.
8. Audit tidak memuat NIK lengkap/password; audit tidak dapat diubah/dihapus dari aplikasi.
9. Kader tidak dapat mengubah identitas/kontak sendiri (K-07).
10. Limiter K-01 berlaku pada kedua halaman login; tidak ada enumerasi akun.

## Kebijakan yang masih menunggu keputusan

Kanal penyerahan password sementara, penanggung jawab pemulihan darurat, retensi tambahan selain Audit Log (K-11 usulan), dan keputusan K-08 perlu didokumentasikan bersama instansi sebelum produksi. Delegasi pengembangan tidak mengesampingkan kepemilikan data, kredensial dan proses UAT oleh instansi.

## Implementasi keamanan password F1-07

Rancangan r1 dan r1b disetujui pengguna pada 13 November 2026. Action perubahan password sendiri memakai policy, validasi server, User row lock dan satu PDO transaksi untuk password/forced flag/audit. Save atau audit create yang dibatalkan event diperlakukan sebagai kegagalan, bukan sukses. Sesi pelaku dirotasi/persist/read-back hanya sesudah commit; stamp HMAC kredensial pada setiap HTTP/Livewire menolak sesi lain/ID lama walau cleanup gagal. Payload rahasia tidak dikembalikan pada snapshot, flash, notifikasi, audit atau log.

Hash baru Argon2id native mendukung frasa sandi panjang tanpa pemotongan bcrypt 72 byte. Verifikasi bcrypt lama tetap tersedia; auto-rehash login sengaja dimatikan karena dapat menimpa perubahan password dari model lama yang tertahan setelah validasi. Konversi hash melalui action yang dikunci/diaudit. [Bukti hasil dan batas](evidence/F1-07-final-review.md); review akhir manusia disetujui pengguna pada 13 November 2026; F1-07 selesai. Ini tidak menutup login/idle/remember-me F1-08, throttle F1-09, general audit F1-10 atau operasional/G0.

## Implementasi login dan sesi F1-08

Rancangan r1 disetujui pengguna 13 November 2026. Login native Filament bersama memakai Username::validated, password tidak ditrim, error generik dan tidak memuat rahasia di respons/snapshot. SessionOnlyGuard menolak recaller dan remember=true, mempertahankan HMAC stamp serta menghapus token legacy pada logout. Login sukses membutuhkan bukti read-back penyimpanan sesi; kegagalan persistence mengakhiri autentikasi.

EnsureActiveSession persistent berprioritas sebelum Authenticate memakai fresh write-PDO User dan timestamp server; >=1800 detik, baseline hilang/invalid/masa depan ditolak. Akun nonaktif teramati mengosongkan payload semua sesi akun sebelum best-effort delete; akun lain tetap aktif. Pengosongan payload DB gagal mengembalikan 503 dan mengakhiri sesi request, bukan klaim durable revoke. Service status F6-05 tetap harus mengikat revokasi/audit/status, termasuk transisi tanpa request. [Hasil aktual, temuan dan batas](evidence/F1-08-final-review.md); checkpoint akhir manusia disetujui pengguna pada 13 November 2026; F1-08 selesai. K-01/HTTPS operasional/general audit/G0 tetap tugas terkait.

## Implementasi throttle F1-09

R1 disetujui pengguna 13 November 2026. LoginThrottle bersama menggunakan config K-01 (5 identitas/30 IP, window900/cooldown900), dua lock database urut dan key HMAC tanpa nilai mentah. Hit gagal membuka window tetap; cooldown berdiri sendiri dari waktu ambang tercapai. Sukses persistensi hanya menghapus identitas; retry blocked tidak menambah hit atau memperpanjang expiry. Input invalid tetap dihitung IP, pesan tidak mengungkap akun/pembatas.

Transaksi dua counter/deletion/read-back memakai PDO terpin dan memeriksa koneksi data/lock bebas outer transaction. State/config/cache/lease/put/forget/release gagal menolak autentikasi; kegagalan cache sesudah persistensi login mencabut sesi. Native limiter authenticate hanya dilewati dalam wrapper K-01. [Bukti aktual dan batas](evidence/F1-09-final-review.md); checkpoint akhir manusia F1-09 disetujui pengguna pada 13 November 2026; tugas selesai. Penghapusan cache/rotasi APP_KEY mempengaruhi state/namespace dan perlu prosedur operasional; general audit/NIK/HTTPS/MFA tetap tugas terkait.
