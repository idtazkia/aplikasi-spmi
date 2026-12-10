<?php

namespace App\Livewire\VisiMisi;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use App\Models\VisiMisiDokumen;
use App\Models\VisiMisiPeriode;
use App\Models\UnitKerja;


#[Layout('layouts.app')]
class Index extends Component
{
    #[Url(as: 'periode')]
    public ?int $selectedPeriodeId = null;

    #[Url(as: 'unit')]
    public ?int $selectedUnitKerjaId = null;

    // Periode modal
    public bool $showPeriodeModal       = false;
    public bool $showPeriodeDeleteModal = false;
    public ?int $editingPeriodeId       = null;
    public ?int $deletingPeriodeId      = null;
    public string $deletingPeriodeNama  = '';
    public string $periodeNama          = '';
    public string $periodeTahunAwal     = '';
    public string $periodeTahunAkhir    = '';
    public string $periodeDeskripsi     = '';
    public bool   $periodeIsActive      = false;

    // Dokumen modal
    public bool   $showDokumenModal  = false;
    public bool   $showDeleteModal   = false;
    public ?int   $editingDokumenId  = null;
    public string $formVisi          = '';
    public string $formMisi          = '';
    public string $formTujuan        = '';
    public string $formNilai         = '';

    public function mount(): void
    {
        if (!$this->selectedPeriodeId) {
            $active = VisiMisiPeriode::where('is_active', true)->first();
            if ($active) {
                $this->selectedPeriodeId = $active->id;
            }
        }
        if (!$this->selectedUnitKerjaId) {
            // Non-institusi → default ke unitnya sendiri; institusi → universitas
            if (!auth()->user()->isInstitutionalManager() && auth()->user()->unit_kerja_id) {
                $this->selectedUnitKerjaId = auth()->user()->unit_kerja_id;
            } else {
                $this->selectedUnitKerjaId = UnitKerja::where('tipe_unit', 'universitas')->value('id');
            }
        }
    }

    public function selectPeriode(?int $id): void
    {
        $this->selectedPeriodeId = $id;
        $this->reset(['showDokumenModal', 'editingDokumenId', 'formVisi', 'formMisi', 'formTujuan', 'formNilai']);
    }

    public function selectUnit(int $id): void
    {
        // Non-institusi hanya boleh memilih unitnya sendiri
        if (!auth()->user()->isInstitutionalManager() && (int) $id !== (int) auth()->user()->unit_kerja_id) {
            abort(403);
        }
        $this->selectedUnitKerjaId = $id;
        $this->reset(['showDokumenModal', 'editingDokumenId', 'formVisi', 'formMisi', 'formTujuan', 'formNilai']);
    }

    // --- Periode CRUD ---

    public function openCreatePeriode(): void
    {
        abort_unless(auth()->user()->canManageVisiMisiPeriode(), 403);
        $this->resetValidation();
        $this->reset(['editingPeriodeId', 'periodeNama', 'periodeTahunAwal', 'periodeTahunAkhir', 'periodeDeskripsi']);
        $this->periodeIsActive = false;
        $this->showPeriodeModal = true;
    }

    public function openEditPeriode(int $id): void
    {
        abort_unless(auth()->user()->canManageVisiMisiPeriode(), 403);
        $this->resetValidation();
        $p = VisiMisiPeriode::findOrFail($id);
        $this->editingPeriodeId  = $id;
        $this->periodeNama       = $p->nama;
        $this->periodeTahunAwal  = (string) $p->tahun_awal;
        $this->periodeTahunAkhir = (string) $p->tahun_akhir;
        $this->periodeDeskripsi  = $p->deskripsi ?? '';
        $this->periodeIsActive   = (bool) $p->is_active;
        $this->showPeriodeModal  = true;
    }

