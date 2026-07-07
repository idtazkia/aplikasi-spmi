<?php

namespace App\Livewire\Perencanaan\Renstra;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;
use App\Models\Renstra;
use App\Models\Rip;
use App\Models\UnitKerja;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public string $search       = '';
    public string $filterStatus = '';
    public string $filterRip    = '';

    public bool $showModal       = false;
    public bool $showDeleteModal = false;
    public ?int $editingId       = null;
    public ?int $deletingId      = null;
    public string $deletingName  = '';

    public ?int   $rip_id        = null;
    public ?int   $unit_kerja_id = null;
    public string $nama          = '';
    public string $tahun_awal    = '';
    public string $tahun_akhir   = '';
    public string $deskripsi     = '';
    public string $status        = 'draft';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        abort_unless(auth()->user()->can('renstra.manage'), 403);
        $this->resetValidation();
        $this->reset(['editingId', 'rip_id', 'unit_kerja_id', 'nama', 'tahun_awal', 'tahun_akhir', 'deskripsi']);
        $this->status = 'draft';
        $this->unit_kerja_id = auth()->user()->unit_kerja_id;
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $this->resetValidation();
        $r = Renstra::findOrFail($id);
        abort_unless(auth()->user()->canManageRenstraUnit($r->unit_kerja_id), 403);
        $this->editingId     = $id;
        $this->rip_id        = $r->rip_id;
        $this->unit_kerja_id = $r->unit_kerja_id;
        $this->nama          = $r->nama;
        $this->tahun_awal    = (string) $r->tahun_awal;
        $this->tahun_akhir   = (string) $r->tahun_akhir;
        $this->deskripsi     = $r->deskripsi ?? '';
        $this->status        = $r->status;
        $this->showModal     = true;
    }

    public function save(): void
    {
        $u = auth()->user();
        if ($this->editingId) {
            abort_unless($u->canManageRenstraUnit(Renstra::findOrFail($this->editingId)->unit_kerja_id), 403);
        } else {
            abort_unless($u->can('renstra.manage'), 403);
        }
        // Pengelola non-institusi selalu atas nama unitnya sendiri.
        if (!$u->isInstitutionalManager()) {
            $this->unit_kerja_id = $u->unit_kerja_id;
        }

        $this->validate([
            'rip_id'        => 'required|exists:rips,id',
            'unit_kerja_id' => 'required|exists:unit_kerjas,id',
            'nama'          => 'required|string|max:255',
            'tahun_awal'    => 'required|digits:4|integer|min:2000|max:2100',
            'tahun_akhir'   => 'required|digits:4|integer|min:2000|max:2100|gte:tahun_awal',
            'status'        => 'required|in:draft,aktif,selesai',
        ], [
            'rip_id.required'        => 'RIP wajib dipilih.',
            'unit_kerja_id.required' => 'Unit kerja wajib dipilih.',
            'nama.required'          => 'Nama renstra wajib diisi.',
            'tahun_awal.required'    => 'Tahun awal wajib diisi.',
            'tahun_akhir.required'   => 'Tahun akhir wajib diisi.',
            'tahun_akhir.gte'        => 'Tahun akhir harus >= tahun awal.',
        ]);

        $data = [
            'rip_id'        => $this->rip_id,
            'unit_kerja_id' => $this->unit_kerja_id,
            'nama'          => $this->nama,
            'tahun_awal'    => (int) $this->tahun_awal,
            'tahun_akhir'   => (int) $this->tahun_akhir,
            'deskripsi'     => $this->deskripsi ?: null,
            'status'        => $this->status,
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
        $this->reset(['editingId', 'rip_id', 'unit_kerja_id', 'nama', 'tahun_awal', 'tahun_akhir', 'deskripsi']);
        $this->status = 'draft';
    }

    public function confirmDelete(int $id): void
    {
        $r = Renstra::withCount('renops')->findOrFail($id);
        abort_unless(auth()->user()->canManageRenstraUnit($r->unit_kerja_id), 403);
        if ($r->renops_count > 0) {
            session()->flash('error', 'Renstra tidak bisa dihapus karena masih memiliki Renop terkait.');
            return;
        }
        $this->deletingId   = $id;
        $this->deletingName = $r->nama;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        if ($this->deletingId) {
            $r = Renstra::findOrFail($this->deletingId);
            abort_unless(auth()->user()->canManageRenstraUnit($r->unit_kerja_id), 403);
            $r->delete();
            session()->flash('success', "Renstra \"{$this->deletingName}\" berhasil dihapus.");
        }
        $this->showDeleteModal = false;
        $this->deletingId = null;
    }

    public function render(): \Illuminate\View\View
    {
        $scopeUnits = auth()->user()->isInstitutionalManager() ? null : (auth()->user()->accessibleUnitIds() ?? []);

        $renstras = Renstra::with(['rip', 'unitKerja'])
            ->withCount(['sasaranStrategis', 'renops'])
            ->when($scopeUnits !== null, fn($q) => $q->whereIn('unit_kerja_id', $scopeUnits))
            ->when($this->search, fn($q) => $q->where('nama', 'like', "%{$this->search}%"))
            ->when($this->filterStatus, fn($q) => $q->where('status', $this->filterStatus))
            ->when($this->filterRip, fn($q) => $q->where('rip_id', $this->filterRip))
            ->orderByDesc('tahun_awal')
            ->paginate(15);

        $rips          = Rip::orderByDesc('tahun_awal')->get();
        $unitKerjas    = UnitKerja::where('is_active', true)->orderBy('nama_unit')->get();
        if (!auth()->user()->isInstitutionalManager()) {
            $ids = array_map('intval', auth()->user()->accessibleUnitIds() ?? []);
            $unitKerjas = $unitKerjas->whereIn('id', $ids)->values();
        }
        $renstraAktif  = Renstra::with(['rip', 'unitKerja'])
            ->withCount(['sasaranStrategis', 'renops'])
            ->when($scopeUnits !== null, fn($q) => $q->whereIn('unit_kerja_id', $scopeUnits))
            ->where('status', 'aktif')
            ->orderByDesc('tahun_awal')
            ->first();

        return view('livewire.perencanaan.renstra.index', compact('renstras', 'rips', 'unitKerjas', 'renstraAktif'));
    }
}
