<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sasaran_strategis', function (Blueprint $table) {
            // Untuk butir Sasaran Strategis Renstra FAKULTAS: tautan ke butir Sasaran
            // Strategis Renstra Universitas (induk), boleh >1. Justifikasi warisan dari sana.
            $table->json('parent_sasaran_ids')->nullable()->after('rip_arah_keys');
        });
    }

    public function down(): void
    {
        Schema::table('sasaran_strategis', function (Blueprint $table) {
            $table->dropColumn('parent_sasaran_ids');
        });
    }
};