    public function savePeriode(): void
    {
        abort_unless(auth()->user()->canManageVisiMisiPeriode(), 403);
        $this->validate([
            'periodeNama'       => 'required|string|max:255',
            'periodeTahunAwal'  => 'required|digits:4|integer|min:2000|max:2100',
            'periodeTahunAkhir' => 'required|digits:4|integer|min:2000|max:2100|gte:periodeTahunAwal',
        ], [
            'periodeNama.required'       => 'Nama periode wajib diisi.',
            'periodeTahunAwal.required'  => 'Tahun awal wajib diisi.',
            'periodeTahunAkhir.required' => 'Tahun akhir wajib diisi.',
            'periodeTahunAkhir.gte'      => 'Tahun akhir harus ≥ tahun awal.',
        ]);

        if ($this->periodeIsActive) {
            VisiMisiPeriode::where('id', '!=', $this->editingPeriodeId ?? 0)
                ->update(['is_active' => false]);
        }

        $uniId = UnitKerja::where('tipe_unit', 'universitas')->value('id');

        $data = [
            'unit_kerja_id' => $uniId,
            'nama'          => $this->periodeNama,
            'tahun_awal'    => (int) $this->periodeTahunAwal,
            'tahun_akhir'   => (int) $this->periodeTahunAkhir,
            'deskripsi'     => $this->periodeDeskripsi ?: null,
            'is_active'     => $this->periodeIsActive,
        ];

        if ($this->editingPeriodeId) {
            VisiMisiPeriode::findOrFail($this->editingPeriodeId)->update($data);
            session()->flash('success', "Periode \"{$this->periodeNama}\" berhasil diperbarui.");
        } else {
            $data['created_by'] = auth()->id();
            $periode = VisiMisiPeriode::create($data);
            $this->selectedPeriodeId = $periode->id;
            session()->flash('success', "Periode \"{$this->periodeNama}\" berhasil ditambahkan.");
        }

        $this->showPeriodeModal = false;
        $this->reset(['editingPeriodeId', 'periodeNama', 'periodeTahunAwal', 'periodeTahunAkhir', 'periodeDeskripsi']);
    }

    public function confirmDeletePeriode(int $id): void
    {
        abort_unless(auth()->user()->canManageVisiMisiPeriode(), 403);
        $p = VisiMisiPeriode::withCount('dokumens')->findOrFail($id);
        if ($p->dokumens_count > 0) {
            session()->flash('error', "Periode \"{$p->nama}\" tidak dapat dihapus karena masih memiliki dokumen.");
            return;
        }
        $this->deletingPeriodeId   = $id;
        $this->deletingPeriodeNama = $p->nama;
        $this->showPeriodeDeleteModal = true;
    }

    public function deletePeriode(): void
    {
        abort_unless(auth()->user()->canManageVisiMisiPeriode(), 403);
        if ($this->deletingPeriodeId) {
            VisiMisiPeriode::findOrFail($this->deletingPeriodeId)->delete();
            if ($this->selectedPeriodeId === $this->deletingPeriodeId) {
                $this->selectedPeriodeId = null;
            }
            session()->flash('success', 'Periode berhasil dihapus.');
        }
        $this->showPeriodeDeleteModal = false;
        $this->deletingPeriodeId = null;
    }

    // --- Dokumen CRUD ---

    public function openDokumen(): void
    {
        abort_unless(auth()->user()->canManageVisiMisiUnit($this->selectedUnitKerjaId), 403);
        $this->resetValidation();
        $dokumen = null;
        if ($this->selectedPeriodeId && $this->selectedUnitKerjaId) {
            $dokumen = VisiMisiDokumen::where('visi_misi_periode_id', $this->selectedPeriodeId)
                ->where('unit_kerja_id', $this->selectedUnitKerjaId)
                ->first();
        }

        $this->editingDokumenId = $dokumen?->id;
        $this->formVisi         = $dokumen?->visi ?? '';
        $this->formMisi         = $dokumen?->misi ?? '';
        $this->formTujuan       = $dokumen?->tujuan ?? '';
        $this->formNilai        = $dokumen?->nilai ?? '';
        $this->showDokumenModal = true;
    }

