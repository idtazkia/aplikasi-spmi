<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('benchmarkings', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->string('nama_pt_pembanding');
            $table->string('lokasi_pt')->nullable();
            $table->enum('jenis_pt', ['ptn', 'pts', 'luar_negeri'])->default('pts');
            $table->date('tanggal_pelaksanaan');
            $table->text('aspek_dibandingkan'); // apa yang di-benchmark
            $table->foreignId('standar_mutu_id')->nullable()->constrained('standar_mutus')->nullOnDelete();
            $table->json('hasil_observasi')->nullable(); // [{aspek, kondisi_tazkia, kondisi_pembanding, gap}]
            $table->json('rekomendasi')->nullable(); // [{prioritas, deskripsi}]
            $table->text('catatan_pelaksanaan')->nullable();
            $table->foreignId('laporan_document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->enum('status', ['rencana', 'terlaksana', 'tindak_lanjut', 'selesai'])->default('rencana');
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'tanggal_pelaksanaan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('benchmarkings');
    }
};
