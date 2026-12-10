<?php

namespace App\Services;

use App\Models\IndicatorAchievement;
use App\Models\Iku;
use App\Models\InstrumentCriteria;
use App\Models\InstrumentIndicator;
use App\Models\ProgramStudi;
use App\Models\SasaranMutu;
use App\Models\StandarMutu;
use App\Models\TracerAlumni;
use Illuminate\Support\Facades\DB;

/**
 * Menghitung skor capaian indikator akreditasi OTOMATIS dari data siklus PPEPP,
 * sehingga prediksi peringkat menjadi HASIL evaluasi mutu — bukan input manual.
 *
 * Sumber per metode_skor indikator:
 *   - auto_standar : rata-rata status_capaian Monev (4 kategori manual) utk Standar Mutu tertaut
 *   - auto_sasaran : capaian Sasaran Mutu yang tertaut (pivot akreditasi_mappings)
 *   - auto_iku     : capaian IKU Renstra yang tertaut (target_tahunan atau target dasar)
 *   - auto_tracer  : data Tracer Study (mis. rata-rata IPK lulusan)
 *   - auto_lkps    : data kuantitatif LKPS (menyusul — belum terstruktur)
 *   - rubrik       : TIDAK disentuh (dinilai via pilih level rubrik di UI)
 */
class AkreditasiScoreService
{
    /**
     * Hitung ulang seluruh skor otomatis untuk satu prodi + tahun akademik.
     * @return array ringkasan: dihitung, pending, dilewati(rubrik)
     */
    public function recomputeForProdi(int $prodiId, int $tahunAkademikId): array
    {
        $prodi = ProgramStudi::with('instrument')->findOrFail($prodiId);
        if (!$prodi->instrument) {
            return ['dihitung' => 0, 'pending' => 0, 'rubrik' => 0, 'pesan' => 'Prodi belum punya instrumen akreditasi.'];
        }

        $kriteriaIds = InstrumentCriteria::where('akreditasi_instrument_id', $prodi->instrument->id)->pluck('id');
        $indikators  = InstrumentIndicator::whereIn('instrument_criteria_id', $kriteriaIds)->get();

        $dihitung = 0; $pending = 0; $rubrik = 0;

        foreach ($indikators as $ind) {
            if (!$ind->isOtomatis()) { $rubrik++; continue; }

            $hasil = match ($ind->metode_skor) {
                'auto_standar' => $this->dariStandarMutu($ind, (int) $prodi->unit_kerja_id, $tahunAkademikId),
                'auto_sasaran' => $this->dariSasaranMutu($ind, $tahunAkademikId),
                'auto_iku'     => $this->dariIku($ind, $tahunAkademikId),
                'auto_tracer'  => $this->dariTracer($ind, $prodiId, $tahunAkademikId),
                'auto_lkps'    => $this->dariLkps($ind, $prodiId, $tahunAkademikId),
                default        => null,
            };

            if ($hasil === null) {
                // Tak bisa dihitung (data belum ada) → bersihkan skor otomatis basi.
                IndicatorAchievement::where('instrument_indicator_id', $ind->id)
                    ->where('program_studi_id', $prodiId)
                    ->where('tahun_akademik_id', $tahunAkademikId)
                    ->whereNull('unit_kerja_id')
                    ->where('metode', 'otomatis')
                    ->delete();
                $pending++;
                continue;
            }

            IndicatorAchievement::updateOrCreate(
                [
                    'instrument_indicator_id' => $ind->id,
                    'program_studi_id'        => $prodiId,
                    'tahun_akademik_id'       => $tahunAkademikId,
                    'unit_kerja_id'           => null,
                ],
                [
                    'nilai'         => $hasil['nilai'],
                    'skor'          => $hasil['skor'],
                    'metode'        => 'otomatis',
                    'sumber_detail' => $hasil['sumber'],
                    'dihitung_at'   => now(),
                    'created_by'    => auth()->id() ?? 1,
                ]
            );
            $dihitung++;
        }

        return [
            'dihitung' => $dihitung,
            'pending'  => $pending,
            'rubrik'   => $rubrik,
            'pesan'    => "Otomatis dihitung: {$dihitung}, menunggu data: {$pending}, via rubrik: {$rubrik}.",
        ];
    }

