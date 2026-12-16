# AGENTS.md

## Context
- Proyek: GEODIN GIS, WebGIS Laravel + GeoServer + PostGIS. Detail lengkap di `PROJECT.md`, riwayat perubahan di `CHANGELOG.md`.
- Repo git lokal sudah diinisialisasi (branch `main`, remote belum ada). README masih template Laravel; jangan andalkan README.
- `AGENTS.md` ini panduan utama yang auto-loaded; tidak ada `CLAUDE.md`/`.cursorrules`/`opencode.json`.

## Status
- Fitur inti berjalan: peta publik, sidebar layer/filter CQL, tabel atribut, popup/identify, ekspor CSV/GeoJSON, edit WFS-T admin, admin Filament + role/permission, publish layer GeoServer.
- Responsif mobile sudah diperbaiki (viewport, sidebar 85vw, tabel fleksibel, scroll panel tambah layer, padding safe-area).
- Optimasi peta: proxy tile publik via `routes/api.php` + GeoWebCache, cache header, update layer in-place, reuse identify, abort request tabel, lazy legend, cache kapabilitas/bounds.
- Klik fitur/baris tabel menampilkan highlight oranye dan menghapusnya saat layer di-uncheck; guard error popup Leaflet sudah ada.
- Extent GWC semua layer `webgis` di GeoServer lokal sudah diperbaiki dan cache-nya di-truncate.
- Terakhir diverifikasi: `php artisan test` 20 passed, `npm run build` sukses, JS inline lolos `node --check`.
- Belum di-deploy.

## Next steps
- Ganti README template dengan dokumentasi proyek; inisialisasi git bila diinginkan.
- Putuskan kebijakan akses guest untuk fitur tabel/identify/zoom/bounds (sementara butuh login).
- Siapkan dokumentasi/deploy produksi (GeoServer, PostGIS, queue/cache/session, build aset).
- Evaluasi seed/precache GWC, index/query PostGIS, dan optimasi lanjutan bila data membesar.
- Tambah test ekspor dan alur UI mobile.

## Key files
- `routes/api.php` + `app/Http/Controllers/MapController.php` — proxy tile WMS/GWC dan API peta.
- `resources/views/frontend/map.blade.php` — peta Leaflet/Alpine, update layer, highlight, popup, tabel.
- `resources/views/livewire/map-sidebar.blade.php` + `app/Livewire/MapSidebar.php` — sidebar layer, filter, legend, cache katalog.
- `resources/views/partials/attribute-table.blade.php` — tabel atribut responsif.
- `app/Services/MapLayerService.php` — query layer + ACL kolom.
- `database/seeders/RoleAndPermissionSeeder.php` — role `super_admin`, `admin`, `viewer` + akun default.
- `PROJECT.md` — ringkasan arsitektur/status; `CHANGELOG.md` — riwayat perubahan.

## Perintah
- Install: `composer install`, `npm install`
- Build aset (WAJIB setelah ubah class Tailwind di Blade/JS): `npm run build`
- Dev server: `composer dev` (serve + queue + pail + vite) atau `php artisan serve`
- Clear cache setelah ubah route/view/env: `php artisan route:clear`, `php artisan view:clear`, `php artisan config:clear`
- Test semua: `php artisan test`
- Test fokus: `php artisan test --filter=SecurityTest` atau `php artisan test tests/Feature/SecurityTest.php`
- Format PHP: `vendor/bin/pint`
- Tidak ada lint/typecheck JS; verifikasi JS lewat `npm run build` + cek browser.

