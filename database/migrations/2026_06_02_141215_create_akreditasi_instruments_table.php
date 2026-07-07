<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('akreditasi_instruments', function (Blueprint $table) {
            $table->id();
            $table->string('nama'); // BAN-PT IAPT 4.0, BAN-PT IAPS 5.0, LAMEMBa, LAMDIK, LAM Teknik
            $table->string('kode')->unique(); // banpt_iapt, banpt_iaps, lamemba, lamdik, lamteknik
            $table->enum('level', ['institusi', 'program_studi']);
            $table->string('lembaga'); // BAN-PT, LAMEMBa, LAMDIK, LAM Teknik
            $table->decimal('skor_maksimal', 8, 2)->default(400);
            $table->json('grade_thresholds'); // {"unggul_5thn":361,"unggul_3thn":321,"baik_sekali":301,"baik":200}
            $table->text('deskripsi')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('akreditasi_instruments');
    }
};
