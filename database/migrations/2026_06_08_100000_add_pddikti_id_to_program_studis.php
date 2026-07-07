<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menyimpan UUID prodi versi PDDikti (id_prodi/id_sms) agar konektor Feeder
 * bisa memetakan prodi lokal ke data PDDikti.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('program_studis', function (Blueprint $table) {
            $table->string('id_prodi_pddikti', 64)->nullable()->after('kode');
        });
    }

    public function down(): void
    {
        Schema::table('program_studis', function (Blueprint $table) {
            $table->dropColumn('id_prodi_pddikti');
        });
    }
};