    /**
     * Hitung ulang skor otomatis untuk akreditasi tingkat INSTITUSI
     * (Universitas → BAN-PT IAPT). Disimpan dgn unit_kerja_id, tanpa prodi.
     */
    public function recomputeForInstitusi(int $unitKerjaId, int $instrumentId, int $tahunAkademikId): array
    {
        $kriteriaIds = InstrumentCriteria::where('akreditasi_instrument_id', $instrumentId)->pluck('id');
        $indikators  = InstrumentIndicator::whereIn('instrument_criteria_id', $kriteriaIds)->get();

        $dihitung = 0; $pending = 0; $rubrik = 0;
        foreach ($indikators as $ind) {
            if (!$ind->isOtomatis()) { $rubrik++; continue; }
            $hasil = match ($ind->metode_skor) {
                'auto_standar' => $this->dariStandarMutu($ind, $unitKerjaId, $tahunAkademikId),
                'auto_sasaran' => $this->dariSasaranMutu($ind, $tahunAkademikId),
                'auto_iku'     => $this->dariIku($ind, $tahunAkademikId),
                'auto_lkps'    => $this->dariLkpsInstitusi($ind, $tahunAkademikId),
                default        => null,
            };
            if ($hasil === null) {
                // Tak bisa dihitung → bersihkan skor otomatis basi (mis. metode/formula berubah).
                IndicatorAchievement::where('instrument_indicator_id', $ind->id)
                    ->whereNull('program_studi_id')
                    ->where('unit_kerja_id', $unitKerjaId)
                    ->where('tahun_akademik_id', $tahunAkademikId)
                    ->where('metode', 'otomatis')
                    ->delete();
                $pending++;
                continue;
            }

            IndicatorAchievement::updateOrCreate(
                [
                    'instrument_indicator_id' => $ind->id,
                    'program_studi_id'        => null,
                    'unit_kerja_id'           => $unitKerjaId,
                    'tahun_akademik_id'       => $tahunAkademikId,
                ],
                [
                    'nilai' => $hasil['nilai'], 'skor' => $hasil['skor'],
                    'metode' => 'otomatis', 'sumber_detail' => $hasil['sumber'],
                    'dihitung_at' => now(), 'created_by' => auth()->id() ?? 1,
                ]
            );
            $dihitung++;
        }

        return [
            'dihitung' => $dihitung, 'pending' => $pending, 'rubrik' => $rubrik,
            'pesan' => "Institusi — otomatis: {$dihitung}, menunggu data: {$pending}, rubrik: {$rubrik}.",
        ];
    }

