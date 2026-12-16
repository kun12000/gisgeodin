# PROJECT.md — GEODIN GIS

## 1. Tujuan aplikasi
Manajemen dan visualisasi data spasial berbasis web: menampilkan layer peta dari GeoServer/PostGIS, menelusuri atribut, memfilter data, mengekspor CSV/GeoJSON, dan mengedit atribut (WFS-T) bagi admin. Penggunaan spesifik terlihat pada data seismik/eksplorasi (mis. `seismic_eastnatuna`). *(asumsi: domain inti geologi/seismik berdasarkan data yang ada; fungsi utamanya manajemen & visualisasi data spasial.)*

## 2. Tech stack dan versi penting
- PHP `^8.2` (mesin saat ini 8.4.21), Laravel Framework `12.58.0`
- Filament `^3.2` (admin panel), `bezhansalleh/filament-shield` `^3.9`, `spatie/laravel-permission` `^6.25`
- `tpetry/laravel-postgresql-enhanced` `^3.6`
- Database: PostgreSQL/PostGIS (`geodb`)
- Frontend: Blade + Alpine.js (inline) + Leaflet 1.9.4 + Leaflet-Geoman + Turf 6.5, Livewire, Tailwind CSS `^3.4.19`, Vite `^7.0.7`
- Test: PHPUnit `^11.5.50`, PHPUnit config SQLite `:memory:`
- GeoServer eksternal (`GEOSERVER_URL`, default `http://localhost:8080/geoserver`)

## 3. Struktur folder dan fungsinya
- `app/Http/Controllers/MapController.php` — API peta, proxy GeoServer (WMS tile, GetFeatureInfo, WFS GetFeature), ekspor, normalisasi CQL, WFS-T update.
- `app/Services/` — `MapLayerService` (query tabel layer + ACL kolom), `CqlFilterService` (normalisasi/apply CQL), `ExportService` (CSV/GeoJSON).
- `app/Livewire/MapSidebar.php` — daftar layer dari GeoServer + DB, status GeoServer, basemap; cache.
- `app/Models/` — `Layer`, `Basemap`, `User`.
- `app/Filament/` — resource admin (`LayerResource`, `BasemapResource`, `UserResource`), halaman `MapMonitoring`, login kustom, widget status GeoServer.
- `app/Observers/LayerObserver.php`, `app/Policies/`, `app/Http/Requests/UpdateWfsRequest.php`, `app/Listeners/UpdateLastLogin.php`.
- `resources/views/frontend/map.blade.php` — halaman peta publik (Leaflet/Alpine inline).
- `resources/views/livewire/map-sidebar.blade.php` — sidebar layer/filter/legend/basemap/tambah layer.
- `resources/views/partials/attribute-table.blade.php` — tabel atribut bawah.
- `resources/views/filament/` — tampilan admin (map monitoring, login).
- `routes/web.php` — route publik + API terproteksi. Panel Filament di `/admin`.
- `config/geoserver.php` — konfigurasi GeoServer dari `.env`.
- `database/migrations/` — tabel `users`, `layers`, `basemaps`, permission, pivot `layer_user`, kolom `allowed_columns`, `is_public`, `project`.
- `database/seeders/RoleAndPermissionSeeder.php` — role `super_admin`, `admin`, `viewer` + akun default.
- `tests/` — Feature/Unit termasuk `SecurityTest`, `MapControllerTest`, `CqlFilterServiceTest`.
- `public/build/` — hasil build Vite (dibuat ulang via `npm run build`).

## 4. Alur kerja utama
1. **Peta publik (`/`)**: sidebar memanggil GeoServer `GetCapabilities` (server-side), dicocokkan dengan tabel `layers`. Guest hanya melihat layer `is_public`; user login melihat layer yang diizinkan (admin semua).
2. **Render layer**: Leaflet meminta tile ke proxy Laravel `/api/map/wms-tile` (publik) → Laravel meneruskan ke GeoServer pakai basic auth. Legenda juga lewat proxy yang sama.
3. **Tabel atribut/filter**: `/api/map/table` membangun query PostGIS lewat `MapLayerService` dengan whitelist kolom (`layer_user.allowed_columns`; admin `*`; fallback teknis). CQL dinormalisasi via `/api/map/normalize-cql`.
4. **Interaksi peta**: klik fitur → `/api/map/identify` (WMS GetFeatureInfo); pilih baris tabel → `/api/map/get-feature` (WFS GetFeature); zoom layer → `/api/map/layer-bounds`.
5. **Edit data**: admin mengubah sel tabel → `POST /map-proxy/update` (WFS-T ke GeoServer; validasi `UpdateWfsRequest`; role viewer ditolak).
6. **Admin Filament**: CRUD layer/basemap/user; publish/unpublish layer memanggil GeoServer REST `featuretypes`. Perubahan layer memicu `LayerObserver` membersihkan cache.
7. **Ekspor**: `/api/map/export` (CSV) dan `/api/map/export-geojson` dengan filter pencarian/CQL yang sama dan ACL kolom.

