<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('standar_revisi_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('standar_mutu_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pemohon_id')->constrained('users');
            $table->string('judul'); // ringkasan usulan
            $table->text('alasan_revisi'); // mengapa direvisi
            $table->json('usulan_perubahan'); // [{field, nilai_lama, nilai_baru, alasan}]
            $table->json('sumber_referensi')->nullable(); // [{tipe: ami/rtm/ci/external, id, deskripsi}]
            $table->enum('status', ['diajukan', 'review', 'revisi_lagi', 'approved', 'rejected', 'diterapkan'])->default('diajukan');
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('catatan_reviewer')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('approver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('catatan_approver')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('diterapkan_at')->nullable();
            $table->foreignId('snapshot_versi_id')->nullable(); // ke standar_versi_histories
            $table->timestamps();
            $table->softDeletes();

            $table->index(['standar_mutu_id', 'status']);
            $table->index('pemohon_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('standar_revisi_requests');
    }
};