    /**
     * Skor dari rata-rata status_capaian Monev (4 kategori manual, bukan angka mentah — selaras
     * desain Monev yang statusnya dipilih petugas) utk Standar Mutu yang tertaut ke indikator
     * (pivot akreditasi_mappings, mappable_type=StandarMutu). Konversi status→poin:
     * melampaui=100, memenuhi=85, belum_memenuhi=40, menyimpang=10; belum_dinilai diabaikan
     * (belum ada penilaian, bukan capaian buruk) — bukan sumber data baru, murni membaca Monev
     * yang sudah berjalan.
     */
    protected function dariStandarMutu(InstrumentIndicator $ind, int $unitKerjaId, int $tahunAkademikId): ?array
    {
        $standars = $ind->mappings()
            ->where('mappable_type', StandarMutu::class)
            ->with('mappable')
            ->get()
            ->pluck('mappable')
            ->filter();

        if ($standars->isEmpty()) return null;

        $tsTahun = \App\Models\TahunAkademik::find($tahunAkademikId)?->tahun_mulai;
        if (!$tsTahun) return null;
        $window = $this->tahunWindow($tsTahun, $ind);

        $periodeIds = \App\Models\MonevPeriode::whereIn(
            'tahun_akademik_id', \App\Models\TahunAkademik::whereIn('tahun_mulai', $window)->pluck('id')
        )->pluck('id');
        if ($periodeIds->isEmpty()) return null;

        $poinStatus = ['melampaui' => 100.0, 'memenuhi' => 85.0, 'belum_memenuhi' => 40.0, 'menyimpang' => 10.0];

        $rows = \App\Models\MonevPelaksanaan::whereIn('monev_periode_id', $periodeIds)
            ->whereIn('standar_mutu_id', $standars->pluck('id'))
            ->where('unit_kerja_id', $unitKerjaId)
            ->whereIn('status_capaian', array_keys($poinStatus))
            ->get();

        if ($rows->isEmpty()) return null; // belum dinilai Monev pada jendela ini → pending

        $poinList = $rows->map(fn ($r) => $poinStatus[$r->status_capaian])->all();
        $avgPoin  = array_sum($poinList) / count($poinList);
        $skorMaks = (float) $ind->skor_maks;
        $skor     = min($skorMaks, round($avgPoin / 100 * $skorMaks, 2));

        $sumber = 'Rata-rata status Monev ' . count($poinList) . " penilaian ({$this->windowLabel($ind)}): " . round($avgPoin, 1) . '%';

        return ['nilai' => round($avgPoin, 2), 'skor' => $skor, 'sumber' => $sumber];
    }

    /**
     * Skor dari rata-rata capaian Sasaran Mutu yang tertaut ke indikator.
     * Konversi: skor = (capaian% / 100) × skor_maks, dibatasi skor_maks.
     */
    protected function dariSasaranMutu(InstrumentIndicator $ind, int $tahunAkademikId): ?array
    {
        $sasarans = $ind->mappings()
            ->where('mappable_type', SasaranMutu::class)
            ->with('mappable')
            ->get()
            ->pluck('mappable')
            ->filter();

        if ($sasarans->isEmpty()) return null;

        $tsTahun = \App\Models\TahunAkademik::find($tahunAkademikId)?->tahun_mulai;
        if (!$tsTahun) return null;
        $window = $this->tahunWindow($tsTahun, $ind);

        // Capaian per sasaran per tahun (realisasi pada tahun akademik ybs)
        $capaians = [];
        foreach ($sasarans as $s) {
            if (!$s->target_nilai) continue;
            foreach ($window as $y) {
                $r = \App\Models\SasaranMutuRealization::where('sasaran_mutu_id', $s->id)
                    ->whereBetween('tanggal_realisasi', ["{$y}-07-01", ($y + 1) . "-06-30"])
                    ->orderByDesc('tanggal_realisasi')->first();
                if ($r) $capaians[] = ($r->nilai_aktual / $s->target_nilai) * 100;
            }
        }

        if (empty($capaians)) return null; // belum ada realisasi dalam rentang → pending

        $avgCapaian = array_sum($capaians) / count($capaians);
        $skorMaks   = (float) $ind->skor_maks;
        $skor       = min($skorMaks, round($avgCapaian / 100 * $skorMaks, 2));

        $sumber = count($window) === 1
            ? "Capaian Sasaran Mutu ({$this->windowLabel($ind)}): " . round($avgCapaian, 1) . '%'
            : 'Rata-rata capaian ' . count($capaians) . " data ({$this->windowLabel($ind)}): " . round($avgCapaian, 1) . '%';

        return ['nilai' => round($avgCapaian, 2), 'skor' => $skor, 'sumber' => $sumber];
    }

