<?php

namespace App\Livewire\DokumenMutu\Manual;

use App\Models\ManualSpmi;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Show extends Component
{
    public ManualSpmi $manual;

    public string $activeTab = 'penetapan'; // penetapan|pelaksanaan|evaluasi|pengendalian|peningkatan|info

    public function mount(ManualSpmi $manual): void
    {
        $this->manual = $manual->load(['unitKerja', 'creator', 'approver', 'document']);
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
    }

    public function submitForReview(): void
    {
        abort_unless(auth()->user()->canManageDokumenUnit($this->manual->unit_kerja_id), 403);
        $this->manual->update(['status' => 'review']);
        $this->manual = $this->manual->fresh(['unitKerja', 'creator', 'approver', 'document']);
        session()->flash('success', 'Manual diajukan untuk direview.');
    }

    public function approve(): void
    {
        abort_unless(auth()->user()->canApproveDokumen(), 403);
        $this->manual->update([
            'status'      => 'approved',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);
        $this->manual = $this->manual->fresh(['unitKerja', 'creator', 'approver', 'document']);
        session()->flash('success', 'Manual disetujui.');
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.dokumen-mutu.manual.show');
    }
}
