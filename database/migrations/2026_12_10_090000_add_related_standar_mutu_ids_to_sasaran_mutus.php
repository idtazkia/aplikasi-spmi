<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sibling dari related_standar_indikator_ids yang sudah ada: butir Renop (SasaranMutu)
 * seringkali merujuk LEBIH DARI SATU Standar Mutu (bukan cuma satu via standar_mutu_id).
 * Sama persis sifatnya — referensi manual/konteks, bukan sumber derivasi status.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sasaran_mutus', function (Blueprint $table) {
            $table->json('related_standar_mutu_ids')->nullable()->after('standar_mutu_id');
        });
    }

    public function down(): void
    {
        Schema::table('sasaran_mutus', function (Blueprint $table) {
            $table->dropColumn('related_standar_mutu_ids');
        });
    }
};
