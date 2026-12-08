<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Tambah 'auto_iku' ke enum metode_skor: indikator akreditasi dinilai otomatis dari
 * capaian IKU Renstra yang dimapping (AkreditasiScoreService::dariIku()) — menutup
 * sub-area C (Renstra/IKU → Akreditasi) dari permintaan "capaian standar mutu, renop,
 * renstra, dan akreditasi LAM semuanya nyambung".
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE instrument_indicators MODIFY metode_skor ENUM('auto_sasaran','auto_tracer','auto_lkps','auto_standar','auto_iku','rubrik','kualitatif') NOT NULL DEFAULT 'rubrik'");
    }

    public function down(): void
    {
        DB::statement("UPDATE instrument_indicators SET metode_skor='rubrik' WHERE metode_skor='auto_iku'");
        DB::statement("ALTER TABLE instrument_indicators MODIFY metode_skor ENUM('auto_sasaran','auto_tracer','auto_lkps','auto_standar','rubrik','kualitatif') NOT NULL DEFAULT 'rubrik'");
    }
};