    public function saveDokumen(
        string $visi = '',
        string $misi = '',
        string $tujuan = '',
        string $nilai = ''
    ): void {
        abort_unless(auth()->user()->canManageVisiMisiUnit($this->selectedUnitKerjaId), 403);
        $this->formVisi   = \App\Support\RichText::clean($visi);
        $this->formMisi   = \App\Support\RichText::clean($misi);
        $this->formTujuan = \App\Support\RichText::clean($tujuan);
        $this->formNilai  = \App\Support\RichText::clean($nilai);

        $this->validate([
            'formVisi'   => 'nullable|string|max:50000',
            'formMisi'   => 'nullable|string|max:50000',
            'formTujuan' => 'nullable|string|max:50000',
            'formNilai'  => 'nullable|string|max:50000',
        ]);

        $data = [
            'visi'   => $this->formVisi ?: null,
            'misi'   => $this->formMisi ?: null,
            'tujuan' => $this->formTujuan ?: null,
            'nilai'  => $this->formNilai ?: null,
        ];

        if ($this->editingDokumenId) {
            VisiMisiDokumen::findOrFail($this->editingDokumenId)->update($data);
        } else {
            VisiMisiDokumen::create(array_merge($data, [
                'unit_kerja_id'        => $this->selectedUnitKerjaId,
                'visi_misi_periode_id' => $this->selectedPeriodeId,
                'created_by'           => auth()->id(),
            ]));
        }

        session()->flash('success', 'Dokumen visi misi berhasil disimpan.');
        $this->showDokumenModal = false;
        $this->reset(['editingDokumenId', 'formVisi', 'formMisi', 'formTujuan', 'formNilai']);
    }

    public function confirmDeleteDokumen(): void
    {
        abort_unless(auth()->user()->canManageVisiMisiUnit($this->selectedUnitKerjaId), 403);
        $this->showDeleteModal = true;
    }

    public function deleteDokumen(): void
    {
        abort_unless(auth()->user()->canManageVisiMisiUnit($this->selectedUnitKerjaId), 403);
        if ($this->selectedPeriodeId && $this->selectedUnitKerjaId) {
            VisiMisiDokumen::where('visi_misi_periode_id', $this->selectedPeriodeId)
                ->where('unit_kerja_id', $this->selectedUnitKerjaId)
                ->delete();
            session()->flash('success', 'Dokumen visi misi berhasil dihapus.');
        }
        $this->showDeleteModal = false;
    }

    public function render(): \Illuminate\View\View
    {
        $periodes = VisiMisiPeriode::withCount('dokumens')
            ->orderByDesc('is_active')
            ->orderByDesc('tahun_awal')
            ->get();

        $selectedPeriode = $this->selectedPeriodeId
            ? $periodes->firstWhere('id', $this->selectedPeriodeId)
            : null;

        // Unit tree: institusi → seluruh pohon; non-institusi → hanya unitnya sendiri.
        if (auth()->user()->isInstitutionalManager()) {
            $unitTree = UnitKerja::whereNull('parent_id')
                ->with(['children' => fn ($q) => $q->orderBy('urutan')->with('children')])
                ->orderBy('urutan')
                ->get();
        } else {
            $own = auth()->user()->unitKerja;
            $unitTree = $own ? collect([$own->setRelation('children', collect())]) : collect();
        }

        $selectedUnit = $this->selectedUnitKerjaId
            ? UnitKerja::find($this->selectedUnitKerjaId)
            : null;

        $dokumen = null;
        if ($this->selectedPeriodeId && $this->selectedUnitKerjaId) {
            $dokumen = VisiMisiDokumen::where('visi_misi_periode_id', $this->selectedPeriodeId)
                ->where('unit_kerja_id', $this->selectedUnitKerjaId)
                ->first();
        }

        // Which unit kerja IDs have a document in this periode?
        $unitWithDokumen = collect();
        if ($this->selectedPeriodeId) {
            $unitWithDokumen = VisiMisiDokumen::where('visi_misi_periode_id', $this->selectedPeriodeId)
                ->pluck('unit_kerja_id');
        }

        return view('livewire.visi-misi.index', compact(
            'periodes', 'selectedPeriode',
            'unitTree', 'selectedUnit',
            'dokumen', 'unitWithDokumen',
        ));
    }
}
