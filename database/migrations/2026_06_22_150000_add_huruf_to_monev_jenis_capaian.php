<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE monev_pelaksanaans MODIFY jenis_capaian ENUM('kuantitatif','dokumen','huruf') NOT NULL DEFAULT 'kuantitatif'");
    }

    public function down(): void
    {
        DB::statement("UPDATE monev_pelaksanaans SET jenis_capaian='kuantitatif' WHERE jenis_capaian='huruf'");
        DB::statement("ALTER TABLE monev_pelaksanaans MODIFY jenis_capaian ENUM('kuantitatif','dokumen') NOT NULL DEFAULT 'kuantitatif'");
    }
};
