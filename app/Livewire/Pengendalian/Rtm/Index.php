<?php

namespace App\Livewire\Pengendalian\Rtm;

use App\Models\Rtm;
use App\Models\TahunAkademik;
use App\Models\UnitKerja;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public string $search       = '';
    public string $filterStatus = '';
    public string $filterTa     = '';
    public string $filterUnit   = '';

    public bool $showDeleteModal = false;
    public ?int $deletingId      = null;
    public string $deletingName  = '';

    /**
     * Konten menu ini adaptif: pengelola (pengendalian.view) melihat SEMUA RTM di
     * cakupannya + kelola; user lain hanya melihat RTM tempat dirinya jadi peserta,
     * read-only — jadi satu menu "RTM" tetap relevan buat siapa pun yang login.
     */
    public bool $bisaKelola = false;

    public function mount(): void
    {
        $this->bisaKelola = auth()->user()->can('pengendalian.view');
        // Default filter ke tahun akademik aktif
        $this->filterTa = (string) (TahunAkademik::aktif()?->id ?? '');
    }

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingFilterStatus(): void { $this->resetPage(); }
    public function updatingFilterTa(): void { $this->resetPage(); }
    public function updatingFilterUnit(): void { $this->resetPage(); }

    public function confirmDelete(int $id): void
    {
        abort_unless($this->bisaKelola, 403);
        $r = Rtm::findOrFail($id);
        abort_unless(auth()->user()->canManageRtmUnit($r->unit_kerja_id), 403);
        $this->deletingId   = $id;
        $this->deletingName = $r->nama;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        abort_unless($this->bisaKelola, 403);
        if ($this->deletingId) {
            $r = Rtm::findOrFail($this->deletingId);
            abort_unless(auth()->user()->canManageRtmUnit($r->unit_kerja_id), 403);
            $r->delete();
            session()->flash('success', "RTM \"{$this->deletingName}\" dihapus.");
        }
        $this->showDeleteModal = false;
        $this->deletingId = null;
    }

    /** Unit-unit yang RTM-nya boleh dilihat user ini (null = semua/institusi). */
    private function scopeUnitIds(): ?array
    {
        $user = auth()->user();
        if ($user->isInstitutionalManager()) return null;
        return $user->accessibleUnitIds() ?? [];
    }

    public function render(): \Illuminate\View\View
    {
        if (! $this->bisaKelola) {
            // Bukan pengelola RTM: cukup daftar RTM tempat user ini terdaftar sbg peserta,
            // read-only — tanpa filter/stats/aksi kelola.
            $rtms = Rtm::whereHas('pesertas', fn ($q) => $q->where('user_id', auth()->id()))
                ->with(['tahunAkademik', 'unitKerja', 'pemimpinRapat'])
                ->withCount(['pesertas', 'keputusans'])
                ->orderByDesc('tanggal')
                ->paginate(15);

            return view('livewire.pengendalian.rtm.index', [
                'rtms' => $rtms, 'tahunAkademiks' => collect(), 'unitKerjas' => collect(), 'stats' => null,
            ]);
        }

        $scopeUnitIds = $this->scopeUnitIds();
        $userId = auth()->id();

        // Cakupan unit ATAU RTM tempat user ini diundang sbg peserta — pimpinan unit (mis.
        // kaprodi) sering diundang ke RTM tingkat Fakultas/Universitas di luar unit yg ia
        // kelola sendiri; whereIn unit murni akan menyembunyikan RTM itu (unit_kerja_id-nya
        // null/beda) padahal ia terdaftar sbg peserta & berhak melihatnya di daftar kelola.
        $scopeQuery = fn ($q) => $q->where(
            fn ($q2) => $q2->whereIn('unit_kerja_id', $scopeUnitIds)
                ->orWhereHas('pesertas', fn ($q3) => $q3->where('user_id', $userId))
        );

        $rtms = Rtm::with(['tahunAkademik', 'unitKerja', 'pemimpinRapat'])
            ->withCount(['pesertas', 'keputusans', 'keputusans as keputusans_closed_count' => fn($q) => $q->where('status_tindak_lanjut', 'closed')])
            ->when($scopeUnitIds !== null, $scopeQuery)
            ->when($this->search, fn($q) => $q->where('nama', 'like', "%{$this->search}%"))
            ->when($this->filterStatus, fn($q) => $q->where('status', $this->filterStatus))
            ->when($this->filterTa, fn($q) => $q->where('tahun_akademik_id', $this->filterTa))
            ->when($this->filterUnit !== '', fn($q) => $this->filterUnit === 'universitas'
                ? $q->whereNull('unit_kerja_id')
                : $q->where('unit_kerja_id', $this->filterUnit))
            ->orderByDesc('tanggal')
            ->paginate(15);

        $tahunAkademiks = TahunAkademik::orderByDesc('tahun_mulai')->orderBy('semester')->get();
        $unitKerjas = UnitKerja::where('is_active', true)
            ->when($scopeUnitIds !== null, fn($q) => $q->whereIn('id', $scopeUnitIds))
            ->orderBy('nama_unit')->get();

        $baseStats = Rtm::when($scopeUnitIds !== null, $scopeQuery);
        $stats = [
            'total'         => (clone $baseStats)->count(),
            'rencana'       => (clone $baseStats)->where('status', 'rencana')->count(),
            'terlaksana'    => (clone $baseStats)->where('status', 'terlaksana')->count(),
            'selesai'       => (clone $baseStats)->where('status', 'selesai')->count(),
        ];

        return view('livewire.pengendalian.rtm.index', compact('rtms', 'tahunAkademiks', 'unitKerjas', 'stats'));
    }
}
