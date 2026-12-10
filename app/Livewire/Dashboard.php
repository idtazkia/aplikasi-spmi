<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\Attributes\Layout;
use App\Models\VisiMisiPeriode;
use App\Models\VisiMisiDokumen;
use App\Models\Rip;
use App\Models\Renstra;
use App\Models\Renop;
use App\Models\SasaranMutu;
use App\Models\StandarMutu;
use App\Models\StandarIndikator;
use App\Models\UnitKerja;
use App\Models\TahunAkademik;
use App\Models\AmiPeriode;
use App\Models\AmiJadwal;
use App\Models\AmiTemuan;
use App\Models\AmiChecklist;
use App\Models\AmiCarRtl;
use App\Models\MonevPeriode;
use App\Models\MonevPelaksanaan;
use App\Models\ProgramStudi;
use Illuminate\Support\Facades\DB;

#[Layout('layouts.app')]
class Dashboard extends Component
{
    public function render(): \Illuminate\View\View
    {
        $u = auth()->user();

        // Tentukan varian dashboard sesuai mode & peran.
        if ($u->activeMode() === 'auditor') {
            return $this->dashboardAuditor($u);
        }
        if ($u->isInstitutionalManager()) {
            return $this->dashboardPengelola();   // admin / LPM / pimpinan universitas
        }
        if ($u->hasAnyRole(['wakil_rektor', 'pimpinan_fakultas', 'pimpinan_prodi', 'pimpinan_unit'])) {
            return $this->dashboardUnit($u);
        }
        return $this->dashboardPribadi($u);        // dosen / staf
    }

