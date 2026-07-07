<?php

namespace App\Livewire\Admin\Master;

use Livewire\Component;
use Livewire\Attributes\Validate;
use App\Models\ProgramStudi;
use App\Models\UnitKerja;
use App\Models\AkreditasiInstrument;

class ProgramStudiManager extends Component
{
    public string $search = '';
    public string $filterJenjang = '';

    // Modal state
    public bool $showModal = false;
    public bool $showDeleteModal = false;
    public ?int $editingId = null;
    public ?int $deletingId = null;
    public string $deletingName = '';

    // Form fields
    #[Validate('required|string|max:255', message: 'Nama program studi wajib diisi.')]
    public string $nama = '';

    #[Validate('required|string|max:20', message: 'Kode program studi wajib diisi.')]
    public string $kode = '';

    #[Validate('required|in:d1,d2,d3,d4,s1,s2,s3,profesi', message: 'Jenjang wajib dipilih.')]
    public string $jenjang = '';

    #[Validate('required|exists:unit_kerjas,id', message: 'Unit kerja wajib dipilih.')]
    public ?int $unit_kerja_id = null;

    #[Validate('nullable|exists:akreditasi_instruments,id')]
    public ?int $akreditasi_instrument_id = null;

    public string $status_akreditasi = '';
    public string $akreditasi_berlaku_sampai = '';
    public bool $is_active = true;

    public function openCreate(): void
    {
        $this->resetValidation();
        $this->reset(['editingId', 'nama', 'kode', 'jenjang', 'unit_kerja_id', 'akreditasi_instrument_id', 'status_akreditasi', 'akreditasi_berlaku_sampai']);
        $this->is_active = true;
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $this->resetValidation();
        $prodi = ProgramStudi::findOrFail($id);
        $this->editingId = $id;
        $this->nama = $prodi->nama;
        $this->kode = $prodi->kode;
        $this->jenjang = $prodi->jenjang;
        $this->unit_kerja_id = $prodi->unit_kerja_id;
        $this->akreditasi_instrument_id = $prodi->akreditasi_instrument_id;
        $this->status_akreditasi = $prodi->status_akreditasi ?? '';
        $this->akreditasi_berlaku_sampai = $prodi->akreditasi_berlaku_sampai?->format('Y-m-d') ?? '';
        $this->is_active = (bool) $prodi->is_active;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->validate();

        $data = [
            'nama'                    => $this->nama,
            'kode'                    => strtoupper($this->kode),
            'jenjang'                 => $this->jenjang,
            'unit_kerja_id'           => $this->unit_kerja_id,
            'akreditasi_instrument_id' => $this->akreditasi_instrument_id ?: null,
            // status_akreditasi & masa berlaku TIDAK lagi diinput di sini —
            // sumber resmi: SK Akreditasi (/akreditasi/master → AkreditasiProdiAktif).
            'is_active'               => $this->is_active,
        ];

        if ($this->editingId) {
            ProgramStudi::findOrFail($this->editingId)->update($data);
            session()->flash('success', "Program studi \"{$this->nama}\" berhasil diperbarui.");
        } else {
            ProgramStudi::create($data);
            session()->flash('success', "Program studi \"{$this->nama}\" berhasil ditambahkan.");
        }

        $this->showModal = false;
        $this->reset(['editingId', 'nama', 'kode', 'jenjang', 'unit_kerja_id', 'akreditasi_instrument_id', 'status_akreditasi', 'akreditasi_berlaku_sampai']);
    }

    public function confirmDelete(int $id): void
    {
        $prodi = ProgramStudi::findOrFail($id);
        $this->deletingId = $id;
        $this->deletingName = $prodi->nama;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        if ($this->deletingId) {
            ProgramStudi::findOrFail($this->deletingId)->delete();
            session()->flash('success', "Program studi \"{$this->deletingName}\" berhasil dihapus.");
        }
        $this->showDeleteModal = false;
        $this->deletingId = null;
    }

    public function toggleActive(int $id): void
    {
        $prodi = ProgramStudi::findOrFail($id);
        $prodi->update(['is_active' => !$prodi->is_active]);
    }

    public function render(): \Illuminate\View\View
    {
        $prodis = ProgramStudi::with(['unitKerja', 'instrument', 'akreditasiAktif'])
            ->when($this->search, fn($q) => $q->where(function($q) {
                $q->where('nama', 'like', "%{$this->search}%")
                  ->orWhere('kode', 'like', "%{$this->search}%");
            }))
            ->when($this->filterJenjang, fn($q) => $q->where('jenjang', $this->filterJenjang))
            ->orderBy('jenjang')
            ->orderBy('nama')
            ->get();

        $unitKerjas = UnitKerja::whereIn('tipe_unit', ['fakultas', 'universitas'])
            ->where('is_active', true)
            ->orderBy('nama_unit')
            ->get();

        $instruments = AkreditasiInstrument::where('level', 'program_studi')
            ->where('is_active', true)
            ->orderBy('nama')
            ->get();

        return view('livewire.admin.master.program-studi', compact('prodis', 'unitKerjas', 'instruments'));
    }
}
