<?php

namespace App\Livewire\DokumenMutu\Formulir;

use App\Models\FormulirSpmi;
use App\Models\UnitKerja;
use App\Services\DocumentService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class Form extends Component
{
    use WithFileUploads;

    public ?FormulirSpmi $formulir = null;

    public string $nama           = '';
    public string $kode           = '';
    public string $kategori       = 'umum';
    public string $deskripsi      = '';
    public string $cara_pengisian = '';
    public ?int   $unit_kerja_id  = null;
    public bool   $aktif          = true;
    public $file = null;

    public array $kategoriOptions = [
        'penetapan'    => 'Penetapan',
        'pelaksanaan'  => 'Pelaksanaan',
        'evaluasi'     => 'Evaluasi',
        'pengendalian' => 'Pengendalian',
        'peningkatan'  => 'Peningkatan',
        'audit'        => 'Audit (AMI)',
        'monitoring'   => 'Monitoring',
        'survei'       => 'Survei',
        'rtm'          => 'Rapat Tinjauan Manajemen',
        'umum'         => 'Umum',
    ];

    public function mount(?FormulirSpmi $formulir = null): void
    {
        if ($formulir && $formulir->exists) {
            abort_unless(auth()->user()->canManageDokumenUnit($formulir->unit_kerja_id), 403);
            $this->formulir       = $formulir;
            $this->nama           = $formulir->nama;
            $this->kode           = $formulir->kode;
            $this->kategori       = $formulir->kategori;
            $this->deskripsi      = $formulir->deskripsi ?? '';
            $this->cara_pengisian = $formulir->cara_pengisian ?? '';
            $this->unit_kerja_id  = $formulir->unit_kerja_id;
            $this->aktif          = (bool) $formulir->aktif;
        } else {
            abort_unless(auth()->user()->can('dokumen.manage'), 403);
            $this->unit_kerja_id = auth()->user()->unit_kerja_id;
        }
    }

    public function save(DocumentService $service)
    {
        $u = auth()->user();
        if ($this->formulir) {
            abort_unless($u->canManageDokumenUnit($this->formulir->unit_kerja_id), 403);
        } else {
            abort_unless($u->can('dokumen.manage'), 403);
        }
        if (!$u->isInstitutionalManager()) {
            $this->unit_kerja_id = $this->formulir?->unit_kerja_id ?? $u->unit_kerja_id;
        }

        $rules = [
            'nama'           => 'required|string|max:255',
            'kode'           => 'required|string|max:50|unique:formulir_spmis,kode,' . ($this->formulir?->id ?? 'NULL'),
            'kategori'       => 'required|in:' . implode(',', array_keys($this->kategoriOptions)),
            'deskripsi'      => 'nullable|string|max:1000',
            'cara_pengisian' => 'nullable|string|max:2000',
            'unit_kerja_id'  => 'nullable|exists:unit_kerjas,id',
            'aktif'          => 'boolean',
        ];
        $rules['file'] = $this->formulir
            ? 'nullable|file|max:25600|mimes:pdf,doc,docx,xls,xlsx'
            : 'required|file|max:25600|mimes:pdf,doc,docx,xls,xlsx';

        $this->validate($rules);

        if ($this->formulir) {
            $documentId = $this->formulir->document_id;
            if ($this->file) {
                $doc = $service->upload($this->file, [
                    'nama'          => $this->nama,
                    'tipe'          => 'formulir',
                    'no_dokumen'    => $this->kode,
                    'unit_kerja_id' => $this->unit_kerja_id,
                    'status'        => 'approved',
                ], $this->formulir);
                $documentId = $doc->id;
            }

            $this->formulir->update([
                'nama'           => $this->nama,
                'kode'           => $this->kode,
                'kategori'       => $this->kategori,
                'deskripsi'      => $this->deskripsi ?: null,
                'cara_pengisian' => $this->cara_pengisian ?: null,
                'unit_kerja_id'  => $this->unit_kerja_id,
                'aktif'          => $this->aktif,
                'document_id'    => $documentId,
            ]);

            session()->flash('success', "Formulir \"{$this->nama}\" diperbarui.");
        } else {
            $doc = $service->upload($this->file, [
                'nama'          => $this->nama,
                'tipe'          => 'formulir',
                'no_dokumen'    => $this->kode,
                'unit_kerja_id' => $this->unit_kerja_id,
                'status'        => 'approved',
            ]);

            FormulirSpmi::create([
                'nama'           => $this->nama,
                'kode'           => $this->kode,
                'kategori'       => $this->kategori,
                'deskripsi'      => $this->deskripsi ?: null,
                'cara_pengisian' => $this->cara_pengisian ?: null,
                'unit_kerja_id'  => $this->unit_kerja_id,
                'aktif'          => $this->aktif,
                'versi'          => '1.0',
                'document_id'    => $doc->id,
                'created_by'     => auth()->id(),
            ]);

            session()->flash('success', "Formulir \"{$this->nama}\" berhasil ditambah.");
        }

        return redirect()->route('dokumen-mutu.formulir.index');
    }

    public function render(): \Illuminate\View\View
    {
        $unitKerjas = UnitKerja::where('is_active', true)->orderBy('nama_unit')->get();
        if (!auth()->user()->isInstitutionalManager()) {
            $ids = array_map('intval', auth()->user()->accessibleUnitIds() ?? []);
            $unitKerjas = $unitKerjas->whereIn('id', $ids)->values();
        }
        return view('livewire.dokumen-mutu.formulir.form', compact('unitKerjas'));
    }
}
