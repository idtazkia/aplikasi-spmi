<?php

namespace App\Livewire\Pengendalian\Rtm;

use App\Models\Iku;
use App\Models\IkuRealization;
use App\Models\Renop;
use App\Models\Rtm;
use App\Models\RtmKeputusan;
use App\Models\RtmPeserta;
use App\Models\UnitKerja;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Show extends Component
{
    public Rtm $rtm;
    public string $activeTab = 'overview'; // overview|kinerja|peserta|notulen|keputusan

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

    public function mount(Rtm $rtm): void
    {
        $this->rtm = $rtm->load(['tahunAkademik', 'pemimpinRapat']);
        $this->notulen = $this->rtm->notulen ?? '';
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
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

    public function savePeserta(): void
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
            RtmPeserta::create($data);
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

    public function saveManajemen(): void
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
            RtmPeserta::create([
                'rtm_id'           => $this->rtm->id,
                'user_id'          => $uid,
                'nama'             => $o['nama'],
                'jabatan'          => $o['jabatan'],
                'unit_kerja_id'    => $o['unit_id'],
                'status_kehadiran' => 'hadir',
            ]);
        }

        session()->flash('success', 'Daftar hadir manajemen diperbarui.');
        $this->showManajemenModal = false;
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
        ];

        // Tinjauan Kinerja (IKU Renstra + status Renop) — hanya dibangun saat tab dibuka.
        $ikuRingkasan = $this->activeTab === 'kinerja' ? $this->ringkasanIku() : collect();
        $renopRingkasan = $this->activeTab === 'kinerja' ? $this->ringkasanRenop() : collect();

        return view('livewire.pengendalian.rtm.show', compact('users', 'unitKerjas', 'stats', 'manajemen', 'ikuRingkasan', 'renopRingkasan'));
    }
}
