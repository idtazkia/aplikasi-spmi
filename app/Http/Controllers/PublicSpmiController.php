<?php

namespace App\Http\Controllers;

use App\Models\FormulirSpmi;
use App\Models\InstitusiProfil;
use App\Models\KebijakanSpmi;
use App\Models\ManualSpmi;
use App\Models\StandarMutu;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Mode Dokumen Publik (Permendiktisaintek 39/2025): halaman terbuka (tanpa login) yang
 * menampilkan dokumen SPMI yang ditandai publik oleh admin — untuk verifikasi publik/LLDikti.
 */
class PublicSpmiController extends Controller
{
    public function index()
    {
        $institusi = InstitusiProfil::with('logoDocument')->first();

        $kebijakan = KebijakanSpmi::where('is_publik', true)->where('status', 'approved')
            ->with('document')->orderByDesc('tanggal_berlaku')->get();
        $manual = ManualSpmi::where('is_publik', true)->where('status', 'approved')
            ->with('document')->orderByDesc('tanggal_berlaku')->get();
        $formulir = FormulirSpmi::where('is_publik', true)->where('aktif', true)
            ->with('document')->orderBy('kode')->get();

        // Katalog Standar Mutu (read-only) — hanya bila diaktifkan di profil institusi.
        $standars = collect();
        if ($institusi?->standar_mutu_publik) {
            $standars = StandarMutu::with(['pernyataans', 'indikators'])
                ->orderBy('kategori')->orderBy('urutan')->get()
                ->groupBy('kategori');
        }

        return view('publik.spmi', compact('institusi', 'kebijakan', 'manual', 'formulir', 'standars'));
    }

    /** Unduh berkas dokumen SPMI publik (hanya yang berstatus publik). */
    public function unduh(string $jenis, int $id): StreamedResponse
    {
        $model = match ($jenis) {
            'kebijakan' => KebijakanSpmi::where('is_publik', true)->where('status', 'approved')->find($id),
            'manual'    => ManualSpmi::where('is_publik', true)->where('status', 'approved')->find($id),
            'formulir'  => FormulirSpmi::where('is_publik', true)->where('aktif', true)->find($id),
            default     => null,
        };
        abort_unless($model && $model->document && $model->document->file_path, 404);

        $path = $model->document->file_path;
        abort_unless(Storage::disk('public')->exists($path), 404);

        $namaFile = ($model->no_dokumen ?? $model->kode ?? $jenis) . '-' . ($model->judul ?? $model->nama ?? 'dokumen');
        $ext = pathinfo($path, PATHINFO_EXTENSION) ?: 'pdf';

        return Storage::disk('public')->download($path, \Illuminate\Support\Str::slug($namaFile) . '.' . $ext);
    }
}
