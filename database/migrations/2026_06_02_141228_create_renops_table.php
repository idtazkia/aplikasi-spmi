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
        Schema::create('renops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('renstra_id')->constrained()->restrictOnDelete();
            $table->foreignId('unit_kerja_id')->constrained('unit_kerjas');
            $table->foreignId('tahun_akademik_id')->constrained();
            $table->string('nama');
            $table->text('deskripsi')->nullable();
            $table->enum('status', ['draft', 'aktif', 'selesai'])->default('draft');
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('renops');
    }
};
