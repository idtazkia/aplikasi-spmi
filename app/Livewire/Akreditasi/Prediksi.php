<?php
namespace App\Livewire\Akreditasi;

use Livewire\Component;
use Livewire\Attributes\Layout;
use App\Models\ProgramStudi;
use App\Models\TahunAkademik;
use App\Models\InstrumentCriteria;
use App\Models\IndicatorAchievement;
use App\Models\AccreditationScore;
use App\Models\AkreditasiInstrument;
use App\Models\UnitKerja;
use App\Services\AkreditasiScoreService;

#[Layout('layouts.app')]
class Prediksi extends Component
{
    public string $scope = 'prodi';   // 'prodi' | 'institusi'
    public ?int $prodiId = null;
    public ?int $unitKerjaId = null;   // unit universitas (utk scope institusi)
    public ?int $taId    = null;   // semester representatif (ganjil) dari TS — utk lookup skor
    public ?int $tsTahun = null;   // TS (tahun akademik mulai), mis. 2024 = "2024/2025"
    public bool $loading = false;
    public ?string $expandedKriteria = null;

    public function mount(): void
    {
        $this->tsTahun = (int) (TahunAkademik::aktif()?->tahun_mulai ?? TahunAkademik::max('tahun_mulai') ?? now()->year);
        $this->unitKerjaId = UnitKerja::where('tipe_unit', 'universitas')->value('id');
        $this->resolveTaId();
    }

    public function updatedScope(): void
    {
        $this->expandedKriteria = null;
    }

    /** Resolusi taId: semester GENAP dari TS (konvensi LKPS); fallback ganjil/apa pun. */
    protected function resolveTaId(): void
    {
        $tahuns = TahunAkademik::where('tahun_mulai', $this->tsTahun)->get();
        $rep = $tahuns->firstWhere(fn ($t) => strtolower($t->semester ?? '') === 'genap')
            ?? $tahuns->firstWhere(fn ($t) => strtolower($t->semester ?? '') === 'ganjil')
            ?? $tahuns->first();
        $this->taId = $rep?->id;
    }

    public function updatedTsTahun(): void
    {
        $this->resolveTaId();
    }

    public function updatedProdiId(): void
    {
        // Ikuti TS dari proses akreditasi prodi bila sudah diatur
        $proses = \App\Models\AkreditasiProses::where('program_studi_id', $this->prodiId)
            ->whereNotNull('ts_tahun')->latest('id')->first();
        if ($proses?->ts_tahun) {
            $this->tsTahun = (int) $proses->ts_tahun;
            $this->resolveTaId();
        }
    }

    public function toggleKriteria(string $kode): void
    {
        $this->expandedKriteria = $this->expandedKriteria === $kode ? null : $kode;
    }

    /**
     * Siapkan instrumen + achievements sesuai scope (prodi/institusi).
     * @return array{0:?AkreditasiInstrument,1:?\Illuminate\Support\Collection,2:?string}
     */
    protected function siapkanData(bool $recompute): array
    {
        if (! $this->taId) return [null, null, 'Pilih tahun akademik (TS) terlebih dahulu.'];
        $svc = app(AkreditasiScoreService::class);

        if ($this->scope === 'institusi') {
            if (! $this->unitKerjaId) return [null, null, 'Unit universitas tidak ditemukan.'];
            $instrument = AkreditasiInstrument::with('criterias.indicators')->where('level', 'institusi')->first();
            if (! $instrument) return [null, null, 'Instrumen institusi (BAN-PT IAPT) belum tersedia.'];
            if ($recompute) $svc->recomputeForInstitusi($this->unitKerjaId, $instrument->id, $this->taId);
            $ach = IndicatorAchievement::where('unit_kerja_id', $this->unitKerjaId)
                ->where('tahun_akademik_id', $this->taId)->get()->keyBy('instrument_indicator_id');
            return [$instrument, $ach, null];
        }

        if (! $this->prodiId) return [null, null, 'Pilih program studi terlebih dahulu.'];
        $prodi = ProgramStudi::with('instrument.criterias.indicators')->find($this->prodiId);
        $instrument = $prodi?->instrument;
        if (! $instrument) return [null, null, 'Program studi ini belum memiliki instrumen akreditasi.'];
        if ($recompute) $svc->recomputeForProdi($this->prodiId, $this->taId);
        $ach = IndicatorAchievement::where('program_studi_id', $this->prodiId)
            ->where('tahun_akademik_id', $this->taId)->get()->keyBy('instrument_indicator_id');
        return [$instrument, $ach, null];
    }

