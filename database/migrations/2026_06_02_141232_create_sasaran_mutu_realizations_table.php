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
        Schema::create('sasaran_mutu_realizations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sasaran_mutu_id')->constrained()->cascadeOnDelete();
            $table->date('tanggal_realisasi');
            $table->decimal('nilai_aktual', 10, 2);
            $table->text('keterangan')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sasaran_mutu_realizations');
    }
};
