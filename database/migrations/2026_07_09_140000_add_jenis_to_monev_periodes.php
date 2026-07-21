<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Ragam jenis evaluasi (Permendiktisaintek 39/2025): tiap periode Monev bertipe
 *  pemantauan | evaluasi_diri | asesmen. Audit = AMI (modul terpisah). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('monev_periodes', function (Blueprint $table) {
            $table->string('jenis')->default('pemantauan')->after('frekuensi')->index();
        });
    }

    public function down(): void
    {
        Schema::table('monev_periodes', function (Blueprint $table) {
            $table->dropColumn('jenis');
        });
    }
};
