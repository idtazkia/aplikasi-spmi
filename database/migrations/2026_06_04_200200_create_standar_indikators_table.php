<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('standar_indikators', function (Blueprint $table) {
            $table->id();
            $table->foreignId('standar_mutu_id')->constrained()->cascadeOnDelete();
            $table->string('kode'); // cth: IND-SN01-001
            $table->string('nama');
            $table->text('formula')->nullable();
            $table->string('satuan', 50)->nullable();
            $table->decimal('baseline', 12, 2)->nullable();
            $table->decimal('target', 12, 2);
            $table->enum('jenis_target', ['min', 'max', 'range'])->default('min');
            $table->decimal('target_min', 12, 2)->nullable(); // utk jenis range
            $table->decimal('target_max', 12, 2)->nullable();
            $table->enum('frekuensi', ['bulanan', 'triwulan', 'semester', 'tahunan'])->default('tahunan');
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();

            $table->index(['standar_mutu_id', 'urutan']);
            $table->index('kode');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('standar_indikators');
    }
};
