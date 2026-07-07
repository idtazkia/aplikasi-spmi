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
        Schema::create('rips', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->year('tahun_awal');
            $table->year('tahun_akhir');
            $table->text('deskripsi')->nullable();
            $table->text('target_strategis')->nullable();
            $table->foreignId('unit_kerja_id')->constrained('unit_kerjas');
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rips');
    }
};
