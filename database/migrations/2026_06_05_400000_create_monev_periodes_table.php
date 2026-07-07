<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monev_periodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_akademik_id')->constrained()->cascadeOnDelete();
            $table->enum('frekuensi', ['bulanan', 'triwulan', 'semester', 'tahunan'])->index();
            $table->unsignedSmallInteger('periode_ke'); // 1..12, 1..4, 1..2, 1
            $table->string('nama'); // cth: Monev Triwulan 1 Tahun 2025/2026
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->date('deadline_pengisian')->nullable();
            $table->enum('status', ['rencana', 'aktif', 'tutup', 'finalisasi'])->default('rencana');
            $table->json('scope_unit_ids')->nullable(); // unit kerja yg wajib isi (null = semua)
            $table->text('catatan')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tahun_akademik_id', 'frekuensi', 'periode_ke']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monev_periodes');
    }
};
