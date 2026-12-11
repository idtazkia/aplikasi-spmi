<?php
namespace App\Livewire\Akreditasi;

use Livewire\Component;
use Livewire\Attributes\Layout;
use App\Models\ProgramStudi;
use App\Models\TahunAkademik;
use App\Models\InstrumentCriteria;
use App\Models\InstrumentIndicator;
use App\Models\IndicatorAchievement;
use App\Models\AkreditasiInstrument;
use App\Models\UnitKerja;
use App\Services\AkreditasiScoreService;

#[Layout('layouts.app')]
class Capaian extends Component
{
    public string $scope = 'prodi';   // 'prodi' | 'institusi'
    public ?int $prodiId     = null;
    public ?int $unitKerjaId = null;
    public ?int $taId        = null;
    public string $activeTab = '';
    public array $scores     = []; // [indicator_id => skor]
    public array $statuses   = []; // [indicator_id => status_capaian] — kualitatif (LAMEMBA/LAMSPAK)
    public array $meta       = []; // [indicator_id => ['metode'=>..,'sumber'=>..]]

    public function mount(): void
    {
        $this->taId        = TahunAkademik::aktif()?->id;
        $this->unitKerjaId = UnitKerja::where('tipe_unit', 'universitas')->value('id');
    }

    public function updatedScope(): void     { $this->activeTab = ''; $this->loadScores(); }
    public function updatedProdiId(): void   { $this->loadScores(); }
    public function updatedTaId(): void      { $this->loadScores(); }
    public function updatedActiveTab(): void {}

    /** Boleh isi capaian untuk lingkup terpilih? (institusi: pengelola institusi; prodi: lingkup prodinya). */
    private function bisaKelolaScope(): bool
    {
        $u = auth()->user();
        if (!$u->can('akreditasi.manage')) return false;
        return $this->scope === 'institusi'
            ? $u->canAccessAllProdi()
            : $u->canManageAkreditasiProdi($this->prodiId);
    }

    /** Instrumen aktif sesuai scope. */
    protected function instrumenAktif(): ?AkreditasiInstrument
    {
        return $this->scope === 'institusi'
            ? AkreditasiInstrument::where('level', 'institusi')->first()
            : ($this->prodiId ? ProgramStudi::find($this->prodiId)?->instrument : null);
    }

    /** Tambahkan filter scope (prodi/institusi) ke query achievement. */
    protected function achScope($query)
    {
        return $this->scope === 'institusi'
            ? $query->whereNull('program_studi_id')->where('unit_kerja_id', $this->unitKerjaId)
            : $query->where('program_studi_id', $this->prodiId)->whereNull('unit_kerja_id');
    }

    protected function targetSiap(): bool
    {
        return $this->taId && ($this->scope === 'institusi' ? (bool) $this->unitKerjaId : (bool) $this->prodiId);
    }

    private function loadScores(): void
    {
        $this->scores   = [];
        $this->statuses = [];
        $this->meta     = [];
        if (! $this->targetSiap()) return;

        $this->achScope(IndicatorAchievement::with('indicator')->where('tahun_akademik_id', $this->taId))
            ->each(function ($a) {
                $key = (string) $a->instrument_indicator_id;
                $this->scores[$key]   = (string) ($a->skor ?? '');
                $maks = (int) ($a->indicator?->skor_maks ?? 1);
                $this->statuses[$key] = $a->status_capaian
                    ?? IndicatorAchievement::statusDariSkor($a->skor !== null ? (float) $a->skor : null, $maks)
                    ?? '';
                $this->meta[$key]     = ['metode' => $a->metode, 'sumber' => $a->sumber_detail];
            });
    }

    public function setRentang(int $indicatorId, int $rentang): void
    {
        // Mengubah konfigurasi instrumen (berlaku lintas prodi) → khusus pengelola institusi.
        abort_unless(auth()->user()->can('akreditasi.manage') && auth()->user()->canAccessAllProdi(), 403);
        if (!in_array($rentang, [1, 3, 5], true)) return;
        InstrumentIndicator::where('id', $indicatorId)->update(['rentang_tahun' => $rentang]);
        session()->flash('success', 'Rentang tahun indikator diperbarui.');
    }

    public function recomputeAuto(): void
    {
        abort_unless($this->bisaKelolaScope(), 403);
        if (! $this->targetSiap()) {
            session()->flash('error', 'Lengkapi pilihan lingkup & tahun akademik terlebih dahulu.');
            return;
        }

        $svc = app(AkreditasiScoreService::class);
        $hasil = $this->scope === 'institusi'
            ? $svc->recomputeForInstitusi($this->unitKerjaId, $this->instrumenAktif()->id, $this->taId)
            : $svc->recomputeForProdi($this->prodiId, $this->taId);

        $this->loadScores();
        session()->flash('success', 'Hitung otomatis dari PPEPP selesai. ' . $hasil['pesan']);
    }

