<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monev_pelaksanaans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('monev_periode_id')->constrained('monev_periodes')->cascadeOnDelete();
            $table->foreignId('unit_kerja_id')->constrained('unit_kerjas')->cascadeOnDelete();
            $table->foreignId('sasaran_mutu_id')->nullable()->constrained('sasaran_mutus')->nullOnDelete();
            $table->foreignId('standar_mutu_id')->nullable()->constrained('standar_mutus')->nullOnDelete();
            $table->string('indikator')->nullable();
            $table->date('tanggal_monev');
            $table->decimal('target', 14, 4)->nullable();
            $table->decimal('capaian', 14, 4)->nullable();
            $table->decimal('deviasi', 14, 4)->nullable(); // capaian - target (auto)
            $table->decimal('persen_capaian', 6, 2)->nullable(); // (capaian/target)*100 (auto)
            $table->string('satuan', 50)->nullable();
            $table->enum('status_capaian', ['tercapai', 'tidak_tercapai', 'belum_dinilai'])->default('belum_dinilai');
            $table->text('analisis')->nullable();
            $table->text('kendala')->nullable();
            $table->text('rencana_perbaikan')->nullable();
            $table->foreignId('bukti_document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->foreignId('dilaporkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dilaporkan_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['monev_periode_id', 'unit_kerja_id']);
            $table->index('status_capaian');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monev_pelaksanaans');
    }
};
