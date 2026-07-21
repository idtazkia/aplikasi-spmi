<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sasaran_mutus', function (Blueprint $table) {
            // Butir Renop kini berbasis Indikator Standar Mutu (target & strategi warisan read-only).
            $table->foreignId('standar_indikator_id')->nullable()->after('standar_mutu_id')
                ->constrained('standar_indikators')->nullOnDelete();
            // Program kerja/rencana pelaksanaan ringkas: [{nama, jadwal:[{tanggal,keterangan}]}]
            $table->json('program_kerja')->nullable()->after('kriteria_pengukuran');
        });
    }

    public function down(): void
    {
        Schema::table('sasaran_mutus', function (Blueprint $table) {
            $table->dropConstrainedForeignId('standar_indikator_id');
            $table->dropColumn('program_kerja');
        });
    }
};