    /** Dashboard pengelola — pandangan institusi penuh (existing). */
    private function dashboardPengelola(): \Illuminate\View\View
    {
        $tahunAkademik = TahunAkademik::aktif();
        $activePeriode = VisiMisiPeriode::where('is_active', true)->first();
        $dokumenCount  = $activePeriode
            ? VisiMisiDokumen::where('visi_misi_periode_id', $activePeriode->id)->count()
            : 0;

        $ripAktif  = Rip::where('is_aktif', true)->with('fases')->first();
        $faseAktif = $ripAktif?->faseAktif();

        $renstraAktif = Renstra::where('status', 'aktif')
            ->with(['sasaranStrategis.ikus', 'sasaranStrategis.roadmapInisiatifs'])
            ->orderByDesc('tahun_awal')->first();

        $renopAktif = Renop::where('status', 'aktif')->with('sasaranMutus')
            ->orderByDesc('created_at')->first();

        $totalIku = 0;
        $roadmapStats = ['berjalan' => 0, 'selesai' => 0, 'belum_dimulai' => 0, 'ditunda' => 0, 'dibatalkan' => 0];
        if ($renstraAktif) {
            foreach ($renstraAktif->sasaranStrategis as $ss) {
                $totalIku += $ss->ikus->count();
                foreach ($ss->roadmapInisiatifs as $rm) {
                    $key = $rm->status ?? 'belum_dimulai';
                    $roadmapStats[$key] = ($roadmapStats[$key] ?? 0) + 1;
                }
            }
        }
        $totalRoadmap = array_sum($roadmapStats);

        $totalSasaranMutu = $renopAktif?->sasaranMutus->count() ?? 0;
        $overdueCount = $renopAktif
            ? $renopAktif->sasaranMutus->filter(fn ($sm) => $sm->tanggal_target && $sm->tanggal_target->isPast())->count()
            : 0;

        $stats = [
            'unit_kerja'   => UnitKerja::count(),
            'rip'          => Rip::count(),
            'renstra'      => Renstra::count(),
            'renop'        => Renop::count(),
            'sasaran_mutu' => SasaranMutu::count(),
            'standar_mutu' => StandarMutu::count(),
            'iku_total'    => $totalIku,
        ];

        // Unit yang WAJIB punya Renop tahun berjalan (PIC Sasaran Strategis di Renstra aktif) tapi belum membuatnya.
        $tahunAktif = TahunAkademik::aktif();
        $unitWajibRenopIds = \App\Models\SasaranStrategis::whereHas('renstra', fn ($q) => $q->where('status', 'aktif'))
            ->with('picUnits:id')->get()->pluck('picUnits')->flatten()->pluck('id')->unique()->values();
        $unitPunyaRenopIds = $tahunAktif
            ? Renop::where('tahun_akademik_id', $tahunAktif->id)->whereIn('unit_kerja_id', $unitWajibRenopIds)->pluck('unit_kerja_id')->unique()
            : collect();
        $unitBelumRenopCount = $unitWajibRenopIds->diff($unitPunyaRenopIds)->count();

        // Kelengkapan mapping butir Renop → Standar Mutu (RenopStandarMutuMappingSeeder) —
        // insight gap, bukan skor; referensi saja, tak mempengaruhi PPEPP/skor lain.
        $renopBelumStandarCount = SasaranMutu::whereNull('standar_mutu_id')->count();

        // ── Grafik institusi ──
        $monevPeriodeAktif = MonevPeriode::where('status', 'aktif')->orderByDesc('tanggal_mulai')->first();
        $monevInstRows = $monevPeriodeAktif
            ? MonevPelaksanaan::where('monev_periode_id', $monevPeriodeAktif->id)
                ->selectRaw('status_capaian, COUNT(*) c')->groupBy('status_capaian')->pluck('c', 'status_capaian')->all()
            : [];
        $monevInstChart = [
            'memenuhi'       => (int) ($monevInstRows['memenuhi'] ?? 0),
            'melampaui'      => (int) ($monevInstRows['melampaui'] ?? 0),
            'belum_memenuhi' => (int) ($monevInstRows['belum_memenuhi'] ?? 0),
            'menyimpang'     => (int) ($monevInstRows['menyimpang'] ?? 0),
            'belum_dinilai'  => (int) ($monevInstRows['belum_dinilai'] ?? 0),
        ];

        // Tren capaian MONEV antar-periode (maks 6 periode terakhir). "Tercapai" = memenuhi + melampaui.
        $trenPeriodes = MonevPeriode::orderBy('tanggal_mulai')->get()->slice(-6)->values();
        $trenLabels = $trenTercapai = $trenRata = [];
        foreach ($trenPeriodes as $p) {
            $total = MonevPelaksanaan::where('monev_periode_id', $p->id)->count();
            $tercapai = MonevPelaksanaan::where('monev_periode_id', $p->id)->whereIn('status_capaian', ['memenuhi', 'melampaui'])->count();
            // Rata-rata persentase capaian (mentah) — dapat > 100% bila indikator melampaui target.
            $avg = MonevPelaksanaan::where('monev_periode_id', $p->id)->whereNotNull('persen_capaian')->avg('persen_capaian');
            $trenLabels[]   = $p->kode ?: $p->nama;
            $trenTercapai[] = $total > 0 ? round($tercapai / $total * 100) : 0;
            $trenRata[]     = $avg !== null ? round((float) $avg) : 0;
        }

        $temuanInstRows = AmiTemuan::selectRaw('kategori, COUNT(*) c')->groupBy('kategori')->pluck('c', 'kategori')->all();
        $temuanInstChart = [
            'kts_major' => (int) ($temuanInstRows['kts_major'] ?? 0),
            'kts_minor' => (int) ($temuanInstRows['kts_minor'] ?? 0),
            'observasi' => (int) ($temuanInstRows['observasi'] ?? 0),
            'aoc'       => (int) ($temuanInstRows['aoc'] ?? 0),
            'ofi'       => (int) ($temuanInstRows['ofi'] ?? 0),
        ];

        // ── Status siklus PPEPP dari data NYATA (bukan hardcode) ──
        // Tiap tahap "selesai/berjalan" bila ada aktivitas di modul terkait.
        $ppeppStatus = [
            'penetapan'    => StandarMutu::exists(),                                   // standar mutu ditetapkan
            'pelaksanaan'  => $totalSasaranMutu > 0,                                   // sasaran mutu & IKU dijalankan
            'evaluasi'     => AmiTemuan::exists()                                       // AMI berjalan
                              || MonevPelaksanaan::where('status_capaian', '!=', 'belum_dinilai')->exists(), // atau Monev sudah dinilai
            'pengendalian' => \App\Models\Rtm::exists(),                                // RTM diselenggarakan
            'peningkatan'  => \App\Models\CiAktivitas::exists()
                              || \App\Models\Benchmarking::exists()
                              || \App\Models\StandarRevisiRequest::exists(),            // CI / benchmarking / revisi standar
        ];

        return view('livewire.dashboard', compact(
            'tahunAkademik', 'activePeriode', 'dokumenCount', 'ripAktif', 'faseAktif',
            'renstraAktif', 'renopAktif', 'roadmapStats', 'totalRoadmap',
            'totalSasaranMutu', 'overdueCount', 'stats', 'unitBelumRenopCount', 'renopBelumStandarCount',
            'monevPeriodeAktif', 'monevInstChart', 'temuanInstChart',
            'trenLabels', 'trenTercapai', 'trenRata', 'ppeppStatus',
        ));
    }

