<?php

namespace App\Livewire\Monev\Pelaksanaan;

use App\Models\Document;
use App\Models\LkpsMetric;
use App\Models\LkpsMetricValue;
use App\Models\MonevPelaksanaan;
use App\Models\MonevPeriode;
use App\Models\ProgramStudi;
use App\Models\SasaranMutu;
use App\Models\StandarMutu;
use App\Models\TahunAkademik;
use App\Models\UnitKerja;
use App\Services\DocumentService;
use App\Services\Lkps\LkpsExportService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class Form extends Component
{
    use WithFileUploads;

    public ?MonevPelaksanaan $pelaksanaan = null;

    public ?int $monev_periode_id = null;
    public ?int $unit_kerja_id    = null;
    public ?int $standar_mutu_id  = null;
    public ?int $standar_indikator_id = null;
    public string $jenis_capaian  = 'kuantitatif';   // kuantitatif | dokumen | huruf
    public string $target_teks    = '';              // target dokumen (read-only, dari indikator)
    // Status pemenuhan DIPILIH MANUAL oleh petugas (4 kategori + belum dinilai), berlaku semua jenis capaian.
    // Angka capaian hanya pelengkap/pendukung, tidak menghitung status secara otomatis.
    public string $status_pilih   = 'belum_dinilai'; // memenuhi | melampaui | belum_memenuhi | menyimpang | belum_dinilai
    public string $target_huruf   = '';              // target huruf (read-only, dari indikator)
    public string $capaian_huruf  = '';              // capaian huruf yang dipilih auditi
    public string $indikator      = '';
    public ?string $tanggal_monev = null;
    public ?float $target         = null;
    public ?float $capaian        = null;
    public string $satuan         = '';
    public string $analisis       = '';
    public string $kendala        = '';
    public string $rencana_perbaikan = '';
    public array $bukti_files = [];        // bukti bisa lebih dari satu (unggah baru)
    public const BUKTI_TOTAL_MAX_KB = 30720;   // total maksimum semua bukti (30 MB)

    // Ambil dari pustaka Dokumen (referensi dokumen yang sudah ada)
    public array $pilihan_dokumen_ids = [];
    public bool $showDokumenPicker = false;
    public string $dokumenSearch = '';

    // Bukti berupa tautan website
    public array $bukti_links = [];
    public string $link_baru = '';

    // Sumber data LKPS (SISTER/PDDikti) — isi capaian otomatis + lampiran bukti
    public bool $showLkpsModal = false;
    public ?int $lkpsMetricId  = null;
    public array $lkpsBuktiSheets = [];   // tabel LKPS yang mau dilampirkan sbg bukti saat simpan

    public function mount(?MonevPelaksanaan $pelaksanaan = null): void
    {
        if ($pelaksanaan && $pelaksanaan->exists) {
            abort_unless(auth()->user()->canManageMonevUnit($pelaksanaan->unit_kerja_id), 403);
            $this->pelaksanaan = $pelaksanaan;
            $this->monev_periode_id  = $this->pelaksanaan->monev_periode_id;
            $this->unit_kerja_id     = $this->pelaksanaan->unit_kerja_id;
            $this->standar_mutu_id   = $this->pelaksanaan->standar_mutu_id;
            $this->standar_indikator_id = $this->pelaksanaan->standar_indikator_id;
            $this->jenis_capaian     = $this->pelaksanaan->jenis_capaian ?? 'kuantitatif';
            $this->target_teks       = $this->pelaksanaan->standarIndikator?->target_teks ?? '';
            $this->status_pilih      = $this->pelaksanaan->status_capaian ?: 'belum_dinilai';
            if ($this->jenis_capaian === 'huruf') {
                $this->target_huruf  = \App\Models\MonevPelaksanaan::hurufDariPoin($this->pelaksanaan->target) ?? '';
                $this->capaian_huruf = \App\Models\MonevPelaksanaan::hurufDariPoin($this->pelaksanaan->capaian) ?? '';
            }
            $this->indikator         = $this->pelaksanaan->indikator ?? '';
            $this->tanggal_monev     = $this->pelaksanaan->tanggal_monev?->format('Y-m-d');
            $this->target            = $this->pelaksanaan->target ? (float) $this->pelaksanaan->target : null;
            $this->capaian           = $this->pelaksanaan->capaian ? (float) $this->pelaksanaan->capaian : null;
            $this->satuan            = $this->pelaksanaan->satuan ?? '';
            $this->analisis          = $this->pelaksanaan->analisis ?? '';
            $this->kendala           = $this->pelaksanaan->kendala ?? '';
            $this->rencana_perbaikan = $this->pelaksanaan->rencana_perbaikan ?? '';
            $this->bukti_links       = $this->pelaksanaan->bukti_links ?? [];
        } else {
            $this->monev_periode_id = request('periode') ?: MonevPeriode::where('status', 'aktif')->value('id');
            $this->unit_kerja_id = request('unit') ?: auth()->user()->activeUnitId();
            $this->tanggal_monev = now()->format('Y-m-d');

            // Deep-link "Isi sekarang" dari monitoring: pra-pilih standar & indikator.
            if (request('standar')) {
                $this->standar_mutu_id = (int) request('standar');
            }
            if (request('indikator')) {
                $this->standar_indikator_id = (int) request('indikator');
                $this->updatedStandarIndikatorId($this->standar_indikator_id);   // tarik target/jenis dari indikator
            }
        }
    }

    public function updatedUnitKerjaId(): void
    {
        // Ganti unit → daftar standar (PIC Pelaksanaan) berubah; reset standar & indikator.
        $this->standar_mutu_id = null;
        $this->standar_indikator_id = null;
    }

    public function updatedStandarMutuId(): void
    {
        // Ganti standar → daftar indikator berubah; reset pilihan indikator.
        $this->standar_indikator_id = null;
    }

    public function updatedStandarIndikatorId($value): void
    {
        // Pilih indikator standar → tarik nama, target & satuan dari Penetapan (sumber tunggal).
        if (! $value) {
            return;
        }
        $ind = \App\Models\StandarIndikator::find($value);
        if ($ind) {
            $this->indikator = $ind->nama;
            $this->satuan = $ind->satuan ?? '';
            if ($ind->tipe_satuan === 'huruf') {
                $this->jenis_capaian = 'huruf';
                $this->target_huruf = strtoupper(trim((string) $ind->target_teks));
                $this->target = \App\Models\MonevPelaksanaan::poinHuruf($this->target_huruf);
                $this->capaian = null;
                $this->capaian_huruf = '';
                $this->target_teks = '';
            } elseif (($ind->jenis_capaian ?? 'kuantitatif') === 'dokumen') {
                $this->jenis_capaian = 'dokumen';
                $this->target_teks = $ind->target_teks ?? '';
                $this->target = null;
                $this->capaian = null;
            } else {
                $this->jenis_capaian = 'kuantitatif';
                $this->target_teks = '';
                $this->target = $ind->jenis_target === 'range'
                    ? ($ind->target_min !== null ? (float) $ind->target_min : null)
                    : ($ind->target !== null ? (float) $ind->target : null);
            }
        }
    }

    // ─── Bukti tautan website ───

    public function tambahLink(): void
    {
        $url = trim($this->link_baru);
        if ($url === '') return;
        // Lengkapi skema bila belum ada.
        if (! preg_match('~^https?://~i', $url)) {
            $url = 'https://' . $url;
        }
        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            $this->addError('link_baru', 'Tautan tidak valid.');
            return;
        }
        $this->resetErrorBag('link_baru');
        if (! in_array($url, $this->bukti_links, true)) {
            $this->bukti_links[] = $url;
        }
        $this->link_baru = '';
    }

    public function hapusLink(int $idx): void
    {
        unset($this->bukti_links[$idx]);
        $this->bukti_links = array_values($this->bukti_links);
    }

    // ─── Sumber data LKPS (SISTER/PDDikti) ───

    /** Unit pelapor saat ini levelnya program studi? Kalau ya, kembalikan prodinya. */
    private function lkpsProdi(): ?ProgramStudi
    {
        return $this->unit_kerja_id ? ProgramStudi::where('unit_kerja_id', $this->unit_kerja_id)->first() : null;
    }

    private function lkpsTs(): ?int
    {
        return MonevPeriode::find($this->monev_periode_id)?->tahunAkademik?->tahun_mulai;
    }

    /**
     * Edisi Pernyataan/Indikator yang dipakai periode Monev ini: periode TA 2026/2027
     * ke atas memakai edisi 2026 (konsolidasi butir instrumen akreditasi dari Excel),
     * periode lama tetap memakai edisi 2025 (hand-authored, dipakai sejak awal).
     * Data lama TIDAK dihapus — cuma tidak lagi ditawarkan sebagai pilihan baru.
     */
    private function edisiIndikatorTahun(): int
    {
        $tsMulai = MonevPeriode::find($this->monev_periode_id)?->tahunAkademik?->tahun_mulai;
        return ($tsMulai !== null && $tsMulai >= 2026) ? 2026 : 2025;
    }

    public function lkpsTersedia(): bool
    {
        $prodi = $this->lkpsProdi();
        return (bool) ($prodi && ! empty($prodi->id_prodi_pddikti) && $this->lkpsTs());
    }

    /** Daftar metrik LKPS + nilai live (TS periode ini) utk prodi unit pelapor — hanya yang terisi. */
    public function lkpsMetrikTersedia(): \Illuminate\Support\Collection
    {
        $prodi = $this->lkpsProdi();
        $ts = $this->lkpsTs();
        if (! $prodi || empty($prodi->id_prodi_pddikti) || ! $ts) return collect();

        $taId = TahunAkademik::where('semester', 'genap')->where('tahun_mulai', $ts)->value('id');
        if (! $taId) return collect();

        $nilai = LkpsMetricValue::where('program_studi_id', $prodi->id)
            ->where('tahun_akademik_id', $taId)
            ->pluck('nilai', 'lkps_metric_id');

        return LkpsMetric::where('is_active', true)->orderBy('urutan')->get()
            ->filter(fn ($m) => $nilai->has($m->id))
            ->map(fn ($m) => ['id' => $m->id, 'kode' => $m->kode, 'nama' => $m->nama, 'satuan' => $m->satuan, 'nilai' => (float) $nilai[$m->id]])
            ->values();
    }

    public function lkpsTablesTersedia(): array
    {
        $prodi = $this->lkpsProdi();
        if (! $prodi || empty($prodi->id_prodi_pddikti)) return [];
        return (new LkpsExportService($prodi, $this->lkpsTs()))->tables();
    }

    public function openLkpsModal(): void
    {
        abort_unless(auth()->user()->canManageMonevUnit($this->unit_kerja_id), 403);
        $this->lkpsMetricId = null;
        $this->lkpsBuktiSheets = [];
        $this->showLkpsModal = true;
    }

    /** Pilih satu metrik LKPS sbg sumber data — isi capaian+satuan otomatis (tetap bisa diedit manual). */
    public function pilihLkpsMetrik(int $metrikId): void
    {
        $metrik = $this->lkpsMetrikTersedia()->firstWhere('id', $metrikId);
        if (! $metrik) return;
        $this->lkpsMetricId = $metrikId;
        $this->jenis_capaian = 'kuantitatif';
        $this->capaian = $metrik['nilai'];
        if (! $this->satuan) $this->satuan = $metrik['satuan'];
        $this->showLkpsModal = false;
        session()->flash('success', 'Capaian diisi dari LKPS: ' . $metrik['nama'] . ' = ' . $metrik['nilai'] . '. Silakan periksa sebelum menyimpan.');
    }

    // ─── Ambil dari pustaka Dokumen ───

    public function openDokumenPicker(): void
    {
        $this->dokumenSearch = '';
        $this->showDokumenPicker = true;
    }

    public function toggleDokumenPilihan(int $docId): void
    {
        if (in_array($docId, $this->pilihan_dokumen_ids, true)) {
            $this->pilihan_dokumen_ids = array_values(array_diff($this->pilihan_dokumen_ids, [$docId]));
        } else {
            $this->pilihan_dokumen_ids[] = $docId;
        }
    }

    public function batalPilihanDokumen(int $docId): void
    {
        $this->pilihan_dokumen_ids = array_values(array_diff($this->pilihan_dokumen_ids, [$docId]));
    }

    /** Hapus satu bukti (saat edit). */
    public function deleteBukti(int $docId): void
    {
        abort_unless(auth()->user()->canManageMonevUnit($this->unit_kerja_id), 403);
        if (! $this->pelaksanaan) return;
        $doc = \App\Models\Document::where('id', $docId)
            ->where('kategori_type', MonevPelaksanaan::class)
            ->where('kategori_id', $this->pelaksanaan->id)
            ->where('tipe', 'bukti')->first();
        if (! $doc) return;
        // Bila ini yang jadi bukti_document_id utama, alihkan ke bukti lain (atau null).
        if ((int) $this->pelaksanaan->bukti_document_id === (int) $doc->id) {
            $other = $this->pelaksanaan->buktiDokumens()->where('documents.id', '!=', $doc->id)->first();
            $this->pelaksanaan->update(['bukti_document_id' => $other?->id]);
        }
        $doc->delete();
        $this->pelaksanaan->refresh();
        session()->flash('success', 'Bukti dihapus.');
    }

    public function save(DocumentService $service)
    {
        // Pengelola non-institusi selalu mengisi monev atas nama unitnya sendiri.
        $u = auth()->user();
        if (!$u->isInstitutionalManager()) {
            $this->unit_kerja_id = $u->activeUnitId();
        }
        abort_unless($u->canManageMonevUnit($this->unit_kerja_id), 403);

        // Unit hanya boleh melaporkan INDIKATOR yang unit-nya menjadi PIC EFEKTIF Pelaksanaan
        // (PIC khusus indikator, atau warisan PIC Pelaksanaan standar bila indikator tak di-override).
        if ($this->standar_indikator_id
            && ! \App\Models\StandarIndikator::whereKey($this->standar_indikator_id)
                ->forPicUnit((int) $this->unit_kerja_id)->exists()) {
            $this->addError('standar_indikator_id', 'Unit ini bukan PIC Pelaksanaan indikator tersebut, jadi tidak dapat melaporkan capaiannya.');
            return;
        }

        // Tolak pengisian GANDA hanya saat MEMBUAT BARU atau MENGUBAH indikator ke indikator lain
        // yang sudah terisi. Mengedit entri yang indikatornya TAK berubah tidak diblokir
        // (agar entri lama tetap bisa diperbarui walau ada duplikat warisan).
        $indikatorBerubah = ! $this->pelaksanaan?->exists
            || (int) $this->pelaksanaan->standar_indikator_id !== (int) $this->standar_indikator_id;
        if ($this->standar_indikator_id && $indikatorBerubah) {
            $sudahAda = MonevPelaksanaan::where('monev_periode_id', $this->monev_periode_id)
                ->where('unit_kerja_id', $this->unit_kerja_id)
                ->where('standar_indikator_id', $this->standar_indikator_id)
                ->when($this->pelaksanaan?->exists, fn ($q) => $q->where('id', '!=', $this->pelaksanaan->id))
                ->exists();
            if ($sudahAda) {
                $this->addError('standar_indikator_id', 'Indikator ini sudah pernah diisi catatan capaiannya pada periode ini. Edit entri yang ada, bukan membuat baru.');
                return;
            }
        }

        $this->validate([
            'monev_periode_id' => 'required|exists:monev_periodes,id',
            'unit_kerja_id'    => 'required|exists:unit_kerjas,id',
            'standar_mutu_id'  => 'nullable|exists:standar_mutus,id',
            'standar_indikator_id' => 'nullable|exists:standar_indikators,id',
            'indikator'        => 'required|string|max:500',
            'tanggal_monev'    => 'required|date',
            'target'           => 'nullable|numeric',
            'capaian'          => 'nullable|numeric',
            'satuan'           => 'nullable|string|max:50',
            'analisis'         => 'nullable|string|max:5000',
            'kendala'          => 'nullable|string|max:2000',
            'rencana_perbaikan' => 'nullable|string|max:2000',
            'bukti_files'      => 'nullable|array',
            'bukti_files.*'    => 'file|max:25600|mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg',
            'status_pilih'     => 'required|in:memenuhi,melampaui,belum_memenuhi,menyimpang,belum_dinilai',
            'capaian_huruf'    => 'nullable|in:A,B,C,D,E',
        ], [], ['bukti_files.*' => 'bukti']);

        // Batas TOTAL ukuran semua bukti yang diunggah kali ini.
        if (! empty($this->bukti_files)) {
            $totalKb = collect($this->bukti_files)->sum(fn ($f) => $f->getSize() / 1024);
            if ($totalKb > self::BUKTI_TOTAL_MAX_KB) {
                $this->addError('bukti_files', 'Total ukuran bukti ' . number_format($totalKb / 1024, 1) . ' MB melebihi batas ' . (self::BUKTI_TOTAL_MAX_KB / 1024) . ' MB. Untuk PDF, kompres dulu di ilovepdf.com/compress_pdf.');
                return;
            }
        }

        $dokumen = $this->jenis_capaian === 'dokumen';
        $huruf   = $this->jenis_capaian === 'huruf';
        // Nilai target & capaian sesuai jenis.
        $targetVal  = $huruf ? \App\Models\MonevPelaksanaan::poinHuruf($this->target_huruf) : ($dokumen ? null : $this->target);
        $capaianVal = $huruf ? \App\Models\MonevPelaksanaan::poinHuruf($this->capaian_huruf) : ($dokumen ? null : $this->capaian);
        $data = [
            'monev_periode_id'  => $this->monev_periode_id,
            'unit_kerja_id'     => $this->unit_kerja_id,
            'standar_mutu_id'   => $this->standar_mutu_id,
            'standar_indikator_id' => $this->standar_mutu_id ? $this->standar_indikator_id : null,
            'jenis_capaian'     => $this->jenis_capaian, // kuantitatif | dokumen | huruf
            'indikator'         => $this->indikator,
            'tanggal_monev'     => $this->tanggal_monev,
            'target'            => $targetVal,
            'capaian'           => $capaianVal,
            'status_capaian'    => $this->status_pilih, // dipilih manual oleh petugas (semua jenis capaian)
            'satuan'            => $this->satuan ?: null,
            'analisis'          => $this->analisis ?: null,
            'kendala'           => $this->kendala ?: null,
            'rencana_perbaikan' => $this->rencana_perbaikan ?: null,
            'bukti_links'       => ! empty($this->bukti_links) ? array_values($this->bukti_links) : null,
            'dilaporkan_oleh'   => auth()->id(),
            'dilaporkan_at'     => now(),
        ];

        $record = $this->pelaksanaan;
        if ($record) {
            $record->update($data);
        } else {
            $record = MonevPelaksanaan::create($data);
            $this->pelaksanaan = $record;
        }

        // Unggah bukti (bisa lebih dari satu) → tertaut ke record; bukti_document_id = bukti pertama (kompatibilitas).
        if (! empty($this->bukti_files)) {
            $firstId = $record->bukti_document_id;
            foreach ($this->bukti_files as $file) {
                $doc = $service->upload($file, [
                    'nama'          => 'Bukti Monev: ' . \Illuminate\Support\Str::limit($this->indikator, 50),
                    'tipe'          => 'bukti',
                    'unit_kerja_id' => $this->unit_kerja_id,
                    'status'        => 'approved',
                ], $record);
                $firstId = $firstId ?: $doc->id;
            }
            if ($firstId !== $record->bukti_document_id) {
                $record->update(['bukti_document_id' => $firstId]);
            }
            $this->bukti_files = [];
        }

        // Referensi dari pustaka Dokumen: buat baris bukti menunjuk file yang sama (file TIDAK digandakan).
        if (! empty($this->pilihan_dokumen_ids)) {
            $firstId = $record->bukti_document_id;
            foreach (\App\Models\Document::whereIn('id', $this->pilihan_dokumen_ids)->get() as $src) {
                $ref = \App\Models\Document::create([
                    'nama'          => $src->nama,
                    'nama_file'     => $src->nama_file,
                    'tipe'          => 'bukti',
                    'kategori_type' => MonevPelaksanaan::class,
                    'kategori_id'   => $record->id,
                    'unit_kerja_id' => $this->unit_kerja_id,
                    'file_path'     => $src->file_path,
                    'file_size'     => $src->file_size,
                    'mime_type'     => $src->mime_type,
                    'hash'          => $src->hash,
                    'versi'         => '1.0',
                    'status'        => 'approved',
                    'is_public'     => false,
                    'created_by'    => auth()->id(),
                ]);
                $firstId = $firstId ?: $ref->id;
            }
            if ($firstId !== $record->bukti_document_id) {
                $record->update(['bukti_document_id' => $firstId]);
            }
            $this->pilihan_dokumen_ids = [];
        }

        // Bukti dari LKPS (SISTER/PDDikti): generate PDF per tabel terpilih, lampirkan ke record ini.
        if (! empty($this->lkpsBuktiSheets)) {
            $prodi = $this->lkpsProdi();
            if ($prodi && ! empty($prodi->id_prodi_pddikti)) {
                $svc = new LkpsExportService($prodi, $this->lkpsTs());
                $semuaTabel = collect($svc->tables())->keyBy(fn ($t) => $t[0]);
                $dipilih = $semuaTabel->only($this->lkpsBuktiSheets)->values();
                if ($dipilih->isNotEmpty()) {
                    $tabel = $dipilih->map(fn ($t) => $svc->table($t[0]))->all();
                    $judulTabel = $dipilih->map(fn ($t) => $t[1])->implode('; ');

                    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('reports.lkps-evidence', compact('svc', 'prodi', 'tabel'))
                        ->setPaper('a4', 'landscape')->output();
                    $tmpPath = tempnam(sys_get_temp_dir(), 'lkps-monev-') . '.pdf';
                    file_put_contents($tmpPath, $pdf);
                    $file = new \Illuminate\Http\UploadedFile($tmpPath, "LKPS-{$prodi->kode}-TS{$svc->ts()}.pdf", 'application/pdf', null, true);

                    $doc = $service->upload($file, [
                        'nama'          => 'Bukti LKPS: ' . \Illuminate\Support\Str::limit($judulTabel, 80),
                        'tipe'          => 'bukti',
                        'unit_kerja_id' => $this->unit_kerja_id,
                        'status'        => 'approved',
                    ], $record);
                    if (! $record->bukti_document_id) {
                        $record->update(['bukti_document_id' => $doc->id]);
                    }
                    @unlink($tmpPath);
                }
            }
            $this->lkpsBuktiSheets = [];
        }

        session()->flash('success', $this->pelaksanaan ? 'Data monev diperbarui.' : 'Data monev disimpan.');
        return redirect()->route('monev.pelaksanaan.index', ['periode' => $this->monev_periode_id]);
    }

    public function render(): \Illuminate\View\View
    {
        $periodes = MonevPeriode::orderByDesc('tanggal_mulai')->get();
        $unitKerjas = UnitKerja::where('is_active', true)->orderBy('nama_unit')->get();
        if (!auth()->user()->isInstitutionalManager()) {
            $ids = array_map('intval', auth()->user()->accessibleUnitIds() ?? []);
            $unitKerjas = $unitKerjas->whereIn('id', $ids)->values();
        }
        // Edisi Pernyataan/Indikator sesuai tahun akademik periode Monev yang sedang diisi.
        $edisiTahun = $this->edisiIndikatorTahun();
        // Standar Mutu stabil yang punya ≥1 indikator dengan PIC EFEKTIF Pelaksanaan = unit pelapor.
        $standars = StandarMutu::query()
            ->when($this->unit_kerja_id, fn($q) => $q->whereHas('indikators', fn($i) => $i->where('tahun', $edisiTahun)->forPicUnit((int) $this->unit_kerja_id)))
            ->when(!$this->unit_kerja_id, fn($q) => $q->whereRaw('1=0'))
            ->orderBy('kategori')->orderBy('urutan')->get();
        // Hanya indikator standar terpilih (edisi sesuai periode) yang unit pelapor jadi PIC efektifnya.
        $indikators = ($this->standar_mutu_id && $this->unit_kerja_id)
            ? \App\Models\StandarIndikator::where('standar_mutu_id', $this->standar_mutu_id)
                ->where('tahun', $edisiTahun)
                ->forPicUnit((int) $this->unit_kerja_id)->orderBy('urutan')->get()
            : collect();
        // Pustaka dokumen untuk "Pilih dari Dokumen" (dokumen non-bukti yang sudah ada).
        // Datacenter dokumen — semua unit bisa mengambil (tanpa filter unit/tipe), sama seperti menu /dokumen.
        $dokumenLibrary = $this->showDokumenPicker
            ? \App\Models\Document::with('unitKerja')
                ->when($this->dokumenSearch, fn ($q) => $q->where(function ($qq) {
                    $qq->where('nama', 'like', "%{$this->dokumenSearch}%")->orWhere('no_dokumen', 'like', "%{$this->dokumenSearch}%");
                }))
                ->orderByDesc('id')->limit(80)->get()
            : collect();
        $pilihanDokumens = ! empty($this->pilihan_dokumen_ids)
            ? \App\Models\Document::whereIn('id', $this->pilihan_dokumen_ids)->get()
            : collect();

        // Butir Renop (SasaranMutu) yg merujuk Standar Mutu terpilih — konteks saja, bantu
        // petugas melihat program kerja Renop apa yg terkait standar yg sedang dinilai ini
        // (lihat RenopStandarMutuMappingSeeder; tak mempengaruhi isi/skor Monev).
        $renopTerkait = $this->standar_mutu_id
            ? SasaranMutu::where('standar_mutu_id', $this->standar_mutu_id)
                ->orWhereJsonContains('related_standar_mutu_ids', $this->standar_mutu_id)
                ->with('renop')
                ->get()
            : collect();

        // Indikator yang SUDAH diisi (punya catatan capaian) di periode & unit yang sama —
        // untuk diwarnai redup abu di daftar & ditolak agar tak ganda.
        $indikatorTerisi = ($this->monev_periode_id && $this->unit_kerja_id)
            ? MonevPelaksanaan::where('monev_periode_id', $this->monev_periode_id)
                ->where('unit_kerja_id', $this->unit_kerja_id)
                ->whereNotNull('standar_indikator_id')
                ->when($this->pelaksanaan?->exists, fn ($q) => $q->where('id', '!=', $this->pelaksanaan->id))
                ->pluck('standar_indikator_id')->map(fn ($v) => (int) $v)->all()
            : [];

        return view('livewire.monev.pelaksanaan.form', compact('periodes', 'unitKerjas', 'standars', 'indikators', 'dokumenLibrary', 'pilihanDokumens', 'indikatorTerisi', 'renopTerkait'));
    }
}
