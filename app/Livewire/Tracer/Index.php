<?php

namespace App\Livewire\Tracer;

use App\Models\ProgramStudi;
use App\Models\TracerAlumni;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public string $search       = '';
    public string $filterProdi  = '';
    public string $filterTahun  = '';
    public string $filterStatus = '';

    public bool $showDeleteModal = false;
    public ?int $deletingId = null;
    public string $deletingName = '';

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingFilterProdi(): void { $this->resetPage(); }
    public function updatingFilterTahun(): void { $this->resetPage(); }
    public function updatingFilterStatus(): void { $this->resetPage(); }

    public function confirmDelete(int $id): void
    {
        $a = TracerAlumni::findOrFail($id);
        abort_unless(auth()->user()->canManageTracerProdi($a->program_studi_id), 403);
        $this->deletingId = $id;
        $this->deletingName = $a->nama_lengkap;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        if ($this->deletingId) {
            $a = TracerAlumni::findOrFail($this->deletingId);
            abort_unless(auth()->user()->canManageTracerProdi($a->program_studi_id), 403);
            $a->delete();
            session()->flash('success', 'Data alumni dihapus.');
        }
        $this->showDeleteModal = false;
        $this->deletingId = null;
    }

    public function render(): \Illuminate\View\View
    {
        $items = TracerAlumni::with('programStudi')
            ->withCount('kepuasanPengguna')
            ->when($this->search, fn($q) => $q->where(function ($qq) {
                $qq->where('nama_lengkap', 'like', "%{$this->search}%")
                   ->orWhere('nim', 'like', "%{$this->search}%")
                   ->orWhere('nama_perusahaan', 'like', "%{$this->search}%");
            }))
            ->when($this->filterProdi, fn($q) => $q->where('program_studi_id', $this->filterProdi))
            ->when($this->filterTahun, fn($q) => $q->where('tahun_lulus', $this->filterTahun))
            ->when($this->filterStatus, fn($q) => $q->where('status_pekerjaan', $this->filterStatus))
            ->orderByDesc('tahun_lulus')
            ->paginate(15);

        $prodis = ProgramStudi::orderBy('nama')->get();
        $tahunList = TracerAlumni::distinct()->orderByDesc('tahun_lulus')->pluck('tahun_lulus');

        $total = TracerAlumni::count();
        $bekerja = TracerAlumni::where('status_pekerjaan', 'bekerja')->count();
        $avgMasaTunggu = TracerAlumni::whereNotNull('masa_tunggu_bulan')->avg('masa_tunggu_bulan');
        $sesuaiBidang = TracerAlumni::whereIn('kesesuaian_bidang', ['sangat_sesuai', 'sesuai'])->count();

        $stats = [
            'total'           => $total,
            'bekerja'         => $bekerja,
            'persen_bekerja'  => $total > 0 ? round($bekerja / $total * 100, 1) : 0,
            'avg_masa_tunggu' => $avgMasaTunggu ? round($avgMasaTunggu, 1) : 0,
            'sesuai_bidang'   => $sesuaiBidang,
            'persen_sesuai'   => $total > 0 ? round($sesuaiBidang / $total * 100, 1) : 0,
        ];

        return view('livewire.tracer.index', compact('items', 'prodis', 'tahunList', 'stats'));
    }
}
