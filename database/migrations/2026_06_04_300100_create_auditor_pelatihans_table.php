<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auditor_pelatihans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('auditor_id')->constrained()->cascadeOnDelete();
            $table->string('nama_pelatihan');
            $table->string('penyelenggara');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai')->nullable();
            $table->string('no_sertifikat')->nullable();
            $table->foreignId('sertifikat_document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index('auditor_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auditor_pelatihans');
    }
};
