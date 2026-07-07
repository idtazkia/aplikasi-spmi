<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ami_car_rtls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ami_temuan_id')->constrained('ami_temuans')->cascadeOnDelete();
            $table->text('rencana_tindak_lanjut');
            $table->foreignId('pic_user_id')->constrained('users');
            $table->date('target_selesai');
            $table->enum('status', ['open', 'in_progress', 'closed', 'overdue'])->default('open');
            $table->date('tanggal_realisasi')->nullable();
            $table->text('hasil_realisasi')->nullable();
            $table->foreignId('bukti_penyelesaian_document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->foreignId('verifikasi_auditor_id')->nullable()->constrained('auditors')->nullOnDelete();
            $table->enum('verifikasi_status', ['belum_diverifikasi', 'diterima', 'ditolak'])->default('belum_diverifikasi');
            $table->text('catatan_verifikasi')->nullable();
            $table->timestamp('verifikasi_at')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('verifikasi_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ami_car_rtls');
    }
};
