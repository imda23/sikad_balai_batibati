# Performance — Sistem Informasi Balai Penyuluhan KB

**Versi:** 0.8 | **Status:** strategi dan baseline usulan; target angka bersumber dari PRD §11 K-05 dan belum disetujui instansi sebagai SLA.

## Sasaran

UI responsif pada jaringan yang wajar, query tidak bertambah linear akibat N+1, pagination efisien, dan stabil pada ukuran data Balai. Jangan menjanjikan SLA, p95 atau concurrency tanpa pengukuran dan persetujuan. Profil beban K-05 dirancang dengan ruang lebih (headroom) dibanding pemakaian nyata satu Balai; prioritaskan kebenaran data dan keamanan di atas optimasi dini.

## Target awal (sumber tunggal: PRD K-05)

p95 daftar/dashboard ≤2,5 detik; simpan ≤3 detik; HTTP 5xx <1%; 20 pengguna serentak; fixture sintetis ≥1.000 Kader, ≥200 Poktan, ≥50 PLKB, ≥10.000 audit; RPO target ≤24 jam dan RTO uji ≤8 jam. Ini **bukan SLA kontrak**. Tidak ada hasil benchmark/restore yang diklaim telah lulus; catat alat, lingkungan, dataset, jumlah sampel, tanggal dan metrik sesungguhnya setelah pengujian.

## Indikator yang diukur

| Indikator | Metode | Target |
|---|---|---|
| p50/p95 HTTP awal | Klien uji: mulai mengirim request sampai seluruh respons diterima; catat lingkungan/jaringan | K-05; bukan TTFB atau waktu server saja |
| Request Livewire (filter, pagination, save) | Batas waktu klien sama; sampel dipisah per jenis operasi dan dari request awal | K-05 |
| Waktu pembaruan tampilan browser | Uji UX terpisah: pemuatan aset, rendering dan selesai pembaruan tampilan | Catat hasil; belum ada ambang numerik tersendiri |
| Durasi handler/query server | Log/APM untuk diagnosis selisih waktu server dan klien | Pendukung diagnosis, bukan bukti p95 HTTP K-05 |
| Throughput dan concurrent users | load test staging pada hosting yang sama dengan target | profil K-05 |
| Query count per halaman | Laravel debug tooling di dev | baseline setelah implementasi |
| Durasi import wilayah dan impor data awal | log command, jumlah baris | baseline setelah dataset diverifikasi |
| Backup duration dan restore time | simulasi recovery | RTO uji K-05; wajib dibuktikan |
| Error rate | monitoring staging | 5xx <1% selama benchmark |

## Praktik implementasi

- Pagination server-side untuk daftar Kader, PLKB, Poktan, RW/RT, Audit Log.
- Index unik NIK, username, kode kelompok; index FK lokasi, status aktif, tanggal dan kombinasi filter sering digunakan; kolom generated "aktif" ikut terindeks. Detail lihat `schema_database.md`.
- Gunakan `with()`/`withCount()` untuk mencegah N+1 (termasuk relationship select Filament), pilih kolom yang diperlukan; hindari memuat seluruh referensi wilayah sekaligus (referensi nasional memiliki puluhan ribu desa): gunakan select yang dapat dicari dan cascading dengan batas hasil.
- Dashboard agregat dihitung dari query terukur; caching hanya bila ada invalidation jelas agar angka tidak stale.
- Optimalkan aset melalui build produksi, kompresi server jika tersedia, hindari plugin JS tidak perlu; perhatikan payload komponen tabel Filament.
- Audit Log dan referensi wilayah besar tidak di-render seluruhnya ke browser.

## Protokol load test

**Finalisasi skenario F7:** sebelum F7-06, petakan halaman/aksi yang tersedia, bobot operasi dalam kategori baca/tulis, data sasaran dan urutan aktivitas. Simpan profil skenario berversi dengan tanggal/revisi aplikasi serta keputusan K-08. Cocokkan dengan K-05 (target, fixture, 20 pengguna, komposisi role, 80/20, pemanasan/pengukuran dan jeda). Rincian operasi ditetapkan di F7, bukan sekarang; bila profil belum lengkap/tercatat, jangan mulai atau mengklaim benchmark lulus. Perubahan baseline perlu keputusan dan catatan perubahan tersendiri.

### Profil skenario F7 v1

Disusun 21 November 2026. Status F7-06 dan F7-11 terblokir sampai staging target siap. Keputusan tertulis K-08 masih pending Balai. Catat revisi aplikasi terpasang, keputusan K-08, status flag, identitas runtime dan versi fixture saat staging terverifikasi sebelum eksekusi.

| Aktivitas | Bobot global, Kader aktif | Bobot global, Kader ditunda tertulis | Data dan alur |
|---|---:|---:|---|
| Baca Dashboard Admin | 4% | 15% | Buka dashboard dengan agregat fixture |
| Cari Kader | 4% | 15% | Buka daftar lalu cari nama Kader sintetis |
| Filter Register | 4% | 15% | Buka Register lalu gunakan filter status |
| Filter Audit Log | 4% | 15% | Buka Audit Log lalu filter aksi |
| Paginasi daftar PLKB | 4% | 10% | Buka daftar PLKB lalu pindah halaman |
| Paginasi daftar Poktan | 0% | 10% | Buka daftar kelompok lalu pindah halaman |
| Baca Dashboard Kader | 20% | 0% | Buka dashboard milik akun uji |
| Baca Profil Saya | 20% | 0% | Buka profil milik akun uji |
| Baca Riwayat Penugasan Saya | 20% | 0% | Buka riwayat milik akun uji, sertakan akun tanpa penugasan pada fixture |
| Simpan perubahan Kader | 10% | 10% | Buka edit Kader, ubah kontak sintetis dengan nilai yang berbeda, simpan dan periksa hasil |
| Simpan perubahan PLKB | 10% | 10% | Buka edit PLKB, ubah kontak sintetis dengan nilai yang berbeda, simpan dan periksa hasil |

