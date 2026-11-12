# F0-04 - MySQL development/testing lokal

Tanggal: 12 November 2026. Branch: fase/F0-04-mysql-local.
Status: koneksi development dan testing lokal terverifikasi; tidak meluluskan fase F0 atau migration/constraint domain F1.

## AC dan perubahan

AC F0-04/NFR-09: pakai MySQL lokal, pisahkan development/testing, periksa koneksi dengan fixture sintetis bila data dibutuhkan. Tes tugas ini hanya membaca metadata; tidak membuat model atau memakai data pribadi.

- Development tetap database yang sudah ada: db_sikad_balai, loopback port 3306. .env development dibaca secukupnya di memori untuk konfigurasi, tidak ditampilkan atau diubah.
- Database khusus testing: db_sikad_balai_testing, dibuat kosong melalui CREATE DATABASE IF NOT EXISTS. Tidak menyalin data development atau menjalankan migration, migrate:fresh, reset, seeder, INSERT/UPDATE/DELETE.
- Kedua database memakai MySQL Community Server 8.0.30. Default database utf8mb4 / utf8mb4_0900_ai_ci mengikuti database development yang sudah ada. Ini bukan finalisasi tipe/collation FK dataset wilayah; keputusan F1-01 tetap belum diverifikasi.
- config/database.php memakai fallback default mysql.
- .env.example dan .env.testing.example berisi placeholder DB_USERNAME/DB_PASSWORD/APP_KEY yang kosong. .env.testing lokal dibuat dengan kredensial DB dari .env dan APP_KEY testing baru; rahasia tidak ditampilkan, tidak disimpan di dokumentasi, dan file diabaikan Git.
- phpunit.xml memakai server APP_ENV=testing, DB_CONNECTION=mysql, DB_DATABASE=db_sikad_balai_testing, DB_URL kosong. Host/port/kredensial dibaca dari environment lokal testing/CI; tidak ditulis dalam XML.
- tests/Feature/DatabaseConnectionTest.php dibuat via php artisan make:test --phpunit DatabaseConnectionTest --no-interaction. Tes hanya memeriksa environment, driver, DATABASE()/VERSION(), kesesuaian database aktif dan suffix _testing serta penolakan identitas MariaDB. Tidak menggunakan RefreshDatabase/LazilyRefreshDatabase atau migration.

## Dokumentasi API

Laravel Boost search-docs, paket laravel/framework@13.x, queries testing environment .env.testing phpunit.xml database dan database configuration mysql connections. Sumber:
- https://github.com/laravel/docs/blob/13.x/testing.md (environment, .env.testing menggantikan .env pada tes)
- https://github.com/laravel/docs/blob/13.x/database.md (konfigurasi MySQL, DDL dapat implicit commit)

Perilaku environment diverifikasi langsung pada paket terpasang:
- vendor/phpunit/phpunit/src/TextUI/Configuration/PhpHandler.php: handleEnvVariables mengubah putenv/$_ENV, handleServerVariables mengubah $_SERVER.
- vendor/vlucas/phpdotenv/src/Repository/RepositoryBuilder.php: ServerConstAdapter dibaca sebelum EnvConstAdapter.
- vendor/laravel/framework/src/Illuminate/Support/Env.php memakai repository default tersebut.
- vendor/phpunit/phpunit/phpunit.xsd mendukung elemen server.
- Assertions string yang dipakai diperiksa pada vendor/phpunit/phpunit/src/Framework/Assert.php.

## Metadata development sebelum perubahan

Laravel Boost database-connections: default_connection=mysql.
Laravel Boost database-query (mysql):

```sql
SELECT DATABASE() AS database_name, VERSION() AS server_version,
       @@character_set_database AS charset_name,
       @@collation_database AS collation_name;
```

```json
[{"database_name":"db_sikad_balai","server_version":"8.0.30","charset_name":"utf8mb4","collation_name":"utf8mb4_0900_ai_ci"}]
```

Query information_schema.SCHEMATA untuk dua nama target hanya menemukan db_sikad_balai; testing belum ada. Tidak membaca baris tabel aplikasi.

## Red - tes sebelum perubahan konfigurasi

Perintah:

```powershell
php artisan test --compact tests/Feature/DatabaseConnectionTest.php
```

Exit 1. Keluaran aktual:

```text
?
  ????????????????????????????????????????????????????????????????????????????????????????????????????????????????????
   FAILED  Tests\Feature\DatabaseConnectionTest > testing connects to a dedicated mysql database
  Failed asserting that two strings are identical.
--- Expected
+++ Actual
@@ @@
-'mysql'
+'sqlite'

  at tests\Feature\DatabaseConnectionTest.php:16
     12?         $this->assertTrue($this->app->environment('testing'));
     13?
     14?         $connection = DB::connection();
     15?
  ?  16?         $this->assertSame('mysql', $connection->getDriverName());
     17?
     18?         $metadata = $connection->selectOne('SELECT DATABASE() AS database_name, VERSION() AS server_version');
     19?
     20?         $this->assertNotNull($metadata);

  1   tests\Feature\DatabaseConnectionTest.php:16


  Tests:    1 failed (2 assertions)
  Duration: 4.15s
```

