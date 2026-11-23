# F1-05 - Rancangan r1 dan checkpoint Policies/Gates default-deny

Tanggal: 13 November 2026. Branch: fase/F1-05-policies.
Status: rancangan r1 dan checkpoint akhir disetujui pengguna. Jawaban "Saya setujui" atas hasil akhir dicatat pada 13 November 2026; [F1-05 selesai](F1-05-final-review.md).

## Sumber dan masalah yang dibuktikan

Rujukan: AGENTS.md checkpoint PRD bagian 15.2; PRD tabel role/FR-02/FR-03/FR-04/FR-05/FR-06/FR-08/FR-10/K-07/K-08; architecture bagian Policies dan query scope; security bagian Otorisasi; tasks F1-05. Tidak mengubah PRD/schema_database atau dependency.

Paket terpasang Laravel 13.39.0, Filament 5.11.1, Livewire 4.4.8 dan PHPUnit 12.5.43. Dokumentasi resmi Filament 5.x dan source vendor/filament/filament/src/helpers.php diperiksa melalui Boost/sumber terpasang: helper get_authorization_response dapat mengizinkan operasi ketika policy atau method policy belum tersedia, kecuali Gate before callback menolak. Laravel Gate sendiri menolak operasi tanpa policy; kedua jalur harus diamankan secara konsisten.

Ini fondasi untuk Resource/service berikutnya. Saat ini belum ada Resource bisnis baru yang diuji sebagai endpoint mutasi. Tes memanggil API otorisasi Filament yang sama dengan Resource; hasil allowed yang keliru tidak berarti audit sudah berhasil dihapus atau ada endpoint publik yang membuka seluruh data. Model audit append-only dan constraint F1-02/F1-03 tetap berlaku.

## Pendekatan r1 yang diusulkan

Daftarkan policy eksplisit untuk seluruh 14 model inti, gunakan penolakan default pada policy dan Gate before untuk model/policy/method/ability yang belum didefinisikan. Jangan membuat Gate before yang membolehkan semua operasi Admin; itu akan melewati aturan audit read-only, referensi nasional read-only dan batas akun Admin.

Policy saja belum menutup fallback Filament untuk method yang terlewat. Gate before menjadi pengaman penolakan, bukan pemberi hak Admin otomatis. Named Gates baru harus terdaftar eksplisit dengan pemeriksaan aktor/argumen; ability yang tidak dikenal tetap ditolak. Guest/aktor tidak sah ditolak, termasuk ketika dipanggil melalui helper Filament. Tidak menonaktifkan pemeriksaan policy/authorization pada Resource.

Konteks hak aktor dibaca dari akun tersimpan terkini: ID asli tidak berubah di memori, akun ada/aktif, role/relasi Kader valid. Kader memerlukan flag boolean true. Gunakan helper bersama yang membaca keadaan terkini, tanpa cache izin positif lintas request; pertahankan perilaku canAccessPanel F1-04 dan regresinya. Jangan mempercayai role/kader_id dari payload atau instance stale. Hak backend tidak ditentukan oleh panel/menu yang disembunyikan.

### Matriks hak fondasi

| Model/kelompok | Admin aktif | Kader aktif dengan flag aktif |
|---|---|---|
| Provinsi, KabupatenKota, Kecamatan, DesaKelurahan | Baca master; create/update/delete UI ditolak | Tidak membuka master/daftar langsung; nama referensi pada profil sendiri lewat relasi yang sah |
| Rw, Rt, Plkb, KelompokKegiatan | Baca/create/update; delete hanya tanpa dependensi yang dilarang PRD | Tidak membuka atau memutasi master |
| Kader | Baca/create/update; delete hanya tanpa akun/dependensi/riwayat | Hanya view identitas sendiri; viewAny/create/update/delete ditolak |
| PenugasanPlkb | Baca; pembuatan melalui service berizin Admin; generic update/delete riwayat ditolak | Tidak membuka data PLKB |
| PenugasanKaderWilayah, KeanggotaanPoktan | Baca; pembuatan melalui service berizin Admin; generic update/delete riwayat ditolak | Hanya view riwayat dengan kader_id miliknya; viewAny master/mutasi ditolak |
| User | Daftar/kelola akun Kader, view profil sendiri; generic create/delete ditolak, tidak mengelola akun Admin lain/ubah role | View akun sendiri; tidak memutasi identitas/kontak/role/status |
| AuditLog | Hanya baca; create UI/update/delete ditolak | Tidak membuka audit |

