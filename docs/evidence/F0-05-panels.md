# F0-05 - Fondasi dua panel Filament

Tanggal: 12 November 2026. Branch: fase/F0-05-panel-foundation.
Scope: kerangka panel, konfigurasi flag, discovery dan guest routes. Bukan implementasi otorisasi pengguna F1.

## Rancangan berdasarkan PRD/tasks yang sudah ditetapkan

F0-05/NFR-01/ADR-UI-01/ADR-UI-02: gunakan Filament 5 terpasang, Admin /admin dan Kader /kader, satu aplikasi/database, feature flag KADER_PANEL_ENABLED dalam config/balai.php dan discovery terpisah. Kader tidak mendaftarkan Resources. Tidak membuat UI controller Blade kedua, dependency, model, migration atau akun.

- Admin tetap default panel id admin, path admin, login bawaan, middleware generator. Resources/Pages/Widgets ditemukan hanya melalui App\\Filament\\Admin dan direktori app/Filament/Admin terkait.
- Kader id kader, path kader, login bawaan, middleware generator. Pages/Widgets hanya App\\Filament\\Kader; Resources dan resource discovery tidak didaftarkan. Dashboard/AccountWidget bawaan dipakai untuk kerangka, tanpa fitur profil/riwayat/akun Kader.
- KaderPanelProvider terdaftar sebagai service provider di bootstrap/providers.php, tetapi register() hanya memanggil parent ketika config('balai.kader_panel_enabled') === true. Jika tidak, panel Filament tidak diregistrasikan dan rute Kader tidak dibentuk.
- config/balai.php membaca env hanya di konfigurasi: kader_panel_enabled dari KADER_PANEL_ENABLED, default false. Hanya boolean true mengaktifkan. Template .env.example dan .env.testing.example menyatakan false. Environment lokal/kredensial tidak diubah.
- Flag diuji melalui server variable sintetis sebelum refreshApplication, lalu dipulihkan pada teardown. Tidak mengubah flag proses/operator secara permanen.

## Paket, dokumentasi dan generator

composer show filament/filament dan composer show livewire/livewire: versi terpasang v5.11.1 dan v4.4.8; exit 0 (Composer tetap menampilkan peringatan Git ownership sandbox). Tidak install/update paket.

Laravel Boost search-docs scoped filament/filament dan laravel/framework, queries panel configuration creating a new panel, register service provider conditionally configuration, testing multiple panels. Sumber:
- https://github.com/filamentphp/filament/blob/5.x/docs/05-panel-configuration.md
- https://github.com/filamentphp/filament/blob/5.x/docs/10-testing/02-testing-resources.md
- https://github.com/filamentphp/filament/blob/5.x/docs/09-advanced/06-security.md

Memeriksa PanelProvider::register dan getter discovery pada vendor versi terpasang; API yang dipakai tersedia. Artisan help diperiksa sebelum:
- php artisan make:test --phpunit PanelFoundationTest --no-interaction
- php artisan make:filament-panel kader --no-interaction
- php artisan make:config balai --no-interaction

Ketiga generator berhasil exit 0. Registrasi hasil generator di bootstrap/providers.php diperiksa dan diformat, bukan diasumsikan berhasil dari warning generator.

## Tes sebelum implementasi (red)

```powershell
php artisan test --compact tests/Feature/PanelFoundationTest.php
```

Exit 1. Keluaran aktual:

```text
.??

  ????????????????????????????????????????????????????????????????????????????????????????????????????????????????????

   FAILED  Tests\Feature\PanelFoundationTest > both panels have separate login routes when kader is enabled

  Expected response status code [200] but received 404.
Failed asserting that 404 is identical to 200.



  at tests\Feature\PanelFoundationTest.php:26

     22?     {

     23?         $this->bootWithKaderPanel(true);

     24?

     25?         $this->get('/admin/login')->assertOk();

  ?  26?         $this->get('/kader/login')->assertOk();

     27?         $this->get('/admin')->assertRedirect(route('filament.admin.auth.login'));

     28?         $this->get('/kader')->assertRedirect(route('filament.kader.auth.login'));

     29?         $this->assertSame(['admin', 'kader'], array_keys(Filament::getPanels()));

     30?     }



  ????????????????????????????????????????????????????????????????????????????????????????????????????????????????????

   FAILED  Tests\Feature\PanelFoundationTest > panel component discovery is scoped to each panel

  Failed asserting that an array has the key 'kader'.



  at tests\Feature\PanelFoundationTest.php:36

     32?     public function test_panel_component_discovery_is_scoped_to_each_panel(): void

     33?     {

     34?         $this->bootWithKaderPanel(true);

     35?

  ?  36?         $this->assertArrayHasKey('kader', Filament::getPanels());

     37?

     38?         $admin = Filament::getPanel('admin');

     39?         $kader = Filament::getPanel('kader');

     40?



  1   tests\Feature\PanelFoundationTest.php:36





  Tests:    2 failed, 1 passed (9 assertions)

  Duration: 22.98s
```

