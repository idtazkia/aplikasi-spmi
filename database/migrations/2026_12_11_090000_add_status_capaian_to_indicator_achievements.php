<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Status deskriptif (selaras istilah Monev: tidak_memenuhi/memenuhi/melampaui/menyimpang)
 * untuk indikator kualitatif (LAMEMBA biner, LAMSPAK ternary). `skor` numerik TETAP
 * sumber perhitungan resmi (hitungPrediksiLam) — status_capaian murni catatan deskriptif
 * tambahan, diturunkan ke skor via pemetaan per skor_maks saat disimpan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('indicator_achievements', function (Blueprint $table) {
            $table->string('status_capaian', 20)->nullable()->after('skor');
        });
    }

    public function down(): void
    {
        Schema::table('indicator_achievements', function (Blueprint $table) {
            $table->dropColumn('status_capaian');
        });
    }
};
