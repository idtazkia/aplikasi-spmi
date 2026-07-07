<?php

namespace App\Livewire\DokumenMutu\Manual;

use App\Models\ManualSpmi;
use App\Models\UnitKerja;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public string $search       = '';
    public string $filterUnit   = '';
    public string $filterStatus = '';

    public bool $showCreateModal = false;
    public string $newJudul      = '';
    public string $newNoDokumen  = '';
    public ?int   $newUnitKerjaId = null;
    public string $newRuangLingkup = '';
    public ?string $newTanggalTerbit = null;
    public ?string $newTanggalBerlaku = null;

    public bool $showDeleteModal = false;
    public ?int $deletingId      = null;
    public string $deletingName  = '';

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingFilterUnit(): void { $this->resetPage(); }
    public function updatingFilterStatus(): void { $this->resetPage(); }

    public function openCreate(): void
    {
        abort_unless(auth()->user()->can('dokumen.manage'), 403);
        $this->resetValidation();
        $this->reset(['newJudul', 'newNoDokumen', 'newUnitKerjaId', 'newRuangLingkup', 'newTanggalTerbit', 'newTanggalBerlaku']);
        $this->newUnitKerjaId    = auth()->user()->unit_kerja_id;
        $this->newTanggalTerbit  = now()->format('Y-m-d');
        $this->newTanggalBerlaku = now()->format('Y-m-d');
        $this->showCreateModal = true;
    }

    public function create(): void
    {
        $u = auth()->user();
        abort_unless($u->can('dokumen.manage'), 403);
        if (!$u->isInstitutionalManager()) {
            $this->newUnitKerjaId = $u->unit_kerja_id;
        }
        $this->validate([
            'newJudul'           => 'required|string|max:255',
            'newNoDokumen'       => 'required|string|max:100|unique:manual_spmis,no_dokumen',
            'newUnitKerjaId'     => 'required|exists:unit_kerjas,id',
            'newRuangLingkup'    => 'required|string|max:2000',
            'newTanggalTerbit'   => 'required|date',
            'newTanggalBerlaku'  => 'required|date|after_or_equal:newTanggalTerbit',
        ]);

        $m = ManualSpmi::create([
            'judul'           => $this->newJudul,
            'no_dokumen'      => $this->newNoDokumen,
            'unit_kerja_id'   => $this->newUnitKerjaId,
            'ruang_lingkup'   => $this->newRuangLingkup,
            'tanggal_terbit'  => $this->newTanggalTerbit,
            'tanggal_berlaku' => $this->newTanggalBerlaku,
            'status'          => 'draft',
            'versi'           => '1.0',
            'created_by'      => auth()->id(),
        ]);

        session()->flash('success', "Manual \"{$this->newJudul}\" berhasil dibuat. Silakan edit tahapan PPEPP.");
        $this->showCreateModal = false;
        $this->redirect(route('dokumen-mutu.manual.show', $m), navigate: true);
    }

    public function confirmDelete(int $id): void
    {
        $m = ManualSpmi::findOrFail($id);
        abort_unless(auth()->user()->canManageDokumenUnit($m->unit_kerja_id), 403);
        $this->deletingId   = $id;
        $this->deletingName = $m->judul;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        if ($this->deletingId) {
            $m = ManualSpmi::findOrFail($this->deletingId);
            abort_unless(auth()->user()->canManageDokumenUnit($m->unit_kerja_id), 403);
            $m->delete();
            session()->flash('success', "Manual \"{$this->deletingName}\" berhasil dihapus.");
        }
        $this->showDeleteModal = false;
        $this->deletingId = null;
    }

    public function render(): \Illuminate\View\View
    {
        $manuals = ManualSpmi::with(['unitKerja', 'creator'])
            ->when($this->search, fn($q) => $q->where(function ($qq) {
                $qq->where('judul', 'like', "%{$this->search}%")
                   ->orWhere('no_dokumen', 'like', "%{$this->search}%");
            }))
            ->when($this->filterUnit, fn($q) => $q->where('unit_kerja_id', $this->filterUnit))
            ->when($this->filterStatus, fn($q) => $q->where('status', $this->filterStatus))
            ->orderByDesc('tanggal_terbit')
            ->paginate(15);

        $unitKerjas = UnitKerja::where('is_active', true)->orderBy('nama_unit')->get();

        // Dropdown unit pada form "Tambah" dibatasi ke lingkup pengguna; filter daftar tetap penuh.
        $scopeUnits = auth()->user()->isInstitutionalManager() ? null : (auth()->user()->accessibleUnitIds() ?? []);
        $formUnitKerjas = $scopeUnits === null
            ? $unitKerjas
            : $unitKerjas->whereIn('id', array_map('intval', $scopeUnits))->values();

        return view('livewire.dokumen-mutu.manual.index', compact('manuals', 'unitKerjas', 'formUnitKerjas'));
    }
}
