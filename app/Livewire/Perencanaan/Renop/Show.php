<?php

namespace App\Livewire\Perencanaan\Renop;

use Livewire\Component;
use Livewire\Attributes\Layout;
use App\Models\Renop;
use App\Models\SasaranMutu;
use App\Models\StandarIndikator;

#[Layout('layouts.app')]
class Show extends Component
{
    public Renop $renop;

    // Modal Program Kerja
    public bool $showPkModal   = false;
    public ?int $pkButirId     = null;
    public string $pkButirName = '';
    public array $pk_items     = [];   // [{nama, jadwal:[{tanggal,keterangan}]}]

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
     * Sinkronkan butir Renop dari Indikator Standar Mutu yang menjadi tanggung jawab
     * (PIC Pelaksanaan) unit ini. Butir baru dibuat untuk indikator yang belum ada;
     * target & strategi diwarisi dari indikator (read-only).
     */
    public function sinkronkanButir(): void
    {
        abort_unless($this->bisaKelola(), 403);
        $dibuat = $this->renop->generateButirDariIndikator();

        session()->flash('success', $dibuat > 0
            ? "$dibuat butir baru disinkronkan dari indikator Standar Mutu."
            : 'Semua indikator tanggung jawab unit ini sudah menjadi butir. Tidak ada yang baru.');
    }

    /**
     * Sinkronkan butir Renop dari Sasaran Strategis Renstra (Universitas + Fakultas induk)
     * yang menunjuk unit ini sebagai PIC. Program kerja diisi manual sama seperti butir Standar.
     */
    public function sinkronkanButirRenstra(): void
    {
        abort_unless($this->bisaKelola(), 403);
        $dibuat = $this->renop->generateButirDariSasaranStrategis();

        session()->flash('success', $dibuat > 0
            ? "$dibuat butir baru disinkronkan dari Sasaran Strategis Renstra."
            : 'Semua sasaran strategis tanggung jawab unit ini sudah menjadi butir. Tidak ada yang baru.');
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
        $assignedIndikatorIds = StandarIndikator::forPicUnit($unit)->pluck('id')->map(fn ($i) => (int) $i)->all();

        $butir = $this->renop->sasaranMutus()
            ->whereNotNull('standar_indikator_id')
            ->with(['standarIndikator.standarMutu', 'standarIndikator.picUnits', 'realizations'])
            ->get()
            ->sortBy(fn ($b) => sprintf('%s-%03d', $b->standarIndikator?->standarMutu?->nama ?? 'zzz', $b->standarIndikator?->urutan ?? 0))
            ->values();

        $grouped = $butir->groupBy(fn ($b) => $b->standarIndikator?->standarMutu?->nama ?? '— Tanpa Standar —');

        $butirIndikatorIds = $butir->pluck('standar_indikator_id')->map(fn ($i) => (int) $i)->all();
        $belumSinkron = count(array_diff($assignedIndikatorIds, $butirIndikatorIds));

        // Butir dari Sasaran Strategis Renstra (Universitas + Fakultas induk).
        $assignedSasaranIds = \App\Models\SasaranStrategis::whereIn(
                'renstra_id', $this->renop->renstraRelevan()->pluck('id')
            )
            ->whereHas('picUnits', fn ($q) => $q->where('unit_kerjas.id', $unit))
            ->pluck('id')->map(fn ($i) => (int) $i)->all();

        $butirRenstra = $this->renop->sasaranMutus()
            ->whereNotNull('sasaran_strategis_id')
            ->with(['sasaranStrategis.renstra'])
            ->get()
            ->sortBy(fn ($b) => sprintf('%s-%03d', $b->sasaranStrategis?->renstra?->nama ?? 'zzz', $b->sasaranStrategis?->urutan ?? 0))
            ->values();

        $groupedRenstra = $butirRenstra->groupBy(fn ($b) => $b->sasaranStrategis?->renstra?->nama ?? '— Tanpa Renstra —');

        $butirSasaranIds = $butirRenstra->pluck('sasaran_strategis_id')->map(fn ($i) => (int) $i)->all();
        $belumSinkronRenstra = count(array_diff($assignedSasaranIds, $butirSasaranIds));

        return view('livewire.perencanaan.renop.show', [
            'grouped'              => $grouped,
            'totalButir'           => $butir->count(),
            'assignedCount'        => count($assignedIndikatorIds),
            'belumSinkron'         => $belumSinkron,
            'groupedRenstra'       => $groupedRenstra,
            'totalButirRenstra'    => $butirRenstra->count(),
            'assignedCountRenstra' => count($assignedSasaranIds),
            'belumSinkronRenstra'  => $belumSinkronRenstra,
            'bisaKelola'           => $this->bisaKelola(),
        ]);
    }
}
