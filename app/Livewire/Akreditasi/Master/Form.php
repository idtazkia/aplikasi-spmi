<?php

namespace App\Livewire\Akreditasi\Master;

use App\Models\AkreditasiHistori;
use App\Models\AkreditasiInstrument;
use App\Models\AkreditasiProdiAktif;
use App\Models\ProgramStudi;
use App\Services\DocumentService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class Form extends Component
{
    use WithFileUploads;

    public ?AkreditasiProdiAktif $akreditasi = null;

    public ?int $program_studi_id = null;
    public ?int $akreditasi_instrument_id = null;
    public string $peringkat = 'Baik';
    public string $no_sk = '';
    public ?string $tanggal_sk = null;
    public ?string $masa_berlaku_mulai = null;
    public ?string $masa_berlaku_akhir = null;
    public string $status = 'aktif';
    public string $catatan = '';
    public $sk_file = null;
    public $sertifikat_file = null;

    // Tambah ke histori (saat reakreditasi)
    public bool $tambah_histori = false;
    public string $hist_peringkat = '';
    public string $hist_no_sk = '';
    public ?string $hist_tanggal_sk = null;
    public ?string $hist_periode_mulai = null;
    public ?string $hist_periode_akhir = null;
    public string $hist_lembaga = '';

    public function mount(?AkreditasiProdiAktif $akreditasi = null): void
    {
        if ($akreditasi && $akreditasi->exists) {
            abort_unless(auth()->user()->canManageAkreditasiProdi($akreditasi->program_studi_id), 403);
            $this->akreditasi = $akreditasi;
            $this->program_studi_id         = $this->akreditasi->program_studi_id;
            $this->akreditasi_instrument_id = $this->akreditasi->akreditasi_instrument_id;
            $this->peringkat                = $this->akreditasi->peringkat;
            $this->no_sk                    = $this->akreditasi->no_sk;
            $this->tanggal_sk               = $this->akreditasi->tanggal_sk?->format('Y-m-d');
            $this->masa_berlaku_mulai       = $this->akreditasi->masa_berlaku_mulai?->format('Y-m-d');
            $this->masa_berlaku_akhir       = $this->akreditasi->masa_berlaku_akhir?->format('Y-m-d');
            $this->status                   = $this->akreditasi->status;
            $this->catatan                  = $this->akreditasi->catatan ?? '';
        }
    }

    public function save(DocumentService $service)
    {
        $u = auth()->user();
        if ($this->akreditasi) {
            abort_unless($u->canManageAkreditasiProdi($this->akreditasi->program_studi_id), 403);
        } else {
            abort_unless($u->can('akreditasi.manage'), 403);
        }
        $this->validate([
            'program_studi_id'         => 'required|exists:program_studis,id',
            'akreditasi_instrument_id' => 'required|exists:akreditasi_instruments,id',
            'peringkat'                => 'required|string|max:50',
            'no_sk'                    => 'required|string|max:255',
            'tanggal_sk'               => 'required|date',
            'masa_berlaku_mulai'       => 'required|date',
            'masa_berlaku_akhir'       => 'required|date|after:masa_berlaku_mulai',
            'status'                   => 'required|in:aktif,reakreditasi_proses,surveilan,kadaluarsa',
            'sk_file'                  => 'nullable|file|max:25600|mimes:pdf,doc,docx,png,jpg,jpeg',
            'sertifikat_file'          => 'nullable|file|max:25600|mimes:pdf,doc,docx,png,jpg,jpeg',
        ]);

        // Prodi tujuan harus dalam lingkup yang boleh dikelola pengguna.
        abort_unless($u->canManageAkreditasiProdi($this->program_studi_id), 403);

        $skDocId = $this->akreditasi?->sk_document_id;
        if ($this->sk_file) {
            $doc = $service->upload($this->sk_file, [
                'nama'       => 'SK Akreditasi: ' . $this->peringkat,
                'tipe'       => 'sk',
                'no_dokumen' => $this->no_sk,
                'status'     => 'approved',
            ], $this->akreditasi);
            $skDocId = $doc->id;
        }

        $sertifikatDocId = $this->akreditasi?->sertifikat_document_id;
        if ($this->sertifikat_file) {
            $doc = $service->upload($this->sertifikat_file, [
                'nama'       => 'Sertifikat Akreditasi: ' . $this->peringkat,
                'tipe'       => 'sertifikat',
                'no_dokumen' => $this->no_sk,
                'status'     => 'approved',
            ], $this->akreditasi);
            $sertifikatDocId = $doc->id;
        }

        $data = [
            'program_studi_id'         => $this->program_studi_id,
            'akreditasi_instrument_id' => $this->akreditasi_instrument_id,
            'peringkat'                => $this->peringkat,
            'no_sk'                    => $this->no_sk,
            'tanggal_sk'               => $this->tanggal_sk,
            'masa_berlaku_mulai'       => $this->masa_berlaku_mulai,
            'masa_berlaku_akhir'       => $this->masa_berlaku_akhir,
            'status'                   => $this->status,
            'catatan'                  => $this->catatan ?: null,
            'sk_document_id'           => $skDocId,
            'sertifikat_document_id'   => $sertifikatDocId,
        ];

        if ($this->akreditasi) {
            $this->akreditasi->update($data);
        } else {
            $data['created_by'] = auth()->id();
            AkreditasiProdiAktif::create($data);
        }

        // Tambah ke histori
        if ($this->tambah_histori && !empty($this->hist_no_sk)) {
            AkreditasiHistori::create([
                'program_studi_id'         => $this->program_studi_id,
                'akreditasi_instrument_id' => $this->akreditasi_instrument_id,
                'peringkat'                => $this->hist_peringkat,
                'no_sk'                    => $this->hist_no_sk,
                'tanggal_sk'               => $this->hist_tanggal_sk ?: $this->tanggal_sk,
                'periode_mulai'            => $this->hist_periode_mulai ?: $this->masa_berlaku_mulai,
                'periode_akhir'            => $this->hist_periode_akhir ?: $this->masa_berlaku_akhir,
                'lembaga'                  => $this->hist_lembaga ?: null,
                'created_by'               => auth()->id(),
            ]);
        }

        session()->flash('success', $this->akreditasi ? 'Data akreditasi diperbarui.' : 'Data akreditasi disimpan.');
        return redirect()->route('akreditasi.master.index');
    }

    public function render(): \Illuminate\View\View
    {
        $prodis = ProgramStudi::orderBy('nama')->get();
        if (($ids = auth()->user()->accessibleProdiIds()) !== null) {
            $prodis = $prodis->whereIn('id', array_map('intval', $ids))->values();
        }
        $instruments = AkreditasiInstrument::orderBy('nama')->get();

        // Riwayat untuk prodi yg dipilih
        $historis = collect();
        if ($this->program_studi_id) {
            $historis = AkreditasiHistori::with('instrument')
                ->where('program_studi_id', $this->program_studi_id)
                ->orderByDesc('periode_akhir')->limit(10)->get();
        }

        return view('livewire.akreditasi.master.form', compact('prodis', 'instruments', 'historis'));
    }
}
