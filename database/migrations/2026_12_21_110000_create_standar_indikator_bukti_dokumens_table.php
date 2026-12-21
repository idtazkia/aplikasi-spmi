<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Penautan Indikator (bukan hanya Standar) -> Katalog Bukti Dokumen, utk granularitas lebih presisi. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('standar_indikator_bukti_dokumens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('standar_indikator_id')
                ->constrained('standar_indikators')->cascadeOnDelete();
            $table->foreignId('bukti_dokumen_katalog_id')
                ->constrained('bukti_dokumen_katalogs', 'id', 'sibd_katalog_id_foreign')->cascadeOnDelete();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->unique(['standar_indikator_id', 'bukti_dokumen_katalog_id'], 'standar_indikator_bukti_dokumen_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('standar_indikator_bukti_dokumens');
    }
};
