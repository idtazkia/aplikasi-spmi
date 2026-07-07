<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('standar_pernyataans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('standar_mutu_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->string('audience'); // A: siapa
            $table->text('behavior');   // B: melakukan apa
            $table->string('competence'); // C: seberapa baik (kuantitas/kualitas)
            $table->string('degree');     // D: kapan/dengan target apa
            $table->text('pernyataan_lengkap')->nullable(); // auto-generated ABCD
            $table->timestamps();

            $table->index(['standar_mutu_id', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('standar_pernyataans');
    }
};
