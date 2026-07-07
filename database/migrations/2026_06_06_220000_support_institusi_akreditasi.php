<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Memungkinkan akreditasi tingkat institusi (Universitas → BAN-PT IAPT),
 * bukan hanya prodi. program_studi_id dibuat nullable + tambah unit_kerja_id.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('akreditasi_prodi_aktifs', function (Blueprint $table) {
            $table->foreignId('unit_kerja_id')->nullable()->after('program_studi_id')
                ->constrained('unit_kerjas')->nullOnDelete();
        });

        // program_studi_id jadi nullable (record institusi tidak punya prodi)
        DB::statement('ALTER TABLE akreditasi_prodi_aktifs MODIFY program_studi_id BIGINT UNSIGNED NULL');
    }

    public function down(): void
    {
        Schema::table('akreditasi_prodi_aktifs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('unit_kerja_id');
        });
    }
};
