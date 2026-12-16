# Changelog — GEODIN GIS

Dokumentasi perubahan teknis proyek. Tanggal: 2026-12-16.

## 1. Perbaikan layer tidak muncul saat aplikasi di-share/expose
- **Masalah:** browser memanggil `localhost:8080/geoserver` langsung sehingga tile gagal (404) saat diakses lewat Laravel Herd share/tunnel.
- **Perubahan:**
  - Menambahkan route publik `GET /api/map/wms-tile` (`map.api.wms-tile`) di `routes/api.php`.
  - Menambahkan `MapController::proxyWmsTile()` untuk meneruskan request WMS ke GeoServer dari sisi server.
  - Mengarahkan `L.tileLayer.wms`, `GetLegendGraphic` sidebar, dan `map-monitoring` memakai proxy Laravel.
  - Properti publik Livewire yang membocorkan URL GeoServer dihapus dari `MapSidebar`.
- **File:** `routes/api.php`, `routes/web.php`, `bootstrap/app.php`, `app/Http/Controllers/MapController.php`, `app/Livewire/MapSidebar.php`, `resources/views/frontend/map.blade.php`, `resources/views/livewire/map-sidebar.blade.php`, `resources/views/filament/pages/map-monitoring.blade.php`.

## 2. Perbaikan tampilan mobile halaman peta
- **Masalah:** halaman tidak responsif karena tidak ada meta viewport, sidebar lebar tetap, tabel atribut terlalu lebar, dan `100vh` tertutup address bar.
- **Perubahan:**
  - Menambahkan meta viewport + `100dvh` + `overscroll-behavior`.
  - Sidebar default tertutup di layar < 1024px dan lebarnya `85vw` (maks 350px).
  - Tabel atribut memakai `left-0 md:left-[350px]`, header `flex-wrap`, input pencarian menyesuaikan lebar.
  - List katalog "Tambah Layer Data" bisa di-scroll (`min-h-0`, `overscroll-contain`, `touch-pan-y`) dan punya padding bawah aman `calc(6rem + env(safe-area-inset-bottom))`.
- **File:** `resources/views/frontend/map.blade.php`, `resources/views/livewire/map-sidebar.blade.php`, `resources/views/partials/attribute-table.blade.php`.

## 3. Optimasi performa peta dan layer aktif
- **Proxy tile:**
  - Route `/api/map/wms-tile` dipindah ke middleware `api` tanpa session/CSRF.
  - `GetMap` tanpa `CQL_FILTER` memakai GeoWebCache `/gwc/service/wms`; fallback ke WMS standar jika GWC gagal/non-gambar.
  - `GetLegendGraphic` dan request ber-CQL memakai WMS standar `/{workspace}/wms`.
  - Whitelist parameter WMS, validasi layer harus berada di workspace, `_t` tidak diteruskan ke GeoServer.
  - Header `Cache-Control: public, max-age=300` (30 detik untuk `GetMap` ber-CQL).
- **Frontend:**
  - `updateLayer()` memperbarui layer WMS yang ada in-place (`setOpacity`/`setParams`), tidak menghapus-membuat ulang layer saat slider opacity/filter berubah.
  - `applyCqlFilter()` hanya memanggil `setParams` jika filter berubah.
  - Klik fitur me-reuse respons `/api/map/identify` (tidak request `/get-feature` kedua untuk tabel).
  - Tabel atribut memakai `AbortController` untuk membatalkan request lama saat paging/pencarian cepat.
  - Legenda hanya dirender saat tab legenda aktif + `loading="lazy"`.
  - Cache global daftar layer GeoServer GetCapabilities (1 jam) dan cache bbox layer (6 jam); `LayerObserver` menghapus cache saat layer berubah.
- **Test:** menambahkan test proxy WMS (GeoWebCache, CQL fallback, validasi workspace) di `tests/Feature/MapControllerTest.php`.
- **File:** `app/Http/Controllers/MapController.php`, `app/Observers/LayerObserver.php`, `app/Livewire/MapSidebar.php`, `resources/views/frontend/map.blade.php`, `resources/views/livewire/map-sidebar.blade.php`, `tests/Feature/MapControllerTest.php`.

## 4. Perbaikan garis seismic tidak muncul & error popup Leaflet
- **Masalah:**
  - Klik baris tabel tidak menampilkan highlight garis; hanya zoom/popup.
  - Error `Cannot read properties of null (reading '_latLngToNewLayerPoint')` dari `Popup._animateZoom` saat popup lama masih aktif ketika animasi zoom berjalan.
- **Perubahan:**
  - Menambahkan highlight geometri oranye dari respons WFS/GetFeatureInfo (`highlightGeometry()`).
  - Popup lama ditutup sebelum zoom; popup baru dibuka setelah `moveend` + delay; fallback timer dan token seleksi mencegah klik ganda.
  - Guard `L.Popup.prototype._animateZoom` untuk mengabaikan popup yang sudah tidak terpasang di map.
  - Highlight dihapus otomatis ketika layer pemiliknya di-uncheck/dihapus dari sidebar (`highlightLayerId`).
- **File:** `resources/views/frontend/map.blade.php`.

## 5. Perbaikan GeoWebCache layer seismic
- **Masalah:** layer `webgis:seismic_eastnatuna` (dan beberapa layer lain) mengembalikan tile PNG kosong dari GWC karena extent layer di GWC salah/kosong (`[-1,-1,0,0]`).
- **Perubahan di GeoServer:**
  - Memperbaiki extent `EPSG:4326` dan `EPSG:900913` pada konfigurasi GWC semua layer `webgis` berdasarkan bbox PostGIS.
  - Melakukan truncate cache GWC layer-layer tersebut lewat `/geoserver/gwc/rest/seed/{layer}.xml`.
- **Verifikasi:** tile `webgis:seismic_eastnatuna` via proxy sekarang mengembalikan PNG berisi garis (16.264 byte), bukan blank 425 byte.
- **Catatan:** langkah perbaikan GWC didokumentasikan di `AGENTS.md`.

## 6. Penanda baris tabel atribut aktif
- Baris tabel atribut yang diklik kini ditandai jelas: latar `bg-amber-50`, border kiri `border-amber-500`, dan sel nomor berlatar `bg-amber-500` + ikon lokasi.
- Klik sel mana pun pada baris ikut menandai baris aktif; klik nomor baris tetap menjalankan `selectFeature()`.
- **File:** `resources/views/partials/attribute-table.blade.php`.

## 7. Dokumentasi
- Menambahkan `AGENTS.md` (panduan teknis agent) dan `PROJECT.md` (ringkasan proyek).
- Menambahkan `CHANGELOG.md` ini.

## Verifikasi yang dijalankan
- `php artisan test` — 20 passed.
- `php artisan test --filter=MapControllerTest` — 9 passed.
- `node --check` pada JS inline halaman peta — lolos.
- `npm run build` — sukses.
- Cek langsung proxy tile: respons `200 image/png`, `Cache-Control: public, max-age=300`, tile cached lebih cepat setelah hit pertama.
- Cache Laravel dibersihkan: `php artisan route:clear`, `php artisan view:clear`, `php artisan config:clear`.
