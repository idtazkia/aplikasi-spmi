<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('akreditasi_prodi_aktifs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_studi_id')->constrained('program_studis')->cascadeOnDelete();
            $table->foreignId('akreditasi_instrument_id')->constrained('akreditasi_instruments')->cascadeOnDelete();
            $table->string('peringkat'); // Unggul, Baik Sekali, Baik, Terakreditasi
            $table->string('no_sk');
            $table->date('tanggal_sk');
            $table->date('masa_berlaku_mulai');
            $table->date('masa_berlaku_akhir');
            $table->foreignId('sk_document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->enum('status', ['aktif', 'reakreditasi_proses', 'surveilan', 'kadaluarsa'])->default('aktif');
            $table->text('catatan')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['program_studi_id', 'akreditasi_instrument_id'], 'akreditasi_prodi_aktif_uq');
            $table->index(['masa_berlaku_akhir', 'status'], 'akreditasi_prodi_aktif_expire_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('akreditasi_prodi_aktifs');
    }
};
