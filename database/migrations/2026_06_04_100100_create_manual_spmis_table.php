<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('manual_spmis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_kerja_id')->constrained('unit_kerjas');
            $table->string('judul');
            $table->string('no_dokumen')->unique();
            $table->text('ruang_lingkup');
            $table->text('tujuan')->nullable();
            // 5 tahapan PPEPP dalam rich text
            $table->longText('tahapan_penetapan')->nullable();
            $table->longText('tahapan_pelaksanaan')->nullable();
            $table->longText('tahapan_evaluasi')->nullable();
            $table->longText('tahapan_pengendalian')->nullable();
            $table->longText('tahapan_peningkatan')->nullable();
            $table->json('pihak_terlibat')->nullable(); // [{role, tanggung_jawab}]
            $table->foreignId('document_id')->nullable()->constrained()->nullOnDelete();
            $table->date('tanggal_terbit');
            $table->date('tanggal_berlaku');
            $table->enum('status', ['draft', 'review', 'approved', 'archived'])->default('draft');
            $table->string('versi', 20)->default('1.0');
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['unit_kerja_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('manual_spmis');
    }
};
