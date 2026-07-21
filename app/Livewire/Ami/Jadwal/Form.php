<?php

namespace App\Livewire\Ami\Jadwal;

use App\Models\AmiJadwal;
use App\Models\AmiPeriode;
use App\Models\AmiTimAuditor;
use App\Models\Auditor;
use App\Models\StandarMutu;
use App\Models\UnitKerja;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Form extends Component
{
    public ?AmiJadwal $jadwal = null;

    public ?int    $ami_periode_id      = null;
    public string  $tahap               = 'kecukupan'; // kecukupan|kepatuhan
    public ?int    $auditi_unit_id      = null;
    public ?int    $lead_auditor_id     = null;
    public ?string $tanggal_pelaksanaan = null;
    public ?string $jam_mulai           = null;
    public ?string $jam_selesai         = null;
    public string  $ruangan             = '';
    public string  $status              = 'terjadwal';
    public string  $catatan             = '';
    public array   $scope_standar_ids   = [];
    public array   $tim_auditor_ids     = [];

    public string $activeKategori = 'sn_dikti';

    /** Peringatan independensi lead auditor vs unit auditi (ditampilkan inline di form). */
    public ?string $leadBentrok = null;

    public function mount(?AmiJadwal $jadwal = null, ?int $periode = null): void
    {
        if ($jadwal) {
            $this->jadwal = $jadwal->load('auditors');
            $this->ami_periode_id       = $this->jadwal->ami_periode_id;
            $this->tahap                = $this->jadwal->tahap ?? 'kecukupan';
            $this->auditi_unit_id       = $this->jadwal->auditi_unit_id;
            $this->lead_auditor_id      = $this->jadwal->lead_auditor_id;
            $this->tanggal_pelaksanaan  = $this->jadwal->tanggal_pelaksanaan?->format('Y-m-d');
            $this->jam_mulai            = $this->jadwal->jam_mulai;
            $this->jam_selesai          = $this->jadwal->jam_selesai;
            $this->ruangan              = $this->jadwal->ruangan ?? '';
            $this->status               = $this->jadwal->status;
            $this->catatan              = $this->jadwal->catatan ?? '';
            $this->scope_standar_ids    = $this->jadwal->scope_standar_ids ?? [];
            $this->tim_auditor_ids      = $this->jadwal->auditors
                ->where('pivot.role', 'member')->pluck('id')->toArray();
        } else {
            $this->ami_periode_id = $periode ?? AmiPeriode::where('status', 'aktif')->value('id');
            $this->tanggal_pelaksanaan = now()->format('Y-m-d');
            // Default lead = Ketua tim periode (bila sudah dibentuk).
            $this->lead_auditor_id = $this->ami_periode_id
                ? AmiPeriode::find($this->ami_periode_id)?->ketuaTim()->value('auditors.id')
                : null;
        }

        // Otorisasi per-periode: pengelola (admin/LPM) semua periode; auditor hanya periode timnya.
        abort_unless(
            auth()->user()->canPlanAmiPeriode(AmiPeriode::find($this->ami_periode_id)),
            403
        );
    }

    public function setKategori(string $k): void
    {
        $this->activeKategori = $k;
    }

    /** Pilih auditi → scope standar otomatis terisi dari standar yang unit itu jadi PIC Pelaksanaan-nya. */
    public function updatedAuditiUnitId($value): void
    {
        if (!$value) {
            $this->scope_standar_ids = [];
            $this->leadBentrok = null;
            return;
        }
        // Standar yang punya ≥1 indikator dengan PIC EFEKTIF Pelaksanaan = unit auditi
        // (override indikator atau warisan PIC Pelaksanaan standar).
        $this->scope_standar_ids = StandarMutu::query()
            ->whereHas('indikators', fn($i) => $i->forPicUnit((int) $value))
            ->orderBy('kategori')->orderBy('urutan')->pluck('id')->map(fn($v) => (int) $v)->toArray();

        // Ganti auditi → jika lead (mis. Ketua tim) bentrok dg unit auditi, kosongkan otomatis.
        $this->periksaLeadBentrok(kosongkanBilaBentrok: true);
    }

    /** Ganti lead auditor manual → beri alert bila bentrok independensi (tetap terisi). */
    public function updatedLeadAuditorId(): void
    {
        $this->periksaLeadBentrok(kosongkanBilaBentrok: false);
    }

    /**
     * Cek independensi lead auditor terhadap unit auditi.
     * $kosongkanBilaBentrok: true → lead dikosongkan (mis. saat ganti auditi); false → hanya alert.
     */
    private function periksaLeadBentrok(bool $kosongkanBilaBentrok): void
    {
        $this->leadBentrok = null;
        if (! $this->lead_auditor_id || ! $this->auditi_unit_id) return;

        $auditor = Auditor::with('user')->find($this->lead_auditor_id);
        $bentrok = $auditor?->user
            && in_array((int) $this->auditi_unit_id, $auditor->user->auditConflictUnitIds(), true);
        if (! $bentrok) return;

        $nama = $auditor->user?->nama_lengkap ?? 'Auditor';
        if ($kosongkanBilaBentrok) {
            $this->lead_auditor_id = null;
            $this->leadBentrok = "Lead auditor sebelumnya ({$nama}) berasal dari unit auditi ini (atau unit induk/atasannya), sehingga dikosongkan otomatis demi independensi. Silakan pilih lead auditor lain.";
        } else {
            $this->leadBentrok = "Melanggar independensi: {$nama} berasal dari unit auditi (atau unit induk/atasannya) dan tidak boleh menjadi lead auditor. Pilih auditor lain.";
        }
    }

    /** Ganti periode → reset auditor & set default Ketua dari tim periode. */
    public function updatedAmiPeriodeId(): void
    {
        $this->tim_auditor_ids = [];
        $periode = $this->ami_periode_id ? AmiPeriode::find($this->ami_periode_id) : null;
        $this->lead_auditor_id = $periode?->ketuaTim()->value('auditors.id');
        // Ketua baru bisa saja bentrok dg auditi yang sudah dipilih → kosongkan otomatis.
        $this->periksaLeadBentrok(kosongkanBilaBentrok: true);
    }

    /** id auditor yang boleh ditugaskan: anggota tim periode; fallback semua auditor aktif bila tim belum dibentuk. */
    private function teamAuditorIds(): ?array
    {
        $periode = $this->ami_periode_id ? AmiPeriode::find($this->ami_periode_id) : null;
        if (! $periode) return null;
        $ids = $periode->auditorIds();
        return empty($ids) ? null : array_map('intval', $ids); // null = fallback (pool penuh)
    }

    public function toggleScope(int $standarId): void
    {
        if (in_array($standarId, $this->scope_standar_ids)) {
            $this->scope_standar_ids = array_values(array_diff($this->scope_standar_ids, [$standarId]));
        } else {
            $this->scope_standar_ids[] = $standarId;
        }
    }

    public function selectAllKategori(): void
    {
        $ids = StandarMutu::where('kategori', $this->activeKategori)->pluck('id')->toArray();
        $this->scope_standar_ids = array_values(array_unique(array_merge($this->scope_standar_ids, $ids)));
    }

    public function clearScope(): void
    {
        $this->scope_standar_ids = [];
    }

    public function toggleAuditor(int $auditorId): void
    {
        if (in_array($auditorId, $this->tim_auditor_ids)) {
            $this->tim_auditor_ids = array_values(array_diff($this->tim_auditor_ids, [$auditorId]));
        } else {
            $this->tim_auditor_ids[] = $auditorId;
        }
    }

    public function save()
    {
        $this->validate([
            'ami_periode_id'      => 'required|exists:ami_periodes,id',
            'tahap'               => 'required|in:kecukupan,kepatuhan',
            'auditi_unit_id'      => 'required|exists:unit_kerjas,id',
            'lead_auditor_id'     => 'nullable|exists:auditors,id',
            'tanggal_pelaksanaan' => 'required|date',
            'jam_mulai'           => 'nullable',
            'jam_selesai'         => 'nullable',
            'ruangan'             => 'nullable|string|max:100',
            'status'              => 'required|in:terjadwal,berlangsung,selesai,ditunda,dibatalkan',
            'catatan'             => 'nullable|string|max:1000',
            'scope_standar_ids'   => 'array',
            'tim_auditor_ids'     => 'array',
        ]);

        // Otorisasi per-periode: auditor hanya boleh menjadwalkan pada periode timnya sendiri.
        abort_unless(
            auth()->user()->canPlanAmiPeriode(AmiPeriode::find($this->ami_periode_id)),
            403
        );

        // Kumpulan auditor yang ditugaskan (lead + anggota).
        $assigned = array_values(array_unique(array_filter(array_merge(
            $this->lead_auditor_id ? [(int) $this->lead_auditor_id] : [],
            array_map('intval', $this->tim_auditor_ids)
        ))));

        // (a) Wajib dari tim periode (bila tim sudah dibentuk).
        $team = $this->teamAuditorIds();
        if ($team !== null) {
            $luar = array_diff($assigned, $team);
            if (! empty($luar)) {
                $this->addError('tim_auditor_ids', 'Hanya auditor anggota tim periode ini yang boleh ditugaskan. Kelola tim di menu Periode → Tim Auditor.');
                return;
            }
        }

        // (b) Independensi (ikut hierarki + semua unit auditor): auditor tidak boleh mengaudit
        //     unit yang ia jabat ATAU turunannya (mis. Dekan tak boleh audit prodi di bawah fakultasnya).
        if (! empty($assigned) && $this->auditi_unit_id) {
            $auditiId = (int) $this->auditi_unit_id;
            $pelanggar = \App\Models\Auditor::with('user')->whereIn('id', $assigned)->get()
                ->filter(fn($a) => $a->user && in_array($auditiId, $a->user->auditConflictUnitIds(), true));
            if ($pelanggar->isNotEmpty()) {
                $nama = $pelanggar->map(fn($a) => $a->user?->nama_lengkap)->filter()->join(', ');
                $this->addError('lead_auditor_id', "Melanggar independensi: {$nama} berasal dari unit auditi (atau unit induk/atasannya) dan tidak boleh ditugaskan mengaudit unit tersebut.");
                return;
            }
        }

        $data = [
            'ami_periode_id'      => $this->ami_periode_id,
            'tahap'               => $this->tahap,
            'auditi_unit_id'      => $this->auditi_unit_id,
            'lead_auditor_id'     => $this->lead_auditor_id,
            'tanggal_pelaksanaan' => $this->tanggal_pelaksanaan,
            'jam_mulai'           => $this->jam_mulai ?: null,
            'jam_selesai'         => $this->jam_selesai ?: null,
            'ruangan'             => $this->ruangan ?: null,
            'status'              => $this->status,
            'catatan'             => $this->catatan ?: null,
            'scope_standar_ids'   => $this->scope_standar_ids,
        ];

        if ($this->jadwal) {
            $this->jadwal->update($data);
            $jadwal = $this->jadwal;
        } else {
            $jadwal = AmiJadwal::create($data);
        }

        // Sync tim auditor
        AmiTimAuditor::where('ami_jadwal_id', $jadwal->id)->delete();
        foreach ($this->tim_auditor_ids as $aid) {
            if ($aid != $this->lead_auditor_id) {
                AmiTimAuditor::create([
                    'ami_jadwal_id' => $jadwal->id,
                    'auditor_id'    => $aid,
                    'role'          => 'member',
                ]);
            }
        }
        if ($this->lead_auditor_id) {
            AmiTimAuditor::create([
                'ami_jadwal_id' => $jadwal->id,
                'auditor_id'    => $this->lead_auditor_id,
                'role'          => 'lead',
            ]);
        }

        session()->flash('success', $this->jadwal ? 'Jadwal diperbarui.' : 'Jadwal audit dibuat.');
        return redirect()->route('ami.jadwal.index', ['periode' => $this->ami_periode_id]);
    }

    public function render(): \Illuminate\View\View
    {
        // Pengelola (admin/LPM): semua periode; auditor: hanya periode tempat ia anggota tim.
        $periodes = AmiPeriode::orderByDesc('tanggal_mulai')
            ->when(! auth()->user()->hasAnyRole(['admin', 'lpm']), function ($q) {
                $aid = auth()->user()->auditor()->value('id');
                $q->whereHas('timAuditors', fn ($t) => $t->where('auditors.id', $aid));
            })->get();
        $unitKerjas = UnitKerja::where('is_active', true)->orderBy('nama_unit')->get();
        // Auditor yang bisa dipilih = anggota tim periode (fallback: semua aktif bila tim belum dibentuk).
        $team = $this->teamAuditorIds();
        $auditors = Auditor::with('user')->where('aktif', true)
            ->when($team !== null, fn($q) => $q->whereIn('id', $team))
            ->get();
        $timBelumDibentuk = $team === null && $this->ami_periode_id;
        $standars = StandarMutu::where('kategori', $this->activeKategori)
            ->orderBy('kelompok')->orderBy('urutan')->get()->groupBy('kelompok');

        $statsKategori = [
            'sn_dikti'    => StandarMutu::where('kategori', 'sn_dikti')->count(),
            'tambahan_pt' => StandarMutu::where('kategori', 'tambahan_pt')->count(),
            'unit_kerja'  => StandarMutu::where('kategori', 'unit_kerja')->count(),
        ];

        return view('livewire.ami.jadwal.form', compact('periodes', 'unitKerjas', 'auditors', 'standars', 'statsKategori', 'timBelumDibentuk'));
    }
}
