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
        Schema::create('accreditation_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('akreditasi_instrument_id')->constrained()->cascadeOnDelete();
            $table->foreignId('program_studi_id')->nullable()->constrained('program_studis')->nullOnDelete();
            $table->foreignId('unit_kerja_id')->nullable()->constrained('unit_kerjas')->nullOnDelete();
            $table->foreignId('tahun_akademik_id')->constrained();
            $table->decimal('total_skor', 8, 2)->default(0);
            $table->decimal('skor_maks', 8, 2)->default(400);
            $table->decimal('persentase', 5, 2)->default(0);
            $table->string('prediksi_peringkat')->nullable(); // Unggul, Baik Sekali, Baik, Terakreditasi
            $table->json('skor_per_kriteria')->nullable(); // {"C1":{"skor":XX,"maks":XX}, ...}
            $table->json('gap_analysis')->nullable(); // {"untuk_naik_ke_unggul":XX, ...}
            $table->timestamp('dihitung_pada')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('accreditation_scores');
    }
};
