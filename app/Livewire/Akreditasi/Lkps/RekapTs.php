<?php

namespace App\Livewire\Akreditasi\Lkps;

use App\Models\AkreditasiProses;
use App\Models\InstrumentIndicator;
use App\Models\LkpsMetric;
use App\Models\ProgramStudi;
use App\Models\TahunAkademik;
use App\Services\LkpsTsService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class RekapTs extends Component
{
    public ?int $prodiId = null;
    public ?int $tsTahun = null;
    public int $rentang = 3;

    public function mount(): void
    {
        $svc = app(LkpsTsService::class);
        $tahun = $svc->tahunTersedia();
        $aktif = (int) (TahunAkademik::aktif()?->tahun_mulai ?? 0);
        $this->tsTahun = ($aktif && in_array($aktif, $tahun, true)) ? $aktif : ($tahun[0] ?? (int) date('Y'));
    }

    public function updatedProdiId(): void
    {
        // Bila prodi punya proses akreditasi dengan TS, ikuti TS itu
        $proses = AkreditasiProses::where('program_studi_id', $this->prodiId)
            ->whereNotNull('ts_tahun')->latest('id')->first();
        if ($proses?->ts_tahun) {
            $this->tsTahun = (int) $proses->ts_tahun;
        }
    }

    /**
     * Ambang resmi (auto_lkps) instrumen aktif prodi, HANYA utk indikator dgn formula
     * metrik tunggal (mis. "JML_PUBLIKASI", bukan rasio "JML_PENDAFTAR / JML_DITERIMA")
     * — rasio butuh gabungan >1 metrik, tak bisa ditaruh di satu baris metrik.
     * @return array<string,array> [kode_metrik => lkps_ambang]
     */
    private function ambangMetrikTunggal(): array
    {
        $instrumen = $this->prodiId ? ProgramStudi::find($this->prodiId)?->instrument : null;
        if (! $instrumen) return [];

        $out = [];
        InstrumentIndicator::where('metode_skor', 'auto_lkps')->where('is_arsip', false)
            ->whereHas('criteria', fn ($q) => $q->where('akreditasi_instrument_id', $instrumen->id))
            ->get()
            ->each(function ($ind) use (&$out) {
                $formula = trim((string) $ind->formula);
                if ($formula !== '' && ! preg_match('/[\/\*\+\-]/', $formula) && ! empty($ind->lkps_ambang)) {
                    $out[$formula] = $ind->lkps_ambang;
                }
            });
        return $out;
    }

    /** Posisikan nilai terhadap band ambang [arah, bands:[[skor,batas]]] — band skor tertinggi = target ideal. */
    private function evalAmbang(float $v, array $ambang): array
    {
        $arah  = $ambang['arah'] ?? 'naik';
        $bands = collect($ambang['bands'] ?? [])->sortByDesc('skor')->values();
        if ($bands->isEmpty()) return ['skor_tercapai' => null, 'skor_maks' => null, 'target_label' => '—', 'tercapai' => false];

        $terbaik  = $bands->first();
        $tercapai = $bands->first(fn ($b) => $arah === 'naik' ? $v >= $b['batas'] : $v <= $b['batas']);

        return [
            'skor_tercapai' => $tercapai['skor'] ?? 1,
            'skor_maks'     => $terbaik['skor'],
            'target_label'  => ($arah === 'naik' ? '≥' : '≤') . rtrim(rtrim(number_format((float) $terbaik['batas'], 2, ',', '.'), '0'), ','),
            'tercapai'      => $tercapai && $tercapai['skor'] == $terbaik['skor'],
        ];
    }

    public function render(): \Illuminate\View\View
    {
        $svc = app(LkpsTsService::class);

        $prodis = ProgramStudi::where('is_active', true)->when(($ids = auth()->user()->accessibleProdiIds()) !== null, fn ($q) => $q->whereIn('id', $ids ?? []))->orderBy('nama')->get();
        $tahunOpsi = $svc->tahunTersedia();

        $kolom = $svc->tahunUntukTs((int) $this->tsTahun, $this->rentang);
        $metrik = LkpsMetric::where('is_active', true)->orderBy('kategori')->orderBy('urutan')->get()->groupBy('kategori');

        // Bangun nilai: [metric_id => [tahun => nilai]]
        $nilai = [];
        $tren  = [];   // [metric_id => 'naik'|'turun'|'stabil'|null] — TS vs TS-1, selalu bisa dihitung
        $target = [];  // [metric_id => ['skor_tercapai','skor_maks','target_label','tercapai']] — hanya bila ada ambang resmi (auto_lkps) & formula metrik tunggal
        if ($this->prodiId) {
            foreach ($metrik->flatten() as $m) {
                foreach ($kolom as $k) {
                    $nilai[$m->id][$k['tahun']] = $svc->nilaiTahun($this->prodiId, $m->id, $k['tahun']);
                }
            }

            $tahunKolom = array_column($kolom, 'tahun');
            $tsTahunTerakhir = end($tahunKolom);
            $tsTahunSebelum  = $tahunKolom[count($tahunKolom) - 2] ?? null;

            $ambangByMetrikKode = $this->ambangMetrikTunggal();

            foreach ($metrik->flatten() as $m) {
                $vLast = $nilai[$m->id][$tsTahunTerakhir] ?? null;
                $vPrev = $tsTahunSebelum !== null ? ($nilai[$m->id][$tsTahunSebelum] ?? null) : null;
                $tren[$m->id] = ($vLast !== null && $vPrev !== null)
                    ? ($vLast > $vPrev ? 'naik' : ($vLast < $vPrev ? 'turun' : 'stabil'))
                    : null;

                $ambang = $ambangByMetrikKode[$m->kode] ?? null;
                if ($ambang && $vLast !== null) {
                    $target[$m->id] = $this->evalAmbang((float) $vLast, $ambang);
                }
            }
        }

        return view('livewire.akreditasi.lkps.rekap-ts', [
            'prodis'    => $prodis,
            'tahunOpsi' => $tahunOpsi,
            'kolom'     => $kolom,
            'metrik'    => $metrik,
            'nilai'     => $nilai,
            'tren'      => $tren,
            'target'    => $target,
            'svc'       => $svc,
        ]);
    }
}