    public function hitungPrediksi(): void
    {
        // Memicu recompute (menulis capaian) → butuh hak kelola sesuai lingkup.
        $u = auth()->user();
        abort_unless(
            $u->can('akreditasi.manage') && ($this->scope === 'institusi'
                ? $u->canAccessAllProdi()
                : $u->canManageAkreditasiProdi($this->prodiId)),
            403
        );
        [$instrument, $achievements, $err] = $this->siapkanData(true);
        if ($err) { session()->flash('error', $err); return; }

        // Instrumen kualitatif LAMEMBA: cacah poin melampaui + gerbang syarat perlu.
        if ($instrument->isLamBiner()) { $this->hitungPrediksiLam($instrument, $achievements); return; }

        // Bobot dinormalkan pakai SHARE AKTUAL (bukan asumsi Σbobot=100), karena data matriks
        // yang diseed bertahap (indikator ditambah belakangan, mis. C4.LKT/C4.SRD) membuat
        // Σbobot kriteria & Σbobot indikator per kriteria acap tak persis 100. Tanpa normalisasi,
        // total skor tercapai jauh di bawah skor_maksimal → ambang kelulusan tak pernah tercapai.
        $totalSkor = 0; $skorPerKriteria = [];
        $critList     = $instrument->criterias->filter(fn ($c) => $c->indicators->where('is_arsip', false)->isNotEmpty());
        $critBobotSum = (float) $critList->sum('bobot');

        foreach ($critList as $criteria) {
            $indicators   = $criteria->indicators->where('is_arsip', false);
            $indBobotSum  = (float) $indicators->sum('bobot');
            $critShare    = $critBobotSum > 0 ? ((float) $criteria->bobot / $critBobotSum) : (1 / max(1, $critList->count()));
            $kriteriaMaks = $critShare * (float) $instrument->skor_maksimal;

            $kriteriaSkor = 0;
            foreach ($indicators as $ind) {
                $skor     = (float) ($achievements->get($ind->id)?->skor ?? 0);
                $indShare = $indBobotSum > 0 ? ((float) $ind->bobot / $indBobotSum) : (1 / max(1, $indicators->count()));
                $maks     = (float) $ind->skor_maks;
                $kriteriaSkor += ($maks > 0 ? $skor / $maks : 0) * $indShare * $critShare * (float) $instrument->skor_maksimal;
            }
            $totalSkor += $kriteriaSkor;
            $skorPerKriteria[$criteria->kode] = [
                'nama' => $criteria->nama,
                'skor' => round($kriteriaSkor, 2),
                'maks' => round($kriteriaMaks, 2),
                'pct'  => $kriteriaMaks > 0 ? round($kriteriaSkor / $kriteriaMaks * 100, 1) : 0,
            ];
        }

        $totalSkor  = round($totalSkor, 2);
        $persentase = $instrument->skor_maksimal > 0 ? round($totalSkor / (float) $instrument->skor_maksimal * 100, 2) : 0;
        $prediksiPeringkat = $instrument->getPrediksiPeringkat($totalSkor);

        $thresholds = $instrument->grade_thresholds ?? [];
        arsort($thresholds);
        $gapAnalysis = [];
        foreach ($thresholds as $label => $minSkor) {
            if ($totalSkor < $minSkor) $gapAnalysis[$label] = round($minSkor - $totalSkor, 2);
        }

        AccreditationScore::updateOrCreate(
            [
                'akreditasi_instrument_id' => $instrument->id,
                'program_studi_id'         => $this->scope === 'institusi' ? null : $this->prodiId,
                'unit_kerja_id'            => $this->scope === 'institusi' ? $this->unitKerjaId : null,
                'tahun_akademik_id'        => $this->taId,
            ],
            [
                'total_skor' => $totalSkor, 'skor_maks' => $instrument->skor_maksimal,
                'persentase' => $persentase, 'prediksi_peringkat' => $prediksiPeringkat,
                'skor_per_kriteria' => $skorPerKriteria, 'gap_analysis' => $gapAnalysis,
                'dihitung_pada' => now(),
            ]
        );

        session()->flash('success', "Prediksi berhasil dihitung. Total skor: {$totalSkor} — {$prediksiPeringkat}");
    }

