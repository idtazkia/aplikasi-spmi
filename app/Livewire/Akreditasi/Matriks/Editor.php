<?php

namespace App\Livewire\Akreditasi\Matriks;

use App\Models\AkreditasiInstrument;
use App\Models\AkreditasiMapping;
use App\Models\IndicatorAchievement;
use App\Models\InstrumentCriteria;
use App\Models\InstrumentIndicator;
use App\Models\Iku;
use App\Models\ProgramStudi;
use App\Models\SasaranMutu;
use App\Models\StandarMutu;
use App\Services\AkreditasiScoreService;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Editor MATRIKS PENILAIAN per instrumen LAM: admin/LPM mengatur sendiri metode, formula,
 * satuan, rentang tahun, dan AMBANG (tangga/rentang/linear) tiap indikator akreditasi —
 * menggantikan hardcode. Setelah simpan bisa langsung hitung ulang skor.
 */
#[Layout('layouts.app')]
class Editor extends Component
{
    public ?int $instrumentId = null;

    // Indikator yang sedang diedit (inline)
    public ?int $editId = null;

    // Field form
    public string $e_metode = 'auto_lkps';
    public ?string $e_satuan = '';
    public ?string $e_formula = '';
    public int $e_rentang = 1;
    public int $e_offset = 0;
    public string $e_tipe = 'tangga';           // tangga|rentang|linear
    public string $e_arah = 'naik';             // tangga/linear
    public array $e_bands = [];                 // tangga: [['skor'=>4,'batas'=>3], ...]
    public float $e_ideal_min = 0;              // rentang
    public float $e_ideal_max = 0;
    public float $e_nol_bawah = 0;
    public float $e_nol_atas = 0;
    public float $e_batas = 0;                  // linear
    public float $e_dasar_nilai = 0;
    public float $e_dasar_skor = 0;
    public int $e_skor = 4;                     // skor penuh (rentang/linear)

    // Mapping Standar Mutu (khusus metode auto_standar)
    public array $e_standar_ids = [];
    public string $e_standarSearch = '';

    // Mapping Sasaran Mutu / butir Renop (khusus metode auto_sasaran)
    public array $e_sasaran_ids = [];
    public string $e_sasaranSearch = '';

    // Mapping IKU Renstra (khusus metode auto_iku)
    public array $e_iku_ids = [];
    public string $e_ikuSearch = '';

    public string $flash = '';

    public const METODE = [
        'auto_lkps'    => 'Otomatis · LKPS (formula + ambang)',
        'auto_standar' => 'Otomatis · Standar Mutu (via Monev)',
        'auto_sasaran' => 'Otomatis · Sasaran Mutu',
        'auto_iku'     => 'Otomatis · IKU Renstra',
        'auto_tracer'  => 'Otomatis · Tracer Study',
        'rubrik'       => 'Manual · Rubrik (pilih level)',
        'kualitatif'   => 'Manual · Kualitatif biner (LAMEMBA — nilai diisi di menu Capaian)',
    ];

    /** Metode yg boleh menautkan referensi Standar Mutu: auto_standar (dipakai utk hitung skor)
     *  + kualitatif (cuma referensi/bantu auditor, TAK mempengaruhi skor — lihat
     *  LamembaStandarMappingSeeder). */
    private const METODE_PAKAI_STANDAR = ['auto_standar', 'kualitatif'];

    public function mount(): void
    {
        abort_unless(auth()->user()->can('akreditasi.view'), 403);
        $this->instrumentId = AkreditasiInstrument::orderBy('nama')->value('id');
    }

    public function updatedInstrumentId(): void
    {
        $this->cancel();
    }

