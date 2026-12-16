<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('layers', function (Blueprint $table) {
            $table->id();
            // Nama tabel asli di PostGIS (misal: jalan_utama)
            $table->string('name')->unique(); 
            // Nama yang akan tampil di web / sidebar (misal: Jaringan Jalan Utama)
            $table->string('title'); 
            // Workspace GeoServer (default: webgis)
            $table->string('workspace')->default('webgis'); 
            // Nama DataStore PostGIS di GeoServer Anda
            $table->string('datastore'); 
            // Status apakah layer ini sudah dipublish ke GeoServer atau belum
            $table->boolean('is_published')->default(false); 
            $table->text('abstract')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('layers');
    }
};