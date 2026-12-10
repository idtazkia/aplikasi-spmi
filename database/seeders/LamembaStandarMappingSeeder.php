<?php

namespace Database\Seeders;

use App\Models\AkreditasiMapping;
use App\Models\InstrumentIndicator;
use App\Models\StandarMutu;
use Illuminate\Database\Seeder;

/**
 * Isi referensi Standar Mutu per poin LAMEMBA (58 indikator kualitatif + 1 auto_iku),
 * diambil dari crosswalk resmi kolom Q ("Kode Standar") sheet
 * `4-SM-{prodi}-LAMEMBA` di Standar_Mutu_FEBS_..._LAMEMBA_2026-2027_FINAL_v2.1.xlsx
 * (konsisten 100% di 6 sheet prodi — dicek sebelum dipakai, lihat memory
 * akreditasi-lamemba-standar-mapping-2026-12). Referensi SAJA — 57/58 poin tetap
 * dinilai manual (kualitatif) oleh auditor sesuai desain resmi LAMEMBA biner;
 * mapping tidak dikonsumsi AkreditasiScoreService, cuma ditampilkan di
 * /akreditasi/matriks sbg bantu auditor.
 *
 * L-1.01 juga dikembalikan dari metode_skor='auto_iku' (perubahan nyasar, tak ada
 * di LamembaResmiSeeder & tak ada achievement yg bergantung padanya) ke 'kualitatif'
 * konsisten dgn 57 poin lainnya — tak ada IKU Renstra yg representasikan "capaian
 * misi" scr tepat, memaksa mapping di sini akan sama mengada-ada dgn auto_lkps.
 */
class LamembaStandarMappingSeeder extends Seeder
{
    public function run(): void
    {
        InstrumentIndicator::where('kode', 'L-1.01')->update(['metode_skor' => 'kualitatif']);

        $map = json_decode(file_get_contents(__DIR__ . '/data/lamemba_standar_mapping.json'), true);
        $standarIds = StandarMutu::pluck('id', 'kode');

        $kriteriaIds = \App\Models\InstrumentCriteria::whereHas(
            'instrument', fn ($q) => $q->where('kode', 'lamemba')
        )->pluck('id');
        $indikators = InstrumentIndicator::whereIn('instrument_criteria_id', $kriteriaIds)
            ->whereIn('kode', array_keys($map))->get()->keyBy('kode');

        foreach ($map as $kode => $standarKodes) {
            $ind = $indikators->get($kode);
            if (!$ind) continue;

            AkreditasiMapping::where('instrument_indicator_id', $ind->id)
                ->where('mappable_type', StandarMutu::class)->delete();

            foreach ($standarKodes as $sk) {
                $sid = $standarIds->get($sk);
                if (!$sid) continue;
                AkreditasiMapping::create([
                    'mappable_type' => StandarMutu::class,
                    'mappable_id' => $sid,
                    'instrument_indicator_id' => $ind->id,
                    'catatan' => 'Referensi crosswalk resmi (file Standar Mutu FEBS LAMEMBA 2026/2027)',
                ]);
            }
        }
    }
}
