<?php

namespace App\Livewire\Monev\Periode;

use App\Models\MonevPeriode;
use App\Models\TahunAkademik;
use App\Models\UnitKerja;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public string $search        = '';
    public string $filterStatus  = '';
    public string $filterFrekuensi = '';
    public string $filterJenis   = '';

    public bool $showModal = false;
    public ?int $editingId = null;
    public ?int $tahun_akademik_id = null;
    public string $frekuensi = 'triwulan';
    public string $jenis = 'pemantauan';
    public int $periode_ke = 1;
    public string $nama = '';
    public ?string $tanggal_mulai = null;
    public ?string $tanggal_selesai = null;
    public ?string $deadline_pengisian = null;
    public string $status = 'rencana';
    public array $scope_unit_ids = [];
    public string $catatan = '';

    public bool $showDeleteModal = false;
    public ?int $deletingId = null;
    public string $deletingName = '';

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingFilterStatus(): void { $this->resetPage(); }
    public function updatingFilterFrekuensi(): void { $this->resetPage(); }
    public function updatingFilterJenis(): void { $this->resetPage(); }

    public function openCreate(): void
    {
        abort_unless(auth()->user()->canManageMonevPeriode(), 403);
        $this->resetValidation();
        $this->reset(['editingId', 'nama', 'tanggal_mulai', 'tanggal_selesai', 'deadline_pengisian', 'scope_unit_ids', 'catatan']);
        $this->jenis = 'pemantauan';
        $this->frekuensi = 'triwulan';
        $this->periode_ke = 1;
        $this->status = 'rencana';
        $this->tahun_akademik_id = TahunAkademik::aktif()?->id;
        $this->tanggal_mulai = now()->format('Y-m-d');
        $this->tanggal_selesai = now()->addMonths(3)->format('Y-m-d');
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        abort_unless(auth()->user()->canManageMonevPeriode(), 403);
        $this->resetValidation();
        $p = MonevPeriode::findOrFail($id);
        $this->editingId         = $id;
        $this->tahun_akademik_id = $p->tahun_akademik_id;
        $this->frekuensi         = $p->frekuensi;
        $this->jenis             = $p->jenis ?? 'pemantauan';
        $this->periode_ke        = $p->periode_ke;
        $this->nama              = $p->nama;
        $this->tanggal_mulai     = $p->tanggal_mulai?->format('Y-m-d');
        $this->tanggal_selesai   = $p->tanggal_selesai?->format('Y-m-d');
        $this->deadline_pengisian = $p->deadline_pengisian?->format('Y-m-d');
        $this->status            = $p->status;
        $this->scope_unit_ids    = $p->scope_unit_ids ?? [];
        $this->catatan           = $p->catatan ?? '';
        $this->showModal = true;
    }

    public function toggleUnit(int $id): void
    {
        if (in_array($id, $this->scope_unit_ids)) {
            $this->scope_unit_ids = array_values(array_diff($this->scope_unit_ids, [$id]));
        } else {
            $this->scope_unit_ids[] = $id;
        }
    }

    public function save(): void
    {
        abort_unless(auth()->user()->canManageMonevPeriode(), 403);
        $this->validate([
            'tahun_akademik_id' => 'required|exists:tahun_akademiks,id',
            'frekuensi'         => 'required|in:bulanan,triwulan,semester,tahunan',
            'jenis'             => 'required|in:pemantauan,evaluasi_diri,asesmen',
            'periode_ke'        => 'required|integer|min:1|max:12',
            'nama'              => 'required|string|max:255',
            'tanggal_mulai'     => 'required|date',
            'tanggal_selesai'   => 'required|date|after_or_equal:tanggal_mulai',
            'deadline_pengisian' => 'nullable|date',
            'status'            => 'required|in:rencana,aktif,tutup,finalisasi',
        ]);

        $data = [
            'tahun_akademik_id'  => $this->tahun_akademik_id,
            'frekuensi'          => $this->frekuensi,
            'jenis'              => $this->jenis,
            'periode_ke'         => $this->periode_ke,
            'nama'               => $this->nama,
            'tanggal_mulai'      => $this->tanggal_mulai,
            'tanggal_selesai'    => $this->tanggal_selesai,
            'deadline_pengisian' => $this->deadline_pengisian ?: null,
            'status'             => $this->status,
            'scope_unit_ids'     => $this->scope_unit_ids ?: null,
            'catatan'            => $this->catatan ?: null,
        ];

        if ($this->editingId) {
            MonevPeriode::findOrFail($this->editingId)->update($data);
            session()->flash('success', 'Periode monev diperbarui.');
        } else {
            $data['created_by'] = auth()->id();
            MonevPeriode::create($data);
            session()->flash('success', 'Periode monev dibuat.');
        }

        $this->showModal = false;
    }

    public function confirmDelete(int $id): void
    {
        abort_unless(auth()->user()->canManageMonevPeriode(), 403);
        $p = MonevPeriode::findOrFail($id);
        $this->deletingId   = $id;
        $this->deletingName = $p->nama;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        abort_unless(auth()->user()->canManageMonevPeriode(), 403);
        if ($this->deletingId) {
            MonevPeriode::findOrFail($this->deletingId)->delete();
            session()->flash('success', 'Periode dihapus.');
        }
        $this->showDeleteModal = false;
        $this->deletingId = null;
    }

    public function render(): \Illuminate\View\View
    {
        $periodes = MonevPeriode::with('tahunAkademik')
            ->withCount(['pelaksanaans', 'pelaksanaans as tercapai_count' => fn($q) => $q->whereIn('status_capaian', ['memenuhi', 'melampaui'])])
            ->when($this->search, fn($q) => $q->where('nama', 'like', "%{$this->search}%"))
            ->when($this->filterStatus, fn($q) => $q->where('status', $this->filterStatus))
            ->when($this->filterFrekuensi, fn($q) => $q->where('frekuensi', $this->filterFrekuensi))
            ->when($this->filterJenis, fn($q) => $q->where('jenis', $this->filterJenis))
            ->orderByDesc('tanggal_mulai')
            ->paginate(15);

        $tahunAkademiks = TahunAkademik::orderByDesc('tahun_mulai')->orderBy('semester')->get();
        $unitKerjas = UnitKerja::where('is_active', true)->orderBy('nama_unit')->get();

        $stats = [
            'total'      => MonevPeriode::count(),
            'aktif'      => MonevPeriode::where('status', 'aktif')->count(),
            'tutup'      => MonevPeriode::where('status', 'tutup')->count(),
            'finalisasi' => MonevPeriode::where('status', 'finalisasi')->count(),
        ];

        return view('livewire.monev.periode.index', compact('periodes', 'tahunAkademiks', 'unitKerjas', 'stats'));
    }
}
