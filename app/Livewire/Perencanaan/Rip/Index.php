<?php

namespace App\Livewire\Perencanaan\Rip;

use Livewire\Component;
use Livewire\Attributes\Layout;
use App\Models\Rip;
use App\Models\UnitKerja;
use App\Models\VisiMisiPeriode;

#[Layout('layouts.app')]
class Index extends Component
{
    // Modal state
    public bool $showModal       = false;
    public bool $showDeleteModal = false;
    public ?int $editingId       = null;
    public ?int $deletingId      = null;
    public string $deletingName  = '';
    public bool $heroExpanded    = false;

    // Form fields
    public string $nama               = '';
    public string $tahun_awal         = '';
    public string $tahun_akhir        = '';
    public string $deskripsi          = '';
    public string $target_strategis   = '';
    public ?int   $unit_kerja_id      = null;
    public ?int   $visi_misi_periode_id = null;

    public function openCreate(): void
    {
        abort_unless(auth()->user()->can('rip.manage'), 403);
        $this->resetValidation();
        $this->reset(['editingId', 'nama', 'tahun_awal', 'tahun_akhir', 'deskripsi', 'target_strategis', 'visi_misi_periode_id']);
        $this->unit_kerja_id = auth()->user()->unit_kerja_id;

        // Pre-select the active periode for this unit kerja
        if ($this->unit_kerja_id) {
            $active = VisiMisiPeriode::where('unit_kerja_id', $this->unit_kerja_id)
                ->where('is_active', true)
                ->first();
            $this->visi_misi_periode_id = $active?->id;
        }

        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        abort_unless(auth()->user()->can('rip.manage'), 403);
        $this->resetValidation();
        $rip = Rip::findOrFail($id);
        $this->editingId              = $id;
        $this->nama                   = $rip->nama;
        $this->tahun_awal             = (string) $rip->tahun_awal;
        $this->tahun_akhir            = (string) $rip->tahun_akhir;
        $this->deskripsi              = $rip->deskripsi ?? '';
        $this->target_strategis       = $rip->target_strategis ?? '';
        $this->unit_kerja_id          = $rip->unit_kerja_id;
        $this->visi_misi_periode_id   = $rip->visi_misi_periode_id;
        $this->showModal              = true;
    }

    public function save(): void
    {
        abort_unless(auth()->user()->can('rip.manage'), 403);
        $this->validate([
            'nama'                 => 'required|string|max:255',
            'tahun_awal'           => 'required|digits:4|integer|min:2000|max:2100',
            'tahun_akhir'          => 'required|digits:4|integer|min:2000|max:2100|gte:tahun_awal',
            'unit_kerja_id'        => 'required|exists:unit_kerjas,id',
            'visi_misi_periode_id' => 'nullable|exists:visi_misi_periodes,id',
        ], [
            'nama.required'          => 'Nama RIP wajib diisi.',
            'tahun_awal.required'    => 'Tahun awal wajib diisi.',
            'tahun_akhir.required'   => 'Tahun akhir wajib diisi.',
            'tahun_akhir.gte'        => 'Tahun akhir harus lebih besar atau sama dengan tahun awal.',
            'unit_kerja_id.required' => 'Unit kerja wajib dipilih.',
        ]);

        $data = [
            'nama'                 => $this->nama,
            'tahun_awal'           => (int) $this->tahun_awal,
            'tahun_akhir'          => (int) $this->tahun_akhir,
            'deskripsi'            => $this->deskripsi ?: null,
            'target_strategis'     => $this->target_strategis ?: null,
            'unit_kerja_id'        => $this->unit_kerja_id,
            'visi_misi_periode_id' => $this->visi_misi_periode_id ?: null,
        ];

        if ($this->editingId) {
            Rip::findOrFail($this->editingId)->update($data);
            session()->flash('success', "RIP \"{$this->nama}\" berhasil diperbarui.");
        } else {
            $data['created_by'] = auth()->id();
            Rip::create($data);
            session()->flash('success', "RIP \"{$this->nama}\" berhasil ditambahkan.");
        }

        $this->showModal = false;
        $this->reset(['editingId', 'nama', 'tahun_awal', 'tahun_akhir', 'deskripsi', 'target_strategis', 'visi_misi_periode_id']);
    }

    public function toggleHeroDetail(): void
    {
        $this->heroExpanded = ! $this->heroExpanded;
    }

    public function setActive(int $id): void
    {
        abort_unless(auth()->user()->can('rip.manage'), 403);
        Rip::where('id', '!=', $id)->update(['is_aktif' => false]);
        $rip = Rip::findOrFail($id);
        $rip->update(['is_aktif' => true]);
        session()->flash('success', "\"{$rip->nama}\" dijadikan RIP aktif.");
    }

    public function confirmDelete(int $id): void
    {
        abort_unless(auth()->user()->can('rip.manage'), 403);
        $rip = Rip::findOrFail($id);
        $this->deletingId   = $id;
        $this->deletingName = $rip->nama;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        abort_unless(auth()->user()->can('rip.manage'), 403);
        if ($this->deletingId) {
            $rip = Rip::findOrFail($this->deletingId);
            if ($rip->renstras()->count() > 0) {
                session()->flash('error', "Tidak bisa menghapus — RIP ini masih memiliki Renstra terkait.");
            } else {
                $rip->delete();
                session()->flash('success', "RIP \"{$this->deletingName}\" berhasil dihapus.");
            }
        }
        $this->showDeleteModal = false;
        $this->deletingId = null;
    }

    public function render(): \Illuminate\View\View
    {
        $rips = Rip::with(['unitKerja', 'visiMisiPeriode'])
            ->withCount('renstras')
            ->orderByDesc('tahun_awal')
            ->get();

        $unitKerjas = UnitKerja::orderBy('nama_unit')->get();

        $periodes = VisiMisiPeriode::orderByDesc('is_active')
            ->orderByDesc('tahun_awal')
            ->get();

        $ripAktif  = Rip::where('is_aktif', true)->with(['fases', 'unitKerja', 'visiMisiPeriode'])->first();
        $faseAktif = $ripAktif?->faseAktif();

        return view('livewire.perencanaan.rip.index', compact(
            'rips', 'unitKerjas', 'periodes', 'ripAktif', 'faseAktif'
        ));
    }
}
