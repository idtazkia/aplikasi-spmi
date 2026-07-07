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
    public string $viewMode     = 'list'; // list | calendar

    public bool $showDeleteModal = false;
    public ?int $deletingId      = null;
    public string $deletingName  = '';

    public function mount(): void
    {
        if (! $this->periode) {
            $this->periode = AmiPeriode::where('status', 'aktif')->orderByDesc('tanggal_mulai')->value('id');
        }
    }

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingFilterStatus(): void { $this->resetPage(); }
    public function updatingPeriode(): void { $this->resetPage(); }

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
        $auditorId = $u->canPlanAmi() ? null : $u->auditor()->value('id');

        $jadwals = AmiJadwal::with(['periode', 'auditiUnit', 'leadAuditor.user', 'auditors.user'])
            ->when($auditorId !== null, fn($q) => $q->where(fn($w) => $w
                ->where('lead_auditor_id', $auditorId)
                ->orWhereHas('auditors', fn($a) => $a->where('auditors.id', $auditorId))))
            ->when($this->periode, fn($q) => $q->where('ami_periode_id', $this->periode))
            ->when($this->search, fn($q) => $q->whereHas('auditiUnit', fn($qq) => $qq->where('nama_unit', 'like', "%{$this->search}%")))
            ->when($this->filterStatus, fn($q) => $q->where('status', $this->filterStatus))
            ->orderBy('tanggal_pelaksanaan')
            ->orderBy('jam_mulai')
            ->paginate(15);

        $allJadwalsInPeriode = collect();
        if ($this->viewMode === 'calendar' && $this->periode) {
            $allJadwalsInPeriode = AmiJadwal::with(['auditiUnit', 'leadAuditor.user'])
                ->where('ami_periode_id', $this->periode)
                ->when($this->filterStatus, fn($q) => $q->where('status', $this->filterStatus))
                ->get()
                ->groupBy(fn($j) => $j->tanggal_pelaksanaan->format('Y-m-d'));
        }

        $periodes = AmiPeriode::orderByDesc('tanggal_mulai')->get();
        $selectedPeriode = $this->periode ? AmiPeriode::find($this->periode) : null;

        return view('livewire.ami.jadwal.index', compact(
            'jadwals', 'allJadwalsInPeriode', 'periodes', 'selectedPeriode'
        ));
    }
}