- Akun nonaktif/hilang, guest, role/identitas invalid, flag Kader mati: ditolak. Admin tetap sah saat flag Kader mati.
- Perubahan password sendiri memerlukan ability khusus dengan target akun sendiri; implementasi password/forced change/audit/revokasi tetap F1-07. Pembuatan akun Kader memerlukan ability khusus terhadap identitas Kader yang belum berakun pada alur terkait, bukan generic create User/Admin; actual provisioning tetap F1-06/F6. Jangan menambah UI akun pada F1-05.
- Force-delete, restore, reorder dan bulk mutation yang belum diminta MVP ditolak. Pengakhiran/pembatalan/koreksi riwayat menggunakan ability khusus yang dihubungkan saat service domain terkait direview; jangan memberi generic update/delete untuk menghindari aturan histori/audit. Hak create/update tidak menggantikan validasi field, alasan, transaksi, locking atau audit dalam service.
- Penghapusan induk hanya jika seluruh dependensi/riwayat yang dilarang PRD tidak ada, termasuk nonaktif/batal. Policy membantu menolak; service tetap memeriksa ulang dan DB FK tetap pengaman terakhir. Tidak membuat layanan penghapusan/transaksi baru pada F1-05.

### Query kepemilikan

Policy viewAny/view tidak menyaring isi query. Tambahkan named scope visibleTo pada Kader, PenugasanKaderWilayah dan KeanggotaanPoktan: Admin sah membaca sesuai cakupannya; Kader hanya ID/kader_id dari konteks DB terkini; guest/akun tidak sah menghasilkan query kosong. Tidak memakai global scope agar importer/admin/domain tidak berubah diam-diam. Scope tidak menerima kader_id dari request sebagai pengganti principal.

User Resource kelak membatasi daftar akun yang dikelola ke role Kader; profil sendiri dibaca dengan target akun autentikasi dan policy sendiri. Query/audits/master lain tetap Admin-only. Tidak memberi Kader akses master kelompok/PLKB hanya karena relasinya muncul pada riwayat sendiri. Masking NIK/telepon/alamat, proyeksi respons dan query halaman Kader tetap diuji pada modul terkait; policy bukan redaksi data.

## File dan batas implementasi

Setelah persetujuan: app/Policies (struktur yang telah direncanakan architecture), registrasi policy dan default-deny Gate pada AppServiceProvider, helper akses aktor bersama bila diperlukan, serta named scope pada tiga model yang memerlukan ownership. Gunakan policy bersama hanya untuk model yang haknya sama; nama kelas/jumlah kelas boleh dirapikan tanpa mengubah matriks. Jangan menambah dependency, tabel, role, Resource, endpoint bisnis atau fitur non-MVP.

Tes: PolicyFoundationCheckpointTest untuk seluruh registry dan matriks, tes ownership/scopes tambahan setelah persetujuan, serta regresi PanelAccessCheckpointTest dan PanelFoundationTest untuk Admin/Kader, URL langsung dan POST Livewire. Policies dihubungkan ke Resource/aksi bisnis ketika modulnya dibuat; setiap custom action tetap harus memanggil Gate/Policy server-side. Jangan menambahkan endpoint production hanya untuk membuktikan tes.

## Bukti red aktual sebelum implementasi

