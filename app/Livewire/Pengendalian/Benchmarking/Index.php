<?php

namespace App\Livewire\Pengendalian\Benchmarking;

use App\Models\Benchmarking;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public string $search       = '';
    public string $filterJenis  = '';
    public string $filterStatus = '';

    public bool $showDeleteModal = false;
    public ?int $deletingId      = null;
    public string $deletingName  = '';

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingFilterJenis(): void { $this->resetPage(); }
    public function updatingFilterStatus(): void { $this->resetPage(); }

    public function confirmDelete(int $id): void
    {
        abort_unless(auth()->user()->can('pengendalian.manage'), 403);
        $b = Benchmarking::findOrFail($id);
        $this->deletingId   = $id;
        $this->deletingName = $b->judul;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        abort_unless(auth()->user()->can('pengendalian.manage'), 403);
        if ($this->deletingId) {
            Benchmarking::findOrFail($this->deletingId)->delete();
            session()->flash('success', "Benchmarking \"{$this->deletingName}\" dihapus.");
        }
        $this->showDeleteModal = false;
        $this->deletingId = null;
    }

    public function render(): \Illuminate\View\View
    {
        $items = Benchmarking::with(['standarMutu', 'creator', 'laporanDokumen'])
            ->when($this->search, fn($q) => $q->where(function ($qq) {
                $qq->where('judul', 'like', "%{$this->search}%")
                   ->orWhere('nama_pt_pembanding', 'like', "%{$this->search}%");
            }))
            ->when($this->filterJenis, fn($q) => $q->where('jenis_pt', $this->filterJenis))
            ->when($this->filterStatus, fn($q) => $q->where('status', $this->filterStatus))
            ->orderByDesc('tanggal_pelaksanaan')
            ->paginate(15);

        $stats = [
            'total'      => Benchmarking::count(),
            'terlaksana' => Benchmarking::where('status', 'terlaksana')->count(),
            'selesai'    => Benchmarking::where('status', 'selesai')->count(),
        ];

        return view('livewire.pengendalian.benchmarking.index', compact('items', 'stats'));
    }
}
