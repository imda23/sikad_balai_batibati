# F0-01 - Inventaris ulang lingkungan lokal

Tanggal: 12 November 2026, sekitar 09:35 WITA (+08:00).
Lingkungan: PowerShell, Laragon Windows; workspace C:/laragon/www/sikad_balai_batibati.

## Cakupan dan hasil

Inventaris F0-01 selesai: PHP CLI 8.5.11 Laragon, Composer 2.11.1 memakai PHP Laragon, Node v26.3.0 dan npm 11.16.0 dari instalasi Windows, klien/binary server MySQL 8.0.30 Laragon. Proses mysqld terdeteksi; belum menguji autentikasi atau koneksi database.

Kendala aktual: npm.ps1 ditolak execution policy PowerShell; npm.cmd --version berhasil tanpa mengubah policy. Git/Composer melaporkan dubious ownership; status Git, branch, remote private dan akses Git belum terverifikasi. Tidak menambah safe.directory, mengubah ownership/PATH, atau membuat branch/commit. SID pada keluaran disamarkan.

## Perintah dan keluaran aktual

### Pemeriksaan 1

```powershell
Get-Command php, composer, node, npm, mysql, mysqld -ErrorAction SilentlyContinue | Select-Object Name,Source
php --version
php --ini
php -r 'echo PHP_BINARY, PHP_EOL;'
```

Exit code batch: 0. Batch pertama tidak membuktikan semua nama ditemukan hanya dari exit code; lihat daftar resolusi. Batch kedua gagal pada npm.ps1 dan batch ketiga pada git status.

```text
PHP 8.5.11 (cli) (built: Sep 22 2026 13:50:46) (ZTS Visual C++ 2022 x64)
Copyright (c) The PHP Group
Built by The PHP Group
Zend Engine v4.5.11, Copyright (c) Zend Technologies
    with Zend OPcache v8.5.11, Copyright (c), by Zend Technologies
Configuration File (php.ini) Path: ""
Loaded Configuration File:         "C:\laragon\bin\php\php-8.5.11-Win32-vs17-x64\php.ini"
Scan for additional .ini files in: (none)
Additional .ini files parsed:      (none)
C:\laragon\bin\php\php-8.5.11-Win32-vs17-x64\php.exe
Name         Source
----         ------
php.exe      C:\laragon\bin\php\php-8.5.11-Win32-vs17-x64\php.exe
composer.bat C:\ProgramData\ComposerSetup\bin\composer.bat
node.exe     C:\Program Files\nodejs\node.exe
npm.ps1      C:\Program Files\nodejs\npm.ps1
mysql.exe    C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysql.exe
mysqld.exe   C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysqld.exe
```

### Pemeriksaan 2

```powershell
composer --version
node --version
npm --version
```

Exit code batch: 1. Batch pertama tidak membuktikan semua nama ditemukan hanya dari exit code; lihat daftar resolusi. Batch kedua gagal pada npm.ps1 dan batch ketiga pada git status.

```text
The repository at "C:\laragon\www\sikad_balai_batibati" does not have the correct ownership and git refuses to use it:

fatal: detected dubious ownership in repository at 'C:/laragon/www/sikad_balai_batibati'
'C:/laragon/www/sikad_balai_batibati' is owned by:
'[SID disamarkan]'
but the current user is:
'[SID disamarkan]'
To add an exception for this directory, call:

git config --global --add safe.directory C:/laragon/www/sikad_balai_batibati

Composer version 2.11.1 2026-10-30 14:52:10
PHP version 8.5.11 (C:\laragon\bin\php\php-8.5.11-Win32-vs17-x64\php.exe)
Run the "diagnose" command to get more detailed diagnostics output.
v26.3.0
npm : File C:\Program Files\nodejs\npm.ps1 cannot be loaded because running scripts is disabled on this system. For
more information, see about_Execution_Policies at https:/go.microsoft.com/fwlink/?LinkID=135170.
At line:2 char:37
+ composer --version; node --version; npm --version
+                                     ~~~
    + CategoryInfo          : SecurityError: (:) [], PSSecurityException
    + FullyQualifiedErrorId : UnauthorizedAccess
```

### Pemeriksaan 3

```powershell
Get-ChildItem C:/laragon/bin/mysql -Directory | Select-Object -ExpandProperty FullName
Get-Process mysqld -ErrorAction SilentlyContinue | Select-Object ProcessName,Id,Path
Get-Item .git -Force -ErrorAction SilentlyContinue | Select-Object FullName,Attributes
git status --short
```

Exit code batch: 1. Batch pertama tidak membuktikan semua nama ditemukan hanya dari exit code; lihat daftar resolusi. Batch kedua gagal pada npm.ps1 dan batch ketiga pada git status.

```text
C:\laragon\bin\mysql\mysql-8.0.30-winx64

fatal: detected dubious ownership in repository at 'C:/laragon/www/sikad_balai_batibati'
'C:/laragon/www/sikad_balai_batibati' is owned by:
	'[SID disamarkan]'
but the current user is:
	'[SID disamarkan]'
To add an exception for this directory, call:

	git config --global --add safe.directory C:/laragon/www/sikad_balai_batibati
ProcessName   Id Path
-----------   -- ----
mysqld       824 C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysqld.exe
mysqld      8800 C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysqld.exe
```

### Pemeriksaan lanjutan

```powershell
npm.cmd --version
mysql --version
mysqld --version
Get-Process mysqld | Select-Object ProcessName,Id,Path
Get-Date -Format 'yyyy-MM-dd HH:mm:ss K'
```

Exit code batch: 0.

```text
11.16.0
C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysql.exe  Ver 8.0.30 for Win64 on x86_64 (MySQL Community Server - GPL)
C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysqld.exe  Ver 8.0.30 for Win64 on x86_64 (MySQL Community Server - GPL)

ProcessName   Id Path
-----------   -- ----
mysqld       824 C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysqld.exe
mysqld      8800 C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysqld.exe
2026-11-12 09:35:12 +08:00
```

## Batas bukti dan tindak lanjut

- F0-01 hanya inventaris, bukan kelulusan fase F0 atau pengujian fitur aplikasi.
- F0-02 memverifikasi versi paket terpasang/kompatibilitas; F0-03 memeriksa Git/private repository; F0-04 memeriksa koneksi serta pemisahan MySQL development/testing.
- F0-05 dan seterusnya belum selesai. Tidak ada migration, build, PHPUnit atau perubahan kode aplikasi pada tugas ini.
- G0 dan keputusan K-08 tetap terbuka. Tidak membaca isi .env, mengakses data pribadi, atau menulis kredensial pada bukti ini.
