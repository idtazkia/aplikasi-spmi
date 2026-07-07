<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rips', function (Blueprint $table) {
            $table->boolean('is_aktif')->default(false)->after('target_strategis');
        });

        Schema::create('rip_fases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rip_id')->constrained('rips')->cascadeOnDelete();
            $table->unsignedTinyInteger('nomor_fase');
            $table->string('nama');
            $table->string('tema');
            $table->text('deskripsi')->nullable();
            $table->year('tahun_awal');
            $table->year('tahun_akhir');
            $table->json('arah_strategis')->nullable();
            $table->json('indikator')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rip_fases');
        Schema::table('rips', function (Blueprint $table) {
            $table->dropColumn('is_aktif');
        });
    }
};
