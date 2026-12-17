<?php

namespace Database\Seeders;

use App\Models\StandarMutu;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Isi landasan/referensi hukum (kolom "Justifikasi") StandarPernyataan, diekstrak dari
 * kolom D (Justifikasi) + Q (Kode Standar) sheet utama "4-SM-..." pada kelima file
 * "Standar_Mutu_*_FINAL_v2.x.xlsx" (naskah penetapan TA 2026/2027, lihat memory
 * standar-mutu-ta2026-2027-masterfile). Dikumpulkan per Kode Standar (bukan per butir,
 * krn sheet sumber berbasis butir LAM sedang DB berbasis pernyataan ABCD) lalu digabung
 * ke SEMUA pernyataan di bawah standar tsb — merge idempoten by (jenis,rincian), aman
 * dijalankan ulang dan tidak menghapus landasan yang sudah ditambah manual oleh user.
 */
class StandarPernyataanLandasanSeeder extends Seeder
{
    public function run(): void
    {
        $map = json_decode(file_get_contents(__DIR__.'/data/standar_landasan_2026_2027.json'), true);

        DB::transaction(function () use ($map) {
            foreach ($map as $kode => $entries) {
                $standar = StandarMutu::where('kode', $kode)->first();
                if (! $standar) {
                    $this->command?->warn("Kode standar tidak ditemukan, dilewati: {$kode}");
                    continue;
                }

                foreach ($standar->pernyataans as $p) {
                    $merged = $p->landasan ?? [];
                    foreach ($entries as $e) {
                        $ada = collect($merged)->contains(
                            fn ($m) => ($m['jenis'] ?? null) === $e['jenis'] && ($m['rincian'] ?? null) === $e['rincian']
                        );
                        if (! $ada) {
                            $merged[] = $e;
                        }
                    }
                    if ($merged !== ($p->landasan ?? [])) {
                        $p->landasan = $merged;
                        $p->save();
                    }
                }
            }
        });
    }
}
