<?php

namespace Database\Seeders;

use App\Models\StandarMutu;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Impor Strategi Pelaksanaan (kolom P, naskah Standar Mutu TA 2026/2027) ke
 * StandarMutu::strategi_pencapaian — digabung per Kode Standar (bukan per
 * indikator, krn baris butir LAM di Excel tak bisa dipetakan aman 1:1 ke
 * Indikator aplikasi). Merge aditif: butir yang sudah ada (mis. isian manual
 * sebelumnya) dipertahankan, cuma butir baru yang ditambahkan & dinomori ulang.
 */
class StandarStrategiPencapaianSeeder extends Seeder
{
    public function run(): void
    {
        $map = json_decode(file_get_contents(__DIR__.'/data/standar_strategi_pencapaian_2026_2027.json'), true);

        DB::transaction(function () use ($map) {
            foreach ($map as $kode => $items) {
                $standar = StandarMutu::where('kode', $kode)->first();
                if (! $standar) {
                    $this->command?->warn("Kode standar tidak ditemukan, dilewati: {$kode}");
                    continue;
                }

                $existing = $this->parseNumberedItems($standar->strategi_pencapaian);
                $existingLower = array_map(fn ($t) => mb_strtolower(trim($t)), $existing);

                $merged = $existing;
                foreach ($items as $item) {
                    if (! in_array(mb_strtolower(trim($item)), $existingLower, true)) {
                        $merged[] = $item;
                        $existingLower[] = mb_strtolower(trim($item));
                    }
                }

                $new = $this->formatNumbered($merged);
                if ($new !== ($standar->strategi_pencapaian ?? '')) {
                    $standar->strategi_pencapaian = $new;
                    $standar->save();
                }
            }
        });
    }

    private function parseNumberedItems(?string $text): array
    {
        if (! $text) {
            return [];
        }
        $text = trim($text);
        // Potong HANYA di awal baris (newline diikuti "N) "), supaya pola "N)" yang kebetulan
        // ada DI DALAM isi butir (mis. singkatan "SWOT WO-1)") tidak ikut terpotong jadi butir baru.
        $parts = preg_split('/\n(?=\d+\)\s)/', $text);

        return array_values(array_filter(array_map(
            fn ($p) => trim(preg_replace('/^\d+\)\s*/', '', trim($p))),
            $parts
        )));
    }

    private function formatNumbered(array $items): string
    {
        $lines = [];
        foreach (array_values($items) as $i => $item) {
            $lines[] = ($i + 1).') '.$item;
        }

        return implode("\n", $lines);
    }
}
