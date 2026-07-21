<?php

namespace App\Livewire\DokumenMutu\Kebijakan;

use App\Models\KebijakanSpmi;
use App\Models\UnitKerja;
use App\Services\DocumentService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;
    use WithFileUploads;

    public string $search       = '';
    public string $filterUnit   = '';
    public string $filterStatus = '';

    public bool $showCreateModal = false;
    public string $newJudul      = '';
    public string $newNoDokumen  = '';
    public ?int   $newUnitKerjaId   = null;
    public ?string $newTanggalTerbit = null;
    public ?string $newTanggalBerlaku = null;
    public $newSkFile = null;

    public bool $showDeleteModal = false;
    public ?int $deletingId      = null;
    public string $deletingName  = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        abort_unless(auth()->user()->can('dokumen.manage'), 403);
        $this->resetValidation();
        $this->reset(['newJudul', 'newNoDokumen', 'newUnitKerjaId', 'newTanggalTerbit', 'newTanggalBerlaku', 'newSkFile']);
        $this->newUnitKerjaId    = auth()->user()->unit_kerja_id;
        $this->newTanggalTerbit  = now()->format('Y-m-d');
        $this->newTanggalBerlaku = now()->format('Y-m-d');
        $this->showCreateModal = true;
    }

    public function create(DocumentService $service): void
    {
        $u = auth()->user();
        abort_unless($u->can('dokumen.manage'), 403);
        if (!$u->isInstitutionalManager()) {
            $this->newUnitKerjaId = $u->unit_kerja_id;
        }
        $this->validate([
            'newJudul'           => 'required|string|max:255',
            'newNoDokumen'       => 'required|string|max:100|unique:kebijakan_spmis,no_dokumen',
            'newUnitKerjaId'     => 'required|exists:unit_kerjas,id',
            'newTanggalTerbit'   => 'required|date',
            'newTanggalBerlaku'  => 'required|date|after_or_equal:newTanggalTerbit',
            'newSkFile'          => 'nullable|file|max:25600|mimes:pdf,doc,docx',
        ], [
            'newJudul.required'           => 'Judul wajib diisi.',
            'newNoDokumen.required'       => 'Nomor dokumen wajib diisi.',
            'newNoDokumen.unique'         => 'Nomor dokumen sudah dipakai.',
            'newUnitKerjaId.required'     => 'Unit kerja wajib dipilih.',
            'newTanggalTerbit.required'   => 'Tanggal terbit wajib diisi.',
            'newTanggalBerlaku.required'  => 'Tanggal berlaku wajib diisi.',
            'newSkFile.max'               => 'Ukuran file SK maksimal 25MB.',
            'newSkFile.mimes'             => 'Format file SK harus PDF, Word (.doc/.docx).',
        ]);

        $k = KebijakanSpmi::create([
            'judul'           => $this->newJudul,
            'no_dokumen'      => $this->newNoDokumen,
            'unit_kerja_id'   => $this->newUnitKerjaId,
            'tanggal_terbit'  => $this->newTanggalTerbit,
            'tanggal_berlaku' => $this->newTanggalBerlaku,
            'isi'             => '<p>Isi kebijakan belum diisi. Silakan edit untuk menambahkan konten.</p>',
            'status'          => 'draft',
            'versi'           => '1.0',
            'created_by'      => auth()->id(),
        ]);

        if ($this->newSkFile) {
            $doc = $service->upload($this->newSkFile, [
                'nama'          => 'SK ' . $this->newJudul,
                'tipe'          => 'sk',
                'no_dokumen'    => $this->newNoDokumen,
                'unit_kerja_id' => $this->newUnitKerjaId,
                'status'        => 'approved',
            ], $k);
            $k->update(['document_id' => $doc->id]);
        }

        session()->flash('success', "Kebijakan \"{$this->newJudul}\" berhasil dibuat. Silakan edit untuk mengisi konten.");
        $this->showCreateModal = false;
        $this->redirect(route('dokumen-mutu.kebijakan.show', $k), navigate: true);
    }

    public function updatingFilterUnit(): void
    {
        $this->resetPage();
    }

    public function updatingFilterStatus(): void
    {
        $this->resetPage();
    }

    public function confirmDelete(int $id): void
    {
        $k = KebijakanSpmi::findOrFail($id);
        abort_unless(auth()->user()->canManageDokumenUnit($k->unit_kerja_id), 403);
        $this->deletingId   = $id;
        $this->deletingName = $k->judul;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        if ($this->deletingId) {
            $k = KebijakanSpmi::findOrFail($this->deletingId);
            abort_unless(auth()->user()->canManageDokumenUnit($k->unit_kerja_id), 403);
            $k->delete();
            session()->flash('success', "Kebijakan \"{$this->deletingName}\" berhasil dihapus.");
        }
        $this->showDeleteModal = false;
        $this->deletingId = null;
    }

    /** Toggle tampil ke publik (halaman /dokumen-publik). */
    public function togglePublik(int $id): void
    {
        $k = KebijakanSpmi::findOrFail($id);
        abort_unless(auth()->user()->canManageDokumenUnit($k->unit_kerja_id), 403);
        $k->update(['is_publik' => ! $k->is_publik]);
        session()->flash('success', $k->is_publik ? 'Kebijakan ditampilkan ke publik.' : 'Kebijakan disembunyikan dari publik.');
    }

    public function render(): \Illuminate\View\View
    {
        $kebijakans = KebijakanSpmi::with(['unitKerja', 'creator', 'document'])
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

        return view('livewire.dokumen-mutu.kebijakan.index', compact('kebijakans', 'unitKerjas', 'formUnitKerjas'));
    }
}
