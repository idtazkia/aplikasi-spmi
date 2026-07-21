<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('standar_mutus', function (Blueprint $table) {
            // Edisi TAHUNAN Standar Mutu = tahun mulai akademik (2025 = TA 2025/2026).
            // Standar bersifat 1 tahunan; tiap tahun bisa "copy dari periode sebelumnya" lalu diedit.
            $table->unsignedSmallInteger('tahun')->nullable()->after('kategori')->index();
        });

        // Backfill: seluruh standar existing dijadikan edisi 2025 (TA 2025/2026).
        DB::table('standar_mutus')->whereNull('tahun')->update(['tahun' => 2025]);
    }

    public function down(): void
    {
        Schema::table('standar_mutus', function (Blueprint $table) {
            $table->dropColumn('tahun');
        });
    }
};