## Arsitektur yang mudah terlewat
- Peta publik `/` = `resources/views/frontend/map.blade.php` (Leaflet + Alpine inline) + `app/Livewire/MapSidebar.php`/`resources/views/livewire/map-sidebar.blade.php` + `resources/views/partials/attribute-table.blade.php`.
- Admin `/admin` = Filament 3; resource `LayerResource` publish/unpublish layer ke GeoServer REST. Role/permission via Spatie + Filament Shield, seeder `RoleAndPermissionSeeder` (`super_admin`, `admin`, `viewer`; akun default `superadmin@example.com`, `admin@example.com`, `viewer@example.com`, password `password`).
- Frontend TIDAK boleh memanggil `config('geoserver.url')`/`localhost:8080` langsung. Saat aplikasi di-share/expose (Laravel Herd share/tunnel), browser klien tidak bisa akses GeoServer lokal. Semua akses GeoServer lewat proxy Laravel.
- Proxy WMS tile + legend: `map.api.wms-tile` (`/api/map/wms-tile`) ada di `routes/api.php` (middleware `api`, TANPA session/CSRF), bukan `routes/web.php`. Dipakai `L.tileLayer.wms` dan `GetLegendGraphic`. Jangan pindahkan ke grup `web` atau kembalikan ke URL GeoServer langsung.
- `MapController::proxyWmsTile`: `GetMap` tanpa `CQL_FILTER` → GeoWebCache `/gwc/service/wms` (fallback ke WMS biasa saat GWC 400/Non-Image); `GetLegendGraphic` dan request ber-CQL → `/{workspace}/wms`. Hanya parameter WMS ter-whitelist, layer wajib prefix workspace, `_t` dibuang sebelum request ke GeoServer. Respons memakai header `Cache-Control: public, max-age=300` (30 detik untuk GetMap ber-CQL).
- Frontend `updateLayer` HARUS memperbarui layer WMS yang sudah ada (`setOpacity`/`setParams`), bukan hapus-buat ulang; kalau filter tidak berubah jangan panggil `setParams`. Ini mencegah reload semua tile saat slider opacity/filter digeser.
- GeoServer GWC layer extent harus sesuai bbox layer. Extent salah/`[-1,-1,0,0]`/kosong → GWC mengembalikan PNG 200 kosong sehingga garis tidak muncul walau proxy mengira sukses. Perbaiki via `/geoserver/gwc/rest/layers/{workspace}:{layer}.xml` (PUT XML) lalu truncate `/gwc/rest/seed/{layer}.xml`.
- Cache lain: kapabilitas GeoServer global `geoserver_capabilities_layers_{workspace}` (1 jam), bbox `layer_bounds_{tableName}` (6 jam); `LayerObserver` menghapus keduanya saat layer berubah.
- Test proxy WMS ada di `MapControllerTest`; route tile publik `api` jadi tidak kena session/auth.
- Proxy/API lain di grup `auth` + `throttle:60,1`: `/api/map/table`, `feature`, `identify`, `get-feature`, `layer-bounds`, `export`, `export-geojson`, `normalize-cql`, `POST /map-proxy/update` (WFS-T, admin).
- ID layer di frontend format `webgis:{nama_tabel_postgis}`. `MapLayerService::getTableName()` memotong prefix workspace dari config.
- Metadata layer di tabel `layers` (`name`, `title`, `project`, `workspace`, `datastore`, `is_published`, `is_public`). Tabel fisik ada di PostGIS `geodb`, bukan dibuat migration. Kolom geometri `geom`; query mengonversi extent ke EPSG:4326.
- ACL kolom: `layer_user.allowed_columns` (JSON); admin/super_admin dapat `*`; fallback `gid,id,lat,lng`. Jangan tampilkan/ekspor kolom di luar whitelist.
- Daftar layer sidebar = GeoServer GetCapabilities ∩ database (guest hanya `is_public`, user hanya relasi `layers`, admin semua), di-cache 2 jam per user key `geoserver_layers_frontend_{workspace}_{userId|guest}`. `LayerObserver` menghapus cache saat layer berubah; cache lain `map_monitor_layers`.
- Konfigurasi GeoServer hanya di `config/geoserver.php` + env `GEOSERVER_URL`, `GEOSERVER_WORKSPACE`, `GEOSERVER_USER`, `GEOSERVER_PASS`. Jangan hardcode credential.
- Test memakai SQLite in-memory (`phpunit.xml`). `SecurityTest` meniru PostGIS via `sqliteCreateFunction`; perubahan query yang butuh fungsi PostGIS asli bisa gagal di test. Gunakan `RefreshDatabase` dan `Http::fake()` untuk GeoServer.

## Konvensi/gotcha
- UI mobile sudah diperbaiki dengan viewport meta, `100dvh`, sidebar `85vw/max 350px`, dan padding bawah list katalog (`env(safe-area-inset-bottom)`). Pertahankan saat mengubah layout; rebuild aset setelahnya.
- Jangan buka popup baru saat animasi zoom masih berjalan; tutup popup lama sebelum fly dan buka setelah `moveend` + delay. Hindari menghapus-buat ulang WMS layer saat hanya opacity/filter berubah.
- Komentar/komunikasi kode kebanyakan Bahasa Indonesia; jangan tambah komentar baru kecuali perlu.
- Commit hanya jika diminta; belum ada remote git.
- Saat user minta checkpoint (`simpan konteks`/`checkpoint`) atau resume, update bagian Status/Next steps di file ini dan simpan fakta durable ke memory MCP tanpa secret.
