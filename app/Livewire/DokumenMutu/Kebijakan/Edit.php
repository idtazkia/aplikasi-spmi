<?php

namespace App\Livewire\DokumenMutu\Kebijakan;

use App\Models\KebijakanSpmi;
use App\Models\UnitKerja;
use App\Services\DocumentService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class Edit extends Component
{
    use WithFileUploads;

    public KebijakanSpmi $kebijakan;

    public string $judul            = '';
    public string $no_dokumen       = '';
    public ?int   $unit_kerja_id    = null;
    public ?string $tanggal_terbit  = null;
    public ?string $tanggal_berlaku = null;
    public string $isi              = '';
    public array  $rujukan_hukum    = [];
    public array  $istilah_definisi = [];
    public $sk_file = null;

    public function mount(KebijakanSpmi $kebijakan): void
    {
        abort_unless(auth()->user()->canManageDokumenUnit($kebijakan->unit_kerja_id), 403);
        $this->kebijakan         = $kebijakan->load(['unitKerja', 'document']);
        $this->judul             = $this->kebijakan->judul;
        $this->no_dokumen        = $this->kebijakan->no_dokumen;
        $this->unit_kerja_id     = $this->kebijakan->unit_kerja_id;
        $this->tanggal_terbit    = $this->kebijakan->tanggal_terbit?->format('Y-m-d');
        $this->tanggal_berlaku   = $this->kebijakan->tanggal_berlaku?->format('Y-m-d');
        $this->isi               = $this->kebijakan->isi ?? '';
        $this->rujukan_hukum     = $this->kebijakan->rujukan_hukum ?? [];
        $this->istilah_definisi  = $this->kebijakan->istilah_definisi ?? [];
    }

    public function addRujukan(): void
    {
        $this->rujukan_hukum[] = ['nama' => '', 'no' => '', 'tahun' => ''];
    }

    public function removeRujukan(int $idx): void
    {
        unset($this->rujukan_hukum[$idx]);
        $this->rujukan_hukum = array_values($this->rujukan_hukum);
    }

    public function addIstilah(): void
    {
        $this->istilah_definisi[] = ['istilah' => '', 'definisi' => ''];
    }

    public function removeIstilah(int $idx): void
    {
        unset($this->istilah_definisi[$idx]);
        $this->istilah_definisi = array_values($this->istilah_definisi);
    }

    public function save(string $isiQuill, DocumentService $service)
    {
        $u = auth()->user();
        abort_unless($u->canManageDokumenUnit($this->kebijakan->unit_kerja_id), 403);
        if (!$u->isInstitutionalManager()) {
            $this->unit_kerja_id = $this->kebijakan->unit_kerja_id;
        }
        $this->isi = \App\Support\RichText::clean($isiQuill);

        $this->validate([
            'judul'           => 'required|string|max:255',
            'no_dokumen'      => 'required|string|max:100|unique:kebijakan_spmis,no_dokumen,' . $this->kebijakan->id,
            'unit_kerja_id'   => 'required|exists:unit_kerjas,id',
            'tanggal_terbit'  => 'required|date',
            'tanggal_berlaku' => 'required|date|after_or_equal:tanggal_terbit',
            'isi'             => 'required|string|min:10',
            'sk_file'         => 'nullable|file|max:25600|mimes:pdf,doc,docx',
        ]);

        // Upload SK kalau ada file baru
        $documentId = $this->kebijakan->document_id;
        if ($this->sk_file) {
            $doc = $service->upload($this->sk_file, [
                'nama'          => 'SK ' . $this->judul,
                'tipe'          => 'sk',
                'no_dokumen'    => $this->no_dokumen,
                'unit_kerja_id' => $this->unit_kerja_id,
                'status'        => 'approved',
            ], $this->kebijakan);
            $documentId = $doc->id;
        }

        $this->kebijakan->update([
            'judul'            => $this->judul,
            'no_dokumen'       => $this->no_dokumen,
            'unit_kerja_id'    => $this->unit_kerja_id,
            'tanggal_terbit'   => $this->tanggal_terbit,
            'tanggal_berlaku'  => $this->tanggal_berlaku,
            'isi'              => $this->isi,
            'rujukan_hukum'    => array_values(array_filter($this->rujukan_hukum, fn($r) => !empty(trim($r['nama'] ?? '')))),
            'istilah_definisi' => array_values(array_filter($this->istilah_definisi, fn($i) => !empty(trim($i['istilah'] ?? '')))),
            'document_id'      => $documentId,
        ]);

        session()->flash('success', 'Kebijakan berhasil diperbarui.');
        return redirect()->route('dokumen-mutu.kebijakan.show', $this->kebijakan);
    }

    public function render(): \Illuminate\View\View
    {
        $unitKerjas = UnitKerja::where('is_active', true)->orderBy('nama_unit')->get();
        if (!auth()->user()->isInstitutionalManager()) {
            $ids = array_map('intval', auth()->user()->accessibleUnitIds() ?? []);
            $unitKerjas = $unitKerjas->whereIn('id', $ids)->values();
        }
        return view('livewire.dokumen-mutu.kebijakan.edit', compact('unitKerjas'));
    }
}
