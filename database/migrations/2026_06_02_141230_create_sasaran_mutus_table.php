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
        Schema::create('sasaran_mutus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('renop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('standar_mutu_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('instrument_indicator_id')->nullable()->constrained()->nullOnDelete();
            $table->string('judul');
            $table->text('deskripsi')->nullable();
            $table->decimal('target_nilai', 10, 2)->nullable();
            $table->string('satuan')->nullable();
            $table->text('kriteria_pengukuran')->nullable();
            $table->date('tanggal_target')->nullable();
            $table->foreignId('pic_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sasaran_mutus');
    }
};
