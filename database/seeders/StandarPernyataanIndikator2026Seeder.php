<?php

namespace Database\Seeders;

use App\Models\StandarIndikator;
use App\Models\StandarMutu;
use App\Models\StandarPernyataan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Konsolidasi Pernyataan ABCD + Indikator edisi TA 2026/2027, disarikan dari 781 baris
 * butir 5 instrumen akreditasi (UIT/TIP/KPI/HES/FEBS) yang digabung (dedup antar
 * instrumen/prodi) jadi 352 pasangan Pernyataan+Indikator unik per 22 Standar Mutu.
 *
 * Edisi LAMA (tahun=2025, hand-authored Juni 2026) TIDAK disentuh/dihapus — tetap
 * dipakai oleh Monev/AMI periode yang sudah berjalan. Edisi ini ditandai tahun=2026
 * dan baru dipakai oleh Monev/AMI periode TA 2026/2027 ke atas (lihat filter edisi
 * di Monev\Pelaksanaan\Form dan Ami\Pelaksanaan\Show).
 *
 * Idempoten: dicek per kode_baru, skip kalau sudah ada (aman dijalankan ulang).
 */
class StandarPernyataanIndikator2026Seeder extends Seeder
{
    public function run(): void
    {
        $map = json_decode(file_get_contents(__DIR__.'/data/standar_pernyataan_indikator_2026.json'), true);

        DB::transaction(function () use ($map) {
            foreach ($map as $kode => $entries) {
                $standar = StandarMutu::where('kode', $kode)->first();
                if (! $standar) {
                    $this->command?->warn("Standar {$kode} tidak ditemukan, dilewati.");
                    continue;
                }

                foreach ($entries as $i => $e) {
                    if (StandarIndikator::where('kode', $e['kode_baru'])->exists()) {
                        continue;
                    }

                    $pernyataan = StandarPernyataan::create([
                        'standar_mutu_id'   => $standar->id,
                        'tahun'             => 2026,
                        'urutan'            => $i + 1,
                        'klasifikasi'       => $e['klasifikasi'],
                        'audience'          => $e['audience'],
                        'behavior'          => $e['behavior'],
                        'competence'        => $e['competence'],
                        'degree'            => $e['degree'],
                        'landasan'          => $e['referensi'],
                        'klausul_iso21001'  => $e['klausul_iso21001'],
                    ]);

                    StandarIndikator::create([
                        'standar_mutu_id'      => $standar->id,
                        'standar_pernyataan_id' => $pernyataan->id,
                        'tahun'                => 2026,
                        'kode'                 => $e['kode_baru'],
                        'nama'                 => $e['nama'],
                        'klasifikasi'          => $e['klasifikasi'],
                        'jenis_capaian'        => 'dokumen',
                        'target_teks'          => $e['target_teks'],
                        'strategi'             => $e['strategi'],
                        'referensi'            => $e['referensi'],
                        'urutan'               => $i + 1,
                        'frekuensi'            => 'tahunan',
                    ]);
                }
            }
        });
    }
}
