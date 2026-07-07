<?php

namespace App\Livewire\Akreditasi\Lkps;

use App\Models\AkreditasiInstrument;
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
            'groups'       => $groups,
            'capaian'      => $capaian,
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
