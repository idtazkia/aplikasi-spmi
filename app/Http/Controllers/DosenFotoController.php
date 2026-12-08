<?php

namespace App\Http\Controllers;

use App\Services\Sister\SisterClient;
use App\Services\Sister\SisterException;

/**
 * Proxy foto profil dosen dari SISTER (GET /data_pribadi/foto/{id_sdm}) — endpoint biner,
 * butuh Bearer token, jadi tak bisa dipakai langsung sbg <img src>. Di-cache di browser
 * (bukan Cache::remember — hindari menyimpan string biner besar di tabel cache).
 */
class DosenFotoController extends Controller
{
    public function show(string $idSdm)
    {
        try {
            $file = app(SisterClient::class)->downloadFoto($idSdm);
        } catch (SisterException) {
            abort(404);
        }

        if ($file['content'] === '') {
            abort(404, 'Dosen ini belum mengunggah foto di SISTER.');
        }

        return response($file['content'], 200, [
            'Content-Type'  => $file['mime'],
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}
