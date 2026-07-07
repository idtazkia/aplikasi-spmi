<?php

namespace App\Services;

use App\Models\LkpsMetricValue;
use App\Models\TahunAkademik;

/**
 * Membantu menyajikan data LKPS dalam dimensi TS (Tahun Sekarang) ala akreditasi:
 * TS, TS-1, TS-2, … — tahun-tahun relatif terhadap satu tahun acuan (ts_tahun).
 *
 * ts_tahun = tahun mulai akademik (mis. 2024 = "2024/2025").
 */
class LkpsTsService
{
    /**
     * Daftar tahun untuk TS + rentang.
     * @return array<int, array{label:string, tahun:int}>  urut TS-(n-1) … TS
     */
    public function tahunUntukTs(int $tsTahun, int $rentang = 3): array
    {
        $out = [];
        for ($i = $rentang - 1; $i >= 0; $i--) {
            $out[] = [
                'label' => $i === 0 ? 'TS' : "TS-{$i}",
                'tahun' => $tsTahun - $i,
            ];
        }
        return $out;
    }

    /**
     * Label "2024/2025" dari tahun mulai.
     */
    public function namaTahun(int $tahunMulai): string
    {
        return $tahunMulai . '/' . ($tahunMulai + 1);
    }

    /**
     * Nilai satu metrik untuk satu TAHUN akademik (agregasi dari semester).
     * Stock (mhs/dosen): pakai semester ganjil sebagai representatif; fallback genap.
     * Mengembalikan null bila tak ada data tahun itu.
     */
    public function nilaiTahun(int $prodiId, int $lkpsMetricId, int $tahunMulai): ?float
    {
        // id tahun akademik untuk tahun ini (ganjil & genap)
        $tahunAkademiks = TahunAkademik::where('tahun_mulai', $tahunMulai)->get();
        if ($tahunAkademiks->isEmpty()) return null;

        // Konvensi LKPS: GENAP (akhir tahun) sebagai representatif; fallback ganjil
        $sorted = $tahunAkademiks->sortBy(fn ($t) => strtolower($t->semester ?? '') === 'genap' ? 0 : 1);

        foreach ($sorted as $ta) {
            $v = LkpsMetricValue::where('lkps_metric_id', $lkpsMetricId)
                ->where('program_studi_id', $prodiId)
                ->where('tahun_akademik_id', $ta->id)
                ->value('nilai');
            if ($v !== null) return (float) $v;
        }
        return null;
    }

    /**
     * Tahun akademik (tahun mulai) yang tersedia di sistem, urut terbaru.
     * @return array<int,int>
     */
    public function tahunTersedia(): array
    {
        return TahunAkademik::query()
            ->select('tahun_mulai')->distinct()
            ->orderByDesc('tahun_mulai')
            ->pluck('tahun_mulai')->map(fn ($v) => (int) $v)->all();
    }
}
