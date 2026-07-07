<?php

namespace App\Livewire\Concerns;

use App\Models\AmiCarRtl;
use App\Models\Document;
use Illuminate\Support\Collection;

/**
 * "Pilih dari Dokumen" untuk dokumen pendukung RTL — memilih dari pustaka Dokumen
 * yang sudah ada (datacenter lintas unit), lalu dilampirkan sebagai dokumen-referensi
 * (berbagi file fisik) ke record RTL. Pola sama dengan picker di Monev Pelaksanaan.
 */
trait RtlDokumenPicker
{
    public array $rtl_pilih_ids = [];
    public bool $showRtlDocPicker = false;
    public string $rtlDocSearch = '';

    public function openRtlDocPicker(): void { $this->showRtlDocPicker = true; }
    public function tutupRtlDocPicker(): void { $this->showRtlDocPicker = false; }

    public function toggleRtlDocPilih(int $docId): void
    {
        if (in_array($docId, $this->rtl_pilih_ids, true)) {
            $this->rtl_pilih_ids = array_values(array_diff($this->rtl_pilih_ids, [$docId]));
        } else {
            $this->rtl_pilih_ids[] = $docId;
        }
    }

    public function batalRtlDocPilih(int $docId): void
    {
        $this->rtl_pilih_ids = array_values(array_diff($this->rtl_pilih_ids, [$docId]));
    }

    /** Reset state picker (dipanggil saat modal RTL dibuka). */
    protected function resetRtlDocPicker(): void
    {
        $this->reset('rtl_pilih_ids', 'showRtlDocPicker', 'rtlDocSearch');
    }

    /** Buat dokumen-referensi (berbagi file fisik) dari pustaka, tertaut ke RTL. */
    protected function lampirkanPilihanRtlDoc(AmiCarRtl $rtl, ?int $unitId): void
    {
        if (empty($this->rtl_pilih_ids)) return;
        foreach (Document::whereIn('id', $this->rtl_pilih_ids)->get() as $src) {
            Document::create([
                'nama'          => $src->nama,
                'nama_file'     => $src->nama_file,
                'no_dokumen'    => $src->no_dokumen,
                'tipe'          => 'dokumen_rtl',
                'kategori_type' => AmiCarRtl::class,
                'kategori_id'   => $rtl->id,
                'unit_kerja_id' => $unitId,
                'file_path'     => $src->file_path,
                'file_size'     => $src->file_size,
                'mime_type'     => $src->mime_type,
                'hash'          => $src->hash,
                'versi'         => '1.0',
                'status'        => 'approved',
                'is_public'     => false,
                'created_by'    => auth()->id(),
            ]);
        }
        $this->reset('rtl_pilih_ids');
    }

    /** Pustaka dokumen untuk picker (semua dokumen; datacenter lintas unit). */
    protected function rtlDocLibrary(): Collection
    {
        if (! $this->showRtlDocPicker) return collect();
        return Document::query()
            ->when($this->rtlDocSearch, fn ($q) => $q->where(function ($qq) {
                $qq->where('nama', 'like', "%{$this->rtlDocSearch}%")
                   ->orWhere('no_dokumen', 'like', "%{$this->rtlDocSearch}%");
            }))
            ->orderByDesc('id')->limit(80)->get();
    }

    protected function rtlDocPilihan(): Collection
    {
        return ! empty($this->rtl_pilih_ids)
            ? Document::whereIn('id', $this->rtl_pilih_ids)->get()
            : collect();
    }
}
