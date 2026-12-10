<?php

namespace App\Livewire\Ami\Temuan;

use App\Models\AmiCarRtl;
use App\Models\AmiTemuan;
use App\Models\SasaranMutu;
use App\Models\User;
use App\Services\DocumentService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class Show extends Component
{
    use WithFileUploads;
    use \App\Livewire\Concerns\RtlDokumenPicker;
    use \App\Livewire\Concerns\RealisasiBuktiPicker;

    public AmiTemuan $temuan;

    // RTL (rencana tindak lanjut) modal
    public bool $showRtlModal = false;
    public ?int $editingRtlId = null;
    public string  $rtl_rencana     = '';
    public ?int    $rtl_pic_user_id = null;
    public ?string $rtl_target      = null;
    public string  $rtl_status      = 'open';
    public array   $rtl_files       = [];   // dokumen pendukung RTL (bisa lebih dari satu)

    // Tandai selesai (realisasi) — auditee wajib lampirkan bukti perbaikan
    public bool $showRealizeModal = false;
    public ?int $realizeRtlId     = null;
    public string $realize_hasil  = '';
    public array  $realize_files  = [];   // bukti perbaikan (bisa lebih dari satu)

    public function mount(AmiTemuan $temuan): void
    {
        abort_unless(auth()->user()->canViewTemuan($temuan), 403);
        $this->temuan = $temuan;
        $this->muat();
    }

    protected function muat(): void
    {
        $this->temuan->load([
            'jadwal.auditiUnit', 'jadwal.periode.tahunAkademik',
            'standarMutu', 'penemu',
            'checklist.standarMutu', 'checklist.standarIndikator', 'checklist.penilai',
            'carRtls.pic', 'carRtls.verifikasiAuditor.user', 'carRtls.buktiPenyelesaian', 'carRtls.dokumens', 'carRtls.buktis',
        ]);
    }

    /** Auditee (penanggung jawab unit auditi) atau pengelola AMI. */
    private function bolehTanganiRtl(): bool
    {
        return auth()->user()->canHandleRtl($this->temuan->jadwal?->auditi_unit_id);
    }

    // ─── RTL ───

    public function openRtlCreate(): void
    {
        abort_unless($this->bolehTanganiRtl(), 403);
        $this->resetValidation();
        $this->reset(['editingRtlId', 'rtl_rencana', 'rtl_pic_user_id', 'rtl_files']);
        $this->resetRtlDocPicker();
        $this->rtl_target = now()->addMonth()->format('Y-m-d');
        $this->rtl_status = 'open';
        $this->showRtlModal = true;
    }

    public function openRtlEdit(int $id): void
    {
        $r = AmiCarRtl::findOrFail($id);
        abort_unless($r->ami_temuan_id === $this->temuan->id && $this->bolehTanganiRtl(), 403);
        $this->resetValidation();
        $this->editingRtlId    = $id;
        $this->rtl_rencana     = $r->rencana_tindak_lanjut;
        $this->rtl_pic_user_id = $r->pic_user_id;
        $this->rtl_target      = $r->target_selesai?->format('Y-m-d');
        $this->rtl_status      = $r->status;
        $this->reset('rtl_files');
        $this->resetRtlDocPicker();
        $this->showRtlModal    = true;
    }

    public function saveRtl(DocumentService $service): void
    {
        abort_unless($this->bolehTanganiRtl(), 403);
        $this->validate([
            'rtl_rencana'     => 'required|string|max:5000',
            'rtl_pic_user_id' => 'required|exists:users,id',
            'rtl_target'      => 'required|date|after_or_equal:today',
            'rtl_status'      => 'required|in:open,in_progress,closed,overdue',
            'rtl_files'       => 'nullable|array',
            'rtl_files.*'     => 'file|max:25600|mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg',
        ], [], ['rtl_rencana' => 'rencana tindak lanjut', 'rtl_pic_user_id' => 'penanggung jawab', 'rtl_target' => 'target selesai', 'rtl_files.*' => 'dokumen pendukung']);

        $data = [
            'ami_temuan_id'         => $this->temuan->id,
            'rencana_tindak_lanjut' => $this->rtl_rencana,
            'pic_user_id'           => $this->rtl_pic_user_id,
            'target_selesai'        => $this->rtl_target,
            'status'                => $this->rtl_status,
        ];

        if ($this->editingRtlId) {
            $rtl = AmiCarRtl::findOrFail($this->editingRtlId);
            $rtl->update($data);
            session()->flash('success', 'RTL diperbarui.');
        } else {
            $rtl = AmiCarRtl::create($data);
            $this->temuan->update(['status_tindak_lanjut' => 'in_progress']);
            session()->flash('success', 'Rencana tindak lanjut ditambahkan.');
        }

        // Dokumen pendukung (bisa lebih dari satu) — polimorfik ke record RTL.
        foreach ($this->rtl_files as $file) {
            $service->upload($file, [
                'nama'          => 'Dokumen RTL - ' . ($this->temuan->nomorPtk() ?: $rtl->id),
                'tipe'          => 'dokumen_rtl',
                'unit_kerja_id' => $this->temuan->jadwal?->auditi_unit_id,
                'status'        => 'approved',
            ], $rtl);
        }
        // Dokumen pilihan dari pustaka (referensi berbagi file).
        $this->lampirkanPilihanRtlDoc($rtl, $this->temuan->jadwal?->auditi_unit_id);

        $this->reset('rtl_files');
        $this->showRtlModal = false;
        $this->muat();
    }

    /** Hapus satu dokumen pendukung RTL. */
    public function deleteRtlDokumen(int $docId): void
    {
        abort_unless($this->bolehTanganiRtl(), 403);
        $doc = \App\Models\Document::where('id', $docId)
            ->where('kategori_type', AmiCarRtl::class)
            ->where('tipe', 'dokumen_rtl')->firstOrFail();
        // Pastikan dokumen milik RTL pada temuan ini.
        abort_unless(AmiCarRtl::where('id', $doc->kategori_id)->where('ami_temuan_id', $this->temuan->id)->exists(), 403);
        $doc->delete();
        session()->flash('success', 'Dokumen dihapus.');
        $this->muat();
    }

    public function deleteRtl(int $id): void
    {
        $r = AmiCarRtl::findOrFail($id);
        abort_unless($r->ami_temuan_id === $this->temuan->id && $this->bolehTanganiRtl(), 403);
        $r->delete();
        session()->flash('success', 'RTL dihapus.');
        $this->muat();
    }

    // ─── Tandai Selesai (realisasi + bukti) ───

    public function openRealize(int $rtlId): void
    {
        $r = AmiCarRtl::findOrFail($rtlId);
        abort_unless($r->ami_temuan_id === $this->temuan->id && $this->bolehTanganiRtl(), 403);
        $this->resetValidation();
        $this->reset(['realize_hasil', 'realize_files']);
        $this->resetBuktiDocPicker();
        $this->realizeRtlId = $rtlId;
        $this->showRealizeModal = true;
    }

    public function saveRealize(DocumentService $service): void
    {
        $rtl = AmiCarRtl::findOrFail($this->realizeRtlId);
        abort_unless($rtl->ami_temuan_id === $this->temuan->id && $this->bolehTanganiRtl(), 403);

        $this->validate([
            'realize_hasil'   => 'required|string|max:2000',
            'realize_files'   => 'nullable|array',
            'realize_files.*' => 'file|max:25600|mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg',
            'bukti_pilih_ids' => 'nullable|array',
        ], [], ['realize_hasil' => 'uraian hasil realisasi', 'realize_files.*' => 'bukti perbaikan']);

        // Wajib minimal satu bukti (unggah baru ATAU pilih dari pustaka).
        if (empty($this->realize_files) && empty($this->bukti_pilih_ids)) {
            $this->addError('realize_files', 'Lampirkan minimal satu bukti perbaikan (unggah berkas atau pilih dari dokumen).');
            return;
        }

        // Unggah bukti baru; FK menunjuk bukti pertama (kompatibilitas tampilan lama).
        $firstDocId = null;
        foreach ($this->realize_files as $file) {
            $doc = $service->upload($file, [
                'nama'          => 'Bukti RTL - ' . ($this->temuan->nomorPtk() ?: $rtl->id),
                'tipe'          => 'bukti',
                'unit_kerja_id' => $this->temuan->jadwal?->auditi_unit_id,
                'status'        => 'approved',
            ], $rtl);
            $firstDocId ??= $doc->id;
        }
        // Bukti pilihan dari pustaka (referensi berbagi file).
        $firstDocId ??= $this->lampirkanPilihanBukti($rtl, $this->temuan->jadwal?->auditi_unit_id);

        $rtl->update([
            'tanggal_realisasi'              => now()->format('Y-m-d'),
            'hasil_realisasi'                => $this->realize_hasil,
            'bukti_penyelesaian_document_id' => $firstDocId,
            'status'                         => 'in_progress', // closed setelah verifikasi auditor
        ]);

        $this->showRealizeModal = false;
        session()->flash('success', 'RTL ditandai selesai beserta bukti perbaikan — menunggu verifikasi auditor.');
        $this->muat();
    }

    public function render(): \Illuminate\View\View
    {
        // Daftar pengguna unit auditi (kandidat PIC RTL).
        $unitId = $this->temuan->jadwal?->auditi_unit_id;
        $picUsers = $unitId
            ? User::where('unit_kerja_id', $unitId)->orWhereHas('units', fn ($q) => $q->where('unit_kerjas.id', $unitId))
                ->orderBy('nama_lengkap')->get(['id', 'nama_lengkap'])
            : User::orderBy('nama_lengkap')->limit(100)->get(['id', 'nama_lengkap']);

        // Butir Renop terkait Standar Mutu temuan ini — konteks referensi saja, sama pola dgn
        // AMI Pelaksanaan Show & Laporan Jilid (lihat RenopStandarMutuMappingSeeder).
        $renopTerkait = $this->temuan->standar_mutu_id
            ? SasaranMutu::where('standar_mutu_id', $this->temuan->standar_mutu_id)
                ->orWhereJsonContains('related_standar_mutu_ids', $this->temuan->standar_mutu_id)
                ->with('renop')
                ->get()
            : collect();

        return view('livewire.ami.temuan.show', [
            'bolehRtl'        => $this->bolehTanganiRtl(),
            'picUsers'        => $picUsers,
            'rtlDocLibrary'   => $this->rtlDocLibrary(),
            'rtlDocPilihan'   => $this->rtlDocPilihan(),
            'buktiDocLibrary' => $this->buktiDocLibrary(),
            'buktiDocPilihan' => $this->buktiDocPilihan(),
            'renopTerkait'    => $renopTerkait,
        ]);
    }
}
