<?php

namespace App\Livewire\Akreditasi\Lkps;

use App\Models\LkpsMetric;
use App\Models\LkpsMetricValue;
use App\Models\ProgramStudi;
use App\Models\TahunAkademik;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Dashboard LKPS — ringkasan visual data LKPS (kartu KPI + grafik SVG).
 * Sumber: LkpsMetricValue (PDDikti/SISTER/SPMB). Skala tahun = semester GENAP per TS.
 */
#[Layout('layouts.app')]
class Dashboard extends Component
{
    #[Url] public ?int $prodiId = null;   // null = semua prodi (institusi)
    #[Url] public ?int $tsTahun = null;   // tahun_mulai untuk TS (kartu KPI)

    public bool $showDetail = false;
    public string $detailJenis = '';      // mahasiswa | dosen | riset | keketatan

    public function openDetail(string $jenis): void
    {
        $this->detailJenis = $jenis;
        $this->showDetail = true;
    }

    public function closeDetail(): void
    {
        $this->showDetail = false;
        $this->detailJenis = '';
    }

    public function mount(): void
    {
        $genap = TahunAkademik::where('semester', 'genap')->orderByDesc('tahun_mulai')->get();
        $this->tsTahun ??= (int) (TahunAkademik::aktif()?->tahun_mulai ?? $genap->first()->tahun_mulai ?? now()->year);
        // Dashboard LKPS = per-prodi (scope institusi dipindah ke Dashboard LKPT).
        // Batasi ke prodi yang boleh diakses user (scoping unit).
        $ids = auth()->user()->accessibleProdiIds();
        if (!$this->prodiId || ($ids !== null && !in_array($this->prodiId, $ids, true))) {
            $this->prodiId = ProgramStudi::when($ids !== null, fn ($q) => $q->whereIn('id', $ids ?? []))
                ->orderBy('nama')->value('id');
        }
    }

    public function setProdi($id): void { $this->prodiId = $id === '' ? null : (int) $id; }

    private function m(array $matrix, string $kode, int $year): float
    {
        return (float) ($matrix[$kode][$year] ?? 0);
    }

    private function yLabel(int $y): string
    {
        return substr((string) $y, 2) . '/' . substr((string) ($y + 1), 2);
    }

    /**
     * Target vs Capaian tiap indikator akreditasi untuk prodi terpilih di TS.
     * Memakai instrumen aktif prodi + IndicatorAchievement; target = ambang skor tertinggi.
     */
    private function targetCapaian(?int $taId): array
    {
        // Dashboard LKPS = per-prodi (scope institusi ada di Dashboard LKPT).
        $instr = \App\Models\ProgramStudi::find($this->prodiId)?->instrument;
        $filter = fn ($q) => $q->where('program_studi_id', $this->prodiId)->whereNull('unit_kerja_id');
        $res = app(\App\Services\Akreditasi\CapaianTargetService::class)->evaluate($instr, $filter, $taId);
        $res['scope'] = 'prodi';
        return $res;
    }

