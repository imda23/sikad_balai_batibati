<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.5. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>

# Instruksi AI Coding Agent (v0.8)

## Override alur kerja pengguna — 14 November 2026

Mulai F1-10, pengguna secara eksplisit mendelegasikan penyelesaian satu task penuh kepada agen tanpa review/persetujuan manusia tambahan. Instruksi percakapan ini mengesampingkan gerbang review manusia pada aturan di bawah dan PRD §15.2 untuk alur pengerjaan agen. Agen tetap wajib merancang, menulis/membuktikan tes negatif sebelum implementasi kritis, menjalankan pengujian/formatter/CI, melakukan review teknis dan menutup temuan, memperbarui dokumen serta melaporkan hasil aktual sebelum mencentang task. Jangan mengarang persetujuan manusia; catat delegasi ini sebagai dasar alur kerja.

Delegasi ini tidak menutup G0/persetujuan formal Balai, tidak mengizinkan data pribadi nyata sebelum G0, dan tidak mengubah cakupan MVP, K-08, kepemilikan sistem atau prasyarat hosting. Jangan menulis ulang riwayat Git atau melakukan merge/deployment tanpa instruksi terkait.

## Hierarki sumber kebenaran
1. `docs/PRD.md` menentukan kebutuhan, role, cakupan MVP, keputusan K-01..K-11 dan batas verifikasi lapangan.
2. `docs/schema_database.md` menentukan skema/relasi data; cocokkan dengan PRD sebelum migration.
3. `docs/architecture.md`, `docs/security.md`, `docs/design_system.md`, `docs/testing.md`, `docs/performance.md` mengatur implementasi terkait.
4. `docs/tasks.md` adalah rencana implementasi dan bukti progres; tidak mengesampingkan PRD atau skema.
5. `docs/deployment_guide.md`, `docs/backup_recovery.md` dan `docs/import_data_awal.md` mengatur operasi; `docs/admin_user_guide.md` untuk pengguna.
6. `docs/CHANGELOG.md` mencatat keputusan dan daftar keputusan terbuka.

Jika dokumen bertentangan, jangan memilih diam-diam: laporkan konflik dan minta keputusan.

## Aturan wajib
- Implementasikan hanya fitur MVP PRD. Jangan membuat modul Yan KB/Laporan Internal Kantor, laporan kegiatan/Dallap, atau ekspor/cetak tanpa permintaan eksplisit.
- Hanya role Admin dan Kader. PLKB/Pimpinan bukan akun login.
- **Keputusan terbuka K-08 (panel Kader):** fitur bertanda `[K-08]` di `tasks.md` dikerjakan setelah seluruh fitur Admin F6 selesai dan sebelum F7, di balik feature flag `KADER_PANEL_ENABLED`. Fondasi dua panel dan keamanan bersama tetap dibangun pada F0/F1 menggunakan data sintetis, termasuk pengujian flag aktif/mati. Cakupan Kader tetap menjadi kewenangan Balai pada DG-1; bila ditunda, catat tugas/US terkait sebagai Ditunda berdasarkan keputusan tertulis di `docs/CHANGELOG.md`. Jangan menghapus atau memperluas cakupannya sebelum keputusan dicatat; bila ragu, tanyakan.
- **Data nyata:** jangan memproses, menyimpan, atau menulis data pribadi nyata (NIK, telepon, alamat) di repo, fixture, log, atau percakapan sebelum gerbang G0 (berita acara persetujuan, PRD §16.1) terpenuhi. Gunakan data sintetis.
- Lindungi semua endpoint dengan autentikasi/otorisasi backend, validasi server-side dan audit yang relevan.
- Gunakan transaksi/locking untuk pergantian penugasan dan keanggotaan (kunci baris induk dalam urutan tetap); jangan menghapus histori.
- Jangan mengarang kode SIGA atau daftar enum resmi. Terapkan rate limiting dan target uji sesuai PRD §11 (K-01, K-05); jangan menyatakan SLA/hasil test tanpa bukti.
- NIK pada audit/log/daftar harus tersamar; jangan mencatat password, token, atau NIK lengkap di log.
- Jangan commit `.env`, credential, data pribadi asli, backup, berkas CSV sumber impor, atau password sementara.
- Setiap perubahan fitur sertakan feature tests (termasuk negative/IDOR) dan update dokumen bila perlu.
- Sebelum coding, ringkas rencana, file yang akan diubah dan AC terkait. Setelah coding, laporkan test yang benar-benar dijalankan beserta hasilnya (perintah dan output nyata).