    /**
     * Prediksi gaya LAM non-berbobot (cacah poin), generik utk beberapa varian resmi:
     *  - LAMEMBA: biner per poin (skor_maks=1) — skor≥1 berarti "melampaui SN-Dikti" itu sendiri.
     *  - LAMSPAK dkk: ternary per butir (skor_maks=2) — 0 Tidak Memenuhi/1 Memenuhi/2 Pelampauan SN-Dikti.
     *    "Melampaui" = skor sama dgn skor_maks butir (dinamis, bukan hardcode ≥1) agar kedua varian
     *    dihitung benar dari satu method.
     * gate_no_zero: sumber resmi berulang menyebut "tidak ada nilai kurang dari 1" — SEMUA butir aktif
     *    wajib skor≥1 agar status dasar Terakreditasi tercapai (bukan hanya syarat perlu). LAMEMBA
     *    tidak punya gerbang ini (dokumen Unggul-nya tak mengatur status dasar).
     *
     * Sumber skor LAMEMBA: evidence dokumen (akreditasi_bukti_evidences, menu Proses Akreditasi) —
     * BUKAN input manual di Capaian. Aplikasi ini murni swa-evaluasi internal (tidak ada tahap
     * "asesor menilai" di dalamnya); dropdown manual di Capaian tak lebih sah dari dokumen yang
     * memang akan diunggah ke SAPTO/LAM, jadi Prediksi mengikuti progres dokumen riil itu: status
     * evidence 'valid' → melampaui (1), selain itu (termasuk belum ada evidence) → belum (0). Varian
     * lain (LAMSPAK/LAMGAMA/BAN-PT) belum dialihkan — tetap pakai IndicatorAchievement manual.
     */
    private function hitungPrediksiLam($instrument, $achievements): void
    {
        $th   = $instrument->grade_thresholds ?? [];
        $min5 = isset($th['unggul_5thn']) ? (int) $th['unggul_5thn'] : null;
        $min2 = isset($th['unggul_2thn']) ? (int) $th['unggul_2thn'] : null;

        $pakaiEvidence = $instrument->kode === 'lamemba' && $this->scope === 'prodi' && $this->prodiId;
        $buktiPerIndikator = [];
        if ($pakaiEvidence) {
            $svc = app(AkreditasiScoreService::class);
            $proses = $svc->prosesTerkiniUntukProdi($this->prodiId);
            if ($proses) $buktiPerIndikator = $svc->statusBuktiPerIndikator($proses->id);
        }

        $totalPoin = 0; $melampaui = 0; $tidakMemenuhi = 0; $skorPerKriteria = [];
        $syaratPerluTotal = 0; $syaratPerluMelampaui = 0; $syaratPerluKurang = [];

        foreach ($instrument->criterias as $criteria) {
            $cTotal = 0; $cMelampaui = 0;
            foreach ($criteria->indicators as $ind) {
                if ($ind->is_arsip) continue;                 // abaikan indikator lama yang diarsip
                $totalPoin++; $cTotal++;
                $skor = $pakaiEvidence
                    ? (($buktiPerIndikator[$ind->id]['status'] ?? null) === 'valid' ? 1.0 : 0.0)
                    : (float) ($achievements->get($ind->id)?->skor ?? 0);
                $lulus = $skor >= (float) $ind->skor_maks;    // tier tertinggi butir ini ("melampaui")
                if ($skor < 1) $tidakMemenuhi++;              // di bawah "Memenuhi" — relevan utk gate_no_zero
                if ($lulus) { $melampaui++; $cMelampaui++; }
                if ($ind->syarat_perlu) {
                    $syaratPerluTotal++;
                    if ($lulus) $syaratPerluMelampaui++;
                    else $syaratPerluKurang[] = $ind->kode;
                }
            }
            if ($cTotal === 0) continue;                      // kriteria lama kosong (semua indikator diarsip) — jangan ditampilkan
            $skorPerKriteria[$criteria->kode] = [
                'nama' => $criteria->nama,
                'skor' => $cMelampaui, 'maks' => $cTotal,
                'pct'  => $cTotal > 0 ? round($cMelampaui / $cTotal * 100, 1) : 0,
            ];
        }

        $persentase    = $totalPoin > 0 ? round($melampaui / $totalPoin * 100, 2) : 0;
        $syaratPerluOk = $syaratPerluTotal === 0 || $syaratPerluMelampaui === $syaratPerluTotal;
        $gateOk        = ! $instrument->gate_no_zero || $tidakMemenuhi === 0;

        // Syarat Kualifikasi & Luaran Dosen (Tabel 8 LAMEMBA) — gerbang terpisah dari 58 poin,
        // dihitung otomatis dari data LKPS (SISTER) bila tersedia & jenjang didukung (S1).
        // null = belum bisa diverifikasi otomatis (BUKAN berarti gagal) → tidak memblok Unggul,
        // persis perilaku lama sebelum pengecekan ini ada. false = terverifikasi GAGAL → blok Unggul.
        $kualDosen = null;
        if ($gateOk && $this->scope === 'prodi' && $this->prodiId && $instrument->kode === 'lamemba') {
            $kualDosen = app(AkreditasiScoreService::class)->cekKualifikasiDosenLamemba($this->prodiId, $this->taId);
        }
        $kualDosenOk = $kualDosen === null ? null : $kualDosen['lulus'];

        // Penentuan status. Ambang Unggul (min5/min2) hanya dipakai bila TERSEDIA di grade_thresholds
        // (bersumber dari dokumen resmi, mis. LAMEMBA). Bila tidak ada (mis. LAMSPAK — dokumen matriks
        // yang tersedia tak memuat rumus ambang Unggul), status hanya menegaskan gerbang dasar dan
        // melaporkan cacah pelampauan sbg info, TANPA mengklaim tingkat Unggul yang tak bersumber.
        if (! $gateOk) {
            $peringkat = 'Tidak Terakreditasi';
        } elseif ($min5 !== null && $syaratPerluOk && $kualDosenOk !== false && ($melampaui >= $min5 || $persentase >= 90)) {
            $peringkat = 'Terakreditasi Unggul (5 Tahun)';
        } elseif ($min2 !== null && $syaratPerluOk && $kualDosenOk !== false && ($melampaui >= $min2 || $persentase >= 70)) {
            $peringkat = 'Terakreditasi Unggul (2 Tahun)';
        } else {
            $peringkat = 'Terakreditasi';
        }

        // Analisis gap.
        $gap = [];
        if (! $gateOk) {
            $gap['Gerbang Dasar'] = "{$tidakMemenuhi} butir masih 'Tidak Memenuhi' (skor 0) — dokumen resmi mensyaratkan tidak ada nilai kurang dari 1 pada seluruh butir.";
        }
        if ($min2 !== null && $melampaui < $min2) $gap['Unggul 2 Tahun'] = ($min2 - $melampaui) . ' poin lagi melampaui SN-Dikti';
        if ($min5 !== null && $melampaui < $min5) $gap['Unggul 5 Tahun'] = ($min5 - $melampaui) . ' poin lagi melampaui SN-Dikti';
        if (! $syaratPerluOk) {
            $kurang = $syaratPerluTotal - $syaratPerluMelampaui;
            $gap['Syarat Perlu'] = "{$kurang} dari {$syaratPerluTotal} indikator syarat perlu belum melampaui (" . implode(', ', $syaratPerluKurang) . ') — wajib untuk Unggul';
        }
        if ($kualDosen !== null) {
            $parts = array_map(fn ($v) => ($v['ok'] ? '✅' : '❌') . " {$v['syarat']} (aktual: {$v['nilai']})", $kualDosen['detail']);
            $gap['Kualifikasi Dosen'] = ($kualDosen['lulus'] ? 'MEMENUHI' : 'BELUM memenuhi') . ' syarat Tabel 8 LAMEMBA (dari data LKPS): ' . implode(' · ', $parts);
        }
        if ($min2 === null && $min5 === null && $gateOk) {
            $gap['Catatan'] = "{$melampaui}/{$totalPoin} butir Pelampauan SN-Dikti ({$persentase}%). Ambang resmi status Unggul instrumen ini belum tersedia di dokumen matriks — verifikasi ke LPM/lembaga sebelum mengklaim status Unggul.";
        } elseif ($gateOk && $kualDosen === null) {
            $gap['Catatan'] = 'Status Unggul juga mensyaratkan pemenuhan kualifikasi & luaran dosen (Tabel 8 LAMEMBA) — data LKPS prodi ini belum lengkap atau jenjangnya belum didukung utk diverifikasi otomatis, cek manual.';
        }

        AccreditationScore::updateOrCreate(
            [
                'akreditasi_instrument_id' => $instrument->id,
                'program_studi_id'         => $this->scope === 'institusi' ? null : $this->prodiId,
                'unit_kerja_id'            => $this->scope === 'institusi' ? $this->unitKerjaId : null,
                'tahun_akademik_id'        => $this->taId,
            ],
            [
                'total_skor' => $melampaui, 'skor_maks' => $totalPoin,
                'persentase' => $persentase, 'prediksi_peringkat' => $peringkat,
                'skor_per_kriteria' => $skorPerKriteria, 'gap_analysis' => $gap,
                'dihitung_pada' => now(),
            ]
        );

        session()->flash('success', "Prediksi {$instrument->kode}: {$melampaui}/{$totalPoin} butir melampaui ({$persentase}%), syarat perlu {$syaratPerluMelampaui}/{$syaratPerluTotal} — {$peringkat}");
    }

