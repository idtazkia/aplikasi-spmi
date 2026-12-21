<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Penautan Standar Mutu -> Katalog Bukti Dokumen (contoh bukti pemenuhan yang relevan utk standar itu). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('standar_bukti_dokumens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('standar_mutu_id')->constrained('standar_mutus')->cascadeOnDelete();
            $table->foreignId('bukti_dokumen_katalog_id')->constrained('bukti_dokumen_katalogs')->cascadeOnDelete();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->unique(['standar_mutu_id', 'bukti_dokumen_katalog_id'], 'standar_bukti_dokumen_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('standar_bukti_dokumens');
    }
};
