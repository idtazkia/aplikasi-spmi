<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Tambah 'positif' ke enum kategori ami_temuans — capaian yg memenuhi/melampaui target
     * kini bisa dijadikan Temuan Positif (bukan cuma temuan negatif kts_major/kts_minor/observasi).
     */
    public function up(): void
    {
        DB::statement("ALTER TABLE ami_temuans MODIFY kategori ENUM('kts_major','kts_minor','observasi','aoc','ofi','positif') NOT NULL");
    }

    public function down(): void
    {
        DB::statement("UPDATE ami_temuans SET kategori = 'observasi' WHERE kategori = 'positif'");
        DB::statement("ALTER TABLE ami_temuans MODIFY kategori ENUM('kts_major','kts_minor','observasi','aoc','ofi') NOT NULL");
    }
};