    public function saveCriteria(int $criteriaId): void
    {
        abort_unless($this->bisaKelolaScope(), 403);
        if (! $this->targetSiap()) {
            session()->flash('error', 'Lengkapi pilihan lingkup & tahun akademik terlebih dahulu.');
            return;
        }

        $criteria = InstrumentCriteria::with('indicators')->findOrFail($criteriaId);

        foreach ($criteria->indicators as $ind) {
            // Indikator arsip (lama) tidak ditampilkan → jangan disentuh agar capaian lama utuh.
            if ($ind->is_arsip) continue;
            // Indikator otomatis tidak boleh ditimpa input manual — dihitung dari PPEPP.
            if ($ind->isOtomatis()) continue;

            $key = (string) $ind->id;
            $isKualitatif = $ind->metode_skor === 'kualitatif';

            if ($isKualitatif) {
                // LAMEMBA/LAMSPAK: status 4 kategori dipilih manual, skor resmi diturunkan darinya.
                $status = $this->statuses[$key] ?? '';
                $status = $status !== '' ? $status : null;
                $skor   = $status ? IndicatorAchievement::skorDariStatus($status, (int) $ind->skor_maks) : null;
            } else {
                $status = null;
                $skor = isset($this->scores[$key]) && $this->scores[$key] !== ''
                    ? min((float) $ind->skor_maks, max(0, (float) $this->scores[$key]))
                    : null;
            }

            IndicatorAchievement::updateOrCreate(
                [
                    'instrument_indicator_id' => $ind->id,
                    'program_studi_id'        => $this->scope === 'institusi' ? null : $this->prodiId,
                    'unit_kerja_id'           => $this->scope === 'institusi' ? $this->unitKerjaId : null,
                    'tahun_akademik_id'       => $this->taId,
                ],
                [
                    'skor'           => $skor,
                    'status_capaian' => $status,
                    'metode'         => 'rubrik',
                    'created_by'     => auth()->id(),
                ]
            );
        }

        session()->flash('success', "Skor rubrik kriteria \"{$criteria->nama}\" berhasil disimpan.");
    }

    public function render(): \Illuminate\View\View
    {
        $prodis         = ProgramStudi::with('instrument')->where('is_active', true)->when(($ids = auth()->user()->accessibleProdiIds()) !== null, fn ($q) => $q->whereIn('id', $ids ?? []))->orderBy('nama')->get();
        $tahunAkademiks = TahunAkademik::orderByDesc('tahun_mulai')->get();
        $univNama       = $this->unitKerjaId ? (UnitKerja::find($this->unitKerjaId)?->nama_unit ?? 'Universitas') : 'Universitas';

        $instrument      = $this->instrumenAktif();
        $criterias       = collect();
        $filledCount     = 0;
        $totalIndicators = 0;

        if ($instrument) {
            $criterias = InstrumentCriteria::where('akreditasi_instrument_id', $instrument->id)
                ->with('indicators')->orderBy('urutan')->get()
                // Buang kriteria lama yang seluruh indikatornya diarsip (mis. sisa sebelum restrukturisasi LAM resmi).
                ->filter(fn ($c) => $c->indicators->where('is_arsip', false)->isNotEmpty())
                ->values();

            if ($this->activeTab === '' && $criterias->isNotEmpty()) {
                $this->activeTab = $criterias->first()->kode;
            }
            $totalIndicators = $criterias->sum(fn ($c) => $c->indicators->where('is_arsip', false)->count());

            if ($this->targetSiap()) {
                $filledCount = $this->achScope(
                    IndicatorAchievement::where('tahun_akademik_id', $this->taId)->whereNotNull('skor')
                )->count();
            }
        }

        $activeCriteria = $criterias->firstWhere('kode', $this->activeTab);

        // Status bukti dokumen (AkreditasiBuktiEvidence, menu Proses Akreditasi) — generik semua
        // kriteria, sumber otoritatif utk status "ada bukti/belum". Tambahan khusus C1: proksi
        // Renop/IKU (cekBuktiOrientasiStrategisLamemba) sbg info pelengkap bila evidence dok kosong.
        $buktiPerIndikator = [];
        $buktiOrientasi = null;
        if ($instrument && $instrument->kode === 'lamemba' && $this->scope === 'prodi' && $this->prodiId) {
            $svc = app(AkreditasiScoreService::class);
            $proses = $svc->prosesTerkiniUntukProdi($this->prodiId);
            if ($proses) $buktiPerIndikator = $svc->statusBuktiPerIndikator($proses->id);
            if ($this->taId && $activeCriteria?->kode === 'C1') {
                $buktiOrientasi = $svc->cekBuktiOrientasiStrategisLamemba($this->prodiId, $this->taId);
            }
        }

        return view('livewire.akreditasi.capaian', compact(
            'prodis', 'tahunAkademiks', 'univNama', 'instrument', 'criterias',
            'activeCriteria', 'filledCount', 'totalIndicators', 'buktiOrientasi', 'buktiPerIndikator'
        ));
    }
}
