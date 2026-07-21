<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Standar Mutu jadi STABIL (bukan edisi tahunan). Dimensi tahunan pindah ke TARGET indikator.
        Schema::table('standar_indikators', function (Blueprint $table) {
            // Override target per tahun akademik: {"2026":"target teks", "2027":"..."}.
            // Bila kosong utk suatu tahun → pakai target dasar (target_teks).
            $table->json('target_tahunan')->nullable()->after('target_teks');
        });

        // Buang lapisan edisi tahunan (master periode). Kolom standar_mutus.tahun dibiarkan (vestigial, tak dipakai).
        Schema::dropIfExists('standar_mutu_periodes');
    }

    public function down(): void
    {
        Schema::table('standar_indikators', function (Blueprint $table) {
            $table->dropColumn('target_tahunan');
        });
    }
};
