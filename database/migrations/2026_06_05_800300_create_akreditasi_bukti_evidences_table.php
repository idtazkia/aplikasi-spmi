<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('akreditasi_bukti_evidences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('akreditasi_proses_id')->constrained('akreditasi_proses')->cascadeOnDelete();
            $table->foreignId('instrument_indicator_id')->nullable()->constrained('instrument_indicators')->nullOnDelete();
            $table->foreignId('document_id')->constrained('documents')->cascadeOnDelete();
            $table->text('deskripsi_bukti')->nullable();
            $table->enum('status_verifikasi', ['belum_diverifikasi', 'valid', 'tidak_valid', 'perlu_revisi'])->default('belum_diverifikasi');
            $table->foreignId('verifikator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('catatan_verifikator')->nullable();
            $table->timestamp('verifikasi_at')->nullable();
            $table->foreignId('uploaded_by')->constrained('users');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['akreditasi_proses_id', 'instrument_indicator_id'], 'akreditasi_bukti_proses_indikator_idx');
            $table->index('status_verifikasi', 'akreditasi_bukti_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('akreditasi_bukti_evidences');
    }
};
