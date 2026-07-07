<?php

namespace App\Livewire\Pengendalian\Rtm;

use App\Models\Rtm;
use App\Models\TahunAkademik;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public string $search       = '';
    public string $filterStatus = '';
    public string $filterTa     = '';

    public bool $showDeleteModal = false;
    public ?int $deletingId      = null;
    public string $deletingName  = '';

    public function mount(): void
    {
        // Default filter ke tahun akademik aktif
        $this->filterTa = (string) (TahunAkademik::aktif()?->id ?? '');
    }

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingFilterStatus(): void { $this->resetPage(); }
    public function updatingFilterTa(): void { $this->resetPage(); }

    public function confirmDelete(int $id): void
    {
        abort_unless(auth()->user()->can('pengendalian.manage'), 403);
        $r = Rtm::findOrFail($id);
        $this->deletingId   = $id;
        $this->deletingName = $r->nama;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        abort_unless(auth()->user()->can('pengendalian.manage'), 403);
        if ($this->deletingId) {
            Rtm::findOrFail($this->deletingId)->delete();
            session()->flash('success', "RTM \"{$this->deletingName}\" dihapus.");
        }
        $this->showDeleteModal = false;
        $this->deletingId = null;
    }

    public function render(): \Illuminate\View\View
    {
        $rtms = Rtm::with(['tahunAkademik', 'pemimpinRapat'])
            ->withCount(['pesertas', 'keputusans', 'keputusans as keputusans_closed_count' => fn($q) => $q->where('status_tindak_lanjut', 'closed')])
            ->when($this->search, fn($q) => $q->where('nama', 'like', "%{$this->search}%"))
            ->when($this->filterStatus, fn($q) => $q->where('status', $this->filterStatus))
            ->when($this->filterTa, fn($q) => $q->where('tahun_akademik_id', $this->filterTa))
            ->orderByDesc('tanggal')
            ->paginate(15);

        $tahunAkademiks = TahunAkademik::orderByDesc('tahun_mulai')->orderBy('semester')->get();

        $stats = [
            'total'         => Rtm::count(),
            'rencana'       => Rtm::where('status', 'rencana')->count(),
            'terlaksana'    => Rtm::where('status', 'terlaksana')->count(),
            'selesai'       => Rtm::where('status', 'selesai')->count(),
        ];

        return view('livewire.pengendalian.rtm.index', compact('rtms', 'tahunAkademiks', 'stats'));
    }
}
