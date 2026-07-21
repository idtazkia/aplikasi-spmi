<?php

namespace App\Livewire\DampakTridarma;

use App\Models\DampakTridarma;
use App\Models\LkpsMetric;
use App\Models\LkpsMetricValue;
use App\Models\ProgramStudi;
use App\Models\TahunAkademik;
use App\Models\TracerAlumni;
use App\Models\UnitKerja;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

// Unit yang melakukan Tridarma (akademik). Unit pendukung tidak.


#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    /** Tipe unit yang melakukan Tridarma (akademik). */
    private const TIPE_AKADEMIK = ['program_studi', 'fakultas', 'universitas'];

    public ?int $filterTahun = null;
    public string $filterUnit = '';

    public bool $showModal = false;
    public ?int $editingId = null;
    public ?int $form_tahun = null;
    public ?int $form_unit = null;
    public string $dampak_pendidikan = '';
    public string $dampak_penelitian = '';
    public string $dampak_pkm = '';
    public string $keterkaitan_spmi = '';

    public bool $showDeleteModal = false;
    public ?int $deletingId = null;
    public string $deletingName = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('monev.view'), 403);
        $this->filterTahun = TahunAkademik::where('is_aktif', true)->value('id')
            ?? TahunAkademik::orderByDesc('tahun_mulai')->value('id');
    }

    public function updatingFilterTahun(): void { $this->resetPage(); }
    public function updatingFilterUnit(): void { $this->resetPage(); }

    private function bisaKelola(?int $unitId): bool
    {
        return auth()->user()->canManageMonevUnit($unitId);
    }

    public function openCreate(): void
    {
        $this->reset('editingId', 'dampak_pendidikan', 'dampak_penelitian', 'dampak_pkm', 'keterkaitan_spmi');
        $this->resetValidation();
        $this->form_tahun = $this->filterTahun;
        $this->form_unit = auth()->user()->activeUnitId();
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $d = DampakTridarma::findOrFail($id);
        abort_unless($this->bisaKelola($d->unit_kerja_id), 403);
        $this->resetValidation();
        $this->editingId = $id;
        $this->form_tahun = $d->tahun_akademik_id;
        $this->form_unit = $d->unit_kerja_id;
        $this->dampak_pendidikan = $d->dampak_pendidikan ?? '';
        $this->dampak_penelitian = $d->dampak_penelitian ?? '';
        $this->dampak_pkm = $d->dampak_pkm ?? '';
        $this->keterkaitan_spmi = $d->keterkaitan_spmi ?? '';
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->validate([
            'form_tahun'        => 'required|exists:tahun_akademiks,id',
            'form_unit'         => 'required|exists:unit_kerjas,id',
            'dampak_pendidikan' => 'nullable|string|max:8000',
            'dampak_penelitian' => 'nullable|string|max:8000',
            'dampak_pkm'        => 'nullable|string|max:8000',
            'keterkaitan_spmi'  => 'nullable|string|max:8000',
        ], [], [
            'form_tahun' => 'tahun akademik', 'form_unit' => 'unit',
        ]);

        abort_unless($this->bisaKelola($this->form_unit), 403);

        // Satu laporan per unit per tahun akademik.
        $dup = DampakTridarma::where('tahun_akademik_id', $this->form_tahun)
            ->where('unit_kerja_id', $this->form_unit)
            ->when($this->editingId, fn ($q) => $q->where('id', '!=', $this->editingId))
            ->exists();
        if ($dup) {
            $this->addError('form_unit', 'Sudah ada laporan Dampak Tridarma untuk unit & tahun akademik ini.');
            return;
        }

        $data = [
            'tahun_akademik_id' => $this->form_tahun,
            'unit_kerja_id'     => $this->form_unit,
            'dampak_pendidikan' => $this->dampak_pendidikan ?: null,
            'dampak_penelitian' => $this->dampak_penelitian ?: null,
            'dampak_pkm'        => $this->dampak_pkm ?: null,
            'keterkaitan_spmi'  => $this->keterkaitan_spmi ?: null,
        ];

        if ($this->editingId) {
            DampakTridarma::findOrFail($this->editingId)->update($data);
            session()->flash('success', 'Laporan Dampak Tridarma diperbarui.');
        } else {
            $data['created_by'] = auth()->id();
            DampakTridarma::create($data);
            session()->flash('success', 'Laporan Dampak Tridarma ditambahkan.');
        }

        $this->showModal = false;
    }

    public function confirmDelete(int $id): void
    {
        $d = DampakTridarma::with(['unitKerja', 'tahunAkademik'])->findOrFail($id);
        abort_unless($this->bisaKelola($d->unit_kerja_id), 403);
        $this->deletingId = $id;
        $this->deletingName = ($d->unitKerja?->nama_unit ?? '-') . ' — ' . ($d->tahunAkademik?->nama ?? '-');
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        $d = DampakTridarma::findOrFail($this->deletingId);
        abort_unless($this->bisaKelola($d->unit_kerja_id), 403);
        $d->delete();
        session()->flash('success', 'Laporan Dampak Tridarma dihapus.');
        $this->showDeleteModal = false;
    }

    /**
     * Data pendukung otomatis (dari LKPS & Tracer) untuk unit akademik terpilih.
     * Prodi = langsung; fakultas = agregat prodi anaknya; universitas = semua prodi.
     */
    private function hitungDataPendukung(?int $unitId, ?int $tahunId): ?array
    {
        if (! $unitId || ! $tahunId) return null;
        $unit = UnitKerja::find($unitId);
        $prodiIds = match ($unit?->tipe_unit) {
            'program_studi' => ProgramStudi::where('unit_kerja_id', $unitId)->pluck('id')->all(),
            'fakultas'      => ProgramStudi::whereIn('unit_kerja_id', UnitKerja::where('parent_id', $unitId)->pluck('id'))->pluck('id')->all(),
            'universitas'   => ProgramStudi::pluck('id')->all(),
            default         => [],
        };
        if (empty($prodiIds)) {
            return ['akademik' => false];
        }

        $kodeId = LkpsMetric::whereIn('kode', ['JML_PUBLIKASI', 'JML_PENELITIAN', 'JML_PKM'])->pluck('id', 'kode');
        $sum = fn ($kode) => (float) LkpsMetricValue::whereIn('program_studi_id', $prodiIds)
            ->where('tahun_akademik_id', $tahunId)
            ->where('lkps_metric_id', $kodeId[$kode] ?? 0)->sum('nilai');

        $alumniQ = TracerAlumni::whereIn('program_studi_id', $prodiIds);
        $totalAlumni = (clone $alumniQ)->count();
        $bekerja = (clone $alumniQ)->whereIn('status_pekerjaan', ['bekerja', 'wirausaha'])->count();

        return [
            'akademik'    => true,
            'publikasi'   => $sum('JML_PUBLIKASI'),
            'penelitian'  => $sum('JML_PENELITIAN'),
            'pkm'         => $sum('JML_PKM'),
            'alumni'      => $totalAlumni,
            'bekerja_pct' => $totalAlumni > 0 ? round($bekerja / $totalAlumni * 100) : null,
        ];
    }

    public function render(): \Illuminate\View\View
    {
        $scope = auth()->user()->accessibleUnitIds();

        $items = DampakTridarma::with(['tahunAkademik', 'unitKerja', 'creator'])
            ->when($this->filterTahun, fn ($q) => $q->where('tahun_akademik_id', $this->filterTahun))
            ->when($this->filterUnit !== '', fn ($q) => $q->where('unit_kerja_id', $this->filterUnit))
            ->when($scope !== null, fn ($q) => $q->whereIn('unit_kerja_id', $scope ?? []))
            ->latest('id')->paginate(15);

        $tahunList = TahunAkademik::orderByDesc('tahun_mulai')->get();
        // Hanya unit AKADEMIK (prodi/fakultas/universitas) — Tridarma tak berlaku untuk unit pendukung.
        $unitList = UnitKerja::where('is_active', true)
            ->whereIn('tipe_unit', self::TIPE_AKADEMIK)
            ->when($scope !== null, fn ($q) => $q->whereIn('id', $scope ?? []))
            ->orderBy('nama_unit')->get();

        $dataPendukung = $this->showModal ? $this->hitungDataPendukung($this->form_unit, $this->form_tahun) : null;

        return view('livewire.dampak-tridarma.index', compact('items', 'tahunList', 'unitList', 'dataPendukung'));
    }
}
