<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Dukungan instrumen kualitatif gaya LAMEMBA (biner "melampaui SN-Dikti" + syarat perlu),
 * bukan matriks skor 1–4 berbobot. Menambah:
 *  - metode_skor 'kualitatif' pada instrument_indicators,
 *  - kolom dimensi (pengelompok resmi: Misi/Visi/…) & syarat_perlu (indikator wajib Unggul),
 *  - metode_penilaian pada akreditasi_instruments untuk memicu mesin prediksi berbeda.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1) Perluas enum metode_skor → tambah 'kualitatif' (biner melampaui/tidak).
        DB::statement("ALTER TABLE instrument_indicators MODIFY metode_skor ENUM('auto_sasaran','auto_tracer','auto_lkps','rubrik','kualitatif') NOT NULL DEFAULT 'rubrik'");

        Schema::table('instrument_indicators', function (Blueprint $table) {
            // Dimensi resmi tempat poin ini bernaung (mis. "Misi", "Visi", "Tata Kelola").
            $table->string('dimensi')->nullable()->after('kategori');
            // Indikator "syarat perlu" — wajib melampaui SN-Dikti agar bisa Unggul (gerbang).
            $table->boolean('syarat_perlu')->default(false)->after('dimensi');
            // Arsip: indikator lama non-resmi disembunyikan tanpa dihapus (jaga capaian/mapping).
            $table->boolean('is_arsip')->default(false)->after('syarat_perlu');
        });

        // 2) Mesin penilaian instrumen: 'weighted' (jumlah berbobot skor 1–4, default lama)
        //    atau 'lam_biner' (cacah poin melampaui + gerbang syarat perlu, gaya LAMEMBA).
        Schema::table('akreditasi_instruments', function (Blueprint $table) {
            $table->enum('metode_penilaian', ['weighted', 'lam_biner'])->default('weighted')->after('grade_thresholds');
        });
    }

    public function down(): void
    {
        Schema::table('instrument_indicators', function (Blueprint $table) {
            $table->dropColumn(['dimensi', 'syarat_perlu', 'is_arsip']);
        });
        Schema::table('akreditasi_instruments', function (Blueprint $table) {
            $table->dropColumn('metode_penilaian');
        });
        // Kembalikan enum metode_skor (indikator 'kualitatif' jadi 'rubrik' agar aman).
        DB::statement("UPDATE instrument_indicators SET metode_skor='rubrik' WHERE metode_skor='kualitatif'");
        DB::statement("ALTER TABLE instrument_indicators MODIFY metode_skor ENUM('auto_sasaran','auto_tracer','auto_lkps','rubrik') NOT NULL DEFAULT 'rubrik'");
    }
};
