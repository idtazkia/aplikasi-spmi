<?php

namespace App\Livewire\Ami\Laporan;

use App\Models\AmiChecklist;
use App\Models\AmiJadwal;
use App\Models\AmiLaporanAuditi;
use App\Models\AmiPeriode;
use App\Models\AmiTemuan;
use App\Models\UnitKerja;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Pengisian narasi Laporan AMI (jilid): Kesimpulan Umum periode + per-auditi
 * (Temuan Positif & Kesimpulan Audit). Sumber narasi untuk generator laporan jilid.
 */
#[Layout('layouts.app')]
class Narasi extends Component
{
    public ?int $periodeId = null;
    public string $kesimpulan_umum = '';

    /** narasi[unitId] = ['temuan_positif' => '', 'kesimpulan_audit' => ''] */
    public array $narasi = [];

    public function mount(): void
    {
        // Pengelola (LPM/admin) ATAU Ketua Tim auditor boleh menulis narasi/kesimpulan audit.
        abort_unless(auth()->user()->can('ami.view') || auth()->user()->isKetuaAuditor(), 403);
        $this->periodeId = AmiPeriode::where('status', 'aktif')->orderByDesc('tanggal_mulai')->value('id')
            ?? AmiPeriode::orderByDesc('tanggal_mulai')->value('id');
        $this->muat();
    }

    /** Boleh mengelola Kesimpulan Umum periode (level institusi) — hanya pengelola. */
    private function bisaKesimpulanUmum(): bool
    {
        return auth()->user()->can('ami.view');
    }

    public function updatedPeriodeId(): void
    {
        $this->muat();
    }

    private function muat(): void
    {
        $this->narasi = [];
        if (! $this->periodeId) { $this->kesimpulan_umum = ''; return; }

        $this->kesimpulan_umum = (string) AmiPeriode::whereKey($this->periodeId)->value('kesimpulan_umum');

        $existing = AmiLaporanAuditi::where('ami_periode_id', $this->periodeId)->get()->keyBy('auditi_unit_id');
        foreach ($this->auditiUnitIds() as $uid) {
            $row = $existing->get($uid);
            $this->narasi[$uid] = [
                'temuan_positif'   => $row?->temuan_positif ?? '',
                'kesimpulan_audit' => $row?->kesimpulan_audit ?? '',
            ];
        }
    }

    /**
     * id unit auditi (urut jadwal) pada periode terpilih.
     * Pengelola: semua unit auditi. Ketua tim: HANYA unit yang ia PIMPIN (lead) di periode ini.
     */
    private function auditiUnitIds(): array
    {
        if (! $this->periodeId) return [];
        $q = AmiJadwal::where('ami_periode_id', $this->periodeId)->whereNotNull('auditi_unit_id');
        if (! auth()->user()->can('ami.view')) {
            $auditorId = auth()->user()->auditor()->value('id');
            $q->where('lead_auditor_id', $auditorId);
        }
        return $q->orderBy('id')->pluck('auditi_unit_id')->unique()->values()->all();
    }

    public function simpanKesimpulanUmum(): void
    {
        abort_unless($this->bisaKesimpulanUmum(), 403);
        $this->validate(['kesimpulan_umum' => 'nullable|string|max:20000']);
        AmiPeriode::whereKey($this->periodeId)->update(['kesimpulan_umum' => $this->kesimpulan_umum ?: null]);
        session()->flash('success', 'Kesimpulan Umum tersimpan.');
    }

    public function simpanAuditi(int $unitId): void
    {
        // Pengelola ATAU ketua tim; ketua hanya boleh unit yang ia pimpin (dalam lingkup auditiUnitIds).
        abort_unless(auth()->user()->can('ami.view') || auth()->user()->isKetuaAuditor(), 403);
        abort_unless(in_array($unitId, $this->auditiUnitIds(), true), 403);
        $data = $this->narasi[$unitId] ?? ['temuan_positif' => '', 'kesimpulan_audit' => ''];
        AmiLaporanAuditi::updateOrCreate(
            ['ami_periode_id' => $this->periodeId, 'auditi_unit_id' => $unitId],
            [
                'temuan_positif'   => ($data['temuan_positif'] ?? '') ?: null,
                'kesimpulan_audit' => ($data['kesimpulan_audit'] ?? '') ?: null,
                'created_by'       => auth()->id(),
            ]
        );
        $namaUnit = UnitKerja::whereKey($unitId)->value('nama_unit');
        $this->dispatch('narasi-tersimpan', unit: $namaUnit);
        session()->flash('success', "Narasi \"{$namaUnit}\" tersimpan.");
    }

