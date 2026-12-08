<?php

namespace App\Livewire\Perencanaan\Renstra;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use App\Models\Renstra;
use App\Models\SasaranStrategis;
use App\Models\Iku;
use App\Models\IkuRealization;
use App\Models\RoadmapInisiatif;
use App\Models\TahunAkademik;
use App\Models\UnitKerja;

#[Layout('layouts.app')]
class Show extends Component
{
    public Renstra $renstra;

    #[Url(as: 'tab')]
    public string $tab = 'sasaran';

    // Sasaran Strategis modal
    public bool $showSasaranModal       = false;
    public bool $showSasaranDeleteModal = false;
    public ?int $editingSasaranId       = null;
    public ?int $deletingSasaranId      = null;
    public string $deletingSasaranName  = '';
    public string $judul                = '';
    public string $deskripsi_ss         = '';
    public ?int   $pic_unit_id          = null;      // legacy (tunggal) — dipertahankan
    public array  $pic_unit_ids         = [];        // PIC unit (multi)
    public array  $link_arah_keys       = [];        // (Renstra Universitas) key arah RIP yang ditaut
    public array  $link_parent_sasaran_ids = [];     // (Renstra Fakultas) id butir Sasaran Strategis Renstra Universitas yang ditaut
    public array  $ss_justifikasi       = [];        // justifikasi manual [{referensi_id, catatan}] (bila tak menaut)
    public int    $urutan               = 1;

    // IKU modal
    public bool $showIkuModal       = false;
    public bool $showIkuDeleteModal = false;
    public ?int $editingIkuId       = null;
    public ?int $deletingIkuId      = null;
    public string $deletingIkuName  = '';
    public string $iku_sasaran_id   = '';
    public string $iku_klasifikasi  = 'iku';
    public string $nama_iku         = '';
    public string $formula          = '';
    public string $satuan           = '';
    public string $target           = '';
    public string $baseline         = '';
    public string $frekuensi        = 'tahunan';
    public int    $urutan_iku       = 1;
    public array  $pic_unit_ids_iku = [];        // PIC unit indikator (multi)

    // Realisasi IKU modal
    public bool $showRealisasiModal   = false;
    public ?int $realisasiIkuId       = null;
    public string $realisasiIkuNama   = '';
    public ?int $realisasi_tahun_id   = null;
    public string $realisasi_periode  = '';
    public string $realisasi_nilai    = '';
    public string $realisasi_keterangan = '';

    // Roadmap modal
    public bool $showRoadmapModal       = false;
    public bool $showRoadmapDeleteModal = false;
    public ?int $editingRoadmapId       = null;
    public ?int $deletingRoadmapId      = null;
    public string $deletingRoadmapName  = '';
    public string $roadmap_sasaran_id   = '';
    public string $nama_roadmap         = '';
    public string $deskripsi_roadmap    = '';
    public string $tanggal_mulai        = '';
    public string $tanggal_selesai      = '';
    public string $status_roadmap       = 'belum_dimulai';
    public int    $urutan_roadmap       = 1;

    public function mount(Renstra $renstra): void
    {
        // Non-institusi hanya boleh membuka renstra unit lingkupnya.
        $u = auth()->user();
        if (!$u->isInstitutionalManager()) {
            $units = array_map('intval', $u->accessibleUnitIds() ?? []);
            abort_unless(in_array((int) $renstra->unit_kerja_id, $units, true), 403);
        }
        $this->renstra = $renstra;
    }

    /** Boleh kelola isi renstra ini (sasaran strategis / IKU / roadmap)? */
    private function bisaKelola(): bool
    {
        return auth()->user()->canManageRenstraUnit($this->renstra->unit_kerja_id);
    }

    // ── Sasaran Strategis ──────────────────────────────────────────────

