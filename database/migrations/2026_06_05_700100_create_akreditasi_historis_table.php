<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('akreditasi_historis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_studi_id')->constrained('program_studis')->cascadeOnDelete();
            $table->foreignId('akreditasi_instrument_id')->constrained('akreditasi_instruments')->cascadeOnDelete();
            $table->string('peringkat');
            $table->string('no_sk');
            $table->date('tanggal_sk');
            $table->date('periode_mulai');
            $table->date('periode_akhir');
            $table->foreignId('sk_document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->string('lembaga')->nullable(); // BAN-PT, LAMEMBA, LAM Teknik, dll
            $table->text('catatan')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();

            $table->index(['program_studi_id', 'periode_akhir']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('akreditasi_historis');
    }
};
