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
        Schema::create('instrument_indicators', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instrument_criteria_id')->constrained()->cascadeOnDelete();
            $table->string('kode'); // I1.1, I1.2, dst
            $table->string('nama');
            $table->decimal('bobot', 5, 2)->default(0);
            $table->decimal('skor_maks', 5, 2)->default(4);
            $table->enum('tipe_data', ['kuantitatif', 'kualitatif', 'biner'])->default('kuantitatif');
            $table->string('satuan')->nullable(); // %, jumlah, rasio
            $table->text('formula')->nullable();
            $table->json('rubrik')->nullable(); // {"0":"...", "1":"...", "2":"...", "3":"...", "4":"..."}
            $table->enum('kategori', ['input', 'proses', 'output'])->default('proses');
            $table->integer('urutan')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('instrument_indicators');
    }
};
