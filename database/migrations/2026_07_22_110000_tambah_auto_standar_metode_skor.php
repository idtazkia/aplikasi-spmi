<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Tambah 'auto_standar' ke enum metode_skor: metode baru yang membaca rata-rata status_capaian
 * Monev (bukan sumber data baru) utk Standar Mutu yang dimapping ke indikator akreditasi —
 * menutup jalur Standar Mutu → Akreditasi yang sebelumnya cuma tersimpan (17 mapping) tapi
 * tak pernah dibaca kode manapun.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE instrument_indicators MODIFY metode_skor ENUM('auto_sasaran','auto_tracer','auto_lkps','auto_standar','rubrik','kualitatif') NOT NULL DEFAULT 'rubrik'");
    }

    public function down(): void
    {
        DB::statement("UPDATE instrument_indicators SET metode_skor='rubrik' WHERE metode_skor='auto_standar'");
        DB::statement("ALTER TABLE instrument_indicators MODIFY metode_skor ENUM('auto_sasaran','auto_tracer','auto_lkps','rubrik','kualitatif') NOT NULL DEFAULT 'rubrik'");
    }
};
