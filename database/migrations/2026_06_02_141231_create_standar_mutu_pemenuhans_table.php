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
        Schema::create('standar_mutu_pemenuhans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('standar_mutu_id')->constrained()->cascadeOnDelete();
            $table->foreignId('renop_id')->constrained()->cascadeOnDelete();
            $table->enum('status', ['terpenuhi', 'belum_terpenuhi', 'proses', 'tidak_relevan'])->default('belum_terpenuhi');
            $table->text('catatan')->nullable();
            $table->foreignId('dievaluasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('waktu_evaluasi')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('standar_mutu_pemenuhans');
    }
};
