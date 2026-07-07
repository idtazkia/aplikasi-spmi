<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('akreditasi_proses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_studi_id')->constrained('program_studis')->cascadeOnDelete();
            $table->foreignId('akreditasi_instrument_id')->constrained('akreditasi_instruments')->cascadeOnDelete();
            $table->string('nama'); // cth: Akreditasi Reakreditasi 2025
            $table->enum('tahap', ['persiapan', 'asesmen_kecukupan', 'asesmen_lapangan', 'hasil', 'selesai'])->default('persiapan');
            $table->date('tanggal_pengajuan')->nullable();
            $table->date('target_selesai')->nullable();
            $table->json('tim_penyusun')->nullable(); // [{user_id, nama, peran}]
            $table->text('catatan')->nullable();
            $table->foreignId('koordinator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['program_studi_id', 'tahap'], 'akreditasi_proses_prodi_tahap_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('akreditasi_proses');
    }
};
