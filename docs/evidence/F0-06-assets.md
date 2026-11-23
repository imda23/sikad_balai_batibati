# F0-06 - Build assets dan server lokal

Tanggal: 12 November 2026, pemeriksaan HTTP sekitar 10:43-10:44 WITA.
Branch: fase/F0-06-assets-local.
Status: build statis dan HTTP guest kedua panel berhasil; F0 belum lulus.

## AC dan scope

F0-06: siapkan build assets, jalankan server dan dua panel, dokumentasikan perintah aktual Windows/Laragon. Menggunakan konfigurasi Vite, script npm dan published assets Filament yang sudah ada; tidak mengubah source PHP/JS/CSS, dependency, kredensial atau konfigurasi environment lokal. Hasil build public/build tetap diabaikan Git.

Laravel Boost search-docs scoped laravel/framework dan filament/filament, queries vite building assets production npm run build dan panel assets publishing filament upgrade. Dokumen resmi:
- https://github.com/laravel/docs/blob/13.x/vite.md#running-vite
- https://github.com/filamentphp/filament/blob/5.x/docs/09-advanced/02-assets.md

Manifest package.json menyatakan build = vite build dan dev = vite. Input vite.config.js: resources/css/app.css dan resources/js/app.js. Filament menggunakan published assets pada public/css, public/js dan public/fonts; tidak membuat custom theme pada tugas ini.

## Build aktual

PowerShell:

```powershell
npm.cmd run build
```

npm.cmd dipakai karena npm.ps1 diblokir execution policy (F0-01), tanpa mengubah policy. Exit 0. Keluaran:

```text
> build
> vite build
vite v7.3.7 building client environment for production...
transforming...
? 61 modules transformed.
rendering chunks...
computing gzip size...
public/build/manifest.json             0.33 kB ? gzip:  0.17 kB
public/build/assets/app-_46wNvfy.css  39.14 kB ? gzip:  9.50 kB
public/build/assets/app-Buj5iI_6.js   59.10 kB ? gzip: 22.24 kB
? built in 6.52s
```

Manifest memiliki dua entry yang sesuai input; semua file yang dirujuk ada. public/hot tidak ada, sehingga pengujian memakai bundle hasil build, bukan HMR yang tertinggal. Published Filament CSS/JS tersedia. Tidak menjalankan npm install/npm ci atau mengubah lockfile.

## Server lokal untuk pengujian sintetis

Artisan serve --help diperiksa sebelum menjalankan:

```powershell
$env:KADER_PANEL_ENABLED = 'true'
php artisan serve --env=testing --host=127.0.0.1 --port=8001 --tries=1 --no-reload --no-interaction
```

Flag hanya pada proses terminal uji; .env development/testing tidak diubah. Environment testing memakai sesi/cache array dan key testing lokal, tidak membuka sesi development atau membuat akun.

Keluaran startup:

```text
INFO  Server running on [http://127.0.0.1:8001].

  Press Ctrl+C to stop the server
```

Laravel Boost get-absolute-url(/admin/login) mengembalikan http://localhost/admin/login dari konfigurasi aplikasi. Pengujian terisolasi ini sengaja memakai alamat/port eksplisit server uji, http://127.0.0.1:8001, sesuai startup aktual; tidak mengklaim domain Laragon/HTTPS sudah diuji.

## Pemeriksaan HTTP dan assets

Pemeriksaan Python transient melalui here-string PowerShell ke python -, memakai urllib.request dan HTMLParser. Tidak menyimpan HTML, cookie, token CSRF atau rahasia ke bukti. Memeriksa manifest dan file, GET halaman awal serta dua login, parsing script src/link stylesheet, lalu GET setiap asset lokal unik dan memeriksa HTTP 200, body tidak kosong, Content-Type CSS/JavaScript. Referensi eksternal tidak diambil.

Kode pemeriksaan:

```python
import json,urllib.request,urllib.parse
from pathlib import Path
from html.parser import HTMLParser
base='http://127.0.0.1:8001'
class Assets(HTMLParser):
 def __init__(self):
  super().__init__(); self.urls=[]
 def handle_starttag(self,tag,attrs):
  a=dict(attrs)
  if tag=='script' and a.get('src'):
   self.urls.append(a['src'])
  if tag=='link' and 'stylesheet' in a.get('rel','') and a.get('href'):
   self.urls.append(a['href'])
manifest=json.loads(Path('public/build/manifest.json').read_text(encoding='utf-8'))
assert set(manifest)=={'resources/css/app.css','resources/js/app.js'}
for item in manifest.values():
 assert (Path('public/build')/item['file']).is_file()
assert not Path('public/hot').exists(), 'Unexpected Vite hot file'
checked={}
for path in ['/','/admin/login','/kader/login']:
 with urllib.request.urlopen(base+path,timeout=20) as response:
  html=response.read().decode('utf-8')
  assert response.status==200
 parser=Assets();parser.feed(html)
 local=[];external=0
 for asset in parser.urls:
  url=urllib.parse.urljoin(base,asset)
  parts=urllib.parse.urlsplit(url)
  if parts.netloc!=urllib.parse.urlsplit(base).netloc:
   external+=1;continue
  local.append(parts.path)
  if url not in checked:
   with urllib.request.urlopen(url,timeout=20) as response:
    body=response.read();status=response.status;content_type=response.headers.get('Content-Type','')
   assert status==200 and body
   assert 'javascript' in content_type or 'css' in content_type, (parts.path,content_type)
   checked[url]={'path':parts.path,'status':status,'bytes':len(body),'content_type':content_type}
 if path=='/':
  for item in manifest.values():
   assert '/build/'+item['file'] in local, 'Vite manifest entry not referenced'
 else:
  assert any('/css/filament/' in asset for asset in local), 'Missing Filament stylesheet'
  assert any('livewire' in asset for asset in local), 'Missing Livewire script'
 print(json.dumps({'page':path,'status':200,'local_css_js':len(local),'external_asset_references_not_fetched':external}))
print(json.dumps({'verified_local_assets':list(checked.values())},sort_keys=True))
print('VERIFIED: built manifest and files; three HTTP pages 200; every referenced local stylesheet/script responds 200 with matching content type; no login or data mutation.')
```

