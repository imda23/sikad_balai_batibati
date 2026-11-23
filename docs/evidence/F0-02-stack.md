# F0-02 - Verifikasi stack lokal dan versi terkunci

Tanggal: 12 November 2026, sekitar 09:40 WITA (+08:00).

## Keputusan dan batas kelulusan

Gunakan paket yang sudah terkunci, tanpa install/update dependency: PHP CLI Laragon 8.5.11, Laravel 13.39.0, Filament 5.11.1, Livewire 4.4.8, PHPUnit 12.5.43, Pint 1.32.1, Tailwind/@tailwindcss/vite 4.3.4, Vite 7.3.7, laravel-vite-plugin 2.1.0, Node 26.3.0 dan npm 11.16.0.

F0-02 selesai untuk kompatibilitas dan runner lokal: 148 paket Composer cocok versi lockfile, persyaratan platform berhasil, manifest Composer valid, paket frontend inti cocok versi lockfile, Artisan dan PHPUnit berjalan. Versi aktual paket dicek melalui composer show --direct, installed.json, package-lock.json dan package.json di node_modules. Perbandingan versi tidak memverifikasi checksum semua berkas vendor/node_modules.

## Persyaratan yang dicocokkan

- Dokumentasi Laravel 13: PHP >=8.3 dan ekstensi server dasar. composer.json paket Laravel lokal mensyaratkan PHP ^8.3.
- Dokumentasi Filament 5: PHP >=8.2, Laravel >=11.28, Tailwind >=4.1. Paket filament/support 5.11.1 menerima illuminate/contracts ^13.0 dan mensyaratkan Livewire ^4.4.8; Livewire lokal menerima Illuminate ^13.0.
- PHPUnit 12.5.43 lokal mensyaratkan PHP >=8.3; runner berjalan pada 8.5.11.
- Vite 7.3.7 dan laravel-vite-plugin 2.1.0 mensyaratkan Node ^20.19.0 || >=22.12.0; Node 26.3.0 memenuhi rentang ini. Tailwind 4.3.4 memenuhi batas Filament >=4.1.
- php -m membuktikan ekstensi native dasar, intl dan pdo_mysql tersedia. check-platform-reqs sendiri dapat menerima polyfill, sehingga daftar ekstensi diperiksa terpisah.

Dokumentasi diperoleh lewat Laravel Boost search-docs, paket laravel/framework, filament/filament dan livewire/livewire; queries installation requirements PHP version serta installation requirements Livewire Tailwind.

Sumber resmi:
- https://github.com/laravel/docs/blob/13.x/deployment.md#server-requirements
- https://github.com/filamentphp/filament/blob/5.x/docs/01-introduction/02-installation.md
- Manifest paket terpasang dan lockfile lokal adalah bukti constraint untuk versi aktual, bukan asumsi dari contoh skill.

## Perintah dan keluaran aktual

### composer show --direct --no-interaction

Exit code: 0.

```text
The repository at "C:\laragon\www\sikad_balai_batibati" does not have the correct ownership and git refuses to use it:

fatal: detected dubious ownership in repository at 'C:/laragon/www/sikad_balai_batibati'
'C:/laragon/www/sikad_balai_batibati' is owned by:
'[SID disamarkan]'
but the current user is:
'[SID disamarkan]'
To add an exception for this directory, call:

git config --global --add safe.directory C:/laragon/www/sikad_balai_batibati

fakerphp/faker       1.24.1  Faker is a PHP library that generates fake data for you.
filament/filament    5.11.1  A collection of full-stack components for accelerated Laravel app development.
laravel/boost        2.10.4  Laravel Boost accelerates AI-assisted development by providing the essential context ...
laravel/framework    13.39.0 The Laravel Framework.
laravel/pail         1.2.7   Easily delve into your Laravel application's log files directly from the command line.
laravel/pint         1.32.1  An opinionated code formatter for PHP.
laravel/tinker       3.0.2   Powerful REPL for the Laravel framework.
mockery/mockery      1.6.15  Mockery is a simple yet flexible PHP mock object framework
nunomaduro/collision 8.9.5   Cli error handling for console/command-line PHP applications.
phpunit/phpunit      12.5.43 The PHP Unit Testing framework.
```

### composer check-platform-reqs --no-interaction

Exit code: 0.

