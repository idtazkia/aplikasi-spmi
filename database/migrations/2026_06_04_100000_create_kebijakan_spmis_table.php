<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kebijakan_spmis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_kerja_id')->constrained('unit_kerjas');
            $table->string('judul');
            $table->string('no_dokumen')->unique(); // cth: KEB-SPMI-TZK-001
            $table->date('tanggal_terbit');
            $table->date('tanggal_berlaku');
            $table->longText('isi'); // rich text (Quill)
            $table->json('rujukan_hukum')->nullable(); // [{nama, no, tahun}]
            $table->json('istilah_definisi')->nullable(); // [{istilah, definisi}]
            $table->foreignId('document_id')->nullable()->constrained()->nullOnDelete(); // SK PDF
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
        Schema::dropIfExists('kebijakan_spmis');
    }
};
