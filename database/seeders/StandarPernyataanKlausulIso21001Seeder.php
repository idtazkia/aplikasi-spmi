<?php

namespace Database\Seeders;

use App\Models\StandarMutu;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Isi klausul SNI ISO 21001:2018 (kolom AG) StandarPernyataan, diekstrak & dikelompokkan per
 * Kode Standar (kolom Q) dari kelima file Standar_Mutu_*_FINAL_v2.x.xlsx (naskah TA 2026/2027)
 * — pola sama dgn StandarPernyataanLandasanSeeder: digabung (merge idempoten) ke semua
 * pernyataan di bawah standar itu, aman dijalankan ulang.
 */
class StandarPernyataanKlausulIso21001Seeder extends Seeder
{
    public function run(): void
    {
        $map = json_decode(file_get_contents(__DIR__.'/data/standar_klausul_iso21001_map.json'), true);

        DB::transaction(function () use ($map) {
            foreach ($map as $kode => $klausuls) {
                $standar = StandarMutu::where('kode', $kode)->first();
                if (! $standar) {
                    $this->command?->warn("Kode standar tidak ditemukan, dilewati: {$kode}");
                    continue;
                }

                foreach ($standar->pernyataans as $p) {
                    $merged = $p->klausul_iso21001 ?? [];
                    foreach ($klausuls as $k) {
                        if (! in_array($k, $merged, true)) {
                            $merged[] = $k;
                        }
                    }
                    if ($merged !== ($p->klausul_iso21001 ?? [])) {
                        $p->klausul_iso21001 = $merged;
                        $p->save();
                    }
                }
            }
        });
    }
}
