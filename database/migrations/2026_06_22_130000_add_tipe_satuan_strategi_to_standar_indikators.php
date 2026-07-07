<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('standar_indikators', function (Blueprint $table) {
            // Jenis satuan pengukuran (untuk membedakan dari "satuan pencapaian"/satuan deskriptif).
            $table->enum('tipe_satuan', ['dokumen', 'persentase', 'angka', 'huruf'])
                ->nullable()->after('satuan');
            // Strategi pelaksanaan (kolom Strategi Pelaksanaan pada tabel standar PDF).
            $table->text('strategi')->nullable()->after('target_teks');
        });

        // Selaraskan data lama: indikator dokumen → tipe_satuan 'dokumen'; kuantitatif → 'persentase' bila satuan %, else 'angka'.
        \DB::table('standar_indikators')->where('jenis_capaian', 'dokumen')->update(['tipe_satuan' => 'dokumen']);
        \DB::table('standar_indikators')->where('jenis_capaian', 'kuantitatif')->where('satuan', 'like', '%\%%')->update(['tipe_satuan' => 'persentase']);
        \DB::table('standar_indikators')->where('jenis_capaian', 'kuantitatif')->whereNull('tipe_satuan')->update(['tipe_satuan' => 'angka']);
    }

    public function down(): void
    {
        Schema::table('standar_indikators', function (Blueprint $table) {
            $table->dropColumn(['tipe_satuan', 'strategi']);
        });
    }
};
