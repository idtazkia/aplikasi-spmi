<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tracer_alumnis', function (Blueprint $table) {
            $table->id();
            $table->string('nim')->nullable();
            $table->string('nama_lengkap');
            $table->string('email')->nullable();
            $table->string('no_hp')->nullable();
            $table->foreignId('program_studi_id')->constrained('program_studis')->cascadeOnDelete();
            $table->unsignedSmallInteger('tahun_lulus');
            $table->date('tanggal_lulus')->nullable();
            $table->decimal('ipk', 4, 2)->nullable();
            $table->unsignedSmallInteger('masa_tunggu_bulan')->nullable(); // bulan sampai dapat kerja
            $table->enum('status_pekerjaan', ['bekerja', 'wirausaha', 'melanjutkan_studi', 'belum_bekerja', 'lainnya'])->nullable();
            $table->string('nama_perusahaan')->nullable();
            $table->string('posisi_jabatan')->nullable();
            $table->enum('jenis_perusahaan', ['swasta', 'bumn', 'pemerintahan', 'pendidikan', 'wirausaha', 'lembaga_internasional', 'lainnya'])->nullable();
            $table->enum('kesesuaian_bidang', ['sangat_sesuai', 'sesuai', 'kurang_sesuai', 'tidak_sesuai'])->nullable();
            $table->enum('gaji_range', ['<3jt', '3-5jt', '5-7jt', '7-10jt', '10-15jt', '15-25jt', '>25jt'])->nullable();
            $table->string('kota_kerja')->nullable();
            $table->string('provinsi_kerja')->nullable();
            $table->string('negara_kerja')->default('Indonesia');
            $table->text('catatan_alumni')->nullable();
            $table->json('skill_yang_dibutuhkan')->nullable();
            $table->date('tanggal_pengisian');
            $table->boolean('terverifikasi')->default(false);
            $table->foreignId('verifikator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['program_studi_id', 'tahun_lulus']);
            $table->index('status_pekerjaan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tracer_alumnis');
    }
};
