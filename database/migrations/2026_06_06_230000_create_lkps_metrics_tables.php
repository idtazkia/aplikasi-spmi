<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Definisi metrik LKPS (selaras terminologi PDDikti)
        Schema::create('lkps_metrics', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();          // mis. JML_DOSEN_TETAP
            $table->string('nama');
            $table->string('satuan')->nullable();        // orang, judul, rupiah, dll
            $table->string('kategori')->index();         // dosen|mahasiswa|penelitian|pkm|keuangan|lulusan|kerjasama
            $table->string('sumber')->default('pddikti'); // pddikti|sister|manual
            $table->string('referensi_pddikti')->nullable(); // nama tabel/field sumber di PDDikti
            $table->text('deskripsi')->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Nilai metrik per prodi/unit per tahun akademik
        Schema::create('lkps_metric_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lkps_metric_id')->constrained('lkps_metrics')->cascadeOnDelete();
            $table->foreignId('program_studi_id')->nullable()->constrained('program_studis')->cascadeOnDelete();
            $table->foreignId('unit_kerja_id')->nullable()->constrained('unit_kerjas')->cascadeOnDelete();
            $table->foreignId('tahun_akademik_id')->constrained('tahun_akademiks')->cascadeOnDelete();
            $table->decimal('nilai', 18, 4)->default(0);
            $table->string('sumber_input')->default('manual'); // import_excel|api_pddikti|manual
            $table->timestamp('diimpor_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['lkps_metric_id', 'program_studi_id', 'unit_kerja_id', 'tahun_akademik_id'], 'lkps_val_unik');
            $table->index(['program_studi_id', 'tahun_akademik_id'], 'lkps_val_prodi_ta_idx');
        });

        // Rumus & ambang konversi metrik → skor (per indikator auto_lkps)
        Schema::table('instrument_indicators', function (Blueprint $table) {
            // formula: ekspresi memakai kode metrik, mis. "JML_MHS_AKTIF / JML_DOSEN_TETAP"
            //   (kolom 'formula' sudah ada — dipakai untuk ini)
            // lkps_ambang: {"arah":"naik|turun","bands":[{"batas":30,"skor":4}, ...]}
            $table->json('lkps_ambang')->nullable()->after('formula');
        });
    }

    public function down(): void
    {
        Schema::table('instrument_indicators', function (Blueprint $table) {
            $table->dropColumn('lkps_ambang');
        });
        Schema::dropIfExists('lkps_metric_values');
        Schema::dropIfExists('lkps_metrics');
    }
};
