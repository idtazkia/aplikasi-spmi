<?php

namespace App\Livewire\Pengendalian\RevisiStandar;

use App\Models\StandarRevisiRequest;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public string $search       = '';
    public string $filterStatus = '';

    public bool $showDeleteModal = false;
    public ?int $deletingId      = null;
    public string $deletingName  = '';

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingFilterStatus(): void { $this->resetPage(); }

    public function confirmDelete(int $id): void
    {
        abort_unless(auth()->user()->can('pengendalian.manage'), 403);
        $r = StandarRevisiRequest::findOrFail($id);
        $this->deletingId   = $id;
        $this->deletingName = $r->judul;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        abort_unless(auth()->user()->can('pengendalian.manage'), 403);
        if ($this->deletingId) {
            StandarRevisiRequest::findOrFail($this->deletingId)->delete();
            session()->flash('success', "Usulan dihapus.");
        }
        $this->showDeleteModal = false;
        $this->deletingId = null;
    }

    public function render(): \Illuminate\View\View
    {
        $requests = StandarRevisiRequest::with(['standarMutu', 'pemohon', 'reviewer', 'approver'])
            ->when($this->search, fn($q) => $q->where('judul', 'like', "%{$this->search}%"))
            ->when($this->filterStatus, fn($q) => $q->where('status', $this->filterStatus))
            ->orderByDesc('created_at')
            ->paginate(15);

        $stats = [
            'total'      => StandarRevisiRequest::count(),
            'diajukan'   => StandarRevisiRequest::where('status', 'diajukan')->count(),
            'review'     => StandarRevisiRequest::where('status', 'review')->count(),
            'approved'   => StandarRevisiRequest::where('status', 'approved')->count(),
            'diterapkan' => StandarRevisiRequest::where('status', 'diterapkan')->count(),
        ];

        return view('livewire.pengendalian.revisi-standar.index', compact('requests', 'stats'));
    }
}
