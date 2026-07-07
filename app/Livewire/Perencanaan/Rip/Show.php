<?php

namespace App\Livewire\Perencanaan\Rip;

use Livewire\Component;
use Livewire\Attributes\Layout;
use App\Models\Rip;
use App\Models\Renstra;
use App\Models\UnitKerja;

#[Layout('layouts.app')]
class Show extends Component
{
    public Rip $rip;

    // Modal state
    public bool $showModal       = false;
    public bool $showDeleteModal = false;
    public ?int $editingId       = null;
    public ?int $deletingId      = null;
    public string $deletingName  = '';

    // Renstra form fields
    public string $nama        = '';
    public string $tahun_awal  = '';
    public string $tahun_akhir = '';
    public string $deskripsi   = '';
    public string $status      = 'draft';
    public ?int   $unit_kerja_id = null;

    public function mount(Rip $rip): void
    {
        $this->rip = $rip;
    }

    /**
     * RIP adalah dokumen induk institusi; penjabaran Renstra dari halaman ini
     * hanya boleh dikelola pengelola institusi. Unit menyusun Renstra-nya sendiri
     * lewat modul Renstra (yang sudah di-scope per unit).
     */
    private function bisaKelola(): bool
    {
        return auth()->user()->isInstitutionalManager() && auth()->user()->can('renstra.manage');
    }

    public function openCreate(): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->resetValidation();
        $this->reset(['editingId', 'nama', 'tahun_awal', 'tahun_akhir', 'deskripsi']);
        $this->status        = 'draft';
        $this->unit_kerja_id = $this->rip->unit_kerja_id;
        $this->showModal     = true;
    }

    public function openEdit(int $id): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->resetValidation();
        $renstra = Renstra::findOrFail($id);
        $this->editingId      = $id;
        $this->nama           = $renstra->nama;
        $this->tahun_awal     = (string) $renstra->tahun_awal;
        $this->tahun_akhir    = (string) $renstra->tahun_akhir;
        $this->deskripsi      = $renstra->deskripsi ?? '';
        $this->status         = $renstra->status;
        $this->unit_kerja_id  = $renstra->unit_kerja_id;
        $this->showModal      = true;
    }

    public function save(): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->validate([
            'nama'        => 'required|string|max:255',
            'tahun_awal'  => 'required|digits:4|integer|min:2000|max:2100',
            'tahun_akhir' => 'required|digits:4|integer|min:2000|max:2100|gte:tahun_awal',
            'status'      => 'required|in:draft,aktif,selesai',
            'unit_kerja_id' => 'required|exists:unit_kerjas,id',
        ], [
            'nama.required'          => 'Nama Renstra wajib diisi.',
            'tahun_awal.required'    => 'Tahun awal wajib diisi.',
            'tahun_akhir.required'   => 'Tahun akhir wajib diisi.',
            'tahun_akhir.gte'        => 'Tahun akhir harus >= tahun awal.',
            'unit_kerja_id.required' => 'Unit kerja wajib dipilih.',
        ]);

        $data = [
            'rip_id'       => $this->rip->id,
            'nama'         => $this->nama,
            'tahun_awal'   => (int) $this->tahun_awal,
            'tahun_akhir'  => (int) $this->tahun_akhir,
            'deskripsi'    => $this->deskripsi ?: null,
            'status'       => $this->status,
            'unit_kerja_id' => $this->unit_kerja_id,
        ];

        if ($this->editingId) {
            Renstra::findOrFail($this->editingId)->update($data);
            session()->flash('success', "Renstra \"{$this->nama}\" berhasil diperbarui.");
        } else {
            $data['created_by'] = auth()->id();
            Renstra::create($data);
            session()->flash('success', "Renstra \"{$this->nama}\" berhasil ditambahkan.");
        }

        $this->showModal = false;
        $this->reset(['editingId', 'nama', 'tahun_awal', 'tahun_akhir', 'deskripsi']);
    }

    public function confirmDelete(int $id): void
    {
        abort_unless($this->bisaKelola(), 403);
        $renstra = Renstra::findOrFail($id);
        $this->deletingId   = $id;
        $this->deletingName = $renstra->nama;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        abort_unless($this->bisaKelola(), 403);
        if ($this->deletingId) {
            Renstra::findOrFail($this->deletingId)->delete();
            session()->flash('success', "Renstra \"{$this->deletingName}\" berhasil dihapus.");
        }
        $this->showDeleteModal = false;
        $this->deletingId = null;
    }

    public function render(): \Illuminate\View\View
    {
        $renstras   = $this->rip->renstras()->with('unitKerja')->get();
        $unitKerjas = UnitKerja::orderBy('nama_unit')->get();
        $fases      = $this->rip->fases()->get();

        return view('livewire.perencanaan.rip.show', compact('renstras', 'unitKerjas', 'fases'));
    }
}
