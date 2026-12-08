<?php

namespace App\Services;

use App\Models\Document;
use App\Models\DocumentVersion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class DocumentService
{
    /**
     * Buat dokumen berupa TAUTAN (URL) di Pusat Arsip — tanpa berkas fisik.
     * $meta minimal berisi 'nama'; 'tipe','unit_kerja_id','deskripsi','status' opsional.
     */
    public function createLink(string $url, array $meta, ?Model $kategori = null): Document
    {
        return Document::create(array_merge([
            'versi'     => '1.0',
            'status'    => 'approved',
            'is_public' => false,
            'tipe'      => 'umum',
        ], $meta, [
            'url'           => $url,
            'file_path'     => null,
            'file_size'     => 0,      // dokumen-tautan tak punya berkas
            'mime_type'     => null,
            'hash'          => null,
            'kategori_type' => $kategori ? get_class($kategori) : null,
            'kategori_id'   => $kategori?->id,
            'created_by'    => auth()->id() ?? 1,
        ]));
    }

    public function upload(UploadedFile|TemporaryUploadedFile $file, array $meta, ?Model $kategori = null): Document
    {
        return DB::transaction(function () use ($file, $meta, $kategori) {
            // Baca metadata SEBELUM store(): bila disk temp Livewire == disk tujuan ('public'),
            // store() melakukan MOVE (bukan copy) sehingga file temp lenyap → getSize()/getMimeType()
            // sesudahnya gagal ("Unable to retrieve file_size").
            $hash = hash_file('sha256', $file->getRealPath());
            $size = $file->getSize();
            $mime = $file->getMimeType();
            $tipe = $meta['tipe'] ?? 'umum';
            $folder = 'documents/' . $tipe . '/' . now()->format('Y/m');
            $path = $file->store($folder, 'public');
            $namaFile = method_exists($file, 'getClientOriginalName') ? $file->getClientOriginalName() : null;

            return Document::create(array_merge([
                'versi'       => '1.0',
                'status'      => 'draft',
                'is_public'   => false,
                'nama_file'   => $namaFile,
            ], $meta, [
                'file_path'     => $path,
                'file_size'     => $size,
                'mime_type'     => $mime,
                'hash'          => $hash,
                'kategori_type' => $kategori ? get_class($kategori) : null,
                'kategori_id'   => $kategori?->id,
                'created_by'    => auth()->id() ?? 1,
            ]));
        });
    }

    public function uploadNewVersion(
        Document $doc,
        UploadedFile|TemporaryUploadedFile $file,
        string $newVersi,
        ?string $changelog = null
    ): Document {
        return DB::transaction(function () use ($doc, $file, $newVersi, $changelog) {
            DocumentVersion::create([
                'document_id' => $doc->id,
                'versi'       => $doc->versi,
                'file_path'   => $doc->file_path,
                'file_size'   => $doc->file_size,
                'mime_type'   => $doc->mime_type,
                'hash'        => $doc->hash,
                'changelog'   => $changelog,
                'created_by'  => auth()->id() ?? 1,
            ]);

            // Baca metadata SEBELUM store() — store() me-MOVE file temp bila disk sama (lihat upload()).
            $size = $file->getSize();
            $mime = $file->getMimeType();
            $hash = hash_file('sha256', $file->getRealPath());
            $folder = 'documents/' . $doc->tipe . '/' . now()->format('Y/m');
            $path = $file->store($folder, 'public');

            $doc->update([
                'file_path' => $path,
                'file_size' => $size,
                'mime_type' => $mime,
                'hash'      => $hash,
                'versi'     => $newVersi,
                'status'    => 'draft',
            ]);

            return $doc->fresh();
        });
    }

    public function findDuplicate(string $hash): ?Document
    {
        return Document::where('hash', $hash)->first();
    }

    public function approve(Document $doc, ?string $catatan = null): Document
    {
        $doc->update([
            'status'      => 'approved',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        return $doc->fresh();
    }

    public function submit(Document $doc): Document
    {
        $doc->update(['status' => 'review']);
        return $doc->fresh();
    }

    public function archive(Document $doc): Document
    {
        $doc->update(['status' => 'archived']);
        return $doc->fresh();
    }
}
