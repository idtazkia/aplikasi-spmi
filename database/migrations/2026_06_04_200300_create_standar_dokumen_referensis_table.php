<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('standar_dokumen_referensis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('standar_mutu_id')->constrained()->cascadeOnDelete();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            $table->enum('peran', ['rujukan_hukum', 'pendukung', 'turunan'])->default('pendukung');
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['standar_mutu_id', 'peran']);
            $table->unique(['standar_mutu_id', 'document_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('standar_dokumen_referensis');
    }
};
