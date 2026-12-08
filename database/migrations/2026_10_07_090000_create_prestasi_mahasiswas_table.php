<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Prestasi akademik/non-akademik mahasiswa, disinkron dari SIAKAD
 * (GET /integrasi/prestasi) — sumber Tabel 7 DKPS. Berkas bukti diunduh
 * sekali lalu disimpan permanen sebagai Document di Pusat Arsip (lihat
 * kategori_type/kategori_id di tabel documents), bukan di-proxy live.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prestasi_mahasiswas', function (Blueprint $table) {
            $table->id();
            $table->string('siakad_id')->unique();
            $table->string('nim')->nullable();
            $table->string('nama')->nullable();
            $table->foreignId('program_studi_id')->nullable()->constrained('program_studis')->nullOnDelete();
            $table->string('prodi_kode')->nullable();
            $table->string('prodi_nama')->nullable();
            $table->string('kegiatan');
            $table->string('kategori')->nullable();   // "Akademik" | "Non-Akademik"
            $table->unsignedSmallInteger('tahun')->nullable();
            $table->string('tingkat')->nullable();     // "Lokal/Wilayah" | "Nasional" | "Internasional" | null
            $table->string('peringkat')->nullable();   // mis. "Juara 1"; null bila jenis tak bertingkat
            $table->string('penyelenggara')->nullable();
            $table->string('jenis')->nullable();        // AKAD|NONAKAD|PUBLIKASI|PENUGASAN|TAHFIDZ
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prestasi_mahasiswas');
    }
};
