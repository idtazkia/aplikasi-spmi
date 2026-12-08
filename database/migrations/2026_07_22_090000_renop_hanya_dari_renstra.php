<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Redesign generate butir Renop: hanya dari Sasaran Strategis Renstra (PIC-based, berlaku
 * seragam Universitas/Fakultas/Prodi via SasaranStrategis::picUnits()). Standar Mutu TIDAK
 * lagi digenerate ke Renop di jenjang manapun — Monev/AMI sudah independen mengevaluasi
 * Standar Mutu langsung dari StandarIndikator, tanpa perlu Renop sebagai perantara.
 *
 * Sebagai gantinya, tiap butir Renop (dari Renstra) bisa dijodohkan MANUAL dan OPSIONAL ke
 * indikator Standar Mutu terkait (referensi/konteks saja, bukan derivasi status otomatis).
 *
 * Data lama: seluruh butir yang bersumber dari standar_indikator_id dihapus (sudah dicek,
 * semuanya masih skeleton kosong kecuali 1 butir di Renop Universitas yang sudah disetujui
 * ikut dihapus juga oleh pemilik aplikasi).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sasaran_mutus', function (Blueprint $table) {
            $table->json('related_standar_indikator_ids')->nullable()->after('standar_indikator_id');
        });

        DB::table('sasaran_mutus')->whereNotNull('standar_indikator_id')->delete();
    }

    public function down(): void
    {
        Schema::table('sasaran_mutus', function (Blueprint $table) {
            $table->dropColumn('related_standar_indikator_ids');
        });
        // Data yang dihapus di up() tidak dipulihkan (tak ada snapshot programatis di sini).
    }
};