    /**
     * Bangun SARAN narasi otomatis dari hasil audit (per unit auditi):
     * - Temuan Positif: butir checklist yang memenuhi/melampaui.
     * - Kesimpulan Audit: rekap temuan per kategori + tingkat pemenuhan checklist.
     * Return: [unitId => ['temuan_positif' => string, 'kesimpulan_audit' => string]]
     */
    public function hitungSaran(): array
    {
        $unitIds = $this->auditiUnitIds();
        if (empty($unitIds) || ! $this->periodeId) return [];

        $periodeNama = (string) AmiPeriode::whereKey($this->periodeId)->value('nama');
        $units = UnitKerja::whereIn('id', $unitIds)->pluck('nama_unit', 'id');

        // jadwal (id => unitId) pada periode & unit-unit ini
        $jadwals = AmiJadwal::where('ami_periode_id', $this->periodeId)
            ->whereIn('auditi_unit_id', $unitIds)->get(['id', 'auditi_unit_id']);
        $jadwalToUnit = $jadwals->pluck('auditi_unit_id', 'id');
        $jadwalIds = $jadwals->pluck('id')->all();

        $checks = empty($jadwalIds) ? collect()
            : AmiChecklist::whereIn('ami_jadwal_id', $jadwalIds)->with('standarIndikator:id,nama')->get()
                ->groupBy(fn ($c) => $jadwalToUnit[$c->ami_jadwal_id] ?? null);
        $tems = empty($jadwalIds) ? collect()
            : AmiTemuan::whereIn('ami_jadwal_id', $jadwalIds)->get(['id', 'ami_jadwal_id', 'kategori'])
                ->groupBy(fn ($t) => $jadwalToUnit[$t->ami_jadwal_id] ?? null);

        $katLabels = ['kts_major' => 'KTS Mayor', 'kts_minor' => 'KTS Minor', 'observasi' => 'Observasi', 'aoc' => 'AoC', 'ofi' => 'OFI'];
        $saran = [];
        foreach ($unitIds as $uid) {
            $nama = $units->get($uid, 'Unit');
            $uChecks = $checks->get($uid, collect());
            $uTems = $tems->get($uid, collect());

            // ── Temuan Positif ──
            $ok = $uChecks->whereIn('status_pemenuhan', ['memenuhi', 'melampaui']);
            $melampaui = $uChecks->where('status_pemenuhan', 'melampaui');
            if ($ok->isNotEmpty()) {
                $items = $ok->sortByDesc(fn ($c) => $c->status_pemenuhan === 'melampaui' ? 1 : 0)->take(6)
                    ->map(fn ($c) => '- ' . ($c->standarIndikator?->nama ?: Str::limit((string) $c->pertanyaan, 90))
                        . ($c->status_pemenuhan === 'melampaui' ? ' (melampaui target)' : ''))
                    ->implode("\n");
                $pos = "Berdasarkan hasil audit, {$nama} menunjukkan pemenuhan yang baik pada {$ok->count()} butir standar"
                    . ($melampaui->count() > 0 ? " ({$melampaui->count()} di antaranya melampaui target)" : '')
                    . ", antara lain:\n" . $items;
            } else {
                $pos = '';
            }

            // ── Kesimpulan Audit ──
            $dinilai = $uChecks->where('status_pemenuhan', '!=', 'belum_dinilai')->count();
            $pct = $dinilai > 0 ? (int) round($ok->count() / $dinilai * 100) : 0;
            $byKat = $uTems->groupBy('kategori')->map->count();
            $katStr = collect($katLabels)->map(fn ($lbl, $k) => ($byKat[$k] ?? 0) > 0 ? (($byKat[$k]) . ' ' . $lbl) : null)
                ->filter()->implode(', ');
            $temTotal = $uTems->count();
            $mayorMinor = ($byKat['kts_major'] ?? 0) + ($byKat['kts_minor'] ?? 0);

            $kes = "Audit terhadap {$nama} pada {$periodeNama} mencakup {$dinilai} butir yang dinilai dengan tingkat pemenuhan {$pct}%. ";
            $kes .= $temTotal > 0
                ? "Teridentifikasi {$temTotal} temuan" . ($katStr ? " ({$katStr})" : '') . '. '
                : 'Tidak ditemukan ketidaksesuaian yang signifikan. ';
            if ($mayorMinor > 0) {
                $kes .= 'Auditi perlu menindaklanjuti ketidaksesuaian (KTS) melalui Rencana Tindak Lanjut sesuai tenggat yang disepakati.';
            } elseif ($temTotal > 0) {
                $kes .= 'Temuan bersifat observasi/peluang perbaikan; auditi didorong menindaklanjutinya untuk peningkatan berkelanjutan.';
            } else {
                $kes .= 'Secara umum penerapan standar mutu sudah berjalan baik dan perlu dipertahankan.';
            }

            $saran[$uid] = ['temuan_positif' => $pos, 'kesimpulan_audit' => $kes];
        }

        return $saran;
    }

    /** Terapkan saran otomatis ke satu kolom narasi auditi. */
    public function pakaiSaran(int $unitId, string $field): void
    {
        abort_unless(auth()->user()->can('ami.view') || auth()->user()->isKetuaAuditor(), 403);
        abort_unless(in_array($field, ['temuan_positif', 'kesimpulan_audit'], true), 400);
        abort_unless(in_array($unitId, $this->auditiUnitIds(), true), 403);
        $saran = $this->hitungSaran();
        if (! empty($saran[$unitId][$field])) {
            $this->narasi[$unitId][$field] = $saran[$unitId][$field];
        }
    }

    public function render(): \Illuminate\View\View
    {
        $periodes = AmiPeriode::orderByDesc('tanggal_mulai')->get();
        $unitIds = $this->auditiUnitIds();
        $units = UnitKerja::whereIn('id', $unitIds)->get()->keyBy('id');
        // urutan sesuai jadwal
        $auditiList = collect($unitIds)->map(fn ($id) => $units->get($id))->filter()->values();

        $temuanCount = $this->periodeId
            ? AmiTemuan::whereHas('jadwal', fn ($q) => $q->where('ami_periode_id', $this->periodeId))
                ->get()->groupBy(fn ($t) => $t->jadwal?->auditi_unit_id)->map->count()
            : collect();

        $bisaKesimpulanUmum = $this->bisaKesimpulanUmum();
        $saran = $this->hitungSaran();

        $savedInfo = $this->periodeId
            ? AmiLaporanAuditi::where('ami_periode_id', $this->periodeId)
                ->whereIn('auditi_unit_id', $unitIds)->with('creator:id,nama_lengkap')->get()->keyBy('auditi_unit_id')
            : collect();

        return view('livewire.ami.laporan.narasi', compact('periodes', 'auditiList', 'temuanCount', 'bisaKesimpulanUmum', 'saran', 'savedInfo'));
    }
}
