<?php

namespace App\Livewire\Perencanaan\Renop;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;
use App\Models\Renop;
use App\Models\Renstra;
use App\Models\UnitKerja;
use App\Models\TahunAkademik;
use App\Models\SasaranMutu;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public string $search        = '';
    public string $filterStatus  = '';
    public string $filterRenstra = '';

    public bool $showModal       = false;
    public bool $showDeleteModal = false;
    public ?int $editingId       = null;
    public ?int $deletingId      = null;
    public string $deletingName  = '';

    public ?int   $renstra_id        = null;
    public ?int   $unit_kerja_id     = null;
    public ?int   $tahun_akademik_id = null;
    public string $nama              = '';
    public string $deskripsi         = '';
    public string $status            = 'draft';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        abort_unless(auth()->user()->can('renop.manage'), 403);
        $this->resetValidation();
        $this->reset(['editingId', 'renstra_id', 'unit_kerja_id', 'nama', 'deskripsi']);
        $this->status = 'draft';

        $aktifTa = TahunAkademik::aktif();
        $this->tahun_akademik_id = $aktifTa?->id;

        $aktifRenstra = Renstra::where('status', 'aktif')->orderByDesc('tahun_awal')->first();
        $this->renstra_id    = $aktifRenstra?->id;
        $this->unit_kerja_id = auth()->user()->unit_kerja_id;

        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $this->resetValidation();
        $r = Renop::findOrFail($id);
        abort_unless(auth()->user()->canManageRenopUnit($r->unit_kerja_id), 403);
        $this->editingId          = $id;
        $this->renstra_id         = $r->renstra_id;
        $this->unit_kerja_id      = $r->unit_kerja_id;
        $this->tahun_akademik_id  = $r->tahun_akademik_id;
        $this->nama               = $r->nama;
        $this->deskripsi          = $r->deskripsi ?? '';
        $this->status             = $r->status;
        $this->showModal          = true;
    }

    public function save(): void
    {
        $u = auth()->user();
        if ($this->editingId) {
            abort_unless($u->canManageRenopUnit(Renop::findOrFail($this->editingId)->unit_kerja_id), 403);
        } else {
            abort_unless($u->can('renop.manage'), 403);
        }
        // Pengelola non-institusi selalu atas nama unitnya sendiri.
        if (!$u->isInstitutionalManager()) {
            $this->unit_kerja_id = $u->unit_kerja_id;
        }

        $this->validate([
            'renstra_id'        => 'required|exists:renstras,id',
            'unit_kerja_id'     => 'required|exists:unit_kerjas,id',
            'tahun_akademik_id' => 'required|exists:tahun_akademiks,id',
            'nama'              => 'required|string|max:255',
            'status'            => 'required|in:draft,aktif,selesai',
        ], [
            'renstra_id.required'        => 'Renstra wajib dipilih.',
            'unit_kerja_id.required'     => 'Unit kerja wajib dipilih.',
            'tahun_akademik_id.required' => 'Tahun akademik wajib dipilih.',
            'nama.required'              => 'Nama renop wajib diisi.',
        ]);

        $data = [
            'renstra_id'        => $this->renstra_id,
            'unit_kerja_id'     => $this->unit_kerja_id,
            'tahun_akademik_id' => $this->tahun_akademik_id,
            'nama'              => $this->nama,
            'deskripsi'         => $this->deskripsi ?: null,
            'status'            => $this->status,
        ];

        if ($this->editingId) {
            Renop::findOrFail($this->editingId)->update($data);
            session()->flash('success', "Renop \"{$this->nama}\" berhasil diperbarui.");
        } else {
            $data['created_by'] = auth()->id();
            $renop = Renop::create($data);
            // Otomatis tarik butir dari indikator Standar Mutu + Sasaran Strategis Renstra yang jadi tanggung jawab unit.
            $jmlStandar = $renop->generateButirDariIndikator();
            $jmlRenstra = $renop->generateButirDariSasaranStrategis();
            $jml = $jmlStandar + $jmlRenstra;
            session()->flash('success', "Renop \"{$this->nama}\" berhasil ditambahkan"
                . ($jml > 0 ? " dengan {$jmlStandar} butir dari indikator Standar Mutu dan {$jmlRenstra} butir dari Sasaran Strategis Renstra." : "."));
        }

        $this->showModal = false;
        $this->reset(['editingId', 'renstra_id', 'unit_kerja_id', 'tahun_akademik_id', 'nama', 'deskripsi']);
        $this->status = 'draft';
    }

    public function confirmDelete(int $id): void
    {
        $r = Renop::withCount('sasaranMutus')->findOrFail($id);
        abort_unless(auth()->user()->canManageRenopUnit($r->unit_kerja_id), 403);
        if ($r->sasaran_mutus_count > 0) {
            session()->flash('error', 'Renop tidak bisa dihapus karena masih memiliki sasaran mutu terkait.');
            return;
        }
        $this->deletingId   = $id;
        $this->deletingName = $r->nama;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        if ($this->deletingId) {
            $r = Renop::findOrFail($this->deletingId);
            abort_unless(auth()->user()->canManageRenopUnit($r->unit_kerja_id), 403);
            $r->delete();
            session()->flash('success', "Renop \"{$this->deletingName}\" berhasil dihapus.");
        }
        $this->showDeleteModal = false;
        $this->deletingId = null;
    }

    public function render(): \Illuminate\View\View
    {
        $scopeUnits = auth()->user()->isInstitutionalManager() ? null : (auth()->user()->accessibleUnitIds() ?? []);

        $renops = Renop::with(['renstra', 'unitKerja', 'tahunAkademik'])
            ->withCount('sasaranMutus')
            ->when($scopeUnits !== null, fn($q) => $q->whereIn('unit_kerja_id', $scopeUnits))
            ->when($this->search, fn($q) => $q->where('nama', 'like', "%{$this->search}%"))
            ->when($this->filterStatus, fn($q) => $q->where('status', $this->filterStatus))
            ->when($this->filterRenstra, fn($q) => $q->where('renstra_id', $this->filterRenstra))
            ->orderByDesc('created_at')
            ->paginate(15);

        $renstras       = Renstra::orderByDesc('tahun_awal')->get();
        $unitKerjas     = UnitKerja::where('is_active', true)->orderBy('nama_unit')->get();
        if (!auth()->user()->isInstitutionalManager()) {
            $ids = array_map('intval', auth()->user()->accessibleUnitIds() ?? []);
            $unitKerjas = $unitKerjas->whereIn('id', $ids)->values();
        }
        $tahunAkademiks = TahunAkademik::orderByDesc('tahun_mulai')->orderBy('semester')->get();

        $renopAktif = Renop::with(['renstra', 'unitKerja', 'tahunAkademik'])
            ->withCount('sasaranMutus')
            ->where('status', 'aktif')
            ->orderByDesc('created_at')
            ->first();

        return view('livewire.perencanaan.renop.index', compact('renops', 'renstras', 'unitKerjas', 'tahunAkademiks', 'renopAktif'));
    }
}