```text
The repository at "C:\laragon\www\sikad_balai_batibati" does not have the correct ownership and git refuses to use it:

fatal: detected dubious ownership in repository at 'C:/laragon/www/sikad_balai_batibati'
'C:/laragon/www/sikad_balai_batibati' is owned by:
'[SID disamarkan]'
but the current user is:
'[SID disamarkan]'
To add an exception for this directory, call:

git config --global --add safe.directory C:/laragon/www/sikad_balai_batibati

Checking platform requirements for packages in the vendor dir
composer-runtime-api 2.2.2      success
ext-ctype            *          success provided by symfony/polyfill-ctype
ext-dom              20031129   success
ext-fileinfo         8.5.11     success
ext-filter           8.5.11     success
ext-hash             8.5.11     success
ext-iconv            8.5.11     success
ext-intl             8.5.11     success
ext-json             8.5.11     success
ext-libxml           8.5.11     success
ext-mbstring         *          success provided by symfony/polyfill-mbstring
ext-openssl          8.5.11     success
ext-pcre             8.5.11     success
ext-phar             8.5.11     success
ext-session          8.5.11     success
ext-tokenizer        8.5.11     success
ext-xml              8.5.11     success
ext-xmlreader        8.5.11     success
ext-xmlwriter        8.5.11     success
ext-zip              1.22.8     success
php                  8.5.11     success
```

### composer validate --no-check-publish --no-interaction

Exit code: 0.

```text
The repository at "C:\laragon\www\sikad_balai_batibati" does not have the correct ownership and git refuses to use it:

fatal: detected dubious ownership in repository at 'C:/laragon/www/sikad_balai_batibati'
'C:/laragon/www/sikad_balai_batibati' is owned by:
'[SID disamarkan]'
but the current user is:
'[SID disamarkan]'
To add an exception for this directory, call:

git config --global --add safe.directory C:/laragon/www/sikad_balai_batibati

The repository at "." does not have the correct ownership and git refuses to use it:

fatal: detected dubious ownership in repository at 'C:/laragon/www/sikad_balai_batibati'
'C:/laragon/www/sikad_balai_batibati' is owned by:
'[SID disamarkan]'
but the current user is:
'[SID disamarkan]'
To add an exception for this directory, call:

git config --global --add safe.directory C:/laragon/www/sikad_balai_batibati

./composer.json is valid
```

### php -m

Exit code: 0.

```text
[PHP Modules]
bcmath
calendar
Core
ctype
curl
date
dom
exif
fileinfo
filter
gd
hash
iconv
intl
json
lexbor
libxml
mbstring
mysqli
mysqlnd
openssl
pcre
PDO
pdo_mysql
Phar
random
readline
Reflection
session
SimpleXML
SPL
standard
tokenizer
uri
xml
xmlreader
xmlwriter
xsl
Zend OPcache
zip
zlib

[Zend Modules]
Zend OPcache
```

### Perbandingan lockfile dengan paket lokal (Python UTF-8)

Exit code: 0.