Kegagalan yang diharapkan: actual sqlite, expected mysql. Bukan kegagalan setup/namespace.

## Penyiapan database dan environment

Pembuatan database dijalankan dengan izin di luar sandbox memakai PHP PDO; kredensial diparse di memori melalui Dotenv dari .env. Sebelum koneksi, skrip memeriksa APP_ENV=local, DB_CONNECTION=mysql, host loopback, DB_DATABASE=db_sikad_balai dan DB_URL kosong. Satu statement mutasi:

```sql
CREATE DATABASE IF NOT EXISTS `db_sikad_balai_testing`
CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
```

Exit 0: Testing database ensured: db_sikad_balai_testing; development schema unchanged.
Tidak mencetak kredensial atau menjalankan perintah mutasi pada development.

Tes koneksi setelah konfigurasi MySQL pertama: exit 0, 1 passed (6 assertions). Suite awal: exit 0, 3 passed (8 assertions).

## Pemeriksaan environment tercemar dan perbaikannya

Percobaan dengan variabel proses DB_CONNECTION=sqlite dan DB_DATABASE=db_sikad_balai masih gagal saat XML memakai env force=true. Keluaran: expected mysql, actual sqlite; 1 failure (2 assertions), exit 1. Penyebabnya prioritas $_SERVER di Dotenv, bukan kegagalan MySQL.

Perbaikan mengganti empat target environment/DB pada XML menjadi server. Pemeriksaan ulang:

```powershell
$env:DB_CONNECTION = 'sqlite'
$env:DB_DATABASE = 'db_sikad_balai'
php vendor/phpunit/phpunit/phpunit tests/Feature/DatabaseConnectionTest.php
```

Exit 0:

```text
PHPUnit 12.5.43 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.5.11
Configuration: C:\laragon\www\sikad_balai_batibati\phpunit.xml

.                                                                   1 / 1 (100%)

Time: 00:01.430, Memory: 48.00 MB

OK (1 test, 6 assertions)
```

Pengujian akhir seluruh suite, dengan APP_ENV/DB_URL ikut tercemar:

```powershell
$env:APP_ENV = 'production'
$env:DB_CONNECTION = 'sqlite'
$env:DB_DATABASE = 'db_sikad_balai'
$env:DB_URL = 'mysql://127.0.0.1/db_sikad_balai'
php artisan test --compact
```

Variabel di atas hanya pada proses shell pemeriksaan, tidak ditulis ke .env/config global. Exit 0:

```text
...

  Tests:    3 passed (8 assertions)
  Duration: 3.23s
```

Jumlah 3 tes terdiri dari tes contoh Unit, tes contoh HTTP halaman awal dan tes koneksi MySQL baru. Bukan bukti login/panel/IDOR/constraint/konkurensi atau fitur domain.

## Formatter, Git dan pemeriksaan akhir

- php vendor/laravel/pint/builds/pint --dirty --format agent dijalankan pada host, exit 0. Output agent result=fixed untuk line_ending config/database.php dan tests/Feature/DatabaseConnectionTest.php. Tes dijalankan ulang sesudah formatter.
- git check-ignore -v --no-index .env .env.testing .env.example .env.testing.example: .env/.env.testing diabaikan; template cocok pengecualian ! sehingga dapat dilacak.
- git status --short --branch menunjukkan fase/F0-04-mysql-local; .env/.env.testing tidak tercantum.
- git diff --check: exit 0; hanya peringatan normalisasi CRLF/LF pada file teks.
- Review AI read-only melalui skill requesting-code-review tidak menemukan Critical/Important/Minor pada lima file konfigurasi/tes dalam scope. Tidak membaca rahasia atau query data. Ini bukan pengganti checkpoint manusia area kritis domain.

## Metadata database setelah pemeriksaan

Query Laravel Boost hanya information_schema untuk dua nama target:

```json
[{"database_name":"db_sikad_balai","charset_name":"utf8mb4","collation_name":"utf8mb4_0900_ai_ci","table_count":9},{"database_name":"db_sikad_balai_testing","charset_name":"utf8mb4","collation_name":"utf8mb4_0900_ai_ci","table_count":0}]
```

Development sudah memiliki tabel sebelum tugas ini; tidak menginspeksi isi/PII-nya. Testing masih nol tabel. CI/dua panel ada pada tugas F0 berikutnya; constraint/migration domain dan uji konkurensi baru F1/modul terkait. Tidak ada commit/push. G0 dan K-08 tetap terbuka.
