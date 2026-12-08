<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Override SK Dosen per NIDN — dipakai Tabel 1 DKPS (kolom Status Kepegawaian).
 * Default tampil SK dari SISTER (/dokumen, jenis "SK Dosen/Instruktur/Tutor");
 * baris di sini HANYA ada bila admin mengganti manual lewat modal di LkpsEditor.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dosen_sk_overrides', function (Blueprint $table) {
            $table->id();
            $table->string('nidn')->unique();
            $table->foreignId('document_id')->constrained('documents')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dosen_sk_overrides');
    }
};
