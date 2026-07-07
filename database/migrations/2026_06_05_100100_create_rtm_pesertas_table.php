<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rtm_pesertas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rtm_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nama'); // jika user_id null (peserta eksternal)
            $table->string('jabatan')->nullable();
            $table->foreignId('unit_kerja_id')->nullable()->constrained('unit_kerjas')->nullOnDelete();
            $table->enum('status_kehadiran', ['hadir', 'tidak_hadir', 'izin'])->default('hadir');
            $table->string('tanda_tangan_path')->nullable();
            $table->timestamps();

            $table->index('rtm_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rtm_pesertas');
    }
};
