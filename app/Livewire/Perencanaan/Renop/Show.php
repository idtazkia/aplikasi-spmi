<?php

namespace App\Livewire\Perencanaan\Renop;

use Livewire\Component;
use Livewire\Attributes\Layout;
use App\Models\Renop;
use App\Models\SasaranMutu;
use App\Models\StandarMutu;
use App\Models\User;

#[Layout('layouts.app')]
class Show extends Component
{
    public Renop $renop;

    public bool $showModal       = false;
    public bool $showDeleteModal = false;
    public ?int $editingId       = null;
    public ?int $deletingId      = null;
    public string $deletingName  = '';

    public string $judul               = '';
    public string $deskripsi           = '';
    public ?int   $standar_mutu_id     = null;
    public string $target_nilai        = '';
    public string $satuan              = '';
    public string $kriteria_pengukuran = '';
    public string $tanggal_target      = '';
    public ?int   $pic_user_id         = null;

    public function mount(Renop $renop): void
    {
        // Non-institusi hanya boleh membuka renop unit lingkupnya.
        $u = auth()->user();
        if (!$u->isInstitutionalManager()) {
            $units = array_map('intval', $u->accessibleUnitIds() ?? []);
            abort_unless(in_array((int) $renop->unit_kerja_id, $units, true), 403);
        }
        $this->renop = $renop;
    }

    /** Boleh kelola sasaran mutu renop ini? */
    private function bisaKelola(): bool
    {
        return auth()->user()->canManageRenopUnit($this->renop->unit_kerja_id);
    }

    public function openCreate(): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->resetValidation();
        $this->reset([
            'editingId', 'judul', 'deskripsi', 'standar_mutu_id',
            'target_nilai', 'satuan', 'kriteria_pengukuran', 'tanggal_target', 'pic_user_id',
        ]);
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->resetValidation();
        $sm = SasaranMutu::findOrFail($id);
        $this->editingId             = $id;
        $this->judul                 = $sm->judul;
        $this->deskripsi             = $sm->deskripsi ?? '';
        $this->standar_mutu_id       = $sm->standar_mutu_id;
        $this->target_nilai          = (string) ($sm->target_nilai ?? '');
        $this->satuan                = $sm->satuan ?? '';
        $this->kriteria_pengukuran   = $sm->kriteria_pengukuran ?? '';
        $this->tanggal_target        = $sm->tanggal_target?->format('Y-m-d') ?? '';
        $this->pic_user_id           = $sm->pic_user_id;
        $this->showModal             = true;
    }

    public function save(): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->validate([
            'judul'           => 'required|string|max:255',
            'target_nilai'    => 'required|numeric|min:0',
            'tanggal_target'  => 'required|date',
            'standar_mutu_id' => 'nullable|exists:standar_mutus,id',
            'pic_user_id'     => 'nullable|exists:users,id',
        ], [
            'judul.required'         => 'Judul sasaran mutu wajib diisi.',
            'target_nilai.required'  => 'Target nilai wajib diisi.',
            'tanggal_target.required' => 'Tanggal target wajib diisi.',
        ]);

        $data = [
            'renop_id'            => $this->renop->id,
            'standar_mutu_id'     => $this->standar_mutu_id,
            'judul'               => $this->judul,
            'deskripsi'           => $this->deskripsi ?: null,
            'target_nilai'        => $this->target_nilai,
            'satuan'              => $this->satuan ?: null,
            'kriteria_pengukuran' => $this->kriteria_pengukuran ?: null,
            'tanggal_target'      => $this->tanggal_target,
            'pic_user_id'         => $this->pic_user_id,
        ];

        if ($this->editingId) {
            SasaranMutu::findOrFail($this->editingId)->update($data);
            session()->flash('success', 'Sasaran mutu berhasil diperbarui.');
        } else {
            $data['created_by'] = auth()->id();
            SasaranMutu::create($data);
            session()->flash('success', 'Sasaran mutu berhasil ditambahkan.');
        }

        $this->showModal = false;
        $this->reset([
            'editingId', 'judul', 'deskripsi', 'standar_mutu_id',
            'target_nilai', 'satuan', 'kriteria_pengukuran', 'tanggal_target', 'pic_user_id',
        ]);
    }

    public function confirmDelete(int $id): void
    {
        abort_unless($this->bisaKelola(), 403);
        $sm = SasaranMutu::findOrFail($id);
        $this->deletingId   = $id;
        $this->deletingName = $sm->judul;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        abort_unless($this->bisaKelola(), 403);
        if ($this->deletingId) {
            SasaranMutu::findOrFail($this->deletingId)->delete();
            session()->flash('success', 'Sasaran mutu berhasil dihapus.');
        }
        $this->showDeleteModal = false;
        $this->deletingId = null;
    }

    public function render(): \Illuminate\View\View
    {
        $sasaranMutus = $this->renop->sasaranMutus()
            ->with(['standarMutu', 'pic'])
            ->orderBy('judul')
            ->get();

        $standarMutus = StandarMutu::orderBy('nama')->get();
        $users        = User::where('is_active', true)->orderBy('nama_lengkap')->get();

        return view('livewire.perencanaan.renop.show', compact('sasaranMutus', 'standarMutus', 'users'));
    }
}
