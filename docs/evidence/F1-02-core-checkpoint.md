# F1-02 - Checkpoint struktur users dan model audit

Revisi rancangan: r1, 12 November 2026. Status: checkpoint pra-implementasi r1 disetujui pengguna melalui jawaban "ok, ikuti AGENTS.md" pada 12 November 2026, sebagai jawaban atas permintaan persetujuan r1. Review hasil aktual sebelum Done disetujui pengguna pada 12 November 2026 melalui jawaban "Ya saya setujui". Persetujuan snapshot wilayah sebelumnya bukan persetujuan checkpoint ini.

## Rancangan yang dimintakan review

1. Migration baru menyesuaikan users scaffold: username string unik, kader_id nullable FK/UNIQUE, role Admin/Kader, status_aktif default false, wajib_ganti_password default true. name dipertahankan untuk kompatibilitas Filament; email nullable dan tidak dipakai autentikasi/reset. Kolom remember_token scaffold tidak diterbitkan oleh factory baru. Tidak membuat akun, seed Admin atau mengaktifkan login username/panel policy pada F1-02.
2. CHECK menegakkan Admin tanpa kader_id dan Kader wajib kader_id; FK menolak identitas hilang dan UNIQUE menolak dua akun satu Kader. Banyak Admin dengan kader_id NULL tetap sah. Tidak mengubah role menjadi Admin untuk record lama: migration menolak berjalan jika users sudah berisi record, sebelum DDL, sehingga transformasi data lama memerlukan rencana terpisah.
3. Migration audit_logs mengikuti kamus data: user_id nullable FK, snapshot aktor, aksi, entitas/id, JSON sebelum/sesudah, alasan, created_at. Model menolak UPDATE/DELETE instance melalui exception sebelum SQL, termasuk perubahan memakai forceFill agar mass-assignment bukan satu-satunya pengaman.
4. Proteksi audit instance bukan proteksi SQL/bulk-query, redaksi JSON, HMAC atau audit atomik. Semua itu tetap F1-10 dengan checkpoint tersendiri dan pembuktian akun runtime DB terbatas. Tidak memberi endpoint atau izin melihat data pada F1-02. Kasus redaction/otorisasi/locking belum dinyatakan selesai.

Rollback yang menghapus kolom/tabel dapat kehilangan data; tidak dipakai sebagai prosedur rollback produksi. Development tidak direset; migrate:fresh hanya pada db_sikad_balai_testing yang telah melewati guard. Tidak ada data pribadi, password sementara atau credential dalam fixture/checkpoint ini.

## Bukti red yang sudah dijalankan

CoreSchemaCheckpointTest memakai tabel probe f102_review_<acak>_users/kader/audit yang dibersihkan setelah tiap tes. Tidak memodifikasi tabel users aplikasi, tidak membuat akun login. AuditLog saat ini hanya stub model Artisan tanpa proteksi; pemakaian dibatasi fixture test.

Perintah: php artisan test --compact tests/Feature/CoreSchemaCheckpointTest.php

Hasil terakhir: exit 1, **6 failed (24 assertions)**, 4.97s. Kegagalan terjadi karena operasi terlarang masih diterima, bukan koneksi atau tabel hilang:

| Tes negatif | Perilaku saat ini tanpa implementasi | Expected setelah implementasi |
|---|---|---|
| Admin terkait Kader | INSERT diterima | CHECK menolak, MySQL 3819 |
| Kader tanpa identitas | INSERT diterima | CHECK menolak, 3819 |
| Identitas Kader tidak ada | INSERT diterima | FK menolak, 1452 |
| Identitas Kader sudah berakun | INSERT kedua diterima | UNIQUE menolak, 1062 |
| forceFill/save pada audit tersimpan | UPDATE diterima | LogicException; isi lama tetap |
| delete pada audit tersimpan | DELETE diterima | LogicException; row tetap ada |

Percobaan red pertama memiliki kesalahan fixture audit UPDATE (kolom updated_at belum tersedia); fixture diperbaiki dan tes diulang. Hanya hasil red terakhir di atas dipakai untuk checkpoint. Setelah persetujuan, constraint pada probe serta migration/model aktual harus diverifikasi, termasuk raw UPDATE dan kasus positif pada schema aplikasi, sebelum hasil akhir dimintakan review.

## Catatan review manusia

| Checkpoint | Reviewer | Tanggal/revisi | Hasil | Rujukan |
|---|---|---|---|---|
| Sebelum implementasi users/audit-instance | Pengguna percakapan proyek | 12 November 2026 / r1 | Disetujui; jawaban "ok, ikuti AGENTS.md" | Rancangan dan bukti red di atas; percakapan proyek |
| Sebelum Done F1-02 terkait users/audit-instance | Pengguna percakapan proyek | Implementasi b496185 / 12 November 2026 | Disetujui; jawaban "Ya saya setujui" | [Hasil kode/tes/CI dan penutupan temuan](F1-02-final-review.md); percakapan proyek |

Aturan sumber: AGENTS.md: "Tanpa checkpoint terkait, jangan mulai implementasi kritis atau menandai tugas selesai; lanjutkan pekerjaan independen yang sudah diizinkan." Pada tahap awal bagian independen dilanjutkan sambil menunggu review. Kini kedua checkpoint terkait telah disetujui dan checkbox F1-02 dicentang.

## Implementasi sesudah persetujuan r1

Struktur users/audit dan tes schema aktual sudah diimplementasikan; suite terakhir 132 passed/843 assertions setelah Pint. Temuan jalur counter audit telah direproduksi red lalu diperbaiki green dan direview ulang. [Hasil aktual untuk checkpoint terakhir](F1-02-final-review.md). Checkpoint sebelum Done telah disetujui pengguna; status menunggu implementasi pada bagian awal merupakan riwayat.