## Cara bekerja
- Satu tugas atau satu kelompok kecil tugas per permintaan (ID di `docs/tasks.md`, mis. `F1-05`). Jangan membuat semua Resource sekaligus.
- **Perintah baku (lint, test, build):** belum ditetapkan. Tulis perintah aktual di README setelah F0 selesai; jangan menebak perintah atau nama skrip.
- **Branch dan commit:** branch `fase/F1-05-policies`; pesan commit diawali ID tugas, mis. `F1-05: policies default-deny`. Satu PR kecil per tugas. Jangan menulis ulang riwayat Git bersama.
- **Migration:** setelah sebuah migration pernah dijalankan di staging/produksi, jangan diubah; buat migration baru. Pada tahap lokal sintetis boleh `migrate:fresh`.
- **Dokumen:** jangan mengubah `docs/PRD.md` atau `docs/schema_database.md` kecuali diminta; usulkan perubahan dan catat di `docs/CHANGELOG.md`.
- Review manusia wajib untuk area kritis: policy/otorisasi, penguncian transaksi, throttling, audit, pembuatan/reset akun, impor data.
- **Checkpoint review manusia (PRD §15.2):** sebelum implementasi area kritis, review rancangan dan tes negatif/expected result dengan bukti gagal karena perilaku belum diimplementasikan; sebelum Done, review kode/tes/hasil aktual dan penyelesaian temuan. Termasuk forced password change dan audit redaction. Catat reviewer/tanggal/revisi/hasil/rujukan bukti aman per tugas; perubahan material direview ulang. Review AI bukan pengganti manusia dan F7-10 hanya konsolidasi. Tanpa checkpoint terkait, jangan mulai implementasi kritis atau menandai tugas selesai; lanjutkan pekerjaan independen yang sudah diizinkan.

## Aturan pengujian
- Untuk area kritis (policy, locking/konkurensi, throttle K-01, forced password change, audit redaction): **tulis tes negatif lebih dulu**, pastikan gagal tanpa implementasi, lalu implementasikan. Jangan melemahkan atau menghapus tes agar lulus.
- Uji konkurensi dan constraint harus memakai MySQL nyata (bukan SQLite). Uji konkurensi memakai dua koneksi/proses paralel sesuai pendekatan di `docs/testing.md`.
- Gunakan alat uji Livewire/Filament untuk aksi komponen; uji juga request yang dimodifikasi (ID/jenis kelompok dipalsukan).
- Jangan menandai checkbox di `tasks.md` sebelum bukti tes ada.

## Status pekerjaan
`docs/tasks.md` dan PRD §15 (v0.8) berisi fase F0–F8 dan gerbang demo DG-1..DG-4. Kerjakan backlog per fase, mulai F0. Lingkungan lokal adalah Laragon Windows; jangan memakai instruksi lingkungan lokal yang lama. Kepemilikan sistem/hosting/domain tetap di bawah kendali Balai meskipun pelaksanaan proyek didelegasikan kepada developer.

## Instruksi Filament 5 yang mengikat
- Laravel 13 + **Filament 5** dengan **dua panel terpisah**: `AdminPanelProvider` di `/admin` dan `KaderPanelProvider` di `/kader` (di balik `KADER_PANEL_ENABLED`), satu tabel `users`, satu database MySQL. Lokal Laragon Windows.
- **Jangan** membangun UI berbasis AdminLTE 4 atau Bootstrap sebagai layout aplikasi, dan jangan membuat ulang panel kedua dengan controller Blade biasa tanpa kebutuhan. Gunakan Filament Resources/Pages/Tables/Forms/Actions/Widgets; create/edit halaman penuh.
- Panel Admin hanya memuat resource Admin. Panel Kader hanya dashboard, profil dan riwayat sendiri pada MVP; Kader tidak mengubah identitas/kontak (K-07).
- Login memakai **username** (bukan email); kustomisasi halaman login Filament dan periksa rate limit bawaannya agar tidak bertabrakan dengan K-01.
- `FilamentUser::canAccessPanel` harus mengecek role/status (dan feature flag Kader); Policies dan query ownership tetap wajib. Validasi juga pada event/aksi Livewire.
- Services/Actions bertanggung jawab atas transaksi, locking dan audit; aturan domain tidak disimpan hanya di UI callback.
- Uji kedua URL login, akses silang, IDOR, perubahan password wajib, nonaktif akun dan throttling K-01 pada dua panel.
- API Filament/Livewire berbeda antar versi mayor: verifikasi terhadap **versi paket terpasang** (`composer.lock`, dokumentasi 5.x) dan jangan mengarang namespace/method dari ingatan. Bila alat dokumentasi untuk agen tersedia (mis. Laravel Boost; verifikasi ketersediaan), gunakan.
- Dokumentasi resmi referensi: https://filamentphp.com/docs/5.x/introduction/installation dan https://filamentphp.com/docs/5.x/panel-configuration
