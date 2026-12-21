<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Katalog contoh bukti dokumen pemenuhan indikator (kode BK01, BK02, dst) — master referensi
 * bersama lintas standar, sumber: sheet "Katalog Bukti Dokumen" naskah final TA 2026/2027.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bukti_dokumen_katalogs', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique(); // BK01, BK02, dst
            $table->string('kelompok')->nullable();
            $table->string('nama');
            $table->text('contoh_nama_file')->nullable();
            $table->string('bentuk')->nullable();
            $table->string('status_iso75')->nullable(); // DIPELIHARA / DISIMPAN / campuran
            $table->string('pic_kode')->nullable(); // kode unit penerbit/PIC bukti
            $table->string('pengesah')->nullable();
            $table->string('lokasi_simpan')->nullable();
            $table->string('frekuensi')->nullable();
            $table->string('rujukan_iso21001')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bukti_dokumen_katalogs');
    }
};
