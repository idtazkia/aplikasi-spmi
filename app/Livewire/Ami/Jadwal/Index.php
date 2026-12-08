<?php

namespace App\Livewire\Ami\Jadwal;

use App\Models\AmiJadwal;
use App\Models\AmiPeriode;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    #[Url]
    public ?int $periode = null;

    public string $search       = '';
    public string $filterStatus = '';
    public string $filterTahap  = '';     // '' | kepatuhan | kecukupan
    public string $viewMode     = 'list'; // list | calendar

    public bool $showDeleteModal = false;
    public ?int $deletingId      = null;
    public string $deletingName  = '';

    public bool $showUnitBelumModal = false;

    public function mount(): void
    {
        if (! $this->periode) {
            $this->periode = AmiPeriode::where('status', 'aktif')->orderByDesc('tanggal_mulai')->value('id');
        }
    }

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingFilterStatus(): void { $this->resetPage(); }
    public function updatingFilterTahap(): void { $this->resetPage(); }
    public function updatingPeriode(): void { $this->resetPage(); }

    /** Kartu statistik = filter status (toggle; 'all'/'' membersihkan). */
    public function setStatusFilter(string $status): void
    {
        $this->filterStatus = ($status === '' || $this->filterStatus === $status) ? '' : $status;
        $this->resetPage();
    }

    /** Chip tipe = filter tahap. */
    public function setTahapFilter(string $tahap): void
    {
        $this->filterTahap = $tahap;
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'filterStatus', 'filterTahap']);
        $this->resetPage();
    }

    public function confirmDelete(int $id): void
    {
        $j = AmiJadwal::with('auditiUnit', 'periode')->findOrFail($id);
        abort_unless(auth()->user()->canPlanAmiPeriode($j->periode), 403);
        $this->deletingId   = $id;
        $this->deletingName = ($j->auditiUnit?->nama_unit ?? '-') . ' · ' . $j->tanggal_pelaksanaan?->format('d M Y');
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        if ($this->deletingId) {
            $j = AmiJadwal::with('periode')->findOrFail($this->deletingId);
            abort_unless(auth()->user()->canPlanAmiPeriode($j->periode), 403);
            $j->delete();
            session()->flash('success', "Jadwal \"{$this->deletingName}\" dihapus.");
        }
        $this->showDeleteModal = false;
        $this->deletingId = null;
    }

    public function setView(string $mode): void
    {
        $this->viewMode = $mode;
    }

    public function render(): \Illuminate\View\View
    {
        // Pengelola & Ketua tim melihat semua jadwal; anggota auditor hanya jadwal yang ditugaskan padanya.
        $u = auth()->user();
        $bisaLihatSemua = $u->can('ami.view') || $u->isKetuaAuditor();
        $auditorId = $bisaLihatSemua ? null : $u->auditor()->value('id');

        // Query dasar (scope auditor + periode) — dipakai ulang untuk daftar, stat, & chip tipe.
        $base = fn() => AmiJadwal::query()
            ->when($auditorId !== null, fn($q) => $q->where(fn($w) => $w
                ->where('lead_auditor_id', $auditorId)
                ->orWhereHas('auditors', fn($a) => $a->where('auditors.id', $auditorId))))
            ->when($this->periode, fn($q) => $q->where('ami_periode_id', $this->periode))
            ->when($this->search, fn($q) => $q->whereHas('auditiUnit', fn($qq) => $qq->where('nama_unit', 'like', "%{$this->search}%")));

        $jadwals = $base()
            ->with(['periode', 'auditiUnit', 'leadAuditor.user', 'auditors.user',
                    'checklists:id,ami_jadwal_id,standar_mutu_id,status_pemenuhan'])
            ->when($this->filterStatus, fn($q) => $q->where('status', $this->filterStatus))
            ->when($this->filterTahap, fn($q) => $q->where('tahap', $this->filterTahap))
            ->orderBy('tanggal_pelaksanaan')
            ->orderBy('jam_mulai')
            ->paginate(15);

        // Hitungan status (kartu statistik) — lintas-filter: ikut tahap, TIDAK ikut status.
        $statusCounts = (clone ($base()))
            ->when($this->filterTahap, fn($q) => $q->where('tahap', $this->filterTahap))
            ->selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status');
        $statCards = [
            ['key' => '',            'label' => 'TOTAL JADWAL', 'value' => (int) $statusCounts->sum(), 'accent' => '#1E4699', 'valColor' => '#1F2C44'],
            ['key' => 'selesai',     'label' => 'SELESAI',      'value' => (int) ($statusCounts['selesai'] ?? 0),     'accent' => '#18A24D', 'valColor' => '#137A3A'],
            ['key' => 'berlangsung', 'label' => 'BERLANGSUNG',  'value' => (int) ($statusCounts['berlangsung'] ?? 0), 'accent' => '#F5821F', 'valColor' => '#C65A0C'],
            ['key' => 'terjadwal',   'label' => 'TERJADWAL',    'value' => (int) ($statusCounts['terjadwal'] ?? 0),   'accent' => '#2A5BD7', 'valColor' => '#1D4ED8'],
        ];

        // Hitungan tahap (chip TIPE) — lintas-filter: ikut status, TIDAK ikut tahap.
        $tahapCounts = (clone ($base()))
            ->when($this->filterStatus, fn($q) => $q->where('status', $this->filterStatus))
            ->selectRaw('tahap, COUNT(*) c')->groupBy('tahap')->pluck('c', 'tahap');
        $tahapChips = [
            ['key' => '',          'label' => 'Semua',     'count' => (int) $tahapCounts->sum()],
            ['key' => 'kepatuhan', 'label' => 'Kepatuhan', 'count' => (int) ($tahapCounts['kepatuhan'] ?? 0)],
            ['key' => 'kecukupan', 'label' => 'Kecukupan', 'count' => (int) ($tahapCounts['kecukupan'] ?? 0)],
        ];

        // Progres "% checklist dinilai" per baris halaman ini (dibatasi scope standar jadwal).
        $progress = [];
        foreach ($jadwals as $j) {
            $scope = $j->scope_standar_ids ?? [];
            $items = empty($scope) ? $j->checklists : $j->checklists->whereIn('standar_mutu_id', $scope);
            $total = $items->count();
            $dinilai = $items->where('status_pemenuhan', '!=', 'belum_dinilai')->count();
            $progress[$j->id] = ['total' => $total, 'pct' => $total > 0 ? (int) round($dinilai / $total * 100) : 0];
        }

        $allJadwalsInPeriode = collect();
        if ($this->viewMode === 'calendar' && $this->periode) {
            $allJadwalsInPeriode = AmiJadwal::with(['auditiUnit', 'leadAuditor.user'])
                ->where('ami_periode_id', $this->periode)
                ->when($auditorId !== null, fn($q) => $q->where(fn($w) => $w
                    ->where('lead_auditor_id', $auditorId)
                    ->orWhereHas('auditors', fn($a) => $a->where('auditors.id', $auditorId))))
                ->when($this->filterStatus, fn($q) => $q->where('status', $this->filterStatus))
                ->get()
                ->groupBy(fn($j) => $j->tanggal_pelaksanaan->format('Y-m-d'));
        }

        $periodes = AmiPeriode::orderByDesc('tanggal_mulai')->get();
        $selectedPeriode = $this->periode ? AmiPeriode::find($this->periode) : null;

        // Unit Kerja aktif (non-Universitas) yang belum punya jadwal audit sama sekali di periode ini —
        // hanya berguna/relevan bagi yang berwenang plotting/lihat semua (Ketua & pengelola).
        $unitsBelumJadwal = collect();
        if ($bisaLihatSemua && $this->periode) {
            $auditiIds = AmiJadwal::where('ami_periode_id', $this->periode)->pluck('auditi_unit_id');
            $unitsBelumJadwal = \App\Models\UnitKerja::where('is_active', true)
                ->where('tipe_unit', '!=', 'universitas')
                ->whereNotIn('id', $auditiIds)
                ->orderBy('tipe_unit')->orderBy('nama_unit')
                ->get()
                ->groupBy('tipe_unit');
        }

        return view('livewire.ami.jadwal.index', compact(
            'jadwals', 'allJadwalsInPeriode', 'periodes', 'selectedPeriode',
            'statCards', 'tahapChips', 'progress', 'unitsBelumJadwal', 'bisaLihatSemua'
        ));
    }
}
