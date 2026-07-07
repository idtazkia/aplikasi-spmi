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

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingFilterPeriode(): void { $this->resetPage(); }

    public function openGenerate(): void
    {
        abort_unless(auth()->user()->can('ami.view'), 403);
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
        abort_unless(auth()->user()->can('ami.view'), 403);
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

        $pdfDocId = null;
        $excelDocId = null;

        if ($this->generatePdf) {
            $path = $service->buildPdf($periode, $statistik, $this->generateRingkasan ?: null, $this->generateRekomendasi ?: null);
            $size = \Storage::disk('public')->size($path);
            $pdfDoc = Document::create([
                'nama'       => $this->generateNama . ' (PDF)',
                'tipe'       => 'laporan',
                'no_dokumen' => 'LAP-AMI-' . $periode->id . '-' . now()->format('Ymd'),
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

        if ($this->generateExcel) {
            $path = $service->buildExcel($periode, $statistik);
            $size = \Storage::disk('public')->size($path);
            $excelDoc = Document::create([
                'nama'       => $this->generateNama . ' (Excel)',
                'tipe'       => 'laporan',
                'no_dokumen' => 'LAP-AMI-' . $periode->id . '-' . now()->format('Ymd') . '-XLSX',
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

    public function confirmDelete(int $id): void
    {
        abort_unless(auth()->user()->can('ami.view'), 403);
        $l = AmiLaporan::findOrFail($id);
        $this->deletingId   = $id;
        $this->deletingName = $l->nama;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        abort_unless(auth()->user()->can('ami.view'), 403);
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
