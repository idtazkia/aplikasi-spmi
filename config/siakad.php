<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Konektor SIAKAD — Integrasi Prestasi Mahasiswa
    |--------------------------------------------------------------------------
    | Kontrak REST resmi dari tim SIAKAD (lihat dokumen
    | "20-integrasi-api-prestasi-spmi.md"):
    |   Auth : header X-Api-Key (kunci berizin "prestasi:baca" saja)
    |   Data : GET {base_url}/api/integrasi/prestasi?prodiId=&tahunMulai=&tahunAkhir=
    |   Bukti: GET {base_url}{bukti[].url}  (url sudah termasuk prefix /api/..., root-relative)
    |
    | 'base_url' adalah ROOT domain (TANPA /api) — path lengkap termasuk /api/...
    | disusun saat memanggil, supaya konsisten dgn url bukti yg sudah berisi /api/
    | sejak awal.
    */

    'enabled'  => env('SIAKAD_ENABLED', false),
    'base_url' => rtrim(env('SIAKAD_BASE_URL', 'https://dev.smile.tazkia.ac.id'), '/'),
    'api_key'  => env('SIAKAD_API_KEY', ''),
    'timeout'  => env('SIAKAD_TIMEOUT', 30),
];
