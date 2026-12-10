<?php

namespace App\Livewire\Ami\Temuan;

use App\Models\AmiCarRtl;
use App\Models\AmiJadwal;
use App\Models\AmiPeriode;
use App\Models\AmiTemuan;
use App\Models\Auditor;
use App\Models\SasaranMutu;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination, WithFileUploads;
    use \App\Livewire\Concerns\RtlDokumenPicker;
    use \App\Livewire\Concerns\RealisasiBuktiPicker;
    use \App\Livewire\Concerns\VerifikasiDokumenPicker;

    #[Url]
    public ?int $periode = null;

    public string $search          = '';
    public string $filterKategori  = '';
    public string $filterStatus    = '';
    public string $filterUnit      = '';

    // RTL modal
    public bool $showRtlModal = false;
    public ?int $rtlTemuanId  = null;
    public ?int $editingRtlId = null;
    public string  $rtl_rencana     = '';
    public ?int    $rtl_pic_user_id = null;
    public ?string $rtl_target      = null;
    public string  $rtl_status      = 'open';
    public array   $rtl_files       = [];   // dokumen pendukung RTL (bisa lebih dari satu)

    // Verifikasi modal
    public bool $showVerifikasiModal = false;
    public ?int $verifyRtlId = null;
    public string  $verify_status     = 'belum_diverifikasi';
    public string  $verify_catatan    = '';
    public ?int    $verify_auditor_id = null;
    public array   $verify_files      = [];   // dokumen pendukung verifikasi (bisa lebih dari satu)

    // Tandai realisasi (selesai) modal — auditi wajib lampirkan bukti perbaikan
    public bool $showRealizeModal = false;
    public ?int $realizeRtlId     = null;
    public string $realize_hasil  = '';
    public array  $realize_files  = [];   // bukti perbaikan (bisa lebih dari satu)

    public bool $showDeleteModal = false;
    public ?int $deletingId      = null;
    public string $deletingName  = '';

    public function mount(): void
    {
        if (! $this->periode) {
            $this->periode = AmiPeriode::where('status', 'aktif')->orderByDesc('tanggal_mulai')->value('id');
        }
    }

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingFilterKategori(): void { $this->resetPage(); }
    public function updatingFilterStatus(): void { $this->resetPage(); }
    public function updatingFilterUnit(): void { $this->resetPage(); }
    public function updatingPeriode(): void { $this->resetPage(); }

    // ─── RTL ───

    /** Auditee hanya boleh menangani temuan atas unit lingkupnya; manajer AMI bebas. */
    private function temuanDalamLingkup(?int $temuanId): bool
    {
        if (!$temuanId) return false;
        $u = auth()->user();
        if ($u->canManageAmi()) return true;
        $units = $u->accessibleUnitIds();
        if ($units === null) return true;
        return AmiTemuan::where('id', $temuanId)
            ->whereHas('jadwal', fn ($q) => $q->whereIn('auditi_unit_id', $units))->exists();
    }

    public function openRtlCreate(int $temuanId): void
    {
        abort_unless($this->temuanDalamLingkup($temuanId), 403);
        $this->resetValidation();
        $this->reset(['editingRtlId', 'rtl_rencana', 'rtl_pic_user_id', 'rtl_target', 'rtl_files']);
        $this->resetRtlDocPicker();
        $this->rtlTemuanId = $temuanId;
        $this->rtl_target = now()->addMonth()->format('Y-m-d');
        $this->rtl_status = 'open';
        $this->showRtlModal = true;
    }

    public function openRtlEdit(int $id): void
    {
        $this->resetValidation();
        $r = AmiCarRtl::findOrFail($id);
        abort_unless($this->temuanDalamLingkup($r->ami_temuan_id), 403);
        $this->editingRtlId  = $id;
        $this->rtlTemuanId   = $r->ami_temuan_id;
        $this->rtl_rencana   = $r->rencana_tindak_lanjut;
        $this->rtl_pic_user_id = $r->pic_user_id;
        $this->rtl_target    = $r->target_selesai?->format('Y-m-d');
        $this->rtl_status    = $r->status;
        $this->reset('rtl_files');
        $this->resetRtlDocPicker();
        $this->showRtlModal  = true;
    }

    public function saveRtl(\App\Services\DocumentService $service): void
    {
        abort_unless($this->temuanDalamLingkup($this->rtlTemuanId), 403);
        $this->validate([
            'rtlTemuanId'    => 'required|exists:ami_temuans,id',
            'rtl_rencana'    => 'required|string|max:5000',
            'rtl_pic_user_id' => 'required|exists:users,id',
            'rtl_target'     => 'required|date|after_or_equal:today',
            'rtl_status'     => 'required|in:open,in_progress',
            'rtl_files'      => 'nullable|array',
            'rtl_files.*'    => 'file|max:25600|mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg',
        ], [], ['rtl_files.*' => 'dokumen pendukung']);

        // Closed/overdue TIDAK boleh diisi manual dari form ini — closed hanya lewat cascade
        // saveVerifikasi(), overdue murni terhitung (lihat AmiCarRtl::isOverdue()). Kalau RTL yang
        // diedit sudah dalam status itu (data lama), pertahankan apa adanya, jangan ikut tertimpa.
        $existingStatus = $this->editingRtlId ? AmiCarRtl::find($this->editingRtlId)?->status : null;
        $statusToSave = in_array($existingStatus, ['closed', 'overdue'], true) ? $existingStatus : $this->rtl_status;

        $data = [
            'ami_temuan_id'         => $this->rtlTemuanId,
            'rencana_tindak_lanjut' => $this->rtl_rencana,
            'pic_user_id'           => $this->rtl_pic_user_id,
            'target_selesai'        => $this->rtl_target,
            'status'                => $statusToSave,
        ];

        $temuan = AmiTemuan::with('jadwal')->find($this->rtlTemuanId);

        if ($this->editingRtlId) {
            $rtl = AmiCarRtl::findOrFail($this->editingRtlId);
            $rtl->update($data);
            session()->flash('success', 'RTL diperbarui.');
        } else {
            $rtl = AmiCarRtl::create($data);
            $temuan?->update(['status_tindak_lanjut' => 'in_progress']);
            session()->flash('success', 'Rencana tindak lanjut ditambahkan.');
        }

        // Dokumen pendukung (bisa lebih dari satu) — polimorfik ke record RTL.
        foreach ($this->rtl_files as $file) {
            $service->upload($file, [
                'nama'          => 'Dokumen RTL - ' . ($temuan?->nomorPtk() ?: $rtl->id),
                'tipe'          => 'dokumen_rtl',
                'unit_kerja_id' => $temuan?->jadwal?->auditi_unit_id,
                'status'        => 'approved',
            ], $rtl);
        }
        // Dokumen pilihan dari pustaka (referensi berbagi file).
        $this->lampirkanPilihanRtlDoc($rtl, $temuan?->jadwal?->auditi_unit_id);

        $this->reset('rtl_files');
        $this->showRtlModal = false;
    }

    /** Hapus satu dokumen pendukung RTL. */
    public function deleteRtlDokumen(int $docId): void
    {
        $doc = \App\Models\Document::where('id', $docId)
            ->where('kategori_type', AmiCarRtl::class)
            ->where('tipe', 'dokumen_rtl')->firstOrFail();
        $rtl = AmiCarRtl::find($doc->kategori_id);
        abort_unless($rtl && $this->temuanDalamLingkup($rtl->ami_temuan_id), 403);
        $doc->delete();
        session()->flash('success', 'Dokumen dihapus.');
    }

    /** Hapus satu dokumen pendukung verifikasi RTL. */
    public function deleteVerifikasiDokumen(int $docId): void
    {
        $doc = \App\Models\Document::where('id', $docId)
            ->where('kategori_type', AmiCarRtl::class)
            ->where('tipe', 'verifikasi_rtl')->firstOrFail();
        $rtl = AmiCarRtl::with('temuan.jadwal')->find($doc->kategori_id);
        abort_unless($rtl && auth()->user()->canVerifyRtl($rtl->temuan?->jadwal), 403);
        $doc->delete();
        session()->flash('success', 'Dokumen verifikasi dihapus.');
    }

    public function deleteRtl(int $id): void
    {
        $r = AmiCarRtl::findOrFail($id);
        abort_unless($this->temuanDalamLingkup($r->ami_temuan_id), 403);
        $r->delete();
        session()->flash('success', 'RTL dihapus.');
    }

    // ─── Verifikasi RTL ───

    public function openVerifikasi(int $rtlId): void
    {
        $r = AmiCarRtl::with('temuan.jadwal')->findOrFail($rtlId);
        abort_unless(auth()->user()->canVerifyRtl($r->temuan?->jadwal), 403); // verifikasi = tugas auditor penugas / LPM
        $this->resetValidation();
        $this->verifyRtlId = $rtlId;
        $this->verify_status = $r->verifikasi_status;
        $this->verify_catatan = $r->catatan_verifikasi ?? '';
        $this->verify_auditor_id = $r->verifikasi_auditor_id;
        $this->reset('verify_files');
        $this->resetVerifDocPicker();
        $this->showVerifikasiModal = true;
    }

    public function saveVerifikasi(\App\Services\DocumentService $service): void
    {
        $rtl = AmiCarRtl::with('temuan.jadwal')->findOrFail($this->verifyRtlId);
        abort_unless(auth()->user()->canVerifyRtl($rtl->temuan?->jadwal), 403);
        // Hanya boleh verifikasi setelah auditi menandai realisasi + bukti.
        abort_unless((bool) $rtl->tanggal_realisasi, 422);
        $this->validate([
            'verify_status'     => 'required|in:belum_diverifikasi,diterima,ditolak',
            'verify_catatan'    => 'nullable|string|max:2000',
            'verify_auditor_id' => 'nullable|exists:auditors,id',
            'verify_files'      => 'nullable|array',
            'verify_files.*'    => 'file|max:25600|mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg',
            'verif_pilih_ids'   => 'nullable|array',
        ], [], ['verify_files.*' => 'dokumen verifikasi']);

        $rtl->update([
            'verifikasi_status'    => $this->verify_status,
            'catatan_verifikasi'   => $this->verify_catatan ?: null,
            'verifikasi_auditor_id' => $this->verify_auditor_id,
            'verifikasi_at'        => now(),
        ]);

        // Dokumen pendukung verifikasi (opsional, bisa lebih dari satu) — polimorfik ke record RTL.
        foreach ($this->verify_files as $file) {
            $service->upload($file, [
                'nama'          => 'Verifikasi RTL - ' . ($rtl->temuan?->nomorPtk() ?: $rtl->id),
                'tipe'          => 'verifikasi_rtl',
                'unit_kerja_id' => $rtl->temuan?->jadwal?->auditi_unit_id,
                'status'        => 'approved',
            ], $rtl);
        }
        // Dokumen verifikasi pilihan dari pustaka (referensi berbagi file).
        $this->lampirkanPilihanVerif($rtl, $rtl->temuan?->jadwal?->auditi_unit_id);
        $this->reset('verify_files');

        // Kalau diterima dan ada tanggal realisasi → status closed
        if ($this->verify_status === 'diterima' && $rtl->tanggal_realisasi) {
            $rtl->update(['status' => 'closed']);
            // Cek apakah semua RTL temuan ini closed
            $temuan = $rtl->temuan;
            if ($temuan && $temuan->carRtls()->where('status', '!=', 'closed')->doesntExist()) {
                $temuan->update(['status_tindak_lanjut' => 'closed']);
            }
        }

        session()->flash('success', 'Verifikasi disimpan.');
        $this->showVerifikasiModal = false;
    }

    public function openRealize(int $rtlId): void
    {
        $rtl = AmiCarRtl::findOrFail($rtlId);
        abort_unless($this->temuanDalamLingkup($rtl->ami_temuan_id), 403);
        $this->resetValidation();
        $this->reset(['realize_hasil', 'realize_files']);
        $this->resetBuktiDocPicker();
        $this->realizeRtlId = $rtlId;
        $this->showRealizeModal = true;
    }

    public function saveRealize(\App\Services\DocumentService $service): void
    {
        $rtl = AmiCarRtl::with('temuan.jadwal')->findOrFail($this->realizeRtlId);
        abort_unless($this->temuanDalamLingkup($rtl->ami_temuan_id), 403);

        $this->validate([
            'realize_hasil'   => 'required|string|max:2000',
            'realize_files'   => 'nullable|array',
            'realize_files.*' => 'file|max:25600|mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg',
            'bukti_pilih_ids' => 'nullable|array',
        ], [], [
            'realize_hasil'   => 'uraian hasil realisasi',
            'realize_files.*' => 'bukti perbaikan',
        ]);

        // Wajib minimal satu bukti (unggah baru ATAU pilih dari pustaka).
        if (empty($this->realize_files) && empty($this->bukti_pilih_ids)) {
            $this->addError('realize_files', 'Lampirkan minimal satu bukti perbaikan (unggah berkas atau pilih dari dokumen).');
            return;
        }

        // Unggah bukti baru; FK menunjuk bukti pertama (kompatibilitas tampilan lama).
        $firstDocId = null;
        foreach ($this->realize_files as $file) {
            $doc = $service->upload($file, [
                'nama'          => 'Bukti RTL - ' . ($rtl->temuan?->nomorPtk() ?: $rtl->id),
                'tipe'          => 'bukti',
                'unit_kerja_id' => $rtl->temuan?->jadwal?->auditi_unit_id,
                'status'        => 'approved',
            ], $rtl);
            $firstDocId ??= $doc->id;
        }
        // Bukti pilihan dari pustaka (referensi berbagi file).
        $firstDocId ??= $this->lampirkanPilihanBukti($rtl, $rtl->temuan?->jadwal?->auditi_unit_id);

        $rtl->update([
            'tanggal_realisasi'              => now()->format('Y-m-d'),
            'hasil_realisasi'                => $this->realize_hasil,
            'bukti_penyelesaian_document_id' => $firstDocId,
            'status'                         => 'in_progress', // akan jadi closed setelah verifikasi diterima
        ]);

        $this->showRealizeModal = false;
        session()->flash('success', 'RTL ditandai sudah dilaksanakan beserta bukti perbaikan, menunggu verifikasi auditor.');
    }

    public function confirmDelete(int $id): void
    {
        abort_unless(auth()->user()->canManageAmi(), 403); // hapus temuan = tugas auditor/LPM
        $t = AmiTemuan::findOrFail($id);
        $this->deletingId   = $id;
        $this->deletingName = $t->nomorPtk();
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        abort_unless(auth()->user()->canManageAmi(), 403);
        if ($this->deletingId) {
            AmiTemuan::findOrFail($this->deletingId)->delete();
            session()->flash('success', "Temuan \"{$this->deletingName}\" dihapus.");
        }
        $this->showDeleteModal = false;
        $this->deletingId = null;
    }

    /**
     * Lingkup temuan yang boleh dilihat user + filter periode aktif.
     * - Pengelola AMI / Ketua tim audit / akses semua unit: semua temuan.
     * - Auditee: temuan atas unit lingkupnya.
     * - Auditor (anggota): tambahan temuan dari jadwal yang ditugaskan padanya / yang ia temukan.
     */
    private function temuanQuery()
    {
        $u = auth()->user();
        $q = AmiTemuan::query()
            ->when($this->periode, fn($qq) => $qq->whereHas('jadwal', fn($w) => $w->where('ami_periode_id', $this->periode)));

        // MODE AUDITOR: temuan unit sendiri (peran AUDITI/tindak lanjut) DISEMBUNYIKAN —
        // muncul saat berada di Mode Unit. Independensi: ia memang tak pernah mengaudit unitnya sendiri.
        if ($u->activeMode() === 'auditor') {
            $auditorId = $u->auditor()->value('id');
            $ownUnits  = $u->auditConflictUnitIds() ?: [0];

            // Ketua tim / pengelola: mengawasi SEMUA temuan periode, KECUALI unitnya sendiri.
            if ($u->isKetuaAuditor() || $u->canManageAmi()) {
                return $q->whereHas('jadwal', fn($j) => $j->whereNotIn('auditi_unit_id', $ownUnits));
            }

            // Anggota auditor: hanya temuan jadwal yang ia audit (otomatis bukan unit sendiri)
            // atau yang ia temukan.
            return $q->where(function ($w) use ($auditorId, $u) {
                $w->whereHas('jadwal', fn($j) => $j
                        ->where('lead_auditor_id', $auditorId)
                        ->orWhereHas('auditors', fn($a) => $a->where('auditors.id', $auditorId)))
                  ->orWhere('temukan_oleh', $u->id);
            });
        }

        // Pengelola AMI (LPM/admin) atau Ketua tim audit (pimpinan audit) melihat semua temuan.
        if ($u->canManageAmi() || $u->isKetuaAuditor()) {
            return $q;
        }

        $units = $u->accessibleUnitIds();
        if ($units === null) {
            return $q; // akses semua unit
        }

        $auditorId = $u->isAuditor() ? $u->auditor()->value('id') : null;

        return $q->where(function ($w) use ($units, $auditorId, $u) {
            $w->whereHas('jadwal', fn($j) => $j->whereIn('auditi_unit_id', $units ?: [0]));
            if ($auditorId) {
                $w->orWhereHas('jadwal', fn($j) => $j
                        ->where('lead_auditor_id', $auditorId)
                        ->orWhereHas('auditors', fn($a) => $a->where('auditors.id', $auditorId)))
                  ->orWhere('temukan_oleh', $u->id);
            }
        });
    }

    public function render(): \Illuminate\View\View
    {
        $temuans = $this->temuanQuery()
            ->with(['jadwal.auditiUnit', 'jadwal.periode.tahunAkademik', 'standarMutu', 'penemu', 'carRtls.pic', 'carRtls.verifikasiAuditor.user', 'carRtls.buktiPenyelesaian', 'carRtls.dokumenVerifikasi', 'carRtls.dokumens'])
            ->when($this->search, fn($q) => $q->where(function ($qq) {
                $qq->where('kode_temuan', 'like', "%{$this->search}%")
                   ->orWhere('deskripsi_temuan', 'like', "%{$this->search}%");
            }))
            ->when($this->filterKategori, fn($q) => $q->where('kategori', $this->filterKategori))
            ->when($this->filterStatus === 'menunggu_verifikasi', fn($q) => $q->whereHas('carRtls', fn($r) => $r->whereNotNull('tanggal_realisasi')->where('verifikasi_status', 'belum_diverifikasi')))
            ->when($this->filterStatus && $this->filterStatus !== 'menunggu_verifikasi', fn($q) => $q->where('status_tindak_lanjut', $this->filterStatus))
            ->when($this->filterUnit, fn($q) => $q->whereHas('jadwal', fn($j) => $j->where('auditi_unit_id', $this->filterUnit)))
            ->orderByDesc('created_at')
            ->paginate(15);

        $periodes = AmiPeriode::orderByDesc('tanggal_mulai')->get();
        $users = User::orderBy('nama_lengkap')->get();
        $auditors = Auditor::with('user')->where('aktif', true)->get();

        // Dropdown filter unit dibatasi ke lingkup pengguna (pengelola/ketua tim: semua unit auditi).
        $u = auth()->user();
        $unitScopeIds = ($u->canManageAmi() || $u->isKetuaAuditor()) ? null : ($u->accessibleUnitIds() ?? []);
        $unitKerjas = \App\Models\UnitKerja::whereIn('id', \App\Models\AmiJadwal::whereNotNull('auditi_unit_id')->distinct()->pluck('auditi_unit_id'))
            ->when($unitScopeIds !== null, fn($q) => $q->whereIn('id', $unitScopeIds))
            ->orderBy('nama_unit')->get();

        // Statistik mengikuti lingkup yang sama dengan daftar.
        $stats = [
            'total'     => $this->temuanQuery()->count(),
            'kts_major' => $this->temuanQuery()->where('kategori', 'kts_major')->count(),
            'kts_minor' => $this->temuanQuery()->where('kategori', 'kts_minor')->count(),
            'open'      => $this->temuanQuery()->where('status_tindak_lanjut', 'open')->count(),
            'closed'    => $this->temuanQuery()->where('status_tindak_lanjut', 'closed')->count(),
            'perlu_verifikasi' => $this->temuanQuery()->whereHas('carRtls', fn($r) => $r->whereNotNull('tanggal_realisasi')->where('verifikasi_status', 'belum_diverifikasi'))->count(),
        ];

        $rtlDocLibrary = $this->rtlDocLibrary();
        $rtlDocPilihan = $this->rtlDocPilihan();
        $buktiDocLibrary = $this->buktiDocLibrary();
        $buktiDocPilihan = $this->buktiDocPilihan();
        $verifDocLibrary = $this->verifDocLibrary();
        $verifDocPilihan = $this->verifDocPilihan();

        // Jumlah butir Renop per Standar Mutu (standar_mutu_id + related_standar_mutu_ids) utk
        // badge kecil "N Renop" per baris temuan — satu query utk semua baris di halaman ini.
        $standarIdsDiHalaman = $temuans->pluck('standar_mutu_id')->filter()->unique()->values();
        $renopCountByStandar = collect();
        if ($standarIdsDiHalaman->isNotEmpty()) {
            $renopCountByStandar = SasaranMutu::where(function ($q) use ($standarIdsDiHalaman) {
                $q->whereIn('standar_mutu_id', $standarIdsDiHalaman);
                foreach ($standarIdsDiHalaman as $sid) {
                    $q->orWhereJsonContains('related_standar_mutu_ids', $sid);
                }
            })->get()->flatMap(function ($sm) use ($standarIdsDiHalaman) {
                $ids = array_intersect(
                    array_merge($sm->standar_mutu_id ? [$sm->standar_mutu_id] : [], $sm->related_standar_mutu_ids ?? []),
                    $standarIdsDiHalaman->all()
                );
                return $ids;
            })->countBy();
        }

        return view('livewire.ami.temuan.index', compact('temuans', 'periodes', 'users', 'auditors', 'stats', 'unitKerjas', 'rtlDocLibrary', 'rtlDocPilihan', 'buktiDocLibrary', 'buktiDocPilihan', 'verifDocLibrary', 'verifDocPilihan', 'renopCountByStandar'));
    }
}
