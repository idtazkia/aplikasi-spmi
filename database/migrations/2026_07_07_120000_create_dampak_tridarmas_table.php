<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Seksi "Dampak Tridarma" (Permen 39/2025): deskripsi dampak Pendidikan, Penelitian,
 * dan PkM serta keterkaitannya dengan siklus SPMI — dilaporkan tiap tahun per unit.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dampak_tridarmas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_akademik_id')->constrained('tahun_akademiks')->cascadeOnDelete();
            $table->foreignId('unit_kerja_id')->constrained('unit_kerjas')->cascadeOnDelete();
            $table->text('dampak_pendidikan')->nullable();
            $table->text('dampak_penelitian')->nullable();
            $table->text('dampak_pkm')->nullable();
            $table->text('keterkaitan_spmi')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tahun_akademik_id', 'unit_kerja_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dampak_tridarmas');
    }
};
