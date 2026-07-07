<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Tambah status 'sebagian' (mis. dokumen tersedia tapi belum lengkap).
        DB::statement("ALTER TABLE monev_pelaksanaans MODIFY status_capaian ENUM('tercapai','sebagian','tidak_tercapai','belum_dinilai') NOT NULL DEFAULT 'belum_dinilai'");
    }

    public function down(): void
    {
        DB::statement("UPDATE monev_pelaksanaans SET status_capaian='tidak_tercapai' WHERE status_capaian='sebagian'");
        DB::statement("ALTER TABLE monev_pelaksanaans MODIFY status_capaian ENUM('tercapai','tidak_tercapai','belum_dinilai') NOT NULL DEFAULT 'belum_dinilai'");
    }
};
