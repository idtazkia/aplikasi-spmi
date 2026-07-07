<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Melebarkan kolom nilai agar muat angka LKPS besar (mis. dana per mahasiswa
 * dalam rupiah yang bisa puluhan juta).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE indicator_achievements MODIFY nilai DECIMAL(18,4) NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE indicator_achievements MODIFY nilai DECIMAL(10,4) NULL');
    }
};
