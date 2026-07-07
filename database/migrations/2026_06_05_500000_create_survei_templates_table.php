<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('survei_templates', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('slug')->unique(); // utk URL publik
            $table->enum('target_responden', ['mahasiswa', 'dosen', 'tendik', 'alumni', 'pengguna_lulusan', 'mitra'])->index();
            $table->foreignId('tahun_akademik_id')->constrained()->cascadeOnDelete();
            $table->text('deskripsi')->nullable();
            $table->text('pengantar')->nullable();
            $table->enum('status', ['draft', 'aktif', 'tutup'])->default('draft');
            $table->date('tanggal_buka')->nullable();
            $table->date('tanggal_tutup')->nullable();
            $table->boolean('allow_anonymous')->default(true);
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('survei_templates');
    }
};
