<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Klausul SNI ISO 21001:2018 yang relevan utk tiap pernyataan standar (array string, mis. ["7.1.2","7.2"]). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('standar_pernyataans', function (Blueprint $table) {
            $table->json('klausul_iso21001')->nullable()->after('landasan');
        });
    }

    public function down(): void
    {
        Schema::table('standar_pernyataans', function (Blueprint $table) {
            $table->dropColumn('klausul_iso21001');
        });
    }
};
