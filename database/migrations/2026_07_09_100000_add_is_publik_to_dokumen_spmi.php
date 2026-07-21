<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Mode Dokumen Publik (Permen 39/2025) — opt-in per dokumen SPMI agar dapat diverifikasi publik/LLDikti.
 *  Kebijakan/Manual/Formulir: flag per dokumen. Katalog Standar Mutu: satu sakelar di profil institusi. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['kebijakan_spmis', 'manual_spmis', 'formulir_spmis'] as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->boolean('is_publik')->default(false)->after('versi');
            });
        }
        Schema::table('institusi_profils', function (Blueprint $table) {
            $table->boolean('standar_mutu_publik')->default(false)->after('catatan');
        });
    }

    public function down(): void
    {
        foreach (['kebijakan_spmis', 'manual_spmis', 'formulir_spmis'] as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->dropColumn('is_publik');
            });
        }
        Schema::table('institusi_profils', function (Blueprint $table) {
            $table->dropColumn('standar_mutu_publik');
        });
    }
};
