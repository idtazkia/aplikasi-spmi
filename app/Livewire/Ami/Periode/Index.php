<?php

namespace App\Livewire\Ami\Periode;

use App\Models\AmiPeriode;
use App\Models\Document;
use App\Models\TahunAkademik;
use App\Services\DocumentService;
use Illuminate\Support\Facades\Storage;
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

    // Upload dokumen: SK (1 file) + Korespondensi (banyak file), PDF.
    public $sk_file = null;
    public array $korespondensi_files = [];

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
        $this->reset(['editingId', 'nama', 'deskripsi', 'sk_no', 'sk_file', 'korespondensi_files']);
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
        $this->reset(['sk_file', 'korespondensi_files']);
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

    public function save(DocumentService $service): void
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
            'sk_file'                 => 'nullable|file|mimes:pdf|max:20480',
            'korespondensi_files'     => 'nullable|array|max:20',
            'korespondensi_files.*'   => 'file|mimes:pdf|max:20480',
        ], [], [
            'sk_file' => 'SK', 'korespondensi_files.*' => 'korespondensi',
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
            $periode = AmiPeriode::findOrFail($this->editingId);
            $periode->update($data);
            $pesan = 'diperbarui';
        } else {
            $data['created_by'] = auth()->id();
            $periode = AmiPeriode::create($data);
            $pesan = 'ditambah';
        }

        // SK (1 file) — ganti bila ada unggahan baru (hapus SK lama).
        if ($this->sk_file) {
            $doc = $service->upload($this->sk_file, [
                'nama'       => 'SK Periode AMI: ' . $periode->nama,
                'tipe'       => 'sk_ami_periode',
                'no_dokumen' => $periode->sk_no,
            ], $periode);
            $lama = $periode->skDocument;
            $periode->update(['sk_document_id' => $doc->id]);
            $this->hapusDoc($lama);
        }

        // Korespondensi (banyak file) — ditambahkan.
        foreach ($this->korespondensi_files as $f) {
            if (! $f) continue;
            $service->upload($f, [
                'nama' => 'Korespondensi AMI: ' . ($f->getClientOriginalName() ?: $periode->nama),
                'tipe' => 'korespondensi_ami_periode',
            ], $periode);
        }

        session()->flash('success', "Periode AMI berhasil {$pesan}.");
        $this->reset(['sk_file', 'korespondensi_files']);
        $this->showModal = false;
    }

    /** Hapus 1 dokumen korespondensi milik periode yang diedit. */
    public function hapusKorespondensi(int $docId): void
    {
        abort_unless(auth()->user()->can('ami.view'), 403);
        $doc = Document::where('id', $docId)
            ->where('tipe', 'korespondensi_ami_periode')
            ->where('kategori_type', AmiPeriode::class)
            ->where('kategori_id', $this->editingId)
            ->first();
        $this->hapusDoc($doc);
    }

    /** Hapus SK periode yang diedit. */
    public function hapusSk(): void
    {
        abort_unless(auth()->user()->can('ami.view'), 403);
        if (! $this->editingId) return;
        $periode = AmiPeriode::findOrFail($this->editingId);
        $doc = $periode->skDocument;
        $periode->update(['sk_document_id' => null]);
        $this->hapusDoc($doc);
    }

    private function hapusDoc(?Document $doc): void
    {
        if (! $doc) return;
        Storage::disk('public')->delete($doc->file_path);
        $doc->delete();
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

        // Dokumen (SK + korespondensi) periode yang sedang diedit — untuk ditampilkan di modal.
        $editDocs = ($this->showModal && $this->editingId)
            ? AmiPeriode::with(['skDocument', 'korespondensiDocs'])->find($this->editingId)
            : null;

        return view('livewire.ami.periode.index', compact('periodes', 'tahunAkademiks', 'aktifPeriode', 'editDocs'));
    }
}
