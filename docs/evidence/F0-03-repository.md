# F0-03 - Repository dan perlindungan berkas lokal

Tanggal: 12 November 2026.
Status: F0-03 selesai pada 12 November 2026; bagian lokal, remote origin dan metadata private GitHub terverifikasi. Catatan menunggu remote di bawah adalah riwayat pemeriksaan awal.

## Rancangan dan cakupan

AC F0-03/NFR-02: pertahankan scaffold Laravel, periksa Git/private repository, pastikan .env.example hanya placeholder, dan lindungi environment, credential, CSV sumber, dump serta backup melalui .gitignore. Tidak mengubah dependency, autentikasi, database atau aplikasi. Berkas diubah: .gitignore, README.md, docs/tasks.md, docs/CHANGELOG.md dan bukti ini.

## Git dan branch

- git rev-parse --show-toplevel di sandbox ditolak dubious ownership karena identitas akun sandbox berbeda dari pemilik repository.
- git status --short dijalankan dengan izin di luar sandbox: exit 0; hanya perubahan dokumentasi sesi ini dan docs/evidence/ yang belum dilacak.
- git status --short --branch pada host: exit 0, branch awal main.
- git switch -c fase/F0-03-repository pada host: exit 0, keluaran Switched to a new branch 'fase/F0-03-repository'. Perubahan dokumentasi sebelumnya dibawa tanpa commit.
- Tidak mengubah safe.directory, ownership, execution policy atau PATH.
- Pemeriksaan nama section .git/config dengan configparser tidak menemukan section remote. Tidak menampilkan isi konfigurasi atau kredensial.
- gh tidak ditemukan oleh Get-Command gh; tidak membuat repository, remote, push atau commit. URL repository/account tujuan diminta kepada pengguna melalui pertanyaan; jawaban belum tersedia saat pencatatan ini.

## Pengujian ignore sebelum perubahan

Perintah host:

```powershell
git check-ignore -v --no-index .env .env.testing .env.local .env.example storage/app/private/import-source.csv database-dump.sql database-dump.sql.gz backup.zip credentials.json temporary-password.txt
```

Exit 0 hanya berarti setidaknya satu path cocok. Keluaran aktual:

```text
.gitignore:3:.env	.env
storage/app/private/.gitignore:1:*	storage/app/private/import-source.csv
```

Contoh .env.testing/.env.local, dump SQL, backup ZIP, credentials.json dan temporary-password.txt tidak tercakup aturan lama. Nama sintetis diuji tanpa membuat file berisi rahasia/data pribadi.

## Perubahan .gitignore dan pengujian sesudahnya

Menambahkan .env.*, pengecualian template .env.example/.env.*.example, key/certificate/kredensial dan nama password sementara, folder .aws/.credentials, sumber CSV/TSV/spreadsheet serta dump/archive/backup. Aturan mengabaikan CSV sumber di semua direktori; bila kelak diperlukan fixture sintetis berversi, tinjau pengecualian spesifik pada tugas tes terkait. Tidak membuat pengecualian luas yang dapat membuka data impor nyata.

```powershell
git check-ignore -v --no-index .env .env.testing .env.local .env.example .env.testing.example storage/app/private/import-source.csv source-import.csv source-import.xlsx database-dump.sql database-dump.sql.gz backup.zip credentials.json temporary-password.txt audit.key auth.json
```

Exit 0, keluaran:

```text
.gitignore:3:.env	.env
.gitignore:30:.env.*	.env.testing
.gitignore:30:.env.*	.env.local
.gitignore:31:!.env.example	.env.example
.gitignore:32:!.env.*.example	.env.testing.example
storage/app/private/.gitignore:1:*	storage/app/private/import-source.csv
.gitignore:47:*.csv	source-import.csv
.gitignore:50:*.xlsx	source-import.xlsx
.gitignore:51:*.sql	database-dump.sql
.gitignore:55:*.gz	database-dump.sql.gz
.gitignore:56:*.zip	backup.zip
.gitignore:37:credentials*.json	credentials.json
.gitignore:41:temporary-password*.txt	temporary-password.txt
.gitignore:34:*.key	audit.key
.gitignore:14:/auth.json	auth.json
```

Tanda ! adalah pengecualian, bukan bukti path diabaikan. Pemeriksaan tambahan git check-ignore -q --no-index -- .env.example exit 1 tanpa output: expected, template tidak diabaikan.

## Template dan daftar tracked

- .env.example dipertahankan. Pemeriksaan Python enam field APP_KEY, DB_PASSWORD, REDIS_PASSWORD, MAIL_PASSWORD, AWS_ACCESS_KEY_ID dan AWS_SECRET_ACCESS_KEY mengonfirmasi kosong/null, tanpa mencetak nilainya.
- Skrip pemeriksaan pertama tidak mengenali DB_PASSWORD yang dikomentari dan gagal assertion. Regex diperbaiki agar menerima prefix komentar; pemeriksaan ulang exit 0, enam hasil True. Tidak mengubah template untuk meluluskan pemeriksaan.
- git ls-files --cached pada host exit 0: 153 path. Pemeriksaan pola nama environment selain template, CSV/spreadsheet/dump/backup/key/kredensial/password sementara menghasilkan sensitivePathMatches: [].
- Cakupan pemeriksaan ini hanya nama berkas terlacak saat ini; bukan pemindaian isi seluruh repo/histori, bukan klaim tidak ada rahasia/PII di seluruh isi repository. Ignore tidak menghapus file yang sudah tracked; temuan isi/histori memerlukan pemeriksaan tersendiri.
- git diff --check pada host exit 0. Git memberi peringatan normalisasi CRLF ke LF pada .gitignore/README/tasks/CHANGELOG; tidak ada kesalahan whitespace yang dilaporkan.

## Penutupan syarat remote dan private

Pengguna memberikan URL https://github.com/imda23/sikad_balai_batibati. Pemeriksaan ulang mendapati origin sudah tersedia dan cocok; tidak menambah atau mengganti remote.

Perintah git remote get-url origin dijalankan pada host dengan izin, exit 0:

```text
https://github.com/imda23/sikad_balai_batibati.git
```

Metadata dibaca memakai Python urllib.request ke GET https://api.github.com/repos/imda23/sikad_balai_batibati. Permintaan anonim menghasilkan HTTP 404; ini sendiri bukan bukti private. Pembacaan ulang memakai kredensial Git yang sudah tersimpan (git credential fill, output ditangkap di memori, GIT_TERMINAL_PROMPT=0 dan GCM_INTERACTIVE=Never) berhasil. Tidak mencetak atau menyimpan token. Output aman, exit 0:

```json
{"default_branch": "main", "full_name": "imda23/sikad_balai_batibati", "private": true, "visibility": "private"}
```

Bukti metadata terautentikasi ini menutup syarat repository private F0-03, bukan asumsi dari URL/404. Tidak membuat repository, mengubah visibility, commit atau push. F0-04/MySQL dan pengujian aplikasi tetap di luar tugas ini; G0 dan K-08 tetap terbuka.
