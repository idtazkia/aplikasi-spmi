<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Butir Renop kini bisa juga berasal dari Sasaran Strategis Renstra (program kerja tahunan
 * pendukung sasaran strategis 5-tahunan), melengkapi butir yang sudah ada dari Indikator
 * Standar Mutu. Kolom nullable — satu butir hanya berasal dari SALAH SATU sumber.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sasaran_mutus', function (Blueprint $table) {
            $table->foreignId('sasaran_strategis_id')->nullable()->after('standar_indikator_id')
                ->constrained('sasaran_strategis')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('sasaran_mutus', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sasaran_strategis_id');
        });
    }
};
