<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('survei_pertanyaans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('survei_template_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->enum('tipe', ['likert', 'rating', 'pilihan_ganda', 'multiple_choice', 'essay', 'nps'])->default('likert');
            $table->text('pertanyaan');
            $table->text('petunjuk')->nullable();
            $table->json('opsi')->nullable(); // [{nilai, label}] utk pilihan
            $table->string('kategori_dimensi')->nullable(); // utk grouping IKM
            $table->boolean('wajib')->default(true);
            $table->unsignedTinyInteger('skala_min')->default(1); // utk likert/rating
            $table->unsignedTinyInteger('skala_max')->default(5);
            $table->timestamps();

            $table->index(['survei_template_id', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('survei_pertanyaans');
    }
};