    public function edit(int $id): void
    {
        $ind = InstrumentIndicator::findOrFail($id);
        $this->editId = $ind->id;
        $this->e_metode  = $ind->metode_skor ?? 'rubrik';
        $this->e_satuan  = $ind->satuan;
        $this->e_formula = $ind->formula;
        $this->e_rentang = (int) ($ind->rentang_tahun ?? 1);
        $this->e_offset  = (int) ($ind->offset_tahun ?? 0);

        $a = $ind->lkps_ambang ?? [];
        $this->e_tipe = $a['tipe'] ?? (isset($a['bands']) ? 'tangga' : 'tangga');
        $this->e_arah = $a['arah'] ?? 'naik';
        $this->e_bands = collect($a['bands'] ?? [['skor' => 4, 'batas' => 0]])
            ->map(fn ($b) => ['skor' => (int) $b['skor'], 'batas' => (float) $b['batas']])->values()->all();
        $this->e_ideal_min = (float) ($a['ideal_min'] ?? 0);
        $this->e_ideal_max = (float) ($a['ideal_max'] ?? 0);
        $this->e_nol_bawah = (float) ($a['nol_bawah'] ?? 0);
        $this->e_nol_atas  = (float) ($a['nol_atas'] ?? 0);
        $this->e_batas       = (float) ($a['batas'] ?? 0);
        $this->e_dasar_nilai = (float) ($a['dasar_nilai'] ?? 0);
        $this->e_dasar_skor  = (float) ($a['dasar_skor'] ?? 0);
        $this->e_skor = (int) ($a['skor'] ?? 4);

        $this->e_standar_ids = $ind->mappings()->where('mappable_type', StandarMutu::class)
            ->pluck('mappable_id')->map(fn ($i) => (int) $i)->all();
        $this->e_standarSearch = '';

        $this->e_sasaran_ids = $ind->mappings()->where('mappable_type', SasaranMutu::class)
            ->pluck('mappable_id')->map(fn ($i) => (int) $i)->all();
        $this->e_sasaranSearch = '';

        $this->e_iku_ids = $ind->mappings()->where('mappable_type', Iku::class)
            ->pluck('mappable_id')->map(fn ($i) => (int) $i)->all();
        $this->e_ikuSearch = '';

        $this->resetValidation();
    }

    public function cancel(): void
    {
        $this->editId = null;
        $this->resetValidation();
    }

    public function toggleIkuMapping(int $id): void
    {
        if (in_array($id, $this->e_iku_ids, true)) {
            $this->e_iku_ids = array_values(array_diff($this->e_iku_ids, [$id]));
        } else {
            $this->e_iku_ids[] = $id;
        }
    }

    public function toggleSasaranMapping(int $id): void
    {
        if (in_array($id, $this->e_sasaran_ids, true)) {
            $this->e_sasaran_ids = array_values(array_diff($this->e_sasaran_ids, [$id]));
        } else {
            $this->e_sasaran_ids[] = $id;
        }
    }

    public function toggleStandarMapping(int $id): void
    {
        if (in_array($id, $this->e_standar_ids, true)) {
            $this->e_standar_ids = array_values(array_diff($this->e_standar_ids, [$id]));
        } else {
            $this->e_standar_ids[] = $id;
        }
    }

    public function addBand(): void
    {
        $this->e_bands[] = ['skor' => 1, 'batas' => 0];
    }

    public function removeBand(int $i): void
    {
        unset($this->e_bands[$i]);
        $this->e_bands = array_values($this->e_bands);
    }

    /** Susun struktur lkps_ambang dari input sesuai tipe; null bila metode bukan auto_lkps. */
    private function bangunAmbang(): ?array
    {
        if ($this->e_metode !== 'auto_lkps') return null;

        return match ($this->e_tipe) {
            'rentang' => [
                'tipe' => 'rentang',
                'ideal_min' => $this->e_ideal_min, 'ideal_max' => $this->e_ideal_max,
                'nol_bawah' => $this->e_nol_bawah, 'nol_atas' => $this->e_nol_atas,
                'skor' => $this->e_skor,
            ],
            'linear' => [
                'tipe' => 'linear', 'arah' => $this->e_arah,
                'batas' => $this->e_batas, 'skor' => $this->e_skor,
                'dasar_nilai' => $this->e_dasar_nilai, 'dasar_skor' => $this->e_dasar_skor,
            ],
            default => [
                'tipe' => 'tangga', 'arah' => $this->e_arah,
                'bands' => collect($this->e_bands)
                    ->map(fn ($b) => ['skor' => (int) $b['skor'], 'batas' => (float) $b['batas']])
                    ->sortByDesc('skor')->values()->all(),
            ],
        };
    }

