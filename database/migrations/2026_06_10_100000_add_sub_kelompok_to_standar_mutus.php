<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * sub_kelompok: klasifikasi Luaran / Proses / Masukan per SN Dikti
 * (Permendiktisaintek 39/2025).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('standar_mutus', function (Blueprint $table) {
            $table->string('sub_kelompok', 20)->nullable()->after('kelompok');
        });
    }

    public function down(): void
    {
        Schema::table('standar_mutus', fn (Blueprint $t) => $t->dropColumn('sub_kelompok'));
    }
};
