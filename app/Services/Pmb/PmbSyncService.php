<?php

namespace App\Services\Pmb;

use App\Models\LkpsMetric;
use App\Models\LkpsMetricValue;
use App\Models\ProgramStudi;
use App\Models\TahunAkademik;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Menarik data PENERIMAAN dari sistem PMB Tazkia → mengisi JML_DITERIMA
 * (mahasiswa diterima/masuk) per prodi per tahun akademik.
 *
 * Sumber: GET {base}/api/rekap/mahasiswa/prodi → [{namaTahunAjaran, namaProgramStudi, jenjang, total}].
 * Aman: no-op bila PMB belum diaktifkan / host tak terjangkau.
 */
class PmbSyncService
{
    public function isConfigured(): bool
    {
        return (bool) config('pmb.enabled') && config('pmb.base_url') !== '';
    }

    /**
     * @return array{diisi:int, dilewati:int, tak_cocok:array<int,string>, error:?string}
     */
    public function sync(): array
    {
        $hasil = ['diisi' => 0, 'dilewati' => 0, 'tak_cocok' => [], 'error' => null];

        if (!$this->isConfigured()) {
            $hasil['error'] = 'Konektor PMB belum diaktifkan (PMB_ENABLED=false).';
            return $hasil;
        }

        $prodis = ProgramStudi::all();
        $takCocok = [];

        foreach ((array) config('pmb.sources', []) as $kodeMetrik => $endpoint) {
            $metricId = LkpsMetric::where('kode', $kodeMetrik)->value('id');
            if (!$metricId) continue;

            try {
                $rows = $this->ambil($endpoint);
            } catch (\Throwable $e) {
                $hasil['error'] = "Gagal akses PMB ({$kodeMetrik}): " . $e->getMessage();
                return $hasil;
            }

            foreach ($rows as $row) {
                $tahunMulai = $this->tahunMulai((string) ($row['namaTahunAjaran'] ?? ''));
                if (!$tahunMulai) continue;

                $prodi = $this->cocokkanProdi((string) ($row['namaProgramStudi'] ?? ''), (string) ($row['jenjang'] ?? ''), $prodis);
                if (!$prodi) { $takCocok[($row['namaProgramStudi'] ?? '?') . ' (' . ($row['jenjang'] ?? '') . ')'] = true; continue; }

                $total = (int) ($row['total'] ?? 0);
                foreach (TahunAkademik::where('tahun_mulai', $tahunMulai)->get() as $ta) {
                    LkpsMetricValue::updateOrCreate(
                        ['lkps_metric_id' => $metricId, 'program_studi_id' => $prodi->id, 'unit_kerja_id' => null, 'tahun_akademik_id' => $ta->id],
                        ['nilai' => $total, 'sumber_input' => 'api_pmb', 'diimpor_at' => now(), 'created_by' => auth()->id() ?? 1]
                    );
                }
                $hasil['diisi']++;
            }
        }

        $hasil['tak_cocok'] = array_keys($takCocok);
        return $hasil;
    }

    /** GET satu endpoint rekap → array baris. */
    protected function ambil(string $endpoint): array
    {
        $resp = Http::timeout((int) config('pmb.timeout', 30))
            ->withOptions(['verify' => (bool) config('pmb.verify_ssl', true)])
            ->acceptJson()
            ->get(config('pmb.base_url') . '/' . ltrim($endpoint, '/'));
        if ($resp->failed()) throw new \RuntimeException("HTTP {$resp->status()}");
        return (array) $resp->json();
    }

    /**
     * Detail rekap satu prodi dari SPMB per tahun ajaran, untuk metrik tertentu
     * (JML_DITERIMA / JML_PENDAFTAR — endpoint dari config pmb.sources).
     * @return array<int,array{tahun:string,jenjang:string,total:int}>
     */
    public function detail(ProgramStudi $prodi, string $kodeMetrik): array
    {
        if (!$this->isConfigured()) return [];
        $endpoint = config("pmb.sources.{$kodeMetrik}");
        if (!$endpoint) return [];

        try {
            $rows = $this->ambil($endpoint);
        } catch (\Throwable) {
            return [];
        }

        $prodis = ProgramStudi::all();
        $out = [];
        foreach ($rows as $row) {
            $cocok = $this->cocokkanProdi((string) ($row['namaProgramStudi'] ?? ''), (string) ($row['jenjang'] ?? ''), $prodis);
            if (!$cocok || $cocok->id !== $prodi->id) continue;
            $out[] = [
                'tahun'   => (string) ($row['namaTahunAjaran'] ?? '-'),
                'jenjang' => (string) ($row['jenjang'] ?? '-'),
                'total'   => (int) ($row['total'] ?? 0),
            ];
        }
        usort($out, fn ($a, $b) => strcmp($b['tahun'], $a['tahun']));
        return $out;
    }

    /** "2024/2025" → 2024. */
    protected function tahunMulai(string $nama): ?int
    {
        return preg_match('/(\d{4})\s*\/\s*\d{4}/', $nama, $m) ? (int) $m[1] : null;
    }

    /** Cocokkan nama prodi PMB ke ProgramStudi (map eksplisit → fuzzy contains + jenjang). */
    protected function cocokkanProdi(string $namaPmb, string $jenjang, $prodis): ?ProgramStudi
    {
        $map = (array) config('pmb.prodi_map', []);
        if (isset($map[$namaPmb])) {
            return $prodis->firstWhere('nama', $map[$namaPmb]);
        }

        $n = $this->norm($namaPmb);
        $jen = strtolower($jenjang);

        // pertimbangkan jenjang: S2 → cari yang mengandung "magister"/"s2"
        $kandidat = $prodis->filter(function ($p) use ($jen) {
            $nama = strtolower($p->nama);
            $isS2 = str_contains($nama, 'magister') || strtolower((string) $p->jenjang) === 's2';
            $isS3 = str_contains($nama, 'doktor') || strtolower((string) $p->jenjang) === 's3';
            return match (true) {
                str_contains($jen, 's2') => $isS2,
                str_contains($jen, 's3') => $isS3,
                str_contains($jen, 's1'), str_contains($jen, 'd') => !$isS2 && !$isS3,
                default => true,
            };
        });

        // contains dua arah pada nama ternormalisasi
        return $kandidat->first(function ($p) use ($n) {
            $pn = $this->norm($p->nama);
            return $n !== '' && (str_contains($pn, $n) || str_contains($n, $pn));
        });
    }

    protected function norm(string $s): string
    {
        $s = strtolower($s);
        $s = str_replace(['magister', 'doktor', 'sarjana', 'syariah', 'islam', 'bisnis', 'program studi', 'prodi', '&', '.'], ' ', $s);
        return trim(preg_replace('/\s+/', ' ', $s));
    }
}
