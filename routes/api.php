<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MapController;

// Proxy WMS tile publik — tanpa middleware session/CSRF agar request tile cepat.
Route::get('/map/wms-tile', [MapController::class, 'proxyWmsTile'])->name('map.api.wms-tile');
