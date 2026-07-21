<?php

namespace App\Livewire\Perencanaan\Rip;

use Livewire\Component;
use Livewire\Attributes\Layout;
use App\Models\Rip;
use App\Models\RipFase;
use App\Models\Renstra;
use App\Models\UnitKerja;

#[Layout('layouts.app')]
class Show extends Component
{
    public Rip $rip;

    // Modal state
    public bool $showModal       = false;
    public bool $showDeleteModal = false;
    public ?int $editingId       = null;
    public ?int $deletingId      = null;
    public string $deletingName  = '';

    // Renstra form fields
    public string $nama        = '';
    public string $tahun_awal  = '';
    public string $tahun_akhir = '';
    public string $deskripsi   = '';
    public string $status      = 'draft';
    public ?int   $unit_kerja_id = null;

    // Fase modal state + form
    public bool $showFaseModal       = false;
    public bool $showDeleteFaseModal = false;
    public ?int $editingFaseId       = null;
    public ?int $deletingFaseId      = null;
    public string $deletingFaseName  = '';
    public ?int   $f_nomor       = null;
    public string $f_nama        = '';
    public string $f_tema        = '';
    public string $f_deskripsi   = '';
    public string $f_tahun_awal  = '';
    public string $f_tahun_akhir = '';
    public array  $f_arah        = [];   // arah strategis (baris teks)
    public array  $f_indikator   = [];   // target/indikator (baris teks)

    public function mount(Rip $rip): void
    {
        $this->rip = $rip;
    }

    /**
     * RIP adalah dokumen induk institusi; penjabaran Renstra dari halaman ini
     * hanya boleh dikelola pengelola institusi. Unit menyusun Renstra-nya sendiri
     * lewat modul Renstra (yang sudah di-scope per unit).
     */
    private function bisaKelola(): bool
    {
        return auth()->user()->isInstitutionalManager() && auth()->user()->can('renstra.manage');
    }

