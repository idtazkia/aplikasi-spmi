<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('monev_pelaksanaans', function (Blueprint $table) {
            $table->foreignId('standar_indikator_id')
                ->nullable()
                ->after('standar_mutu_id')
                ->constrained('standar_indikators')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('monev_pelaksanaans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('standar_indikator_id');
        });
    }
};
