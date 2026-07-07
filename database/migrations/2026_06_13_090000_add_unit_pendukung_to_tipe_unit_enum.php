<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Tambah nilai 'unit_pendukung' ke enum tipe_unit pada unit_kerjas. */
return new class extends Migration {
    public function up(): void
    {
        DB::statement("ALTER TABLE unit_kerjas MODIFY COLUMN tipe_unit ENUM('universitas','fakultas','program_studi','upt','lembaga','unit_pendukung') NOT NULL");
    }
    public function down(): void
    {
        DB::statement("ALTER TABLE unit_kerjas MODIFY COLUMN tipe_unit ENUM('universitas','fakultas','program_studi','upt','lembaga') NOT NULL");
    }
};
