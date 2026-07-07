<?php

namespace App\Livewire\Concerns;

use App\Models\AmiCarRtl;
use App\Models\Document;
use Illuminate\Support\Collection;

/**
 * "Pilih dari Dokumen" untuk BUKTI perbaikan saat realisasi RTL — memilih dari pustaka
 * Dokumen yang sudah ada, dilampirkan sebagai dokumen-referensi (tipe 'bukti') ke RTL.
 * Berdampingan dengan RtlDokumenPicker (state terpisah) dalam komponen yang sama.
 */
trait RealisasiBuktiPicker
{
    public array $bukti_pilih_ids = [];
    public bool $showBuktiDocPicker = false;
    public string $buktiDocSearch = '';

    public function openBuktiDocPicker(): void { $this->showBuktiDocPicker = true; }
    public function tutupBuktiDocPicker(): void { $this->showBuktiDocPicker = false; }

    public function toggleBuktiDocPilih(int $docId): void
    {
        if (in_array($docId, $this->bukti_pilih_ids, true)) {
            $this->bukti_pilih_ids = array_values(array_diff($this->bukti_pilih_ids, [$docId]));
        } else {
            $this->bukti_pilih_ids[] = $docId;
        }
    }

    public function batalBuktiDocPilih(int $docId): void
    {
        $this->bukti_pilih_ids = array_values(array_diff($this->bukti_pilih_ids, [$docId]));
    }

    protected function resetBuktiDocPicker(): void
    {
        $this->reset('bukti_pilih_ids', 'showBuktiDocPicker', 'buktiDocSearch');
    }

    /** Buat dokumen-referensi bukti dari pustaka; kembalikan id dokumen pertama (untuk FK). */
    protected function lampirkanPilihanBukti(AmiCarRtl $rtl, ?int $unitId): ?int
    {
        $firstId = null;
        foreach (Document::whereIn('id', $this->bukti_pilih_ids)->get() as $src) {
            $ref = Document::create([
                'nama'          => $src->nama,
                'nama_file'     => $src->nama_file,
                'no_dokumen'    => $src->no_dokumen,
                'tipe'          => 'bukti',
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
            $firstId ??= $ref->id;
        }
        $this->reset('bukti_pilih_ids');
        return $firstId;
    }

    /** Pustaka dokumen untuk picker (semua dokumen; datacenter lintas unit). */
    protected function buktiDocLibrary(): Collection
    {
        if (! $this->showBuktiDocPicker) return collect();
        return Document::query()
            ->when($this->buktiDocSearch, fn ($q) => $q->where(function ($qq) {
                $qq->where('nama', 'like', "%{$this->buktiDocSearch}%")
                   ->orWhere('no_dokumen', 'like', "%{$this->buktiDocSearch}%");
            }))
            ->orderByDesc('id')->limit(80)->get();
    }

    protected function buktiDocPilihan(): Collection
    {
        return ! empty($this->bukti_pilih_ids)
            ? Document::whereIn('id', $this->bukti_pilih_ids)->get()
            : collect();
    }
}
