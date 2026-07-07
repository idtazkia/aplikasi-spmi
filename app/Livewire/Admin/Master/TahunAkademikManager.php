<?php

namespace App\Livewire\Admin\Master;

use Livewire\Component;
use Livewire\Attributes\Validate;
use App\Models\TahunAkademik;

class TahunAkademikManager extends Component
{
    // Modal state
    public bool $showModal = false;
    public bool $showDeleteModal = false;
    public ?int $editingId = null;
    public ?int $deletingId = null;
    public string $deletingName = '';

    // Form fields
    #[Validate('required|string|max:50', message: 'Nama tahun akademik wajib diisi.')]
    public string $nama = '';

    #[Validate('required|integer|min:2000|max:2100', message: 'Tahun mulai tidak valid.')]
    public int $tahun_mulai = 0;

    #[Validate('required|integer|min:2000|max:2100', message: 'Tahun selesai tidak valid.')]
    public int $tahun_selesai = 0;

    #[Validate('required|in:ganjil,genap', message: 'Semester wajib dipilih.')]
    public string $semester = '';

    public bool $is_aktif = false;

    public function mount(): void
    {
        $this->tahun_mulai = (int) date('Y');
        $this->tahun_selesai = (int) date('Y') + 1;
    }

    public function openCreate(): void
    {
        $this->resetValidation();
        $this->reset(['editingId', 'nama', 'semester']);
        $this->tahun_mulai = (int) date('Y');
        $this->tahun_selesai = (int) date('Y') + 1;
        $this->is_aktif = false;
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $this->resetValidation();
        $ta = TahunAkademik::findOrFail($id);
        $this->editingId = $id;
        $this->nama = $ta->nama;
        $this->tahun_mulai = $ta->tahun_mulai;
        $this->tahun_selesai = $ta->tahun_selesai;
        $this->semester = $ta->semester;
        $this->is_aktif = (bool) $ta->is_aktif;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->validate();

        $data = [
            'nama'         => $this->nama,
            'tahun_mulai'  => $this->tahun_mulai,
            'tahun_selesai' => $this->tahun_selesai,
            'semester'     => $this->semester,
            'is_aktif'     => $this->is_aktif,
        ];

        if ($this->is_aktif) {
            TahunAkademik::where('is_aktif', true)
                ->when($this->editingId, fn($q) => $q->where('id', '!=', $this->editingId))
                ->update(['is_aktif' => false]);
        }

        if ($this->editingId) {
            TahunAkademik::findOrFail($this->editingId)->update($data);
            session()->flash('success', "Tahun akademik \"{$this->nama}\" berhasil diperbarui.");
        } else {
            TahunAkademik::create($data);
            session()->flash('success', "Tahun akademik \"{$this->nama}\" berhasil ditambahkan.");
        }

        $this->showModal = false;
        $this->reset(['editingId', 'nama', 'semester']);
    }

    public function setAktif(int $id): void
    {
        TahunAkademik::where('is_aktif', true)->update(['is_aktif' => false]);
        $ta = TahunAkademik::findOrFail($id);
        $ta->update(['is_aktif' => true]);
        session()->flash('success', "\"{$ta->nama}\" ditetapkan sebagai tahun akademik aktif.");
    }

    public function confirmDelete(int $id): void
    {
        $ta = TahunAkademik::findOrFail($id);
        if ($ta->is_aktif) {
            session()->flash('error', 'Tidak bisa menghapus tahun akademik yang sedang aktif.');
            return;
        }
        $this->deletingId = $id;
        $this->deletingName = $ta->nama;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        if ($this->deletingId) {
            TahunAkademik::findOrFail($this->deletingId)->delete();
            session()->flash('success', "Tahun akademik \"{$this->deletingName}\" berhasil dihapus.");
        }
        $this->showDeleteModal = false;
        $this->deletingId = null;
    }

    public function render(): \Illuminate\View\View
    {
        $tahunAkademiks = TahunAkademik::orderByDesc('tahun_mulai')
            ->orderByDesc('semester')
            ->get();

        return view('livewire.admin.master.tahun-akademik', compact('tahunAkademiks'));
    }
}
