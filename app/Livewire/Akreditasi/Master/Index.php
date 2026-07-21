<?php

namespace App\Livewire\Akreditasi\Master;

use App\Models\AkreditasiInstrument;
use App\Models\AkreditasiProdiAktif;
use App\Models\ProgramStudi;
use App\Services\DocumentService;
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
    public string $filterProdi  = '';
    public string $filterStatus = '';
    public string $filterReminder = '';

    public bool $showDeleteModal = false;
    public ?int $deletingId = null;
    public string $deletingName = '';

    // Form input SK akreditasi
    public bool $showFormModal = false;
    public ?int $editingId = null;
    public ?int $f_prodi = null;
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

    public const PERINGKAT = ['Unggul', 'Baik Sekali', 'Baik', 'Terakreditasi', 'Tidak Terakreditasi', 'A', 'B', 'C'];

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingFilterProdi(): void { $this->resetPage(); }
    public function updatingFilterStatus(): void { $this->resetPage(); }
    public function updatingFilterReminder(): void { $this->resetPage(); }

    public function openCreate(): void
    {
        abort_unless(auth()->user()->can('akreditasi.manage'), 403);
        $this->reset(['editingId', 'f_prodi', 'f_instrument', 'f_peringkat', 'f_no_sk', 'f_tanggal_sk', 'f_mulai', 'f_akhir', 'f_catatan', 'f_sk_file', 'f_sertifikat_file', 'editingSkDocId', 'editingSertifikatDocId']);
        $this->f_status = 'aktif';
        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function openEdit(int $id): void
    {
        $a = AkreditasiProdiAktif::findOrFail($id);
        abort_unless(auth()->user()->canManageAkreditasiProdi($a->program_studi_id), 403);
        $this->editingId    = $a->id;
        $this->f_prodi      = $a->program_studi_id;
        $this->f_instrument = $a->akreditasi_instrument_id;
        $this->f_peringkat  = (string) $a->peringkat;
        $this->f_no_sk      = (string) $a->no_sk;
        $this->f_tanggal_sk = $a->tanggal_sk?->format('Y-m-d');
        $this->f_mulai      = $a->masa_berlaku_mulai?->format('Y-m-d');
        $this->f_akhir      = $a->masa_berlaku_akhir?->format('Y-m-d');
        $this->f_status     = (string) ($a->status ?: 'aktif');
        $this->f_catatan    = (string) $a->catatan;
        $this->f_sk_file    = null;
        $this->f_sertifikat_file = null;
        $this->editingSkDocId          = $a->sk_document_id;
        $this->editingSertifikatDocId  = $a->sertifikat_document_id;
        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function simpan(DocumentService $service): void
    {
        $u = auth()->user();
        if ($this->editingId) {
            abort_unless($u->canManageAkreditasiProdi(AkreditasiProdiAktif::findOrFail($this->editingId)->program_studi_id), 403);
        } else {
            abort_unless($u->can('akreditasi.manage'), 403);
        }
        $data = $this->validate([
            'f_prodi'      => 'required|exists:program_studis,id',
            'f_instrument' => 'nullable|exists:akreditasi_instruments,id',
            'f_peringkat'  => 'required|string|max:50',
            'f_no_sk'      => 'required|string|max:191',
            'f_tanggal_sk' => 'required|date',
            'f_mulai'      => 'nullable|date',
            'f_akhir'      => 'required|date|after:f_tanggal_sk',
            'f_status'     => 'required|in:aktif,kadaluarsa,proses_perpanjangan',
            'f_catatan'    => 'nullable|string|max:500',
            'f_sk_file'         => 'nullable|file|max:25600|mimes:pdf,doc,docx,png,jpg,jpeg',
            'f_sertifikat_file' => 'nullable|file|max:25600|mimes:pdf,doc,docx,png,jpg,jpeg',
        ]);

        // Prodi tujuan harus dalam lingkup yang boleh dikelola pengguna.
        abort_unless($u->canManageAkreditasiProdi($this->f_prodi), 403);

        // Instrumen default mengikuti instrumen aktif prodi bila tak dipilih
        $instrumentId = $this->f_instrument ?: ProgramStudi::find($this->f_prodi)?->akreditasi_instrument_id;

        // Upload dokumen (pertahankan yang lama bila tak diunggah ulang)
        $skDocId = $this->editingSkDocId;
        if ($this->f_sk_file) {
            $skDocId = $service->upload($this->f_sk_file, [
                'nama' => 'SK Akreditasi: ' . $this->f_peringkat, 'tipe' => 'sk',
                'no_dokumen' => $this->f_no_sk, 'status' => 'approved',
            ])->id;
        }
        $sertifikatDocId = $this->editingSertifikatDocId;
        if ($this->f_sertifikat_file) {
            $sertifikatDocId = $service->upload($this->f_sertifikat_file, [
                'nama' => 'Sertifikat Akreditasi: ' . $this->f_peringkat, 'tipe' => 'sertifikat',
                'no_dokumen' => $this->f_no_sk, 'status' => 'approved',
            ])->id;
        }

        $values = [
            'program_studi_id'         => $this->f_prodi,
            'akreditasi_instrument_id' => $instrumentId,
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
        } else {
            // Satu SK aktif per (prodi, instrumen) — restore & timpa bila pernah ada (termasuk soft-deleted)
            $existing = AkreditasiProdiAktif::withTrashed()
                ->where('program_studi_id', $this->f_prodi)
                ->where('akreditasi_instrument_id', $instrumentId)->first();
            if ($existing) {
                if ($existing->trashed()) $existing->restore();
                $existing->update($values);
            } else {
                $values['created_by'] = auth()->id() ?? 1;
                AkreditasiProdiAktif::create($values);
            }
        }

        session()->flash('success', $this->editingId ? 'Data akreditasi diperbarui.' : 'Data akreditasi (SK) ditambahkan.');
        $this->showFormModal = false;
    }

    public function confirmDelete(int $id): void
    {
        $a = AkreditasiProdiAktif::with('programStudi')->findOrFail($id);
        abort_unless(auth()->user()->canManageAkreditasiProdi($a->program_studi_id), 403);
        $this->deletingId = $id;
        $this->deletingName = $a->programStudi?->nama ?? '-';
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        if ($this->deletingId) {
            $a = AkreditasiProdiAktif::findOrFail($this->deletingId);
            abort_unless(auth()->user()->canManageAkreditasiProdi($a->program_studi_id), 403);
            $a->delete();
            session()->flash('success', 'Data akreditasi dihapus.');
        }
        $this->showDeleteModal = false;
        $this->deletingId = null;
    }

    public function render(): \Illuminate\View\View
    {
        $items = AkreditasiProdiAktif::prodi()->with(['programStudi', 'instrument', 'skDocument', 'sertifikatDocument'])
            ->when($this->search, fn($q) => $q->whereHas('programStudi', fn($s) => $s->where('nama', 'like', "%{$this->search}%")))
            ->when($this->filterProdi, fn($q) => $q->where('program_studi_id', $this->filterProdi))
            ->when($this->filterStatus, fn($q) => $q->where('status', $this->filterStatus))
            ->when($this->filterReminder, function ($q) {
                match ($this->filterReminder) {
                    'kadaluarsa' => $q->where('masa_berlaku_akhir', '<', now()),
                    'critical'   => $q->whereBetween('masa_berlaku_akhir', [now(), now()->addDays(90)]),
                    'warning'    => $q->whereBetween('masa_berlaku_akhir', [now()->addDays(90), now()->addDays(180)]),
                    'info'       => $q->whereBetween('masa_berlaku_akhir', [now()->addDays(180), now()->addYear()]),
                    default      => null,
                };
            })
            ->orderBy('masa_berlaku_akhir')
            ->paginate(15);

        $prodis = ProgramStudi::orderBy('nama')->get();
        // Dropdown prodi pada form "Tambah/Edit SK" dibatasi ke lingkup pengguna; filter daftar tetap penuh.
        $formProdis = ($ids = auth()->user()->accessibleProdiIds()) !== null
            ? $prodis->whereIn('id', array_map('intval', $ids))->values()
            : $prodis;
        $instruments = AkreditasiInstrument::orderBy('lembaga')->get();

        // Stats
        $total = AkreditasiProdiAktif::count();
        $kadaluarsaSoon = AkreditasiProdiAktif::whereBetween('masa_berlaku_akhir', [now(), now()->addDays(90)])->count();
        $warning = AkreditasiProdiAktif::whereBetween('masa_berlaku_akhir', [now()->addDays(90), now()->addDays(180)])->count();
        $expired = AkreditasiProdiAktif::where('masa_berlaku_akhir', '<', now())->count();
        $aktif = AkreditasiProdiAktif::where('status', 'aktif')->where('masa_berlaku_akhir', '>=', now())->count();

        $stats = compact('total', 'aktif', 'kadaluarsaSoon', 'warning', 'expired');

        return view('livewire.akreditasi.master.index', compact('items', 'prodis', 'formProdis', 'instruments', 'stats'));
    }
}
