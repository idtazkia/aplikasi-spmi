<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pembersihan 2 sisa yang tak terpakai:
 * 1. standar_indikators.target_tahunan — fitur "target per tahun" di form indikator dihapus
 *    (0 baris terisi sejak dibangun; pelacakan capaian tahunan sudah cukup lewat Monev/IKU,
 *    menaruh override ketiga di indikator jadi berlebih/redundan).
 * 2. standar_mutu_renstra — pivot Standar↔Renstra Fakultas, peninggalan upaya "Standar Mutu
 *    per Fakultas" yang sudah di-revert; tak ada UI yang mengelolanya (3 baris yatim).
 *    Sinergi Standar↔Renstra terjadi di titik Renop (dua sumber butir bertemu di 1 Renop unit),
 *    BUKAN lewat relasi tabel langsung — sesuai temuan riset SPMI (Renstra & SPMI dua sistem
 *    terpisah yang bersinergi, bukan satu sistem).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('standar_indikators', function (Blueprint $table) {
            $table->dropColumn('target_tahunan');
        });
        Schema::dropIfExists('standar_mutu_renstra');
    }

    public function down(): void
    {
        Schema::table('standar_indikators', function (Blueprint $table) {
            $table->json('target_tahunan')->nullable()->after('target_teks');
        });
        Schema::create('standar_mutu_renstra', function (Blueprint $table) {
            $table->id();
            $table->foreignId('standar_mutu_id')->constrained('standar_mutus')->cascadeOnDelete();
            $table->foreignId('renstra_id')->constrained('renstras')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['standar_mutu_id', 'renstra_id'], 'standar_renstra_unique');
        });
    }
};
