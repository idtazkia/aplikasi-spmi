<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Tambah kelompok 'sistem_informasi' utk Standar Sistem Informasi & Tata Kelola Data (TA 2026/2027).
        DB::statement("ALTER TABLE standar_mutus MODIFY kelompok ENUM('pendidikan','penelitian','pkm','tata_pamong','sdm','keuangan_sarpras','sistem_informasi','mahasiswa','kerjasama','lainnya') NOT NULL DEFAULT 'lainnya'");
    }

    public function down(): void
    {
        DB::statement("UPDATE standar_mutus SET kelompok='lainnya' WHERE kelompok='sistem_informasi'");
        DB::statement("ALTER TABLE standar_mutus MODIFY kelompok ENUM('pendidikan','penelitian','pkm','tata_pamong','sdm','keuangan_sarpras','mahasiswa','kerjasama','lainnya') NOT NULL DEFAULT 'lainnya'");
    }
};
