<?php

namespace Database\Seeders;

use App\Models\InstrumentIndicator;
use App\Models\SasaranMutu;
use App\Models\StandarMutu;
use Illuminate\Database\Seeder;

/**
 * Menyambungkan Sasaran Mutu (Renop) ke Standar Mutu (SN-Dikti) dan
 * Indikator Akreditasi, sehingga rantai PPEPP utuh dari hulu (Visi-Misi)
 * ke hilir (Akreditasi).
 *
 * Pemetaan memakai lookup KODE (bukan ID) agar tahan terhadap perubahan
 * urutan/re-seed. Pencocokan Sasaran Mutu dilakukan via kata kunci pada
 * judul, sehingga idempotent & aman dijalankan ulang.
 */
class SasaranMutuLinkSeeder extends Seeder
{
    /**
     * Peta: kata kunci judul Sasaran Mutu => [kode Standar Mutu, kode Indikator Akreditasi]
     */
    protected array $map = [
        // Kode standar mengikuti Permendiktisaintek 39/2025 (struktur Luaran/Proses/Masukan)
        'Audit Mutu Internal' => ['SND-DIK-P3', 'I2.3'],      // AMI → Standar Pengelolaan (proses pendidikan)
        'Sistem Informasi Terpadu' => ['SND-DIK-P3', 'I5.4'], // SI → Standar Pengelolaan
        'Smart Campus' => ['SND-DIK-M3', 'I2.5'],             // Smart campus → Standar Sarana & Prasarana (masukan)
        'Beasiswa Studi Lanjut S3' => ['SND-DIK-M2', 'I4.2'], // Dosen S3 → Standar Dosen & Tendik (masukan)
        'Publikasi Artikel Ilmiah' => ['SND-LIT-L', 'I7.2'],  // Publikasi → Standar Luaran Penelitian
    ];

    public function run(): void
    {
        // Pre-load lookup biar query minimal
        $standarByKode   = StandarMutu::pluck('id', 'kode');
        $indikatorByKode = InstrumentIndicator::pluck('id', 'kode');

        $linked = 0;
        $skipped = 0;

        foreach (SasaranMutu::all() as $sasaran) {
            $matchKey = null;
            foreach (array_keys($this->map) as $keyword) {
                if (str_contains($sasaran->judul ?? '', $keyword)) {
                    $matchKey = $keyword;
                    break;
                }
            }

            if (!$matchKey) {
                $this->command?->warn("  ⊘ Tidak ada pemetaan untuk: «{$sasaran->judul}»");
                $skipped++;
                continue;
            }

            [$kodeStandar, $kodeIndikator] = $this->map[$matchKey];

            $standarId   = $standarByKode[$kodeStandar] ?? null;
            $indikatorId = $indikatorByKode[$kodeIndikator] ?? null;

            $sasaran->update([
                'standar_mutu_id'         => $standarId,
                'instrument_indicator_id' => $indikatorId,
            ]);

            $stdLabel = $standarId ? $kodeStandar : '✗(kode tidak ada)';
            $indLabel = $indikatorId ? $kodeIndikator : '✗(kode tidak ada)';
            $this->command?->info("  ✓ SM#{$sasaran->id} → Standar {$stdLabel} + Akreditasi {$indLabel}");
            $linked++;
        }

        $this->command?->info("Selesai. Tersambung: {$linked}, dilewati: {$skipped}.");
    }
}