PolicyFoundationCheckpointTest memakai LazilyRefreshDatabase dengan guard bound environment testing, driver mysql dan DB db_sikad_balai_testing. Fixture sintetis, akun aktif dengan wajib_ganti_password=false. Helper Filament diuji terpisah dari middleware panel: principal dipilih melalui actingAs web, tidak melewati akses panel production atau menambah route. Pengujian policy Kader mengaktifkan flag supaya penolakan tidak hanya berasal dari flag mati.

Perintah awal php artisan test --compact tests/Feature/PolicyFoundationCheckpointTest.php: exit 1, **42 failed, 2 passed (131 assertions)**, 22.05s.

| Kelompok | Actual sebelum implementasi | Expected setelah implementasi |
|---|---|---|
| Registry 14 model inti | 14 policy NULL; tes gagal | Seluruh model memiliki policy eksplisit |
| 18 operasi Filament terlarang: Kader mutasi/master, Admin mutasi audit/referensi, generic create User/mutasi Admin lain/hapus akun/riwayat, unknown ability | Helper memberi allowed=true; 18 tes gagal | allowed=false |
| Kader membaca identitas orang lain atau identitas sendiri saat flag mati | Helper memberi allowed=true; 2 tes gagal | false |
| Admin nonaktif, guest, model test-only tanpa policy | Helper memberi allowed=true; 3 tes gagal | false |
| Admin aktif membaca lima master melalui Laravel Gate | Gate memberi false; 5 tes gagal | true melalui policy eksplisit |
| Kader membaca identitas sendiri dengan flag aktif | Helper true; 1 tes lulus | Tetap true, kini berdasarkan policy/ownership |
| Laravel Gate update Kader tanpa policy | Gate false; 1 tes lulus | Tetap false; selaraskan helper Filament |

Tes izin hanya membaca hasil allowed/denied; tidak mengeksekusi update/delete pada domain atau audit. Model PolicylessCheckpointModel hanya kelas test tanpa tabel/endpoint, untuk menguji fallback model baru yang belum terdaftar. Nilai actual di atas adalah kegagalan assertion, bukan error fixture atau exception bootstrap. Setelah pengaturan flag pengujian dan Pint, pengulangan bersama PanelAccessCheckpointTest dan PanelFoundationTest: exit 1, 42 failed, 46 passed (407 assertions), 37.85s. Seluruh regresi panel tetap lulus; kegagalan hanya checkpoint F1-05. Perintah: php artisan test --compact tests/Feature/PolicyFoundationCheckpointTest.php tests/Feature/PanelAccessCheckpointTest.php tests/Feature/PanelFoundationTest.php. Keluaran dibatasi Select-Object -Last dan exit $LASTEXITCODE mempertahankan status runner. Pint exit 0, memperbaiki struktur class/import tes.

## Rencana verifikasi sesudah persetujuan

1. Lengkapi negatif untuk semua policy/method, aktor stale/ID berubah, own/other record dan query scopes; tulis tes sebelum isi perilaku baru. Uji Admin positif supaya implementasi bukan sekadar menolak semua.
2. Implementasikan registry, Gate default-deny, policy matriks dan ownership scopes. Pertahankan canAccessPanel serta regresi HTTP/Livewire yang sudah terbukti pada F1-04.
3. Jalankan tes sempit, Pint dan suite penuh MySQL. Review kode/tes/hasil aktual dan temuan; commit/push hasil green dan catat CI. Siapkan checkpoint akhir manusia sebelum mencentang F1-05.

## Catatan checkpoint manusia

| Checkpoint | Reviewer/tanggal/revisi | Hasil | Bukti |
|---|---|---|---|
| Sebelum implementasi Policies/Gates/ownership | Pengguna percakapan proyek / 13 November 2026 / r1 | Disetujui melalui jawaban "lanjut" atas pertanyaan persetujuan rancangan | Rancangan dan bukti red pada dokumen ini |
| Sebelum Done F1-05 | Pengguna percakapan proyek / 13 November 2026 / 9a05697 | Disetujui: "Saya setujui" | [Kode, tes, hasil aktual dan penutupan temuan](F1-05-final-review.md) |

