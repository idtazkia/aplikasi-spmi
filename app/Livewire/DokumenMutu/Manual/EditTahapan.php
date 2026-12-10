<?php

namespace App\Livewire\DokumenMutu\Manual;

use App\Models\ManualSpmi;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class EditTahapan extends Component
{
    public ManualSpmi $manual;
    public string $tahapan = '';
    public string $content = '';

    protected array $allowedTahapan = ['penetapan', 'pelaksanaan', 'evaluasi', 'pengendalian', 'peningkatan'];

    public function mount(ManualSpmi $manual, string $tahapan): void
    {
        if (!in_array($tahapan, $this->allowedTahapan, true)) {
            abort(404);
        }
        abort_unless(auth()->user()->canManageDokumenUnit($manual->unit_kerja_id), 403);
        $this->manual  = $manual->load(['unitKerja', 'creator', 'approver', 'document']);
        $this->tahapan = $tahapan;
        $this->content = $this->manual->{'tahapan_' . $tahapan} ?? '';
    }

    public function save(string $quillContent)
    {
        abort_unless(auth()->user()->canManageDokumenUnit($this->manual->unit_kerja_id), 403);
        if (!in_array($this->tahapan, $this->allowedTahapan, true)) {
            return;
        }

        $this->content = \App\Support\RichText::clean($quillContent);

        $this->validate([
            'tahapan' => 'required|in:penetapan,pelaksanaan,evaluasi,pengendalian,peningkatan',
            'content' => 'nullable|string',
        ]);

        $this->manual->update([
            'tahapan_' . $this->tahapan => $this->content,
        ]);

        session()->flash('success', 'Tahapan ' . ucfirst($this->tahapan) . ' berhasil disimpan.');
        return redirect()->route('dokumen-mutu.manual.show', $this->manual);
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.dokumen-mutu.manual.edit-tahapan');
    }
}
