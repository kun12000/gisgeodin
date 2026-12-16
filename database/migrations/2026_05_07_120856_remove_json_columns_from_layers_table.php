<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('layers', function (Blueprint $table) {
            // Menghapus kolom JSON yang menyebabkan error di PostgreSQL
            if (Schema::hasColumn('layers', 'allowed_columns')) {
                $table->dropColumn('allowed_columns');
            }
            
            if (Schema::hasColumn('layers', 'allowed_viewers')) {
                $table->dropColumn('allowed_viewers');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('layers', function (Blueprint $table) {
            // Jika rollback, buat kembali kolomnya
            $table->json('allowed_columns')->nullable();
            $table->json('allowed_viewers')->nullable();
        });
    }
};