Dua kegagalan assertion: /kader/login masih 404 saat flag true, dan panel kader tidak ditemukan. Kasus flag false/Admin tersedia sudah lulus karena Kader belum ada; itu baseline, bukan bukti implementasi flag.

## Tes sesudah implementasi (green)

Perintah sama, exit 0:

```text
...



  Tests:    3 passed (21 assertions)

  Duration: 7.68s
```

Tiga tes baru:
1. Flag false: halaman login Admin 200, tamu /admin diarahkan ke login Admin, /kader dan /kader/login 404, panel Kader tidak ada di registry.
2. Flag true: dua login 200 dan URL login berbeda, masing-masing dashboard mengarahkan tamu ke login panelnya, registry berisi admin/kader.
3. Konfigurasi namespace discovery Admin/Kader terpisah; Kader tidak memiliki Resources/discovery Resources. Ini pemeriksaan konfigurasi fondasi, bukan pembuktian Policy atau ownership data modul masa depan.

Tidak membuat User/factory/record atau melakukan login. HTTP/registrasi diuji memakai aplikasi Laravel nyata dan bootstrap ulang, bukan mock panel.

## Formatter dan suite akhir

```powershell
php vendor/laravel/pint/builds/pint --dirty --format agent
```

Exit 0. Formatter memperbaiki line ending pada AdminPanelProvider, KaderPanelProvider, config/balai.php dan PanelFoundationTest; bootstrap/providers.php juga dinormalisasi import class oleh aturan Pint. Tidak mengubah User/policy.

Setelah formatter:

```powershell
php artisan test --compact
```

Exit 0:

```text
......



  Tests:    6 passed (29 assertions)

  Duration: 13.70s
```

Enam tes = tiga suite awal F0-04 ditambah tiga tes fondasi panel. Ini belum kelulusan seluruh T-49/F-01/F-02 atau fitur keamanan F1.

## Route list aktif/mati

```powershell
$env:KADER_PANEL_ENABLED = 'true'
php artisan route:list --path=kader --no-interaction
```

Exit 0:

```text
GET|HEAD   kader ....................................... filament.kader.pages.dashboard ? Filament\Pages ? Dashboard

  GET|HEAD   kader/login ........................................... filament.kader.auth.login ? Filament\Auth ? Login

  POST       kader/logout .............................. filament.kader.auth.logout ? Filament\Auth ? LogoutController



                                                                                                    Showing [3] routes
```

Dengan flag false, perintah sama exit 0 dan menampilkan:

```text
ERROR  Your application doesn't have any routes matching the given criteria.
```

Exit code route:list saja tidak cukup: keluaran no routes dan HTTP 404 pada tes menjadi bukti. Route list Admin menampilkan /admin, /admin/login dan /admin/logout, exit 0. Percobaan awal dengan --except-vendor menyingkirkan rute Filament sehingga no routes; pemeriksaan diulang tanpa filter vendor.

## Batas keamanan dan operasi

F0-05 tidak mengimplementasikan canAccessPanel role/status/flag, Policies, username login, penonaktifan remember-me, throttle, forced password change, revokasi sesi atau IDOR/Livewire pengguna autentikasi. User tetap scaffold bawaan. Dokumentasi Filament menyebut User lokal mendapat akses panel secara default; fondasi ini belum boleh dianggap panel aman/siap pengguna nyata. Tidak membuat atau menguji akun autentikasi. Implementasi keamanan F1 tetap wajib checkpoint manusia PRD 15.2 atas rancangan/tes negatif dan sebelum Done; review AI tidak menggantikannya.

Flag default false adalah pengaturan scaffold, bukan keputusan Balai menunda K-08. Tes flag true memakai environment sintetis. Perubahan flag pada instalasi dengan config/route cache mengharuskan cache dibersihkan/dibangun ulang; verifikasi hosting/cache termasuk tugas selanjutnya. Build/browser/manual smoke F0-06/F0-08 belum selesai.

Tidak menjalankan migration/seeder, memproses data pribadi, commit/push atau mengubah dependency. G0 dan K-08 tetap terbuka.

## Review akhir

Review AI read-only melalui skill requesting-code-review tidak menemukan Critical/Important/Minor pada provider/config/template/tes dalam scope. API dan pemulihan flag melalui lifecycle Laravel diperiksa; tidak membaca .env/.env.testing, menjalankan query data atau mengubah file. Ini bukan checkpoint manusia area kritis F1.
