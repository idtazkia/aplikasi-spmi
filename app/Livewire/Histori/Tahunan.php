<?php

namespace App\Livewire\Histori;

use App\Models\AmiCarRtl;
use App\Models\AmiJadwal;
use App\Models\AmiPeriode;
use App\Models\AmiTemuan;
use App\Models\MonevPelaksanaan;
use App\Models\MonevPeriode;
use App\Models\Rtm;
use App\Models\StandarMutu;
use App\Models\TahunAkademik;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Tahunan extends Component
{
    public ?int $tahunId = null;

    // ── Rollover (Fase 2, aditif-only) ──
    public bool $showRollover = false;
    public ?int $targetTahunId = null;
    public array $selectedMonev = [];
    public array $selectedAmi = [];

    public function mount(): void
    {
        abort_unless(auth()->user()->hasAnyRole(['admin', 'lpm']), 403);
        $this->tahunId = TahunAkademik::where('is_aktif', true)->value('id')
            ?? TahunAkademik::orderByDesc('tahun_mulai')->value('id');
    }

    /** Reset pilihan rollover ketika tahun sumber berubah. */
    public function updatedTahunId(): void
    {
        $this->reset('showRollover', 'targetTahunId', 'selectedMonev', 'selectedAmi');
    }

    public function canRolloverMonev(): bool
    {
        return auth()->user()->can('monev.view');
    }

    public function canRolloverAmi(): bool
    {
        return auth()->user()->can('ami.view');
    }

    public function toggleRollover(): void
    {
        $this->showRollover = ! $this->showRollover;
        if ($this->showRollover && ! $this->targetTahunId) {
            // Default: tahun akademik berikutnya (tahun_mulai lebih besar terdekat).
            $src = TahunAkademik::find($this->tahunId);
            $this->targetTahunId = $src
                ? TahunAkademik::where('tahun_mulai', '>', $src->tahun_mulai)
                    ->orderBy('tahun_mulai')->orderBy('semester')->value('id')
                : null;
        }
    }

    /**
     * Rollover ADITIF: menyalin KERANGKA periode terpilih ke tahun akademik tujuan.
     * - Hanya INSERT baris baru (status awal draft/rencana, tanpa tanggal & tanpa data capaian).
     * - TIDAK PERNAH menghapus/menimpa periode mana pun (sumber maupun tujuan tetap utuh).
     * - Melewati periode yang namanya sudah ada di tahun tujuan (idempoten, cegah duplikat).
     */
    public function rollover(): void
    {
        abort_unless(auth()->user()->hasAnyRole(['admin', 'lpm']), 403);

        $this->validate([
            'targetTahunId' => 'required|integer|exists:tahun_akademiks,id|different:tahunId',
        ], [
            'targetTahunId.required'  => 'Pilih tahun akademik tujuan.',
            'targetTahunId.different' => 'Tahun tujuan harus berbeda dari tahun sumber.',
        ]);

        $uid = auth()->id();
        $createdMonev = $createdAmi = $skipped = 0;

        // ── Monev ──
        if ($this->canRolloverMonev() && ! empty($this->selectedMonev)) {
            $sources = MonevPeriode::where('tahun_akademik_id', $this->tahunId)
                ->whereIn('id', $this->selectedMonev)->get();
            foreach ($sources as $src) {
                $dup = MonevPeriode::where('tahun_akademik_id', $this->targetTahunId)
                    ->where('nama', $src->nama)->exists();
                if ($dup) { $skipped++; continue; }
                MonevPeriode::create([
                    'tahun_akademik_id' => $this->targetTahunId,
                    'frekuensi'         => $src->frekuensi,
                    'periode_ke'        => $src->periode_ke,
                    'nama'              => $src->nama,
                    // Tanggal placeholder: geser +1 tahun (kolom NOT NULL) — untuk disesuaikan saat periode diaktifkan.
                    'tanggal_mulai'     => $src->tanggal_mulai?->copy()->addYear(),
                    'tanggal_selesai'   => $src->tanggal_selesai?->copy()->addYear(),
                    'deadline_pengisian' => $src->deadline_pengisian?->copy()->addYear(),
                    'status'            => 'rencana',
                    'scope_unit_ids'    => $src->scope_unit_ids,
                    'catatan'           => $src->catatan,
                    'created_by'        => $uid,
                ]);
                $createdMonev++;
            }
        }

        // ── AMI ──
        if ($this->canRolloverAmi() && ! empty($this->selectedAmi)) {
            $sources = AmiPeriode::where('tahun_akademik_id', $this->tahunId)
                ->whereIn('id', $this->selectedAmi)->get();
            foreach ($sources as $src) {
                $dup = AmiPeriode::where('tahun_akademik_id', $this->targetTahunId)
                    ->where('nama', $src->nama)->exists();
                if ($dup) { $skipped++; continue; }
                AmiPeriode::create([
                    'tahun_akademik_id' => $this->targetTahunId,
                    'nama'              => $src->nama,
                    'deskripsi'         => $src->deskripsi,
                    // Tanggal placeholder: geser +1 tahun (kolom NOT NULL) — untuk disesuaikan saat periode diaktifkan.
                    'tanggal_mulai'     => $src->tanggal_mulai?->copy()->addYear(),
                    'tanggal_selesai'   => $src->tanggal_selesai?->copy()->addYear(),
                    'status'            => 'draft',
                    'ruang_lingkup'     => $src->ruang_lingkup,
                    'created_by'        => $uid,
                ]);
                $createdAmi++;
            }
        }

        $target = TahunAkademik::find($this->targetTahunId);
        $parts = [];
        if ($createdMonev) $parts[] = "{$createdMonev} periode Monev";
        if ($createdAmi)   $parts[] = "{$createdAmi} periode AMI";
        $msg = $parts
            ? 'Berhasil menyalin ' . implode(' & ', $parts) . " ke {$target?->nama}."
            : 'Tidak ada periode baru yang dibuat.';
        if ($skipped) $msg .= " {$skipped} dilewati (nama sudah ada di tahun tujuan).";

        session()->flash('rollover_msg', $msg);
        $this->reset('selectedMonev', 'selectedAmi', 'showRollover');
    }

    public function render(): \Illuminate\View\View
    {
        $tahunList = TahunAkademik::orderByDesc('tahun_mulai')->orderBy('semester')->get();
        $ta = TahunAkademik::find($this->tahunId);

        // ── Monev ──
        $monevPeriodes = MonevPeriode::where('tahun_akademik_id', $this->tahunId)
            ->withCount('pelaksanaans')->orderBy('tanggal_mulai')->get();
        $monevIds = $monevPeriodes->pluck('id');
        $monevDinilai = $monevIds->isNotEmpty()
            ? MonevPelaksanaan::whereIn('monev_periode_id', $monevIds)->where('status_capaian', '!=', 'belum_dinilai')->count()
            : 0;
        $monevTerisi = $monevPeriodes->sum('pelaksanaans_count');

        // ── AMI ──
        $amiPeriodes = AmiPeriode::where('tahun_akademik_id', $this->tahunId)
            ->withCount('jadwals')->orderBy('tanggal_mulai')->get();
        $amiIds = $amiPeriodes->pluck('id');
        $jadwalIds = $amiIds->isNotEmpty() ? AmiJadwal::whereIn('ami_periode_id', $amiIds)->pluck('id') : collect();
        $temuan = $jadwalIds->isNotEmpty() ? AmiTemuan::whereIn('ami_jadwal_id', $jadwalIds)->get() : collect();
        $amiStats = [
            'jadwal'       => $amiPeriodes->sum('jadwals_count'),
            'temuan'       => $temuan->count(),
            'temuan_open'  => $temuan->where('status_tindak_lanjut', '!=', 'closed')->count(),
        ];

        // ── RTL ──
        $rtl = $amiIds->isNotEmpty()
            ? AmiCarRtl::whereHas('temuan.jadwal', fn ($q) => $q->whereIn('ami_periode_id', $amiIds))->get()
            : collect();
        $rtlStats = [
            'total'   => $rtl->count(),
            'closed'  => $rtl->where('status', 'closed')->count(),
            'overdue' => $rtl->filter(fn ($r) => $r->isOverdue())->count(),
        ];

        // ── RTM ──
        $rtms = Rtm::where('tahun_akademik_id', $this->tahunId)
            ->withCount(['keputusans', 'pesertas'])->orderBy('tanggal')->get();

        // ── Standar Mutu (master; berlaku lintas tahun) ──
        $standarStats = [
            'sn_dikti'    => StandarMutu::where('kategori', 'sn_dikti')->count(),
            'tambahan_pt' => StandarMutu::where('kategori', 'tambahan_pt')->count(),
            'unit_kerja'  => StandarMutu::where('kategori', 'unit_kerja')->count(),
        ];

        return view('livewire.histori.tahunan', compact(
            'tahunList', 'ta', 'monevPeriodes', 'monevTerisi', 'monevDinilai',
            'amiPeriodes', 'amiStats', 'rtlStats', 'rtms', 'standarStats',
        ));
    }
}
