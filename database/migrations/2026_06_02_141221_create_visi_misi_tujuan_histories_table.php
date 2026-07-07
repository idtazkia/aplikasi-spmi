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
        Schema::create('visi_misi_tujuan_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visi_misi_tujuan_id')->constrained()->cascadeOnDelete();
            $table->text('konten_lama');
            $table->foreignId('diubah_oleh')->constrained('users');
            $table->text('alasan_perubahan')->nullable();
            $table->timestamp('waktu_perubahan');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('visi_misi_tujuan_histories');
    }
};