    public function openSasaranCreate(): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->resetValidation();
        $this->reset(['editingSasaranId', 'judul', 'deskripsi_ss', 'pic_unit_id', 'pic_unit_ids', 'link_arah_keys', 'link_parent_sasaran_ids', 'ss_justifikasi']);
        $this->urutan = ($this->renstra->sasaranStrategis()->max('urutan') ?? 0) + 1;
        $this->showSasaranModal = true;
    }

    public function openSasaranEdit(int $id): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->resetValidation();
        $ss = SasaranStrategis::with('picUnits')->findOrFail($id);
        $this->editingSasaranId = $id;
        $this->judul            = $ss->judul;
        $this->deskripsi_ss     = $ss->deskripsi ?? '';
        $this->pic_unit_id      = $ss->pic_unit_id;
        $this->pic_unit_ids     = $ss->picUnits->pluck('id')->map(fn ($i) => (int) $i)->all();
        $this->link_arah_keys   = array_values((array) ($ss->rip_arah_keys ?? []));
        $this->link_parent_sasaran_ids = array_values(array_map('intval', (array) ($ss->parent_sasaran_ids ?? [])));
        $this->ss_justifikasi   = array_values(array_map(function ($ju) {
            $ju = (array) $ju;
            // Tentukan tipe: 'lam' bila punya instrument_criteria_id, selain itu 'referensi'.
            $tipe = ($ju['tipe'] ?? null) ?: (!empty($ju['instrument_indicator_id']) ? 'lam' : 'referensi');
            if ($tipe === 'lam') {
                return [
                    'tipe' => 'lam',
                    'unit_kerja_id' => isset($ju['unit_kerja_id']) ? (string) $ju['unit_kerja_id'] : '',
                    'instrument_indicator_id' => isset($ju['instrument_indicator_id']) ? (string) $ju['instrument_indicator_id'] : '',
                    'referensi_id' => '',
                    'catatan' => (string) ($ju['catatan'] ?? ''),
                ];
            }
            return [
                'tipe' => 'referensi',
                'referensi_id' => isset($ju['referensi_id']) ? (string) $ju['referensi_id'] : '',
                'unit_kerja_id' => '', 'instrument_indicator_id' => '',
                'catatan' => (string) ($ju['catatan'] ?? ''),
            ];
        }, (array) ($ss->justifikasi ?? [])));
        $this->urutan           = $ss->urutan;
        $this->showSasaranModal = true;
    }

    // Toggle tautan ke arah RIP (checkbox di modal).
    public function toggleArahLink(string $key): void
    {
        if (in_array($key, $this->link_arah_keys, true)) {
            $this->link_arah_keys = array_values(array_diff($this->link_arah_keys, [$key]));
        } else {
            $this->link_arah_keys[] = $key;
        }
    }

    public function addJustifikasiRef(): void { $this->ss_justifikasi[] = ['tipe' => 'referensi', 'referensi_id' => '', 'unit_kerja_id' => '', 'instrument_indicator_id' => '', 'catatan' => '']; }
    public function addJustifikasiLam(): void { $this->ss_justifikasi[] = ['tipe' => 'lam', 'referensi_id' => '', 'unit_kerja_id' => '', 'instrument_indicator_id' => '', 'catatan' => '']; }
    public function removeJustifikasiSs(int $k): void
    {
        unset($this->ss_justifikasi[$k]);
        $this->ss_justifikasi = array_values($this->ss_justifikasi);
    }

    public function saveSasaran(): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->validate([
            'judul'            => 'required|string|max:255',
            'pic_unit_ids'     => 'array',
            'pic_unit_ids.*'   => 'integer|exists:unit_kerjas,id',
            'link_arah_keys'   => 'array',
            'link_arah_keys.*' => 'string',
            'link_parent_sasaran_ids'   => 'array',
            'link_parent_sasaran_ids.*' => 'integer|exists:sasaran_strategis,id',
            'ss_justifikasi'                 => 'array',
            'ss_justifikasi.*.tipe'          => 'nullable|in:referensi,lam',
            'ss_justifikasi.*.referensi_id'  => 'nullable|integer|exists:master_referensis,id',
            'ss_justifikasi.*.unit_kerja_id' => 'nullable|integer|exists:unit_kerjas,id',
            'ss_justifikasi.*.instrument_indicator_id' => 'nullable|integer|exists:instrument_indicators,id',
            'ss_justifikasi.*.catatan'       => 'nullable|string|max:500',
            'urutan'      => 'required|integer|min:1',
        ], [
            'judul.required' => 'Judul sasaran strategis wajib diisi.',
        ]);

        $isFakultas = $this->renstra->isFakultas();

        // Tautan: Renstra Universitas → Arah RIP; Renstra Fakultas → butir Sasaran Renstra induk.
        if ($isFakultas) {
            $validParent = $this->parentSasaranOptions()->pluck('id')->map(fn ($i) => (int) $i)->all();
            $parentLinks = array_values(array_intersect(
                array_map('intval', $this->link_parent_sasaran_ids), $validParent
            ));
            $tautParent = ! empty($parentLinks);
            $ripLinks = [];
            $tautRip  = false;
            $menaut   = $tautParent;
        } else {
            $validKeys = $this->ripArahOptions()->pluck('key')->all();
            $ripLinks  = array_values(array_intersect($this->link_arah_keys, $validKeys));
            $tautRip   = ! empty($ripLinks);
            $parentLinks = [];
            $tautParent  = false;
            $menaut      = $tautRip;
        }

        // Justifikasi manual hanya berlaku bila TIDAK menaut (warisan read-only saat menaut).
        // Dua tipe: 'referensi' (Master Referensi) & 'lam' (kriteria matriks LAM per prodi).
        $just = [];
        if (! $menaut) {
            foreach ($this->ss_justifikasi as $ju) {
                $tipe = ($ju['tipe'] ?? null) ?: (!empty($ju['instrument_indicator_id']) ? 'lam' : 'referensi');
                $cat  = trim((string) ($ju['catatan'] ?? '')) ?: null;
                if ($tipe === 'lam') {
                    $unit = $ju['unit_kerja_id'] ?? null;
                    $ind  = $ju['instrument_indicator_id'] ?? null;
                    if (! $unit || ! $ind) continue;
                    $just[] = ['tipe' => 'lam', 'unit_kerja_id' => (int) $unit, 'instrument_indicator_id' => (int) $ind, 'catatan' => $cat];
                } else {
                    $rid = $ju['referensi_id'] ?? null;
                    if ($rid === null || $rid === '') continue;
                    $just[] = ['tipe' => 'referensi', 'referensi_id' => (int) $rid, 'catatan' => $cat];
                }
            }
        }

        $picIds = array_values(array_unique(array_map('intval', $this->pic_unit_ids)));

        $data = [
            'renstra_id'         => $this->renstra->id,
            'judul'              => $this->judul,
            'deskripsi'          => $this->deskripsi_ss ?: null,
            'pic_unit_id'        => $picIds[0] ?? null,           // legacy: unit pertama
            'rip_arah_keys'      => $tautRip ? $ripLinks : null,
            'parent_sasaran_ids' => $tautParent ? $parentLinks : null,
            'justifikasi'        => $menaut ? null : ($just ?: null),
            'urutan'             => $this->urutan,
        ];

        if ($this->editingSasaranId) {
            $ss = SasaranStrategis::findOrFail($this->editingSasaranId);
            $ss->update($data);
            session()->flash('success', 'Sasaran strategis berhasil diperbarui.');
        } else {
            $data['created_by'] = auth()->id();
            $ss = SasaranStrategis::create($data);
            session()->flash('success', 'Sasaran strategis berhasil ditambahkan.');
        }
        $ss->picUnits()->sync($picIds);

        $this->showSasaranModal = false;
        $this->reset(['editingSasaranId', 'judul', 'deskripsi_ss', 'pic_unit_id', 'pic_unit_ids', 'link_arah_keys', 'link_parent_sasaran_ids', 'ss_justifikasi']);
    }

    /** Arah strategis RIP yang boleh ditaut (Renstra Universitas): dari fase RIP yang periodenya beririsan. */
    private function ripArahOptions(): \Illuminate\Support\Collection
    {
        if (! $this->renstra->rip) return collect();
        return $this->renstra->rip->arahStrategisList(
            (int) $this->renstra->tahun_awal,
            (int) $this->renstra->tahun_akhir
        );
    }

    /** Butir Sasaran Strategis Renstra Universitas induk yang boleh ditaut (Renstra Fakultas). */
    private function parentSasaranOptions(): \Illuminate\Support\Collection
    {
        $parent = $this->renstra->parentRenstra;
        if (! $parent) return collect();
        return $parent->sasaranStrategis()->orderBy('urutan')->get(['id', 'judul', 'urutan']);
    }

    /** Peta id => data arah RIP milik Renstra induk (untuk resolusi justifikasi warisan 2 tingkat). */
    private function parentRipArahByKey(): \Illuminate\Support\Collection
    {
        $parent = $this->renstra->parentRenstra;
        return ($parent && $parent->rip) ? $parent->rip->arahStrategisByKey() : collect();
    }

    /** Justifikasi EFEKTIF sebuah butir sasaran (univ): warisan arah RIP bila ditaut, atau justifikasi manualnya. */
    public static function justifikasiEfektif(SasaranStrategis $s, \Illuminate\Support\Collection $ripArahByKey): array
    {
        if (! empty($s->rip_arah_keys)) {
            return collect($s->rip_arah_keys)
                ->flatMap(fn ($k) => ($ripArahByKey[$k]['justifikasi'] ?? []))->all();
        }
        return (array) ($s->justifikasi ?? []);
    }

    public function confirmDeleteSasaran(int $id): void
    {
        abort_unless($this->bisaKelola(), 403);
        $ss = SasaranStrategis::withCount(['ikus', 'roadmapInisiatifs'])->findOrFail($id);
        if ($ss->ikus_count + $ss->roadmap_inisiatifs_count > 0) {
            session()->flash('error', 'Sasaran strategis tidak bisa dihapus karena masih memiliki IKU atau Roadmap terkait.');
            return;
        }
        $this->deletingSasaranId   = $id;
        $this->deletingSasaranName = $ss->judul;
        $this->showSasaranDeleteModal = true;
    }

    public function deleteSasaran(): void
    {
        abort_unless($this->bisaKelola(), 403);
        if ($this->deletingSasaranId) {
            SasaranStrategis::findOrFail($this->deletingSasaranId)->delete();
            session()->flash('success', 'Sasaran strategis berhasil dihapus.');
        }
        $this->showSasaranDeleteModal = false;
        $this->deletingSasaranId = null;
    }

    // ── IKU ───────────────────────────────────────────────────────────

    public function openIkuCreate(?int $sasaranId = null): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->resetValidation();
        $this->reset(['editingIkuId', 'nama_iku', 'formula', 'satuan', 'target', 'baseline', 'pic_unit_ids_iku']);
        $this->iku_sasaran_id  = $sasaranId ? (string) $sasaranId : '';
        $this->iku_klasifikasi = 'iku';
        $this->frekuensi      = 'tahunan';
        $this->urutan_iku     = 1;
        $this->showIkuModal   = true;
    }

    public function openIkuEdit(int $id): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->resetValidation();
        $iku = Iku::with('picUnits')->findOrFail($id);
        $this->editingIkuId    = $id;
        $this->iku_sasaran_id  = (string) $iku->sasaran_strategis_id;
        $this->iku_klasifikasi = $iku->klasifikasi ?: 'iku';
        $this->nama_iku       = $iku->nama;
        $this->formula        = $iku->formula ?? '';
        $this->satuan         = $iku->satuan ?? '';
        $this->target         = (string) ($iku->target ?? '');
        $this->baseline       = (string) ($iku->baseline ?? '');
        $this->frekuensi      = $iku->frekuensi ?? 'tahunan';
        $this->urutan_iku     = $iku->urutan;
        $this->pic_unit_ids_iku = $iku->picUnits->pluck('id')->map(fn ($i) => (int) $i)->all();
        $this->showIkuModal   = true;
    }

    public function saveIku(): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->validate([
            'iku_sasaran_id'  => 'required|exists:sasaran_strategis,id',
            'iku_klasifikasi' => 'required|in:iku,ikt',
            'nama_iku'       => 'required|string|max:255',
            'target'         => 'required|numeric|min:0',
            'frekuensi'      => 'required|in:bulanan,triwulan,semesteran,tahunan',
            'urutan_iku'     => 'required|integer|min:1',
            'pic_unit_ids_iku'   => 'array',
            'pic_unit_ids_iku.*' => 'integer|exists:unit_kerjas,id',
        ], [
            'iku_sasaran_id.required' => 'Sasaran strategis wajib dipilih.',
            'nama_iku.required'       => 'Nama IKU wajib diisi.',
            'target.required'         => 'Target wajib diisi.',
        ]);

        $data = [
            'sasaran_strategis_id' => (int) $this->iku_sasaran_id,
            'klasifikasi' => $this->iku_klasifikasi,
            'nama'       => $this->nama_iku,
            'formula'    => $this->formula ?: null,
            'satuan'     => $this->satuan ?: null,
            'target'     => $this->target,
            'baseline'   => $this->baseline ?: null,
            'frekuensi'  => $this->frekuensi,
            'urutan'     => $this->urutan_iku,
        ];

        if ($this->editingIkuId) {
            $iku = Iku::findOrFail($this->editingIkuId);
            $iku->update($data);
            session()->flash('success', 'IKU berhasil diperbarui.');
        } else {
            $data['created_by'] = auth()->id();
            $iku = Iku::create($data);
            session()->flash('success', 'IKU berhasil ditambahkan.');
        }

        $picIds = array_values(array_unique(array_map('intval', $this->pic_unit_ids_iku)));
        $iku->picUnits()->sync($picIds);

        $this->showIkuModal = false;
        $this->reset(['editingIkuId', 'iku_sasaran_id', 'iku_klasifikasi', 'nama_iku', 'formula', 'satuan', 'target', 'baseline', 'pic_unit_ids_iku']);
    }

    public function confirmDeleteIku(int $id): void
    {
        abort_unless($this->bisaKelola(), 403);
        $iku = Iku::findOrFail($id);
        $this->deletingIkuId   = $id;
        $this->deletingIkuName = $iku->nama;
        $this->showIkuDeleteModal = true;
    }

    public function deleteIku(): void
    {
        abort_unless($this->bisaKelola(), 403);
        if ($this->deletingIkuId) {
            Iku::findOrFail($this->deletingIkuId)->delete();
            session()->flash('success', 'IKU berhasil dihapus.');
        }
        $this->showIkuDeleteModal = false;
        $this->deletingIkuId = null;
    }

    // ── Realisasi IKU (capaian nyata per tahun/periode) ───────────────

    public function openRealisasi(int $ikuId): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->resetValidation();
        $this->reset(['realisasi_periode', 'realisasi_nilai', 'realisasi_keterangan']);
        $iku = Iku::findOrFail($ikuId);
        $this->realisasiIkuId   = $ikuId;
        $this->realisasiIkuNama = $iku->nama;
        $this->realisasi_tahun_id = TahunAkademik::where('is_aktif', true)->value('id')
            ?? TahunAkademik::orderByDesc('tahun_mulai')->value('id');
        $this->showRealisasiModal = true;
    }

    public function saveRealisasi(): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->validate([
            'realisasi_tahun_id'   => 'required|exists:tahun_akademiks,id',
            'realisasi_periode'    => 'nullable|string|max:50',
            'realisasi_nilai'      => 'required|numeric',
            'realisasi_keterangan' => 'nullable|string|max:1000',
        ], [], [
            'realisasi_tahun_id' => 'tahun akademik', 'realisasi_nilai' => 'nilai realisasi',
        ]);

        // Satu realisasi per IKU + tahun + periode → perbarui bila sudah ada.
        IkuRealization::updateOrCreate(
            [
                'iku_id'            => $this->realisasiIkuId,
                'tahun_akademik_id' => $this->realisasi_tahun_id,
                'periode'           => $this->realisasi_periode ?: null,
            ],
            [
                'nilai_aktual' => $this->realisasi_nilai,
                'keterangan'   => $this->realisasi_keterangan ?: null,
                'created_by'   => auth()->id(),
            ]
        );

        session()->flash('success', 'Realisasi IKU dicatat.');
        $this->reset(['realisasi_periode', 'realisasi_nilai', 'realisasi_keterangan']);
    }

    public function deleteRealisasi(int $id): void
    {
        abort_unless($this->bisaKelola(), 403);
        IkuRealization::findOrFail($id)->delete();
        session()->flash('success', 'Realisasi dihapus.');
    }

    // ── Roadmap Inisiatif ─────────────────────────────────────────────

    public function openRoadmapCreate(?int $sasaranId = null): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->resetValidation();
        $this->reset(['editingRoadmapId', 'nama_roadmap', 'deskripsi_roadmap', 'tanggal_mulai', 'tanggal_selesai']);
        $this->roadmap_sasaran_id = $sasaranId ? (string) $sasaranId : '';
        $this->status_roadmap     = 'belum_dimulai';
        $this->urutan_roadmap     = 1;
        $this->showRoadmapModal   = true;
    }

    public function openRoadmapEdit(int $id): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->resetValidation();
        $r = RoadmapInisiatif::findOrFail($id);
        $this->editingRoadmapId   = $id;
        $this->roadmap_sasaran_id = (string) $r->sasaran_strategis_id;
        $this->nama_roadmap       = $r->nama;
        $this->deskripsi_roadmap  = $r->deskripsi ?? '';
        $this->tanggal_mulai      = $r->tanggal_mulai?->format('Y-m-d') ?? '';
        $this->tanggal_selesai    = $r->tanggal_selesai?->format('Y-m-d') ?? '';
        $this->status_roadmap     = $r->status;
        $this->urutan_roadmap     = $r->urutan;
        $this->showRoadmapModal   = true;
    }

    public function saveRoadmap(): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->validate([
            'roadmap_sasaran_id' => 'required|exists:sasaran_strategis,id',
            'nama_roadmap'       => 'required|string|max:255',
            'tanggal_mulai'      => 'required|date',
            'tanggal_selesai'    => 'required|date|after_or_equal:tanggal_mulai',
            'status_roadmap'     => 'required|in:belum_dimulai,berjalan,selesai,ditunda,dibatalkan',
        ], [
            'roadmap_sasaran_id.required'      => 'Sasaran strategis wajib dipilih.',
            'nama_roadmap.required'            => 'Nama inisiatif wajib diisi.',
            'tanggal_mulai.required'           => 'Tanggal mulai wajib diisi.',
            'tanggal_selesai.required'         => 'Tanggal selesai wajib diisi.',
            'tanggal_selesai.after_or_equal'   => 'Tanggal selesai harus >= tanggal mulai.',
        ]);

        $data = [
            'sasaran_strategis_id' => (int) $this->roadmap_sasaran_id,
            'nama'           => $this->nama_roadmap,
            'deskripsi'      => $this->deskripsi_roadmap ?: null,
            'tanggal_mulai'  => $this->tanggal_mulai,
            'tanggal_selesai' => $this->tanggal_selesai,
            'status'         => $this->status_roadmap,
            'urutan'         => $this->urutan_roadmap,
        ];

        if ($this->editingRoadmapId) {
            RoadmapInisiatif::findOrFail($this->editingRoadmapId)->update($data);
            session()->flash('success', 'Inisiatif roadmap berhasil diperbarui.');
        } else {
            $data['created_by'] = auth()->id();
            RoadmapInisiatif::create($data);
            session()->flash('success', 'Inisiatif roadmap berhasil ditambahkan.');
        }

        $this->showRoadmapModal = false;
        $this->reset(['editingRoadmapId', 'roadmap_sasaran_id', 'nama_roadmap', 'deskripsi_roadmap', 'tanggal_mulai', 'tanggal_selesai']);
    }

    public function confirmDeleteRoadmap(int $id): void
    {
        abort_unless($this->bisaKelola(), 403);
        $r = RoadmapInisiatif::findOrFail($id);
        $this->deletingRoadmapId   = $id;
        $this->deletingRoadmapName = $r->nama;
        $this->showRoadmapDeleteModal = true;
    }

    public function deleteRoadmap(): void
    {
        abort_unless($this->bisaKelola(), 403);
        if ($this->deletingRoadmapId) {
            RoadmapInisiatif::findOrFail($this->deletingRoadmapId)->delete();
            session()->flash('success', 'Inisiatif roadmap berhasil dihapus.');
        }
        $this->showRoadmapDeleteModal = false;
        $this->deletingRoadmapId = null;
    }

    public function render(): \Illuminate\View\View
    {
        $sasaranStrategis = $this->renstra->sasaranStrategis()
            ->with(['picUnit', 'picUnits', 'ikus.realizations.tahunAkademik', 'ikus.picUnits', 'roadmapInisiatifs'])
            ->get();

        $unitKerjas = UnitKerja::where('is_active', true)->orderBy('nama_unit')->get();
        $tahunList  = TahunAkademik::orderByDesc('tahun_mulai')->get();
        $realisasiList = $this->realisasiIkuId
            ? IkuRealization::where('iku_id', $this->realisasiIkuId)->with('tahunAkademik')
                ->orderByDesc('tahun_akademik_id')->orderBy('periode')->get()
            : collect();

        $isFakultas = $this->renstra->isFakultas();

        // (Renstra Universitas) Tautan Arah RIP: opsi arah (fase cocok) + peta key→arah.
        $ripArahOptions = $isFakultas ? collect() : $this->ripArahOptions();
        $ripArahByKey   = (! $isFakultas && $this->renstra->rip) ? $this->renstra->rip->arahStrategisByKey() : collect();

        // (Renstra Fakultas) Tautan ke butir Sasaran Strategis Renstra Universitas induk.
        $parentSasaranOptions = collect();
        $parentSasaranMap     = collect();   // id => ['judul'=>, 'justifikasi'=> array warisan-efektif]
        if ($isFakultas) {
            $parentSasaranOptions = $this->parentSasaranOptions();
            $pByKey = $this->parentRipArahByKey();
            $parentFull = $this->renstra->parentRenstra
                ? $this->renstra->parentRenstra->sasaranStrategis()->get()
                : collect();
            $parentSasaranMap = $parentFull->mapWithKeys(fn ($s) => [$s->id => [
                'judul'       => $s->judul,
                'justifikasi' => self::justifikasiEfektif($s, $pByKey),
            ]]);
        }

        // Master Referensi untuk editor justifikasi manual & resolusi tautan justifikasi.
        $referensiOptions = \App\Models\MasterReferensi::orderBy('judul')->get(['id', 'judul', 'jenis']);
        $referensiMap     = \App\Models\MasterReferensi::with('document')->get()->keyBy('id');

        // Justifikasi LAM: prodi ter-PIC (dicentang di atas) yang punya instrumen (matriks) LAM.
        $pickedProdi = collect($this->pic_unit_ids)->map(fn ($i) => (int) $i)->all();
        $prodis = ! empty($pickedProdi)
            ? \App\Models\ProgramStudi::whereIn('unit_kerja_id', $pickedProdi)->whereNotNull('akreditasi_instrument_id')
                ->with([
                    'unitKerja:id,nama_unit',
                    'instrument.criterias' => fn ($q) => $q->orderBy('urutan')->with(['indicators' => fn ($i) => $i->orderBy('urutan')]),
                ])->get()->unique('unit_kerja_id')->values()
            : collect();
        $lamProdiOptions = $prodis->map(fn ($p) => [
            'unit_id'    => (int) $p->unit_kerja_id,
            'nama'       => $p->unitKerja?->nama_unit ?? $p->nama,
            'instrument' => $p->instrument?->nama,
        ])->values();
        // Peta unit → daftar KRITERIA (grup) berisi INDIKATOR detail (I1.1, dst) untuk optgroup dropdown.
        $lamIndikatorMap = $prodis->mapWithKeys(fn ($p) => [
            (int) $p->unit_kerja_id => ($p->instrument?->criterias ?? collect())->map(fn ($c) => [
                'kriteria'  => trim(($c->kode ? $c->kode . '. ' : '') . $c->nama),
                'indikator' => $c->indicators->map(fn ($i) => [
                    'id' => $i->id, 'label' => trim(($i->kode ? $i->kode . ' ' : '') . $i->nama),
                ])->all(),
            ])->all(),
        ]);
        // Resolusi indikator (semua) untuk chip di kartu.
        $lamIndikatorAll = \App\Models\InstrumentIndicator::with('criteria.instrument:id,nama')->get()->keyBy('id');

        return view('livewire.perencanaan.renstra.show', compact(
            'sasaranStrategis', 'unitKerjas', 'tahunList', 'realisasiList',
            'ripArahOptions', 'ripArahByKey', 'referensiOptions', 'referensiMap',
            'isFakultas', 'parentSasaranOptions', 'parentSasaranMap',
            'lamProdiOptions', 'lamIndikatorMap', 'lamIndikatorAll'
        ));
    }
}
