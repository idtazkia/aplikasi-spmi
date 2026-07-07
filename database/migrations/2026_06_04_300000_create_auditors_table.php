<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auditors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('nip')->nullable();
            $table->enum('status', ['lead', 'member', 'trainee'])->default('member');
            $table->string('kualifikasi')->nullable(); // S1/S2/S3
            $table->date('tanggal_sertifikasi')->nullable();
            $table->date('masa_berlaku_sertifikat')->nullable();
            $table->json('bidang_kompetensi')->nullable(); // [{kelompok, deskripsi}]
            $table->text('catatan')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'aktif']);
            $table->unique('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auditors');
    }
};
