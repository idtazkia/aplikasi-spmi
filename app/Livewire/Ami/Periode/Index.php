<?php

namespace App\Livewire\Ami\Periode;

use App\Models\AmiPeriode;
use App\Models\TahunAkademik;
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

    public bool $showModal = false;
    public ?int $editingId = null;

    public ?int   $tahun_akademik_id = null;
    public string $nama              = '';
    public string $deskripsi         = '';
    public ?string $tanggal_mulai    = null;
    public ?string $tanggal_selesai  = null;
    public string $status            = 'draft';
    public string $sk_no             = '';

    public bool $showDeleteModal = false;
    public ?int $deletingId      = null;
    public string $deletingName  = '';

    public function mount(): void
    {
        // Default filter ke tahun akademik aktif
        $this->filterTa = (string) (TahunAkademik::aktif()?->id ?? '');
    }

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingFilterStatus(): void { $this->resetPage(); }
    public function updatingFilterTa(): void { $this->resetPage(); }

    public function openCreate(): void
    {
        abort_unless(auth()->user()->can('ami.view'), 403);
        $this->resetValidation();
        $this->reset(['editingId', 'nama', 'deskripsi', 'sk_no']);
        $aktifTa = TahunAkademik::aktif();
        $this->tahun_akademik_id = $aktifTa?->id;
        $this->tanggal_mulai = now()->format('Y-m-d');
        $this->tanggal_selesai = now()->addMonths(3)->format('Y-m-d');
        $this->status = 'draft';
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $this->resetValidation();
        $p = AmiPeriode::findOrFail($id);
        $this->editingId         = $id;
        $this->tahun_akademik_id = $p->tahun_akademik_id;
        $this->nama              = $p->nama;
        $this->deskripsi         = $p->deskripsi ?? '';
        $this->tanggal_mulai     = $p->tanggal_mulai?->format('Y-m-d');
        $this->tanggal_selesai   = $p->tanggal_selesai?->format('Y-m-d');
        $this->status            = $p->status;
        $this->sk_no             = $p->sk_no ?? '';
        $this->showModal = true;
    }

    public function save(): void
    {
        abort_unless(auth()->user()->can('ami.view'), 403);
        $this->validate([
            'tahun_akademik_id' => 'required|exists:tahun_akademiks,id',
            'nama'              => 'required|string|max:255',
            'deskripsi'         => 'nullable|string|max:2000',
            'tanggal_mulai'     => 'required|date',
            'tanggal_selesai'   => 'required|date|after_or_equal:tanggal_mulai',
            'status'            => 'required|in:draft,aktif,selesai,dibatalkan',
            'sk_no'             => 'nullable|string|max:100',
        ]);

        $data = [
            'tahun_akademik_id' => $this->tahun_akademik_id,
            'nama'              => $this->nama,
            'deskripsi'         => $this->deskripsi ?: null,
            'tanggal_mulai'     => $this->tanggal_mulai,
            'tanggal_selesai'   => $this->tanggal_selesai,
            'status'            => $this->status,
            'sk_no'             => $this->sk_no ?: null,
        ];

        if ($this->editingId) {
            AmiPeriode::findOrFail($this->editingId)->update($data);
            session()->flash('success', 'Periode AMI berhasil diperbarui.');
        } else {
            $data['created_by'] = auth()->id();
            AmiPeriode::create($data);
            session()->flash('success', 'Periode AMI berhasil ditambah.');
        }

        $this->showModal = false;
    }

    public function confirmDelete(int $id): void
    {
        abort_unless(auth()->user()->can('ami.view'), 403);
        $p = AmiPeriode::withCount('jadwals')->findOrFail($id);
        if ($p->jadwals_count > 0) {
            session()->flash('error', 'Periode tidak bisa dihapus karena masih memiliki jadwal audit.');
            return;
        }
        $this->deletingId   = $id;
        $this->deletingName = $p->nama;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        abort_unless(auth()->user()->can('ami.view'), 403);
        if ($this->deletingId) {
            AmiPeriode::findOrFail($this->deletingId)->delete();
            session()->flash('success', "Periode \"{$this->deletingName}\" dihapus.");
        }
        $this->showDeleteModal = false;
        $this->deletingId = null;
    }

    public function render(): \Illuminate\View\View
    {
        $periodes = AmiPeriode::with(['tahunAkademik', 'creator', 'skDocument'])
            ->withCount(['jadwals as jadwals_count', 'jadwals as jadwals_selesai_count' => fn($q) => $q->where('status', 'selesai')])
            ->when($this->search, fn($q) => $q->where('nama', 'like', "%{$this->search}%"))
            ->when($this->filterStatus, fn($q) => $q->where('status', $this->filterStatus))
            ->when($this->filterTa, fn($q) => $q->where('tahun_akademik_id', $this->filterTa))
            ->orderByDesc('tanggal_mulai')
            ->paginate(15);

        $tahunAkademiks = TahunAkademik::orderByDesc('tahun_mulai')->orderBy('semester')->get();
        $aktifPeriode = AmiPeriode::with('tahunAkademik')
            ->withCount(['jadwals', 'jadwals as jadwals_selesai_count' => fn($q) => $q->where('status', 'selesai')])
            ->where('status', 'aktif')->orderByDesc('tanggal_mulai')->first();

        return view('livewire.ami.periode.index', compact('periodes', 'tahunAkademiks', 'aktifPeriode'));
    }
}
