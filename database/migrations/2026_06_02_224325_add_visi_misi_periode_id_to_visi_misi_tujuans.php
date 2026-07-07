<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visi_misi_tujuans', function (Blueprint $table) {
            $table->foreignId('visi_misi_periode_id')
                ->nullable()
                ->after('unit_kerja_id')
                ->constrained('visi_misi_periodes')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('visi_misi_tujuans', function (Blueprint $table) {
            $table->dropForeign(['visi_misi_periode_id']);
            $table->dropColumn('visi_misi_periode_id');
        });
    }
};
