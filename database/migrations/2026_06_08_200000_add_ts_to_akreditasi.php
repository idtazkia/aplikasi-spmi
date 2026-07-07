<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mendukung konsep TS (Tahun Sekarang) ala akreditasi:
 *  - ts_tahun: tahun acuan TS per proses akreditasi (tahun mulai, mis. 2024 = 2024/2025)
 *  - rentang_tahun: berapa tahun data yang dipakai tiap indikator (TS, TS-1, … ), default 3
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('akreditasi_proses', function (Blueprint $table) {
            $table->unsignedSmallInteger('ts_tahun')->nullable()->after('target_selesai');
        });

        Schema::table('instrument_indicators', function (Blueprint $table) {
            $table->unsignedTinyInteger('rentang_tahun')->default(3)->after('metode_skor');
        });
    }

    public function down(): void
    {
        Schema::table('akreditasi_proses', fn (Blueprint $t) => $t->dropColumn('ts_tahun'));
        Schema::table('instrument_indicators', fn (Blueprint $t) => $t->dropColumn('rentang_tahun'));
    }
};
