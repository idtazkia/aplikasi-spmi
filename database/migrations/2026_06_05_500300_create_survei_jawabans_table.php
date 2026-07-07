<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('survei_jawabans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('survei_respons_id')->constrained()->cascadeOnDelete();
            $table->foreignId('survei_pertanyaan_id')->constrained()->cascadeOnDelete();
            $table->decimal('nilai_skala', 5, 2)->nullable(); // utk likert/rating/nps
            $table->text('teks_jawaban')->nullable(); // essay
            $table->json('pilihan_jawaban')->nullable(); // utk multiple_choice
            $table->timestamps();

            $table->index(['survei_respons_id', 'survei_pertanyaan_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('survei_jawabans');
    }
};
