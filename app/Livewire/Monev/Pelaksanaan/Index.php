<?php

namespace App\Livewire\Monev\Pelaksanaan;

use App\Models\MonevPelaksanaan;
use App\Models\MonevPeriode;
use App\Models\UnitKerja;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    #[Url]
    public ?int $periode = null;

    public string $search        = '';
    public string $filterUnit    = '';
    public string $filterStatus  = '';

    public bool $showDeleteModal = false;
    public ?int $deletingId = null;
    public string $deletingName = '';

    public function mount(): void
    {
        if (! $this->periode) {
            $this->periode = MonevPeriode::where('status', 'aktif')->orderByDesc('tanggal_mulai')->value('id');
        }
    }

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingPeriode(): void { $this->resetPage(); }
    public function updatingFilterUnit(): void { $this->resetPage(); }
    public function updatingFilterStatus(): void { $this->resetPage(); }

    public function confirmDelete(int $id): void
    {
        $p = MonevPelaksanaan::findOrFail($id);
        abort_unless(auth()->user()->canManageMonevUnit($p->unit_kerja_id), 403);
        $this->deletingId = $id;
        $this->deletingName = $p->indikator ?? $p->sasaranMutu?->judul ?? '-';
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        if ($this->deletingId) {
            $p = MonevPelaksanaan::findOrFail($this->deletingId);
            abort_unless(auth()->user()->canManageMonevUnit($p->unit_kerja_id), 403);
            $p->delete();
            session()->flash('success', 'Data monev dihapus.');
        }
        $this->showDeleteModal = false;
        $this->deletingId = null;
    }

    public function render(): \Illuminate\View\View
    {
        // Non-institusi hanya melihat monev unit lingkupnya.
        $scopeUnits = auth()->user()->isInstitutionalManager() ? null : (auth()->user()->accessibleUnitIds() ?? []);

        $items = MonevPelaksanaan::with(['periode', 'unitKerja', 'sasaranMutu', 'standarMutu', 'pelapor'])
            ->when($scopeUnits !== null, fn($q) => $q->whereIn('unit_kerja_id', $scopeUnits))
            ->when($this->periode, fn($q) => $q->where('monev_periode_id', $this->periode))
            ->when($this->search, fn($q) => $q->where(function ($qq) {
                $qq->where('indikator', 'like', "%{$this->search}%")
                   ->orWhereHas('sasaranMutu', fn($s) => $s->where('judul', 'like', "%{$this->search}%"));
            }))
            ->when($this->filterUnit, fn($q) => $q->where('unit_kerja_id', $this->filterUnit))
            ->when($this->filterStatus, fn($q) => $q->where('status_capaian', $this->filterStatus))
            ->orderByDesc('tanggal_monev')
            ->paginate(15);

        $periodes = MonevPeriode::orderByDesc('tanggal_mulai')->get();
        $selectedPeriode = $this->periode ? MonevPeriode::find($this->periode) : null;
        // Dropdown filter unit dibatasi ke lingkup pengguna (institusi: semua).
        $unitKerjas = UnitKerja::where('is_active', true)
            ->when($scopeUnits !== null, fn($q) => $q->whereIn('id', $scopeUnits))
            ->orderBy('nama_unit')->get();

        // Stats per periode (4 kategori pemenuhan + belum dinilai)
        $base = fn () => MonevPelaksanaan::when($scopeUnits !== null, fn($q) => $q->whereIn('unit_kerja_id', $scopeUnits))
            ->when($this->periode, fn($q) => $q->where('monev_periode_id', $this->periode));
        $stats = [
            'total'          => $base()->count(),
            'memenuhi'       => $base()->where('status_capaian', 'memenuhi')->count(),
            'melampaui'      => $base()->where('status_capaian', 'melampaui')->count(),
            'belum_memenuhi' => $base()->where('status_capaian', 'belum_memenuhi')->count(),
            'menyimpang'     => $base()->where('status_capaian', 'menyimpang')->count(),
            'belum'          => $base()->where('status_capaian', 'belum_dinilai')->count(),
        ];

        return view('livewire.monev.pelaksanaan.index', compact('items', 'periodes', 'selectedPeriode', 'unitKerjas', 'stats'));
    }
}
