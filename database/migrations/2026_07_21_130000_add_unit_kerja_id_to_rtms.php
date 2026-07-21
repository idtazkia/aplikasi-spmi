<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * RTM berjenjang: Universitas, Fakultas, dan Prodi masing-masing menggelar RTM sendiri
 * (praktik lazim SPMI PT — dipimpin Rektor/Dekan/Kaprodi masing-masing), bukan satu RTM
 * tunggal tingkat institusi. unit_kerja_id NULL = RTM tingkat Universitas (unit payung).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rtms', function (Blueprint $table) {
            $table->foreignId('unit_kerja_id')->nullable()->after('tahun_akademik_id')
                ->constrained('unit_kerjas')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('rtms', function (Blueprint $table) {
            $table->dropConstrainedForeignId('unit_kerja_id');
        });
    }
};
