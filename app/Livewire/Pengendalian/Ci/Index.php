<?php

namespace App\Livewire\Pengendalian\Ci;

use App\Models\CiAktivitas;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public string $search           = '';
    public string $filterSumber     = '';
    public string $filterKategori   = '';
    public string $filterStatus     = '';

    public bool $showDeleteModal = false;
    public ?int $deletingId      = null;
    public string $deletingName  = '';

    public array $sumberOptions = [
        'rtm'                => 'RTM',
        'ami'                => 'AMI',
        'monev'              => 'Monev',
        'survei'             => 'Survei',
        'tracer'             => 'Tracer Study',
        'benchmarking'       => 'Benchmarking',
        'inisiatif_internal' => 'Inisiatif Internal',
    ];

    public array $kategoriOptions = [
        'kurikulum'    => 'Kurikulum',
        'sdm'          => 'SDM',
        'sarpras'      => 'Sarpras',
        'penelitian'   => 'Penelitian',
        'pkm'          => 'PkM',
        'tata_kelola'  => 'Tata Kelola',
        'mahasiswa'    => 'Mahasiswa',
        'kerjasama'    => 'Kerjasama',
        'lainnya'      => 'Lainnya',
    ];

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingFilterSumber(): void { $this->resetPage(); }
    public function updatingFilterKategori(): void { $this->resetPage(); }
    public function updatingFilterStatus(): void { $this->resetPage(); }

    public function confirmDelete(int $id): void
    {
        abort_unless(auth()->user()->can('pengendalian.manage'), 403);
        $c = CiAktivitas::findOrFail($id);
        $this->deletingId   = $id;
        $this->deletingName = $c->judul;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        abort_unless(auth()->user()->can('pengendalian.manage'), 403);
        if ($this->deletingId) {
            CiAktivitas::findOrFail($this->deletingId)->delete();
            session()->flash('success', "CI \"{$this->deletingName}\" dihapus.");
        }
        $this->showDeleteModal = false;
        $this->deletingId = null;
    }

    public function markSelesai(int $id): void
    {
        abort_unless(auth()->user()->can('pengendalian.manage'), 403);
        $c = CiAktivitas::findOrFail($id);
        $c->update([
            'status'          => 'selesai',
            'tanggal_selesai' => $c->tanggal_selesai ?? now()->format('Y-m-d'),
        ]);
        session()->flash('success', 'Aktivitas ditandai selesai.');
    }

    public function render(): \Illuminate\View\View
    {
        $items = CiAktivitas::with(['picUnit', 'picUser', 'creator'])
            ->when($this->search, fn($q) => $q->where('judul', 'like', "%{$this->search}%"))
            ->when($this->filterSumber, fn($q) => $q->where('sumber', $this->filterSumber))
            ->when($this->filterKategori, fn($q) => $q->where('kategori_peningkatan', $this->filterKategori))
            ->when($this->filterStatus, fn($q) => $q->where('status', $this->filterStatus))
            ->orderByDesc('created_at')
            ->paginate(15);

        $stats = [
            'total'       => CiAktivitas::count(),
            'in_progress' => CiAktivitas::where('status', 'in_progress')->count(),
            'selesai'     => CiAktivitas::where('status', 'selesai')->count(),
            'rencana'     => CiAktivitas::where('status', 'rencana')->count(),
        ];

        return view('livewire.pengendalian.ci.index', compact('items', 'stats'));
    }
}