    /** Dashboard auditor — tugas audit (jadwal, checklist, temuan, deadline). */
    private function dashboardAuditor($u): \Illuminate\View\View
    {
        $auditorId = $u->auditor()->value('id');
        $periodeAktif = AmiPeriode::where('status', 'aktif')->orderByDesc('tanggal_mulai')->first();

        // Jadwal audit yang ditugaskan kepada saya (sebagai ketua/anggota) di periode aktif.
        $jadwals = AmiJadwal::with(['auditiUnit', 'periode', 'leadAuditor.user'])
            ->when($periodeAktif, fn ($q) => $q->where('ami_periode_id', $periodeAktif->id))
            ->whereHas('auditors', fn ($q) => $q->where('auditors.id', $auditorId))
            ->orderByDesc('tanggal_pelaksanaan')->get();

        $jadwalIds = $jadwals->pluck('id');

        $checklistBelum = AmiChecklist::whereIn('ami_jadwal_id', $jadwalIds)
            ->where('status_pemenuhan', 'belum_dinilai')->count();
        $checklistTotal = AmiChecklist::whereIn('ami_jadwal_id', $jadwalIds)->count();

        // Progress checklist per jadwal (untuk ring & banner "lanjutkan").
        $checkByJadwal = AmiChecklist::whereIn('ami_jadwal_id', $jadwalIds)
            ->selectRaw("ami_jadwal_id, COUNT(*) total, SUM(CASE WHEN status_pemenuhan <> 'belum_dinilai' THEN 1 ELSE 0 END) dinilai")
            ->groupBy('ami_jadwal_id')->get()->keyBy('ami_jadwal_id');
        $jadwalProg = [];
        foreach ($jadwals as $j) {
            $c = $checkByJadwal->get($j->id);
            $total = (int) ($c->total ?? 0);
            $dinilai = (int) ($c->dinilai ?? 0);
            $jadwalProg[$j->id] = ['total' => $total, 'dinilai' => $dinilai, 'pct' => $total > 0 ? (int) round($dinilai / $total * 100) : 0];
        }

        // Jumlah temuan per jadwal.
        $temuanByJadwal = AmiTemuan::whereIn('ami_jadwal_id', $jadwalIds)
            ->selectRaw('ami_jadwal_id, COUNT(*) c')->groupBy('ami_jadwal_id')->pluck('c', 'ami_jadwal_id');

        // Temuan yang SAYA buat/catat.
        $temuanSaya = AmiTemuan::with(['jadwal.auditiUnit'])
            ->where('temukan_oleh', $u->id)->latest('id')->get();
        $temuanOverdue = $temuanSaya->filter(fn ($t) => $t->isOverdueClosing())->count();
        $temuanOpen = $temuanSaya->where('status_tindak_lanjut', '!=', 'closed')->count();

        // Ketua tim bila memimpin ≥1 jadwal di periode ini.
        $isKetua = $jadwals->where('lead_auditor_id', $auditorId)->isNotEmpty();

        // Banner "lanjutkan pekerjaan": jadwal pertama yang progresnya parsial (belum 100%), fallback jadwal pertama.
        $heroJadwal = $jadwals->first(fn ($j) => $jadwalProg[$j->id]['total'] > 0 && $jadwalProg[$j->id]['pct'] < 100)
            ?? $jadwals->first();

        $stats = [
            'jadwal'          => $jadwals->count(),
            'checklist_belum' => $checklistBelum,
            'temuan'          => $temuanSaya->count(),
            'temuan_overdue'  => $temuanOverdue,
        ];

        return view('livewire.dashboard-auditor', compact(
            'periodeAktif', 'jadwals', 'checklistBelum', 'checklistTotal',
            'temuanSaya', 'temuanOpen', 'temuanOverdue', 'stats',
            'jadwalProg', 'temuanByJadwal', 'isKetua', 'heroJadwal', 'auditorId',
        ));
    }

