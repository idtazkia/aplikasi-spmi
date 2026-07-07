<?php

namespace App\Livewire\Akreditasi\Proses;

use App\Models\AkreditasiInstrument;
use App\Models\AkreditasiProses;
use App\Models\ProgramStudi;
use App\Models\TahunAkademik;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public string $search = '';
    public string $filterTahap = '';
    public string $filterProdi = '';

    public bool $showCreateModal = false;
    public ?int $newProdiId = null;
    public ?int $newInstrumentId = null;
    public string $newNama = '';
    public ?string $newTanggalPengajuan = null;
    public ?string $newTargetSelesai = null;
    public ?int $newTsTahun = null;

    public bool $showDeleteModal = false;
    public ?int $deletingId = null;
    public string $deletingName = '';

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingFilterTahap(): void { $this->resetPage(); }
    public function updatingFilterProdi(): void { $this->resetPage(); }

    public function openCreate(): void
    {
        abort_unless(auth()->user()->can('akreditasi.manage'), 403);
        $this->resetValidation();
        $this->reset(['newProdiId', 'newInstrumentId', 'newNama']);
        $this->newTanggalPengajuan = now()->format('Y-m-d');
        $this->newTargetSelesai = now()->addMonths(6)->format('Y-m-d');
        // TS default: tahun akademik terakhir yang penuh (tahun sebelum tahun berjalan)
        $this->newTsTahun = (int) (TahunAkademik::max('tahun_mulai') ?? now()->year);
        $this->showCreateModal = true;
    }

    public function create()
    {
        abort_unless(auth()->user()->can('akreditasi.manage'), 403);
        $this->validate([
            'newProdiId'           => 'required|exists:program_studis,id',
            'newInstrumentId'      => 'required|exists:akreditasi_instruments,id',
            'newNama'              => 'required|string|max:255',
            'newTanggalPengajuan'  => 'required|date',
            'newTargetSelesai'     => 'required|date|after:newTanggalPengajuan',
            'newTsTahun'           => 'required|integer|min:2000|max:2100',
        ]);

        abort_unless(auth()->user()->canManageAkreditasiProdi($this->newProdiId), 403);

        $p = AkreditasiProses::create([
            'program_studi_id'         => $this->newProdiId,
            'akreditasi_instrument_id' => $this->newInstrumentId,
            'nama'                     => $this->newNama,
            'tahap'                    => 'persiapan',
            'tanggal_pengajuan'        => $this->newTanggalPengajuan,
            'target_selesai'           => $this->newTargetSelesai,
            'ts_tahun'                 => $this->newTsTahun,
            'koordinator_id'           => auth()->id(),
            'created_by'               => auth()->id(),
        ]);

        session()->flash('success', 'Proses akreditasi dibuat.');
        $this->showCreateModal = false;
        return redirect()->route('akreditasi.proses.show', $p);
    }

    public function confirmDelete(int $id): void
    {
        $p = AkreditasiProses::findOrFail($id);
        abort_unless(auth()->user()->canManageAkreditasiProdi($p->program_studi_id), 403);
        $this->deletingId = $id;
        $this->deletingName = $p->nama;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        if ($this->deletingId) {
            $p = AkreditasiProses::findOrFail($this->deletingId);
            abort_unless(auth()->user()->canManageAkreditasiProdi($p->program_studi_id), 403);
            $p->delete();
            session()->flash('success', 'Proses dihapus.');
        }
        $this->showDeleteModal = false;
        $this->deletingId = null;
    }

    public function render(): \Illuminate\View\View
    {
        $items = AkreditasiProses::with(['programStudi', 'instrument', 'koordinator'])
            ->withCount(['ledSections', 'lkpsTables', 'evidences'])
            ->when($this->search, fn($q) => $q->where('nama', 'like', "%{$this->search}%"))
            ->when($this->filterTahap, fn($q) => $q->where('tahap', $this->filterTahap))
            ->when($this->filterProdi, fn($q) => $q->where('program_studi_id', $this->filterProdi))
            ->orderByDesc('created_at')
            ->paginate(15);

        $prodis = ProgramStudi::orderBy('nama')->get();
        // Dropdown prodi pada form "Mulai Proses" dibatasi ke lingkup pengguna; filter daftar tetap penuh.
        $formProdis = ($ids = auth()->user()->accessibleProdiIds()) !== null
            ? $prodis->whereIn('id', array_map('intval', $ids))->values()
            : $prodis;
        $instruments = AkreditasiInstrument::orderBy('nama')->get();

        $stats = [
            'total'    => AkreditasiProses::count(),
            'aktif'    => AkreditasiProses::whereNotIn('tahap', ['selesai'])->count(),
            'selesai'  => AkreditasiProses::where('tahap', 'selesai')->count(),
        ];

        return view('livewire.akreditasi.proses.index', compact('items', 'prodis', 'formProdis', 'instruments', 'stats'));
    }
}
