<?php

namespace App\Livewire\Akreditasi\Proses;

use App\Models\LedSection;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class LedEditor extends Component
{
    public LedSection $section;

    public string $bab = '';
    public string $sub_bab = '';
    public string $judul = '';
    public string $konten_rich_text = '';

    public function mount(LedSection $section): void
    {
        $section->loadMissing('proses');
        abort_unless(auth()->user()->canManageAkreditasiProdi($section->proses->program_studi_id), 403);
        $this->section = $section->load('proses.programStudi');
        $this->bab     = $section->bab;
        $this->sub_bab = $section->sub_bab ?? '';
        $this->judul   = $section->judul;
        $this->konten_rich_text = $section->konten_rich_text ?? '';
    }

    public function save(string $konten)
    {
        abort_unless(auth()->user()->canManageAkreditasiProdi($this->section->proses->program_studi_id), 403);
        $this->konten_rich_text = \App\Support\RichText::clean($konten);
        $this->validate([
            'bab'   => 'required|string|max:20',
            'judul' => 'required|string|max:255',
            'sub_bab' => 'nullable|string|max:50',
        ]);

        $this->section->update([
            'bab'              => $this->bab,
            'sub_bab'          => $this->sub_bab ?: null,
            'judul'            => $this->judul,
            'konten_rich_text' => $this->konten_rich_text,
            'last_edited_by'   => auth()->id(),
            'last_edited_at'   => now(),
        ]);

        session()->flash('success', 'Bagian LED disimpan.');
        return redirect()->route('akreditasi.proses.show', ['proses' => $this->section->akreditasi_proses_id]) . '?tab=led';
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.akreditasi.proses.led-editor');
    }
}
