<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rtm_keputusans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rtm_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('nomor')->default(1);
            $table->string('topik');
            $table->text('keputusan');
            $table->text('latar_belakang')->nullable();
            $table->foreignId('pic_unit_id')->nullable()->constrained('unit_kerjas')->nullOnDelete();
            $table->foreignId('pic_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('target_selesai')->nullable();
            $table->enum('status_tindak_lanjut', ['open', 'in_progress', 'closed', 'overdue'])->default('open');
            $table->text('hasil_realisasi')->nullable();
            $table->date('tanggal_realisasi')->nullable();
            $table->foreignId('bukti_document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->timestamps();

            $table->index(['rtm_id', 'status_tindak_lanjut']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rtm_keputusans');
    }
};
