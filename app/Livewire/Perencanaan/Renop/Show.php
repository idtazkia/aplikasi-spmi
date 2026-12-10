<?php

namespace App\Livewire\Perencanaan\Renop;

use Livewire\Component;
use Livewire\Attributes\Layout;
use App\Models\Renop;
use App\Models\SasaranMutu;
use App\Models\SasaranMutuRealization;
use App\Models\StandarIndikator;
use App\Models\StandarMutu;

#[Layout('layouts.app')]
class Show extends Component
{
    public Renop $renop;

    // Modal Program Kerja
    public bool $showPkModal   = false;
    public ?int $pkButirId     = null;
    public string $pkButirName = '';
    public array $pk_items     = [];   // [{nama, jadwal:[{tanggal,keterangan}]}]

    // Modal Target Tahunan & Indikator Standar Terkait
    public bool $showTargetModal        = false;
    public ?int $targetButirId          = null;
    public string $targetButirName      = '';
    public ?string $target_nilai        = null;
    public string $satuan               = '';
    public string $kriteria_pengukuran  = '';
    public array $related_ids           = [];
    public string $indikatorSearch      = '';

    // Modal Realisasi Sasaran Mutu
    public bool $showRealisasiModal      = false;
    public ?int $realisasiButirId        = null;
    public string $realisasiButirName    = '';
    public ?float $realisasiTargetNilai  = null;
    public string $realisasiSatuan       = '';
    public ?string $realisasi_tanggal    = null;
    public ?string $realisasi_nilai      = null;
    public string $realisasi_keterangan  = '';

    public function mount(Renop $renop): void
    {
        // Non-institusi hanya boleh membuka renop unit lingkupnya.
        $u = auth()->user();
        if (!$u->isInstitutionalManager()) {
            $units = array_map('intval', $u->accessibleUnitIds() ?? []);
            abort_unless(in_array((int) $renop->unit_kerja_id, $units, true), 403);
        }
        $this->renop = $renop;
    }

    /** Boleh kelola sasaran mutu renop ini? */
    private function bisaKelola(): bool
    {
        return auth()->user()->canManageRenopUnit($this->renop->unit_kerja_id);
    }

    /**
     * Sinkronkan butir Renop dari Sasaran Strategis Renstra (Universitas + Fakultas induk)
     * yang menunjuk unit ini sebagai PIC — satu-satunya sumber butir Renop.
     */
    public function sinkronkanButirRenstra(): void
    {
        abort_unless($this->bisaKelola(), 403);
        $dibuat = $this->renop->generateButirDariSasaranStrategis();

        session()->flash('success', $dibuat > 0
            ? "$dibuat butir baru disinkronkan dari Sasaran Strategis Renstra."
            : 'Semua sasaran strategis tanggung jawab unit ini sudah menjadi butir. Tidak ada yang baru.');
    }

    // ── Target Tahunan & Indikator Standar Terkait ──────────────────────

    public function openTargetEdit(int $butirId): void
    {
        abort_unless($this->bisaKelola(), 403);
        $sm = SasaranMutu::findOrFail($butirId);
        abort_unless((int) $sm->renop_id === (int) $this->renop->id, 403);
        $this->resetValidation();
        $this->targetButirId         = $butirId;
        $this->targetButirName       = $sm->judul;
        $this->target_nilai          = $sm->target_nilai !== null ? (string) $sm->target_nilai : '';
        $this->satuan                = $sm->satuan ?? '';
        $this->kriteria_pengukuran   = $sm->kriteria_pengukuran ?? '';
        $this->related_ids           = $sm->related_standar_indikator_ids ?? [];
        $this->indikatorSearch       = '';
        $this->showTargetModal       = true;
    }

    public function toggleRelatedIndikator(int $id): void
    {
        if (in_array($id, $this->related_ids, true)) {
            $this->related_ids = array_values(array_diff($this->related_ids, [$id]));
        } else {
            $this->related_ids[] = $id;
        }
    }

    public function saveTarget(): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->validate([
            'target_nilai'        => 'nullable|numeric',
            'satuan'              => 'nullable|string|max:100',
            'kriteria_pengukuran' => 'nullable|string|max:1000',
        ]);

