<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Edisi tahunan (TA mulai) untuk Pernyataan & Indikator, dipakai Monev/AMI untuk
 * memilah "indikator lama" (edisi 2025, periode yang sudah berjalan) vs "indikator
 * baru" (edisi 2026, hasil konsolidasi butir instrumen akreditasi dari Excel) tanpa
 * mengubah/menghapus data lama yang sudah dipakai di laporan historis.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('standar_pernyataans', function (Blueprint $table) {
            $table->unsignedSmallInteger('tahun')->nullable()->after('standar_mutu_id')->index();
        });
        Schema::table('standar_indikators', function (Blueprint $table) {
            $table->unsignedSmallInteger('tahun')->nullable()->after('standar_mutu_id')->index();
        });

        DB::table('standar_pernyataans')->whereNull('tahun')->update(['tahun' => 2025]);
        DB::table('standar_indikators')->whereNull('tahun')->update(['tahun' => 2025]);

        // Kalimat ABCD hasil konsolidasi butir instrumen akreditasi (2026) lebih panjang
        // dari varchar(255) utk competence/degree; doctrine/dbal tak terpasang jadi
        // pakai raw SQL, bukan Blueprint::change().
        DB::statement('ALTER TABLE standar_pernyataans MODIFY competence TEXT NOT NULL');
        DB::statement('ALTER TABLE standar_pernyataans MODIFY degree TEXT NOT NULL');
    }

    public function down(): void
    {
        Schema::table('standar_pernyataans', function (Blueprint $table) {
            $table->dropColumn('tahun');
        });
        Schema::table('standar_indikators', function (Blueprint $table) {
            $table->dropColumn('tahun');
        });
    }
};
