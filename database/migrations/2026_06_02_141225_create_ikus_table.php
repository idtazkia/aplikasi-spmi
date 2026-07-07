<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('ikus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sasaran_strategis_id')->constrained()->cascadeOnDelete();
            $table->string('nama');
            $table->text('formula')->nullable();
            $table->string('satuan')->nullable(); // %, jumlah, skor
            $table->decimal('target', 10, 2)->nullable();
            $table->decimal('baseline', 10, 2)->nullable();
            $table->enum('frekuensi', ['tahunan', 'semesteran', 'triwulanan', 'bulanan'])->default('tahunan');
            $table->integer('urutan')->default(0);
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ikus');
    }
};
