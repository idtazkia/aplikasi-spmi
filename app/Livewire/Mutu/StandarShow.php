<?php

namespace App\Livewire\Mutu;

use App\Models\BuktiDokumenKatalog;
use App\Models\Document;
use App\Models\ProgramStudi;
use App\Models\StandarBuktiDokumen;
use App\Models\StandarDokumenReferensi;
use App\Models\StandarIndikator;
use App\Models\StandarIndikatorBuktiDokumen;
use App\Models\SasaranMutu;
use App\Models\StandarMutu;
use App\Models\StandarPernyataan;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class StandarShow extends Component
{
    public StandarMutu $standar;
    public string $activeTab = 'pernyataan'; // pernyataan|indikator|dokumen|bukti|sasaran|akreditasi

    // Pernyataan modal
    public bool $showPernyataanModal = false;
    public ?int $editingPernyataanId = null;
    public string $pKlasifikasi = 'iku'; // iku|ikt
    public string $audience   = '';
    public string $behavior   = '';
    public string $competence = '';
    public string $degree     = '';
    public array  $landasan   = [];   // [{jenis, rincian}, ...]
    public array  $klausulIso21001 = []; // ["7.1.2", "7.2", ...]

    // Indikator modal
    public bool $showIndikatorModal = false;
    public ?int $editingIndikatorId = null;
    public string $indKode          = '';
    public string $indKlasifikasi   = 'iku';     // iku|ikt
    public string $indNama          = '';        // Indikator
    public string $indTipeSatuan    = 'dokumen'; // dokumen|persentase|angka|huruf
    public string $indSatuan        = '';        // Satuan Pencapaian (deskriptif)
    public string $indTargetCapaian = '';        // Target Capaian (teks)
    public string $indJenisTarget   = 'min';     // arah ≥/≤ (untuk persentase/angka)
    public string $indStrategi      = '';        // Strategi Pelaksanaan
    public string $indFrekuensi     = 'tahunan';
    public array  $indPicUnits      = [];        // PIC Pelaksanaan khusus indikator (kosong = warisi standar)
    public ?int   $indPernyataanId  = null;      // Pernyataan ABCD induk indikator (opsional)
    public array  $indReferensi     = [];        // [{jenis, rincian}, ...] referensi/landasan indikator

    // Dokumen referensi modal
    public bool $showDokumenModal = false;
    public ?int $newDocumentId    = null;
    public string $newPeran       = 'pendukung';
    public string $newCatatan     = '';

    // Katalog bukti dokumen modal
    public bool $showBuktiModal      = false;
    public ?int $newBuktiKatalogId   = null;
    public string $newBuktiCatatan   = '';
    public ?int $buktiIndikatorId    = null; // null = lampirkan ke Standar; terisi = lampirkan khusus ke Indikator ini
    public ?string $buktiIndikatorKode = null; // utk judul modal, saat buktiIndikatorId terisi

    // Delete modals
    public bool $showDeletePernyataanModal = false;
    public ?int $deletingPernyataanId = null;
    public bool $showDeleteIndikatorModal = false;
    public ?int $deletingIndikatorId = null;
    public bool $showDeleteDokumenModal = false;
    public ?int $deletingDokumenId = null;
    public bool $showDeleteBuktiModal = false;
    public ?int $deletingBuktiId = null;
    public bool $deletingBuktiIsIndikator = false;

    public function mount(StandarMutu $standar): void
    {
        $this->standar = $standar->load(['unitKerja', 'picUnit', 'creator']);
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
    }

    // ─── Pernyataan ABCD ───

    public function openPernyataanCreate(): void
    {
        $this->resetValidation();
        $this->reset(['editingPernyataanId', 'audience', 'behavior', 'competence', 'degree', 'landasan', 'klausulIso21001']);
        $this->pKlasifikasi = 'iku';
        $this->showPernyataanModal = true;
    }

    public function openPernyataanEdit(int $id): void
    {
        $this->resetValidation();
        $p = StandarPernyataan::findOrFail($id);
        $this->editingPernyataanId = $id;
        $this->pKlasifikasi = $p->klasifikasi ?: 'iku';
        $this->audience   = $p->audience;
        $this->behavior   = $p->behavior;
        $this->competence = $p->competence;
        $this->degree     = $p->degree;
        $this->landasan   = $p->landasan ?? [];
        $this->klausulIso21001 = $p->klausul_iso21001 ?? [];
        $this->showPernyataanModal = true;
    }

    public function addLandasan(): void
    {
        $this->landasan[] = ['jenis' => 'Permendiktisaintek', 'rincian' => ''];
    }

    public function removeLandasan(int $idx): void
    {
        unset($this->landasan[$idx]);
        $this->landasan = array_values($this->landasan);
    }

    public function addKlausulIso21001(): void
    {
        $this->klausulIso21001[] = '';
    }

    public function removeKlausulIso21001(int $idx): void
    {
        unset($this->klausulIso21001[$idx]);
        $this->klausulIso21001 = array_values($this->klausulIso21001);
    }

    public function savePernyataan(): void
    {
        $this->validate([
            'pKlasifikasi' => 'required|in:iku,ikt',
            'audience'   => 'required|string|max:255',
            'behavior'   => 'required|string|max:1000',
            'competence' => 'required|string|max:500',
            'degree'     => 'required|string|max:500',
        ], [
            'audience.required'   => 'Audience (siapa) wajib diisi.',
            'behavior.required'   => 'Behavior (melakukan apa) wajib diisi.',
            'competence.required' => 'Competence (seberapa baik) wajib diisi.',
            'degree.required'     => 'Degree (kapan/target) wajib diisi.',
        ]);

        $data = [
            'klasifikasi' => $this->pKlasifikasi,
            'audience'   => $this->audience,
            'behavior'   => $this->behavior,
            'competence' => $this->competence,
            'degree'     => $this->degree,
            'landasan'   => array_values(array_filter($this->landasan, fn ($l) => ! empty(trim($l['rincian'] ?? '')))) ?: null,
            'klausul_iso21001' => array_values(array_filter(array_map('trim', $this->klausulIso21001))) ?: null,
        ];

        if ($this->editingPernyataanId) {
            StandarPernyataan::findOrFail($this->editingPernyataanId)->update($data);
            session()->flash('success', 'Pernyataan berhasil diperbarui.');
        } else {
            $data['standar_mutu_id'] = $this->standar->id;
            $data['tahun'] = $this->standar->indikators()->where('tahun', 2026)->exists() ? 2026 : 2025;
            $data['urutan'] = ($this->standar->pernyataans()->max('urutan') ?? 0) + 1;
            StandarPernyataan::create($data);
            session()->flash('success', 'Pernyataan berhasil ditambahkan.');
        }

        $this->showPernyataanModal = false;
        $this->reset(['editingPernyataanId', 'audience', 'behavior', 'competence', 'degree', 'landasan', 'klausulIso21001']);
    }

    public function confirmDeletePernyataan(int $id): void
    {
        $this->deletingPernyataanId = $id;
        $this->showDeletePernyataanModal = true;
    }

    public function deletePernyataan(): void
    {
        if ($this->deletingPernyataanId) {
            StandarPernyataan::findOrFail($this->deletingPernyataanId)->delete();
            session()->flash('success', 'Pernyataan dihapus.');
        }
        $this->showDeletePernyataanModal = false;
        $this->deletingPernyataanId = null;
    }

    // ─── Indikator ───

    public function openIndikatorCreate(): void
    {
        $this->resetValidation();
        $this->reset(['editingIndikatorId', 'indKode', 'indNama', 'indSatuan', 'indTargetCapaian', 'indStrategi', 'indPicUnits', 'indPernyataanId', 'indReferensi']);
        $this->indKlasifikasi = 'iku';
        $this->indTipeSatuan = 'dokumen';
        $this->indJenisTarget = 'min';
        $this->indFrekuensi = 'tahunan';
        $this->showIndikatorModal = true;
    }

    public function openIndikatorEdit(int $id): void
    {
        $this->resetValidation();
        $i = StandarIndikator::findOrFail($id);
        $this->editingIndikatorId = $id;
        $this->indKode          = $i->kode;
        $this->indKlasifikasi   = $i->klasifikasi ?: 'iku';
        $this->indNama          = $i->nama;
        $this->indTipeSatuan    = $i->tipe_satuan ?: ($i->jenis_capaian === 'dokumen' ? 'dokumen' : 'angka');
        $this->indSatuan        = $i->satuan ?? '';
        // Target Capaian: teks bila ada (dokumen/huruf), selain itu angka target.
        $this->indTargetCapaian = $i->target_teks !== null && $i->target_teks !== ''
            ? $i->target_teks
            : ($i->target !== null ? rtrim(rtrim((string) $i->target, '0'), '.') : '');
        $this->indJenisTarget   = $i->jenis_target ?: 'min';
        $this->indStrategi      = $i->strategi ?? '';
        $this->indFrekuensi     = $i->frekuensi ?: 'tahunan';
        $this->indPicUnits      = $i->picUnits()->pluck('unit_kerjas.id')->map(fn ($v) => (string) $v)->toArray();
        $this->indPernyataanId  = $i->standar_pernyataan_id;
        $this->indReferensi     = $i->referensi ?? [];
        $this->showIndikatorModal = true;
    }

    public function addIndReferensi(): void
    {
        $this->indReferensi[] = ['jenis' => 'Permendiktisaintek', 'rincian' => ''];
    }

    public function removeIndReferensi(int $idx): void
    {
        unset($this->indReferensi[$idx]);
        $this->indReferensi = array_values($this->indReferensi);
    }

    public function saveIndikator(): void
    {
        $this->validate([
            'indKode'          => 'nullable|string|max:50',
            'indKlasifikasi'   => 'required|in:iku,ikt',
            'indNama'          => 'required|string|max:1000',
            'indTipeSatuan'    => 'required|in:dokumen,persentase,angka,huruf',
            'indSatuan'        => 'nullable|string|max:255',
            'indTargetCapaian' => 'nullable|string|max:1000',
            'indJenisTarget'   => 'required|in:min,max',
            'indStrategi'      => 'nullable|string|max:2000',
            'indFrekuensi'     => 'required|in:bulanan,triwulan,semester,tahunan',
            'indPernyataanId'  => 'nullable|exists:standar_pernyataans,id',
        ], [], [
            'indNama' => 'indikator',
        ]);

        $numerik = in_array($this->indTipeSatuan, ['persentase', 'angka'], true);
        $target = null;
        if ($numerik && $this->indTargetCapaian !== '' && preg_match('/-?\d+(?:[.,]\d+)?/', $this->indTargetCapaian, $m)) {
            $target = (float) str_replace(',', '.', $m[0]);
        }

        // Kode otomatis bila dikosongkan: <kode standar>-IK<nn>.
        $kode = trim($this->indKode);
        if ($kode === '') {
            $next = ($this->standar->indikators()->count()) + 1;
            $kode = sprintf('%s-IK%02d', $this->standar->kode ?: 'STD', $next);
        }

        $data = [
            'kode'          => $kode,
            'klasifikasi'   => $this->indKlasifikasi,
            'standar_pernyataan_id' => $this->indPernyataanId ?: null,
            'nama'          => $this->indNama,
            'satuan'        => $this->indSatuan ?: null,             // Satuan Pencapaian (deskriptif)
            'tipe_satuan'   => $this->indTipeSatuan,
            'jenis_capaian' => $this->indTipeSatuan === 'dokumen' ? 'dokumen' : 'kuantitatif',
            'target_teks'   => $this->indTargetCapaian ?: null,       // Target Capaian (teks tampilan)
            'target'        => $target,                               // angka utk MONEV (persentase/angka)
            'jenis_target'  => $this->indJenisTarget,
            'target_min'    => null,
            'target_max'    => null,
            'strategi'      => $this->indStrategi ?: null,
            'referensi'     => array_values(array_filter($this->indReferensi, fn ($r) => ! empty(trim($r['rincian'] ?? '')))) ?: null,
            'frekuensi'     => $this->indFrekuensi,
        ];

        if ($this->editingIndikatorId) {
            $ind = StandarIndikator::findOrFail($this->editingIndikatorId);
            $ind->update($data);
            session()->flash('success', 'Indikator berhasil diperbarui.');
        } else {
            $data['standar_mutu_id'] = $this->standar->id;
            $data['tahun'] = $this->standar->indikators()->where('tahun', 2026)->exists() ? 2026 : 2025;
            $data['urutan'] = ($this->standar->indikators()->max('urutan') ?? 0) + 1;
            $ind = StandarIndikator::create($data);
            session()->flash('success', 'Indikator berhasil ditambahkan.');
        }

        // PIC Pelaksanaan khusus indikator (kosong = warisi PIC Pelaksanaan standar).
        $ind->syncPic($this->indPicUnits);

        $this->showIndikatorModal = false;
    }

    public function confirmDeleteIndikator(int $id): void
    {
        $this->deletingIndikatorId = $id;
        $this->showDeleteIndikatorModal = true;
    }

    public function deleteIndikator(): void
    {
        if ($this->deletingIndikatorId) {
            StandarIndikator::findOrFail($this->deletingIndikatorId)->delete();
            session()->flash('success', 'Indikator dihapus.');
        }
        $this->showDeleteIndikatorModal = false;
        $this->deletingIndikatorId = null;
    }

    // ─── Dokumen Referensi ───

    public function openDokumenAdd(): void
    {
        $this->resetValidation();
        $this->reset(['newDocumentId', 'newCatatan']);
        $this->newPeran = 'pendukung';
        $this->showDokumenModal = true;
    }

    public function attachDokumen(): void
    {
        $this->validate([
            'newDocumentId' => 'required|exists:documents,id',
            'newPeran'      => 'required|in:rujukan_hukum,pendukung,turunan',
            'newCatatan'    => 'nullable|string|max:500',
        ]);

        // Cek duplicate
        $exists = StandarDokumenReferensi::where('standar_mutu_id', $this->standar->id)
            ->where('document_id', $this->newDocumentId)
            ->exists();

        if ($exists) {
            session()->flash('error', 'Dokumen sudah terlampir pada standar ini.');
            return;
        }

        StandarDokumenReferensi::create([
            'standar_mutu_id' => $this->standar->id,
            'document_id'     => $this->newDocumentId,
            'peran'           => $this->newPeran,
            'catatan'         => $this->newCatatan ?: null,
        ]);

        session()->flash('success', 'Dokumen referensi berhasil dilampirkan.');
        $this->showDokumenModal = false;
    }

    public function confirmDetachDokumen(int $id): void
    {
        $this->deletingDokumenId = $id;
        $this->showDeleteDokumenModal = true;
    }

    public function detachDokumen(): void
    {
        if ($this->deletingDokumenId) {
            StandarDokumenReferensi::findOrFail($this->deletingDokumenId)->delete();
            session()->flash('success', 'Dokumen referensi dilepas.');
        }
        $this->showDeleteDokumenModal = false;
        $this->deletingDokumenId = null;
    }

    // ─── Katalog Bukti Dokumen ───

    public function openBuktiAdd(?int $indikatorId = null): void
    {
        $this->resetValidation();
        $this->reset(['newBuktiKatalogId', 'newBuktiCatatan']);
        $this->buktiIndikatorId = $indikatorId;
        $this->buktiIndikatorKode = $indikatorId ? StandarIndikator::find($indikatorId)?->kode : null;
        $this->showBuktiModal = true;
    }

    public function attachBukti(): void
    {
        $this->validate([
            'newBuktiKatalogId' => 'required|exists:bukti_dokumen_katalogs,id',
            'newBuktiCatatan'   => 'nullable|string|max:500',
        ]);

        if ($this->buktiIndikatorId) {
            $exists = StandarIndikatorBuktiDokumen::where('standar_indikator_id', $this->buktiIndikatorId)
                ->where('bukti_dokumen_katalog_id', $this->newBuktiKatalogId)
                ->exists();

            if ($exists) {
                session()->flash('error', 'Katalog bukti ini sudah terlampir pada indikator ini.');
                return;
            }

            StandarIndikatorBuktiDokumen::create([
                'standar_indikator_id'     => $this->buktiIndikatorId,
                'bukti_dokumen_katalog_id' => $this->newBuktiKatalogId,
                'catatan'                  => $this->newBuktiCatatan ?: null,
            ]);

            session()->flash('success', 'Katalog bukti berhasil dilampirkan ke indikator.');
            $this->showBuktiModal = false;
            return;
        }

        $exists = StandarBuktiDokumen::where('standar_mutu_id', $this->standar->id)
            ->where('bukti_dokumen_katalog_id', $this->newBuktiKatalogId)
            ->exists();

        if ($exists) {
            session()->flash('error', 'Katalog bukti ini sudah terlampir pada standar ini.');
            return;
        }

        StandarBuktiDokumen::create([
            'standar_mutu_id'          => $this->standar->id,
            'bukti_dokumen_katalog_id' => $this->newBuktiKatalogId,
            'catatan'                  => $this->newBuktiCatatan ?: null,
        ]);

        session()->flash('success', 'Katalog bukti berhasil dilampirkan.');
        $this->showBuktiModal = false;
    }

    public function confirmDetachBukti(int $id, bool $isIndikator = false): void
    {
        $this->deletingBuktiId = $id;
        $this->deletingBuktiIsIndikator = $isIndikator;
        $this->showDeleteBuktiModal = true;
    }

    public function detachBukti(): void
    {
        if ($this->deletingBuktiId) {
            if ($this->deletingBuktiIsIndikator) {
                StandarIndikatorBuktiDokumen::findOrFail($this->deletingBuktiId)->delete();
            } else {
                StandarBuktiDokumen::findOrFail($this->deletingBuktiId)->delete();
            }
            session()->flash('success', 'Katalog bukti dilepas.');
        }
        $this->showDeleteBuktiModal = false;
        $this->deletingBuktiId = null;
        $this->deletingBuktiIsIndikator = false;
    }

    public function render(): \Illuminate\View\View
    {
        // Edisi Pernyataan/Indikator yang ditampilkan: edisi terbaru (2026, konsolidasi
        // butir instrumen akreditasi dari Excel) kalau standar ini sudah punya, kalau
        // belum fallback ke edisi lama (2025). Data edisi lama tetap ada di database,
        // cuma tidak ikut ditampilkan di sini supaya tak bercampur dgn yang baru.
        $edisi = $this->standar->indikators()->where('tahun', 2026)->exists() ? 2026 : 2025;

        $this->standar->load([
            'pernyataans' => fn ($q) => $q->where('tahun', $edisi),
            'pernyataans.indikators.picUnits',
            'pernyataans.indikators.standarMutu.picPelaksanaan',
            'indikators' => fn ($q) => $q->where('tahun', $edisi),
            'indikators.picUnits',
            'indikators.pernyataan',
            'indikators.buktiDokumens.katalog',
            'picPelaksanaan',
            'dokumenReferensis.document',
            'buktiDokumens.katalog',
            'sasaranMutus.renop',
        ]);

        $availableDocuments = Document::orderBy('nama')->limit(200)->get();
        $availableBuktiKatalog = BuktiDokumenKatalog::orderBy('kode')->get();
        // PIC Pelaksanaan standar = default warisan untuk indikator yang tak di-override.
        $picPelaksanaanStandar = $this->standar->picPelaksanaan;
        $allUnits = \App\Models\UnitKerja::where('is_active', true)->orderBy('nama_unit')->get();

        // Butir Renop yg mengacu standar ini — baik sbg standar UTAMA (standar_mutu_id)
        // maupun TAMBAHAN (related_standar_mutu_ids, hasil RenopStandarMutuMappingSeeder).
        // $standar->sasaranMutus (relasi FK lama) tak menangkap kasus kedua, makanya query baru.
        $sasaranMutuTerkait = SasaranMutu::where('standar_mutu_id', $this->standar->id)
            ->orWhereJsonContains('related_standar_mutu_ids', $this->standar->id)
            ->with('renop')
            ->get();

        // Indikator instrumen LAM (prodi/fakultas) yang tertaut ke standar ini — dikelompokkan
        // per instrumen, lengkap dgn prodi mana saja yg memakai instrumen itu, supaya kelihatan
        // "standar ini diturunkan/berhubungan ke mana" tanpa harus buka Matriks satu-satu.
        $akreditasiTerkait = $this->standar->akreditasiMappings()
            ->with('indicator.criteria.instrument')
            ->get()
            ->filter(fn ($m) => $m->indicator?->criteria?->instrument)
            ->groupBy(fn ($m) => $m->indicator->criteria->instrument->id)
            ->map(function ($mappings) {
                $instrument = $mappings->first()->indicator->criteria->instrument;
                $prodis = $instrument->level === 'program_studi'
                    ? ProgramStudi::where('akreditasi_instrument_id', $instrument->id)->where('is_active', true)->orderBy('nama')->pluck('nama')
                    : collect();
                return [
                    'instrument' => $instrument,
                    'prodis'     => $prodis,
                    'mappings'   => $mappings->sortBy(fn ($m) => $m->indicator->kode)->values(),
                ];
            })
            ->sortBy(fn ($g) => $g['instrument']->nama)
            ->values();

        return view('livewire.mutu.standar-show', compact('availableDocuments', 'availableBuktiKatalog', 'picPelaksanaanStandar', 'allUnits', 'sasaranMutuTerkait', 'akreditasiTerkait'));
    }
}
