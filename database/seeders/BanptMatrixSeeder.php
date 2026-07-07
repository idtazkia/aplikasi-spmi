<?php

namespace Database\Seeders;

use App\Models\InstrumentIndicator;
use Illuminate\Database\Seeder;

/**
 * Lengkapi indikator auto-skor BAN-PT IAPS 5.0 (Program Studi) yang dapat ditarik dari LKPS.
 * BAN-PT 5.0 sebagian besar kualitatif (budaya mutu, akuntabilitas, diferensiasi) → hanya
 * sebagian indikator kuantitatif. BP-2.2/2.3, C2.LKT/SRD sudah aktif; di sini menambah
 * produktivitas penelitian & publikasi.
 */
class BanptMatrixSeeder extends Seeder
{
    public function run(): void
    {
        $map = [
            // C2 Relevansi — produktivitas riset (penelitian + publikasi), luaran 3 tahun
            'BP-2.5' => ['JML_PENELITIAN + JML_PUBLIKASI', 'judul', 3,
                ['arah' => 'naik', 'bands' => [['skor' => 4, 'batas' => 30], ['skor' => 3, 'batas' => 20], ['skor' => 2, 'batas' => 10]]]],
        ];

        $n = 0;
        foreach ($map as $kode => [$formula, $satuan, $rentang, $ambang]) {
            $ind = InstrumentIndicator::where('kode', $kode)->first();
            if (!$ind) {
                $this->command?->warn("BAN-PT: indikator {$kode} tidak ditemukan, dilewati.");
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

        $this->command?->info("BanptMatrixSeeder: {$n} indikator BAN-PT IAPS 5.0 diaktifkan (auto LKPS + ambang).");
    }
}