    /**
     * Skor dari rata-rata capaian IKU Renstra yang tertaut ke indikator (pivot akreditasi_mappings,
     * mappable_type=Iku). Target per-tahun (target_tahunan) jatuh ke target dasar bila kosong —
     * resolusi sama seperti Rtm\Show::ringkasanIku(). Tidak butuh parameter unit: kepemilikan IKU
     * sudah melekat pada Renstra yang dipilih admin saat mapping, bukan per-prodi/unit.
     */
    protected function dariIku(InstrumentIndicator $ind, int $tahunAkademikId): ?array
    {
        $ikus = $ind->mappings()
            ->where('mappable_type', Iku::class)
            ->with('mappable')
            ->get()
            ->pluck('mappable')
            ->filter();

        if ($ikus->isEmpty()) return null;

        $tsTahun = \App\Models\TahunAkademik::find($tahunAkademikId)?->tahun_mulai;
        if (!$tsTahun) return null;
        $window = $this->tahunWindow($tsTahun, $ind);

        $capaians = [];
        foreach ($ikus as $iku) {
            foreach ($window as $y) {
                $taId = $this->repSemesterId($y);
                if (!$taId) continue;
                $target = $iku->target_tahunan[(string) $y] ?? $iku->target;
                if (!$target) continue;
                $r = \App\Models\IkuRealization::where('iku_id', $iku->id)->where('tahun_akademik_id', $taId)->first();
                if ($r) $capaians[] = ((float) $r->nilai_aktual / (float) $target) * 100;
            }
        }

        if (empty($capaians)) return null; // belum ada realisasi IKU dalam rentang → pending

        $avgCapaian = array_sum($capaians) / count($capaians);
        $skorMaks   = (float) $ind->skor_maks;
        $skor       = min($skorMaks, round($avgCapaian / 100 * $skorMaks, 2));

        $sumber = count($window) === 1
            ? "Capaian IKU Renstra ({$this->windowLabel($ind)}): " . round($avgCapaian, 1) . '%'
            : 'Rata-rata capaian ' . count($capaians) . " data IKU ({$this->windowLabel($ind)}): " . round($avgCapaian, 1) . '%';

        return ['nilai' => round($avgCapaian, 2), 'skor' => $skor, 'sumber' => $sumber];
    }

    /**
     * Skor dari Tracer Study (IPK lulusan) — per tahun lulus dalam rentang TS.
     */
    protected function dariTracer(InstrumentIndicator $ind, int $prodiId, int $tahunAkademikId): ?array
    {
        if (stripos($ind->nama, 'IPK') === false) {
            return null; // indikator tracer lain menyusul
        }

        $tsTahun = \App\Models\TahunAkademik::find($tahunAkademikId)?->tahun_mulai;
        if (!$tsTahun) return null;
        $years = $this->tahunWindow($tsTahun, $ind);

        // Rata-rata IPK lulusan yang lulus dalam jendela tahun (rentang + offset)
        $avgIpk = TracerAlumni::where('program_studi_id', $prodiId)
            ->whereIn('tahun_lulus', $years)
            ->avg('ipk');
        if ($avgIpk === null) return null;

        $skor = min((float) $ind->skor_maks, round((float) $avgIpk, 2));
        $sumber = count($years) === 1
            ? "IPK lulusan ({$this->windowLabel($ind)}): " . round((float) $avgIpk, 2)
            : 'Rata-rata IPK lulusan ' . count($years) . " th ({$this->windowLabel($ind)}): " . round((float) $avgIpk, 2);

        return ['nilai' => round((float) $avgIpk, 2), 'skor' => $skor, 'sumber' => $sumber];
    }

