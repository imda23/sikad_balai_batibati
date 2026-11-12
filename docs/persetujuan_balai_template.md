# Berita Acara Persetujuan dan Penetapan Penanggung Jawab

**Templat v0.8** — contoh kosong ini bukan bukti G0. Berita acara yang telah dilengkapi, ditandatangani dan diverifikasi sesuai PRD §16.1 menjadi bukti gerbang **G0** sebelum pemrosesan data pribadi nyata. F0-11 hanya membuktikan permintaan telah disampaikan. Pelengkapan persetujuan dilakukan melalui kanal administratif berizin; jangan menyalin data pribadi atau dokumen bertanda tangan ke repo/fixture/log/percakapan. Jangan mengisi nama atau tanggal karangan.

## 1. Para pihak
| Peran | Nama | Jabatan | Kontak |
|---|---|---|---|
| Pejabat Balai pemberi persetujuan | | | |
| Penanggung jawab Balai (data, UAT, serah terima) | | | |
| Pemegang kredensial hosting/domain (instansi) | | | |
| Penanggung jawab teknis lanjutan pasca serah terima | | | |
| Pengembang pelaksana | | | |

## Draf pesan pengantar permintaan (F0-11)

Draf ini siap disalin ke kanal administratif Balai; belum menjadi bukti pengiriman atau persetujuan. Tanggal kirim dicatat setelah pengiriman sebenarnya.

> Yth. pihak Balai Penyuluhan KB Kecamatan Bati-Bati,
>
> Untuk pengembangan Sistem Informasi Balai sesuai PRD v0.8, mohon penelaahan dan pengisian Berita Acara Persetujuan dan Penetapan Penanggung Jawab terlampir. Cakupan wilayah yang telah dikonfirmasi untuk pengembangan adalah seluruh 14 desa di Kecamatan Bati-Bati, Kabupaten Tanah Laut, Kalimantan Selatan (kode kecamatan 63.01.05).
>
> Mohon menetapkan pihak pemberi persetujuan, penanggung jawab data/UAT/serah terima, pemegang kendali hosting/domain, serta penanggung jawab pemeliharaan. Mohon meninjau ruang lingkup MVP dan mencatat status keputusan K-01 sampai K-11, termasuk kebutuhan panel Kader (K-08), zona waktu (K-10), dan usulan tambahan retensi backup (K-11). Hosting belum dipilih dan perlu ditindaklanjuti bersama.
>
> Berita acara yang telah dilengkapi dan ditandatangani disampaikan melalui kanal administratif berizin. Selama persetujuan belum lengkap dan diverifikasi, pengembangan menggunakan data sintetis. Mohon belum mengirim data pribadi Kader/PLKB, kredensial, atau data awal nyata untuk dimasukkan ke sistem.
>
> Terima kasih.

Lampiran yang disampaikan melalui kanal berizin: template berita acara ini dan PRD v0.8 yang sedang berlaku. Jangan mengisi identitas/tanda tangan pada salinan template di repository.

### Catatan bukti pengiriman yang aman

Setelah benar-benar dikirim, catat hanya tanggal aktual, jenis kanal, ID rujukan bukti non-rahasia di penyimpanan berizin, dan status pemeriksaan. Jangan menyimpan isi percakapan pribadi, nama/kontak, dokumen bertanda tangan, kredensial, atau tautan dengan token akses di Git. Draf siap kirim tidak cukup untuk mencentang F0-11. Jawaban atau berita acara lengkap dinilai terpisah pada G0.

## 2. Ruang lingkup yang disetujui
- Ruang lingkup MVP sesuai PRD v0.8 §3 (Admin dan Kader; wilayah, PLKB, Kader, penugasan, kelompok, Register read-only, dashboard, audit).
- Di luar MVP: Yan KB, Laporan Internal Kantor, laporan Poktan/Dallap, ekspor/cetak, integrasi SIGA real-time.
- Kecamatan operasional: ______ (kode: ______). Zona waktu: ______.

## 3. Keputusan yang diterima/ditolak
| Keputusan | Diterima / Diubah / Ditolak | Catatan |
|---|---|---|
| K-01 pembatasan login | | |
| K-02 validasi PLKB | | |
| K-03 validasi kelompok | | |
| K-04 aturan tanggal penugasan | | |
| K-05 target nonfungsional | | |
| K-06 field wajib Kader | | |
| K-07 hak Kader (baca-saja) | | |
| **K-08 panel Kader di MVP** | Opsi A (tetap) / Opsi B (tunda) | |
| K-09 impor data awal | | |
| K-10 zona waktu | | |
| K-11 retensi backup tambahan | | |

## 4. Data pribadi
- Balai bertindak sebagai pengendali data; pengembang sebagai pelaksana teknis atas arahan Balai.
- Pihak yang berwenang menyediakan data awal: ______. Data nyata baru diserahkan setelah berita acara ini ditandatangani.
- Telaah hukum pelindungan data pribadi oleh Balai: sudah / belum dilakukan (tanggal: ______).

## 5. Kepemilikan dan biaya
- Hosting, domain, data dan kredensial dimiliki dan dikendalikan instansi. Penanggung jawab pembayaran/perpanjangan: ______.
- Pemeliharaan setelah serah terima ditangani oleh: ______ (cakupan, kontak).

## 6. Tanda tangan
| Pihak | Nama | Tanda tangan | Tanggal |
|---|---|---|---|
| Pejabat Balai | | | |
| Penanggung jawab Balai | | | |
| Pengembang pelaksana | | | |
