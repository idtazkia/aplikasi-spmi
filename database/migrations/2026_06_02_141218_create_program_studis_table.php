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
        Schema::create('program_studis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_kerja_id')->constrained('unit_kerjas')->cascadeOnDelete();
            $table->foreignId('akreditasi_instrument_id')->constrained()->restrictOnDelete();
            $table->string('nama');
            $table->string('kode')->nullable()->unique();
            $table->enum('jenjang', ['d1','d2','d3','d4','s1','s2','s3','profesi']);
            $table->string('status_akreditasi')->nullable(); // Unggul, Baik Sekali, Baik, Terakreditasi
            $table->date('akreditasi_berlaku_sampai')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('program_studis');
    }
};
