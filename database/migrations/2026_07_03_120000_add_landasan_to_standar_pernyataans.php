<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Landasan/referensi aturan untuk tiap pernyataan standar (UU, Permendiktisaintek, BAN-PT, LAM, RIP, Renstra, dll). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('standar_pernyataans', function (Blueprint $table) {
            $table->json('landasan')->nullable()->after('pernyataan_lengkap');
        });
    }

    public function down(): void
    {
        Schema::table('standar_pernyataans', function (Blueprint $table) {
            $table->dropColumn('landasan');
        });
    }
};
