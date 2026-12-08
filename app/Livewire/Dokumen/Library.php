<?php

namespace App\Livewire\Dokumen;

use App\Models\Document;
use App\Models\UnitKerja;
use App\Services\DocumentService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Library extends Component
{
    use WithPagination, WithFileUploads;

    public string $search       = '';
    public string $filterTipe   = '';
    public string $filterUnit   = '';
    public string $filterStatus = '';
    public string $sort         = 'baru'; // baru | nama | besar

    // Upload modal
    public bool $showUploadModal = false;
    public ?int $editingId       = null;

    public string $nama               = '';
    public string $tipe               = 'umum';
    public string $no_dokumen         = '';
    public string $deskripsi          = '';
    public ?int   $unit_kerja_id      = null;
    public ?string $tanggal_terbit    = null;
    public ?string $tanggal_berlaku   = null;
    public ?string $tanggal_kadaluarsa = null;
    public bool   $is_public          = false;
    public $file = null;
    public ?string $currentFileName   = null;

    // Sumber dokumen: 'file' (unggah berkas) atau 'link' (tautan/URL)
    public string $sumber = 'file';
    public string $url    = '';

    // Berbagi dokumen ke unit lain
    public bool  $share_all       = false;   // bagikan ke SEMUA unit
    public array $share_unit_ids  = [];      // id unit tujuan berbagi

    // New version modal
    public bool $showVersionModal = false;
    public ?int $versioningId     = null;
    public string $newVersi       = '';
    public string $changelog      = '';
    public $newFile = null;

    // Version history modal
    public bool $showHistoryModal = false;
    public ?int $historyDocId     = null;

    // Delete modal
    public bool $showDeleteModal = false;
    public ?int $deletingId      = null;
    public string $deletingName  = '';

    public array $tipeOptions = [
        'umum'      => 'Umum',
        'kebijakan' => 'Kebijakan',
        'manual'    => 'Manual',
        'panduan'   => 'Panduan',
        'pedoman'   => 'Pedoman',
        'standar'   => 'Standar',
        'formulir'  => 'Formulir',
        'bukti'     => 'Bukti',
        'sk'        => 'SK',
        'notulen'   => 'Notulen',
        'laporan'   => 'Laporan',
        'sertifikat' => 'Sertifikat',
    ];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterTipe(): void
    {
        $this->resetPage();
    }

    public function updatingFilterUnit(): void
    {
        $this->resetPage();
    }

    public function updatingFilterStatus(): void
    {
        $this->resetPage();
    }

    public function updatingSort(): void
    {
        $this->resetPage();
    }

    /** Klik kartu statistik = filter status (toggle). */
    public function toggleStatus(string $status): void
    {
        $this->filterStatus = $this->filterStatus === $status ? '' : $status;
        $this->resetPage();
    }

    /** Chip tipe = filter tipe (toggle). */
    public function toggleTipe(string $tipe): void
    {
        $this->filterTipe = $this->filterTipe === $tipe ? '' : $tipe;
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'filterTipe', 'filterUnit', 'filterStatus']);
        $this->resetPage();
    }

    /** Boleh mengelola (edit/versi/hapus) dokumen ini: pengelola unit ATAU pengunggahnya sendiri. */
    private function bisaKelola(Document $doc): bool
    {
        return auth()->user()->canManageDokumenUnit($doc->unit_kerja_id)
            || (int) $doc->created_by === (int) auth()->id();
    }

    public function openUpload(): void
    {
        abort_unless(auth()->check(), 403); // semua role terautentikasi boleh mengunggah
        $this->resetValidation();
        $this->reset([
            'editingId', 'nama', 'no_dokumen', 'deskripsi', 'unit_kerja_id',
            'tanggal_terbit', 'tanggal_berlaku', 'tanggal_kadaluarsa', 'is_public', 'file',
            'share_all', 'share_unit_ids', 'url', 'currentFileName',
        ]);
        $this->sumber = 'file';
        $this->tipe = 'umum';
        $this->unit_kerja_id = auth()->user()->unit_kerja_id;
        $this->showUploadModal = true;
    }

    public function openEdit(int $id): void
    {
        $this->resetValidation();
        $d = Document::findOrFail($id);
        abort_unless($this->bisaKelola($d), 403);
        $this->editingId          = $id;
        $this->sumber             = $d->isLink() ? 'link' : 'file';
        $this->url                = $d->url ?? '';
        $this->nama               = $d->nama;
        $this->tipe               = $d->tipe;
        $this->no_dokumen         = $d->no_dokumen ?? '';
        $this->deskripsi          = $d->deskripsi ?? '';
        $this->unit_kerja_id      = $d->unit_kerja_id;
        $this->tanggal_terbit     = $d->tanggal_terbit?->format('Y-m-d');
        $this->tanggal_berlaku    = $d->tanggal_berlaku?->format('Y-m-d');
        $this->tanggal_kadaluarsa = $d->tanggal_kadaluarsa?->format('Y-m-d');
        $this->is_public          = $d->is_public;
        $this->share_all          = (bool) $d->shared_all;
        $this->share_unit_ids     = $d->sharedUnits()->pluck('unit_kerjas.id')->map(fn ($i) => (int) $i)->all();
        $this->file               = null;
        $this->currentFileName    = $d->isLink() ? null : $d->namaFileTampil();
        $this->showUploadModal    = true;
    }

    public function save(DocumentService $service): void
    {
        $u = auth()->user();
        abort_unless($u !== null, 403);
        if ($this->editingId) {
            abort_unless($this->bisaKelola(Document::findOrFail($this->editingId)), 403);
        }
        // Non-pengelola institusi (termasuk pengunggah biasa) selalu atas nama unitnya sendiri.
        if (!$u->isInstitutionalManager()) {
            $this->unit_kerja_id = $u->unit_kerja_id;
        }

        $rules = [
            'nama'               => 'required|string|max:255',
            'tipe'               => 'required|string|in:' . implode(',', array_keys($this->tipeOptions)),
            'no_dokumen'         => 'nullable|string|max:100',
            'deskripsi'          => 'nullable|string|max:2000',
            'unit_kerja_id'      => 'nullable|exists:unit_kerjas,id',
            'tanggal_terbit'     => 'nullable|date',
            'tanggal_berlaku'    => 'nullable|date',
            'tanggal_kadaluarsa' => 'nullable|date|after_or_equal:tanggal_berlaku',
            'is_public'          => 'boolean',
            'share_all'          => 'boolean',
            'share_unit_ids'     => 'array',
            'share_unit_ids.*'   => 'integer|exists:unit_kerjas,id',
        ];

        $rules['sumber'] = 'required|in:file,link';
        // Sumber FILE: berkas wajib saat unggah baru, opsional saat edit metadata.
        // Sumber LINK: URL wajib.
        if ($this->sumber === 'link') {
            $rules['url'] = 'required|url|max:2048';
        } else {
            $rules['file'] = ($this->editingId || $this->url)  // saat edit dok-file, berkas opsional
                ? 'nullable|file|max:25600|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,png,jpg,jpeg'
                : 'required|file|max:25600|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,png,jpg,jpeg';
        }

        $this->validate($rules, [
            'nama.required' => 'Nama dokumen wajib diisi.',
            'tipe.required' => 'Tipe dokumen wajib dipilih.',
            'file.required' => 'File dokumen wajib diunggah.',
            'file.max'      => 'Ukuran file maksimal 25 MB.',
            'file.mimes'    => 'Format file tidak didukung. Gunakan PDF, Word, Excel, PowerPoint, atau gambar.',
            'url.required'  => 'Tautan (URL) wajib diisi.',
            'url.url'       => 'Format tautan tidak valid (harus diawali http:// atau https://).',
            'tanggal_kadaluarsa.after_or_equal' => 'Tanggal kadaluarsa harus sama atau setelah tanggal berlaku.',
        ]);

        $meta = [
            'nama'               => $this->nama,
            'tipe'               => $this->tipe,
            'no_dokumen'         => $this->no_dokumen ?: null,
            'deskripsi'          => $this->deskripsi ?: null,
            'unit_kerja_id'      => $this->unit_kerja_id,
            'tanggal_terbit'     => $this->tanggal_terbit ?: null,
            'tanggal_berlaku'    => $this->tanggal_berlaku ?: null,
            'tanggal_kadaluarsa' => $this->tanggal_kadaluarsa ?: null,
            'is_public'          => $this->is_public,
            'shared_all'         => $this->share_all,
        ];

        if ($this->editingId) {
            $doc = Document::findOrFail($this->editingId);
            if ($this->sumber === 'link') {
                // Jadikan/tetapkan sebagai dokumen-tautan (bersihkan jejak berkas bila ada).
                $doc->update($meta + ['url' => $this->url, 'file_path' => null, 'mime_type' => null, 'hash' => null]);
            } else {
                $doc->update($meta + ['url' => null]);
                if ($this->file) {
                    $service->uploadNewVersion($doc, $this->file, $doc->versi, 'Update metadata + file baru');
                }
            }
            session()->flash('success', "Dokumen \"{$this->nama}\" berhasil diperbarui.");
        } else {
            $doc = $this->sumber === 'link'
                ? $service->createLink($this->url, $meta)
                : $service->upload($this->file, $meta);
            session()->flash('success', $this->sumber === 'link'
                ? "Tautan \"{$this->nama}\" berhasil ditambahkan."
                : "Dokumen \"{$this->nama}\" berhasil diunggah.");
        }

        // Sinkron unit berbagi (kosong bila shared_all supaya tak dobel).
        $doc->sharedUnits()->sync($this->share_all ? [] : array_map('intval', $this->share_unit_ids));

        $this->showUploadModal = false;
        $this->reset(['editingId', 'nama', 'no_dokumen', 'deskripsi', 'file', 'url', 'share_all', 'share_unit_ids']);
    }

    public function openVersion(int $id): void
    {
        $this->resetValidation();
        $this->reset(['newVersi', 'changelog', 'newFile']);
        $this->versioningId = $id;
        $doc = Document::findOrFail($id);
        abort_unless($this->bisaKelola($doc), 403);
        $this->newVersi = $this->bumpVersion($doc->versi);
        $this->showVersionModal = true;
    }

    public function saveNewVersion(DocumentService $service): void
    {
        $this->validate([
            'newVersi'  => 'required|string|max:20',
            'changelog' => 'nullable|string|max:1000',
            'newFile'   => 'required|file|max:25600|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,png,jpg,jpeg',
        ], [
            'newVersi.required' => 'Nomor versi wajib diisi.',
            'newFile.required'  => 'File versi baru wajib diunggah.',
            'newFile.max'       => 'Ukuran file maksimal 25 MB.',
        ]);

        $doc = Document::findOrFail($this->versioningId);
        abort_unless($this->bisaKelola($doc), 403);
        $service->uploadNewVersion($doc, $this->newFile, $this->newVersi, $this->changelog ?: null);

        session()->flash('success', "Versi baru ({$this->newVersi}) berhasil diunggah.");
        $this->showVersionModal = false;
        $this->reset(['versioningId', 'newVersi', 'changelog', 'newFile']);
    }

    public function openHistory(int $id): void
    {
        $this->historyDocId = $id;
        $this->showHistoryModal = true;
    }

    public function approve(int $id, DocumentService $service): void
    {
        abort_unless(auth()->user()->canApproveDokumen(), 403);
        $doc = Document::findOrFail($id);
        $service->approve($doc);
        session()->flash('success', "Dokumen \"{$doc->nama}\" telah disetujui.");
    }

    public function submitForReview(int $id, DocumentService $service): void
    {
        $doc = Document::findOrFail($id);
        abort_unless($this->bisaKelola($doc), 403);
        $service->submit($doc);
        session()->flash('success', "Dokumen \"{$doc->nama}\" diajukan untuk direview.");
    }

    public function confirmDelete(int $id): void
    {
        $d = Document::findOrFail($id);
        abort_unless($this->bisaKelola($d), 403);
        $this->deletingId   = $id;
        $this->deletingName = $d->nama;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        if ($this->deletingId) {
            $d = Document::findOrFail($this->deletingId);
            abort_unless($this->bisaKelola($d), 403);
            $d->delete();
            session()->flash('success', "Dokumen \"{$this->deletingName}\" berhasil dihapus.");
        }
        $this->showDeleteModal = false;
        $this->deletingId = null;
    }

    protected function bumpVersion(string $current): string
    {
        if (preg_match('/^(\d+)\.(\d+)$/', $current, $m)) {
            return $m[1] . '.' . ((int) $m[2] + 1);
        }
        return $current . '.1';
    }

    public function render(): \Illuminate\View\View
    {
        // Filter dasar (visibilitas unit + search+unit+status) — daftar, chip tipe, statistik.
        $viewer = auth()->user();
        $applyBase = fn($q) => $q
            ->visibleTo($viewer)
            ->when($this->search, fn($qq) => $qq->where(function ($w) {
                $w->where('nama', 'like', "%{$this->search}%")
                  ->orWhere('no_dokumen', 'like', "%{$this->search}%")
                  ->orWhereHas('unitKerja', fn($u) => $u->where('nama_unit', 'like', "%{$this->search}%"));
            }))
            ->when($this->filterUnit, fn($qq) => $qq->where('unit_kerja_id', $this->filterUnit))
            ->when($this->filterStatus, fn($qq) => $qq->where('status', $this->filterStatus));

        $documents = Document::with(['unitKerja', 'creator', 'approver'])
            ->withCount('versions')
            ->tap($applyBase)
            ->when($this->filterTipe, fn($q) => $q->where('tipe', $this->filterTipe))
            ->when($this->sort === 'nama', fn($q) => $q->orderBy('nama'))
            ->when($this->sort === 'besar', fn($q) => $q->orderByDesc('file_size'))
            ->when(! in_array($this->sort, ['nama', 'besar'], true), fn($q) => $q->orderByDesc('created_at'))
            ->paginate(15);

        // Hitungan per tipe (untuk chip filter) mengikuti filter dasar, tanpa filter tipe.
        $tipeCounts = Document::query()->tap($applyBase)
            ->selectRaw('tipe, COUNT(*) c')->groupBy('tipe')->pluck('c', 'tipe')->all();

        $unitKerjas = UnitKerja::where('is_active', true)->orderBy('nama_unit')->get();

        // Dropdown unit pada form upload dibatasi ke unit yang boleh dikelola
        // (institusi: semua; unit: lingkupnya sendiri). Filter daftar tetap penuh.
        $scopeUnits = auth()->user()->isInstitutionalManager() ? null : (auth()->user()->accessibleUnitIds() ?? []);
        $formUnitKerjas = $scopeUnits === null
            ? $unitKerjas
            : $unitKerjas->whereIn('id', array_map('intval', $scopeUnits))->values();

        $stats = [
            'total'    => Document::visibleTo($viewer)->count(),
            'approved' => Document::visibleTo($viewer)->where('status', 'approved')->count(),
            'review'   => Document::visibleTo($viewer)->where('status', 'review')->count(),
            'draft'    => Document::visibleTo($viewer)->where('status', 'draft')->count(),
        ];

        $historyVersions = collect();
        $historyDoc = null;
        if ($this->showHistoryModal && $this->historyDocId) {
            $historyDoc = Document::find($this->historyDocId);
            $historyVersions = $historyDoc ? $historyDoc->versions()->with('creator')->get() : collect();
        }

        return view('livewire.dokumen.library', compact(
            'documents', 'unitKerjas', 'formUnitKerjas', 'stats', 'tipeCounts', 'historyVersions', 'historyDoc'
        ));
    }
}