    /**
     * Bangun isi modal detail untuk satu chart.
     * @return array{judul:string, cols:array<int,string>, rows:array<int,array<int,int|string>>, links:array<int,array{label:string,url:string}>}
     */
    private function buatDetail(string $jenis, array $matrix, array $years, int $ts): array
    {
        $link = function (string $kode, string $label) {
            return $this->prodiId
                ? ['label' => $label, 'url' => route('akreditasi.lkps-detail', ['prodi' => $this->prodiId, 'kode' => $kode])]
                : null;
        };
        $links = fn (array $arr) => array_values(array_filter($arr));

        // Mode institusi: rincian per-prodi (tiap angka tertaut ke daftar prodi ybs).
        $perProdi = $this->prodiId ? null : $this->rincianPerProdi($jenis, $ts);

        if ($jenis === 'dosen') {
            $tetap = (int) $this->m($matrix, 'JML_DOSEN_TETAP', $ts);
            $pct = fn ($a) => $tetap > 0 ? round($a / $tetap * 100, 1) . '%' : '0%';
            $rows = [
                ['Doktor (S3)',    (int) $this->m($matrix, 'JML_DOSEN_S3', $ts),     $pct($this->m($matrix, 'JML_DOSEN_S3', $ts))],
                ['Lektor ke atas', (int) $this->m($matrix, 'JML_DOSEN_LEKTOR', $ts), $pct($this->m($matrix, 'JML_DOSEN_LEKTOR', $ts))],
                ['Serdos',         (int) $this->m($matrix, 'JML_DOSEN_SERDOS', $ts), $pct($this->m($matrix, 'JML_DOSEN_SERDOS', $ts))],
                ['Total Dosen Tetap', $tetap, '100%'],
            ];
            return [
                'judul' => 'Profil Dosen Tetap (TS ' . $ts . '/' . ($ts + 1) . ')',
                'cols'  => ['Kategori', 'Jumlah', '% dari Dosen Tetap'],
                'rows'  => $rows,
                'links' => $links([
                    $link('JML_DOSEN_S3', 'Daftar Dosen Doktor'),
                    $link('JML_DOSEN_LEKTOR', 'Daftar Jabatan Lektor+'),
                    $link('JML_DOSEN_SERDOS', 'Daftar Serdos'),
                    $link('JML_DOSEN_TETAP', 'Daftar Dosen Tetap'),
                ]),
                'perProdi' => $perProdi,
            ];
        }

        if ($jenis === 'riset') {
            $rows = [];
            foreach ($years as $y) {
                $rows[] = [
                    $this->yLabel($y),
                    (int) $this->m($matrix, 'JML_PUBLIKASI', $y),
                    (int) $this->m($matrix, 'JML_PENELITIAN', $y),
                    (int) $this->m($matrix, 'JML_PKM', $y),
                ];
            }
            return [
                'judul' => 'Luaran Penelitian & PkM per Tahun',
                'cols'  => ['Tahun', 'Publikasi', 'Penelitian', 'PkM'],
                'rows'  => $rows,
                'links' => $links([
                    $link('JML_PUBLIKASI', 'Daftar Publikasi'),
                    $link('JML_PENELITIAN', 'Daftar Penelitian'),
                    $link('JML_PKM', 'Daftar PkM'),
                ]),
                'perProdi' => $perProdi,
            ];
        }

        if ($jenis === 'keketatan') {
            $rows = [];
            foreach ($years as $y) {
                $d = $this->m($matrix, 'JML_DITERIMA', $y);
                $p = $this->m($matrix, 'JML_PENDAFTAR', $y);
                $rows[] = [$this->yLabel($y), (int) $p, (int) $d, $d > 0 ? round($p / $d, 2) . ' : 1' : '—'];
            }
            return [
                'judul' => 'Keketatan Seleksi per Tahun',
                'cols'  => ['Tahun', 'Pendaftar', 'Diterima', 'Rasio'],
                'rows'  => $rows,
                'links' => $links([
                    $link('JML_PENDAFTAR', 'Daftar Pendaftar (SPMB)'),
                    $link('JML_DITERIMA', 'Daftar Diterima (SPMB)'),
                ]),
                'perProdi' => $perProdi,
            ];
        }

        // default: mahasiswa
        $rows = [];
        foreach ($years as $y) {
            $rows[] = [
                $this->yLabel($y),
                (int) $this->m($matrix, 'JML_PENDAFTAR', $y),
                (int) $this->m($matrix, 'JML_DITERIMA', $y),
                (int) $this->m($matrix, 'JML_MHS_AKTIF', $y),
            ];
        }
        return [
            'judul' => 'Tren Mahasiswa per Tahun',
            'cols'  => ['Tahun', 'Pendaftar', 'Diterima', 'Aktif'],
            'rows'  => $rows,
            'links' => $links([
                $link('JML_PENDAFTAR', 'Daftar Pendaftar (SPMB)'),
                $link('JML_DITERIMA', 'Daftar Diterima (SPMB)'),
                $link('JML_MHS_AKTIF', 'Daftar Mahasiswa Aktif'),
            ]),
            'perProdi' => $perProdi,
        ];
    }

