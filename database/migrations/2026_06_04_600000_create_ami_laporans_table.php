<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ami_laporans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ami_periode_id')->constrained('ami_periodes')->cascadeOnDelete();
            $table->string('nama');
            $table->enum('tipe', ['ringkas', 'lengkap'])->default('lengkap');
            $table->longText('ringkasan_eksekutif')->nullable();
            $table->json('statistik')->nullable(); // {total_jadwal, total_temuan, dst.}
            $table->longText('rekomendasi')->nullable();
            $table->foreignId('pdf_document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->foreignId('excel_document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->foreignId('disahkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->date('tanggal_pengesahan')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ami_laporans');
    }
};
