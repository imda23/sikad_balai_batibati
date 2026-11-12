# F1-05 - Hasil aktual untuk checkpoint akhir manusia

Tanggal: 13 November 2026. Branch: fase/F1-05-policies.
Status: checkpoint akhir disetujui pengguna pada 13 November 2026; F1-05 selesai dan checkbox dicentang.

## Dasar dan persetujuan

Pengguna menjawab "lanjut" langsung atas pertanyaan persetujuan [rancangan r1 dan tes negatif](F1-05-policy-checkpoint.md). Dicatat sebagai persetujuan pra-implementasi pada 13 November 2026, bukan persetujuan otomatis atas hasil akhir berikut. Rujukan: AGENTS.md, PRD tabel role/FR-02 sampai FR-10 terkait, K-07/K-08, architecture/security dan tasks F1-05. Tidak mengubah PRD/schema_database, dependency, tabel atau gerbang G0.

## Implementasi untuk direview

- AppServiceProvider mendaftarkan seluruh 14 model inti secara eksplisit ke enam policy. Policy dibagi menurut hak: default deny, read-only Admin (referensi nasional dan audit), pemeliharaan Admin, identitas Kader, riwayat dan User. Tidak ada wildcard Admin yang membolehkan semua operasi.
- Gate before menolak guest, policy/method/ability yang tidak didefinisikan atau method internal yang tidak callable. Method policy publik tetap mendapat prioritas sesuai resolusi Laravel. Jika hanya named Gate yang terdaftar, aktor harus sah dan callback terdaftar dijalankan secara eksplisit: hasil Response dipertahankan, hanya boolean true membolehkan; false/NULL/nilai lain menolak. Tidak ada Gate::inspect rekursif dari before. Named Gate test-only tidak ditambahkan sebagai ability production.
- AccountAuthorization membaca ulang ID/role/kader_id akun aktif pada koneksi model yang sama, memakai original primary key dan menolak primary key yang diubah di memori. Kader membutuhkan flag boolean true serta identitas yang benar-benar ada. Helper tidak memakai cache izin positif atau role/ownership dari input. Kolom password tidak dipilih untuk konteks akses.
- Scope visibleTo pada Kader, PenugasanKaderWilayah dan KeanggotaanPoktan: Admin sah dapat membaca cakupannya; Kader hanya record dengan ID/kader_id miliknya dari DB terkini; guest/akun invalid/nonaktif/flag mati menghasilkan query kosong. Scope bersifat named, bukan global, sehingga query domain/importer tidak berubah diam-diam.
- Admin tidak memperoleh hak mutasi audit atau referensi nasional. Kader tidak memperoleh hak master/mutasi identitas/kontak. Riwayat tidak mempunyai generic update/delete; bulk/force-delete/restore/reorder yang tidak diminta ditolak.
- Delete pada RW/RT/PLKB/Kader/kelompok hanya diizinkan bagi Admin jika record tersimpan tidak memiliki dependensi yang dilarang, termasuk histori batal/berakhir atau akun nonaktif. Pemeriksaan memakai keadaan DB, bukan relasi cache atau status aktif saja; service domain tetap harus memeriksa ulang saat mutasi dan DB FK tetap berlaku.
- UserPolicy membedakan profil sendiri, pengelolaan akun Kader dan akun Admin lain. Generic create/delete User dan perubahan role tidak diizinkan. Ability changePassword hanya untuk akun sendiri; createKaderAccount hanya untuk Admin dan identitas tersimpan yang belum berakun. Ini izin saja, tanpa membuat akun atau mengubah password pada F1-05.

canAccessPanel F1-04 tidak diubah. Tidak menambah Resource, endpoint bisnis, menu, transaksi mutasi, akun operasional atau data nyata.

## Tes yang benar-benar dijalankan

| Perintah/tahap | Hasil aktual |
|---|---|
| PolicyFoundationCheckpointTest sebelum implementasi | 42 failed, 2 passed/131 assertions, exit 1, 22.05s |
| Sesudah Pint bersama PanelAccessCheckpointTest dan PanelFoundationTest sebelum implementasi | 42 failed, 46 passed/407 assertions, exit 1, 37.85s |
| PolicyOwnershipTest sebelum isi perilaku helper/policies/scopes | 38 failed/145 assertions, exit 2, 20.35s; termasuk scope yang belum tersedia dan policy stub belum berperilaku |
| PolicyFoundationCheckpointTest + PolicyOwnershipTest sesudah implementasi awal | 82 passed/365 assertions, exit 0, 35.32s |
| Suite penuh awal sebelum tambahan review | 336 passed/1766 assertions, exit 0, 98.29s; belum mencakup named Gate fallback |
| PolicyOwnershipTest --filter=named_gate saat reproduksi temuan review | 8 failed, 2 passed/52 assertions, exit 1, 16.53s |
| Filter named_gate setelah perbaikan | 10 passed/52 assertions, exit 0, 13.98s |
| php vendor/laravel/pint/builds/pint --dirty --format agent terakhir | result passed, exit 0; run sebelumnya merapikan import/format |
| php artisan test --compact sesudah perbaikan dan formatter terakhir | **346 passed (1818 assertions)**, exit 0, 82.39s |