    /**
     * Rincian per-prodi untuk satu jenis di TS (mode institusi). Tiap nilai tertaut
     * ke halaman daftar prodi ybs (lkps-detail), sehingga data institusi tetap drillable.
     * @return array{cols:array<int,string>, rows:array<int,array{prodi:string,cells:array<int,array{val:int,url:string}>}>}|null
     */
    private function rincianPerProdi(string $jenis, int $ts): ?array
    {
        $sets = [
            'mahasiswa' => ['JML_PENDAFTAR' => 'Pendaftar', 'JML_DITERIMA' => 'Diterima', 'JML_MHS_AKTIF' => 'Aktif'],
            'dosen'     => ['JML_DOSEN_TETAP' => 'Tetap', 'JML_DOSEN_S3' => 'Doktor', 'JML_DOSEN_LEKTOR' => 'Lektor+', 'JML_DOSEN_SERDOS' => 'Serdos'],
            'riset'     => ['JML_PUBLIKASI' => 'Publikasi', 'JML_PENELITIAN' => 'Penelitian', 'JML_PKM' => 'PkM'],
            'keketatan' => ['JML_PENDAFTAR' => 'Pendaftar', 'JML_DITERIMA' => 'Diterima'],
        ];
        $metricSet = $sets[$jenis] ?? $sets['mahasiswa'];

        $taId = TahunAkademik::where('semester', 'genap')->where('tahun_mulai', $ts)->value('id');
        if (!$taId) return null;

        $metricIds = LkpsMetric::whereIn('kode', array_keys($metricSet))->pluck('id', 'kode'); // kode=>id
        $idToKode = $metricIds->flip();

        $vals = LkpsMetricValue::where('tahun_akademik_id', $taId)
            ->whereIn('lkps_metric_id', $metricIds->values())
            ->whereNotNull('program_studi_id')
            ->with('programStudi:id,nama')
            ->get();

        $byProdi = [];
        foreach ($vals as $v) {
            if (!$v->programStudi) continue;
            $kode = $idToKode[$v->lkps_metric_id] ?? null;
            if (!$kode) continue;
            $pid = $v->programStudi->id;
            $byProdi[$pid]['nama'] = $v->programStudi->nama;
            $byProdi[$pid][$kode] = (int) $v->nilai;
        }
        if (!$byProdi) return null;

        $rows = [];
        foreach ($byProdi as $pid => $d) {
            $cells = [];
            foreach ($metricSet as $kode => $label) {
                $cells[] = [
                    'val' => (int) ($d[$kode] ?? 0),
                    'url' => route('akreditasi.lkps-detail', ['prodi' => $pid, 'kode' => $kode]),
                ];
            }
            $rows[] = ['prodi' => $d['nama'], 'cells' => $cells];
        }
        usort($rows, fn ($a, $b) => strcmp($a['prodi'], $b['prodi']));

        return ['cols' => array_values($metricSet), 'rows' => $rows];
    }

