<?php

namespace App\Livewire\Approval\Request;

use App\Models\ApprovalRequest;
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

    #[Url(as: 'status')]
    public string $status = '';

    #[Url(as: 'tab')]
    public string $tab = 'inbox'; // inbox, mine, all

    public function updating(): void
    {
        $this->resetPage();
    }

    public function setTab(string $tab): void
    {
        $this->tab = $tab;
        $this->resetPage();
    }

    public function render(): \Illuminate\View\View
    {
        $user = auth()->user();
        $query = ApprovalRequest::with(['workflow', 'submitter', 'target']);

        if ($this->tab === 'inbox') {
            // Hanya request in_review yang bisa di-act oleh user
            $query->where('status', 'in_review')
                ->whereHas('workflow.steps', function ($q) use ($user) {
                    $q->whereColumn('approval_workflow_steps.urutan', 'approval_requests.current_step_urutan')
                      ->where(function ($qq) use ($user) {
                          $qq->where('approver_user_id', $user->id);
                          foreach ($user->roles->pluck('name') as $role) {
                              $qq->orWhere('role_required', $role);
                          }
                      });
                });
        } elseif ($this->tab === 'mine') {
            $query->where('submitted_by', $user->id);
        }

        if ($this->search !== '') {
            $query->where(function ($q) {
                $q->where('judul', 'like', "%{$this->search}%")
                  ->orWhere('deskripsi', 'like', "%{$this->search}%");
            });
        }
        if ($this->status !== '') {
            $query->where('status', $this->status);
        }

        $requests = $query->orderByDesc('created_at')->paginate(15);

        $tabCounts = [
            'inbox' => ApprovalRequest::where('status', 'in_review')
                ->whereHas('workflow.steps', function ($q) use ($user) {
                    $q->whereColumn('approval_workflow_steps.urutan', 'approval_requests.current_step_urutan')
                      ->where(function ($qq) use ($user) {
                          $qq->where('approver_user_id', $user->id);
                          foreach ($user->roles->pluck('name') as $role) {
                              $qq->orWhere('role_required', $role);
                          }
                      });
                })->count(),
            'mine'  => ApprovalRequest::where('submitted_by', $user->id)->count(),
            'all'   => ApprovalRequest::count(),
        ];

        $stats = [
            'in_review' => ApprovalRequest::where('status', 'in_review')->count(),
            'approved'  => ApprovalRequest::where('status', 'approved')->count(),
            'rejected'  => ApprovalRequest::where('status', 'rejected')->count(),
            'draft'     => ApprovalRequest::where('status', 'draft')->count(),
        ];

        return view('livewire.approval.request.index', compact('requests', 'tabCounts', 'stats'));
    }
}
