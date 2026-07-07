<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('standar_indikators', function (Blueprint $table) {
            // Jenis capaian indikator: 'kuantitatif' (target angka) atau 'dokumen' (ketersediaan/kelengkapan dokumen).
            $table->enum('jenis_capaian', ['kuantitatif', 'dokumen'])->default('kuantitatif')->after('satuan');
            // Target berupa teks (untuk jenis 'dokumen', mis. "Tersedia dokumen kurikulum").
            $table->text('target_teks')->nullable()->after('jenis_capaian');
        });

        // Indikator MONEV juga dapat berupa dokumen — target/capaian numerik boleh kosong.
        Schema::table('monev_pelaksanaans', function (Blueprint $table) {
            if (! Schema::hasColumn('monev_pelaksanaans', 'jenis_capaian')) {
                $table->enum('jenis_capaian', ['kuantitatif', 'dokumen'])->default('kuantitatif')->after('standar_indikator_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('standar_indikators', function (Blueprint $table) {
            $table->dropColumn(['jenis_capaian', 'target_teks']);
        });
        Schema::table('monev_pelaksanaans', function (Blueprint $table) {
            if (Schema::hasColumn('monev_pelaksanaans', 'jenis_capaian')) {
                $table->dropColumn('jenis_capaian');
            }
        });
    }
};
