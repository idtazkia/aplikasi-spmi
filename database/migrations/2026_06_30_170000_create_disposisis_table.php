<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Disposisi: pimpinan unit menugaskan pekerjaan (isi MONEV, RTL, dokumen, realisasi sasaran mutu)
 * kepada staf di bawahnya. Memberi hak terbatas + jejak audit.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('disposisis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pemberi_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('penerima_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('unit_kerja_id')->nullable()->constrained('unit_kerjas')->nullOnDelete();
            $table->string('jenis');                       // monev | ami_rtl | dokumen | sasaran_mutu
            $table->string('judul');
            $table->text('instruksi')->nullable();
            $table->date('tenggat')->nullable();
            $table->string('status')->default('ditugaskan'); // ditugaskan | dikerjakan | selesai | dibatalkan
            $table->text('catatan_penerima')->nullable();
            $table->timestamp('selesai_at')->nullable();
            $table->timestamps();

            $table->index(['penerima_user_id', 'status']);
            $table->index(['pemberi_user_id']);
            $table->index(['jenis', 'unit_kerja_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disposisis');
    }
};
