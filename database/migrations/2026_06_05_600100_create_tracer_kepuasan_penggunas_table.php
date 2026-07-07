<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tracer_kepuasan_penggunas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tracer_alumni_id')->nullable()->constrained('tracer_alumnis')->nullOnDelete();
            $table->string('nama_perusahaan');
            $table->string('nama_atasan_penilai')->nullable();
            $table->string('jabatan_penilai')->nullable();
            $table->string('email_penilai')->nullable();
            // 7 dimensi sesuai SN-Dikti
            $table->decimal('nilai_etika', 4, 2)->nullable();
            $table->decimal('nilai_keahlian_bidang', 4, 2)->nullable();
            $table->decimal('nilai_bahasa_asing', 4, 2)->nullable();
            $table->decimal('nilai_penggunaan_teknologi', 4, 2)->nullable();
            $table->decimal('nilai_komunikasi', 4, 2)->nullable();
            $table->decimal('nilai_kerjasama_tim', 4, 2)->nullable();
            $table->decimal('nilai_pengembangan_diri', 4, 2)->nullable();
            $table->text('catatan_penilai')->nullable();
            $table->text('saran_pengembangan')->nullable();
            $table->date('tanggal_pengisian');
            $table->timestamps();
            $table->softDeletes();

            $table->index('tracer_alumni_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tracer_kepuasan_penggunas');
    }
};
