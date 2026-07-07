<?php

namespace App\Livewire\Concerns;

use App\Models\AmiCarRtl;
use App\Models\Document;
use Illuminate\Support\Collection;

/**
 * "Pilih dari Dokumen" untuk dokumen VERIFIKASI RTL oleh auditor — memilih dari pustaka
 * Dokumen yang sudah ada, dilampirkan sebagai dokumen-referensi (tipe 'verifikasi_rtl') ke RTL.
 * State terpisah agar berdampingan dengan picker Rencana & Bukti dalam komponen yang sama.
 */
trait VerifikasiDokumenPicker
{
    public array $verif_pilih_ids = [];
    public bool $showVerifDocPicker = false;
    public string $verifDocSearch = '';

    public function openVerifDocPicker(): void { $this->showVerifDocPicker = true; }
    public function tutupVerifDocPicker(): void { $this->showVerifDocPicker = false; }

    public function toggleVerifDocPilih(int $docId): void
    {
        if (in_array($docId, $this->verif_pilih_ids, true)) {
            $this->verif_pilih_ids = array_values(array_diff($this->verif_pilih_ids, [$docId]));
        } else {
            $this->verif_pilih_ids[] = $docId;
        }
    }

    public function batalVerifDocPilih(int $docId): void
    {
        $this->verif_pilih_ids = array_values(array_diff($this->verif_pilih_ids, [$docId]));
    }

    protected function resetVerifDocPicker(): void
    {
        $this->reset('verif_pilih_ids', 'showVerifDocPicker', 'verifDocSearch');
    }

    /** Buat dokumen-referensi verifikasi dari pustaka, tertaut ke RTL. */
    protected function lampirkanPilihanVerif(AmiCarRtl $rtl, ?int $unitId): void
    {
        if (empty($this->verif_pilih_ids)) return;
        foreach (Document::whereIn('id', $this->verif_pilih_ids)->get() as $src) {
            Document::create([
                'nama'          => $src->nama,
                'nama_file'     => $src->nama_file,
                'no_dokumen'    => $src->no_dokumen,
                'tipe'          => 'verifikasi_rtl',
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
        $this->reset('verif_pilih_ids');
    }

    protected function verifDocLibrary(): Collection
    {
        if (! $this->showVerifDocPicker) return collect();
        return Document::query()
            ->when($this->verifDocSearch, fn ($q) => $q->where(function ($qq) {
                $qq->where('nama', 'like', "%{$this->verifDocSearch}%")
                   ->orWhere('no_dokumen', 'like', "%{$this->verifDocSearch}%");
            }))
            ->orderByDesc('id')->limit(80)->get();
    }

    protected function verifDocPilihan(): Collection
    {
        return ! empty($this->verif_pilih_ids)
            ? Document::whereIn('id', $this->verif_pilih_ids)->get()
            : collect();
    }
}
