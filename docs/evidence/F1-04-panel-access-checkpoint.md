# F1-04 - Rancangan r1 dan checkpoint akses dua panel

Tanggal: 13 November 2026. Branch: fase/F1-04-panel-access.
Status: rancangan r1 dan checkpoint akhir telah disetujui pengguna. Jawaban "lanjut" atas permintaan persetujuan hasil akhir dicatat pada 13 November 2026; [F1-04 selesai](F1-04-final-review.md).

## Sumber dan kondisi saat ini

Rujukan: AGENTS.md checkpoint PRD bagian 15.2; PRD FR-08/K-07/K-08; architecture bagian 3 (dua panel dan canAccessPanel), security bagian Otorisasi, tasks F1-04 dan testing T-63. User/schema/validator dari F1-02/F1-03 sudah tersedia, tidak diubah oleh persiapan ini.

Paket terpasang: Filament 5.11.1, Laravel 13.39.0, Livewire 4.4.8 dan PHPUnit 12.5.43 (lockfile/sumber terpasang). Dokumentasi versi terpasang dicari melalui Boost. Kontrak FilamentUser mewajibkan canAccessPanel(Panel $panel): bool. Middleware Authenticate terpasang membolehkan User tanpa kontrak ini jika config app.env bernilai local, dan menolak semua akun tanpa kontrak di lingkungan lain. Karena itu sekadar mendapat 403 di testing belum membuktikan role/status diperiksa.

FilamentServiceProvider terpasang telah mendaftarkan Authenticate, AuthenticateSession dan SetUpPanel sebagai persistent middleware Livewire. Gunakan mekanisme ini; tidak menambah endpoint atau middleware yang melewati pemeriksaan paket.

## Rancangan r1 untuk disetujui

Gunakan kontrak resmi FilamentUser pada model User dan pemeriksaan default-deny di canAccessPanel. Pemisahan menu/URL saja tidak cukup; logika di halaman login saja tidak menjaga request lanjutan. Ini satu pendekatan yang sesuai aturan proyek dan lifecycle Filament.

File implementasi yang direncanakan setelah persetujuan:

- app/Models/User.php: implement FilamentUser dan canAccessPanel, tanpa menambah field sensitif pada fillable.
- app/Providers/Filament/AdminPanelProvider.php dan KaderPanelProvider.php: tegaskan guard web bersama; pertahankan auth middleware paket, persistent pada Livewire, serta pendaftaran panel Kader di balik flag.
- tests/Feature/PanelAccessCheckpointTest.php: pertahankan negatif berikut dan lengkapi matriks/model/Livewire setelah rancangan disetujui; tes fondasi panel tetap dipertahankan.
- docs/tasks.md, testing.md, CHANGELOG.md, README.md dan bukti review: catat hasil aktual, temuan serta checkpoint akhir tanpa mengubah PRD/schema_database atau dependency.

### Acceptance criteria

1. Panel admin hanya menerima akun tersimpan dengan role admin, status aktif dan kader_id NULL. Panel kader hanya menerima akun tersimpan dengan role kader, status aktif, identitas Kader yang benar-benar ada dan flag config balai.kader_panel_enabled === true.
2. Panel dengan ID selain admin/kader dan akun belum tersimpan/tidak ditemukan ditolak. Pemeriksaan berlaku sama di local/testing/production, tanpa fallback mengizinkan semua akun lokal.
3. Keputusan akses menggunakan keadaan akun yang dibaca dari database pada waktu pemeriksaan, melalui query model/koneksi yang sama dengan principal dan kunci akun tersimpan. Nilai role/status/kader_id yang berubah hanya pada instance lama tidak memberikan hak baru. Tidak mengandalkan relasi Kader yang sudah dicache. Query hanya memeriksa keberadaan/kolom yang diperlukan, tidak mengeluarkan data pribadi atau password ke log.
4. Admin tidak bisa masuk Kader dan sebaliknya. Flag Kader mati tidak menghalangi Admin; flag mati sejak boot tetap membuat URL Kader tidak terdaftar (404, tes F0 tetap berlaku). Jika flag berubah mati saat route masih ada, akses Kader ditolak 403.
5. Tidak mensyaratkan penugasan aktif untuk akun Kader: Kader tanpa penugasan tetap bisa mengakses area pribadinya jika akun aktif dan flag aktif. Ini tidak mengesahkan perluasan cakupan K-08 atau membuat fitur Kader sebelum jadwalnya.
6. HTTP terautentikasi yang tidak berhak ditolak 403; tamu tetap diarahkan ke login panel terkait. Update Livewire dari snapshot halaman yang sebelumnya sah juga ditolak setelah akun dinonaktifkan/akses tidak berlaku, walau principal dalam memori masih memuat status lama.
7. Satu tabel users/provider Eloquent dan session guard web dipakai kedua panel. Tidak membuka registrasi, pembuatan Admin, alur reset atau endpoint mutasi baru.