Exit 0. Keluaran aktual:

```text
{"page": "/", "status": 200, "local_css_js": 2, "external_asset_references_not_fetched": 1}
{"page": "/admin/login", "status": 200, "local_css_js": 10, "external_asset_references_not_fetched": 0}
{"page": "/kader/login", "status": 200, "local_css_js": 10, "external_asset_references_not_fetched": 0}
{"verified_local_assets": [{"bytes": 39143, "content_type": "text/css; charset=UTF-8", "path": "/build/assets/app-_46wNvfy.css", "status": 200}, {"bytes": 59102, "content_type": "application/javascript", "path": "/build/assets/app-Buj5iI_6.js", "status": 200}, {"bytes": 2001, "content_type": "text/css; charset=UTF-8", "path": "/fonts/filament/filament/inter\\index.css", "status": 200}, {"bytes": 692410, "content_type": "text/css; charset=UTF-8", "path": "/css/filament/filament/app.css", "status": 200}, {"bytes": 5206, "content_type": "application/javascript", "path": "/js/filament/actions/actions.js", "status": 200}, {"bytes": 11878, "content_type": "application/javascript", "path": "/js/filament/notifications/notifications.js", "status": 200}, {"bytes": 4576, "content_type": "application/javascript", "path": "/js/filament/schemas/schemas.js", "status": 200}, {"bytes": 196304, "content_type": "application/javascript", "path": "/js/filament/support/support.js", "status": 200}, {"bytes": 30574, "content_type": "application/javascript", "path": "/js/filament/tables/tables.js", "status": 200}, {"bytes": 91939, "content_type": "application/javascript", "path": "/js/filament/filament/echo.js", "status": 200}, {"bytes": 19702, "content_type": "application/javascript", "path": "/js/filament/filament/app.js", "status": 200}, {"bytes": 609665, "content_type": "application/javascript; charset=utf-8", "path": "/livewire-c58601d5/livewire.js", "status": 200}]}
VERIFIED: built manifest and files; three HTTP pages 200; every referenced local stylesheet/script responds 200 with matching content type; no login or data mutation.
```

Terdapat 12 URL asset lokal unik, termasuk dua bundle Vite, CSS/font stylesheet Filament, published JS Filament dan Livewire script. Pada Windows, URL font dari halaman mengandung backslash inter\\index.css; URL itu merespons 200. Pengujian tambahan memakai path slash ternormalisasi /fonts/filament/filament/inter/index.css dan semua url() font lokal di stylesheet; hasil:

```text
VERIFIED: normalized Filament font stylesheet URL and 7 local font files respond HTTP 200; contents not displayed.
```

Pemeriksaan ini membuktikan serving HTTP file/halaman, bukan eksekusi JavaScript atau kualitas visual browser. Satu referensi font eksternal pada halaman welcome tidak diuji; kedua login menggunakan asset lokal. Tidak login, submit form, menjalankan aksi Livewire, membaca data pengguna, menguji role/IDOR atau menulis data domain.

## Cleanup dan Git

Server uji dihentikan dengan Ctrl+C pada sesi yang dibuat untuk tugas ini. Wrapper keluar 1 karena interupsi yang disengaja, bukan kegagalan startup/HTTP. Probe socket lokal mengonfirmasi:

```text
Temporary F0-06 server still listening: False
```

public/build/manifest.json serta published Filament CSS/JS ada; public/hot tidak ada. git status menunjukkan branch tugas dan perubahan sesi sebelumnya/dokumentasi; public/build tidak muncul sebagai file untuk commit. git diff --check exit 0 dengan peringatan normalisasi CRLF/LF.

Pemeriksaan awal gabungan Get-Item public/hot/manifest dan port menghasilkan exit 1 karena public/hot tidak ada; itu bukan kegagalan build. Pemeriksaan Python berikutnya mengonfirmasi kondisi yang diharapkan secara eksplisit.

## Batas hasil dan tindak lanjut

- Tidak menjalankan PHPUnit ulang karena tidak mengubah source aplikasi; hasil suite terbaru tetap F0-05: 6 passed/29 assertions, bukan hasil baru tugas ini.
- Tidak menjalankan Pint ulang karena tidak ada perubahan PHP baru pada F0-06.
- composer run dev, Vite HMR/npm run dev, queue listener dan Pail belum diuji sebagai rangkaian. Build statis + artisan serve adalah jalur lokal yang terbukti.
- F0-07 CI, konsolidasi smoke F0-08, browser/UX, keamanan pengguna F1 serta hosting produksi tetap belum selesai. Default login Filament masih scaffold F0-05.
- Tidak menjalankan migration/seeder, mengubah data pribadi/dependency, commit/push atau menutup G0/K-08.