    /**
     * Skor dari metrik LKPS dengan RENTANG indikator (TS, TS-1, …):
     * hitung nilai formula per tahun dalam rentang, lalu rata-rata,
     * baru dikonversi via ambang ke skor.
     * $tahunAkademikId = semester acuan (TS); tahunnya dipakai sebagai TS.
     */
    protected function dariLkps(InstrumentIndicator $ind, int $prodiId, int $tahunAkademikId): ?array
    {
        if (empty($ind->formula) || empty($ind->lkps_ambang)) {
            return null; // rumus/ambang belum didefinisikan → pending
        }

        $tsTahun = \App\Models\TahunAkademik::find($tahunAkademikId)?->tahun_mulai;
        if (!$tsTahun) return null;

        $evaluator = app(LkpsFormulaEvaluator::class);

        // Nilai formula per tahun dalam jendela (rentang + offset)
        $perTahun = [];
        foreach ($this->tahunWindow($tsTahun, $ind) as $tahun) {
            $taId = $this->repSemesterId($tahun);
            if (!$taId) continue;

            $metrics = \App\Models\LkpsMetricValue::query()
                ->where('program_studi_id', $prodiId)
                ->where('tahun_akademik_id', $taId)
                ->with('metric')
                ->get()
                ->mapWithKeys(fn ($v) => [$v->metric->kode => (float) $v->nilai])
                ->all();
            if (empty($metrics)) continue;

            $v = $evaluator->evaluate($ind->formula, $metrics);
            if ($v !== null) $perTahun[$tahun] = $v;
        }

        if (empty($perTahun)) return null; // belum ada data → pending

        $avg  = array_sum($perTahun) / count($perTahun);
        $skor = min((float) $ind->skor_maks, $evaluator->ambangKeSkor($avg, $ind->lkps_ambang));

        $sumber = count($perTahun) === 1
            ? "LKPS ({$this->windowLabel($ind)}): {$ind->formula} = " . round($avg, 2)
            : 'Rata-rata ' . count($perTahun) . " th ({$this->windowLabel($ind)}): " . round($avg, 2) . " — {$ind->formula}";

        return ['nilai' => round($avg, 2), 'skor' => $skor, 'sumber' => $sumber];
    }

    /**
     * id tahun_akademik semester REPRESENTATIF untuk satu tahun mulai.
     * Konvensi LKPS: nilai TS diambil dari semester GENAP (akhir tahun akademik);
     * fallback ke ganjil bila genap belum ada.
     */
    protected function repSemesterId(int $tahunMulai): ?int
    {
        $tahuns = \App\Models\TahunAkademik::where('tahun_mulai', $tahunMulai)->get();
        $rep = $tahuns->firstWhere(fn ($t) => strtolower($t->semester ?? '') === 'genap')
            ?? $tahuns->firstWhere(fn ($t) => strtolower($t->semester ?? '') === 'ganjil')
            ?? $tahuns->first();
        return $rep?->id;
    }

    /**
     * Daftar tahun (mulai) jendela data indikator: rentang_tahun + offset_tahun.
     * Jendela = [TS-offset-(rentang-1) … TS-offset]. offset 0 → berakhir di TS.
     * @return array<int,int>
     */
    protected function tahunWindow(int $tsTahun, InstrumentIndicator $ind): array
    {
        $rentang = max(1, (int) ($ind->rentang_tahun ?? 3));
        $offset  = max(0, (int) ($ind->offset_tahun ?? 0));
        $akhir   = $tsTahun - $offset;
        return range($akhir - ($rentang - 1), $akhir);
    }

    /** Label jendela, mis. "TS-2…TS" atau "TS-4…TS-2" (offset). */
    protected function windowLabel(InstrumentIndicator $ind): string
    {
        $rentang = max(1, (int) ($ind->rentang_tahun ?? 3));
        $offset  = max(0, (int) ($ind->offset_tahun ?? 0));
        $hi = $offset === 0 ? 'TS' : "TS-{$offset}";
        $loN = $offset + $rentang - 1;
        $lo = $loN === 0 ? 'TS' : "TS-{$loN}";
        return $rentang === 1 ? $hi : "{$lo}…{$hi}";
    }

