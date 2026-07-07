<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ami_periodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_akademik_id')->constrained()->cascadeOnDelete();
            $table->string('nama'); // cth: AMI 2025/2026 - Siklus 1
            $table->text('deskripsi')->nullable();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->enum('status', ['draft', 'aktif', 'selesai', 'dibatalkan'])->default('draft');
            $table->string('sk_no')->nullable();
            $table->foreignId('sk_document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->json('ruang_lingkup')->nullable(); // [standar_mutu_ids] yang menjadi scope universal AMI ini
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tahun_akademik_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ami_periodes');
    }
};
