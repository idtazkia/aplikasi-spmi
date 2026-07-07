<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ami_checklists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ami_jadwal_id')->constrained('ami_jadwals')->cascadeOnDelete();
            $table->foreignId('standar_mutu_id')->constrained('standar_mutus')->cascadeOnDelete();
            $table->foreignId('standar_indikator_id')->nullable()->constrained('standar_indikators')->nullOnDelete();
            $table->text('pertanyaan'); // pertanyaan checklist
            $table->text('kriteria_pemenuhan')->nullable(); // batasan terpenuhi
            $table->text('jawaban_auditi')->nullable();
            $table->text('temuan_auditor')->nullable();
            $table->enum('status_pemenuhan', ['sesuai', 'sebagian', 'tidak_sesuai', 'belum_dinilai'])->default('belum_dinilai');
            $table->foreignId('bukti_document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->foreignId('dinilai_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dinilai_at')->nullable();
            $table->timestamps();

            $table->index(['ami_jadwal_id', 'standar_mutu_id']);
            $table->index('status_pemenuhan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ami_checklists');
    }
};
