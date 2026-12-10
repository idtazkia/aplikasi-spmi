<?php

namespace App\Livewire\Perencanaan\Renstra;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;
use App\Models\Renstra;
use App\Models\Rip;
use App\Models\UnitKerja;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public string $search       = '';
    public string $filterStatus = '';
    public string $filterRip    = '';
    public string $filterLevel  = '';   // '' | univ | fak
    public string $filterPeriode = '';  // '' | "2025-2029" (tahun_awal-tahun_akhir)

    public bool $showModal       = false;
    public bool $showDeleteModal = false;
    public ?int $editingId       = null;
    public ?int $deletingId      = null;
    public string $deletingName  = '';

    public string $jenis         = 'universitas'; // universitas | fakultas
    public ?int   $rip_id        = null;
    public ?int   $parent_renstra_id = null;      // Renstra Universitas induk (utk jenis fakultas)
    public ?int   $unit_kerja_id = null;
    public string $nama          = '';
    public string $tahun_awal    = '';
    public string $tahun_akhir   = '';
    public string $deskripsi     = '';
    public string $status        = 'draft';

    public function mount(): void
    {
        // Default: RIP, periode, & status Renstra Universitas yang sedang aktif — Renstra
        // lama/arsip (mis. Fakultas dgn Renstra "selesai" periode lampau, termasuk yang
        // kebetulan periodenya tumpang-tindih dgn yang aktif) disembunyikan dulu sampai
        // pengguna sengaja memilih "Semua RIP"/"Semua Periode"/"Semua Status".
        $activeUniv = Renstra::whereNull('parent_renstra_id')->where('status', 'aktif')
            ->orderByDesc('tahun_awal')->first();
        if ($activeUniv) {
            $this->filterRip     = (string) $activeUniv->rip_id;
            $this->filterPeriode = "{$activeUniv->tahun_awal}-{$activeUniv->tahun_akhir}";
        }
        $this->filterStatus = 'aktif';
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        abort_unless(auth()->user()->can('renstra.manage'), 403);
        $this->resetValidation();
        $this->reset(['editingId', 'rip_id', 'parent_renstra_id', 'unit_kerja_id', 'nama', 'tahun_awal', 'tahun_akhir', 'deskripsi']);
        $this->jenis  = 'universitas';
        $this->status = 'draft';
        $this->unit_kerja_id = auth()->user()->unit_kerja_id;
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $this->resetValidation();
        $r = Renstra::findOrFail($id);
        abort_unless(auth()->user()->canManageRenstraUnit($r->unit_kerja_id), 403);
        $this->editingId     = $id;
        $this->jenis         = $r->isFakultas() ? 'fakultas' : 'universitas';
        $this->rip_id        = $r->rip_id;
        $this->parent_renstra_id = $r->parent_renstra_id;
        $this->unit_kerja_id = $r->unit_kerja_id;
        $this->nama          = $r->nama;
        $this->tahun_awal    = (string) $r->tahun_awal;
        $this->tahun_akhir   = (string) $r->tahun_akhir;
        $this->deskripsi     = $r->deskripsi ?? '';
        $this->status        = $r->status;
        $this->showModal     = true;
    }

    public function save(): void
    {
        $u = auth()->user();
        if ($this->editingId) {
            abort_unless($u->canManageRenstraUnit(Renstra::findOrFail($this->editingId)->unit_kerja_id), 403);
        } else {
            abort_unless($u->can('renstra.manage'), 403);
        }
        // Pengelola non-institusi selalu atas nama unitnya sendiri.
        if (!$u->isInstitutionalManager()) {
            $this->unit_kerja_id = $u->unit_kerja_id;
        }

        $rules = [
            'jenis'         => 'required|in:universitas,fakultas',
            'unit_kerja_id' => 'required|exists:unit_kerjas,id',
            'nama'          => 'required|string|max:255',
            'tahun_awal'    => 'required|digits:4|integer|min:2000|max:2100',
            'tahun_akhir'   => 'required|digits:4|integer|min:2000|max:2100|gte:tahun_awal',
            'status'        => 'required|in:draft,aktif,selesai',
        ];
        // Renstra Universitas → wajib pilih RIP; Renstra Fakultas → wajib pilih Renstra Universitas induk.
        if ($this->jenis === 'fakultas') {
            $rules['parent_renstra_id'] = 'required|exists:renstras,id';
        } else {
            $rules['rip_id'] = 'required|exists:rips,id';
        }

        $this->validate($rules, [
            'rip_id.required'            => 'RIP wajib dipilih.',
            'parent_renstra_id.required' => 'Renstra Universitas induk wajib dipilih.',
            'unit_kerja_id.required'     => 'Unit kerja wajib dipilih.',
            'nama.required'              => 'Nama renstra wajib diisi.',
            'tahun_awal.required'        => 'Tahun awal wajib diisi.',
            'tahun_akhir.required'       => 'Tahun akhir wajib diisi.',
            'tahun_akhir.gte'            => 'Tahun akhir harus >= tahun awal.',
        ]);

        // Induk yang dipilih harus benar-benar Renstra Universitas (tak boleh Renstra Fakultas lain).
        if ($this->jenis === 'fakultas') {
            $parent = Renstra::find($this->parent_renstra_id);
            if (! $parent || $parent->parent_renstra_id) {
                $this->addError('parent_renstra_id', 'Induk harus Renstra Universitas (bukan Renstra Fakultas).');
                return;
            }
        }

        $data = [
            'rip_id'            => $this->jenis === 'universitas' ? $this->rip_id : null,
            'parent_renstra_id' => $this->jenis === 'fakultas' ? $this->parent_renstra_id : null,
            'unit_kerja_id'     => $this->unit_kerja_id,
            'nama'              => $this->nama,
            'tahun_awal'        => (int) $this->tahun_awal,
            'tahun_akhir'       => (int) $this->tahun_akhir,
            'deskripsi'         => $this->deskripsi ?: null,
            'status'            => $this->status,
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
        $this->reset(['editingId', 'rip_id', 'parent_renstra_id', 'unit_kerja_id', 'nama', 'tahun_awal', 'tahun_akhir', 'deskripsi']);
        $this->jenis  = 'universitas';
        $this->status = 'draft';
    }

    public function confirmDelete(int $id): void
    {
        $r = Renstra::withCount('renops')->findOrFail($id);
        abort_unless(auth()->user()->canManageRenstraUnit($r->unit_kerja_id), 403);
        if ($r->renops_count > 0) {
            session()->flash('error', 'Renstra tidak bisa dihapus karena masih memiliki Renop terkait.');
            return;
        }
        $this->deletingId   = $id;
        $this->deletingName = $r->nama;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        if ($this->deletingId) {
            $r = Renstra::findOrFail($this->deletingId);
            abort_unless(auth()->user()->canManageRenstraUnit($r->unit_kerja_id), 403);
            $r->delete();
            session()->flash('success', "Renstra \"{$this->deletingName}\" berhasil dihapus.");
        }
        $this->showDeleteModal = false;
        $this->deletingId = null;
    }

    public function render(): \Illuminate\View\View
    {
        $scopeUnits = auth()->user()->isInstitutionalManager() ? null : (auth()->user()->accessibleUnitIds() ?? []);

        // Semua renstra (tanpa filter level) untuk hitung chip jenjang; sedikit baris → get() + kelompokkan.
        $all = Renstra::with(['rip', 'unitKerja', 'parentRenstra:id,nama', 'sasaranStrategis.ikus:id,sasaran_strategis_id', 'sasaranStrategis.picUnits:id,nama_unit'])
            ->withCount(['sasaranStrategis', 'renops'])
            ->when($scopeUnits !== null, fn($q) => $q->whereIn('unit_kerja_id', $scopeUnits))
            ->when($this->search, fn($q) => $q->where(fn($w) => $w->where('nama', 'like', "%{$this->search}%")
                ->orWhereHas('unitKerja', fn($u) => $u->where('nama_unit', 'like', "%{$this->search}%"))))
            ->when($this->filterStatus, fn($q) => $q->where('status', $this->filterStatus))
            ->when($this->filterRip, fn($q) => $q->where(fn($w) => $w->where('rip_id', $this->filterRip)
                ->orWhereHas('parentRenstra', fn($p) => $p->where('rip_id', $this->filterRip))))
            ->when($this->filterPeriode, function ($q) {
                [$awal, $akhir] = explode('-', $this->filterPeriode);
                $q->where('tahun_awal', $awal)->where('tahun_akhir', $akhir);
            })
            ->orderByDesc('tahun_awal')->orderBy('nama')
            ->get();

        // Pilihan periode = kombinasi tahun_awal-tahun_akhir unik yang benar-benar ada.
        $periodeOptions = Renstra::when($scopeUnits !== null, fn($q) => $q->whereIn('unit_kerja_id', $scopeUnits))
            ->select('tahun_awal', 'tahun_akhir')->distinct()
            ->orderByDesc('tahun_awal')->get()
            ->map(fn($r) => "{$r->tahun_awal}-{$r->tahun_akhir}");

        $levelCounts = [
            'all'  => $all->count(),
            'univ' => $all->whereNull('parent_renstra_id')->count(),
            'fak'  => $all->whereNotNull('parent_renstra_id')->count(),
        ];
        $shown = match ($this->filterLevel) {
            'univ'  => $all->whereNull('parent_renstra_id'),
            'fak'   => $all->whereNotNull('parent_renstra_id'),
            default => $all,
        };
        $univRenstras = $shown->whereNull('parent_renstra_id')->values();
        $fakRenstras  = $shown->whereNotNull('parent_renstra_id')->values();

        $rips          = Rip::orderByDesc('tahun_awal')->get();
        // Renstra Universitas (induk teratas) = pilihan parent untuk Renstra Fakultas.
        $parentRenstraOptions = Renstra::whereNull('parent_renstra_id')->orderByDesc('tahun_awal')->get(['id', 'nama']);
        $unitKerjas    = UnitKerja::where('is_active', true)->orderBy('nama_unit')->get();
        if (!auth()->user()->isInstitutionalManager()) {
            $ids = array_map('intval', auth()->user()->accessibleUnitIds() ?? []);
            $unitKerjas = $unitKerjas->whereIn('id', $ids)->values();
        }
        // Hero = Renstra Universitas aktif (induk teratas) bila ada, jatuh ke renstra aktif mana pun.
        $renstraAktif  = Renstra::with(['rip', 'unitKerja', 'sasaranStrategis.ikus:id,sasaran_strategis_id'])
            ->withCount(['sasaranStrategis', 'renops'])
            ->when($scopeUnits !== null, fn($q) => $q->whereIn('unit_kerja_id', $scopeUnits))
            ->where('status', 'aktif')
            ->orderByRaw('parent_renstra_id is null desc')
            ->orderByDesc('tahun_awal')
            ->first();

        return view('livewire.perencanaan.renstra.index', compact(
            'univRenstras', 'fakRenstras', 'levelCounts', 'rips', 'parentRenstraOptions', 'unitKerjas', 'renstraAktif', 'periodeOptions'
        ));
    }
}
