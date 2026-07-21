<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\DocumentVersion;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function download(Document $document): StreamedResponse|Response|\Illuminate\Http\RedirectResponse
    {
        $this->authorizeAccess($document);

        // Dokumen-tautan → arahkan ke URL tujuan (tak ada berkas untuk diunduh).
        if ($document->isLink()) {
            return redirect()->away($document->url);
        }

        if (! Storage::disk('public')->exists($document->file_path)) {
            abort(404, 'File tidak ditemukan');
        }

        $filename = $this->buildFilename($document->nama, $document->versi, $document->fileExtension());

        return Storage::disk('public')->download($document->file_path, $filename);
    }

    public function preview(Document $document)
    {
        $this->authorizeAccess($document);

        if ($document->isLink()) {
            return redirect()->away($document->url);
        }

        if (! Storage::disk('public')->exists($document->file_path)) {
            abort(404, 'File tidak ditemukan');
        }

        return response()->file(
            Storage::disk('public')->path($document->file_path),
            ['Content-Type' => $document->mime_type]
        );
    }

    public function downloadVersion(DocumentVersion $version): StreamedResponse|Response
    {
        $this->authorizeAccess($version->document);

        if (! Storage::disk('public')->exists($version->file_path)) {
            abort(404, 'File versi tidak ditemukan');
        }

        $ext = pathinfo($version->file_path, PATHINFO_EXTENSION);
        $filename = $this->buildFilename($version->document->nama, $version->versi, $ext);

        return Storage::disk('public')->download($version->file_path, $filename);
    }

    protected function authorizeAccess(Document $document): void
    {
        if ($document->is_public) {
            return;
        }

        $user = auth()->user();
        if (! $user) {
            abort(403);
        }

        // Visibilitas Pusat Arsip: pengelola institusi (semua) atau dokumen unitnya / dibagikan.
        if (! $document->isVisibleTo($user)) {
            abort(403);
        }
    }

    protected function buildFilename(string $nama, string $versi, string $ext): string
    {
        $clean = preg_replace('/[^A-Za-z0-9 _-]/', '', $nama);
        return trim($clean) . ' v' . $versi . '.' . $ext;
    }
}