Pembacaan ulang status dipilih agar keputusan tidak memakai instance stale; jangan cache hasil positif lintas request. Ini pemeriksaan akses, tidak mengubah akun atau menulis ulang histori/audit.

## Bukti negatif aktual sebelum implementasi

PanelAccessCheckpointTest memakai LazilyRefreshDatabase, guard environment aplikasi testing/driver mysql/nama DB db_sikad_balai_testing sebelum reset, dan fixture sintetis. KADER_PANEL_ENABLED=true disetel sebelum bootstrap lalu dikembalikan setelah tes. Semua akun fixture memakai wajib_ganti_password=false untuk mengisolasi F1-04; ini bukan implementasi forced password change.

Untuk memeriksa fallback lokal, hanya config app.env disetel local pada tes; environment aplikasi tetap testing dan koneksi tetap database testing. Tidak menjalankan migration pada DB development. Tidak mengganti middleware, memalsukan User implementasi otorisasi, atau menambahkan route tes agar akses lolos.

Perintah awal: php artisan test --compact tests/Feature/PanelAccessCheckpointTest.php. Hasil exit 1: **11 failed, 8 passed (89 assertions)**, 57.37s.

| Kelompok | Actual sebelum implementasi | Expected sesudah implementasi |
|---|---|---|
| Cross-panel Admin/Kader, dua akun nonaktif di panel sendiri, flag Kader dimatikan sesudah boot pada config local | 5 request mendapat 200; 5 tes gagal | Kelimanya 403 |
| Matriks negatif yang sama pada config testing | 5 request mendapat 403; tes lulus karena fallback paket | Tetap 403, kini berdasarkan kontrak eksplisit |
| Akun aktif di panel sendiri, config local | 2 request mendapat 200; tes lulus | Tetap 200 |
| Akun aktif di panel sendiri, config testing | 2 request mendapat 403; tes gagal | 200; Kader tanpa penugasan tetap sah |
| Kontrak untuk unknown panel/unsaved, status DB melawan instance stale, role yang dipalsukan hanya di memori | 3 tes gagal karena User belum mengimplementasikan FilamentUser | Kontrak tersedia, seluruh pemeriksaan negatif false |
| Snapshot dashboard Admin, akun kemudian dinonaktifkan melalui DB, POST Livewire $refresh | Halaman awal 200, snapshot valid, update tetap 200; tes gagal | Update 403, status akun tetap nonaktif |
| Guard/provider panel | 1 tes lulus, kedua panel memakai web/session/users | Tetap sama, ditegaskan konfigurasi |

Kegagalan HTTP/Livewire adalah expected 403 actual 200 atau expected 200 actual 403; bukan kesalahan fixture/CSRF/snapshot. Tiga tes model belum menguji hasil method karena kontraknya belum tersedia, dicatat terpisah dari bukti bypass HTTP. Tidak ada payload rahasia dicatat pada bukti ini.

Pint: php vendor/laravel/pint/builds/pint --dirty --format agent, exit 0, result passed. Pengulangan setelah Pint: php artisan test --compact tests/Feature/PanelAccessCheckpointTest.php tests/Feature/PanelFoundationTest.php, exit 1, 11 failed, 11 passed (110 assertions), 19.83s. Tiga tes PanelFoundationTest tetap lulus; 11 kegagalan checkpoint tetap dipertahankan. Keluaran terminal dibatasi Select-Object -Last dan status runner diteruskan dengan exit $LASTEXITCODE.

## Rencana verifikasi sesudah persetujuan

1. Pertahankan seluruh negatif di atas; implementasikan kontrak/query default-deny dan konfigurasi guard tanpa melemahkan tes. Tambah kasus record dihapus/role invalid/identitas in-memory, Admin saat flag mati, dan pembatasan Livewire Kader ketika flag mati. Tes baru ditulis sebelum perilaku terkait.
2. Jalankan kedua tes panel pada MySQL. Pertahankan regresi login URL/flag boot aktif-mati dari PanelFoundationTest. Gunakan request Livewire aktual dengan snapshot checksum sah, bukan bypass middleware hanya melalui mount komponen.
3. Jalankan Pint dan suite penuh MySQL; review kode, tes dan temuan; commit/push hasil green, periksa CI, siapkan checkpoint akhir manusia sebelum mencentang F1-04.

## Batas cakupan

