<?php

namespace App\Livewire\Admin\Master;

use Livewire\Component;
use Livewire\Attributes\Validate;
use App\Models\UnitKerja;

class UnitKerjaManager extends Component
{
    public string $search = '';

    // Modal state
    public bool $showModal = false;
    public bool $showDeleteModal = false;
    public ?int $editingId = null;
    public ?int $deletingId = null;
    public string $deletingName = '';

    // Form fields
    #[Validate('required|string|max:255', message: 'Nama unit wajib diisi.')]
    public string $nama_unit = '';

    #[Validate('required|in:universitas,wakil_rektor,fakultas,program_studi,upt,lembaga,unit_pendukung', message: 'Tipe unit wajib dipilih.')]
    public string $tipe_unit = '';

    public ?int $parent_id = null;

    #[Validate('nullable|string|max:20')]
    public string $kode = '';

    #[Validate('integer|min:0')]
    public int $urutan = 0;

    public bool $is_active = true;

    public function openCreate(): void
    {
        $this->resetValidation();
        $this->reset(['editingId', 'nama_unit', 'tipe_unit', 'parent_id', 'kode', 'urutan']);
        $this->is_active = true;
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $this->resetValidation();
        $unit = UnitKerja::findOrFail($id);
        $this->editingId = $id;
        $this->nama_unit = $unit->nama_unit;
        $this->tipe_unit = $unit->tipe_unit;
        $this->parent_id = $unit->parent_id;
        $this->kode = $unit->kode ?? '';
        $this->urutan = $unit->urutan ?? 0;
        $this->is_active = (bool) $unit->is_active;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->validate();

        $data = [
            'nama_unit' => $this->nama_unit,
            'tipe_unit' => $this->tipe_unit,
            'parent_id' => $this->parent_id ?: null,
            'kode'      => $this->kode ?: null,
            'urutan'    => $this->urutan,
            'is_active' => $this->is_active,
        ];

        if ($this->editingId) {
            UnitKerja::findOrFail($this->editingId)->update($data);
            session()->flash('success', "Unit kerja \"{$this->nama_unit}\" berhasil diperbarui.");
        } else {
            UnitKerja::create($data);
            session()->flash('success', "Unit kerja \"{$this->nama_unit}\" berhasil ditambahkan.");
        }

        $this->showModal = false;
        $this->reset(['editingId', 'nama_unit', 'tipe_unit', 'parent_id', 'kode', 'urutan']);
    }

    public function confirmDelete(int $id): void
    {
        $unit = UnitKerja::findOrFail($id);
        $this->deletingId = $id;
        $this->deletingName = $unit->nama_unit;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        if ($this->deletingId) {
            $unit = UnitKerja::findOrFail($this->deletingId);
            $childCount = $unit->children()->count();
            if ($childCount > 0) {
                session()->flash('error', "Tidak bisa menghapus — unit ini masih memiliki {$childCount} sub-unit.");
            } else {
                $unit->delete();
                session()->flash('success', "Unit kerja \"{$this->deletingName}\" berhasil dihapus.");
            }
        }
        $this->showDeleteModal = false;
        $this->deletingId = null;
    }

    public function toggleActive(int $id): void
    {
        $unit = UnitKerja::findOrFail($id);
        $unit->update(['is_active' => !$unit->is_active]);
    }

    public function render(): \Illuminate\View\View
    {
        $unitsByParent = collect();
        if ($this->search) {
            $unitKerjas = UnitKerja::where('nama_unit', 'like', "%{$this->search}%")
                ->orWhere('kode', 'like', "%{$this->search}%")
                ->with('parent')
                ->orderBy('tipe_unit')
                ->orderBy('nama_unit')
                ->get();
            $isTree = false;
        } else {
            // Satu query untuk seluruh unit, lalu dikelompokkan per induk → pohon rekursif (kedalaman bebas).
            $all = UnitKerja::orderBy('urutan')->orderBy('nama_unit')->get();
            $unitsByParent = $all->groupBy(fn ($u) => $u->parent_id ?? 0);
            $unitKerjas = $unitsByParent->get(0, collect());   // root
            $isTree = true;
        }

        // Induk yang valid: semua kecuali program studi (prodi tidak punya sub-unit).
        $parents = UnitKerja::where('tipe_unit', '!=', 'program_studi')
            ->orderBy('tipe_unit')
            ->orderBy('nama_unit')
            ->get();

        return view('livewire.admin.master.unit-kerja', compact('unitKerjas', 'unitsByParent', 'parents', 'isTree'));
    }
}