```text
Composer lock/installed differences: []
Installed packages: 148 Locked packages: 148
laravel/framework v13.39.0 requires: {"brick/math": "^0.14.2 || ^0.15 || ^0.16 || ^0.17 || ^0.18 || ^0.19 || ^0.20 || ^1.0", "composer-runtime-api": "^2.2", "doctrine/inflector": "^2.0.5", "dragonmantank/cron-expression": "^3.4", "egulias/email-validator": "^4.0", "ext-ctype": "*", "ext-filter": "*", "ext-hash": "*", "ext-mbstring": "*", "ext-openssl": "*", "ext-session": "*", "ext-tokenizer": "*", "fruitcake/php-cors": "^1.3", "guzzlehttp/guzzle": "^7.8.2 || ^8.0", "guzzlehttp/promises": "^2.0.3 || ^3.0", "guzzlehttp/psr7": "^2.9 || ^3.0", "guzzlehttp/uri-template": "^1.0 || ^2.0", "laravel/prompts": "^0.3.25", "laravel/serializable-closure": "^2.0.10", "league/commonmark": "^2.8.1", "league/flysystem": "^3.25.1", "league/flysystem-local": "^3.25.1", "league/uri": "^7.5.1", "monolog/monolog": "^3.10", "nesbot/carbon": "^3.8.4", "nunomaduro/termwind": "^2.0", "php": "^8.3", "psr/container": "^1.1.1 || ^2.0.1", "psr/http-message": "^1.0 || ^2.0", "psr/log": "^1.0 || ^2.0 || ^3.0", "psr/simple-cache": "^1.0 || ^2.0 || ^3.0", "ramsey/uuid": "^4.7", "symfony/console": "^7.4.0 || ^8.0.0", "symfony/error-handler": "^7.4.0 || ^8.0.0", "symfony/finder": "^7.4.0 || ^8.0.0", "symfony/http-foundation": "^7.4.0 || ^8.0.0", "symfony/http-kernel": "^7.4.0 || ^8.0.0", "symfony/mailer": "^7.4.0 || ^8.0.0", "symfony/mime": "^7.4.0 || ^8.0.0", "symfony/polyfill-php84": "^1.36", "symfony/polyfill-php85": "^1.36", "symfony/polyfill-php86": "^1.36", "symfony/process": "^7.4.5 || ^8.0.5", "symfony/routing": "^7.4.0 || ^8.0.0", "symfony/uid": "^7.4.0 || ^8.0.0", "symfony/var-dumper": "^7.4.0 || ^8.0.0", "tijsverkoyen/css-to-inline-styles": "^2.2.5", "vlucas/phpdotenv": "^5.6.1", "voku/portable-ascii": "^2.0.2"}
filament/filament v5.11.1 requires: {"chillerlan/php-qrcode": "^5.0", "composer-runtime-api": "^2.1", "filament/actions": "self.version", "filament/forms": "self.version", "filament/infolists": "self.version", "filament/notifications": "self.version", "filament/schemas": "self.version", "filament/support": "self.version", "filament/tables": "self.version", "filament/widgets": "self.version", "php": "^8.2", "pragmarx/google2fa": "^8.0|^9.0", "pragmarx/google2fa-qrcode": "^3.0|^4.0"}
filament/support v5.11.1 requires: {"blade-ui-kit/blade-heroicons": "^2.5", "composer-runtime-api": "^2.1", "composer/class-map-generator": "^1.6", "danharrin/livewire-rate-limiting": "^2.0", "ext-intl": "*", "illuminate/contracts": "^11.28|^12.0|^13.0", "kirschbaum-development/eloquent-power-joins": "^4.0", "league/uri-components": "^7.0", "livewire/livewire": "^4.4.8", "nette/php-generator": "^4.0", "php": "^8.2", "ryangjchandler/blade-capture-directive": "^1.0", "spatie/invade": "^2.0", "spatie/laravel-package-tools": "^1.9", "symfony/console": "^7.0|^8.0", "symfony/html-sanitizer": "^7.0|^8.0"}
livewire/livewire v4.4.8 requires: {"illuminate/database": "^10.0|^11.0|^12.0|^13.0", "illuminate/routing": "^10.0|^11.0|^12.0|^13.0", "illuminate/support": "^10.0|^11.0|^12.0|^13.0", "illuminate/validation": "^10.0|^11.0|^12.0|^13.0", "laravel/prompts": "^0.1.24|^0.2|^0.3", "league/mime-type-detection": "^1.9", "php": "^8.1", "symfony/console": "^6.0|^7.0|^8.0", "symfony/http-kernel": "^6.2|^7.0|^8.0"}
phpunit/phpunit 12.5.43 requires: {"ext-dom": "*", "ext-filter": "*", "ext-json": "*", "ext-libxml": "*", "ext-mbstring": "*", "ext-xmlwriter": "*", "myclabs/deep-copy": "^1.14.0", "phar-io/manifest": "^2.0.4", "phar-io/version": "^3.2.1", "php": ">=8.3", "phpunit/php-code-coverage": "^12.5.8", "phpunit/php-file-iterator": "^6.0.2", "phpunit/php-invoker": "^6.0.0", "phpunit/php-text-template": "^5.0.1", "phpunit/php-timer": "^8.0.0", "sebastian/cli-parser": "^4.2.1", "sebastian/comparator": "^7.1.8", "sebastian/diff": "^7.0.1", "sebastian/environment": "^8.1.2", "sebastian/exporter": "^7.0.3", "sebastian/global-state": "^8.0.3", "sebastian/object-enumerator": "^7.0.0", "sebastian/recursion-context": "^7.0.1", "sebastian/type": "^6.0.4", "sebastian/version": "^6.0.1", "staabm/side-effects-detector": "^1.0.5"}
tailwindcss locked: 4.3.4 installed: 4.3.4 engines: {}
@tailwindcss/vite locked: 4.3.4 installed: 4.3.4 engines: {}
vite locked: 7.3.7 installed: 7.3.7 engines: {'node': '^20.19.0 || >=22.12.0'}
laravel-vite-plugin locked: 2.1.0 installed: 2.1.0 engines: {'node': '^20.19.0 || >=22.12.0'}
```

Perbandingan Python: baca composer.lock packages+packages-dev dan vendor/composer/installed.json sebagai UTF-8; bandingkan name/version semua 148 paket. Untuk frontend, bandingkan version/engines node_modules/tailwindcss, @tailwindcss/vite, vite dan laravel-vite-plugin dengan package-lock.json. Perintah dijalankan melalui here-string PowerShell ke python -, bukan skrip aplikasi yang disimpan.

### npm.cmd ls --depth=0 (keluaran awal batch)

Exit code: belum tersedia.