Tidak mengimplementasikan policies/ownership resource F1-05, provisioning F1-06, forced password change F1-07, login username/idle/revokasi storage sesi F1-08, limiter F1-09 atau audit F1-10. Penolakan request berikutnya pada akun nonaktif tidak sama dengan bukti pembersihan/revokasi semua storage sesi. Fondasi tanpa Resource saat ini tidak membuktikan seluruh IDOR/T-63 HTTP/Livewire atau seluruh keamanan produksi. Integritas role-Kader SQL/validator F1-03 tetap berlaku; tidak membuat baris DB invalid untuk menghindari constraint. Data nyata tetap menunggu G0.

## Catatan checkpoint manusia

| Checkpoint | Reviewer/tanggal/revisi | Hasil | Bukti |
|---|---|---|---|
| Sebelum implementasi otorisasi panel | Pengguna percakapan proyek / r1 / 13 November 2026 | Disetujui: "Ya saya setujui rancangan r1" | Rancangan dan tes negatif aktual di dokumen ini |
| Sebelum Done F1-04 | Pengguna percakapan proyek / 13 November 2026 / 8dce214 | Disetujui melalui jawaban "lanjut" atas pertanyaan persetujuan hasil akhir | [Kode, tes, hasil aktual dan temuan](F1-04-final-review.md) |

AGENTS.md: "Tanpa checkpoint terkait, jangan mulai implementasi kritis atau menandai tugas selesai; lanjutkan pekerjaan independen yang sudah diizinkan." Persetujuan akhir F1-03 tidak otomatis menjadi persetujuan rancangan F1-04.

## Rencana eksekusi setelah persetujuan r1

Spec: rancangan r1 pada dokumen ini. Kerjakan inline pada branch fase/F1-04-panel-access yang sudah tersedia. Tidak mengubah dependency, migration, PRD/schema atau alur login/password. File implementasi hanya model User dan dua provider panel; tes memakai database testing sintetis.

- [x] Langkah 1: tambah tes record hilang, ID principal berubah, pemalsuan role/identitas di memori, Admin saat flag mati, konfigurasi production, request Livewire Kader setelah flag mati, snapshot lintas akun, dan kontrol Livewire sah. Rekam red sebelum implementasi.
- [x] Langkah 2: implementasikan FilamentUser::canAccessPanel: default-deny untuk ID panel/akun tidak sah; query keadaan akun tersimpan terbaru dengan role/status/kader_id sesuai panel dan exists Kader; flag harus boolean true. ID principal yang berubah hanya di memori ditolak, agar query tidak memakai akun lain. Konfigurasi dua provider memakai guard web dan middleware autentikasi persisten yang sudah didukung paket.
- [x] Langkah 3: tes panel terarah, Pint, suite penuh MySQL, review kode dan perbaikan temuan. Commit/push hasil terverifikasi dan catat CI untuk checkpoint akhir manusia sebelum Done.

Review focus: keadaan DB melawan principal stale, ID asli principal, query/koneksi yang sama, flag mati saat route masih hidup, persistent middleware pada POST Livewire sah, akun tanpa penugasan, validasi tanpa memperluas hak/provisioning/forced change atau mengubah fillable.

Ledger: pengguna menyetujui r1 sebelum implementasi. Baseline setelah Pint bersama PanelFoundationTest 11 failed, 11 passed/110 assertions. Pemeriksaan ID principal merupakan detail pelaksanaan default-deny r1; tidak menambah role/fitur atau hak baru.

Ledger red tambahan sebelum implementasi: PanelAccessCheckpointTest diperluas menjadi 39 kasus; 24 failed, 15 passed/196 assertions, exit 1, 27.78s. Termasuk request Livewire aktual dan ID principal yang dipalsukan. Implementasi dimulai sesudah hasil red ini.

Ledger green/review: tes panel setelah implementasi 42 passed/250 assertions, exit 0. Review AI tidak menemukan Critical/Important; meminta tambahan cakupan role/kader_id DB yang berubah sesudah halaman terbuka. Dua arah role ditambahkan dan lulus 2 passed/26 assertions; tidak memerlukan perubahan implementasi. Pint terakhir exit 0/result passed. Suite penuh setelah formatter: 254 passed/1401 assertions, exit 0, 50.69s. Tidak ada temuan tersisa dari review F1-04. Review AI bukan pengganti manusia; CI dan checkpoint akhir dicatat pada hasil aktual.

Ledger CI: implementasi 8dce214 berhasil di-push; run 43292240727 seluruh job success. Hasil aktual disetujui pengguna melalui jawaban "lanjut" pada 13 November 2026; F1-04 dicentang.
