<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rtms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_akademik_id')->constrained()->cascadeOnDelete();
            $table->string('nama'); // cth: RTM Semester Genap 2025/2026
            $table->date('tanggal');
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->string('tempat')->nullable();
            $table->text('deskripsi')->nullable();
            $table->json('agenda')->nullable(); // [{nomor, topik, durasi_menit, presenter}]
            $table->longText('notulen')->nullable(); // rich text Quill
            $table->json('input_review')->nullable(); // [hasil_audit_id, hasil_monev_id, dst]
            $table->foreignId('notulen_document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->foreignId('dokumentasi_document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->enum('status', ['rencana', 'terlaksana', 'tindak_lanjut', 'selesai'])->default('rencana');
            $table->foreignId('pemimpin_rapat_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tahun_akademik_id', 'status']);
            $table->index('tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rtms');
    }
};
