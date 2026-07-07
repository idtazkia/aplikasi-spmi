<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('tipe')->index(); // kebijakan|manual|standar|formulir|bukti|sk|notulen|laporan|umum
            $table->string('kategori_type')->nullable(); // polymorphic morphTo
            $table->unsignedBigInteger('kategori_id')->nullable();
            $table->foreignId('unit_kerja_id')->nullable()->constrained('unit_kerjas')->nullOnDelete();
            $table->string('no_dokumen')->nullable();
            $table->text('deskripsi')->nullable();
            $table->string('file_path');
            $table->unsignedBigInteger('file_size'); // bytes
            $table->string('mime_type', 100);
            $table->string('hash', 64); // sha256 utk dedup
            $table->string('versi', 20)->default('1.0');
            $table->enum('status', ['draft', 'review', 'approved', 'expired', 'archived'])->default('draft');
            $table->date('tanggal_terbit')->nullable();
            $table->date('tanggal_berlaku')->nullable();
            $table->date('tanggal_kadaluarsa')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->boolean('is_public')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['kategori_type', 'kategori_id']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