    /**
     * Skor LKPS tingkat INSTITUSI:
     *  - Indikator "Hasil Akreditasi Prodi" → dari rata-rata capaian prediksi prodi.
     *  - Lainnya → agregasi (jumlah) metrik LKPS seluruh prodi, evaluasi formula, ambang.
     */
    protected function dariLkpsInstitusi(InstrumentIndicator $ind, int $tahunAkademikId): ?array
    {
        if (stripos($ind->nama, 'Akreditasi') !== false) {
            return $this->dariHasilAkreditasiProdi($ind);
        }

        if (empty($ind->formula) || empty($ind->lkps_ambang)) return null;

        $tsTahun = \App\Models\TahunAkademik::find($tahunAkademikId)?->tahun_mulai;
        if (!$tsTahun) return null;

        $evaluator = app(LkpsFormulaEvaluator::class);
        $perTahun = [];
        foreach ($this->tahunWindow($tsTahun, $ind) as $tahun) {
            $taId = $this->repSemesterId($tahun);
            if (!$taId) continue;

            // Agregasi metrik SELURUH prodi pada tahun ini (jumlah)
            $metrics = \App\Models\LkpsMetricValue::where('tahun_akademik_id', $taId)
                ->with('metric')->get()
                ->groupBy(fn ($v) => $v->metric->kode)
                ->map(fn ($g) => (float) $g->sum('nilai'))->all();
            if (empty($metrics)) continue;

            $v = $evaluator->evaluate($ind->formula, $metrics);
            if ($v !== null) $perTahun[$tahun] = $v;
        }

        if (empty($perTahun)) return null;

        $avg  = array_sum($perTahun) / count($perTahun);
        $skor = min((float) $ind->skor_maks, $evaluator->ambangKeSkor($avg, $ind->lkps_ambang));

        return [
            'nilai'  => round($avg, 2),
            'skor'   => $skor,
            'sumber' => 'Agregat institusi ' . count($perTahun) . " th ({$this->windowLabel($ind)}): " . round($avg, 2) . " — {$ind->formula}",
        ];
    }

    /**
     * Hasil akreditasi prodi dari PERINGKAT SK RIIL (akreditasi_prodi_aktifs):
     * tiap peringkat dipetakan ke skor 0–4, lalu dirata-rata se-PT.
     * Unggul/A=4 · Baik Sekali/B=3 · Baik/C/Terakreditasi=2 · Tidak Terakreditasi=0.
     */
    protected function dariHasilAkreditasiProdi(InstrumentIndicator $ind): ?array
    {
        $records = \App\Models\AkreditasiProdiAktif::whereNotNull('program_studi_id')
            ->where('status', 'aktif')
            ->get()->groupBy('program_studi_id')
            ->map(fn ($g) => $g->sortByDesc('tanggal_sk')->first());

        if ($records->isEmpty()) return null; // belum ada SK diinput → pending

        $skorPeringkat = function ($peringkat): float {
            $p = strtolower(trim((string) $peringkat));
            return match (true) {
                str_contains($p, 'tidak')                          => 0.0,
                str_contains($p, 'unggul') || $p === 'a'           => 4.0,
                str_contains($p, 'baik sekali') || $p === 'b'      => 3.0,
                str_contains($p, 'baik') || $p === 'c'
                    || str_contains($p, 'terakreditasi')           => 2.0,
                default                                            => 0.0,
            };
        };

        $avg  = (float) $records->map(fn ($r) => $skorPeringkat($r->peringkat))->avg();
        $skor = min((float) $ind->skor_maks, round($avg, 2));

        $dist = $records->groupBy(fn ($r) => (string) $r->peringkat)->map->count();
        $ket  = collect($dist)->map(fn ($n, $p) => "{$n} {$p}")->implode(', ');

        return [
            'nilai'  => round($avg, 2),
            'skor'   => $skor,
            'sumber' => 'Peringkat SK ' . $records->count() . " prodi ({$ket})",
        ];
    }

