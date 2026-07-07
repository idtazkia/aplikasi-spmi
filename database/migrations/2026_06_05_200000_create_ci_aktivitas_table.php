<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ci_aktivitas', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->enum('sumber', ['rtm', 'ami', 'monev', 'survei', 'tracer', 'benchmarking', 'inisiatif_internal'])->index();
            $table->string('sumber_referensi')->nullable(); // ID/kode dokumen sumber
            $table->enum('kategori_peningkatan', [
                'kurikulum', 'sdm', 'sarpras', 'penelitian', 'pkm',
                'tata_kelola', 'mahasiswa', 'kerjasama', 'lainnya'
            ])->default('lainnya');
            $table->text('deskripsi');
            $table->text('baseline')->nullable(); // kondisi awal
            $table->text('target_peningkatan'); // target perbaikan
            $table->text('strategi')->nullable();
            $table->foreignId('pic_unit_id')->nullable()->constrained('unit_kerjas')->nullOnDelete();
            $table->foreignId('pic_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('target_selesai')->nullable();
            $table->enum('status', ['rencana', 'in_progress', 'selesai', 'ditunda', 'dibatalkan'])->default('rencana');
            $table->text('hasil_capaian')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->json('dampak_terukur')->nullable(); // [{indikator, sebelum, sesudah, satuan}]
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['sumber', 'status']);
            $table->index('kategori_peningkatan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ci_aktivitas');
    }
};
