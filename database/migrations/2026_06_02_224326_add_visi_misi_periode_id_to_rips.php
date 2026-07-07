<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('rips', function (Blueprint $table) {
            if (!Schema::hasColumn('rips', 'visi_misi_periode_id')) {
                $table->foreignId('visi_misi_periode_id')
                    ->nullable()
                    ->after('unit_kerja_id')
                    ->constrained('visi_misi_periodes')
                    ->nullOnDelete();
            } else {
                $table->foreign('visi_misi_periode_id')
                    ->references('id')
                    ->on('visi_misi_periodes')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('rips', function (Blueprint $table) {
            $table->dropForeign(['visi_misi_periode_id']);
            $table->dropColumn('visi_misi_periode_id');
        });
    }
};
