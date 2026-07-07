<?php

namespace App\Livewire\Akreditasi\Lkps;

use App\Models\LkpsMetric;
use App\Models\LkpsMetricValue;
use App\Models\ProgramStudi;
use App\Models\TahunAkademik;
use App\Services\AkreditasiScoreService;
use App\Services\Pddikti\PddiktiSyncService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;

#[Layout('layouts.app')]
class DataMetrik extends Component
{
    use WithFileUploads;

    public ?int $prodiId = null;
    public ?int $taId = null;
    public array $nilai = []; // [metric_id => nilai]
    public $fileImport;
    public string $idProdiPddikti = '';

    public function mount(): void
    {
        $this->taId = TahunAkademik::aktif()?->id;
    }

    public function updatedProdiId(): void { $this->loadValues(); }
    public function updatedTaId(): void { $this->loadValues(); }

    /**
     * Rapikan format angka (pemisah ribuan) begitu sel selesai diisi.
     */
    public function updatedNilai($value, $key): void
    {
        $parsed = $this->parseAngka($value);
        $this->nilai[$key] = $parsed === null ? '' : $this->rapikanAngka($parsed);
    }

    private function loadValues(): void
    {
        $this->nilai = [];
        $this->idProdiPddikti = '';
        if ($this->prodiId) {
            $this->idProdiPddikti = (string) (ProgramStudi::find($this->prodiId)?->id_prodi_pddikti ?? '');
        }
        if (!$this->prodiId || !$this->taId) return;

        LkpsMetricValue::where('program_studi_id', $this->prodiId)
            ->where('tahun_akademik_id', $this->taId)
            ->each(fn ($v) => $this->nilai[(string) $v->lkps_metric_id] = $this->rapikanAngka($v->nilai));
    }

    /**
     * Format angka dengan pemisah ribuan (Indonesia): 11000000000 → "11.000.000.000",
     * 97 → "97", 3.75 → "3,75". Nol di belakang koma dibuang.
     */
    private function rapikanAngka(string|float|null $n): string
    {
        if ($n === null || $n === '') return '';
        $f = (float) $n;
        if (floor($f) === $f) {
            return number_format($f, 0, ',', '.');
        }
        $s = number_format($f, 4, ',', '.');     // "3,7500"
        return rtrim(rtrim($s, '0'), ',');        // "3,75"
    }

    /**
     * Kebalikannya: "11.000.000.000" → 11000000000.0 ; "3,75" → 3.75.
     */
    private function parseAngka(string|float|null $s): ?float
    {
        if ($s === null) return null;
        $s = trim((string) $s);
        if ($s === '') return null;
        $s = str_replace('.', '', $s);   // buang pemisah ribuan
        $s = str_replace(',', '.', $s);  // koma desimal → titik
        return is_numeric($s) ? (float) $s : null;
    }

    public function simpanIdPddikti(): void
    {
        if (!$this->prodiId) return;
        abort_unless(auth()->user()->canManageAkreditasiProdi($this->prodiId), 403);
        ProgramStudi::where('id', $this->prodiId)->update(['id_prodi_pddikti' => trim($this->idProdiPddikti) ?: null]);
        session()->flash('success', 'ID PDDikti prodi tersimpan.');
    }

    public function simpan(): void
    {
        abort_unless(auth()->user()->canManageAkreditasiProdi($this->prodiId), 403);
        if (!$this->prodiId || !$this->taId) {
            session()->flash('error', 'Pilih prodi dan tahun akademik dulu.');
            return;
        }

        foreach (LkpsMetric::where('is_active', true)->get() as $m) {
            $key = (string) $m->id;
            if (!isset($this->nilai[$key]) || trim((string) $this->nilai[$key]) === '') continue;

            $nilai = $this->parseAngka($this->nilai[$key]);
            if ($nilai === null) continue;

            LkpsMetricValue::updateOrCreate(
                ['lkps_metric_id' => $m->id, 'program_studi_id' => $this->prodiId, 'unit_kerja_id' => null, 'tahun_akademik_id' => $this->taId],
                ['nilai' => $nilai, 'sumber_input' => 'manual', 'created_by' => auth()->id()]
            );
        }
        $this->loadValues(); // tampilkan ulang dgn format rapi
        session()->flash('success', 'Data metrik LKPS tersimpan.');
    }

    public function sinkronPddikti(): void
    {
        if (!$this->prodiId || !$this->taId) {
            session()->flash('error', 'Pilih prodi dan tahun akademik dulu.');
            return;
        }
        if (!config('pddikti.enabled')) {
            session()->flash('error', 'Konektor PDDikti belum diaktifkan. Hubungi admin untuk mengisi kredensial Feeder di .env (PDDIKTI_ENABLED, BASE_URL, USERNAME, PASSWORD).');
            return;
        }

        $prodi = ProgramStudi::find($this->prodiId);
        $tahun = TahunAkademik::find($this->taId);
        $hasil = app(PddiktiSyncService::class)->syncProdi($prodi, $tahun);
        $this->loadValues();

        if ($hasil['error']) {
            session()->flash('error', 'Sinkron PDDikti: ' . $hasil['error']);
        } else {
            session()->flash('success', "Sinkron PDDikti selesai: {$hasil['diisi']} metrik diisi dari Feeder, {$hasil['dilewati']} dilewati.");
        }
    }

