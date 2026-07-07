<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ami_jadwals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ami_periode_id')->constrained('ami_periodes')->cascadeOnDelete();
            $table->foreignId('auditi_unit_id')->constrained('unit_kerjas')->cascadeOnDelete(); // unit yang diaudit
            $table->foreignId('lead_auditor_id')->nullable()->constrained('auditors')->nullOnDelete();
            $table->date('tanggal_pelaksanaan');
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->string('ruangan')->nullable();
            $table->json('scope_standar_ids')->nullable(); // [standar_mutu_id,...] scope spesifik jadwal ini
            $table->enum('status', ['terjadwal', 'berlangsung', 'selesai', 'ditunda', 'dibatalkan'])->default('terjadwal');
            $table->text('catatan')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['ami_periode_id', 'status']);
            $table->index('tanggal_pelaksanaan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ami_jadwals');
    }
};
