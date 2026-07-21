<?php

namespace App\Livewire\Dokumen;

use App\Models\Document;
use App\Models\MasterReferensi;
use App\Services\DocumentService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Referensi extends Component
{
    use WithPagination, WithFileUploads;

    public string $search      = '';
    public string $filterJenis = '';

    // Form modal
    public bool $showModal = false;
    public ?int $editingId = null;

    public string $judul     = '';
    public string $jenis     = 'regulasi';
    public string $deskripsi = '';

    // Sumber dokumen: 'file' (unggah), 'link' (URL), atau 'arsip' (pilih dokumen yang sudah ada)
    public string $sumber = 'file';
    public $file = null;
    public string $url = '';
    public ?int $document_id = null;      // dipilih dari Pusat Arsip
    public string $arsipSearch = '';       // pencarian saat memilih dari arsip

    // Delete modal
    public bool $showDeleteModal = false;
    public ?int $deletingId      = null;
    public string $deletingName  = '';

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingFilterJenis(): void { $this->resetPage(); }

    private function bisaKelola(): bool
    {
        return auth()->user()?->can('rip.manage') ?? false;
    }

    public function openCreate(): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->resetValidation();
        $this->reset(['editingId', 'judul', 'deskripsi', 'file', 'url', 'document_id', 'arsipSearch']);
        $this->jenis  = 'regulasi';
        $this->sumber = 'file';
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->resetValidation();
        $r = MasterReferensi::findOrFail($id);
        $this->editingId   = $id;
        $this->judul       = $r->judul;
        $this->jenis       = $r->jenis;
        $this->deskripsi   = $r->deskripsi ?? '';
        $this->document_id = $r->document_id;
        $this->file        = null;
        $this->url         = '';
        $this->arsipSearch = '';
        // Saat edit, default ke sumber 'arsip' (dokumen tertaut sudah ada); pengguna bisa ganti berkas/tautan.
        $this->sumber = 'arsip';
        $this->showModal = true;
    }

    public function save(DocumentService $service): void
    {
        abort_unless($this->bisaKelola(), 403);

        $rules = [
            'judul'     => 'required|string|max:255',
            'jenis'     => 'required|string|in:' . implode(',', array_keys(MasterReferensi::$jenisOptions)),
            'deskripsi' => 'nullable|string|max:2000',
            'sumber'    => 'required|in:file,link,arsip',
        ];
        if ($this->sumber === 'link') {
            $rules['url'] = 'required|url|max:2048';
        } elseif ($this->sumber === 'arsip') {
            $rules['document_id'] = 'required|exists:documents,id';
        } else { // file
            $rules['file'] = $this->editingId
                ? 'nullable|file|max:25600|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,png,jpg,jpeg'
                : 'required|file|max:25600|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,png,jpg,jpeg';
        }

        $this->validate($rules, [
            'judul.required'       => 'Judul referensi wajib diisi.',
            'jenis.required'       => 'Jenis referensi wajib dipilih.',
            'url.required'         => 'Tautan (URL) wajib diisi.',
            'url.url'              => 'Format tautan tidak valid (harus diawali http:// atau https://).',
            'file.required'        => 'Berkas wajib diunggah.',
            'file.max'             => 'Ukuran file maksimal 25 MB.',
            'file.mimes'           => 'Format file tidak didukung. Gunakan PDF, Word, Excel, PowerPoint, atau gambar.',
            'document_id.required' => 'Pilih salah satu dokumen dari Pusat Arsip.',
        ]);

        // Tentukan dokumen tertaut. Berkas & tautan otomatis MASUK ke Pusat Arsip.
        $docMeta = [
            'nama'          => $this->judul,
            'tipe'          => 'umum',
            'deskripsi'     => $this->deskripsi ?: null,
            'unit_kerja_id' => auth()->user()->unit_kerja_id,
        ];

        if ($this->sumber === 'link') {
            $doc = $service->createLink($this->url, $docMeta);
            $docId = $doc->id;
        } elseif ($this->sumber === 'file') {
            if ($this->file) {
                $doc = $service->upload($this->file, $docMeta);
                $docId = $doc->id;
            } else {
                $docId = $this->document_id; // edit tanpa ganti berkas → pertahankan dokumen lama
            }
        } else { // arsip
            $docId = $this->document_id;
        }

        if ($this->editingId) {
            $r = MasterReferensi::findOrFail($this->editingId);
            $r->update([
                'judul'       => $this->judul,
                'jenis'       => $this->jenis,
                'deskripsi'   => $this->deskripsi ?: null,
                'document_id' => $docId,
            ]);
            session()->flash('success', "Referensi \"{$this->judul}\" berhasil diperbarui.");
        } else {
            MasterReferensi::create([
                'judul'       => $this->judul,
                'jenis'       => $this->jenis,
                'deskripsi'   => $this->deskripsi ?: null,
                'document_id' => $docId,
                'created_by'  => auth()->id(),
            ]);
            session()->flash('success', "Referensi \"{$this->judul}\" berhasil ditambahkan.");
        }

        $this->showModal = false;
        $this->reset(['editingId', 'judul', 'deskripsi', 'file', 'url', 'document_id', 'arsipSearch']);
    }

    public function confirmDelete(int $id): void
    {
        abort_unless($this->bisaKelola(), 403);
        $r = MasterReferensi::findOrFail($id);
        $this->deletingId   = $id;
        $this->deletingName = $r->judul;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        abort_unless($this->bisaKelola(), 403);
        if ($this->deletingId) {
            MasterReferensi::findOrFail($this->deletingId)->delete();
            session()->flash('success', "Referensi \"{$this->deletingName}\" berhasil dihapus.");
        }
        $this->showDeleteModal = false;
        $this->deletingId = null;
    }

    public function render(): \Illuminate\View\View
    {
        $viewer = auth()->user();

        $referensis = MasterReferensi::with(['document', 'creator'])
            ->when($this->search, fn ($q) => $q->where(function ($w) {
                $w->where('judul', 'like', "%{$this->search}%")
                  ->orWhere('deskripsi', 'like', "%{$this->search}%");
            }))
            ->when($this->filterJenis, fn ($q) => $q->where('jenis', $this->filterJenis))
            ->orderByDesc('created_at')
            ->paginate(12);

        // Dokumen pilihan saat sumber = 'arsip' (dibatasi visibilitas Pusat Arsip).
        $arsipDocs = collect();
        if ($this->showModal && $this->sumber === 'arsip') {
            $arsipDocs = Document::visibleTo($viewer)
                ->when($this->arsipSearch, fn ($q) => $q->where('nama', 'like', "%{$this->arsipSearch}%"))
                ->orderByDesc('created_at')
                ->limit(25)
                ->get(['id', 'nama', 'tipe', 'file_path', 'url']);
        }

        $jenisCounts = MasterReferensi::selectRaw('jenis, COUNT(*) c')
            ->groupBy('jenis')->pluck('c', 'jenis')->all();

        return view('livewire.dokumen.referensi', compact('referensis', 'arsipDocs', 'jenisCounts'));
    }
}
