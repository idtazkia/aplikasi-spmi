<?php

namespace App\Console\Commands;

use App\Models\Iku;
use App\Models\InstrumentIndicator;
use App\Models\SasaranStrategis;
use Illuminate\Console\Command;

/**
 * Isi related_iku_ids (hint bukti, BUKAN sumber skor — lihat migrasi) untuk indikator
 * LAMEMBA yang di crosswalk standar mutu FEBS (kolom "Target Capaian") merujuk kode
 * IKU/IKT Renstra FEBS (format F/SS-x.y). Dicocokkan dari file Excel
 * Standar_Mutu_FEBS_..._LAMEMBA_2026-2027_FINAL_v2.1.xlsx sheet 4-SM-ASY-LAMEMBA
 * (strukturnya sama utk ke-6 prodi FEBS karena Renstra FEBS satu dokumen bersama).
 * 29 dari 58 indikator punya rujukan (lainnya murni naratif tanpa indikator kuantitatif
 * pendukung di Renstra FEBS).
 */
class LinkLamembaRenstraHints extends Command
{
    protected $signature = 'renstra:link-lamemba-hints';
    protected $description = 'Isi related_iku_ids (hint bukti) pada indikator LAMEMBA dari rujukan Renstra FEBS';

    /** kode InstrumentIndicator (L-x.yy) => daftar kode SS-x.y Renstra FEBS yang dirujuk */
    private const HINTS = [
        'L-1.05' => ['3.11'],
        'L-2.03' => ['9.1'],
        'L-2.05' => ['1.4', '6.1', '6.3'],
        'L-3.01' => ['1.1'],
        'L-3.02' => ['1.7'],
        'L-3.03' => ['1.1', '3.5'],
        'L-3.04' => ['1.8'],
        'L-3.05' => ['1.4'],
        'L-3.07' => ['7.2'],
        'L-3.09' => ['1.2', '1.6'],
        'L-4.01' => ['1.1'],
        'L-4.03' => ['3.13'],
        'L-4.05' => ['4.3', '8.4'],
        'L-4.06' => ['3.12'],
        'L-4.08' => ['8.5'],
        'L-4.09' => ['8.5'],
        'L-5.02' => ['9.2'],
        'L-5.03' => ['7.1'],
        'L-6.01' => ['2.1', '3.3', '3.14'],
        'L-6.02' => ['3.7', '5.2'],
        'L-6.03' => ['3.6', '3.8', '4.5'],
        'L-6.04' => ['3.4'],
        'L-6.05' => ['3.14'],
        'L-6.06' => ['3.14'],
        'L-6.07' => ['1.3', '1.9'],
        'L-7.02' => ['4.1', '4.4', '5.3'],
        'L-7.03' => ['5.1', '5.6', '8.7'],
        'L-7.06' => ['5.4'],
        'L-7.07' => ['5.5', '5.6', '8.7'],
    ];

    private const RENSTRA_FEBS_ID = 2;

    public function handle(): int
    {
        // SasaranStrategis.judul disimpan "SS-x <judul>" (lihat SyncRenstraFebsV11) — ambil nomor SS-nya.
        $sasarans = SasaranStrategis::where('renstra_id', self::RENSTRA_FEBS_ID)->get()
            ->mapWithKeys(function ($s) {
                preg_match('/^SS-(\d+)/', $s->judul, $m);
                return [(int) ($m[1] ?? 0) => $s->id];
            });

        $diisi = 0;
        $gagal = [];
        foreach (self::HINTS as $kode => $ssCodes) {
            $ind = InstrumentIndicator::where('kode', $kode)->first();
            if (! $ind) { $gagal[] = "{$kode} (indikator tak ditemukan)"; continue; }

            $ikuIds = [];
            foreach ($ssCodes as $ss) {
                [$sasaranNo, $ikuUrutan] = explode('.', $ss);
                $sasaranId = $sasarans[(int) $sasaranNo] ?? null;
                $iku = $sasaranId ? Iku::where('sasaran_strategis_id', $sasaranId)->where('urutan', (int) $ikuUrutan)->first() : null;
                if ($iku) $ikuIds[] = $iku->id;
                else $gagal[] = "{$kode} -> SS-{$ss} (tak ditemukan)";
            }

            if (! empty($ikuIds)) {
                $ind->update(['related_iku_ids' => $ikuIds]);
                $diisi++;
            }
        }

        $this->info("Indikator diisi related_iku_ids: {$diisi}");
        if ($gagal) {
            $this->warn('Tidak terselesaikan:');
            foreach ($gagal as $g) $this->line("  - {$g}");
        }

        return self::SUCCESS;
    }
}
