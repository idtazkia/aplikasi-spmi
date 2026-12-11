<?php

namespace App\Livewire\Akreditasi\Lkps;

use App\Models\AkreditasiInstrument;
use App\Models\LkpsMetric;
use App\Models\LkpsMetricValue;
use App\Models\ProgramStudi;
use App\Models\TahunAkademik;
use App\Models\UnitKerja;
use App\Services\Akreditasi\CapaianTargetService;
use App\Services\Lkpt\LkptExportService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Dashboard LKPT — menampilkan seluruh tabel Laporan Kinerja PT (BAN-PT IAPT 4.0)
 * dalam format resmi, terisi dari data aplikasi; sisanya template manual.
 */
#[Layout('layouts.app')]
class LkptDashboard extends Component
{
    #[Url] public ?int $ts = null;

    public function mount(): void
    {
        $this->ts ??= (int) (TahunAkademik::aktif()?->tahun_mulai ?: TahunAkademik::where('semester', 'genap')->max('tahun_mulai') ?: now()->year);
    }

    private function kriteria(string $sheet): string
    {
        return match ($sheet[0]) {
            '1'     => 'Kriteria 1 — Tata Pamong, Kerjasama & Akreditasi',
            '2'     => 'Kriteria 2 — Mahasiswa',
            '3'     => 'Kriteria 3 — Sumber Daya Manusia',
            '4'     => 'Kriteria 4 — Keuangan, Sarana & Prasarana',
            default => 'Kriteria 5 — Luaran & Capaian Tridharma',
        };
    }

    /**
     * Progres pengisian LKPS lintas semua prodi, utk TS terpilih — sudut pandang
     * institusi (Rektor): prodi mana yg datanya masih bolong & kapan terakhir disinkron.
     * @return array<int,array{nama:string,jenjang:string,instrumen:?string,terisi:int,total:int,pct:int,updateTerakhir:?\Carbon\Carbon}>
     */
    private function progressLkpsPerProdi(): array
    {
        $taId = TahunAkademik::where('semester', 'genap')->where('tahun_mulai', $this->ts)->value('id');
        $totalMetrik = LkpsMetric::where('is_active', true)->count();

        $prodis = ProgramStudi::where('is_active', true)
            ->when(($ids = auth()->user()->accessibleProdiIds()) !== null, fn ($q) => $q->whereIn('id', $ids ?? []))
            ->with('instrument')->orderBy('nama')->get();

        if (! $taId || $prodis->isEmpty()) return [];

        $nilai = LkpsMetricValue::where('tahun_akademik_id', $taId)
            ->whereIn('program_studi_id', $prodis->pluck('id'))
            ->whereNotNull('nilai')
            ->get(['program_studi_id', 'lkps_metric_id', 'diimpor_at', 'updated_at'])
            ->groupBy('program_studi_id');

        return $prodis->map(function ($p) use ($nilai, $totalMetrik) {
            $rows = $nilai->get($p->id, collect());
            $terisi = $rows->pluck('lkps_metric_id')->unique()->count();
            $update = $rows->map(fn ($v) => $v->diimpor_at ?? $v->updated_at)->filter()->sort()->last();
            return [
                'nama'           => $p->nama,
                'jenjang'        => strtoupper($p->jenjang ?? ''),
                'instrumen'      => $p->instrument?->kode ? strtoupper($p->instrument->kode) : null,
                'terisi'         => $terisi,
                'total'          => $totalMetrik,
                'pct'            => $totalMetrik > 0 ? (int) round($terisi / $totalMetrik * 100) : 0,
                'updateTerakhir' => $update,
                'id'             => $p->id,
            ];
        })->all();
    }

    public function render(): \Illuminate\View\View
    {
        $svc = new LkptExportService($this->ts);

        $groups = [];
        $auto = 0; $manual = 0;
        foreach ($svc->tables() as [$sheet, $judul, $sumber, $autoFlag]) {
            $struct = $svc->table($sheet);
            $groups[$this->kriteria($sheet)][] = [
                'sheet'  => $sheet,
                'judul'  => $judul,
                'sumber' => $sumber,
                'auto'   => $autoFlag,
                't'      => $struct,
            ];
            $autoFlag ? $auto++ : $manual++;
        }

        // Target vs Capaian indikator Institusi (IAPT) — dipindah dari Dashboard LKPS
        $taId = TahunAkademik::where('semester', 'genap')->where('tahun_mulai', $this->ts)->value('id');
        $unitId = UnitKerja::where('tipe_unit', 'universitas')->value('id');
        $capaian = app(CapaianTargetService::class)->evaluate(
            AkreditasiInstrument::where('level', 'institusi')->first(),
            fn ($q) => $q->whereNull('program_studi_id')->where('unit_kerja_id', $unitId),
            $taId
        );

        return view('livewire.akreditasi.lkps.lkpt-dashboard', [
            'groups'          => $groups,
            'capaian'         => $capaian,
            'progressProdi'   => $this->progressLkpsPerProdi(),
            'chartMhs'     => $svc->chartMahasiswaTren(),
            'chartRiset'   => $svc->chartRisetTren(),
            'chartFak'     => $svc->chartPerFakultas(),
            'chartDosen'   => $svc->chartProfilDosen(),
            'tsLabel'      => $svc->tsLabel($svc->ts()),
            'autoCount'    => $auto,
            'manualCount'  => $manual,
            'totalTabel'   => $auto + $manual,
            'tahunOptions' => TahunAkademik::where('semester', 'genap')->orderByDesc('tahun_mulai')->get(['tahun_mulai', 'nama']),
        ]);
    }
}
