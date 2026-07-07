<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tautkan Indikator ke Pernyataan ABCD induknya (satu pernyataan punya banyak indikator).
 * Nullable: indikator lama yang belum ditautkan tetap valid (langsung di bawah standar).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('standar_indikators', function (Blueprint $table) {
            $table->foreignId('standar_pernyataan_id')->nullable()->after('standar_mutu_id')
                ->constrained('standar_pernyataans')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('standar_indikators', function (Blueprint $table) {
            $table->dropConstrainedForeignId('standar_pernyataan_id');
        });
    }
};
