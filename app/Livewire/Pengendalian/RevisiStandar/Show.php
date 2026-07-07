<?php

namespace App\Livewire\Pengendalian\RevisiStandar;

use App\Models\StandarRevisiRequest;
use App\Services\StandarRevisiService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Show extends Component
{
    public StandarRevisiRequest $request;

    public bool $showActionModal = false;
    public string $actionType    = ''; // submit_review|approve|reject|revisi_lagi|apply
    public string $actionCatatan = '';

    public function mount(StandarRevisiRequest $request): void
    {
        $this->request = $request->load(['standarMutu', 'pemohon', 'reviewer', 'approver', 'snapshotVersi']);
    }

    public function openAction(string $type): void
    {
        abort_unless(auth()->user()->can('pengendalian.manage'), 403);
        $this->resetValidation();
        $this->actionType = $type;
        $this->actionCatatan = '';
        $this->showActionModal = true;
    }

    public function executeAction(StandarRevisiService $service)
    {
        abort_unless(auth()->user()->can('pengendalian.manage'), 403);
        $this->validate([
            'actionType' => 'required|in:submit_review,approve,reject,revisi_lagi,apply',
            'actionCatatan' => 'nullable|string|max:2000',
        ]);

        match ($this->actionType) {
            'submit_review' => $this->request->update(['status' => 'review']),
            'approve'       => $this->request->update([
                'status'           => 'approved',
                'approver_id'      => auth()->id(),
                'catatan_approver' => $this->actionCatatan ?: null,
                'approved_at'      => now(),
            ]),
            'reject'        => $this->request->update([
                'status'           => 'rejected',
                'reviewer_id'      => auth()->id(),
                'catatan_reviewer' => $this->actionCatatan ?: null,
                'reviewed_at'      => now(),
            ]),
            'revisi_lagi'   => $this->request->update([
                'status'           => 'revisi_lagi',
                'reviewer_id'      => auth()->id(),
                'catatan_reviewer' => $this->actionCatatan ?: null,
                'reviewed_at'      => now(),
            ]),
            'apply'         => $service->apply($this->request),
        };

        $this->request = $this->request->fresh(['standarMutu', 'pemohon', 'reviewer', 'approver', 'snapshotVersi']);
        session()->flash('success', 'Aksi berhasil dilakukan.');
        $this->showActionModal = false;
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.pengendalian.revisi-standar.show');
    }
}
