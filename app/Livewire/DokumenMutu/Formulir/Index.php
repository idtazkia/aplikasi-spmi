<?php

namespace App\Livewire\DokumenMutu\Formulir;

use App\Models\FormulirSpmi;
use App\Models\UnitKerja;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public string $search           = '';
    public string $filterKategori   = '';
    public string $filterUnit       = '';

    public bool $showDeleteModal    = false;
    public ?int $deletingId         = null;
    public string $deletingName     = '';

    public array $kategoriOptions = [
        'penetapan'    => 'Penetapan',
        'pelaksanaan'  => 'Pelaksanaan',
        'evaluasi'     => 'Evaluasi',
        'pengendalian' => 'Pengendalian',
        'peningkatan'  => 'Peningkatan',
        'audit'        => 'Audit (AMI)',
        'monitoring'   => 'Monitoring',
        'survei'       => 'Survei',
        'rtm'          => 'Rapat Tinjauan Manajemen',
        'umum'         => 'Umum',
    ];

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingFilterKategori(): void { $this->resetPage(); }
    public function updatingFilterUnit(): void { $this->resetPage(); }

    public function confirmDelete(int $id): void
    {
        $f = FormulirSpmi::findOrFail($id);
        abort_unless(auth()->user()->canManageDokumenUnit($f->unit_kerja_id), 403);
        $this->deletingId   = $id;
        $this->deletingName = $f->nama;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        if ($this->deletingId) {
            $f = FormulirSpmi::findOrFail($this->deletingId);
            abort_unless(auth()->user()->canManageDokumenUnit($f->unit_kerja_id), 403);
            $f->delete();
            session()->flash('success', "Formulir \"{$this->deletingName}\" dihapus.");
        }
        $this->showDeleteModal = false;
        $this->deletingId = null;
    }

    /** Toggle tampil ke publik (halaman /dokumen-publik). */
    public function togglePublik(int $id): void
    {
        $f = FormulirSpmi::findOrFail($id);
        abort_unless(auth()->user()->canManageDokumenUnit($f->unit_kerja_id), 403);
        $f->update(['is_publik' => ! $f->is_publik]);
        session()->flash('success', $f->is_publik ? 'Formulir ditampilkan ke publik.' : 'Formulir disembunyikan dari publik.');
    }

    public function render(): \Illuminate\View\View
    {
        $formulirs = FormulirSpmi::with(['unitKerja', 'document'])
            ->when($this->search, fn($q) => $q->where(function ($qq) {
                $qq->where('nama', 'like', "%{$this->search}%")
                   ->orWhere('kode', 'like', "%{$this->search}%");
            }))
            ->when($this->filterKategori, fn($q) => $q->where('kategori', $this->filterKategori))
            ->when($this->filterUnit, fn($q) => $q->where('unit_kerja_id', $this->filterUnit))
            ->orderBy('kategori')->orderBy('kode')
            ->paginate(20);

        $unitKerjas = UnitKerja::where('is_active', true)->orderBy('nama_unit')->get();

        return view('livewire.dokumen-mutu.formulir.index', compact('formulirs', 'unitKerjas'));
    }
}