    /** Dashboard pimpinan unit/fakultas/prodi — ter-scope ke unit aktif. */
    private function dashboardUnit($u): \Illuminate\View\View
    {
        $unit = $u->activeUnit();
        // Lihat-laporan rekursif: atasan melihat capaian semua unit di bawahnya berjenjang.
        $unitIds = $u->reportableUnitIds() ?? [];

        // MONEV periode aktif — kelengkapan pengisian indikator unit (PIC efektif).
        $monevPeriode = MonevPeriode::where('status', 'aktif')->orderByDesc('tanggal_mulai')->first();
        $indikatorWajib = $unit ? StandarIndikator::forPicUnit((int) $unit->id)->count() : 0;
        $monevTerisi = ($monevPeriode && !empty($unitIds))
            ? MonevPelaksanaan::where('monev_periode_id', $monevPeriode->id)->whereIn('unit_kerja_id', $unitIds)->count()
            : 0;

        // Temuan & RTL unit.
        $temuanUnit = !empty($unitIds)
            ? AmiTemuan::with('jadwal.auditiUnit')->whereHas('jadwal', fn ($q) => $q->whereIn('auditi_unit_id', $unitIds))->get()
            : collect();
        $temuanOpen = $temuanUnit->where('status_tindak_lanjut', '!=', 'closed')->count();

        $rtlUnit = !empty($unitIds)
            ? AmiCarRtl::with('temuan.jadwal.auditiUnit')
                ->whereHas('temuan.jadwal', fn ($q) => $q->whereIn('auditi_unit_id', $unitIds))->get()
            : collect();
        $rtlOpen = $rtlUnit->where('status', '!=', 'closed')->count();
        $rtlOverdue = $rtlUnit->filter(fn ($r) => $r->isOverdue())->count();

        // Renop unit tahun berjalan — unit yg jadi PIC Sasaran Strategis (Renstra aktif) wajib punya Renop.
        $tahunAktif = TahunAkademik::aktif();
        $unitWajibRenop = $unit && \App\Models\SasaranStrategis::whereHas('renstra', fn ($q) => $q->where('status', 'aktif'))
            ->whereHas('picUnits', fn ($q) => $q->where('unit_kerjas.id', $unit->id))->exists();
        $renopUnit = ($unit && $tahunAktif)
            ? Renop::where('unit_kerja_id', $unit->id)->where('tahun_akademik_id', $tahunAktif->id)->with('sasaranMutus')->first()
            : null;
        $renopPerluBuat = $unitWajibRenop && ! $renopUnit;
        $renopButirKosong = $renopUnit ? $renopUnit->sasaranMutus->whereNull('target_nilai')->count() : 0;

        // Akreditasi prodi (bila unit = prodi).
        $prodi = $unit ? ProgramStudi::with('akreditasiAktif.instrument', 'instrument')->where('unit_kerja_id', $unit->id)->first() : null;

        // ── Data grafik ──
        // Capaian MONEV unit (periode aktif) per status.
        $monevRows = ($monevPeriode && !empty($unitIds))
            ? MonevPelaksanaan::where('monev_periode_id', $monevPeriode->id)->whereIn('unit_kerja_id', $unitIds)
                ->selectRaw('status_capaian, COUNT(*) c')->groupBy('status_capaian')->pluck('c', 'status_capaian')->all()
            : [];
        $monevChart = [
            'memenuhi'       => (int) ($monevRows['memenuhi'] ?? 0),
            'melampaui'      => (int) ($monevRows['melampaui'] ?? 0),
            'belum_memenuhi' => (int) ($monevRows['belum_memenuhi'] ?? 0),
            'menyimpang'     => (int) ($monevRows['menyimpang'] ?? 0),
            'belum_dinilai'  => (int) ($monevRows['belum_dinilai'] ?? 0),
        ];
        $monevBelumIsi = max(0, $indikatorWajib - $monevTerisi);

        // Temuan per kategori.
        $temuanKategori = ['kts_major' => 0, 'kts_minor' => 0, 'observasi' => 0, 'aoc' => 0, 'ofi' => 0];
        foreach ($temuanUnit as $t) {
            if (isset($temuanKategori[$t->kategori])) $temuanKategori[$t->kategori]++;
        }

        // Status RTL.
        $rtlSelesai = $rtlUnit->where('status', 'closed')->count();
        $rtlChart = [
            'selesai' => $rtlSelesai,
            'overdue' => $rtlOverdue,
            'proses'  => max(0, $rtlUnit->count() - $rtlSelesai - $rtlOverdue),
        ];

        $stats = [
            'indikator_wajib' => $indikatorWajib,
            'monev_terisi'    => $monevTerisi,
            'temuan_open'     => $temuanOpen,
            'rtl_overdue'     => $rtlOverdue,
        ];

        return view('livewire.dashboard-unit', compact(
            'unit', 'monevPeriode', 'indikatorWajib', 'monevTerisi',
            'temuanUnit', 'temuanOpen', 'rtlUnit', 'rtlOpen', 'rtlOverdue',
            'prodi', 'stats', 'monevChart', 'monevBelumIsi', 'temuanKategori', 'rtlChart',
            'renopUnit', 'renopPerluBuat', 'renopButirKosong', 'tahunAktif',
        ));
    }

    /** Dashboard dosen/staf — tugas pribadi (RTL yang jadi tanggung jawabnya). */
    private function dashboardPribadi($u): \Illuminate\View\View
    {
        // RTL di mana saya menjadi PIC.
        $rtlSaya = AmiCarRtl::with('temuan.jadwal.auditiUnit', 'temuan.jadwal.periode.tahunAkademik')
            ->where('pic_user_id', $u->id)->latest('id')->get();
        $rtlOpen = $rtlSaya->where('status', '!=', 'closed')->count();
        $rtlOverdue = $rtlSaya->filter(fn ($r) => $r->isOverdue())->count();

        $stats = [
            'rtl_total'   => $rtlSaya->count(),
            'rtl_open'    => $rtlOpen,
            'rtl_overdue' => $rtlOverdue,
        ];

        return view('livewire.dashboard-pribadi', compact('rtlSaya', 'rtlOpen', 'rtlOverdue', 'stats'));
    }
}
