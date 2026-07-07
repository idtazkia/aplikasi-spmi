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
        Schema::create('indicator_achievements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instrument_indicator_id')->constrained()->cascadeOnDelete();
            $table->foreignId('program_studi_id')->nullable()->constrained('program_studis')->nullOnDelete();
            $table->foreignId('unit_kerja_id')->nullable()->constrained('unit_kerjas')->nullOnDelete();
            $table->foreignId('tahun_akademik_id')->constrained();
            $table->decimal('nilai', 10, 4)->nullable();
            $table->decimal('skor', 5, 2)->nullable(); // skor 0-4 hasil konversi
            $table->text('keterangan')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();

            $table->unique(['instrument_indicator_id', 'program_studi_id', 'unit_kerja_id', 'tahun_akademik_id'], 'unique_achievement');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('indicator_achievements');
    }
};
