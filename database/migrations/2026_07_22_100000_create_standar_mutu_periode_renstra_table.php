<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Edisi Standar Mutu (master) menginduk ke ≥1 Renstra Fakultas.
        Schema::create('standar_mutu_periode_renstra', function (Blueprint $table) {
            $table->id();
            $table->foreignId('standar_mutu_periode_id')->constrained('standar_mutu_periodes')->cascadeOnDelete();
            $table->foreignId('renstra_id')->constrained('renstras')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['standar_mutu_periode_id', 'renstra_id'], 'periode_renstra_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('standar_mutu_periode_renstra');
    }
};