    /**
     * Syarat Kualifikasi & Luaran Dosen (Tabel 8, Panduan Penilaian Akreditasi Unggul LAMEMBA,
     * Lampiran 9 Peraturan LAMEMBA No. 2/2025) — gerbang TERPISAH dari 58 poin Pelampauan SN-Dikti,
     * wajib dipenuhi juga untuk klaim status Terakreditasi Unggul. Baru didukung utk jenjang
     * Sarjana (S1), satu-satunya baris Tabel 8 yang terverifikasi dari dokumen resmi dan relevan
     * dgn prodi yang ada. Return null bila data LKPS belum lengkap / jenjang belum didukung —
     * artinya "belum bisa diverifikasi otomatis", BUKAN "gagal".
     *
     * Rasio DT:mahasiswa & kualifikasi (Doktor/Lektor) diambil snapshot tahun TS (status saat ini).
     * Publikasi dijumlah 3 tahun (TS-2..TS) dibagi DT saat ini sbg PROKSI "% DT yang punya publikasi"
     * (yang tercatat di LkpsMetricValue adalah cacah judul, bukan headcount dosen unik — proksi yang
     * sama dipakai metodologi auto_lkps instrumen lain, mis. IAPT-3.3).
     */
    public function cekKualifikasiDosenLamemba(int $prodiId, int $tahunAkademikId): ?array
    {
        $prodi = ProgramStudi::find($prodiId);
        if (! $prodi || strtoupper((string) $prodi->jenjang) !== 'S1') return null;

        $tsTahun = \App\Models\TahunAkademik::find($tahunAkademikId)?->tahun_mulai;
        if (! $tsTahun) return null;

        $nilai = function (string $kode, int $tahun) use ($prodiId) {
            $taId = $this->repSemesterId($tahun);
            if (! $taId) return null;
            $metricId = \App\Models\LkpsMetric::where('kode', $kode)->value('id');
            if (! $metricId) return null;
            return \App\Models\LkpsMetricValue::where('lkps_metric_id', $metricId)
                ->where('program_studi_id', $prodiId)
                ->where('tahun_akademik_id', $taId)
                ->value('nilai');
        };

        $tsTahun = (int) $tsTahun;
        $mhs    = $nilai('JML_MHS_AKTIF', $tsTahun);
        $dt     = $nilai('JML_DOSEN_TETAP', $tsTahun);
        $s3     = $nilai('JML_DOSEN_S3', $tsTahun);
        $lektor = $nilai('JML_DOSEN_LEKTOR', $tsTahun);
        if ($mhs === null || $dt === null || $s3 === null || $lektor === null) return null;

        $pub3 = 0.0; $adaDataPub = false;
        foreach ([$tsTahun - 2, $tsTahun - 1, $tsTahun] as $y) {
            $v = $nilai('JML_PUBLIKASI', $y);
            if ($v !== null) { $pub3 += (float) $v; $adaDataPub = true; }
        }

        $dt = (float) $dt; $mhs = (float) $mhs; $s3 = (float) $s3; $lektor = (float) $lektor;
        $dtDibutuhkan = (int) ceil($mhs / 60); // rasio DT:mahasiswa 60:1 (Tabel 8 + Informasi Tambahan)
        $pctLektor = $dt > 0 ? round($lektor / $dt * 100, 1) : 0.0;
        $pctPub    = ($adaDataPub && $dt > 0) ? round($pub3 / $dt * 100, 1) : null;

        $syaratDt     = $dt >= $dtDibutuhkan;
        $syaratDoktor = $s3 >= 1;
        $syaratLektor = $pctLektor >= 40;
        $syaratPub    = $pctPub !== null && $pctPub >= 20;

        $detail = [
            'dosen_tetap'      => ['nilai' => (int) $dt, 'syarat' => "≥{$dtDibutuhkan} DT (rasio 60 mhs:1 DT, {$mhs} mhs aktif)", 'ok' => $syaratDt],
            'doktor'           => ['nilai' => (int) $s3, 'syarat' => '≥1 DT berkualifikasi Doktor', 'ok' => $syaratDoktor],
            'jenjang_akademik' => ['nilai' => "{$pctLektor}%", 'syarat' => '≥40% DT berjabatan min. Lektor', 'ok' => $syaratLektor],
            'publikasi'        => ['nilai' => $pctPub !== null ? "{$pctPub}%" : 'data belum lengkap', 'syarat' => '≥20% (proksi judul/DT, 3 th terakhir)', 'ok' => $syaratPub],
        ];

        return [
            'lulus'  => $syaratDt && $syaratDoktor && $syaratLektor && $syaratPub,
            'detail' => $detail,
        ];
    }

