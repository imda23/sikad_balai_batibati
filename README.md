<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

# Sistem Informasi Balai Penyuluhan KB Kecamatan

**Versi dokumen:** 0.8 | **Status:** tahap perencanaan/dokumentasi, belum aplikasi siap produksi.

## Ringkasan
Aplikasi internal satu Balai, dua role (Admin/Kader), mengelola wilayah, PLKB, Kader, penugasan, kelompok BKB/BKR/BKL/UPPKA/PIK-R, Dallap Register read-only, dashboard dan audit. Bukan integrasi SIGA nasional.

## Stack
Laravel 13 + Filament 5 (Livewire, Tailwind CSS 4) dengan **dua panel** `/admin` dan `/kader`, MySQL, Laragon Windows; produksi managed hosting instansi. Cakupan panel Kader pada MVP adalah keputusan terbuka (K-08).

## Dokumentasi
- `docs/PRD.md`: kebutuhan, keputusan K-01..K-11, fase, tata kelola dan privasi.
- `docs/schema_database.md`: ERD, kamus data dan constraint.
- `docs/architecture.md`: modul, lapisan, transaksi, topologi.
- `docs/design_system.md`: UI dan komponen.
- `docs/security.md`: akses, perlindungan data, privasi.
- `docs/testing.md`: test plan dan UAT.
- `docs/performance.md`: pengukuran dan optimasi.
- `docs/deployment_guide.md`: deploy managed hosting.
- `docs/admin_user_guide.md`: penggunaan Admin.
- `docs/backup_recovery.md`: backup dan restore.
- `docs/tasks.md`: backlog implementasi per fase dan bukti progres.
- `docs/import_data_awal.md`: rencana dan template impor data awal.
- `docs/persetujuan_balai_template.md`: berita acara persetujuan dan penanggung jawab.
- `docs/pertanyaan_balai.md`: pertanyaan satu halaman untuk Balai.
- `docs/CHANGELOG.md`: versi dokumen, keputusan, keputusan terbuka.
- `AGENTS.md`: instruksi untuk AI coding agent.

## Memulai
Source Laravel belum dibuat di paket dokumentasi ini. Mulai dari `docs/tasks.md` F0. Setelah scaffolding, lengkapi di bagian ini: perintah install, konfigurasi `.env` dari `.env.example`, migrasi, seeder, **perintah lint/test/build yang aktual** dan versi terkunci (PHP, Laravel, Filament, Livewire, Node). Jangan menjalankan perintah destructive di production.

## Keamanan
Repository private; jangan commit `.env`, password, data Kader/PLKB asli, backup, atau berkas CSV impor. **Data pribadi nyata baru boleh dimasukkan setelah gerbang G0** (berita acara persetujuan Balai, PRD §16.1). Baseline teknis dipilih oleh pengembang yang menerima delegasi; informasi operasional dan UAT tetap perlu konfirmasi Balai.

## Lingkungan lokal (Laragon Windows)

- Instal Laragon beserta PHP, Composer, Node, dan **MySQL** yang kompatibel; jangan mengganti database ke MariaDB tanpa revisi keputusan arsitektur.
- Clone repositori privat ke folder proyek Laragon; siapkan `.env` dari `.env.example` dan kredensial DB lokal.
- Setelah scaffolding tersedia, jalankan `composer install` dan `php artisan key:generate` sesuai hasil verifikasi F0. Sebelum memfinalkan migration inti pada F1-01/F1-02, periksa dataset wilayah dan catat keputusan tipe/collation FK. Jalankan `php artisan migrate` untuk membuat tabel terlebih dahulu; setelah importer F2 tersedia dan diuji, impor referensi wilayah terverifikasi melalui command teknis yang didokumentasikan. Jalankan pengujian Pest sesuai perintah aktual hasil F0. Urutan ini masih rencana, belum bukti eksekusi. Jangan gunakan data pribadi asli untuk development.
- Set zona waktu aplikasi sesuai zona Balai (K-10) dan kode kecamatan operasional di konfigurasi.
- Gunakan terminal Laragon atau terminal dengan PATH yang tepat; URL lokal bergantung konfigurasi Laragon.
- Delegasi pengerjaan tidak memindahkan kepemilikan domain, hosting atau data dari Balai ke developer.

## Arsitektur dua panel Filament
- `/admin` untuk role Admin: seluruh modul pengelolaan dan laporan baca-saja yang disetujui.
- `/kader` untuk role Kader: dashboard pribadi, profil, dan riwayat sendiri (baca-saja; hanya ubah password). Dapat dimatikan lewat `KADER_PANEL_ENABLED` bila K-08 memilih Opsi B.
- Setelah memasang Laravel 13 sesuai environment aktual, instal Filament 5 **sekali** menggunakan petunjuk resmi, kemudian konfigurasi provider panel Admin dan Kader; jangan langsung menggunakan default resource discovery global. Periksa persyaratan PHP, Livewire, Tailwind dan hosting.
- Tidak ada AdminLTE dan tidak ada pemisahan database untuk kedua panel.

## Urutan vibe coding (baseline v0.8)
Mulai dari `docs/PRD.md` §15 dan `docs/tasks.md` F0. Kerjakan tugas kecil berurutan, tulis tes negatif lebih dulu untuk area kritis, jalankan tests, dokumentasikan bukti dan tandai checklist sesudah lulus. Jangan memasukkan data pribadi nyata saat prototipe. Demo ke Balai pada DG-1..DG-4 untuk memvalidasi aturan baseline.
