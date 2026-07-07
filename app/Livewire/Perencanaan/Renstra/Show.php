<?php

namespace App\Livewire\Perencanaan\Renstra;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use App\Models\Renstra;
use App\Models\SasaranStrategis;
use App\Models\Iku;
use App\Models\RoadmapInisiatif;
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
    public ?int   $pic_unit_id          = null;
    public int    $urutan               = 1;

    // IKU modal
    public bool $showIkuModal       = false;
    public bool $showIkuDeleteModal = false;
    public ?int $editingIkuId       = null;
    public ?int $deletingIkuId      = null;
    public string $deletingIkuName  = '';
    public string $iku_sasaran_id   = '';
    public string $nama_iku         = '';
    public string $formula          = '';
    public string $satuan           = '';
    public string $target           = '';
    public string $baseline         = '';
    public string $frekuensi        = 'tahunan';
    public int    $urutan_iku       = 1;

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
        $this->reset(['editingSasaranId', 'judul', 'deskripsi_ss', 'pic_unit_id']);
        $this->urutan = ($this->renstra->sasaranStrategis()->max('urutan') ?? 0) + 1;
        $this->showSasaranModal = true;
    }

    public function openSasaranEdit(int $id): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->resetValidation();
        $ss = SasaranStrategis::findOrFail($id);
        $this->editingSasaranId = $id;
        $this->judul            = $ss->judul;
        $this->deskripsi_ss     = $ss->deskripsi ?? '';
        $this->pic_unit_id      = $ss->pic_unit_id;
        $this->urutan           = $ss->urutan;
        $this->showSasaranModal = true;
    }

    public function saveSasaran(): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->validate([
            'judul'       => 'required|string|max:255',
            'pic_unit_id' => 'nullable|exists:unit_kerjas,id',
            'urutan'      => 'required|integer|min:1',
        ], [
            'judul.required' => 'Judul sasaran strategis wajib diisi.',
        ]);

        $data = [
            'renstra_id'  => $this->renstra->id,
            'judul'       => $this->judul,
            'deskripsi'   => $this->deskripsi_ss ?: null,
            'pic_unit_id' => $this->pic_unit_id,
            'urutan'      => $this->urutan,
        ];

        if ($this->editingSasaranId) {
            SasaranStrategis::findOrFail($this->editingSasaranId)->update($data);
            session()->flash('success', 'Sasaran strategis berhasil diperbarui.');
        } else {
            $data['created_by'] = auth()->id();
            SasaranStrategis::create($data);
            session()->flash('success', 'Sasaran strategis berhasil ditambahkan.');
        }

        $this->showSasaranModal = false;
        $this->reset(['editingSasaranId', 'judul', 'deskripsi_ss', 'pic_unit_id']);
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
        $this->reset(['editingIkuId', 'nama_iku', 'formula', 'satuan', 'target', 'baseline']);
        $this->iku_sasaran_id = $sasaranId ? (string) $sasaranId : '';
        $this->frekuensi      = 'tahunan';
        $this->urutan_iku     = 1;
        $this->showIkuModal   = true;
    }

    public function openIkuEdit(int $id): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->resetValidation();
        $iku = Iku::findOrFail($id);
        $this->editingIkuId   = $id;
        $this->iku_sasaran_id = (string) $iku->sasaran_strategis_id;
        $this->nama_iku       = $iku->nama;
        $this->formula        = $iku->formula ?? '';
        $this->satuan         = $iku->satuan ?? '';
        $this->target         = (string) ($iku->target ?? '');
        $this->baseline       = (string) ($iku->baseline ?? '');
        $this->frekuensi      = $iku->frekuensi ?? 'tahunan';
        $this->urutan_iku     = $iku->urutan;
        $this->showIkuModal   = true;
    }

    public function saveIku(): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->validate([
            'iku_sasaran_id' => 'required|exists:sasaran_strategis,id',
            'nama_iku'       => 'required|string|max:255',
            'target'         => 'required|numeric|min:0',
            'frekuensi'      => 'required|in:bulanan,triwulan,semesteran,tahunan',
            'urutan_iku'     => 'required|integer|min:1',
        ], [
            'iku_sasaran_id.required' => 'Sasaran strategis wajib dipilih.',
            'nama_iku.required'       => 'Nama IKU wajib diisi.',
            'target.required'         => 'Target wajib diisi.',
        ]);

        $data = [
            'sasaran_strategis_id' => (int) $this->iku_sasaran_id,
            'nama'       => $this->nama_iku,
            'formula'    => $this->formula ?: null,
            'satuan'     => $this->satuan ?: null,
            'target'     => $this->target,
            'baseline'   => $this->baseline ?: null,
            'frekuensi'  => $this->frekuensi,
            'urutan'     => $this->urutan_iku,
        ];

        if ($this->editingIkuId) {
            Iku::findOrFail($this->editingIkuId)->update($data);
            session()->flash('success', 'IKU berhasil diperbarui.');
        } else {
            $data['created_by'] = auth()->id();
            Iku::create($data);
            session()->flash('success', 'IKU berhasil ditambahkan.');
        }

        $this->showIkuModal = false;
        $this->reset(['editingIkuId', 'iku_sasaran_id', 'nama_iku', 'formula', 'satuan', 'target', 'baseline']);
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
            ->with(['picUnit', 'ikus', 'roadmapInisiatifs'])
            ->get();

        $unitKerjas = UnitKerja::where('is_active', true)->orderBy('nama_unit')->get();

        return view('livewire.perencanaan.renstra.show', compact('sasaranStrategis', 'unitKerjas'));
    }
}