```text
sikad_balai_batibati@ C:\laragon\www\sikad_balai_batibati
??? @tailwindcss/vite@4.3.4
??? axios@1.21.0
??? concurrently@9.2.5
??? laravel-vite-plugin@2.1.0
??? tailwindcss@4.3.4
??? vite@7.3.7
```

Batch npm ls, PHPUnit --version, Artisan --version dan Pint --help sempat dilaporkan berjalan; saat ditutup/poll terakhir seluruh keluaran lanjutan tersedia dengan exit 0. Perintah PHPUnit dan Artisan juga dijalankan ulang secara terpisah dan berhasil.

### php vendor/phpunit/phpunit/phpunit --version

Exit code: 0.

```text
PHPUnit 12.5.43 by Sebastian Bergmann and contributors.
```

### php artisan --version

Exit code: 0.

```text
Laravel Framework 13.39.0
```

### php vendor/laravel/pint/builds/pint --help

Exit code: 0.

```text
Description:
  Fix the coding style of the given path

Usage:
  default [options] [--] [<path>...]

Arguments:
  path                                 The path to fix [default: ["C:\laragon\www\sikad_balai_batibati"]]

Options:
      --blade                          Enable the [Pint/laravel_blade] rule to format Blade files
      --config=CONFIG                  The configuration that should be used
      --no-config                      Disable loading any configuration file
      --preset=PRESET                  The preset that should be used
      --test                           Test for code style errors without fixing them
      --bail                           Test for code style errors without fixing them and stop on first error
      --repair                         Fix code style errors but exit with status 1 if there were any changes made
      --diff=DIFF                      Only fix files that have changed since branching off from the given branch
      --dirty                          Only fix files that have uncommitted changes
      --format=FORMAT                  The output format that should be used
      --output-to-file=OUTPUT-TO-FILE  Output the test results to a file at this path
      --output-format=OUTPUT-FORMAT    The format that should be used when outputting the test results to a file
      --stdin-filename=STDIN-FILENAME  File path context for stdin input
      --cache-file=CACHE-FILE          The path to the cache file
  -p, --parallel                       Runs the linter in parallel (Experimental)
      --max-processes=MAX-PROCESSES    The number of processes to spawn when using parallel execution
  -h, --help                           Display help for the given command. When no command is given display help for the default command
      --silent                         Do not output any message
  -q, --quiet                          Only errors are displayed. All other output is suppressed
  -V, --version                        Display this application version
      --ansi|--no-ansi                 Force (or disable --no-ansi) ANSI output
  -n, --no-interaction                 Do not ask any interactive question
      --env[=ENV]                      The environment the command should run under
  -v|vv|vvv, --verbose                 Increase the verbosity of messages: 1 for normal output, 2 for more verbose output and 3 for debug
```

### php vendor/phpunit/phpunit/phpunit tests/Unit/ExampleTest.php

Exit code: 0.

```text
PHPUnit 12.5.43 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.5.11
Configuration: C:\laragon\www\sikad_balai_batibati\phpunit.xml

.                                                                   1 / 1 (100%)

Time: 00:00.041, Memory: 22.00 MB

OK (1 test, 1 assertion)
```

## Kesalahan pemeriksaan dan batas bukti

- Percobaan Python pertama memakai encoding default Windows dan gagal UnicodeDecodeError pada composer.lock; ulang dengan encoding UTF-8 berhasil. Ini kesalahan skrip pemeriksaan, bukan kegagalan paket.
- Percobaan php -r untuk menampilkan extension_loaded gagal parse error akibat quoting shell; tidak dipakai sebagai bukti ekstensi. php -m berhasil dan menjadi bukti pengganti.
- Composer tetap mengeluarkan peringatan Git dubious ownership, meskipun perintah Composer di atas exit 0; F0-03/branch/private repository belum selesai. SID disamarkan.
- Tes contoh Unit hanya assertTrue(true): hasilnya membuktikan runner dapat berjalan, bukan validasi domain atau fitur. Tidak menambah tes yang meniru implementasi.
- phpunit.xml masih SQLite in-memory; tidak menjalankan pengujian DB/constraint/konkurensi atau menyatakan MySQL tervalidasi. F0-04/F0-07 menyiapkan testing MySQL.
- Pint --help membuktikan opsi dirty/format tersedia, bukan menjalankan formatter atau memverifikasi semua nilai format. Tidak ada perubahan PHP pada tugas ini.
- Build frontend, dua panel, browser/Livewire, CI, keamanan, hosting dan audit dependency belum dibuktikan oleh F0-02. Hosting harus memeriksa seluruh versi terkunci, bukan hanya minimum Laravel/Filament.
- Tidak mengubah dependency/config/kode aplikasi atau menjalankan migration. G0/K-08 tetap terbuka. Tidak ada branch/commit dibuat.
