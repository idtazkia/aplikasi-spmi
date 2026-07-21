<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pernyataan Standar Mutu (milik Universitas) ditautkan ke ≥1 Renstra Fakultas terkait.
        Schema::create('standar_mutu_renstra', function (Blueprint $table) {
            $table->id();
            $table->foreignId('standar_mutu_id')->constrained('standar_mutus')->cascadeOnDelete();
            $table->foreignId('renstra_id')->constrained('renstras')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['standar_mutu_id', 'renstra_id'], 'standar_renstra_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('standar_mutu_renstra');
    }
};
