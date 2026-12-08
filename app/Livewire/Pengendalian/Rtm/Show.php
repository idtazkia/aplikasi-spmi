<?php

namespace App\Livewire\Pengendalian\Rtm;

use App\Models\AppNotification;
use App\Models\Document;
use App\Models\Iku;
use App\Models\IkuRealization;
use App\Models\Renop;
use App\Models\Rtm;
use App\Models\RtmKeputusan;
use App\Models\RtmPeserta;
use App\Models\UnitKerja;
use App\Models\User;
use App\Notifications\RtmUndanganNotification;
use App\Services\DocumentService;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class Show extends Component
{
    use WithFileUploads;

    private const TAB_VALID = ['overview', 'kinerja', 'peserta', 'bahan', 'notulen', 'keputusan'];
    // html/htm diizinkan, TAPI wajib dipaksa attachment (bukan inline) di level nginx —
    // lihat location ~* \.(html|htm)$ di vhost, supaya tak jadi vektor XSS same-origin.
    private const BAHAN_MIMES = 'pdf,doc,docx,xls,xlsx,ppt,pptx,png,jpg,jpeg,html,htm';

    public Rtm $rtm;
    // Tersinkron ke query string (?tab=...) agar bisa ditautkan langsung ke tab tertentu,
    // mis. tombol "Buka RTM" di email undangan → ?tab=bahan.
    #[Url(as: 'tab')]
    public string $activeTab = 'overview';
    public bool $isPeserta = false;

    // Bahan rapat milik peserta sendiri — pola "+ Tambah File" (bukan native multi-select),
    // supaya bisa nambah file dari folder berbeda satu-satu. Array datar (numeric keys) —
    // JANGAN diubah jadi keyed-by-string, pipeline upload Livewire tak andal utk itu.
    public array $bahanPesertaFiles = [];
    public bool $showUploadBahanSaya = false;

    // Template/bahan dari penyelenggara RTM — sama polanya, khusus pengelola.
    public array $bahanTemplateFiles = [];
    public bool $showUploadTemplate = false;

    // Dokumentasi kegiatan (foto/berkas dokumentasi) — khusus penyelenggara/pengelola.
    public array $dokumentasiFiles = [];
    public bool $showUploadDokumentasi = false;

    // Absen hard copy (scan/foto lembar tanda tangan manual) — khusus penyelenggara/pengelola.
    public array $absenFiles = [];
    public bool $showUploadAbsen = false;

    // Peserta modal (singkat — keep as modal)
    public bool $showPesertaModal = false;
    public ?int $editingPesertaId = null;
    public ?int $pesertaUserId    = null;
    public string $pesertaNama    = '';
    public string $pesertaJabatan = '';
    public ?int $pesertaUnitId    = null;
    public string $pesertaStatus  = 'hadir';

    // Ceklis daftar manajemen (pejabat/pimpinan) — pilih dari roster
    public bool $showManajemenModal = false;
    public array $selectedPejabat = [];      // user_id yang diceklis (= hadir)
    public string $searchPejabat = '';

    // Notulen — Quill, simpan langsung
    public string $notulen = '';

    // Keputusan modal (cukup short utk modal)
    public bool $showKeputusanModal = false;
    public ?int $editingKeputusanId = null;
    public string $keputusanTopik    = '';
    public string $keputusanText     = '';
    public string $keputusanLatar    = '';
    public ?int $keputusanPicUnit    = null;
    public ?int $keputusanPicUser    = null;
    public ?string $keputusanTarget  = null;
    public string $keputusanStatus   = 'open';

    // Delete modals
    public bool $showDeletePesertaModal = false;
    public ?int $deletingPesertaId = null;
    public bool $showDeleteKeputusanModal = false;
    public ?int $deletingKeputusanId = null;

    // Kirim ulang notifikasi (ceklis peserta di tab Peserta)
    public array $selectedPesertaNotif = [];

    public function mount(Rtm $rtm): void
    {
        $this->rtm = $rtm->load(['tahunAkademik', 'pemimpinRapat']);
        $this->isPeserta = $this->rtm->pesertas()->where('user_id', auth()->id())->exists();
        // Dibuka pengelola (pengendalian.view) MAUPUN peserta terdaftar di RTM ini — tanpa
        // permission tsb, peserta lain (dosen/staf/pimpinan_unit yang diundang) sebelumnya
        // tak bisa membuka URL RTM sama sekali walau sudah dijadwalkan & dikirim linknya.
        abort_unless(auth()->user()->can('pengendalian.view') || $this->isPeserta, 403);
        $this->notulen = $this->rtm->notulen ?? '';
        $this->backfillAgendaIds();
        // Saring nilai ?tab= dari luar (mis. tautan email) — jangan percaya begitu saja.
        if (! in_array($this->activeTab, self::TAB_VALID, true)) {
            $this->activeTab = 'overview';
        }
    }

    /**
     * Agenda lama (dibuat sebelum fitur bahan-per-agenda) belum punya 'id' stabil per item —
     * isi sekali & simpan, agar upload bahan bisa langsung dipakai tanpa perlu edit ulang RTM dulu.
     */
    private function backfillAgendaIds(): void
    {
        $agenda = $this->rtm->agenda ?? [];
        if (empty($agenda)) return;
        $berubah = false;
        foreach ($agenda as $i => $a) {
            if (empty($a['id'])) {
                $agenda[$i]['id'] = (string) Str::uuid();
                $berubah = true;
            }
        }
        if ($berubah) {
            $this->rtm->update(['agenda' => $agenda]);
            $this->rtm->refresh();
        }
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
        $this->selectedPesertaNotif = [];
    }

    /** Kirim ulang notifikasi undangan (in-app + email) ke peserta yang diceklis. */
    public function kirimUlangNotifikasi(NotificationService $notif): void
    {
        abort_unless(auth()->user()->canManageRtmUnit($this->rtm->unit_kerja_id), 403);

        $ids = array_values(array_unique(array_map('intval', $this->selectedPesertaNotif)));
        $pesertas = RtmPeserta::whereIn('id', $ids)
            ->where('rtm_id', $this->rtm->id)
            ->whereNotNull('user_id')
            ->get();

        if ($pesertas->isEmpty()) {
            session()->flash('error', 'Pilih minimal satu peserta yang terhubung ke akun user.');
            return;
        }

        $terkirim = 0;
        foreach ($pesertas as $p) {
            if ($this->kirimNotifikasiPeserta($notif, $p, force: true)) $terkirim++;
        }

        $this->selectedPesertaNotif = [];
        session()->flash('success', $terkirim > 0
            ? "Notifikasi undangan dikirim ulang ke {$terkirim} peserta."
            : 'Tidak ada peserta terpilih yang memiliki email — notifikasi in-app tetap dikirim ulang.');
    }


    // ── Bahan rapat milik peserta sendiri (Document, tipe=bahan_rtm_peserta) ──

    public function openUploadBahanSaya(): void
    {
        abort_unless($this->isPeserta, 403);
        $this->showUploadBahanSaya = true;
        $this->reset('bahanPesertaFiles');
        $this->resetValidation();
    }

    /** Buang satu file yang sudah dipilih (belum disimpan) dari daftar "+ Tambah File". */
    public function removeBahanPesertaFile(int $idx): void
    {
        unset($this->bahanPesertaFiles[$idx]);
        $this->bahanPesertaFiles = array_values($this->bahanPesertaFiles);
    }

    /** Unit yang direpresentasikan user ini di RTM ini (dari data peserta, jatuh ke unit profil). */
    private function unitSayaDiRtm(): ?int
    {
        $unitPeserta = $this->rtm->pesertas()->where('user_id', auth()->id())->value('unit_kerja_id');
        return $unitPeserta ?? auth()->user()->unit_kerja_id;
    }

    public function saveBahanSaya(DocumentService $service): void
    {
        // Sengaja TIDAK menerima id peserta dari klien — selalu pakai auth()->id(), agar
        // seseorang tak bisa mengunggah atas nama peserta lain lewat manipulasi request.
        abort_unless($this->isPeserta, 403);

        try {
            $this->validate([
                'bahanPesertaFiles'   => 'required|array|min:1',
                'bahanPesertaFiles.*' => 'file|max:25600|mimes:' . self::BAHAN_MIMES,
            ], [], ['bahanPesertaFiles.*' => 'bahan rapat']);

            $unitId = $this->unitSayaDiRtm();
            foreach ($this->bahanPesertaFiles as $file) {
                $service->upload($file, [
                    'nama'          => 'Bahan RTM - ' . pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
                    'tipe'          => 'bahan_rtm_peserta',
                    'unit_kerja_id' => $unitId,
                    'status'        => 'approved',
                ], $this->rtm);
            }
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e; // biarkan Livewire tampilkan error field seperti biasa
        } catch (\Throwable $e) {
            // Berkas sementara sesekali gagal terbaca (mis. beban I/O server) — minta user coba
            // lagi alih-alih menampilkan error 500 mentah.
            Log::warning('Gagal simpan bahan rapat peserta RTM', ['rtm_id' => $this->rtm->id, 'user_id' => auth()->id(), 'error' => $e->getMessage()]);
            session()->flash('error', 'Gagal mengunggah berkas (koneksi/berkas bermasalah), silakan coba lagi.');
            return;
        }

        $this->reset('bahanPesertaFiles', 'showUploadBahanSaya');
        session()->flash('success', 'Bahan rapat Anda diunggah.');
    }

    public function deleteBahanPeserta(int $docId): void
    {
        $doc = Document::where('id', $docId)
            ->where('kategori_type', Rtm::class)->where('kategori_id', $this->rtm->id)
            ->where('tipe', 'bahan_rtm_peserta')->firstOrFail();
        // Pengelola boleh hapus bahan siapa pun; peserta hanya boleh hapus unggahannya sendiri.
        abort_unless(
            auth()->user()->canManageRtmUnit($this->rtm->unit_kerja_id) || (int) $doc->created_by === (int) auth()->id(),
            403
        );
        Storage::disk('public')->delete($doc->file_path);
        $doc->delete();
        session()->flash('success', 'Bahan rapat dihapus.');
    }

    // ── Template/bahan dari penyelenggara RTM (Document, tipe=bahan_rtm_template, shared_all) ──

    public function openUploadTemplate(): void
    {
        abort_unless(auth()->user()->canManageRtmUnit($this->rtm->unit_kerja_id), 403);
        $this->showUploadTemplate = true;
        $this->reset('bahanTemplateFiles');
        $this->resetValidation();
    }

    public function removeBahanTemplateFile(int $idx): void
    {
        unset($this->bahanTemplateFiles[$idx]);
        $this->bahanTemplateFiles = array_values($this->bahanTemplateFiles);
    }

    public function saveBahanTemplate(DocumentService $service): void
    {
        abort_unless(auth()->user()->canManageRtmUnit($this->rtm->unit_kerja_id), 403);

        try {
            $this->validate([
                'bahanTemplateFiles'   => 'required|array|min:1',
                'bahanTemplateFiles.*' => 'file|max:25600|mimes:' . self::BAHAN_MIMES,
            ], [], ['bahanTemplateFiles.*' => 'template']);

            foreach ($this->bahanTemplateFiles as $file) {
                $service->upload($file, [
                    'nama'          => 'Template RTM - ' . pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
                    'tipe'          => 'bahan_rtm_template',
                    'unit_kerja_id' => $this->rtm->unit_kerja_id,
                    'status'        => 'approved',
                    'shared_all'    => true,
                ], $this->rtm);
            }
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::warning('Gagal simpan template bahan RTM', ['rtm_id' => $this->rtm->id, 'error' => $e->getMessage()]);
            session()->flash('error', 'Gagal mengunggah berkas (koneksi/berkas bermasalah), silakan coba lagi.');
            return;
        }

        $this->reset('bahanTemplateFiles', 'showUploadTemplate');
        session()->flash('success', 'Template bahan rapat diunggah.');
    }

    public function deleteBahanTemplate(int $docId): void
    {
        abort_unless(auth()->user()->canManageRtmUnit($this->rtm->unit_kerja_id), 403);
        $doc = Document::where('id', $docId)
            ->where('kategori_type', Rtm::class)->where('kategori_id', $this->rtm->id)
            ->where('tipe', 'bahan_rtm_template')->firstOrFail();
        Storage::disk('public')->delete($doc->file_path);
        $doc->delete();
        session()->flash('success', 'Template dihapus.');
    }

    // ── Dokumentasi Kegiatan (Document, tipe=dokumentasi_rtm, shared_all) — oleh penyelenggara RTM ──

    public function openUploadDokumentasi(): void
    {
        abort_unless(auth()->user()->canManageRtmUnit($this->rtm->unit_kerja_id), 403);
        $this->showUploadDokumentasi = true;
        $this->reset('dokumentasiFiles');
        $this->resetValidation();
    }

    public function removeDokumentasiFile(int $idx): void
    {
        unset($this->dokumentasiFiles[$idx]);
        $this->dokumentasiFiles = array_values($this->dokumentasiFiles);
    }

    public function saveDokumentasi(DocumentService $service): void
    {
        abort_unless(auth()->user()->canManageRtmUnit($this->rtm->unit_kerja_id), 403);

        try {
            $this->validate([
                'dokumentasiFiles'   => 'required|array|min:1',
                'dokumentasiFiles.*' => 'file|max:25600|mimes:' . self::BAHAN_MIMES,
            ], [], ['dokumentasiFiles.*' => 'dokumentasi']);

            foreach ($this->dokumentasiFiles as $file) {
                $service->upload($file, [
                    'nama'          => 'Dokumentasi RTM - ' . pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
                    'tipe'          => 'dokumentasi_rtm',
                    'unit_kerja_id' => $this->rtm->unit_kerja_id,
                    'status'        => 'approved',
                    'shared_all'    => true,
                ], $this->rtm);
            }
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::warning('Gagal simpan dokumentasi RTM', ['rtm_id' => $this->rtm->id, 'error' => $e->getMessage()]);
            session()->flash('error', 'Gagal mengunggah berkas (koneksi/berkas bermasalah), silakan coba lagi.');
            return;
        }

        $this->reset('dokumentasiFiles', 'showUploadDokumentasi');
        session()->flash('success', 'Dokumentasi kegiatan diunggah.');
    }

    public function deleteDokumentasi(int $docId): void
    {
        abort_unless(auth()->user()->canManageRtmUnit($this->rtm->unit_kerja_id), 403);
        $doc = Document::where('id', $docId)
            ->where('kategori_type', Rtm::class)->where('kategori_id', $this->rtm->id)
            ->where('tipe', 'dokumentasi_rtm')->firstOrFail();
        Storage::disk('public')->delete($doc->file_path);
        $doc->delete();
        session()->flash('success', 'Dokumentasi dihapus.');
    }

    // ── Absen Hard Copy (Document, tipe=absen_rtm, shared_all) — scan/foto lembar tanda tangan manual ──

    public function openUploadAbsen(): void
    {
        abort_unless(auth()->user()->canManageRtmUnit($this->rtm->unit_kerja_id), 403);
        $this->showUploadAbsen = true;
        $this->reset('absenFiles');
        $this->resetValidation();
    }

    public function removeAbsenFile(int $idx): void
    {
        unset($this->absenFiles[$idx]);
        $this->absenFiles = array_values($this->absenFiles);
    }

    public function saveAbsen(DocumentService $service): void
    {
        abort_unless(auth()->user()->canManageRtmUnit($this->rtm->unit_kerja_id), 403);

        try {
            $this->validate([
                'absenFiles'   => 'required|array|min:1',
                'absenFiles.*' => 'file|max:25600|mimes:' . self::BAHAN_MIMES,
            ], [], ['absenFiles.*' => 'absen hard copy']);

            foreach ($this->absenFiles as $file) {
                $service->upload($file, [
                    'nama'          => 'Absen Hard Copy RTM - ' . pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
                    'tipe'          => 'absen_rtm',
                    'unit_kerja_id' => $this->rtm->unit_kerja_id,
                    'status'        => 'approved',
                    'shared_all'    => true,
                ], $this->rtm);
            }
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::warning('Gagal simpan absen hard copy RTM', ['rtm_id' => $this->rtm->id, 'error' => $e->getMessage()]);
            session()->flash('error', 'Gagal mengunggah berkas (koneksi/berkas bermasalah), silakan coba lagi.');
            return;
        }

        $this->reset('absenFiles', 'showUploadAbsen');
        session()->flash('success', 'Absen hard copy diunggah.');
    }

    public function deleteAbsen(int $docId): void
    {
        abort_unless(auth()->user()->canManageRtmUnit($this->rtm->unit_kerja_id), 403);
        $doc = Document::where('id', $docId)
            ->where('kategori_type', Rtm::class)->where('kategori_id', $this->rtm->id)
            ->where('tipe', 'absen_rtm')->firstOrFail();
        Storage::disk('public')->delete($doc->file_path);
        $doc->delete();
        session()->flash('success', 'Absen hard copy dihapus.');
    }

    // ── Peserta ──

    public function openPesertaCreate(): void
    {
        abort_unless(auth()->user()->canManageRtmUnit($this->rtm->unit_kerja_id), 403);
        $this->resetValidation();
        $this->reset(['editingPesertaId', 'pesertaUserId', 'pesertaNama', 'pesertaJabatan', 'pesertaUnitId']);
        $this->pesertaStatus = 'hadir';
        $this->showPesertaModal = true;
    }

    public function openPesertaEdit(int $id): void
    {
        abort_unless(auth()->user()->canManageRtmUnit($this->rtm->unit_kerja_id), 403);
        $this->resetValidation();
        $p = RtmPeserta::findOrFail($id);
        $this->editingPesertaId = $id;
        $this->pesertaUserId    = $p->user_id;
        $this->pesertaNama      = $p->nama;
        $this->pesertaJabatan   = $p->jabatan ?? '';
        $this->pesertaUnitId    = $p->unit_kerja_id;
        $this->pesertaStatus    = $p->status_kehadiran;
        $this->showPesertaModal = true;
    }

    public function savePeserta(NotificationService $notif): void
    {
        abort_unless(auth()->user()->canManageRtmUnit($this->rtm->unit_kerja_id), 403);
        $this->validate([
            'pesertaNama'    => 'required|string|max:255',
            'pesertaJabatan' => 'nullable|string|max:255',
            'pesertaUserId'  => 'nullable|exists:users,id',
            'pesertaUnitId'  => 'nullable|exists:unit_kerjas,id',
            'pesertaStatus'  => 'required|in:hadir,tidak_hadir,izin',
        ]);

        $data = [
            'user_id'          => $this->pesertaUserId,
            'nama'             => $this->pesertaNama,
            'jabatan'          => $this->pesertaJabatan ?: null,
            'unit_kerja_id'    => $this->pesertaUnitId,
            'status_kehadiran' => $this->pesertaStatus,
        ];

        if ($this->editingPesertaId) {
            RtmPeserta::findOrFail($this->editingPesertaId)->update($data);
            session()->flash('success', 'Peserta diperbarui.');
        } else {
            $data['rtm_id'] = $this->rtm->id;
            $peserta = RtmPeserta::create($data);
            $this->notifikasiUndanganPeserta($notif, $peserta);
            session()->flash('success', 'Peserta ditambah.');
        }

        $this->showPesertaModal = false;
    }

    public function autoFillPesertaFromUser(): void
    {
        abort_unless(auth()->user()->canManageRtmUnit($this->rtm->unit_kerja_id), 403);
        if ($this->pesertaUserId) {
            $u = User::find($this->pesertaUserId);
            if ($u) {
                $this->pesertaNama = $u->nama_lengkap;
                $this->pesertaUnitId = $u->unit_kerja_id;
            }
        }
    }

    public function updatedPesertaUserId(): void
    {
        $this->autoFillPesertaFromUser();
    }

    /**
     * Roster manajemen = pengguna dengan peran pimpinan (universitas/fakultas/prodi/unit),
     * lengkap dengan sebutan jabatan resmi & unitnya. Sumber ceklis daftar hadir.
     * @return \Illuminate\Support\Collection<int,array>
     */
    protected function daftarManajemen(): \Illuminate\Support\Collection
    {
        $roles = ['pimpinan_universitas', 'pimpinan_fakultas', 'pimpinan_prodi', 'pimpinan_unit'];
        $scopeUnitIds = $this->rtmScopeUnitIds();

        return User::role($roles)->with('unitKerja')->where('is_active', true)
            ->when($scopeUnitIds !== null, fn ($q) => $q->whereIn('unit_kerja_id', $scopeUnitIds))
            ->orderBy('nama_lengkap')->get()
            ->map(fn ($u) => [
                'id'      => (int) $u->id,
                'nama'    => $u->nama_lengkap,
                'jabatan' => $u->unitKerja?->jabatanPimpinan() ?? '—',
                'unit_id' => $u->unit_kerja_id,
                'unit'    => $u->unitKerja?->nama_unit ?? '—',
            ])
            ->values();
    }

    public function openManajemenModal(): void
    {
        abort_unless(auth()->user()->canManageRtmUnit($this->rtm->unit_kerja_id), 403);
        $this->searchPejabat = '';
        // Pra-ceklis pejabat yang sudah menjadi peserta (dicocokkan via user_id).
        $this->selectedPejabat = $this->rtm->pesertas()->whereNotNull('user_id')
            ->pluck('user_id')->map(fn ($v) => (int) $v)->all();
        $this->showManajemenModal = true;
    }

    public function saveManajemen(NotificationService $notif): void
    {
        abort_unless(auth()->user()->canManageRtmUnit($this->rtm->unit_kerja_id), 403);

        $roster   = $this->daftarManajemen()->keyBy('id');
        $selected  = array_values(array_unique(array_map('intval', $this->selectedPejabat)));

        // Hapus pejabat yang di-UNceklis (hanya yang memang bagian roster manajemen —
        // peserta manual/eksternal tidak tersentuh).
        $rosterIds = $roster->keys()->all();
        $this->rtm->pesertas()
            ->whereNotNull('user_id')
            ->whereIn('user_id', $rosterIds)
            ->whereNotIn('user_id', $selected ?: [0])
            ->delete();

        // Tambah pejabat yang baru diceklis (belum jadi peserta).
        $existing = $this->rtm->pesertas()->whereNotNull('user_id')
            ->pluck('user_id')->map(fn ($v) => (int) $v)->all();

        foreach ($selected as $uid) {
            if (! $roster->has($uid) || in_array($uid, $existing, true)) continue;
            $o = $roster->get($uid);
            $peserta = RtmPeserta::create([
                'rtm_id'           => $this->rtm->id,
                'user_id'          => $uid,
                'nama'             => $o['nama'],
                'jabatan'          => $o['jabatan'],
                'unit_kerja_id'    => $o['unit_id'],
                'status_kehadiran' => 'hadir',
            ]);
            $this->notifikasiUndanganPeserta($notif, $peserta);
        }

        session()->flash('success', 'Daftar hadir manajemen diperbarui.');
        $this->showManajemenModal = false;
    }

    /** Kirim notifikasi undangan RTM ke peserta yang baru ditambahkan (bila terkait akun user). */
    private function notifikasiUndanganPeserta(NotificationService $notif, RtmPeserta $peserta): void
    {
        if (! $peserta->user_id || (int) $peserta->user_id === (int) auth()->id()) return;
        $this->kirimNotifikasiPeserta($notif, $peserta);
    }

    /**
     * Kirim notifikasi undangan (in-app + email) ke satu peserta. $force=true dipakai utk
     * "Kirim Notifikasi Ulang" manual — melewati jendela anti-duplikat 7 hari NotificationService
     * agar notifikasi in-app juga dibuat segar, bukan cuma email yang terkirim ulang.
     * @return bool true bila email berhasil dikirim (dipakai utk hitung ringkasan hasil kirim ulang).
     */
    private function kirimNotifikasiPeserta(NotificationService $notif, RtmPeserta $peserta, bool $force = false): bool
    {
        if (! $peserta->user_id) return false;
        $user = User::find($peserta->user_id);
        if (! $user) return false;

        if ($force) {
            AppNotification::where('user_id', $user->id)
                ->where('tipe', 'rtm_undangan')
                ->where('related_type', Rtm::class)
                ->where('related_id', $this->rtm->id)
                ->delete();
        }

        $tanggal = $this->rtm->tanggal?->translatedFormat('d F Y') ?? '-';
        $waktu = $this->rtm->jam_mulai ? ' pukul ' . substr($this->rtm->jam_mulai, 0, 5) : '';
        $tempat = $this->rtm->tempat ? " di {$this->rtm->tempat}" : '';

        $notif->notify(
            $user,
            'rtm_undangan',
            'Undangan RTM: ' . $this->rtm->nama,
            "Anda diundang sebagai peserta \"{$this->rtm->nama}\" pada {$tanggal}{$waktu}{$tempat}. Buka untuk melihat agenda & unggah bahan rapat.",
            'info',
            route('pengendalian.rtm.show', $this->rtm) . '?tab=bahan',
            'Buka RTM',
            $this->rtm,
        );

        // Email undangan — dikirim sinkron (bukan queue: tak ada worker utk app ini).
        // Gagal kirim email tak boleh menggagalkan penyimpanan peserta / aksi kirim ulang.
        if (! $user->email) return false;
        try {
            $user->notify(new RtmUndanganNotification($this->rtm));
            return true;
        } catch (\Throwable $e) {
            Log::warning('Gagal kirim email undangan RTM', ['user_id' => $user->id, 'rtm_id' => $this->rtm->id, 'error' => $e->getMessage()]);
            return false;
        }
    }

    public function confirmDeletePeserta(int $id): void
    {
        abort_unless(auth()->user()->canManageRtmUnit($this->rtm->unit_kerja_id), 403);
        $this->deletingPesertaId = $id;
        $this->showDeletePesertaModal = true;
    }

    public function deletePeserta(): void
    {
        abort_unless(auth()->user()->canManageRtmUnit($this->rtm->unit_kerja_id), 403);
        if ($this->deletingPesertaId) {
            RtmPeserta::findOrFail($this->deletingPesertaId)->delete();
            session()->flash('success', 'Peserta dihapus.');
        }
        $this->showDeletePesertaModal = false;
        $this->deletingPesertaId = null;
    }

    // ── Notulen ──

    public function saveNotulen(string $content): void
    {
        abort_unless(auth()->user()->canManageRtmUnit($this->rtm->unit_kerja_id), 403);
        $this->notulen = $content;
        $this->rtm->update(['notulen' => $content]);
        session()->flash('success', 'Notulen disimpan.');
    }

    // ── Keputusan ──

    public function openKeputusanCreate(): void
    {
        abort_unless(auth()->user()->canManageRtmUnit($this->rtm->unit_kerja_id), 403);
        $this->resetValidation();
        $this->reset(['editingKeputusanId', 'keputusanTopik', 'keputusanText', 'keputusanLatar', 'keputusanPicUnit', 'keputusanPicUser', 'keputusanTarget']);
        $this->keputusanStatus = 'open';
        $this->showKeputusanModal = true;
    }

    public function openKeputusanEdit(int $id): void
    {
        abort_unless(auth()->user()->canManageRtmUnit($this->rtm->unit_kerja_id), 403);
        $this->resetValidation();
        $k = RtmKeputusan::findOrFail($id);
        $this->editingKeputusanId = $id;
        $this->keputusanTopik     = $k->topik;
        $this->keputusanText      = $k->keputusan;
        $this->keputusanLatar     = $k->latar_belakang ?? '';
        $this->keputusanPicUnit   = $k->pic_unit_id;
        $this->keputusanPicUser   = $k->pic_user_id;
        $this->keputusanTarget    = $k->target_selesai?->format('Y-m-d');
        $this->keputusanStatus    = $k->status_tindak_lanjut;
        $this->showKeputusanModal = true;
    }

    public function saveKeputusan(): void
    {
        abort_unless(auth()->user()->canManageRtmUnit($this->rtm->unit_kerja_id), 403);
        $this->validate([
            'keputusanTopik'   => 'required|string|max:255',
            'keputusanText'    => 'required|string|max:5000',
            'keputusanLatar'   => 'nullable|string|max:2000',
            'keputusanPicUnit' => 'nullable|exists:unit_kerjas,id',
            'keputusanPicUser' => 'nullable|exists:users,id',
            'keputusanTarget'  => 'nullable|date',
            'keputusanStatus'  => 'required|in:open,in_progress,closed,overdue',
        ]);

        $data = [
            'topik'                => $this->keputusanTopik,
            'keputusan'            => $this->keputusanText,
            'latar_belakang'       => $this->keputusanLatar ?: null,
            'pic_unit_id'          => $this->keputusanPicUnit,
            'pic_user_id'          => $this->keputusanPicUser,
            'target_selesai'       => $this->keputusanTarget ?: null,
            'status_tindak_lanjut' => $this->keputusanStatus,
        ];

        if ($this->editingKeputusanId) {
            RtmKeputusan::findOrFail($this->editingKeputusanId)->update($data);
            session()->flash('success', 'Keputusan diperbarui.');
        } else {
            $data['rtm_id'] = $this->rtm->id;
            $data['nomor']  = ($this->rtm->keputusans()->max('nomor') ?? 0) + 1;
            RtmKeputusan::create($data);
            session()->flash('success', 'Keputusan ditambah.');
        }

        $this->showKeputusanModal = false;
    }

    public function markKeputusanClosed(int $id): void
    {
        abort_unless(auth()->user()->canManageRtmUnit($this->rtm->unit_kerja_id), 403);
        $k = RtmKeputusan::findOrFail($id);
        $k->update([
            'status_tindak_lanjut' => 'closed',
            'tanggal_realisasi'    => $k->tanggal_realisasi ?? now()->format('Y-m-d'),
        ]);
        session()->flash('success', 'Keputusan ditandai selesai.');
    }

    public function confirmDeleteKeputusan(int $id): void
    {
        abort_unless(auth()->user()->canManageRtmUnit($this->rtm->unit_kerja_id), 403);
        $this->deletingKeputusanId = $id;
        $this->showDeleteKeputusanModal = true;
    }

    public function deleteKeputusan(): void
    {
        abort_unless(auth()->user()->canManageRtmUnit($this->rtm->unit_kerja_id), 403);
        if ($this->deletingKeputusanId) {
            RtmKeputusan::findOrFail($this->deletingKeputusanId)->delete();
            session()->flash('success', 'Keputusan dihapus.');
        }
        $this->showDeleteKeputusanModal = false;
        $this->deletingKeputusanId = null;
    }

    /**
     * Unit-unit yang tercakup RTM ini: null = Universitas (semua unit, oversight institusi);
     * selain itu = unit RTM ini + turunannya (Fakultas mencakup Prodi di bawahnya).
     */
    private function rtmScopeUnitIds(): ?array
    {
        if ($this->rtm->unit_kerja_id === null) return null;
        $unit = $this->rtm->unitKerja ?: UnitKerja::find($this->rtm->unit_kerja_id);
        if (! $unit) return [$this->rtm->unit_kerja_id];
        return array_merge([$unit->id], $unit->descendantIds());
    }

    /**
     * Ringkasan capaian IKU (Renstra) utk tahun akademik RTM ini: target tahun berjalan
     * (target_tahunan bila ada, jatuh ke target dasar) vs realisasi terbaru tahun itu.
     * RTM Universitas melihat semua Renstra; RTM Fakultas/Prodi hanya Renstra unitnya sendiri
     * (Prodi lazimnya tak punya Renstra/IKU sendiri sehingga daftar ini kosong — sesuai praktik SPMI).
     * @return \Illuminate\Support\Collection<int,array>
     */
    private function ringkasanIku(): \Illuminate\Support\Collection
    {
        $taId  = $this->rtm->tahun_akademik_id;
        $tahun = (int) ($this->rtm->tahunAkademik?->tahun_mulai ?? 0);
        $scopeUnitIds = $this->rtmScopeUnitIds();

        return Iku::with('sasaranStrategis.renstra')
            ->when($scopeUnitIds !== null, fn ($q) => $q->whereHas('sasaranStrategis.renstra', fn ($w) => $w->whereIn('unit_kerja_id', $scopeUnitIds)))
            ->orderBy('urutan')->get()->map(function (Iku $iku) use ($taId, $tahun) {
            $target = $iku->target_tahunan[(string) $tahun] ?? $iku->target;
            $realisasi = IkuRealization::where('iku_id', $iku->id)->where('tahun_akademik_id', $taId)
                ->latest()->first();
            $pct = ($realisasi && $target) ? round(((float) $realisasi->nilai_aktual / (float) $target) * 100, 1) : null;
            return [
                'nama'      => $iku->nama,
                'renstra'   => $iku->sasaranStrategis?->renstra?->nama ?? '—',
                'satuan'    => $iku->satuan,
                'target'    => $target,
                'realisasi' => $realisasi?->nilai_aktual,
                'pct'       => $pct,
                'tercapai'  => $pct !== null ? $pct >= 100 : null,
            ];
        });
    }

    /**
     * Ringkasan status Renop (Standar Mutu + Renstra) per unit utk tahun akademik RTM ini.
     * RTM Universitas = rollup seluruh unit; RTM Fakultas/Prodi = hanya Renop unitnya (+turunan).
     * @return \Illuminate\Support\Collection<int,array>
     */
    private function ringkasanRenop(): \Illuminate\Support\Collection
    {
        $scopeUnitIds = $this->rtmScopeUnitIds();

        return Renop::with(['unitKerja', 'sasaranMutus'])
            ->where('tahun_akademik_id', $this->rtm->tahun_akademik_id)
            ->when($scopeUnitIds !== null, fn ($q) => $q->whereIn('unit_kerja_id', $scopeUnitIds))
            ->get()
            ->map(function (Renop $r) {
                $butir  = $r->sasaranMutus;
                $kegSemua = $butir->flatMap(fn ($b) => (array) ($b->program_kerja ?? []));
                return [
                    'unit'          => $r->unitKerja?->nama_unit ?? '—',
                    'nama'          => $r->nama,
                    'total_butir'   => $butir->count(),
                    'butir_terisi'  => $butir->filter(fn ($b) => ! empty($b->program_kerja))->count(),
                    'keg_total'     => $kegSemua->count(),
                    'keg_selesai'   => $kegSemua->filter(fn ($k) => (bool) ($k['selesai'] ?? false))->count(),
                ];
            });
    }

    public function render(): \Illuminate\View\View
    {
        $this->rtm->load([
            'pesertas.user', 'pesertas.unitKerja',
            'keputusans.picUnit', 'keputusans.picUser', 'keputusans.buktiDokumen',
            'notaDinas.creator', 'bahanPeserta.creator', 'bahanPeserta.unitKerja', 'bahanTemplate.creator',
        ]);

        $users = User::orderBy('nama_lengkap')->get();
        $unitKerjas = UnitKerja::where('is_active', true)->orderBy('nama_unit')->get();

        // Roster manajemen untuk modal ceklis (hanya dibangun saat modal terbuka).
        $manajemen = collect();
        if ($this->showManajemenModal) {
            $manajemen = $this->daftarManajemen();
            if (trim($this->searchPejabat) !== '') {
                $q = mb_strtolower(trim($this->searchPejabat));
                $manajemen = $manajemen->filter(fn ($p) =>
                    str_contains(mb_strtolower($p['nama']), $q)
                    || str_contains(mb_strtolower($p['jabatan']), $q)
                    || str_contains(mb_strtolower((string) $p['unit']), $q)
                )->values();
            }
        }

        $stats = [
            'peserta_hadir'  => $this->rtm->pesertas->where('status_kehadiran', 'hadir')->count(),
            'peserta_total'  => $this->rtm->pesertas->count(),
            'keputusan_total' => $this->rtm->keputusans->count(),
            'keputusan_closed' => $this->rtm->keputusans->where('status_tindak_lanjut', 'closed')->count(),
            'keputusan_overdue' => $this->rtm->keputusans->filter(fn($k) => $k->isOverdue())->count(),
            'bahan_total' => $this->rtm->bahanPeserta->count() + $this->rtm->bahanTemplate->count(),
        ];

        // Tinjauan Kinerja (IKU Renstra + status Renop) — hanya dibangun saat tab dibuka.
        $ikuRingkasan = $this->activeTab === 'kinerja' ? $this->ringkasanIku() : collect();
        $renopRingkasan = $this->activeTab === 'kinerja' ? $this->ringkasanRenop() : collect();

        // Peserta yang terhubung ke akun user — hanya mereka yang bisa dikirimi notifikasi ulang.
        $pesertaBerAkunIds = $this->rtm->pesertas->whereNotNull('user_id')->pluck('id')->all();

        // Bahan rapat milik masing-masing peserta, dikelompokkan per pengunggah (created_by) utk tab Peserta.
        $bahanByUser = $this->rtm->bahanPeserta->groupBy('created_by');

        // Bahan dari unit di bawah saya (hierarki organisasi) — hanya dibangun saat tab dibuka,
        // dan hanya bermakna kalau user ini benar punya bawahan (reportableUnitIds > unitnya sendiri).
        $bahanBawahan = collect();
        if ($this->activeTab === 'bahan') {
            $reportable = auth()->user()->reportableUnitIds();
            if ($reportable !== null && count($reportable) > 1) {
                $bahanBawahan = $this->rtm->bahanPeserta()
                    ->visibleTo(auth()->user())
                    ->where('created_by', '!=', auth()->id())
                    ->with('creator', 'unitKerja')
                    ->get();
            }
        }

        return view('livewire.pengendalian.rtm.show', compact('users', 'unitKerjas', 'stats', 'manajemen', 'ikuRingkasan', 'renopRingkasan', 'pesertaBerAkunIds', 'bahanByUser', 'bahanBawahan'));
    }
}