    /**
     * Ketersediaan BUKTI (bukan penilaian) utk Kriteria 1 LAMEMBA (Orientasi Strategis:
     * Misi/Visi/Tujuan-Sasaran/Strategi, 15 indikator) — dipakai utk status 3-tingkat di Capaian:
     * belum ada bukti / ada bukti belum diverifikasi / sudah dinilai.
     * Bukti = realisasi Sasaran Strategis (butir Renop & IKU turunannya) milik unit prodi ini ATAU
     * unit leluhurnya (Fakultas/Universitas — Sasaran Strategis lazimnya di-PIC di jenjang itu,
     * bukan per-prodi). Hanya mengecek ADA/TIDAKNYA data realisasi; judgment "sesuai dgn pemangku
     * kepentingan/nilai-nilai" pada tiap poin tetap manual oleh asesor.
     */
    public function cekBuktiOrientasiStrategisLamemba(int $prodiId, int $tahunAkademikId): array
    {
        $kosong = ['ada_bukti' => false, 'jumlah_sasaran' => 0, 'jumlah_realisasi_renop' => 0, 'jumlah_realisasi_iku' => 0];

        $prodi = ProgramStudi::find($prodiId);
        if (! $prodi || ! $prodi->unit_kerja_id) return $kosong;

        $unitIds = [];
        $u = \App\Models\UnitKerja::find($prodi->unit_kerja_id);
        while ($u) {
            $unitIds[] = $u->id;
            $u = $u->parent_id ? \App\Models\UnitKerja::find($u->parent_id) : null;
        }

        $sasaranIds = \App\Models\SasaranStrategis::whereIn('pic_unit_id', $unitIds)->pluck('id');
        if ($sasaranIds->isEmpty()) return $kosong;

        $butirIds = SasaranMutu::whereIn('sasaran_strategis_id', $sasaranIds)->pluck('id');
        $ikuIds   = Iku::whereIn('sasaran_strategis_id', $sasaranIds)->pluck('id');

        $jmlRenop = $butirIds->isEmpty() ? 0 : \App\Models\SasaranMutuRealization::whereIn('sasaran_mutu_id', $butirIds)->count();
        $jmlIku   = $ikuIds->isEmpty() ? 0 : \App\Models\IkuRealization::whereIn('iku_id', $ikuIds)->count();

        return [
            'ada_bukti'              => ($jmlRenop + $jmlIku) > 0,
            'jumlah_sasaran'         => $sasaranIds->count(),
            'jumlah_realisasi_renop' => $jmlRenop,
            'jumlah_realisasi_iku'   => $jmlIku,
        ];
    }

    /**
     * Status bukti/evidence per indikator — sumber OTORITATIF (dokumen diunggah & diverifikasi
     * via menu Proses Akreditasi, tabel akreditasi_bukti_evidences), berlaku generik utk SEMUA
     * kriteria (evidence terikat langsung ke instrument_indicator_id, tidak terbatas Kriteria 1
     * spt cekBuktiOrientasiStrategisLamemba — itu proksi Renop/IKU, ini bukti dokumen sungguhan).
     * @return array<int,array{status:string,jumlah:int}> keyed by instrument_indicator_id.
     *   status: 'valid' | 'tidak_valid' | 'perlu_revisi' | 'belum_diverifikasi' (dari evidence
     *   paling relevan — valid diutamakan bila ada salah satu valid).
     */
    public function statusBuktiPerIndikator(int $prosesId): array
    {
        return \App\Models\AkreditasiBuktiEvidence::where('akreditasi_proses_id', $prosesId)
            ->get()
            ->groupBy('instrument_indicator_id')
            ->map(function ($rows) {
                $status = $rows->contains(fn ($r) => $r->status_verifikasi === 'valid') ? 'valid'
                    : ($rows->first()->status_verifikasi ?? 'belum_diverifikasi');
                return ['status' => $status, 'jumlah' => $rows->count()];
            })
            ->all();
    }

    /** Resolusi AkreditasiProses terkini utk satu prodi (konvensi: proses terbaru by id). */
    public function prosesTerkiniUntukProdi(int $prodiId): ?\App\Models\AkreditasiProses
    {
        return \App\Models\AkreditasiProses::where('program_studi_id', $prodiId)->latest('id')->first();
    }
}