AGENTS.md: "Tanpa checkpoint terkait, jangan mulai implementasi kritis atau menandai tugas selesai; lanjutkan pekerjaan independen yang sudah diizinkan." Persetujuan hasil F1-04 tidak otomatis menyetujui rancangan F1-05. Semua data tetap sintetis; G0 belum ditutup.

## Rencana eksekusi r1 setelah persetujuan

Spec: rancangan dan matriks pada dokumen ini. Implementasi inline pada fase/F1-05-policies. Tidak mengubah dependency, schema, Resource atau endpoint bisnis.

- [x] Langkah 1: PolicyOwnershipTest untuk matriks role/ownership/scopes/record stale dan dependensi delete; jalankan red sebelum isi perilaku baru.
- [x] Langkah 2: AccountAuthorization membaca konteks DB terkini tanpa cache positif. Enam policy memakai default deny dan berbagi kelas hanya untuk hak yang sama: DenyPolicy, ReadOnlyAdminPolicy, AdminMaintenancePolicy, KaderPolicy, HistoryPolicy, UserPolicy. AppServiceProvider mendaftarkan 14 model dan Gate before penolakan missing policy/method/unknown ability, tanpa wildcard Admin. Tiga named scope visibleTo diterapkan sesuai matriks.
- [x] Langkah 3: tes sempit, Pint, suite penuh, review kode/temuan, commit/push dan bukti CI; persiapkan hasil aktual untuk checkpoint akhir manusia sebelum Done.

Review focus: nullable guest pada Gate before, callable method saja, actor/target dengan ID/ownership berubah di memori, original key dan query DB terkini, tidak ada cache izin positif, query ownership tidak membuka semua data untuk akun invalid, dependensi riwayat batal/nonaktif, batas Admin terhadap audit/referensi/akun Admin lain. Tidak ada perubahan material pada rancangan r1.

Ledger awal: persetujuan pengguna "lanjut" dicatat sebelum isi implementasi. Red sebelumnya bersama panel 42 failed, 46 passed/407 assertions. Skeleton helper/policies/test dibuat melalui Artisan.

Ledger implementasi awal: PolicyOwnershipTest sebelum isi helper/policies/scopes 38 failed/145 assertions, exit 2, 20.35s (scope belum tersedia, policy stub belum memberi perilaku). Sesudah implementasi bersama PolicyFoundationCheckpointTest: 82 passed/365 assertions, exit 0, 35.32s. Fixture RW dengan kelompok diperbaiki agar tanpa RT, supaya kasus tersebut menguji dependensi kelompok secara mandiri. canAccessPanel F1-04 tidak diubah. Semua callback query diberi tipe Builder.

Ledger temuan review: suite awal 336 passed/1766 assertions (98.29s) belum mencakup named Gate fallback. Reviewer menemukan helper Filament tidak menjalankan callback Gate ketika before mengembalikan NULL. Direproduksi dengan tes baru: 8 failed, 2 passed/52 assertions, exit 1, 16.53s. Perbaikan mempertahankan prioritas policy yang callable; jika hanya named Gate terdaftar, callback publik dari Gate::abilities dijalankan dan hasil bool/Response dikembalikan eksplisit, NULL/non-true ditolak. Tidak memanggil Gate::inspect secara rekursif dari before. API/urutan callback diverifikasi pada source Laravel terpasang.

Ledger penutupan review: named Gate fallback diperbaiki; tes reproduksi 10 passed/52 assertions, exit 0, 13.98s. Pint terakhir result passed, exit 0. Suite penuh sesudah perbaikan dan formatter 346 passed/1818 assertions, exit 0, 82.39s. Tidak ada temuan F1-05 yang ditunda; review AI bukan pengganti checkpoint manusia. CI dicatat setelah run implementasi.

Ledger CI: implementasi 9a05697 berhasil di-push; run 43303244352 seluruh job success. Kode/tes/penutupan temuan/CI disetujui pengguna pada 13 November 2026 melalui jawaban "Saya setujui"; F1-05 dicentang.