        $sm = SasaranMutu::findOrFail($this->targetButirId);
        abort_unless((int) $sm->renop_id === (int) $this->renop->id, 403);
        $sm->update([
            'target_nilai'                   => $this->target_nilai !== '' ? $this->target_nilai : null,
            'satuan'                         => $this->satuan ?: null,
            'kriteria_pengukuran'             => $this->kriteria_pengukuran ?: null,
            'related_standar_indikator_ids'   => $this->related_ids ?: null,
        ]);

        session()->flash('success', 'Target tahunan butir "' . $this->targetButirName . '" disimpan.');
        $this->showTargetModal = false;
        $this->reset(['targetButirId', 'targetButirName', 'target_nilai', 'satuan', 'kriteria_pengukuran', 'related_ids', 'indikatorSearch']);
    }

    // ── Realisasi Sasaran Mutu ───────────────────────────────────────────
    // Realisasi aktual per butir (dibandingkan target_nilai) — dipakai antara lain oleh
    // AkreditasiScoreService::dariSasaranMutu() utk auto_sasaran, dan riwayat capaian butir.

    public function openRealisasi(int $butirId): void
    {
        abort_unless($this->bisaKelola(), 403);
        $sm = SasaranMutu::findOrFail($butirId);
        abort_unless((int) $sm->renop_id === (int) $this->renop->id, 403);
        $this->resetValidation();
        $this->realisasiButirId       = $butirId;
        $this->realisasiButirName     = $sm->judul;
        $this->realisasiTargetNilai   = $sm->target_nilai !== null ? (float) $sm->target_nilai : null;
        $this->realisasiSatuan        = $sm->satuan ?? '';
        $this->realisasi_tanggal      = now()->format('Y-m-d');
        $this->realisasi_nilai        = '';
        $this->realisasi_keterangan   = '';
        $this->showRealisasiModal     = true;
    }

    public function saveRealisasi(): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->validate([
            'realisasi_tanggal'    => 'required|date',
            'realisasi_nilai'      => 'required|numeric',
            'realisasi_keterangan' => 'nullable|string|max:500',
        ]);

        $sm = SasaranMutu::findOrFail($this->realisasiButirId);
        abort_unless((int) $sm->renop_id === (int) $this->renop->id, 403);

        SasaranMutuRealization::create([
            'sasaran_mutu_id'   => $sm->id,
            'tanggal_realisasi' => $this->realisasi_tanggal,
            'nilai_aktual'      => $this->realisasi_nilai,
            'keterangan'        => $this->realisasi_keterangan ?: null,
            'created_by'        => auth()->id(),
        ]);

        session()->flash('success', 'Realisasi butir "' . $this->realisasiButirName . '" dicatat.');
        $this->realisasi_tanggal    = now()->format('Y-m-d');
        $this->realisasi_nilai      = '';
        $this->realisasi_keterangan = '';
    }

    public function deleteRealisasi(int $id): void
    {
        abort_unless($this->bisaKelola(), 403);
        $r = SasaranMutuRealization::findOrFail($id);
        abort_unless((int) $r->sasaranMutu->renop_id === (int) $this->renop->id, 403);
        $r->delete();
        session()->flash('success', 'Realisasi dihapus.');
    }

    // ── Program Kerja ──────────────────────────────────────────────────

    private function normalPk($items): array
    {
        $out = [];
        foreach ((array) $items as $it) {
            if (! is_array($it)) continue;
            $jadwal = [];
            foreach ((array) ($it['jadwal'] ?? []) as $j) {
                if (is_array($j)) {
                    $jadwal[] = ['tanggal' => (string) ($j['tanggal'] ?? ''), 'keterangan' => (string) ($j['keterangan'] ?? '')];
                } elseif ($j) {
                    $jadwal[] = ['tanggal' => (string) $j, 'keterangan' => ''];
                }
            }
            $out[] = [
                'nama'    => (string) ($it['nama'] ?? ''),
                'selesai' => (bool) ($it['selesai'] ?? false),
                'jadwal'  => $jadwal ?: [['tanggal' => '', 'keterangan' => '']],
            ];
        }
        return $out;
    }

    public function openProgramKerja(int $butirId): void
    {
        abort_unless($this->bisaKelola(), 403);
        $sm = SasaranMutu::findOrFail($butirId);
        abort_unless((int) $sm->renop_id === (int) $this->renop->id, 403);
        $this->resetValidation();
        $this->pkButirId   = $butirId;
        $this->pkButirName = $sm->judul;
        $pk = $this->normalPk($sm->program_kerja ?? []);
        $this->pk_items = $pk ?: [['nama' => '', 'selesai' => false, 'jadwal' => [['tanggal' => '', 'keterangan' => '']]]];
        $this->showPkModal = true;
    }

    public function addKegiatan(): void { $this->pk_items[] = ['nama' => '', 'selesai' => false, 'jadwal' => [['tanggal' => '', 'keterangan' => '']]]; }
    public function toggleKegiatanSelesai(int $i): void { $this->pk_items[$i]['selesai'] = ! ($this->pk_items[$i]['selesai'] ?? false); }
    public function removeKegiatan(int $i): void { unset($this->pk_items[$i]); $this->pk_items = array_values($this->pk_items); }
    public function addJadwal(int $i): void { $this->pk_items[$i]['jadwal'][] = ['tanggal' => '', 'keterangan' => '']; }
    public function removeJadwal(int $i, int $j): void
    {
        unset($this->pk_items[$i]['jadwal'][$j]);
        $this->pk_items[$i]['jadwal'] = array_values($this->pk_items[$i]['jadwal']);
    }

    public function saveProgramKerja(): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->validate([
            'pk_items.*.nama'                => 'nullable|string|max:255',
            'pk_items.*.jadwal.*.tanggal'    => 'nullable|date',
            'pk_items.*.jadwal.*.keterangan' => 'nullable|string|max:255',
        ]);

        $clean = [];
        foreach ($this->pk_items as $it) {
            $nama = trim((string) ($it['nama'] ?? ''));
            if ($nama === '') continue;
            $jadwal = [];
            foreach ((array) ($it['jadwal'] ?? []) as $j) {
                $tgl = trim((string) ($j['tanggal'] ?? ''));
                if ($tgl === '') continue;
                $ket = trim((string) ($j['keterangan'] ?? ''));
                $jadwal[] = ['tanggal' => $tgl, 'keterangan' => $ket !== '' ? $ket : null];
            }
            $clean[] = ['nama' => $nama, 'selesai' => (bool) ($it['selesai'] ?? false), 'jadwal' => $jadwal];
        }

        $sm = SasaranMutu::findOrFail($this->pkButirId);
        abort_unless((int) $sm->renop_id === (int) $this->renop->id, 403);
        $sm->update(['program_kerja' => $clean ?: null]);

        session()->flash('success', 'Program kerja butir "' . $this->pkButirName . '" disimpan.');
        $this->showPkModal = false;
        $this->reset(['pkButirId', 'pkButirName', 'pk_items']);
    }

    public function render(): \Illuminate\View\View
    {
        $unit = $this->renop->unit_kerja_id;

        // Butir dari IKU Renstra (Universitas + Fakultas induk) — satu-satunya sumber. Granularitas
        // per-IKU (bukan per-Sasaran) krn satu Sasaran bisa punya >1 IKU dgn target/satuan beda.
        $assignedSasaranIds = \App\Models\SasaranStrategis::whereIn(
                'renstra_id', $this->renop->renstraRelevan()->pluck('id')
            )
            ->whereHas('picUnits', fn ($q) => $q->where('unit_kerjas.id', $unit))
            ->pluck('id')->map(fn ($i) => (int) $i)->all();

        $assignedIkuIds = \App\Models\Iku::whereIn('sasaran_strategis_id', $assignedSasaranIds)
            ->pluck('id')->map(fn ($i) => (int) $i)->all();

        $butir = $this->renop->sasaranMutus()
            ->whereNotNull('iku_id')
            ->with(['sasaranStrategis.renstra', 'iku'])
            ->get()
            ->sortBy(fn ($b) => sprintf('%s-%03d', $b->sasaranStrategis?->renstra?->nama ?? 'zzz', $b->sasaranStrategis?->urutan ?? 0))
            ->values();

        $grouped = $butir->groupBy(fn ($b) => $b->sasaranStrategis?->renstra?->nama ?? '— Tanpa Renstra —');

        $butirIkuIds = $butir->pluck('iku_id')->map(fn ($i) => (int) $i)->all();
        $belumSinkron = count(array_diff($assignedIkuIds, $butirIkuIds));

        // Peta id→indikator utk chip "indikator terkait" (hindari query per-butir di view).
        // whereHas('standarMutu') menyaring indikator yatim piatu (induk sudah diarsipkan/soft-deleted).
        $allRelatedIds = $butir->flatMap(fn ($b) => $b->related_standar_indikator_ids ?? [])->unique()->values();
        $indikatorMap = StandarIndikator::whereIn('id', $allRelatedIds)->whereHas('standarMutu')->with('standarMutu')->get()->keyBy('id');

        // Peta id→Standar Mutu utk chip "Standar Mutu terkait" (butir Renop, referensi — lihat
        // RenopStandarMutuMappingSeeder), sama pola dgn $indikatorMap di atas.
        $allRelatedStandarIds = $butir->flatMap(fn ($b) => $b->related_standar_mutu_ids ?? [])->unique()->values();
        $standarMutuMap = StandarMutu::whereIn('id', $allRelatedStandarIds)->get()->keyBy('id');

        // Daftar indikator utk picker modal target (hanya dibangun saat modal terbuka).
        // Universitas/Fakultas boleh pilih semua indikator (mengawasi lintas Standar).
        // Prodi & unit lain hanya boleh pilih indikator yang PIC Pelaksanaan-nya unit itu sendiri.
        $indikatorOptions = collect();
        $indikatorScopedPic = false;
        if ($this->showTargetModal) {
            $tipeUnit = $this->renop->unitKerja?->tipe_unit;
            $query = StandarIndikator::whereHas('standarMutu')->with('standarMutu');
            if (! in_array($tipeUnit, ['universitas', 'fakultas'], true)) {
                $query->forPicUnit((int) $unit);
                $indikatorScopedPic = true;
            }
            $indikatorOptions = $query->orderBy('kode')->get();
            if (trim($this->indikatorSearch) !== '') {
                $q = mb_strtolower(trim($this->indikatorSearch));
                $indikatorOptions = $indikatorOptions->filter(fn ($i) =>
                    str_contains(mb_strtolower($i->kode ?? ''), $q)
                    || str_contains(mb_strtolower($i->nama ?? ''), $q)
                    || str_contains(mb_strtolower($i->standarMutu?->nama ?? ''), $q)
                )->values();
            }
        }

        // Realisasi terakhir per butir (utk badge "capaian terakhir") — satu query utk semua butir.
        $realisasiLatestMap = SasaranMutuRealization::whereIn('sasaran_mutu_id', $butir->pluck('id'))
            ->orderByDesc('tanggal_realisasi')->get()->unique('sasaran_mutu_id')->keyBy('sasaran_mutu_id');

        // Riwayat realisasi utk modal (hanya dibangun saat modal terbuka).
        $realisasiHistory = collect();
        if ($this->showRealisasiModal && $this->realisasiButirId) {
            $realisasiHistory = SasaranMutuRealization::where('sasaran_mutu_id', $this->realisasiButirId)
                ->orderByDesc('tanggal_realisasi')->get();
        }

        return view('livewire.perencanaan.renop.show', [
            'grouped'         => $grouped,
            'totalButir'      => $butir->count(),
            'assignedCount'   => count($assignedSasaranIds),
            'belumSinkron'    => $belumSinkron,
            'indikatorMap'    => $indikatorMap,
            'standarMutuMap'  => $standarMutuMap,
            'indikatorOptions'=> $indikatorOptions,
            'indikatorScopedPic' => $indikatorScopedPic,
            'realisasiLatestMap' => $realisasiLatestMap,
            'realisasiHistory'   => $realisasiHistory,
            'bisaKelola'      => $this->bisaKelola(),
        ]);
    }
}
