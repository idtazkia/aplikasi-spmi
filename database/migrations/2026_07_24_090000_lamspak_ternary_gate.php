<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dukungan LAMSPAK: matriks resmi TERNARY (0=Tidak Memenuhi, 1=Memenuhi, 2=Pelampauan SN-Dikti),
 * beda dari LAMEMBA yang biner. Dokumen resmi LAMSPAK berulang kali menyatakan "tidak ada nilai
 * kurang dari 1" untuk hampir semua butir — gerbang dasar status Terakreditasi (bukan hanya Unggul
 * seperti LAMEMBA, yang basis Terakreditasi-nya diatur dokumen lain di luar matriks Unggul).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('akreditasi_instruments', function (Blueprint $table) {
            // true = seluruh indikator aktif wajib skor >=1 agar status dasar "Terakreditasi" tercapai.
            $table->boolean('gate_no_zero')->default(false)->after('metode_penilaian');
        });
    }

    public function down(): void
    {
        Schema::table('akreditasi_instruments', function (Blueprint $table) {
            $table->dropColumn('gate_no_zero');
        });
    }
};
