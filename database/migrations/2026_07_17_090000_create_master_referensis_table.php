<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_referensis', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->string('jenis', 40)->default('lainnya'); // regulasi|kebijakan|jurnal|buku|laporan|data|benchmark|lainnya
            $table->text('deskripsi')->nullable();
            // Setiap referensi berlabuh ke sebuah dokumen di Pusat Arsip (berkas / tautan / pilihan arsip).
            $table->foreignId('document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('jenis');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('master_referensis');
    }
};
