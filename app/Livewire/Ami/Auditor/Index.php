<?php

namespace App\Livewire\Ami\Auditor;

use App\Models\Auditor;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public string $search        = '';
    public string $filterStatus  = '';
    public string $filterAktif   = '';

    public bool $showDeleteModal = false;
    public ?int $deletingId      = null;
    public string $deletingName  = '';

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingFilterStatus(): void { $this->resetPage(); }
    public function updatingFilterAktif(): void { $this->resetPage(); }

    public function confirmDelete(int $id): void
    {
        abort_unless(auth()->user()->can('ami.view'), 403);
        $a = Auditor::with('user')->findOrFail($id);
        $this->deletingId   = $id;
        $this->deletingName = $a->user?->nama_lengkap ?? '-';
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        abort_unless(auth()->user()->can('ami.view'), 403);
        if ($this->deletingId) {
            $a = Auditor::with('user')->findOrFail($this->deletingId);
            $a->user?->revokePermissionTo('ami.audit');
            $a->delete();
            session()->flash('success', "Auditor \"{$this->deletingName}\" dihapus.");
        }
        $this->showDeleteModal = false;
        $this->deletingId = null;
    }

    public function render(): \Illuminate\View\View
    {
        $auditors = Auditor::with('user.unitKerja')
            ->withCount(['pelatihans', 'tugasAudit', 'jadwalsAsLead'])
            ->when($this->search, fn($q) => $q->whereHas('user', fn($qq) => $qq->where('nama_lengkap', 'like', "%{$this->search}%")))
            ->when($this->filterStatus, fn($q) => $q->where('status', $this->filterStatus))
            ->when($this->filterAktif !== '', fn($q) => $q->where('aktif', (bool) $this->filterAktif))
            ->orderByDesc('aktif')
            ->orderBy('status')
            ->paginate(15);

        $stats = [
            'total'    => Auditor::count(),
            'aktif'    => Auditor::where('aktif', true)->count(),
            'lead'     => Auditor::where('status', 'lead')->where('aktif', true)->count(),
            'expiring' => Auditor::whereNotNull('masa_berlaku_sertifikat')
                ->whereBetween('masa_berlaku_sertifikat', [now(), now()->addMonths(3)])
                ->count(),
        ];

        return view('livewire.ami.auditor.index', compact('auditors', 'stats'));
    }
}
