<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ikus', function (Blueprint $table) {
            // Target bertahap per tahun akademik, mis. {"2025":"60%","2026":"75%",...}.
            // Menampung nilai kualitatif (Seluruh, ≥85%) yang tak muat di kolom decimal `target`.
            $table->json('target_tahunan')->nullable()->after('target');
        });
    }

    public function down(): void
    {
        Schema::table('ikus', function (Blueprint $table) {
            $table->dropColumn('target_tahunan');
        });
    }
};
