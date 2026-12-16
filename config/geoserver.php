<?php

/**
 * Konfigurasi GeoServer
 *
 * Nilai diambil dari .env — JANGAN tulis credentials langsung di sini.
 * Setelah menambahkan file ini, jalankan: php artisan config:cache
 */
return [
    'url'       => env('GEOSERVER_URL', 'http://localhost:8080/geoserver'),
    'workspace' => env('GEOSERVER_WORKSPACE', 'webgis'),
    'user'      => env('GEOSERVER_USER', 'admin'),
    'pass'      => env('GEOSERVER_PASS', 'geoserver'),
];