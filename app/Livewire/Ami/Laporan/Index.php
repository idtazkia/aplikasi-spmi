<?php

namespace App\Livewire\Ami\Laporan;

use App\Models\AmiLaporan;
use App\Models\AmiPeriode;
use App\Models\Document;
use App\Services\AmiLaporanService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public string $search       = '';
    public string $filterPeriode = '';

    public bool $showGenerateModal = false;
    public ?int $generatePeriodeId = null;
    public string $generateNama        = '';
    public string $generateTipe        = 'lengkap';
    public string $generateRingkasan   = '';
    public string $generateRekomendasi = '';
    public bool $generatePdf   = true;
    public bool $generateExcel = true;

    public bool $showDeleteModal = false;
    public ?int $deletingId      = null;
    public string $deletingName  = '';

    public function mount(): void
    {
        // Pengelola (ami.view) & KETUA tim — akses penuh sama seperti pengelola (lihat bisaKelola()).
        abort_unless($this->bisaKelola(), 403);
    }

    /** Pengelola (ami.view) atau KETUA tim — akses penuh: lihat, generate, & hapus laporan. */
    private function bisaKelola(): bool
    {
        return auth()->user()->can('ami.view') || auth()->user()->isKetuaAuditor();
    }

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingFilterPeriode(): void { $this->resetPage(); }

    public function openGenerate(): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->resetValidation();
        $this->reset(['generatePeriodeId', 'generateNama', 'generateRingkasan', 'generateRekomendasi']);
        $this->generateTipe = 'lengkap';
        $this->generatePdf = true;
        $this->generateExcel = true;

        // Default ke periode aktif
        $aktif = AmiPeriode::where('status', 'aktif')->orderByDesc('tanggal_mulai')->first();
        if ($aktif) {
            $this->generatePeriodeId = $aktif->id;
            $this->generateNama = 'Laporan AMI - ' . $aktif->nama;
        }
        $this->showGenerateModal = true;
    }

    public function generate(AmiLaporanService $service): void
    {
        abort_unless($this->bisaKelola(), 403);
        $this->validate([
            'generatePeriodeId'   => 'required|exists:ami_periodes,id',
            'generateNama'        => 'required|string|max:255',
            'generateTipe'        => 'required|in:ringkas,lengkap',
            'generateRingkasan'   => 'nullable|string|max:5000',
            'generateRekomendasi' => 'nullable|string|max:5000',
            'generatePdf'         => 'boolean',
            'generateExcel'       => 'boolean',
        ]);

        if (! $this->generatePdf && ! $this->generateExcel) {
            session()->flash('error', 'Pilih minimal salah satu format (PDF / Excel).');
            return;
        }

        $periode = AmiPeriode::with('jadwals', 'tahunAkademik')->findOrFail($this->generatePeriodeId);
        $statistik = $service->generateStatistik($periode);

        [$pdfDocId, $excelDocId] = $this->buildLaporanDocuments(
            $service, $periode, $statistik, $this->generateNama,
            $this->generatePdf, $this->generateExcel,
            $this->generateRingkasan ?: null, $this->generateRekomendasi ?: null
        );

        AmiLaporan::create([
            'ami_periode_id'      => $periode->id,
            'nama'                => $this->generateNama,
            'tipe'                => $this->generateTipe,
            'ringkasan_eksekutif' => $this->generateRingkasan ?: null,
            'rekomendasi'         => $this->generateRekomendasi ?: null,
            'statistik'           => $statistik,
            'pdf_document_id'     => $pdfDocId,
            'excel_document_id'   => $excelDocId,
            'created_by'          => auth()->id(),
        ]);

        session()->flash('success', 'Laporan berhasil di-generate.');
        $this->showGenerateModal = false;
    }

    /**
     * Bangun ulang PDF/Excel laporan (statistik terbaru) — dokumen lama diganti (bukan menumpuk baris baru).
     * Format yang dibangun ulang mengikuti format yang sudah ada sebelumnya pada laporan ini.
     */
    public function regenerate(int $id, AmiLaporanService $service): void
    {
        abort_unless($this->bisaKelola(), 403);
        $laporan = AmiLaporan::findOrFail($id);
        if ($laporan->disahkan_oleh) {
            session()->flash('error', 'Laporan yang sudah disahkan tidak bisa digenerate ulang.');
            return;
        }

        $periode = AmiPeriode::with('jadwals', 'tahunAkademik')->findOrFail($laporan->ami_periode_id);
        $statistik = $service->generateStatistik($periode);

        [$pdfDocId, $excelDocId] = $this->buildLaporanDocuments(
            $service, $periode, $statistik, $laporan->nama,
            (bool) $laporan->pdf_document_id, (bool) $laporan->excel_document_id,
            $laporan->ringkasan_eksekutif, $laporan->rekomendasi
        );

        // Hapus dokumen lama (file fisik + baris Document) setelah dokumen baru berhasil dibuat.
        $oldPdfId = $laporan->pdf_document_id;
        $oldExcelId = $laporan->excel_document_id;

        $laporan->update([
            'statistik'         => $statistik,
            'pdf_document_id'   => $pdfDocId ?: $laporan->pdf_document_id,
            'excel_document_id' => $excelDocId ?: $laporan->excel_document_id,
        ]);

        foreach ([$oldPdfId, $oldExcelId] as $oldId) {
            if (! $oldId) continue;
            $old = Document::find($oldId);
            if ($old && $old->id !== $pdfDocId && $old->id !== $excelDocId) {
                \Storage::disk('public')->delete($old->file_path);
                $old->delete();
            }
        }

        session()->flash('success', "Laporan \"{$laporan->nama}\" digenerate ulang dengan data terbaru.");
    }

    /** @return array{0: ?int, 1: ?int} [pdfDocumentId, excelDocumentId] */
    private function buildLaporanDocuments(
        AmiLaporanService $service, AmiPeriode $periode, array $statistik, string $nama,
        bool $wantPdf, bool $wantExcel, ?string $ringkasan, ?string $rekomendasi
    ): array {
        $pdfDocId = null;
        $excelDocId = null;

        if ($wantPdf) {
            $path = $service->buildPdf($periode, $statistik, $ringkasan, $rekomendasi);
            $size = \Storage::disk('public')->size($path);
            $pdfDoc = Document::create([
                'nama'       => $nama . ' (PDF)',
                'tipe'       => 'laporan',
                'no_dokumen' => 'LAP-AMI-' . $periode->id . '-' . now()->format('Ymd-His'),
                'file_path'  => $path,
                'file_size'  => $size,
                'mime_type'  => 'application/pdf',
                'hash'       => hash_file('sha256', \Storage::disk('public')->path($path)),
                'versi'      => '1.0',
                'status'     => 'approved',
                'created_by' => auth()->id(),
            ]);
            $pdfDocId = $pdfDoc->id;
        }

        if ($wantExcel) {
            $path = $service->buildExcel($periode, $statistik);
            $size = \Storage::disk('public')->size($path);
            $excelDoc = Document::create([
                'nama'       => $nama . ' (Excel)',
                'tipe'       => 'laporan',
                'no_dokumen' => 'LAP-AMI-' . $periode->id . '-' . now()->format('Ymd-His') . '-XLSX',
                'file_path'  => $path,
                'file_size'  => $size,
                'mime_type'  => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'hash'       => hash_file('sha256', \Storage::disk('public')->path($path)),
                'versi'      => '1.0',
                'status'     => 'approved',
                'created_by' => auth()->id(),
            ]);
            $excelDocId = $excelDoc->id;
        }

        return [$pdfDocId, $excelDocId];
    }

    public function confirmDelete(int $id): void
    {
        abort_unless($this->bisaKelola(), 403);
        $l = AmiLaporan::findOrFail($id);
        $this->deletingId   = $id;
        $this->deletingName = $l->nama;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        abort_unless($this->bisaKelola(), 403);
        if ($this->deletingId) {
            AmiLaporan::findOrFail($this->deletingId)->delete();
            session()->flash('success', "Laporan \"{$this->deletingName}\" dihapus.");
        }
        $this->showDeleteModal = false;
        $this->deletingId = null;
    }

    public function render(): \Illuminate\View\View
    {
        $laporans = AmiLaporan::with(['periode', 'creator', 'pdfDocument', 'excelDocument', 'pengesah'])
            ->when($this->search, fn($q) => $q->where('nama', 'like', "%{$this->search}%"))
            ->when($this->filterPeriode, fn($q) => $q->where('ami_periode_id', $this->filterPeriode))
            ->orderByDesc('created_at')
            ->paginate(15);

        $periodes = AmiPeriode::orderByDesc('tanggal_mulai')->get();

        return view('livewire.ami.laporan.index', compact('laporans', 'periodes'));
    }
}