Keluaran terminal dibatasi Select-Object -Last dengan exit $LASTEXITCODE mempertahankan status runner. Semua tes database memakai MySQL testing dan guard environment testing/driver mysql/nama DB db_sikad_balai_testing sebelum reset. Fixture sintetis; tidak menjalankan migration development/staging/produksi. Assertions mencakup guard/setup, bukan jumlah aturan bisnis. Paket terpasang diverifikasi: Laravel 13.39.0, Filament 5.11.1, Livewire 4.4.8, PHPUnit 12.5.43.

## Cakupan yang dibuktikan

Registry 14 model; izin Admin positif dan larangan Admin terhadap audit/referensi/akun Admin lain; own/other identity dan history; actor/target primary key yang diubah di memori; actor role/status/identitas stale; target akun yang berubah menjadi Admin di DB; record hilang; scope guest/nonaktif/flag mati; pemalsuan owner history; delete induk dengan RT/kelompok/riwayat batal/berakhir/akun nonaktif; account-permission untuk identitas belum berakun; default deny unknown policy/method dan bulk abilities.

Tambahan named Gate membuktikan false/Response::deny/NULL tetap ditolak untuk Admin dan Kader, callback positif benar-benar dieksekusi sekali per check, callback class@method mengikuti keputusan penolakan, aktor nonaktif tidak menjalankan callback, dan named delete yang membolehkan tidak menimpa larangan policy AuditLog.

Suite penuh tetap memuat HTTP/Livewire F1-04: akses silang, akun nonaktif, flag mati, snapshot lintas akun, role DB berubah dan kontrol akses sah. Tidak menambahkan endpoint production untuk tes policy; helper Resource dan Laravel Gate dipanggil langsung dengan model sintetis.

## Temuan review dan penutupan

Review AI read-only menemukan satu Important pada fallback named Gate. Sebelumnya before mengembalikan NULL untuk named ability; Filament hanya memanggil before callbacks dan menganggap NULL sebagai allow tanpa menjalankan callback Gate sebenarnya. Temuan direproduksi menjadi 8 failed/2 passed, lalu perbaikan eksplisit menghasilkan 10 passed; suite penuh setelah perbaikan juga lulus. Resolusi callback/policy diperiksa pada source Laravel terpasang, bukan API yang diasumsikan.

Tidak ada temuan F1-05 yang ditunda. Review AI tidak menggantikan review manusia. Kasus RW berkelompok diuji tanpa RT agar kegagalan penghapusan tidak hanya tertutupi dependensi RT.

## Batas hasil

Ini fondasi policy/query ownership, bukan penyelesaian seluruh endpoint IDOR/T-63 atau seluruh modul MVP. Resource/Pages/Actions berikutnya wajib memakai policy/Gate dan query yang dibatasi; policy viewAny tidak memfilter isi daftar secara otomatis. User Resource kelak membatasi daftar akun yang dikelola ke role Kader; tampilan profil sendiri menggunakan target autentikasi/policy sendiri. Custom action tetap membutuhkan otorisasi backend.

Policy bukan validasi field/hierarki/status operasional, proyeksi/masking PII, audit, locking atau bukti tidak ada race. Service mutasi nanti harus memeriksa ulang state dalam transaksi dan menulis audit sesuai tugasnya. Ability khusus riwayat dihubungkan saat layanan pengakhiran/pembatalan/koreksi direview; generic update/delete riwayat tetap ditolak.

Tidak mengimplementasikan provisioning F1-06, forced change/password mutation F1-07, login username/idle/revokasi storage sesi F1-08, throttle F1-09 atau audit writer/redaction F1-10. Perlindungan DB audit dan data nyata/G0 tetap gerbang tersendiri. Tidak ada klaim keamanan produksi, hasil konkurensi atau SLA.

## Checkpoint akhir manusia

| Reviewer | Tanggal/revisi | Hasil | Bukti |
|---|---|---|---|
| Pengguna percakapan proyek | 13 November 2026 / implementasi 9a05697 | Disetujui: "Saya setujui" | Percakapan proyek; kode, tes, hasil aktual, penutupan temuan dan CI pada dokumen ini |

Persetujuan pengguna "Saya setujui" atas hasil akhir melengkapi checkpoint rancangan r1 dan checkpoint kode/tes/hasil aktual menurut AGENTS.md. F1-05 ditandai selesai pada 13 November 2026. Persetujuan terbatas pada F1-05, tidak menutup tugas keamanan berikutnya atau gerbang G0.

## Bukti CI

Implementasi commit 9a056975d4b03a44e5fc5e102f1944dc2cef34a0 berhasil di-push. [GitHub Actions run 43303244352](https://github.com/imda23/sikad_balai_batibati/actions/runs/43303244352) completed/success, diverifikasi melalui API terautentikasi: PHP formatting, Composer audit, PHPUnit and assets seluruhnya success. Tidak melakukan merge main atau deployment. Pembaruan bukti CI sesudah commit implementasi hanya dokumentasi; tidak mengubah kode atau menjalankan ulang suite lokal.