    public function openCreate(): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->resetValidation();
        $this->reset(['editingId', 'nama', 'tahun_awal', 'tahun_akhir', 'deskripsi']);
        $this->status        = 'draft';
        $this->unit_kerja_id = $this->rip->unit_kerja_id;
        $this->showModal     = true;
    }

    public function openEdit(int $id): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->resetValidation();
        $renstra = Renstra::findOrFail($id);
        $this->editingId      = $id;
        $this->nama           = $renstra->nama;
        $this->tahun_awal     = (string) $renstra->tahun_awal;
        $this->tahun_akhir    = (string) $renstra->tahun_akhir;
        $this->deskripsi      = $renstra->deskripsi ?? '';
        $this->status         = $renstra->status;
        $this->unit_kerja_id  = $renstra->unit_kerja_id;
        $this->showModal      = true;
    }

    public function save(): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->validate([
            'nama'        => 'required|string|max:255',
            'tahun_awal'  => 'required|digits:4|integer|min:2000|max:2100',
            'tahun_akhir' => 'required|digits:4|integer|min:2000|max:2100|gte:tahun_awal',
            'status'      => 'required|in:draft,aktif,selesai',
            'unit_kerja_id' => 'required|exists:unit_kerjas,id',
        ], [
            'nama.required'          => 'Nama Renstra wajib diisi.',
            'tahun_awal.required'    => 'Tahun awal wajib diisi.',
            'tahun_akhir.required'   => 'Tahun akhir wajib diisi.',
            'tahun_akhir.gte'        => 'Tahun akhir harus >= tahun awal.',
            'unit_kerja_id.required' => 'Unit kerja wajib dipilih.',
        ]);

        $data = [
            'rip_id'       => $this->rip->id,
            'nama'         => $this->nama,
            'tahun_awal'   => (int) $this->tahun_awal,
            'tahun_akhir'  => (int) $this->tahun_akhir,
            'deskripsi'    => $this->deskripsi ?: null,
            'status'       => $this->status,
            'unit_kerja_id' => $this->unit_kerja_id,
        ];

        if ($this->editingId) {
            Renstra::findOrFail($this->editingId)->update($data);
            session()->flash('success', "Renstra \"{$this->nama}\" berhasil diperbarui.");
        } else {
            $data['created_by'] = auth()->id();
            Renstra::create($data);
            session()->flash('success', "Renstra \"{$this->nama}\" berhasil ditambahkan.");
        }

        $this->showModal = false;
        $this->reset(['editingId', 'nama', 'tahun_awal', 'tahun_akhir', 'deskripsi']);
    }

    public function confirmDelete(int $id): void
    {
        abort_unless($this->bisaKelola(), 403);
        $renstra = Renstra::findOrFail($id);
        $this->deletingId   = $id;
        $this->deletingName = $renstra->nama;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        abort_unless($this->bisaKelola(), 403);
        if ($this->deletingId) {
            Renstra::findOrFail($this->deletingId)->delete();
            session()->flash('success', "Renstra \"{$this->deletingName}\" berhasil dihapus.");
        }
        $this->showDeleteModal = false;
        $this->deletingId = null;
    }

    // ─────────── CRUD Fase (Fase, Arah Strategis, Target) ───────────

    /** Fase adalah bagian dokumen induk RIP → hanya pengelola RIP institusi. */
    private function bisaKelolaFase(): bool
    {
        return auth()->user()->can('rip.manage');
    }

    /**
     * Normalisasi 1 item arah ke bentuk baku:
     *   ['arah'=>string, 'target'=>[string], 'justifikasi'=>[['referensi_id'=>int, 'catatan'=>string]]].
     * Menerima format LAMA (string biasa / tanpa justifikasi) maupun BARU.
     */
    private function normalArah($item): array
    {
        if (is_array($item)) {
            $t = array_values(array_map('strval', (array) ($item['target'] ?? [])));
            $j = [];
            foreach ((array) ($item['justifikasi'] ?? []) as $ju) {
                if (is_array($ju)) {
                    $rid = $ju['referensi_id'] ?? null;
                    $j[] = ['referensi_id' => $rid !== null ? (string) $rid : '', 'catatan' => (string) ($ju['catatan'] ?? '')];
                } elseif ($ju !== null && $ju !== '') {
                    $j[] = ['referensi_id' => (string) $ju, 'catatan' => ''];   // format lama: id polos
                }
            }
            return ['key' => $item['key'] ?? null, 'arah' => (string) ($item['arah'] ?? ''), 'target' => $t ?: [''], 'justifikasi' => $j];
        }
        return ['key' => null, 'arah' => (string) $item, 'target' => [''], 'justifikasi' => []];
    }

    public function openFaseCreate(): void
    {
        abort_unless($this->bisaKelolaFase(), 403);
        $this->resetValidation();
        $this->reset(['editingFaseId', 'f_nama', 'f_tema', 'f_deskripsi', 'f_tahun_awal', 'f_tahun_akhir']);
        $this->f_nomor     = (int) ($this->rip->fases()->max('nomor_fase') ?? 0) + 1;
        $this->f_arah      = [['arah' => '', 'target' => [''], 'justifikasi' => []]];
        $this->f_indikator = [''];
        $this->showFaseModal = true;
    }

    public function openFaseEdit(int $id): void
    {
        abort_unless($this->bisaKelolaFase(), 403);
        $this->resetValidation();
        $f = RipFase::where('rip_id', $this->rip->id)->findOrFail($id);
        $this->editingFaseId = $f->id;
        $this->f_nomor       = $f->nomor_fase;
        $this->f_nama        = $f->nama;
        $this->f_tema        = $f->tema ?? '';
        $this->f_deskripsi   = $f->deskripsi ?? '';
        $this->f_tahun_awal  = (string) $f->tahun_awal;
        $this->f_tahun_akhir = (string) $f->tahun_akhir;
        $this->f_arah        = ! empty($f->arah_strategis)
            ? array_values(array_map(fn ($x) => $this->normalArah($x), $f->arah_strategis))
            : [['arah' => '', 'target' => [''], 'justifikasi' => []]];
        $this->f_indikator   = ! empty($f->indikator) ? array_values($f->indikator) : [''];
        $this->showFaseModal = true;
    }

    public function addArah(): void { $this->f_arah[] = ['arah' => '', 'target' => [''], 'justifikasi' => []]; }
    public function removeArah(int $i): void { unset($this->f_arah[$i]); $this->f_arah = array_values($this->f_arah); }
    public function addTarget(int $i): void { $this->f_arah[$i]['target'][] = ''; }
    public function removeTarget(int $i, int $j): void
    {
        unset($this->f_arah[$i]['target'][$j]);
        $this->f_arah[$i]['target'] = array_values($this->f_arah[$i]['target']);
    }
    public function addJustifikasi(int $i): void { $this->f_arah[$i]['justifikasi'][] = ['referensi_id' => '', 'catatan' => '']; }
    public function removeJustifikasi(int $i, int $k): void
    {
        unset($this->f_arah[$i]['justifikasi'][$k]);
        $this->f_arah[$i]['justifikasi'] = array_values($this->f_arah[$i]['justifikasi']);
    }
    public function addIndikator(): void { $this->f_indikator[] = ''; }
    public function removeIndikator(int $i): void { unset($this->f_indikator[$i]); $this->f_indikator = array_values($this->f_indikator); }

    public function saveFase(): void
    {
        abort_unless($this->bisaKelolaFase(), 403);
        $this->validate([
            'f_nomor'       => 'required|integer|min:1|max:99',
            'f_nama'        => 'required|string|max:255',
            'f_tema'        => 'nullable|string|max:255',
            'f_deskripsi'   => 'nullable|string|max:2000',
            'f_tahun_awal'  => 'required|digits:4|integer|min:2000|max:2100',
            'f_tahun_akhir' => 'required|digits:4|integer|min:2000|max:2100|gte:f_tahun_awal',
            'f_arah'              => 'array',
            'f_arah.*.arah'       => 'nullable|string|max:1000',
            'f_arah.*.target'     => 'array',
            'f_arah.*.target.*'   => 'nullable|string|max:1000',
            'f_arah.*.justifikasi'                 => 'array',
            'f_arah.*.justifikasi.*.referensi_id'  => 'nullable|integer|exists:master_referensis,id',
            'f_arah.*.justifikasi.*.catatan'       => 'nullable|string|max:500',
            'f_indikator'   => 'array',
            'f_indikator.*' => 'nullable|string|max:1000',
        ], [
            'f_nomor.required'       => 'Nomor fase wajib diisi.',
            'f_nama.required'        => 'Nama fase wajib diisi.',
            'f_tahun_awal.required'  => 'Tahun awal wajib diisi.',
            'f_tahun_akhir.required' => 'Tahun akhir wajib diisi.',
            'f_tahun_akhir.gte'      => 'Tahun akhir harus ≥ tahun awal.',
        ]);

        $bersih = fn (array $arr) => array_values(array_filter(array_map('trim', $arr), fn ($v) => $v !== ''));

        // Arah strategis + target bersarang: buang arah kosong; tiap arah simpan target non-kosong.
        $arahBersih = [];
        foreach ($this->f_arah as $item) {
            $arah = trim((string) ($item['arah'] ?? ''));
            if ($arah === '') continue;
            // Justifikasi (opsional): simpan hanya yang punya referensi_id; catatan opsional.
            $just = [];
            foreach ((array) ($item['justifikasi'] ?? []) as $ju) {
                $rid = $ju['referensi_id'] ?? null;
                if ($rid === null || $rid === '') continue;
                $cat = trim((string) ($ju['catatan'] ?? ''));
                $just[] = ['referensi_id' => (int) $rid, 'catatan' => $cat !== '' ? $cat : null];
            }
            $arahBersih[] = [
                'key'         => $item['key'] ?: (string) \Illuminate\Support\Str::uuid(),  // kunci stabil (dipakai tautan Renstra)
                'arah'        => $arah,
                'target'      => $bersih((array) ($item['target'] ?? [])),
                'justifikasi' => $just,
            ];
        }

        $data = [
            'rip_id'         => $this->rip->id,
            'nomor_fase'     => (int) $this->f_nomor,
            'nama'           => $this->f_nama,
            'tema'           => $this->f_tema ?: null,
            'deskripsi'      => $this->f_deskripsi ?: null,
            'tahun_awal'     => (int) $this->f_tahun_awal,
            'tahun_akhir'    => (int) $this->f_tahun_akhir,
            'arah_strategis' => $arahBersih,
            'indikator'      => $bersih($this->f_indikator),
        ];

        if ($this->editingFaseId) {
            RipFase::where('rip_id', $this->rip->id)->findOrFail($this->editingFaseId)->update($data);
            session()->flash('success', "Fase \"{$this->f_nama}\" berhasil diperbarui.");
        } else {
            RipFase::create($data);
            session()->flash('success', "Fase \"{$this->f_nama}\" berhasil ditambahkan.");
        }

        $this->showFaseModal = false;
    }

    public function confirmDeleteFase(int $id): void
    {
        abort_unless($this->bisaKelolaFase(), 403);
        $f = RipFase::where('rip_id', $this->rip->id)->findOrFail($id);
        $this->deletingFaseId   = $id;
        $this->deletingFaseName = $f->nama;
        $this->showDeleteFaseModal = true;
    }

    public function deleteFase(): void
    {
        abort_unless($this->bisaKelolaFase(), 403);
        if ($this->deletingFaseId) {
            RipFase::where('rip_id', $this->rip->id)->findOrFail($this->deletingFaseId)->delete();
            session()->flash('success', "Fase \"{$this->deletingFaseName}\" berhasil dihapus.");
        }
        $this->showDeleteFaseModal = false;
        $this->deletingFaseId = null;
    }

    public function render(): \Illuminate\View\View
    {
        $renstras   = $this->rip->renstras()->with('unitKerja')->get();
        $unitKerjas = UnitKerja::orderBy('nama_unit')->get();
        $fases      = $this->rip->fases()->orderBy('nomor_fase')->get();

        // Master Referensi untuk dropdown justifikasi (form) & resolusi tautan (kartu).
        $referensiOptions = \App\Models\MasterReferensi::orderBy('judul')->get(['id', 'judul', 'jenis']);
        $referensiMap     = \App\Models\MasterReferensi::with('document')->get()->keyBy('id');

        return view('livewire.perencanaan.rip.show', compact(
            'renstras', 'unitKerjas', 'fases', 'referensiOptions', 'referensiMap'
        ));
    }
}
