<?php

namespace App\Livewire\DokumenMutu\Manual;

use App\Models\ManualSpmi;
use App\Models\UnitKerja;
use App\Services\DocumentService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class EditMeta extends Component
{
    use WithFileUploads;

    public ManualSpmi $manual;

    public string $judul            = '';
    public string $no_dokumen       = '';
    public ?int   $unit_kerja_id    = null;
    public string $ruang_lingkup    = '';
    public string $tujuan           = '';
    public ?string $tanggal_terbit  = null;
    public ?string $tanggal_berlaku = null;
    public array  $pihak_terlibat   = [];
    public $sk_file = null;

    public function mount(ManualSpmi $manual): void
    {
        abort_unless(auth()->user()->canManageDokumenUnit($manual->unit_kerja_id), 403);
        $this->manual            = $manual->load(['unitKerja', 'creator', 'approver', 'document']);
        $this->judul             = $this->manual->judul;
        $this->no_dokumen        = $this->manual->no_dokumen;
        $this->unit_kerja_id     = $this->manual->unit_kerja_id;
        $this->ruang_lingkup     = $this->manual->ruang_lingkup ?? '';
        $this->tujuan            = $this->manual->tujuan ?? '';
        $this->tanggal_terbit    = $this->manual->tanggal_terbit?->format('Y-m-d');
        $this->tanggal_berlaku   = $this->manual->tanggal_berlaku?->format('Y-m-d');
        $this->pihak_terlibat    = $this->manual->pihak_terlibat ?? [];
    }

    public function addPihak(): void
    {
        $this->pihak_terlibat[] = ['role' => '', 'tanggung_jawab' => ''];
    }

    public function removePihak(int $idx): void
    {
        unset($this->pihak_terlibat[$idx]);
        $this->pihak_terlibat = array_values($this->pihak_terlibat);
    }

    public function save(DocumentService $service)
    {
        $u = auth()->user();
        abort_unless($u->canManageDokumenUnit($this->manual->unit_kerja_id), 403);
        if (!$u->isInstitutionalManager()) {
            $this->unit_kerja_id = $this->manual->unit_kerja_id;
        }
        $this->validate([
            'judul'           => 'required|string|max:255',
            'no_dokumen'      => 'required|string|max:100|unique:manual_spmis,no_dokumen,' . $this->manual->id,
            'unit_kerja_id'   => 'required|exists:unit_kerjas,id',
            'ruang_lingkup'   => 'required|string',
            'tanggal_terbit'  => 'required|date',
            'tanggal_berlaku' => 'required|date|after_or_equal:tanggal_terbit',
            'sk_file'         => 'nullable|file|max:25600|mimes:pdf,doc,docx',
        ], [
            'sk_file.max'   => 'Ukuran file SK maksimal 25MB.',
            'sk_file.mimes' => 'Format file SK harus PDF, Word (.doc/.docx).',
        ]);

        // Upload SK kalau ada file baru
        $documentId = $this->manual->document_id;
        if ($this->sk_file) {
            $doc = $service->upload($this->sk_file, [
                'nama'          => 'SK ' . $this->judul,
                'tipe'          => 'sk',
                'no_dokumen'    => $this->no_dokumen,
                'unit_kerja_id' => $this->unit_kerja_id,
                'status'        => 'approved',
            ], $this->manual);
            $documentId = $doc->id;
        }

        $this->manual->update([
            'judul'           => $this->judul,
            'no_dokumen'      => $this->no_dokumen,
            'unit_kerja_id'   => $this->unit_kerja_id,
            'ruang_lingkup'   => $this->ruang_lingkup,
            'tujuan'          => $this->tujuan ?: null,
            'tanggal_terbit'  => $this->tanggal_terbit,
            'tanggal_berlaku' => $this->tanggal_berlaku,
            'pihak_terlibat'  => array_values(array_filter($this->pihak_terlibat, fn($p) => !empty(trim($p['role'] ?? '')))),
            'document_id'     => $documentId,
        ]);

        session()->flash('success', 'Informasi manual berhasil diperbarui.');
        return redirect()->route('dokumen-mutu.manual.show', $this->manual);
    }

    public function render(): \Illuminate\View\View
    {
        $unitKerjas = UnitKerja::where('is_active', true)->orderBy('nama_unit')->get();
        if (!auth()->user()->isInstitutionalManager()) {
            $ids = array_map('intval', auth()->user()->accessibleUnitIds() ?? []);
            $unitKerjas = $unitKerjas->whereIn('id', $ids)->values();
        }
        return view('livewire.dokumen-mutu.manual.edit-meta', compact('unitKerjas'));
    }
}
