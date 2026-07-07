<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PIC Pelaksanaan per Indikator (boleh >1 unit).
 * Bila sebuah indikator tidak punya baris di sini, PIC efektifnya MEWARISI
 * PIC Pelaksanaan Standar induknya (standar_mutu_pics peran='pelaksanaan').
 * PIC Penetapan tetap di level Standar (tidak diubah).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('standar_indikator_pics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('standar_indikator_id')->constrained('standar_indikators')->cascadeOnDelete();
            $table->foreignId('unit_kerja_id')->constrained('unit_kerjas')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['standar_indikator_id', 'unit_kerja_id'], 'standar_indikator_pic_unik');
            $table->index('unit_kerja_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('standar_indikator_pics');
    }
};