Siapkan ≥1.000 Kader, ≥200 Poktan, ≥50 PLKB, dan ≥10.000 audit sintetis. Alokasikan baris edit tersendiri untuk setiap Admin supaya data uji stabil. Distribusikan operasi berdasarkan bobot global lewat antrean aktivitas berbobot per fase, dengan pekerja dari role yang sesuai. Lakukan login sebelum pemanasan dan gunakan sesi per akun. Gunakan generator acak berseed untuk urutan aktivitas dan jeda seragam independen 2–5 detik sesudah setiap aktivitas. Catat seed, versi alat, jumlah aktivitas dan jumlah sampel HTTP per operasi serta fase. Pertahankan durasi fase, termasuk ketika sebuah aktivitas gagal.

**Prasyarat:** F7-11 selesai sebelum F7-06. Staging pada hosting target memakai aplikasi/DB/kredensial/storage terpisah dari produksi dan fixture sintetis K-05. Catat runtime, resource hosting, versi aplikasi, konfigurasi serta perbedaannya dengan produksi. Verifikasi isolasi dan smoke test panel/Livewire. Jika hosting belum tersedia, benchmark staging berstatus blocked, bukan passed dari hasil lokal. Tidak ada data nyata untuk benchmark F7.

**Komposisi role:** 5 Admin + 15 Kader saat panel Kader aktif; 20 Admin saat panel ditunda tertulis K-08 dan flag mati (K-05). Catat keputusan/flag dan akun sintetis yang digunakan. Kader hanya membaca data sendiri; semua perubahan data dijadwalkan pada Admin. Bobot 80/20 tetap berdasarkan aktivitas global, bukan jumlah pengguna; alat uji harus menjadwalkannya tanpa melanggar role. K-08 yang belum diputuskan tidak otomatis membenarkan profil 20 Admin karena penundaan.

**Durasi dan pemisahan fase:** ikuti K-05: pemanasan 5 menit, kemudian pengukuran 15 menit dengan 20 pengguna serentak. Tag/simpan sampel menurut fase; hanya fase pengukuran dipakai menghitung p50/p95 dan rasio 5xx penerimaan. Tetap laporkan error pemanasan. Catat waktu mulai/akhir tiap fase, jumlah sampel per operasi, kondisi cache awal serta perubahan lingkungan. Jangan mencampur sampel atau menghapus kegagalan untuk memenuhi target. Ini baseline pengujian, bukan SLA.

**Jeda antaraktivitas:** tiap pengguna menunggu jeda acak seragam 2–5 detik setelah aktivitas selesai, baik sukses maupun gagal, sebelum memulai aktivitas berikutnya; berlaku pada pemanasan dan pengukuran. Catat algoritme/seed acak. Jeda berada di luar waktu respons HTTP/Livewire dan tidak memperpanjang fase pengukuran 15 menit; jangan memasukkannya ke p50/p95 atau menganggapnya pengganti cooldown K-01.

**Campuran aktivitas:** satu profil gabungan berbobot 80% aktivitas baca dan 20% perubahan data (K-05), dengan total 20 pengguna serentak. Persentase berdasarkan jumlah aktivitas bisnis, bukan pengguna/request; satu aktivitas dapat menghasilkan beberapa request. Jadwalkan aktivitas menurut bobot 80/20 dan laporkan jumlah terjadwal/dicoba/berhasil/gagal per kategori, termasuk kegagalan, tanpa membuang hasil untuk menyesuaikan proporsi. Baca/tulis berjalan dalam fase sama, latency request tetap per jenis operasi. Pembagian operasi dalam kategori difinalkan pada F7 sebelum eksekusi sesuai profil skenario berversi. Hanya Admin melakukan mutasi; skenario Kader hanya bila flag aktif dan scoped ke data sendiri.

1. Tentukan data sintetis mendekati volume aktual setelah survei Balai.
2. Uji login, daftar Kader, daftar kelompok, Register, dashboard dan perpindahan penugasan, dan impor data awal.
3. Catat p50/p95 dari klien uji, mulai mengirim request sampai seluruh respons diterima, per request awal/jenis aksi Livewire. Sertakan jaringan, alat dan definisi metrik; jangan menggantinya dengan TTFB atau durasi APM server, dan jangan mencampur kelompok sampel. Catat error rate, CPU/memori serta query lambat sebagai metrik terkait. Waktu rendering/aset/pembaruan UI diperiksa terpisah dari target HTTP K-05.
4. Bandingkan baseline sebelum/sesudah optimasi; jangan mengklaim lebih cepat sebelum benchmark.
5. Tetapkan target terukur bersama instansi dan kemampuan hosting sebelum go-live.

## Catatan

Profil kapasitas dan RPO/RTO memakai baseline uji K-05 sampai ada perubahan tercatat; angka tersebut bukan SLA. Browser sasaran mengikuti K-05: dua versi mayor terbaru Chrome, Edge, Firefox dan Safari, dengan tampilan desktop/mobile responsif. Perangkat minimum dan komitmen uptime masih menunggu konfirmasi Balai/provider. Jangan menganggap nilai rekomendasi tool sebagai komitmen Balai.
