<?php

namespace Database\Seeders;

use App\Models\AkreditasiInstrument;
use App\Models\AkreditasiMapping;
use App\Models\InstrumentCriteria;
use App\Models\InstrumentIndicator;
use App\Models\SasaranMutu;
use App\Models\StandarMutu;
use Illuminate\Database\Seeder;

/**
 * Menyelaraskan instrumen LAMEMBA secara end-to-end:
 *  1. Tetapkan metode_skor tiap indikator (auto dari PPEPP vs rubrik penilaian)
 *  2. Isi deskriptor rubrik 1–4 untuk indikator kualitatif
 *  3. Tautkan Standar Mutu (SN-Dikti) & Sasaran Mutu ke indikator LAMEMBA (pivot fleksibel)
 *
 * Idempotent: aman dijalankan ulang (updateOrCreate + firstOrCreate).
 */
class LamembaAlignmentSeeder extends Seeder
{
    /** Indikator yang skornya ditarik otomatis dari capaian Sasaran Mutu */
    protected array $autoSasaran = ['I2.3', 'I2.5', 'I4.2', 'I5.4', 'I7.2'];

    /** Indikator yang skornya ditarik otomatis dari Tracer Study */
    protected array $autoTracer = ['I6.4']; // Rata-rata IPK Lulusan

    /** Indikator kuantitatif lain yang idealnya dari LKPS (data jumlah/rasio) */
    protected array $autoLkps = ['I3.1', 'I3.2', 'I4.1', 'I5.1', 'I7.1', 'I7.3'];

    /**
     * Mapping Standar Mutu (kode SN-Dikti) → indikator LAMEMBA (kode).
     */
    protected array $standarMap = [
        'SN-PEND-05' => ['I4.1', 'I4.2', 'I4.3', 'I4.4'], // Dosen & Tendik
        'SN-PEND-06' => ['I5.2', 'I5.3', 'I5.4'],         // Sarana Prasarana
        'SN-PEND-07' => ['I2.1', 'I2.3'],                 // Pengelolaan → Tata Pamong & SPMI
        'SN-PEND-01' => ['I6.4', 'I6.5'],                 // Kompetensi Lulusan
        'SN-PEND-03' => ['I6.1', 'I6.2', 'I6.3'],         // Proses Pembelajaran
        'SN-LIT-01'  => ['I7.1', 'I7.2'],                 // Hasil Penelitian
        'SN-PKM-01'  => ['I7.3'],                         // Hasil PkM
    ];

    /**
     * Mapping Sasaran Mutu (kata kunci judul) → indikator LAMEMBA (kode).
     */
    protected array $sasaranMap = [
        'Audit Mutu Internal'      => ['I2.3'],
        'Sistem Informasi Terpadu' => ['I5.4'],
        'Smart Campus'             => ['I2.5', 'I5.4'],
        'Beasiswa Studi Lanjut S3' => ['I4.2'],
        'Publikasi Artikel Ilmiah' => ['I7.2'],
    ];

    public function run(): void
    {
        $lamemba = AkreditasiInstrument::where('lembaga', 'LAMEMBa')->first();
        if (!$lamemba) {
            $this->command?->error('Instrumen LAMEMBa tidak ditemukan.');
            return;
        }

        $kriteriaIds = InstrumentCriteria::where('akreditasi_instrument_id', $lamemba->id)->pluck('id');
        $indikators  = InstrumentIndicator::whereIn('instrument_criteria_id', $kriteriaIds)->get()->keyBy('kode');

        // 1 & 2: set metode_skor + rubrik deskriptor
        $this->command?->info('— Menetapkan metode skor tiap indikator —');
        foreach ($indikators as $kode => $ind) {
            $metode = match (true) {
                in_array($kode, $this->autoSasaran) => 'auto_sasaran',
                in_array($kode, $this->autoTracer)  => 'auto_tracer',
                in_array($kode, $this->autoLkps)    => 'auto_lkps',
                default                              => 'rubrik',
            };

            $update = ['metode_skor' => $metode];
            if ($metode === 'rubrik') {
                $update['rubrik_deskriptor'] = $this->defaultRubrik($ind);
            }
            $ind->update($update);
        }

        $rekap = $indikators->groupBy('metode_skor')->map->count();
        foreach ($rekap as $m => $n) {
            $this->command?->info("  · {$m}: {$n} indikator");
        }

        // 3a: mapping Standar Mutu → indikator
        $this->command?->info('— Menautkan Standar Mutu → indikator LAMEMBA —');
        $linkStandar = 0;
        foreach ($this->standarMap as $kodeStandar => $kodeIndikators) {
            $standar = StandarMutu::where('kode', $kodeStandar)->first();
            if (!$standar) continue;
            foreach ($kodeIndikators as $ki) {
                if (!isset($indikators[$ki])) continue;
                AkreditasiMapping::firstOrCreate(
                    [
                        'mappable_type'           => StandarMutu::class,
                        'mappable_id'             => $standar->id,
                        'instrument_indicator_id' => $indikators[$ki]->id,
                    ],
                    ['bobot_kontribusi' => 100, 'created_by' => 1]
                );
                $linkStandar++;
            }
        }
        $this->command?->info("  · {$linkStandar} tautan Standar Mutu");

        // 3b: mapping Sasaran Mutu → indikator
        $this->command?->info('— Menautkan Sasaran Mutu → indikator LAMEMBA —');
        $linkSasaran = 0;
        foreach (SasaranMutu::all() as $sasaran) {
            foreach ($this->sasaranMap as $keyword => $kodeIndikators) {
                if (!str_contains($sasaran->judul ?? '', $keyword)) continue;
                foreach ($kodeIndikators as $ki) {
                    if (!isset($indikators[$ki])) continue;
                    AkreditasiMapping::firstOrCreate(
                        [
                            'mappable_type'           => SasaranMutu::class,
                            'mappable_id'             => $sasaran->id,
                            'instrument_indicator_id' => $indikators[$ki]->id,
                        ],
                        ['bobot_kontribusi' => 100, 'created_by' => 1]
                    );
                    $linkSasaran++;
                }
            }
        }
        $this->command?->info("  · {$linkSasaran} tautan Sasaran Mutu");

        $this->command?->info('Selesai. Alignment LAMEMBA siap.');
    }

    /**
     * Deskriptor rubrik default 1–4 (generik, bisa diedit via UI nanti).
     */
    protected function defaultRubrik(InstrumentIndicator $ind): array
    {
        $nama = $ind->nama;
        return [
            '1' => "Belum/tidak ada bukti pemenuhan untuk: {$nama}.",
            '2' => "Pemenuhan minimal/parsial, belum konsisten untuk: {$nama}.",
            '3' => "Terpenuhi baik & terdokumentasi untuk: {$nama}.",
            '4' => "Terpenuhi sangat baik, melampaui standar & ada bukti peningkatan berkelanjutan untuk: {$nama}.",
        ];
    }
}
