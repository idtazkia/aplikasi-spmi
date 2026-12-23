<?php

namespace App\Livewire\Monev;

use App\Models\MonevPeriode;
use App\Models\MonevPelaksanaan;
use App\Models\StandarIndikator;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Monitoring pengisian MONEV per periode: unit mana (PIC Pelaksanaan) yang sudah/belum
 * melaporkan capaian, siapa pelapornya, dan kelengkapannya. Admin/LPM melihat semua unit.
 */
#[Layout('layouts.app')]
class Monitoring extends Component
{
    use WithPagination;

    public ?int $periode = null;
    public string $filterStatus = '';   // '', 'lengkap', 'sebagian', 'belum'
    public string $search = '';
    public ?int $expandedUnit = null;   // unit yang daftar standarnya dibuka

    public function toggleUnit(int $unitId): void
    {
        $this->expandedUnit = $this->expandedUnit === $unitId ? null : $unitId;
    }

    public function mount(): void
    {
        $this->periode = MonevPeriode::where('status', 'aktif')->orderByDesc('tanggal_mulai')->value('id')
            ?? MonevPeriode::orderByDesc('tanggal_mulai')->value('id');
    }

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingPeriode(): void { $this->resetPage(); }
    public function updatingFilterStatus(): void { $this->resetPage(); }

