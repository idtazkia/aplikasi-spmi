<?php

namespace App\Http\Controllers;

use App\Models\DosenSkOverride;
use App\Services\Sister\SisterClient;
use App\Services\Sister\SisterSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Tampilkan SK Dosen (lampiran kolom Status/Jabatan/Akademisi/Pend. di Tabel 1-2 DKPS).
 * Default: proxy live dari SISTER (/dokumen). Bila admin pernah unggah penggantinya
 * (DosenSkOverride), itu yang diutamakan. Utk $jenis='ijazah' (bisa >1 dokumen), caller
 * memilih dokumen spesifik via query ?doc_id=... (daftar ditampilkan di modal LkpsEditor).
 */
class DosenSkController extends Controller
{
    public function show(Request $request, string $nidn, string $jenis = 'status')
    {
        $docId = $request->query('doc_id');

        if (!$docId) {
            $override = DosenSkOverride::where('nidn', $nidn)->where('jenis', $jenis)->with('document')->first();
            if ($override && $override->document) {
                $doc = $override->document;
                if (!$doc->file_path || !Storage::disk('public')->exists($doc->file_path)) {
                    abort(404, 'Berkas SK (override) tidak ditemukan.');
                }
                return response(Storage::disk('public')->get($doc->file_path), 200, [
                    'Content-Type'        => $doc->mime_type ?: 'application/octet-stream',
                    'Content-Disposition' => 'inline; filename="' . ($doc->nama_file ?: 'SK.pdf') . '"',
                ]);
            }
        }

        if ($docId) {
            $file = app(SisterClient::class)->downloadDokumen($docId);
            return response($file['content'], 200, [
                'Content-Type'        => $request->query('mime') ?: $file['mime'],
                'Content-Disposition' => 'inline; filename="' . ($request->query('name') ?: 'Dokumen.pdf') . '"',
            ]);
        }

        $sk = app(SisterSyncService::class)->cariSkDosen($nidn, $jenis);
        if (!$sk) {
            abort(404, 'SK tidak ditemukan di SISTER untuk NIDN ini, dan belum ada pengganti manual.');
        }

        $file = app(SisterClient::class)->downloadDokumen($sk['id']);

        return response($file['content'], 200, [
            'Content-Type'        => $sk['jenis_file'] ?? $file['mime'],
            'Content-Disposition' => 'inline; filename="' . ($sk['nama_file'] ?: 'SK.pdf') . '"',
        ]);
    }
}
