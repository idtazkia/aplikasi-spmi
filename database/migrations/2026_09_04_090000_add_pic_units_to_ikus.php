<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // PIC multi unit per indikator (IKU/IKT) — Renstra resmi mencantumkan PIC per baris
        // indikator, bukan hanya per Sasaran Strategis.
        Schema::create('iku_pic_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iku_id')->constrained('ikus')->cascadeOnDelete();
            $table->foreignId('unit_kerja_id')->constrained('unit_kerjas')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['iku_id', 'unit_kerja_id'], 'iku_pic_unit_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iku_pic_units');
    }
};
