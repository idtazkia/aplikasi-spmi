<?php

namespace Database\Seeders;

use App\Models\InstrumentIndicator;
use Illuminate\Database\Seeder;

/**
 * Lengkapi matriks LAMSOSHUM (APS Ilmu Sosial & Humaniora) — mengaktifkan indikator
 * auto-skor LKPS yang sebelumnya tanpa formula/ambang. Pola ambang = LAMEMBA/LAMDIK (0–4).
 */
class LamsoshumMatrixSeeder extends Seeder
{
    public function run(): void
    {
        // kode => [formula, satuan, rentang_tahun, ambang]
        $map = [
            'LS-3.1' => ['JML_PENDAFTAR / JML_DITERIMA', 'rasio', 1,
                ['arah' => 'naik', 'bands' => [['skor' => 4, 'batas' => 5], ['skor' => 3, 'batas' => 3], ['skor' => 2, 'batas' => 2]]]],
            'LS-4.1' => ['JML_MHS_AKTIF / JML_DOSEN_TETAP', 'rasio', 1,
                ['arah' => 'turun', 'bands' => [['skor' => 4, 'batas' => 25], ['skor' => 3, 'batas' => 35], ['skor' => 2, 'batas' => 45]]]],
            'LS-4.2' => ['JML_DOSEN_S3 / JML_DOSEN_TETAP * 100', '%', 1,
                ['arah' => 'naik', 'bands' => [['skor' => 4, 'batas' => 50], ['skor' => 3, 'batas' => 30], ['skor' => 2, 'batas' => 15]]]],
            'LS-7.1' => ['JML_PENELITIAN', 'judul', 3,
                ['arah' => 'naik', 'bands' => [['skor' => 4, 'batas' => 30], ['skor' => 3, 'batas' => 20], ['skor' => 2, 'batas' => 10]]]],
            'LS-7.2' => ['JML_PUBLIKASI', 'judul', 3,
                ['arah' => 'naik', 'bands' => [['skor' => 4, 'batas' => 20], ['skor' => 3, 'batas' => 10], ['skor' => 2, 'batas' => 5]]]],
            'LS-8.1' => ['JML_PKM', 'kegiatan', 3,
                ['arah' => 'naik', 'bands' => [['skor' => 4, 'batas' => 20], ['skor' => 3, 'batas' => 12], ['skor' => 2, 'batas' => 6]]]],
        ];

        $n = 0;
        foreach ($map as $kode => [$formula, $satuan, $rentang, $ambang]) {
            $ind = InstrumentIndicator::where('kode', $kode)->first();
            if (!$ind) {
                $this->command?->warn("LAMSOSHUM: indikator {$kode} tidak ditemukan, dilewati.");
                continue;
            }
            $ind->update([
                'metode_skor'   => 'auto_lkps',
                'tipe_data'     => 'kuantitatif',
                'formula'       => $formula,
                'satuan'        => $satuan,
                'rentang_tahun' => $rentang,
                'offset_tahun'  => 0,
                'lkps_ambang'   => $ambang,
            ]);
            $n++;
        }

        $this->command?->info("LamsoshumMatrixSeeder: {$n} indikator LAMSOSHUM diaktifkan (auto LKPS + ambang).");
    }
}
