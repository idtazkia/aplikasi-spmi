<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Petunjuk bukti (bukan sumber skor): beberapa indikator LAMEMBA (kualitatif/evidence-based)
 * punya rujukan IKU/IKT Renstra Fakultas di crosswalk resmi (kode F/SS-x.y pada kolom Target
 * Capaian) — ditampilkan sbg hint "data apa yang relevan dilampirkan sbg bukti", BUKAN dipakai
 * utk menghitung skor otomatis (rujukannya proksi longgar, sudah dievaluasi tak layak auto_iku).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('instrument_indicators', function (Blueprint $table) {
            $table->json('related_iku_ids')->nullable()->after('formula');
        });
    }

    public function down(): void
    {
        Schema::table('instrument_indicators', function (Blueprint $table) {
            $table->dropColumn('related_iku_ids');
        });
    }
};