    public function save(bool $recompute = false): void
    {
        abort_unless(auth()->user()->can('akreditasi.manage'), 403);
        $ind = InstrumentIndicator::findOrFail($this->editId);

        $rules = [
            'e_metode'  => 'required|in:auto_lkps,auto_standar,auto_sasaran,auto_iku,auto_tracer,rubrik,kualitatif',
            'e_satuan'  => 'nullable|string|max:30',
            'e_rentang' => 'required|integer|min:1|max:5',
            'e_offset'  => 'required|integer|min:0|max:5',
        ];
        if ($this->e_metode === 'auto_lkps') {
            $rules['e_formula'] = 'required|string|max:255';
            if ($this->e_tipe === 'rentang') {
                $rules['e_ideal_min'] = 'required|numeric';
                $rules['e_ideal_max'] = 'required|numeric|gte:e_ideal_min';
                $rules['e_nol_atas']  = 'required|numeric';
            } elseif ($this->e_tipe === 'linear') {
                $rules['e_batas'] = 'required|numeric';
            } else {
                $rules['e_bands'] = 'required|array|min:1';
            }
        }
        $this->validate($rules, [], [
            'e_ideal_max' => 'ideal maks', 'e_ideal_min' => 'ideal min',
            'e_nol_atas' => 'nol atas', 'e_batas' => 'batas', 'e_formula' => 'formula',
        ]);

        $ind->update([
            'metode_skor'   => $this->e_metode,
            'satuan'        => $this->e_satuan ?: null,
            'formula'       => $this->e_metode === 'auto_lkps' ? ($this->e_formula ?: null) : $ind->formula,
            'rentang_tahun' => $this->e_rentang,
            'offset_tahun'  => $this->e_offset,
            'lkps_ambang'   => $this->bangunAmbang(),
        ]);

        // Sinkronkan mapping Standar Mutu (auto_standar = dipakai hitung skor; kualitatif = referensi saja).
        AkreditasiMapping::where('instrument_indicator_id', $ind->id)->where('mappable_type', StandarMutu::class)->delete();
        if (in_array($this->e_metode, self::METODE_PAKAI_STANDAR, true)) {
            foreach (array_unique($this->e_standar_ids) as $sid) {
                AkreditasiMapping::create([
                    'mappable_type'           => StandarMutu::class,
                    'mappable_id'             => $sid,
                    'instrument_indicator_id' => $ind->id,
                    'created_by'              => auth()->id(),
                ]);
            }
        }

        // Sinkronkan mapping Sasaran Mutu/butir Renop (hanya relevan utk auto_sasaran).
        AkreditasiMapping::where('instrument_indicator_id', $ind->id)->where('mappable_type', SasaranMutu::class)->delete();
        if ($this->e_metode === 'auto_sasaran') {
            foreach (array_unique($this->e_sasaran_ids) as $sid) {
                AkreditasiMapping::create([
                    'mappable_type'           => SasaranMutu::class,
                    'mappable_id'             => $sid,
                    'instrument_indicator_id' => $ind->id,
                    'created_by'              => auth()->id(),
                ]);
            }
        }

        // Sinkronkan mapping IKU Renstra (hanya relevan utk auto_iku).
        AkreditasiMapping::where('instrument_indicator_id', $ind->id)->where('mappable_type', Iku::class)->delete();
        if ($this->e_metode === 'auto_iku') {
            foreach (array_unique($this->e_iku_ids) as $iid) {
                AkreditasiMapping::create([
                    'mappable_type'           => Iku::class,
                    'mappable_id'             => $iid,
                    'instrument_indicator_id' => $ind->id,
                    'created_by'              => auth()->id(),
                ]);
            }
        }

        // Bila jadi rubrik/non-lkps: buang skor otomatis basi agar keluar dari tabel Target.
        if ($this->e_metode !== 'auto_lkps') {
            IndicatorAchievement::where('instrument_indicator_id', $ind->id)->where('metode', 'otomatis')->delete();
        }

        $this->flash = 'Indikator ' . $ind->kode . ' tersimpan.';
        if ($recompute) {
            $n = $this->hitungUlang();
            $this->flash .= " Skor dihitung ulang ({$n} data).";
        }
        $this->cancel();
    }

    public function saveAndRecompute(): void
    {
        $this->save(true);
    }

    /** Hitung ulang skor otomatis untuk prodi/institusi yang memakai instrumen ini. */
    public function hitungUlang(): int
    {
        abort_unless(auth()->user()->can('akreditasi.manage'), 403);
        $svc = app(AkreditasiScoreService::class);
        $n = 0;

        // Prodi yang memakai instrumen ini
        $prodiIds = ProgramStudi::where('akreditasi_instrument_id', $this->instrumentId)->pluck('id');
        $combos = IndicatorAchievement::whereIn('program_studi_id', $prodiIds)
            ->where('metode', 'otomatis')->select('program_studi_id', 'tahun_akademik_id')->distinct()->get();
        foreach ($combos as $c) {
            try { $svc->recomputeForProdi($c->program_studi_id, $c->tahun_akademik_id); $n++; } catch (\Throwable $e) {}
        }

        // Institusi (indikator instrumen ini yang tersimpan per unit)
        $indIds = InstrumentIndicator::whereIn('instrument_criteria_id',
            InstrumentCriteria::where('akreditasi_instrument_id', $this->instrumentId)->pluck('id'))->pluck('id');
        $iCombos = IndicatorAchievement::whereNull('program_studi_id')->whereNotNull('unit_kerja_id')
            ->whereIn('instrument_indicator_id', $indIds)->where('metode', 'otomatis')
            ->select('unit_kerja_id', 'tahun_akademik_id')->distinct()->get();
        foreach ($iCombos as $c) {
            try { $svc->recomputeForInstitusi($c->unit_kerja_id, $this->instrumentId, $c->tahun_akademik_id); $n++; } catch (\Throwable $e) {}
        }

        if (! $this->flash) $this->flash = "Skor dihitung ulang ({$n} data).";
        return $n;
    }

