<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\MapController;
use App\Models\Layer;

// Halaman utama peta — tetap publik
Route::get('/', function () {
    return view('frontend.map');
})->name('frontend.map');

// Tile WMS: tamu boleh, tetapi hak akses layer dicek di controller
Route::get('/api/map/wms-tile', [MapController::class, 'proxyWmsTile'])->name('map.api.wms-tile');

// Halaman baru: globe (peta lama tetap di "/")
Route::get('/peta-baru', function () {
    return view('frontend.globe', [
        'layers' => app(\App\Livewire\MapSidebar::class)->getLayersProperty(),
    ]);
})->name('frontend.globe');

// Semua route yang butuh login + rate limiting
Route::middleware(['auth', 'throttle:60,1'])->group(function () {

    // WFS-T update
    Route::post('/map-proxy/update', [MapController::class, 'updateWfs'])->name('map.proxy.update');

    // Daftar layer aktif
    Route::get('/api/active-layers', function () {
        return Layer::where('is_published', true)->get(['name', 'title', 'workspace']);
    });

    // API data peta
    Route::get('/api/map/table',          [MapController::class, 'getTableData'])->name('map.api.table');
    Route::get('/api/map/feature',        [MapController::class, 'getFeatureById'])->name('map.api.feature');
    Route::get('/api/map/export',         [MapController::class, 'exportData'])->name('map.api.export');
    Route::get('/api/map/export-geojson', [MapController::class, 'exportGeoJson'])->name('map.api.export-geojson');
    Route::get('/api/map/normalize-cql',  [MapController::class, 'normalizeCql'])->name('map.api.normalize-cql');

    // Proxy GeoServer — mencegah eksposur URL GeoServer ke browser
    Route::get('/api/map/identify',       [MapController::class, 'proxyIdentify'])->name('map.api.identify');
    Route::get('/api/map/get-feature',    [MapController::class, 'proxyGetFeature'])->name('map.api.get-feature');
    Route::get('/api/map/layer-bounds',   [MapController::class, 'getLayerBounds'])->name('map.api.layer-bounds');

});

Route::post('/logout', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();
    return redirect('/');
})->name('logout');