## 5. Cara menjalankan
Prasyarat: PHP >= 8.2 + ekstensi PostgreSQL, Composer, Node/npm, PostgreSQL + PostGIS database `geodb`, GeoServer berjalan dengan workspace `webgis` dan datastore menunjuk ke PostGIS.

Environment penting (`.env`):
```
APP_URL=http://webgis-geoserver.test
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=geodb
DB_USERNAME=postgres
DB_PASSWORD=admin
GEOSERVER_URL=http://localhost:8080/geoserver
GEOSERVER_WORKSPACE=webgis
GEOSERVER_USER=admin
GEOSERVER_PASS=geoserver
```
Langkah:
```
composer install
copy .env.example .env   # lalu isi DB_* dan GEOSERVER_* (contoh di atas)
php artisan key:generate
php artisan migrate
php artisan db:seed --class=RoleAndPermissionSeeder
npm install
npm run build
php artisan serve        # atau composer dev
```
- Akun seed: `superadmin@example.com` / `admin@example.com` / `viewer@example.com`, password `password`.
- Saat dibagikan lewat Laravel Herd share/expose, GeoServer tetap diakses server-side via proxy Laravel; pastikan `php artisan route:clear`/`view:clear` bila cache lama.
- Test: `php artisan test` (tidak butuh PostGIS/GeoServer asli; HTTP di-fake).

## 6. Status
- **Sebagian besar fitur inti sudah jadi**: peta publik, sidebar layer + filter CQL, tabel atribut, popup/identify, ekspor CSV/GeoJSON, edit WFS-T admin, admin Filament + role/permission, publish layer GeoServer, proxy tile WMS, perbaikan responsif mobile.
- **Optimasi performa peta sudah diterapkan**: tile `GetMap` tanpa filter lewat GeoWebCache dengan `Cache-Control`; route proxy tile pindah ke middleware `api` tanpa session/CSRF; layer aktif diperbarui in-place (opacity/filter tidak reload semua tile); klik fitur me-reuse respons identify; tabel memakai `AbortController`; legenda lazy-load; cache kapabilitas GeoServer + bbox layer.
- **Sudah diverifikasi**: `php artisan test` 20 pass, proxy tile live mengembalikan `image/png` 200 dengan cache header; build aset sukses.
- **Belum di-deploy** (konfirmasi pemilik proyek). Lingkungan saat ini lokal/Herd.
- Repo git lokal sudah diinisialisasi (branch `main`, commit awal tersimpan, remote belum ada); README belum diganti.

## 7. TODO dan saran langkah berikutnya
- Ganti README template Laravel dengan dokumentasi proyek; tambahkan remote git bila diperlukan.
- Jalankan `php artisan test` dan `vendor/bin/pint` untuk baseline.
- Putuskan kebijakan akses guest: saat ini tile peta publik, tetapi tabel/identify/zoom/bounds butuh login.
- Perketat lagi proxy tile WMS (validasi layer terhadap DB/publik) bila kebijakan akses publik diperketat.
- Rapikan migration dengan `down()` kosong dan kolom `allowed_columns` usang di tabel `layers` (ACL aktual di pivot `layer_user`).
- Siapkan dokumentasi/deploy produksi (GeoServer, PostGIS, queue/cache/session, build aset).
- Evaluasi seed/precache GeoWebCache dan optimasi index/query PostGIS jika data semakin besar; tambah test ekspor dan alur UI mobile.

## 8. Hal yang tidak yakin
- Detail kebutuhan bisnis dan apakah data hanya seismik atau multi-domain.
- Apakah pengguna guest seharusnya bisa tabel/ekspor tanpa login.
- Konfigurasi produksi yang direncanakan (server, domain, HTTPS, manajemen kredensial GeoServer).
- Apakah data/migrasi di database `geodb` sudah sesuai dengan migration terbaru.