    public function render(): \Illuminate\View\View
    {
        // --- skala tahun (genap) ---
        $taByYear = TahunAkademik::where('semester', 'genap')
            ->orderBy('tahun_mulai')->pluck('id', 'tahun_mulai');     // [2023=>id, ...]
        $years = array_map('intval', $taByYear->keys()->toArray());
        $yearByTaId = $taByYear->flip();                              // [id=>year]
        $ts = (int) $this->tsTahun;

        $metricsByKode = LkpsMetric::pluck('id', 'kode');             // [kode=>id]
        $kodeByMetricId = $metricsByKode->flip();

        // --- matrix[kode][year] = nilai (sum lintas prodi bila institusi) ---
        $vq = LkpsMetricValue::whereIn('tahun_akademik_id', $taByYear->values());
        if ($this->prodiId) $vq->where('program_studi_id', $this->prodiId);
        $matrix = [];
        foreach ($vq->get(['lkps_metric_id', 'tahun_akademik_id', 'nilai']) as $v) {
            $kode = $kodeByMetricId[$v->lkps_metric_id] ?? null;
            if (!$kode) continue;
            $year = (int) $yearByTaId[$v->tahun_akademik_id];
            $matrix[$kode][$year] = ($matrix[$kode][$year] ?? 0) + (float) $v->nilai;
        }

        // --- KPI di TS ---
        $aktif   = $this->m($matrix, 'JML_MHS_AKTIF', $ts);
        $tetap   = $this->m($matrix, 'JML_DOSEN_TETAP', $ts);
        $s3      = $this->m($matrix, 'JML_DOSEN_S3', $ts);
        $lektor  = $this->m($matrix, 'JML_DOSEN_LEKTOR', $ts);
        $serdos  = $this->m($matrix, 'JML_DOSEN_SERDOS', $ts);
        $daftar  = $this->m($matrix, 'JML_PENDAFTAR', $ts);
        $terima  = $this->m($matrix, 'JML_DITERIMA', $ts);
        $pub     = $this->m($matrix, 'JML_PUBLIKASI', $ts);
        $lit     = $this->m($matrix, 'JML_PENELITIAN', $ts);
        $pkm     = $this->m($matrix, 'JML_PKM', $ts);

        $pct = fn ($a, $b) => $b > 0 ? round($a / $b * 100, 1) : 0.0;
        $kpi = [
            ['label' => 'Mahasiswa Aktif',      'val' => (int) $aktif,                 'sub' => 'orang',              'c' => '#2451a8', 'j' => 'mahasiswa'],
            ['label' => 'Dosen Tetap',          'val' => (int) $tetap,                 'sub' => 'DTPS',               'c' => '#7c3aed', 'j' => 'dosen'],
            ['label' => 'Rasio Dosen : Mhs',    'val' => $tetap > 0 ? '1 : ' . round($aktif / $tetap) : '—', 'sub' => 'ideal ≤ 1:30', 'c' => '#0891b2', 'j' => 'mahasiswa'],
            ['label' => '% Doktor (S3)',        'val' => $pct($s3, $tetap) . '%',      'sub' => (int) $s3 . ' dari ' . (int) $tetap,  'c' => '#16a34a', 'j' => 'dosen'],
            ['label' => '% Lektor ke atas',     'val' => $pct($lektor, $tetap) . '%',  'sub' => (int) $lektor . ' dari ' . (int) $tetap, 'c' => '#d97706', 'j' => 'dosen'],
            ['label' => '% Serdos',             'val' => $pct($serdos, $tetap) . '%',  'sub' => (int) $serdos . ' dari ' . (int) $tetap, 'c' => '#db2777', 'j' => 'dosen'],
            ['label' => 'Keketatan',            'val' => $terima > 0 ? round($daftar / $terima, 1) . ' : 1' : '—', 'sub' => (int) $daftar . ' pendaftar', 'c' => '#dc2626', 'j' => 'keketatan'],
            ['label' => 'Luaran Riset',         'val' => (int) ($pub + $lit + $pkm),   'sub' => 'publikasi+riset+PkM', 'c' => '#0d9488', 'j' => 'riset'],
        ];

        // --- Seri tren mahasiswa (pendaftar/diterima/aktif) ---
        $mhsSeries = [];
        foreach ($years as $y) {
            $mhsSeries[] = [
                'year'      => substr((string) $y, 2) . '/' . substr((string) ($y + 1), 2),
                'pendaftar' => (int) $this->m($matrix, 'JML_PENDAFTAR', $y),
                'diterima'  => (int) $this->m($matrix, 'JML_DITERIMA', $y),
                'aktif'     => (int) $this->m($matrix, 'JML_MHS_AKTIF', $y),
            ];
        }

        // --- Profil dosen TS (% dari dosen tetap) ---
        $dosenProfil = [
            ['label' => 'Doktor (S3)',     'val' => (int) $s3,     'pct' => $pct($s3, $tetap),     'c' => '#16a34a'],
            ['label' => 'Lektor ke atas',  'val' => (int) $lektor, 'pct' => $pct($lektor, $tetap), 'c' => '#d97706'],
            ['label' => 'Serdos',          'val' => (int) $serdos, 'pct' => $pct($serdos, $tetap), 'c' => '#db2777'],
        ];

        // --- Luaran riset per tahun ---
        $risetSeries = [];
        foreach ($years as $y) {
            $risetSeries[] = [
                'year'      => substr((string) $y, 2) . '/' . substr((string) ($y + 1), 2),
                'publikasi' => (int) $this->m($matrix, 'JML_PUBLIKASI', $y),
                'penelitian'=> (int) $this->m($matrix, 'JML_PENELITIAN', $y),
                'pkm'       => (int) $this->m($matrix, 'JML_PKM', $y),
            ];
        }

        // --- Keketatan per tahun ---
        $keketatanSeries = [];
        foreach ($years as $y) {
            $d = $this->m($matrix, 'JML_DITERIMA', $y);
            $p = $this->m($matrix, 'JML_PENDAFTAR', $y);
            $keketatanSeries[] = [
                'year'  => substr((string) $y, 2) . '/' . substr((string) ($y + 1), 2),
                'ratio' => $d > 0 ? round($p / $d, 2) : 0,
            ];
        }

        // --- Perbandingan antar prodi (hanya saat "Semua Prodi") ---
        $prodiCompare = [];
        if (!$this->prodiId) {
            $taId = $taByYear[$ts] ?? null;
            $mhsId = $metricsByKode['JML_MHS_AKTIF'] ?? null;
            if ($taId && $mhsId) {
                $rows = LkpsMetricValue::where('lkps_metric_id', $mhsId)
                    ->where('tahun_akademik_id', $taId)
                    ->whereNotNull('program_studi_id')
                    ->with('programStudi:id,nama')
                    ->get();
                foreach ($rows as $r) {
                    if (!$r->programStudi) continue;
                    $prodiCompare[] = ['id' => $r->programStudi->id, 'prodi' => $r->programStudi->nama, 'val' => (int) $r->nilai];
                }
                usort($prodiCompare, fn ($a, $b) => $b['val'] <=> $a['val']);
            }
        }

        // --- kelengkapan data: metrik terisi di TS ---
        $kodeTerisi = [];
        foreach (array_keys($matrix) as $k) {
            if (($matrix[$k][$ts] ?? null) !== null) $kodeTerisi[] = $k;
        }
        $totalMetrik = $metricsByKode->count();

        // --- konten modal detail (dibangun saat chart diklik) ---
        $detail = $this->showDetail ? $this->buatDetail($this->detailJenis, $matrix, $years, $ts) : null;

        // --- Target vs Capaian indikator (prodi terpilih) ---
        $capaian = $this->targetCapaian($taByYear[$ts] ?? null);

        return view('livewire.akreditasi.lkps.dashboard', [
            'detail'          => $detail,
            'capaian'         => $capaian,
            'prodis'          => ProgramStudi::when(($ids = auth()->user()->accessibleProdiIds()) !== null, fn ($q) => $q->whereIn('id', $ids ?? []))->orderBy('nama')->get(['id', 'nama']),
            'tahunOptions'    => TahunAkademik::where('semester', 'genap')->orderByDesc('tahun_mulai')->get(['tahun_mulai', 'nama']),
            'tsLabel'         => substr((string) $ts, 0, 4) . '/' . ($ts + 1),
            'prodiNama'       => $this->prodiId ? (ProgramStudi::find($this->prodiId)->nama ?? '-') : 'Semua Prodi (Institusi)',
            'lembaga'         => $this->prodiId
                ? (ProgramStudi::find($this->prodiId)?->instrument?->lembaga)
                : optional(\App\Models\AkreditasiInstrument::where('level', 'institusi')->first())->lembaga,
            'prodiInstrumentKode' => $this->prodiId ? (ProgramStudi::find($this->prodiId)?->instrument?->kode) : null,
            'kpi'             => $kpi,
            'mhsSeries'       => $mhsSeries,
            'dosenProfil'     => $dosenProfil,
            'dosenTetap'      => (int) $tetap,
            'risetSeries'     => $risetSeries,
            'keketatanSeries' => $keketatanSeries,
            'prodiCompare'    => $prodiCompare,
            'metrikTerisi'    => count($kodeTerisi),
            'totalMetrik'     => $totalMetrik,
        ]);
    }
}
