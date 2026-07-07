<?php

namespace App\Livewire\Akreditasi\Institusi;

use App\Models\AkreditasiInstrument;
use App\Models\AkreditasiProdiAktif;
use App\Models\UnitKerja;
use App\Services\DocumentService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithFileUploads;

    public bool $showFormModal = false;
    public bool $showDeleteModal = false;
    public ?int $editingId = null;
    public ?int $deletingId = null;
    public string $deletingName = '';

    public ?int $f_instrument = null;
    public string $f_peringkat = '';
    public string $f_no_sk = '';
    public ?string $f_tanggal_sk = null;
    public ?string $f_mulai = null;
    public ?string $f_akhir = null;
    public string $f_status = 'aktif';
    public string $f_catatan = '';
    public $f_sk_file = null;
    public $f_sertifikat_file = null;
    public ?int $editingSkDocId = null;
    public ?int $editingSertifikatDocId = null;

    public function mount(): void
    {
        abort_unless(auth()->user()->can('akreditasi.view'), 403);
    }

    public function openCreate(): void
    {
        abort_unless(auth()->user()->canManageAkreditasiInstitusi(), 403);
        $this->reset(['editingId', 'f_instrument', 'f_peringkat', 'f_no_sk', 'f_tanggal_sk', 'f_mulai', 'f_akhir', 'f_catatan', 'f_sk_file', 'f_sertifikat_file', 'editingSkDocId', 'editingSertifikatDocId']);
        $this->f_status = 'aktif';
        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function openEdit(int $id): void
    {
        abort_unless(auth()->user()->canManageAkreditasiInstitusi(), 403);
        $a = AkreditasiProdiAktif::institusi()->findOrFail($id);
        $this->editingId = $a->id;
        $this->f_instrument = $a->akreditasi_instrument_id;
        $this->f_peringkat = $a->peringkat;
        $this->f_no_sk = $a->no_sk;
        $this->f_tanggal_sk = $a->tanggal_sk?->format('Y-m-d');
        $this->f_mulai = $a->masa_berlaku_mulai?->format('Y-m-d');
        $this->f_akhir = $a->masa_berlaku_akhir?->format('Y-m-d');
        $this->f_status = $a->status;
        $this->f_catatan = $a->catatan ?? '';
        $this->editingSkDocId = $a->sk_document_id;
        $this->editingSertifikatDocId = $a->sertifikat_document_id;
        $this->f_sk_file = null;
        $this->f_sertifikat_file = null;
        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function save(DocumentService $service): void
    {
        abort_unless(auth()->user()->canManageAkreditasiInstitusi(), 403);
        $this->validate([
            'f_instrument'  => 'required|exists:akreditasi_instruments,id',
            'f_peringkat'   => 'required|string|max:50',
            'f_no_sk'       => 'required|string|max:255',
            'f_tanggal_sk'  => 'required|date',
            'f_mulai'       => 'nullable|date',
            'f_akhir'       => 'required|date|after:f_tanggal_sk',
            'f_status'      => 'required|in:aktif,reakreditasi_proses,surveilan,kadaluarsa',
            'f_sk_file'         => 'nullable|file|max:25600|mimes:pdf',
            'f_sertifikat_file' => 'nullable|file|max:25600|mimes:pdf,png,jpg,jpeg',
        ]);

        $unitId = UnitKerja::where('tipe_unit', 'universitas')->value('id');

        $skDocId = $this->editingSkDocId;
        if ($this->f_sk_file) {
            $skDocId = $service->upload($this->f_sk_file, [
                'nama' => 'SK Akreditasi Institusi: ' . $this->f_peringkat, 'tipe' => 'sk',
                'no_dokumen' => $this->f_no_sk, 'status' => 'approved',
            ])->id;
        }
        $sertifikatDocId = $this->editingSertifikatDocId;
        if ($this->f_sertifikat_file) {
            $sertifikatDocId = $service->upload($this->f_sertifikat_file, [
                'nama' => 'Sertifikat Akreditasi Institusi: ' . $this->f_peringkat, 'tipe' => 'sertifikat',
                'no_dokumen' => $this->f_no_sk, 'status' => 'approved',
            ])->id;
        }

        $values = [
            'program_studi_id'         => null,
            'unit_kerja_id'            => $unitId,
            'akreditasi_instrument_id' => $this->f_instrument,
            'peringkat'                => $this->f_peringkat,
            'no_sk'                    => $this->f_no_sk,
            'tanggal_sk'               => $this->f_tanggal_sk,
            'masa_berlaku_mulai'       => $this->f_mulai ?: $this->f_tanggal_sk,
            'masa_berlaku_akhir'       => $this->f_akhir,
            'status'                   => $this->f_status,
            'catatan'                  => $this->f_catatan ?: null,
            'sk_document_id'           => $skDocId,
            'sertifikat_document_id'   => $sertifikatDocId,
        ];

        if ($this->editingId) {
            AkreditasiProdiAktif::findOrFail($this->editingId)->update($values);
            session()->flash('success', 'Data akreditasi institusi diperbarui.');
        } else {
            $values['created_by'] = auth()->id() ?? 1;
            AkreditasiProdiAktif::create($values);
            session()->flash('success', 'Data akreditasi institusi (SK) ditambahkan.');
        }
        $this->showFormModal = false;
    }

    public function confirmDelete(int $id): void
    {
        abort_unless(auth()->user()->canManageAkreditasiInstitusi(), 403);
        $a = AkreditasiProdiAktif::institusi()->with('instrument')->findOrFail($id);
        $this->deletingId = $id;
        $this->deletingName = $a->instrument?->nama ?? $a->peringkat;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        abort_unless(auth()->user()->canManageAkreditasiInstitusi(), 403);
        if ($this->deletingId) {
            AkreditasiProdiAktif::institusi()->findOrFail($this->deletingId)->delete();
            session()->flash('success', 'Data akreditasi institusi dihapus.');
        }
        $this->showDeleteModal = false;
        $this->deletingId = null;
    }

    public function render(): \Illuminate\View\View
    {
        $items = AkreditasiProdiAktif::institusi()
            ->with(['unitKerja', 'instrument', 'skDocument', 'sertifikatDocument'])
            ->orderByDesc('masa_berlaku_akhir')
            ->get();

        $instruments = AkreditasiInstrument::where('level', 'institusi')->where('is_active', true)->orderBy('nama')->get();

        return view('livewire.akreditasi.institusi.index', compact('items', 'instruments'));
    }
}
