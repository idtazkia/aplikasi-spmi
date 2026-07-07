<?php

namespace App\Livewire\Approval\Workflow;

use App\Models\ApprovalWorkflow;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'aktif')]
    public string $statusFilter = '';

    public function updating(): void
    {
        $this->resetPage();
    }

    public function toggleAktif(int $id): void
    {
        $wf = ApprovalWorkflow::find($id);
        if ($wf) {
            $wf->update(['aktif' => !$wf->aktif]);
            session()->flash('success', "Workflow '{$wf->nama}' " . ($wf->aktif ? 'diaktifkan' : 'dinonaktifkan'));
        }
    }

    public function delete(int $id): void
    {
        $wf = ApprovalWorkflow::find($id);
        if (!$wf) return;
        if ($wf->requests()->whereIn('status', ['in_review', 'draft'])->exists()) {
            session()->flash('error', 'Tidak bisa hapus: ada request aktif menggunakan workflow ini.');
            return;
        }
        $wf->delete();
        session()->flash('success', 'Workflow dihapus.');
    }

    public function render(): \Illuminate\View\View
    {
        $query = ApprovalWorkflow::query()->withCount(['steps', 'requests']);

        if ($this->search !== '') {
            $query->where(function ($q) {
                $q->where('nama', 'like', "%{$this->search}%")
                  ->orWhere('kode', 'like', "%{$this->search}%");
            });
        }
        if ($this->statusFilter !== '') {
            $query->where('aktif', $this->statusFilter === '1');
        }

        $workflows = $query->orderBy('nama')->paginate(15);

        $stats = [
            'total'  => ApprovalWorkflow::count(),
            'aktif'  => ApprovalWorkflow::where('aktif', true)->count(),
            'requests_open' => \App\Models\ApprovalRequest::where('status', 'in_review')->count(),
            'requests_done' => \App\Models\ApprovalRequest::where('status', 'approved')->count(),
        ];

        return view('livewire.approval.workflow.index', compact('workflows', 'stats'));
    }
}