    public function render(): \Illuminate\View\View
    {
        $prodis    = ProgramStudi::with('instrument')->where('is_active', true)->when(($ids = auth()->user()->accessibleProdiIds()) !== null, fn ($q) => $q->whereIn('id', $ids ?? []))->orderBy('nama')->get();
        $tahunOpsi = TahunAkademik::select('tahun_mulai')->distinct()->orderByDesc('tahun_mulai')->pluck('tahun_mulai')->map(fn ($v) => (int) $v)->all();
        $univNama  = $this->unitKerjaId ? (UnitKerja::find($this->unitKerjaId)?->nama_unit ?? 'Universitas') : 'Universitas';

        // Instrumen + achievements sesuai scope (tanpa recompute saat render)
        [$instrument, $achievements, $err] = $this->siapkanData(false);
        $siap = $instrument && $achievements !== null;

        $result = null; $history = collect();
        $filledCount = 0; $totalIndicators = 0; $kriteriaDetail = [];
        $buktiPerIndikator = [];
        $buktiOrientasi = null;

        if ($siap) {
            $scoped = fn ($q) => $this->scope === 'institusi'
                ? $q->where('unit_kerja_id', $this->unitKerjaId)->whereNull('program_studi_id')
                : $q->where('program_studi_id', $this->prodiId);

            $result = AccreditationScore::with(['instrument', 'tahunAkademik'])
                ->where('akreditasi_instrument_id', $instrument->id)
                ->where('tahun_akademik_id', $this->taId)
                ->tap($scoped)->first();

            $history = AccreditationScore::with('tahunAkademik')
                ->where('akreditasi_instrument_id', $instrument->id)
                ->tap($scoped)->orderByDesc('dihitung_pada')->limit(5)->get();

            // Status bukti dokumen (AkreditasiBuktiEvidence, menu Proses Akreditasi) — sumber skor
            // LAMEMBA (bukan input manual Capaian lagi, lihat hitungPrediksiLam()). Tambahan khusus
            // C1: proksi Renop/IKU sbg info pelengkap bila dok kosong.
            $pakaiEvidence = $instrument->kode === 'lamemba' && $this->scope === 'prodi' && $this->prodiId;
            if ($pakaiEvidence) {
                $svc = app(AkreditasiScoreService::class);
                $proses = $svc->prosesTerkiniUntukProdi($this->prodiId);
                if ($proses) $buktiPerIndikator = $svc->statusBuktiPerIndikator($proses->id);
                $buktiOrientasi = $svc->cekBuktiOrientasiStrategisLamemba($this->prodiId, $this->taId);
            }

            // Indikator aktif (arsip disembunyikan agar tak mengotori tampilan & hitungan).
            $aktif = fn ($c) => $c->indicators->where('is_arsip', false);
            $totalIndicators = $instrument->criterias->sum(fn ($c) => $aktif($c)->count());
            $aktifIds        = $instrument->criterias->flatMap(fn ($c) => $aktif($c)->pluck('id'));
            $filledCount     = $pakaiEvidence
                ? collect($buktiPerIndikator)->only($aktifIds->all())->where('status', 'valid')->count()
                : $achievements->only($aktifIds->all())->whereNotNull('skor')->count();

            foreach ($instrument->criterias->sortBy('urutan') as $criteria) {
                if ($aktif($criteria)->isEmpty()) continue;   // kriteria lama kosong (semua indikator diarsip) — jangan ditampilkan
                $rows = [];
                foreach ($aktif($criteria)->sortBy('urutan') as $ind) {
                    $a = $achievements->get($ind->id);
                    $skorEvidence = $pakaiEvidence
                        ? (($buktiPerIndikator[$ind->id]['status'] ?? null) === 'valid' ? 1.0 : null)
                        : null;
                    $rows[] = [
                        'ind_id'  => $ind->id,
                        'kode'    => $ind->kode,
                        'nama'    => $ind->nama,
                        'dimensi' => $ind->dimensi,
                        'syarat_perlu' => (bool) $ind->syarat_perlu,
                        'skor'    => $pakaiEvidence ? $skorEvidence : $a?->skor,
                        'maks'    => (float) $ind->skor_maks,
                        'metode'  => $ind->metodeLabel(),
                        'is_auto' => $ind->isOtomatis(),
                        'sumber'  => $pakaiEvidence ? null : $a?->sumber_detail,
                        'rentang' => (int) ($ind->rentang_tahun ?? 3),
                    ];
                }
                $kriteriaDetail[$criteria->kode] = $rows;
            }
        }

        return view('livewire.akreditasi.prediksi', compact(
            'prodis', 'tahunOpsi', 'univNama', 'instrument', 'siap', 'result', 'history',
            'filledCount', 'totalIndicators', 'kriteriaDetail', 'buktiOrientasi', 'buktiPerIndikator'
        ));
    }
}
