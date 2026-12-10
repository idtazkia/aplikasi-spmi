<?php

namespace App\Livewire\Approval\Request;

use App\Models\ApprovalRequest;
use App\Services\ApprovalService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Show extends Component
{
    public ApprovalRequest $request;

    public bool $showActionModal = false;
    public string $actionType = ''; // approve, reject, request_revision
    public string $komentar = '';

    public function mount(ApprovalRequest $request): void
    {
        $request->load(['workflow.steps', 'submitter', 'actions.actor', 'actions.step', 'target']);
        abort_unless($request->canBeViewedBy(auth()->user()), 403);
        $this->request = $request;
    }

    public function openAction(string $type): void
    {
        $this->actionType = $type;
        $this->komentar = '';
        $this->showActionModal = true;
    }

    public function submitDraft(): void
    {
        if ($this->request->status !== 'draft') return;
        if ($this->request->submitted_by !== auth()->id() && !auth()->user()->hasAnyRole(['admin', 'lpm'])) {
            session()->flash('error', 'Hanya pengaju yang dapat submit.');
            return;
        }
        app(ApprovalService::class)->submit($this->request);
        $this->request = $this->request->fresh(['workflow.steps', 'submitter', 'actions.actor', 'actions.step', 'target']);
        session()->flash('success', 'Permohonan dikirim untuk review.');
    }

    public function executeAction(): void
    {
        $this->validate([
            'komentar' => $this->actionType === 'approve' ? 'nullable|string|max:2000' : 'required|string|max:2000',
        ]);

        $service = app(ApprovalService::class);
        $user = auth()->user();

        try {
            match($this->actionType) {
                'approve'          => $service->approve($this->request, $user, $this->komentar ?: null),
                'reject'           => $service->reject($this->request, $user, $this->komentar),
                'request_revision' => $service->requestRevision($this->request, $user, $this->komentar),
                default            => null,
            };
            session()->flash('success', 'Aksi berhasil.');
        } catch (\DomainException $e) {
            session()->flash('error', $e->getMessage());
        }

        $this->showActionModal = false;
        $this->komentar = '';
        $this->request = $this->request->fresh(['workflow.steps', 'submitter', 'actions.actor', 'actions.step', 'target']);
    }

    public function cancelRequest(): void
    {
        try {
            app(ApprovalService::class)->cancel($this->request, auth()->user(), 'Dibatalkan oleh pengaju.');
            session()->flash('success', 'Permohonan dibatalkan.');
            $this->request = $this->request->fresh(['workflow.steps', 'submitter', 'actions.actor', 'actions.step', 'target']);
        } catch (\DomainException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.approval.request.show');
    }
}
