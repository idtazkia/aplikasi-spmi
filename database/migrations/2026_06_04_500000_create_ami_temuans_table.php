<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ami_temuans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ami_jadwal_id')->constrained('ami_jadwals')->cascadeOnDelete();
            $table->foreignId('standar_mutu_id')->nullable()->constrained('standar_mutus')->nullOnDelete();
            $table->foreignId('ami_checklist_id')->nullable()->constrained('ami_checklists')->nullOnDelete();
            $table->string('kode_temuan')->unique(); // AMI-2025-TEM-001
            $table->enum('kategori', ['kts_major', 'kts_minor', 'observasi', 'aoc', 'ofi'])->index();
            $table->text('deskripsi_temuan');
            $table->text('akar_masalah')->nullable();
            $table->text('dampak')->nullable();
            $table->text('rekomendasi')->nullable();
            $table->string('klausul_dilanggar')->nullable(); // klausul standar yg dilanggar
            $table->json('bukti_temuan')->nullable(); // [document_ids]
            $table->enum('status_tindak_lanjut', ['open', 'in_progress', 'closed', 'overdue'])->default('open');
            $table->foreignId('temukan_oleh')->constrained('users');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['ami_jadwal_id', 'kategori']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ami_temuans');
    }
};
