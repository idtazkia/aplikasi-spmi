<?php

namespace App\Livewire\Pengendalian\Rtm;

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
    public string $activeTab = 'overview'; // overview|peserta|notulen|keputusan

    // Peserta modal (singkat — keep as modal)
    public bool $showPesertaModal = false;
    public ?int $editingPesertaId = null;
    public ?int $pesertaUserId    = null;
    public string $pesertaNama    = '';
    public string $pesertaJabatan = '';
    public ?int $pesertaUnitId    = null;
    public string $pesertaStatus  = 'hadir';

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
        abort_unless(auth()->user()->can('pengendalian.manage'), 403);
        $this->resetValidation();
        $this->reset(['editingPesertaId', 'pesertaUserId', 'pesertaNama', 'pesertaJabatan', 'pesertaUnitId']);
        $this->pesertaStatus = 'hadir';
        $this->showPesertaModal = true;
    }

    public function openPesertaEdit(int $id): void
    {
        abort_unless(auth()->user()->can('pengendalian.manage'), 403);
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
        abort_unless(auth()->user()->can('pengendalian.manage'), 403);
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
        abort_unless(auth()->user()->can('pengendalian.manage'), 403);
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

    public function confirmDeletePeserta(int $id): void
    {
        abort_unless(auth()->user()->can('pengendalian.manage'), 403);
        $this->deletingPesertaId = $id;
        $this->showDeletePesertaModal = true;
    }

    public function deletePeserta(): void
    {
        abort_unless(auth()->user()->can('pengendalian.manage'), 403);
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
        abort_unless(auth()->user()->can('pengendalian.manage'), 403);
        $this->notulen = $content;
        $this->rtm->update(['notulen' => $content]);
        session()->flash('success', 'Notulen disimpan.');
    }

    // ── Keputusan ──

    public function openKeputusanCreate(): void
    {
        abort_unless(auth()->user()->can('pengendalian.manage'), 403);
        $this->resetValidation();
        $this->reset(['editingKeputusanId', 'keputusanTopik', 'keputusanText', 'keputusanLatar', 'keputusanPicUnit', 'keputusanPicUser', 'keputusanTarget']);
        $this->keputusanStatus = 'open';
        $this->showKeputusanModal = true;
    }

    public function openKeputusanEdit(int $id): void
    {
        abort_unless(auth()->user()->can('pengendalian.manage'), 403);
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
        abort_unless(auth()->user()->can('pengendalian.manage'), 403);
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
        abort_unless(auth()->user()->can('pengendalian.manage'), 403);
        $k = RtmKeputusan::findOrFail($id);
        $k->update([
            'status_tindak_lanjut' => 'closed',
            'tanggal_realisasi'    => $k->tanggal_realisasi ?? now()->format('Y-m-d'),
        ]);
        session()->flash('success', 'Keputusan ditandai selesai.');
    }

    public function confirmDeleteKeputusan(int $id): void
    {
        abort_unless(auth()->user()->can('pengendalian.manage'), 403);
        $this->deletingKeputusanId = $id;
        $this->showDeleteKeputusanModal = true;
    }

    public function deleteKeputusan(): void
    {
        abort_unless(auth()->user()->can('pengendalian.manage'), 403);
        if ($this->deletingKeputusanId) {
            RtmKeputusan::findOrFail($this->deletingKeputusanId)->delete();
            session()->flash('success', 'Keputusan dihapus.');
        }
        $this->showDeleteKeputusanModal = false;
        $this->deletingKeputusanId = null;
    }

    public function render(): \Illuminate\View\View
    {
        $this->rtm->load([
            'pesertas.user', 'pesertas.unitKerja',
            'keputusans.picUnit', 'keputusans.picUser', 'keputusans.buktiDokumen',
        ]);

        $users = User::orderBy('nama_lengkap')->get();
        $unitKerjas = UnitKerja::where('is_active', true)->orderBy('nama_unit')->get();

        $stats = [
            'peserta_hadir'  => $this->rtm->pesertas->where('status_kehadiran', 'hadir')->count(),
            'peserta_total'  => $this->rtm->pesertas->count(),
            'keputusan_total' => $this->rtm->keputusans->count(),
            'keputusan_closed' => $this->rtm->keputusans->where('status_tindak_lanjut', 'closed')->count(),
            'keputusan_overdue' => $this->rtm->keputusans->filter(fn($k) => $k->isOverdue())->count(),
        ];

        return view('livewire.pengendalian.rtm.show', compact('users', 'unitKerjas', 'stats'));
    }
}