    public function sinkronSister(): void
    {
        if (!$this->prodiId || !$this->taId) {
            session()->flash('error', 'Pilih prodi dan tahun akademik dulu.');
            return;
        }
        if (!config('sister.enabled')) {
            session()->flash('error', 'Konektor SISTER belum diaktifkan. Isi kredensial WS di .env (SISTER_ENABLED, SISTER_BASE_URL, SISTER_USERNAME, SISTER_PASSWORD, SISTER_ID_PENGGUNA) dari Manajemen Akses SISTER PT.');
            return;
        }

        $prodi = ProgramStudi::find($this->prodiId);
        $tahun = TahunAkademik::find($this->taId);
        $hasil = app(\App\Services\Sister\SisterSyncService::class)->syncProdi($prodi, $tahun);
        $this->loadValues();

        if ($hasil['error']) {
            session()->flash('error', 'Sinkron SISTER: ' . $hasil['error']);
        } else {
            session()->flash('success', "Sinkron SISTER selesai: {$hasil['diisi']} metrik portofolio dosen (publikasi/penelitian/PkM) diisi.");
        }
    }

    public function sinkronSpmb(): void
    {
        if (!config('pmb.enabled')) {
            session()->flash('error', 'Konektor SPMB belum diaktifkan. Isi PMB_ENABLED & PMB_BASE_URL di .env.');
            return;
        }
        $hasil = app(\App\Services\Pmb\PmbSyncService::class)->sync();
        $this->loadValues();

        if ($hasil['error']) {
            session()->flash('error', 'Sinkron SPMB: ' . $hasil['error']);
        } else {
            $msg = "Sinkron SPMB selesai: {$hasil['diisi']} entri penerimaan (prodi×tahun) diisi.";
            if (!empty($hasil['tak_cocok'])) $msg .= ' Tak ter-map: ' . implode(', ', $hasil['tak_cocok']) . '.';
            session()->flash('success', $msg);
        }
    }

    public function hitungSkor(): void
    {
        abort_unless(auth()->user()->canManageAkreditasiProdi($this->prodiId), 403);
        if (!$this->prodiId || !$this->taId) {
            session()->flash('error', 'Pilih prodi dan tahun akademik dulu.');
            return;
        }
        $h = app(AkreditasiScoreService::class)->recomputeForProdi($this->prodiId, $this->taId);
        session()->flash('success', 'Skor dihitung ulang dari LKPS & PPEPP. ' . $h['pesan']);
    }

    public function unduhTemplate()
    {
        $metrik = LkpsMetric::where('is_active', true)->orderBy('urutan')->get();

        return response()->streamDownload(function () use ($metrik) {
            $writer = new Writer();
            $writer->openToFile('php://output');
            $writer->addRow(Row::fromValues(['kode_metrik', 'nama_metrik', 'satuan', 'nilai']));
            foreach ($metrik as $m) {
                $writer->addRow(Row::fromValues([$m->kode, $m->nama, $m->satuan, '']));
            }
            $writer->close();
        }, 'Template-LKPS.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function importExcel(): void
    {
        abort_unless(auth()->user()->canManageAkreditasiProdi($this->prodiId), 403);
        $this->validate(['fileImport' => 'required|file|mimes:xlsx,xls']);
        if (!$this->prodiId || !$this->taId) {
            session()->flash('error', 'Pilih prodi dan tahun akademik dulu sebelum impor.');
            return;
        }

        $path = $this->fileImport->getRealPath();
        $kodeToId = LkpsMetric::pluck('id', 'kode');

        $reader = new Reader();
        $reader->open($path);
        $imported = 0; $dilewati = 0; $baris = 0;

        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $baris++;
                if ($baris === 1) continue; // header
                $cells = $row->toArray();
                $kode = trim((string) ($cells[0] ?? ''));
                $nilaiRaw = $cells[3] ?? null; // kolom ke-4 = nilai
                if ($kode === '' || $nilaiRaw === null || $nilaiRaw === '') { $dilewati++; continue; }
                if (!isset($kodeToId[$kode])) { $dilewati++; continue; }

                LkpsMetricValue::updateOrCreate(
                    ['lkps_metric_id' => $kodeToId[$kode], 'program_studi_id' => $this->prodiId, 'unit_kerja_id' => null, 'tahun_akademik_id' => $this->taId],
                    ['nilai' => (float) $nilaiRaw, 'sumber_input' => 'import_excel', 'diimpor_at' => now(), 'created_by' => auth()->id()]
                );
                $imported++;
            }
            break; // sheet pertama saja
        }
        $reader->close();

        $this->reset('fileImport');
        $this->loadValues();
        session()->flash('success', "Impor selesai: {$imported} metrik masuk, {$dilewati} dilewati.");
    }

    public function render(): \Illuminate\View\View
    {
        $prodis = ProgramStudi::with('instrument')->where('is_active', true)->when(($ids = auth()->user()->accessibleProdiIds()) !== null, fn ($q) => $q->whereIn('id', $ids ?? []))->orderBy('nama')->get();
        $tahunAkademiks = TahunAkademik::orderByDesc('tahun_mulai')->get();
        $metrik = LkpsMetric::where('is_active', true)->orderBy('kategori')->orderBy('urutan')->get()->groupBy('kategori');
        $lembaga = $this->prodiId ? optional($prodis->firstWhere('id', $this->prodiId)?->instrument)->lembaga : null;

        return view('livewire.akreditasi.lkps.data-metrik', compact('prodis', 'tahunAkademiks', 'metrik', 'lembaga'));
    }
}