    public function render(): \Illuminate\View\View
    {
        $instruments = AkreditasiInstrument::orderBy('nama')->get(['id', 'nama']);
        $criterias = $this->instrumentId
            ? InstrumentCriteria::where('akreditasi_instrument_id', $this->instrumentId)
                ->with(['indicators' => fn ($q) => $q->where('is_arsip', false)->orderBy('urutan')
                    ->withCount([
                        'mappings as standar_mapping_count' => fn ($q2) => $q2->where('mappable_type', StandarMutu::class),
                        'mappings as sasaran_mapping_count' => fn ($q2) => $q2->where('mappable_type', SasaranMutu::class),
                        'mappings as iku_mapping_count'     => fn ($q2) => $q2->where('mappable_type', Iku::class),
                    ])])
                ->orderBy('urutan')->get()
            : collect();

        // Daftar Standar Mutu utk picker mapping (hanya dibangun saat sedang edit indikator auto_standar).
        $standarOptions = collect();
        if ($this->editId && in_array($this->e_metode, self::METODE_PAKAI_STANDAR, true)) {
            $standarOptions = StandarMutu::orderBy('kode')->get();
            if (trim($this->e_standarSearch) !== '') {
                $q = mb_strtolower(trim($this->e_standarSearch));
                $standarOptions = $standarOptions->filter(fn ($s) =>
                    str_contains(mb_strtolower($s->kode ?? ''), $q) || str_contains(mb_strtolower($s->nama ?? ''), $q)
                )->values();
            }
        }

        // Daftar Sasaran Mutu (butir Renop) utk picker mapping (auto_sasaran).
        $sasaranOptions = collect();
        $sasaranStandarMap = collect();
        if ($this->editId && $this->e_metode === 'auto_sasaran') {
            $sasaranOptions = SasaranMutu::whereNotNull('sasaran_strategis_id')
                ->with(['renop.unitKerja'])->orderBy('id')->get();
            if (trim($this->e_sasaranSearch) !== '') {
                $q = mb_strtolower(trim($this->e_sasaranSearch));
                $sasaranOptions = $sasaranOptions->filter(fn ($s) =>
                    str_contains(mb_strtolower($s->judul ?? ''), $q)
                    || str_contains(mb_strtolower($s->renop?->unitKerja?->nama_unit ?? ''), $q)
                    || str_contains(mb_strtolower($s->renop?->nama ?? ''), $q)
                )->values();
            }

            // Standar Mutu terkait tiap butir (standar_mutu_id + related_standar_mutu_ids) — bantu admin
            // cross-check konsistensi dgn mapping auto_standar/kualitatif saat memilih butir Renop.
            $standarIdsUtk = $sasaranOptions->flatMap(fn ($s) => array_merge(
                $s->standar_mutu_id ? [$s->standar_mutu_id] : [],
                $s->related_standar_mutu_ids ?? []
            ))->unique()->values();
            $sasaranStandarMap = StandarMutu::whereIn('id', $standarIdsUtk)->get()->keyBy('id');
        }

        // Daftar IKU Renstra utk picker mapping (auto_iku).
        $ikuOptions = collect();
        if ($this->editId && $this->e_metode === 'auto_iku') {
            $ikuOptions = Iku::with(['sasaranStrategis.renstra'])->orderBy('nama')->get();
            if (trim($this->e_ikuSearch) !== '') {
                $q = mb_strtolower(trim($this->e_ikuSearch));
                $ikuOptions = $ikuOptions->filter(fn ($i) =>
                    str_contains(mb_strtolower($i->nama ?? ''), $q)
                    || str_contains(mb_strtolower($i->sasaranStrategis?->renstra?->nama ?? ''), $q)
                )->values();
            }
        }

        return view('livewire.akreditasi.matriks.editor', compact('instruments', 'criterias', 'standarOptions', 'sasaranOptions', 'sasaranStandarMap', 'ikuOptions'));
    }
}