    public function render(): \Illuminate\View\View
    {
        $u = auth()->user();
        $scopeUnits = $u->isInstitutionalManager() ? null : ($u->accessibleUnitIds() ?? []);

        // PIC Pelaksanaan STANDAR (warisan) → unit ids per standar.
        $standarPic = DB::table('standar_mutu_pics')->where('peran', 'pelaksanaan')
            ->get(['standar_mutu_id', 'unit_kerja_id'])->groupBy('standar_mutu_id')
            ->map(fn ($g) => $g->pluck('unit_kerja_id')->all());
        // PIC KHUSUS indikator (override) → unit ids per indikator.
        $indPic = DB::table('standar_indikator_pics')->get(['standar_indikator_id', 'unit_kerja_id'])
            ->groupBy('standar_indikator_id')->map(fn ($g) => $g->pluck('unit_kerja_id')->all());

        // Edisi Indikator sesuai tahun akademik periode terpilih (lihat catatan yang sama
        // di Monev\Pelaksanaan\Form::edisiIndikatorTahun) — supaya "total/expected" tak
        // dobel ikut-ikutan edisi lama+baru.
        $tsMulai = $this->periode ? MonevPeriode::find($this->periode)?->tahunAkademik?->tahun_mulai : null;
        $edisiTahun = ($tsMulai !== null && $tsMulai >= 2026) ? 2026 : 2025;

        // Indikator dari standar yang MASIH ADA → resolusi PIC EFEKTIF per indikator.
        $indikators = StandarIndikator::whereHas('standarMutu')->where('tahun', $edisiTahun)->get(['id', 'standar_mutu_id']);
        $indPerUnit = [];      // unit => [indikator id,...]
        $standarPerUnit = [];  // unit => set(standar id)
        foreach ($indikators as $ind) {
            $units = $indPic[$ind->id] ?? ($standarPic[$ind->standar_mutu_id] ?? []);
            foreach ($units as $uid) {
                $indPerUnit[$uid][] = $ind->id;
                $standarPerUnit[$uid][$ind->standar_mutu_id] = true;
            }
        }

        // Entri monev periode terpilih (per unit).
        $monev = collect();
        if ($this->periode) {
            $monev = MonevPelaksanaan::where('monev_periode_id', $this->periode)
                ->get(['unit_kerja_id', 'standar_indikator_id', 'status_capaian', 'dilaporkan_at', 'dilaporkan_oleh'])
                ->groupBy('unit_kerja_id');
        }

        // Unit: yang jadi PIC efektif ≥1 indikator + unit ber-PIC pelaksanaan standar (incl. standar terhapus → "kosong")
        // + unit yang sudah mengisi.
        $rawPicUnits = DB::table('standar_mutu_pics')->where('peran', 'pelaksanaan')->pluck('unit_kerja_id')->unique();
        $unitIds = collect(array_keys($indPerUnit))->merge($rawPicUnits)->merge($monev->keys())->unique()
            ->when($scopeUnits !== null, fn ($c) => $c->intersect($scopeUnits))->values();

        $units = UnitKerja::whereIn('id', $unitIds)->orderBy('nama_unit')->get()->keyBy('id');
        $pelaporNama = User::whereIn('id', $monev->flatten(1)->pluck('dilaporkan_oleh')->filter()->unique())
            ->pluck('nama_lengkap', 'id');

        $rows = [];
        foreach ($unitIds as $uid) {
            $myIndSet = $indPerUnit[$uid] ?? [];
            $expected = count($myIndSet);                               // jumlah indikator yang jadi PIC efektif unit
            $standarCount = count($standarPerUnit[$uid] ?? []);
            $entries  = $monev->get($uid, collect());
            // "filled" = jumlah INDIKATOR PIC BERBEDA yang sudah terisi (konsisten dengan detail; abaikan entri ganda / di luar PIC).
            $filledIndIds = $entries->pluck('standar_indikator_id')->filter()->unique()->all();
            $filled   = count(array_intersect($myIndSet, $filledIndIds));
            // "dinilai" = indikator PIC yang entrinya sudah dinilai (bukan belum_dinilai).
            $dinilaiIndIds = $entries->where('status_capaian', '!=', 'belum_dinilai')->pluck('standar_indikator_id')->filter()->unique()->all();
            $dinilai  = count(array_intersect($myIndSet, $dinilaiIndIds));
            $last     = $entries->sortByDesc('dilaporkan_at')->first();

            $status = $expected === 0 ? 'kosong'
                : ($filled === 0 ? 'belum'
                : ($filled >= $expected ? 'lengkap' : 'sebagian'));

            $rows[] = [
                'unit'       => $units->get($uid),
                'standar'    => $standarCount,
                'expected'   => $expected,
                'filled'     => $filled,
                'dinilai'    => $dinilai,
                'pelapor'    => $last && $last->dilaporkan_oleh ? ($pelaporNama[$last->dilaporkan_oleh] ?? '—') : null,
                'tanggal'    => $last?->dilaporkan_at,
                'status'     => $status,
            ];
        }

        $rows = collect($rows)->filter(fn ($r) => $r['unit'] !== null);

        // Statistik ringkas — "wajib" hanya unit yang punya standar aktif (status 'kosong' dipisah).
        $stats = [
            'total'    => $rows->where('status', '!=', 'kosong')->count(),
            'lengkap'  => $rows->where('status', 'lengkap')->count(),
            'sebagian' => $rows->where('status', 'sebagian')->count(),
            'belum'    => $rows->where('status', 'belum')->count(),
            'kosong'   => $rows->where('status', 'kosong')->count(),
        ];

        // Filter UI.
        if ($this->filterStatus) {
            $rows = $rows->where('status', $this->filterStatus);
        }
        if ($this->search) {
            $s = mb_strtolower($this->search);
            $rows = $rows->filter(fn ($r) => str_contains(mb_strtolower($r['unit']->nama_unit), $s));
        }
        $order = ['belum' => 0, 'sebagian' => 1, 'lengkap' => 2, 'kosong' => 3];
        $rows = $rows->sortBy(fn ($r) => [$order[$r['status']] ?? 9, $r['unit']->nama_unit])->values();

        // Detail untuk unit yang dibuka: indikator (PIC efektif) dikelompokkan per standar.
        $detail = null;
        if ($this->expandedUnit) {
            $myInd = $indPerUnit[$this->expandedUnit] ?? [];
            // Indikator (butir) beserta nama, dikelompokkan per standar.
            $indModels = StandarIndikator::whereIn('id', $myInd)->orderBy('urutan')->get(['id', 'nama', 'standar_mutu_id']);
            $byStandar = $indModels->groupBy('standar_mutu_id');
            $standars = \App\Models\StandarMutu::whereIn('id', $byStandar->keys())->orderBy('kode')->get(['id', 'kode', 'nama'])->keyBy('id');
            // Status pengisian per INDIKATOR (id → status_capaian) untuk unit ini.
            $filledStatus = MonevPelaksanaan::where('monev_periode_id', $this->periode)
                ->where('unit_kerja_id', $this->expandedUnit)
                ->whereNotNull('standar_indikator_id')
                ->pluck('status_capaian', 'standar_indikator_id');

            $detail = $byStandar->map(function ($inds, $sid) use ($standars, $filledStatus) {
                $s = $standars->get($sid);
                $butir = $inds->map(fn ($ind) => [
                    'id'     => $ind->id,
                    'nama'   => $ind->nama,
                    'terisi' => $filledStatus->has($ind->id),
                    'status' => $filledStatus->get($ind->id),   // null bila belum diisi
                ])->values();
                $target = $butir->count();
                $filled = $butir->where('terisi', true)->count();
                return [
                    'id'     => (int) $sid,
                    'kode'   => $s?->kode ?? '—',
                    'nama'   => $s?->nama ?? '—',
                    'target' => $target,
                    'filled' => $filled,
                    'status' => $filled === 0 ? 'belum' : ($filled >= $target ? 'lengkap' : 'sebagian'),
                    'butir'  => $butir,
                ];
            })->sortBy('kode')->values();
        }

        $periodes = MonevPeriode::orderByDesc('tanggal_mulai')->get();
        $selectedPeriode = $this->periode ? MonevPeriode::find($this->periode) : null;

        return view('livewire.monev.monitoring', compact('rows', 'stats', 'periodes', 'selectedPeriode', 'detail'));
    }
}
