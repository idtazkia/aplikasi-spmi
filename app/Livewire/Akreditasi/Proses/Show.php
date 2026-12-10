<?php

namespace App\Livewire\Akreditasi\Proses;

use App\Models\AkreditasiBuktiEvidence;
use App\Models\AkreditasiProses;
use App\Models\Document;
use App\Models\InstrumentIndicator;
use App\Models\LedSection;
use App\Models\LkpsTable;
use App\Services\DocumentService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class Show extends Component
{
    use WithFileUploads;

    public AkreditasiProses $proses;
    public string $activeTab = 'led'; // led | lkps | evidence | info

    // Tahap selector
    public bool $showTahapModal = false;
    public string $newTahap = '';

    // TS (Tahun Sekarang) editor
    public bool $showTsModal = false;
    public ?int $tsTahun = null;

    // LED section quick add
    public bool $showLedAddModal = false;
    public string $ledBab = '';
    public string $ledSubBab = '';
    public string $ledJudul = '';

    // LKPS quick add
    public bool $showLkpsAddModal = false;
    public string $lkpsNomor = '';
    public string $lkpsNama = '';
    public string $lkpsKeterangan = '';
    public bool $showImportDkpsModal = false;

    // Evidence upload
    public bool $showEvidenceModal = false;
    public ?int $evidenceIndicatorId = null;
    public string $evidenceDeskripsi = '';
    public $evidenceFile = null;

    // Evidence — generate otomatis dari tabel LKPS (SISTER/PDDikti)
    public bool $showEvidenceLkpsModal = false;
    public ?int $evidenceLkpsIndicatorId = null;
    public array $evidenceLkpsSheets = [];

    // Delete modals
    public bool $showDeleteLedModal = false;
    public ?int $deletingLedId = null;
    public bool $showDeleteLkpsModal = false;
    public ?int $deletingLkpsId = null;
    public bool $showDeleteEvidenceModal = false;
    public ?int $deletingEvidenceId = null;

    public function mount(AkreditasiProses $proses): void
    {
        $this->proses = $proses->load(['programStudi', 'instrument', 'koordinator']);
        $this->newTahap = $this->proses->tahap;
    }

    /** Boleh kelola isi proses akreditasi ini (LED/LKPS/evidence/tahap)? */
    private function bisaKelola(): bool
    {
        return auth()->user()->canManageAkreditasiProdi($this->proses->program_studi_id);
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
    }

    public function openTahapModal(): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->newTahap = $this->proses->tahap;
        $this->showTahapModal = true;
    }

    public function updateTahap(): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->validate([
            'newTahap' => 'required|in:persiapan,asesmen_kecukupan,asesmen_lapangan,hasil,selesai',
        ]);
        $this->proses->update(['tahap' => $this->newTahap]);
        $this->proses = $this->proses->fresh(['programStudi', 'instrument', 'koordinator']);
        session()->flash('success', 'Tahap akreditasi diperbarui.');
        $this->showTahapModal = false;
    }

    public function openTsModal(): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->tsTahun = $this->proses->ts_tahun ?? (int) (\App\Models\TahunAkademik::max('tahun_mulai') ?? now()->year);
        $this->showTsModal = true;
    }

    public function simpanTs(): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->validate(['tsTahun' => 'required|integer|min:2000|max:2100']);
        $this->proses->update(['ts_tahun' => $this->tsTahun]);
        $this->proses = $this->proses->fresh(['programStudi', 'instrument', 'koordinator']);
        session()->flash('success', 'TS (Tahun Sekarang) diperbarui.');
        $this->showTsModal = false;
    }

    // ── LED ──

    public function openLedAdd(): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->resetValidation();
        $this->reset(['ledBab', 'ledSubBab', 'ledJudul']);
        $this->showLedAddModal = true;
    }

    public function saveLed(): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->validate([
            'ledBab'   => 'required|string|max:20',
            'ledJudul' => 'required|string|max:255',
            'ledSubBab' => 'nullable|string|max:50',
        ]);

        $urutan = LedSection::where('akreditasi_proses_id', $this->proses->id)->max('urutan') ?? -1;
        LedSection::create([
            'akreditasi_proses_id' => $this->proses->id,
            'bab'                  => $this->ledBab,
            'sub_bab'              => $this->ledSubBab ?: null,
            'urutan'               => $urutan + 1,
            'judul'                => $this->ledJudul,
            'last_edited_by'       => auth()->id(),
            'last_edited_at'       => now(),
        ]);

        session()->flash('success', 'Bagian LED ditambahkan.');
        $this->showLedAddModal = false;
    }

    public function confirmDeleteLed(int $id): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->deletingLedId = $id;
        $this->showDeleteLedModal = true;
    }

    public function deleteLed(): void
    {
        abort_unless($this->bisaKelola(), 403);
        if ($this->deletingLedId) {
            LedSection::findOrFail($this->deletingLedId)->delete();
            session()->flash('success', 'Bagian LED dihapus.');
        }
        $this->showDeleteLedModal = false;
        $this->deletingLedId = null;
    }

    // ── LKPS ──

    public function openLkpsAdd(): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->resetValidation();
        $this->reset(['lkpsNomor', 'lkpsNama', 'lkpsKeterangan']);
        $this->showLkpsAddModal = true;
    }

    public function saveLkps(): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->validate([
            'lkpsNomor' => 'required|string|max:50',
            'lkpsNama'  => 'required|string|max:255',
        ]);

        LkpsTable::create([
            'akreditasi_proses_id' => $this->proses->id,
            'nomor_tabel'          => $this->lkpsNomor,
            'nama'                 => $this->lkpsNama,
            'keterangan'           => $this->lkpsKeterangan ?: null,
            'headers'              => [['nama' => 'Kolom 1', 'lebar' => 200], ['nama' => 'Kolom 2', 'lebar' => 200]],
            'data_baris'           => [],
            'last_edited_by'       => auth()->id(),
        ]);

        session()->flash('success', 'Tabel LKPS ditambahkan.');
        $this->showLkpsAddModal = false;
    }

    public function confirmDeleteLkps(int $id): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->deletingLkpsId = $id;
        $this->showDeleteLkpsModal = true;
    }

    public function deleteLkps(): void
    {
        abort_unless($this->bisaKelola(), 403);
        if ($this->deletingLkpsId) {
            LkpsTable::findOrFail($this->deletingLkpsId)->delete();
            session()->flash('success', 'Tabel LKPS dihapus.');
        }
        $this->showDeleteLkpsModal = false;
        $this->deletingLkpsId = null;
    }

    /** Impor dari DKPS cuma relevan utk instrumen LAMEMBA (satu-satunya yg punya LkpsExportService saat ini). */
    public function bisaImporDkps(): bool
    {
        return $this->proses->instrument?->kode === 'lamemba' && !empty($this->proses->programStudi->id_prodi_pddikti);
    }

    public function openImportDkps(): void
    {
        abort_unless($this->bisaKelola() && $this->bisaImporDkps(), 403);
        $this->showImportDkpsModal = true;
    }

    /**
     * Isi/timpa tabel LKPS proses ini dari DKPS (SISTER/PDDikti live) — nomor_tabel
     * dicocokkan ke kode sheet DKPS (mis. "1"→t1, "3a"→t3a). Tabel yg sudah ada
     * diupdate (headers+data_baris), yg belum ada dibuatkan baru. Dipakai sekali
     * per import — tidak otomatis sinkron ulang, supaya editan manual pasca-impor
     * tak tiba-tiba tertimpa di luar sepengetahuan pengguna.
     */
    public function importDariDkps(): void
    {
        abort_unless($this->bisaKelola() && $this->bisaImporDkps(), 403);

        $svc = new \App\Services\Lkps\LkpsExportService($this->proses->programStudi, $this->proses->ts_tahun);
        $diisi = 0;
        $nomorAktif = [];
        foreach ($svc->tables() as [$sheet, , , ]) {
            $data = $svc->table($sheet);
            $nomorTabel = ltrim($sheet, 't');
            $nomorAktif[] = $nomorTabel;
            $headers = collect($data['cols'])->map(fn ($c) => ['nama' => $c, 'lebar' => 150])->all();

            LkpsTable::updateOrCreate(
                ['akreditasi_proses_id' => $this->proses->id, 'nomor_tabel' => $nomorTabel],
                [
                    'nama'           => $data['title'],
                    'keterangan'     => 'Diimpor dari DKPS (' . $data['sumber'] . ') · TS ' . $svc->tsLabel($svc->ts()),
                    'headers'        => $headers,
                    'data_baris'     => $data['rows'],
                    'last_edited_by' => auth()->id(),
                ]
            );
            $diisi++;
        }

        // Bersihkan tabel bekas impor DKPS yang sudah tak relevan (mis. jenjang/revisi format
        // berubah sejak impor terakhir) — tandai via keterangan, JANGAN sentuh tabel buatan manual.
        $dihapus = LkpsTable::where('akreditasi_proses_id', $this->proses->id)
            ->where('keterangan', 'like', 'Diimpor dari DKPS%')
            ->whereNotIn('nomor_tabel', $nomorAktif)
            ->delete();

        $this->showImportDkpsModal = false;
        $pesan = "Impor DKPS selesai — {$diisi} tabel LKPS diisi/diperbarui (TS {$svc->tsLabel($svc->ts())}).";
        if ($dihapus > 0) $pesan .= " {$dihapus} tabel lama yang sudah tak relevan dibersihkan.";
        session()->flash('success', $pesan);
    }

    // ── Evidence ──

    public function openEvidenceUpload(?int $indicatorId = null): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->resetValidation();
        $this->reset(['evidenceIndicatorId', 'evidenceDeskripsi', 'evidenceFile']);
        $this->evidenceIndicatorId = $indicatorId;
        $this->showEvidenceModal = true;
    }

    public function saveEvidence(DocumentService $service): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->validate([
            'evidenceIndicatorId' => 'nullable|exists:instrument_indicators,id',
            'evidenceDeskripsi'   => 'nullable|string|max:2000',
            'evidenceFile'        => 'required|file|max:25600|mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg,zip',
        ]);

        $indicator = $this->evidenceIndicatorId ? InstrumentIndicator::find($this->evidenceIndicatorId) : null;

        $doc = $service->upload($this->evidenceFile, [
            'nama'       => 'Evidence: ' . ($indicator?->nama ?? \Illuminate\Support\Str::limit($this->evidenceDeskripsi, 50) ?: 'Bukti Akreditasi'),
            'tipe'       => 'bukti',
            'status'     => 'approved',
        ], $this->proses);

        AkreditasiBuktiEvidence::create([
            'akreditasi_proses_id'    => $this->proses->id,
            'instrument_indicator_id' => $this->evidenceIndicatorId,
            'document_id'             => $doc->id,
            'deskripsi_bukti'         => $this->evidenceDeskripsi ?: null,
            'uploaded_by'             => auth()->id(),
        ]);

        session()->flash('success', 'Evidence diunggah.');
        $this->showEvidenceModal = false;
    }

    /** Tabel LKPS yang tersedia dari SISTER/PDDikti utk prodi+TS proses ini (lihat bisaImporDkps()). */
    public function lkpsTablesTersedia(): array
    {
        if (! $this->bisaImporDkps()) return [];
        $svc = new \App\Services\Lkps\LkpsExportService($this->proses->programStudi, $this->proses->ts_tahun);
        return $svc->tables();
    }

    public function openEvidenceLkps(?int $indicatorId = null): void
    {
        abort_unless($this->bisaKelola() && $this->bisaImporDkps(), 403);
        $this->resetValidation();
        $this->reset(['evidenceLkpsIndicatorId', 'evidenceLkpsSheets']);
        $this->evidenceLkpsIndicatorId = $indicatorId;
        $this->showEvidenceLkpsModal = true;
    }

    /**
     * Generate PDF evidence dari tabel LKPS (data SISTER/PDDikti) yang dipilih, tanpa perlu
     * download-lalu-upload manual. Memakai view PDF yang sama dgn export DKPS resmi, hanya
     * dibatasi ke sheet yang dipilih. Evidence yang terbentuk tetap berstatus belum diverifikasi
     * — generate cuma menghilangkan langkah cari/upload berkas, bukan langkah verifikasi manusia.
     */
    public function generateEvidenceLkps(DocumentService $service): void
    {
        abort_unless($this->bisaKelola() && $this->bisaImporDkps(), 403);
        $this->validate([
            'evidenceLkpsIndicatorId' => 'nullable|exists:instrument_indicators,id',
            'evidenceLkpsSheets'      => 'required|array|min:1',
        ], [], ['evidenceLkpsSheets' => 'Tabel LKPS']);

        $prodi = $this->proses->programStudi;
        $svc = new \App\Services\Lkps\LkpsExportService($prodi, $this->proses->ts_tahun);
        $semuaTabel = collect($svc->tables())->keyBy(fn ($t) => $t[0]);
        $dipilih = $semuaTabel->only($this->evidenceLkpsSheets)->values();
        if ($dipilih->isEmpty()) {
            $this->addError('evidenceLkpsSheets', 'Tabel yang dipilih tidak valid.');
            return;
        }

        $tabel = $dipilih->map(fn ($t) => $svc->table($t[0]))->all();
        $judulTabel = $dipilih->map(fn ($t) => $t[1])->implode('; ');
        $indicator = $this->evidenceLkpsIndicatorId ? InstrumentIndicator::find($this->evidenceLkpsIndicatorId) : null;

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('reports.lkps-evidence', compact('svc', 'prodi', 'tabel'))
            ->setPaper('a4', 'landscape')->output();

        $tmpPath = tempnam(sys_get_temp_dir(), 'lkps-evidence-') . '.pdf';
        file_put_contents($tmpPath, $pdf);
        $file = new \Illuminate\Http\UploadedFile($tmpPath, "LKPS-{$prodi->kode}-TS{$svc->ts()}.pdf", 'application/pdf', null, true);

        $doc = $service->upload($file, [
            'nama'   => 'Evidence LKPS: ' . \Illuminate\Support\Str::limit($judulTabel, 80) . ($indicator ? ' — ' . $indicator->nama : ''),
            'tipe'   => 'bukti',
            'status' => 'approved',
        ], $this->proses);

        AkreditasiBuktiEvidence::create([
            'akreditasi_proses_id'    => $this->proses->id,
            'instrument_indicator_id' => $this->evidenceLkpsIndicatorId,
            'document_id'             => $doc->id,
            'deskripsi_bukti'         => "Digenerate otomatis dari LKPS (SISTER/PDDikti), TS {$svc->tsLabel($svc->ts())} — {$judulTabel}.",
            'uploaded_by'             => auth()->id(),
        ]);

        @unlink($tmpPath);
        session()->flash('success', 'Evidence dari LKPS berhasil dibuat — masih perlu diverifikasi.');
        $this->showEvidenceLkpsModal = false;
    }

    public function verifyEvidence(int $id, string $status): void
    {
        // Verifikasi bukti = wewenang asesor/LPM tingkat institusi (gatekeeper, lintas prodi).
        abort_unless(auth()->user()->can('akreditasi.manage') && auth()->user()->canAccessAllProdi(), 403);
        $e = AkreditasiBuktiEvidence::findOrFail($id);
        $e->update([
            'status_verifikasi' => $status,
            'verifikator_id'    => auth()->id(),
            'verifikasi_at'     => now(),
        ]);
        session()->flash('success', 'Status verifikasi diperbarui.');
    }

    public function confirmDeleteEvidence(int $id): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->deletingEvidenceId = $id;
        $this->showDeleteEvidenceModal = true;
    }

    public function deleteEvidence(): void
    {
        abort_unless($this->bisaKelola(), 403);
        if ($this->deletingEvidenceId) {
            AkreditasiBuktiEvidence::findOrFail($this->deletingEvidenceId)->delete();
            session()->flash('success', 'Evidence dihapus.');
        }
        $this->showDeleteEvidenceModal = false;
        $this->deletingEvidenceId = null;
    }

    public function render(): \Illuminate\View\View
    {
        $ledSections = LedSection::where('akreditasi_proses_id', $this->proses->id)
            ->orderBy('urutan')->get();
        $lkpsTables = LkpsTable::where('akreditasi_proses_id', $this->proses->id)
            ->orderByRaw('CAST(nomor_tabel AS UNSIGNED) ASC, nomor_tabel ASC')->get();
        $evidences = AkreditasiBuktiEvidence::with(['indicator.criteria', 'document', 'uploader', 'verifikator'])
            ->where('akreditasi_proses_id', $this->proses->id)
            ->orderByDesc('created_at')->get();

        // Indicator list grouped by criteria (untuk dropdown evidence)
        $indicators = collect();
        if ($this->proses->akreditasi_instrument_id) {
            $indicators = InstrumentIndicator::with('criteria')
                ->whereHas('criteria', fn($q) => $q->where('akreditasi_instrument_id', $this->proses->akreditasi_instrument_id))
                ->orderBy('instrument_criteria_id')->orderBy('urutan')
                ->get();
        }

        $stats = [
            'led_total' => $ledSections->count(),
            'led_filled' => $ledSections->filter(fn($s) => !$s->isEmpty())->count(),
            'lkps_total' => $lkpsTables->count(),
            'evidence_total' => $evidences->count(),
            'evidence_valid' => $evidences->where('status_verifikasi', 'valid')->count(),
            'evidence_belum' => $evidences->where('status_verifikasi', 'belum_diverifikasi')->count(),
        ];

        return view('livewire.akreditasi.proses.show', compact('ledSections', 'lkpsTables', 'evidences', 'indicators', 'stats'));
    }
}
