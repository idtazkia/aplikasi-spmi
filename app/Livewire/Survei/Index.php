<?php

namespace App\Livewire\Survei;

use App\Models\SurveiTemplate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public string $search       = '';
    public string $filterTarget = '';
    public string $filterStatus = '';

    public bool $showDeleteModal = false;
    public ?int $deletingId = null;
    public string $deletingName = '';

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingFilterTarget(): void { $this->resetPage(); }
    public function updatingFilterStatus(): void { $this->resetPage(); }

    public function confirmDelete(int $id): void
    {
        abort_unless(auth()->user()->can('survei.manage'), 403);
        $t = SurveiTemplate::findOrFail($id);
        $this->deletingId = $id;
        $this->deletingName = $t->nama;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        abort_unless(auth()->user()->can('survei.manage'), 403);
        if ($this->deletingId) {
            SurveiTemplate::findOrFail($this->deletingId)->delete();
            session()->flash('success', 'Survei dihapus.');
        }
        $this->showDeleteModal = false;
        $this->deletingId = null;
    }

    public function toggleStatus(int $id): void
    {
        abort_unless(auth()->user()->can('survei.manage'), 403);
        $t = SurveiTemplate::findOrFail($id);
        $newStatus = match ($t->status) {
            'draft' => 'aktif',
            'aktif' => 'tutup',
            'tutup' => 'aktif',
            default => 'aktif',
        };
        $t->update(['status' => $newStatus]);
        session()->flash('success', "Status diubah ke {$newStatus}.");
    }

    public function render(): \Illuminate\View\View
    {
        $templates = SurveiTemplate::with('tahunAkademik')
            ->withCount(['pertanyaans', 'respons', 'respons as completed_count' => fn($q) => $q->whereNotNull('completed_at')])
            ->when($this->search, fn($q) => $q->where('nama', 'like', "%{$this->search}%"))
            ->when($this->filterTarget, fn($q) => $q->where('target_responden', $this->filterTarget))
            ->when($this->filterStatus, fn($q) => $q->where('status', $this->filterStatus))
            ->orderByDesc('created_at')
            ->paginate(15);

        $stats = [
            'total'  => SurveiTemplate::count(),
            'draft'  => SurveiTemplate::where('status', 'draft')->count(),
            'aktif'  => SurveiTemplate::where('status', 'aktif')->count(),
            'tutup'  => SurveiTemplate::where('status', 'tutup')->count(),
        ];

        return view('livewire.survei.index', compact('templates', 'stats'));
    }
}
