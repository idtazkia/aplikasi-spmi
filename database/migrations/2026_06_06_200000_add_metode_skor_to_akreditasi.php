<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Deklarasi cara skor indikator diperoleh (auto dari data PPEPP vs rubrik penilaian)
        Schema::table('instrument_indicators', function (Blueprint $table) {
            $table->enum('metode_skor', ['auto_sasaran', 'auto_tracer', 'auto_lkps', 'rubrik'])
                ->default('rubrik')
                ->after('tipe_data');
            // Deskriptor level 1..skor_maks untuk indikator rubrik: {"1":"...","2":"...","3":"...","4":"..."}
            $table->json('rubrik_deskriptor')->nullable()->after('rubrik');
        });

        // Jejak asal skor: dihitung otomatis atau dinilai via rubrik
        Schema::table('indicator_achievements', function (Blueprint $table) {
            $table->enum('metode', ['otomatis', 'rubrik', 'manual'])
                ->default('manual')
                ->after('skor');
            $table->string('sumber_detail')->nullable()->after('metode'); // e.g. "Sasaran Mutu #5 capaian 90%"
            $table->timestamp('dihitung_at')->nullable()->after('sumber_detail');
        });
    }

    public function down(): void
    {
        Schema::table('instrument_indicators', function (Blueprint $table) {
            $table->dropColumn(['metode_skor', 'rubrik_deskriptor']);
        });
        Schema::table('indicator_achievements', function (Blueprint $table) {
            $table->dropColumn(['metode', 'sumber_detail', 'dihitung_at']);
        });
    }
};
