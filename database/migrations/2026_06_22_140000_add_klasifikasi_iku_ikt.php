<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Klasifikasi IKU (Indikator Kinerja Utama) / IKT (Indikator Kinerja Tambahan)
        Schema::table('standar_indikators', function (Blueprint $table) {
            $table->enum('klasifikasi', ['iku', 'ikt'])->default('iku')->after('kode');
        });
        Schema::table('standar_pernyataans', function (Blueprint $table) {
            $table->enum('klasifikasi', ['iku', 'ikt'])->default('iku')->after('urutan');
        });
    }

    public function down(): void
    {
        Schema::table('standar_indikators', fn (Blueprint $t) => $t->dropColumn('klasifikasi'));
        Schema::table('standar_pernyataans', fn (Blueprint $t) => $t->dropColumn('klasifikasi'));
    }
};
