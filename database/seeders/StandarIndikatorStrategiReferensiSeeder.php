<?php

namespace Database\Seeders;

use App\Models\StandarIndikator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Isi Strategi Pelaksanaan & Referensi utk SEBAGIAN KECIL StandarIndikator
 * (per-indikator, bukan per-standar) — hanya 9 indikator yang punya kandidat
 * padanan cukup meyakinkan hasil pencocokan teks manual-direview antara nama
 * Indikator aplikasi (basis Permendiktisaintek 39/2025) dan baris butir
 * instrumen LAM (kolom E/I/P/D naskah Standar Mutu TA 2026/2027).
 *
 * 189 indikator lain SENGAJA tidak diisi krn tidak ada padanan yang bisa
 * dipertanggungjawabkan (granularitas & sumber klasifikasi berbeda total) —
 * lihat diskusi sesi 2026-12-22. Idempoten: hanya set bila field masih kosong.
 */
class StandarIndikatorStrategiReferensiSeeder extends Seeder
{
    public function run(): void
    {
        $map = json_decode(file_get_contents(__DIR__.'/data/standar_indikator_strategi_referensi_2026_2027.json'), true);

        DB::transaction(function () use ($map) {
            foreach ($map as $kode => $data) {
                $indikator = StandarIndikator::where('kode', $kode)->first();
                if (! $indikator) {
                    $this->command?->warn("Kode indikator tidak ditemukan, dilewati: {$kode}");
                    continue;
                }

                if (empty($indikator->strategi)) {
                    $indikator->strategi = $data['strategi'];
                }
                if (empty($indikator->referensi)) {
                    $indikator->referensi = $data['referensi'];
                }
                if ($indikator->isDirty()) {
                    $indikator->save();
                }
            }
        });
    }
}
