<?php

namespace App\Livewire\DokumenMutu\Kebijakan;

use App\Models\KebijakanSpmi;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Show extends Component
{
    public KebijakanSpmi $kebijakan;

    public function mount(KebijakanSpmi $kebijakan): void
    {
        $this->kebijakan = $kebijakan->load(['unitKerja', 'creator', 'approver', 'document']);
    }

    public function submitForReview(): void
    {
        abort_unless(auth()->user()->canManageDokumenUnit($this->kebijakan->unit_kerja_id), 403);
        $this->kebijakan->update(['status' => 'review']);
        $this->kebijakan = $this->kebijakan->fresh(['unitKerja', 'creator', 'approver', 'document']);
        session()->flash('success', 'Kebijakan diajukan untuk direview.');
    }

    public function approve(): void
    {
        abort_unless(auth()->user()->canApproveDokumen(), 403);
        $this->kebijakan->update([
            'status'      => 'approved',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);
        $this->kebijakan = $this->kebijakan->fresh(['unitKerja', 'creator', 'approver', 'document']);
        session()->flash('success', 'Kebijakan disetujui.');
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.dokumen-mutu.kebijakan.show');
    }
}
