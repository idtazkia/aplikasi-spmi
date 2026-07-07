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

        $totalSkor = 0; $skorPerKriteria = [];
        foreach ($instrument->criterias as $criteria) {
            $kriteriaSkor = 0;
            $kriteriaMaks = ($criteria->bobot / 100) * (float) $instrument->skor_maksimal;
            foreach ($criteria->indicators as $ind) {
                $skor = (float) ($achievements->get($ind->id)?->skor ?? 0);
                $kriteriaSkor += ($skor / (float) $ind->skor_maks)
                    * ($ind->bobot / 100) * ($criteria->bobot / 100) * (float) $instrument->skor_maksimal;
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

            $totalIndicators = $instrument->criterias->sum(fn ($c) => $c->indicators->count());
            $filledCount     = $achievements->whereNotNull('skor')->count();

            foreach ($instrument->criterias->sortBy('urutan') as $criteria) {
                $rows = [];
                foreach ($criteria->indicators as $ind) {
                    $a = $achievements->get($ind->id);
                    $rows[] = [
                        'kode'    => $ind->kode,
                        'nama'    => $ind->nama,
                        'skor'    => $a?->skor,
                        'maks'    => (float) $ind->skor_maks,
                        'metode'  => $ind->metodeLabel(),
                        'is_auto' => $ind->isOtomatis(),
                        'sumber'  => $a?->sumber_detail,
                        'rentang' => (int) ($ind->rentang_tahun ?? 3),
                    ];
                }
                $kriteriaDetail[$criteria->kode] = $rows;
            }
        }

        return view('livewire.akreditasi.prediksi', compact(
            'prodis', 'tahunOpsi', 'univNama', 'instrument', 'siap', 'result', 'history',
            'filledCount', 'totalIndicators', 'kriteriaDetail'
        ));
    }
}
