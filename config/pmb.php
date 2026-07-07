<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Konektor PMB Tazkia (Sistem Penerimaan Mahasiswa Baru)
    |--------------------------------------------------------------------------
    | Sumber data penerimaan (diterima/pendaftar) yang TIDAK ada di PDDikti Feeder.
    | REST sederhana, tanpa auth.
    |   GET {base}/api/rekap/mahasiswa/prodi → mhs masuk per prodi per tahun ajaran
    |
    | ⚠️ Host pmb.tazkia.ac.id mungkin internal-only — set PMB_ENABLED=true hanya
    |    bila aplikasi berjalan di jaringan yang dapat menjangkau host ini.
    */

    'enabled'  => env('PMB_ENABLED', false),
    'base_url' => rtrim(env('PMB_BASE_URL', 'https://pmb.tazkia.ac.id'), '/'),
    'timeout'  => (int) env('PMB_TIMEOUT', 30),
    'verify_ssl' => (bool) env('PMB_VERIFY_SSL', true),

    // Sumber metrik LKPS: kode metrik → endpoint rekap per prodi (format sama).
    //   mahasiswa/prodi  = pendaftar pasti masuk (Close Win/punya NIM) → DITERIMA
    //   pendaftar/prodi  = semua pendaftar tanpa filter status         → PENDAFTAR
    'sources' => [
        'JML_DITERIMA'  => 'api/rekap/mahasiswa/prodi',
        'JML_PENDAFTAR' => 'api/rekap/pendaftar/prodi',
    ],

    /*
    | Pemetaan nama prodi PMB → nama prodi resmi (LKPS), karena PMB sering pakai
    | nama ringkas ("Manajemen") sedangkan kita "Manajemen Bisnis Syariah".
    | Isi setelah melihat nama nyata dari endpoint. Kosong = pakai pencocokan fuzzy
    | (normalisasi + contains, dengan pertimbangan jenjang S1/S2/S3).
    | Format: 'NAMA DI PMB' => 'Nama Prodi Resmi'
    */
    'prodi_map' => [
        'Hukum Ekonomi Syariah'        => 'Hukum Ekonomi Islam',
        'Komunikasi & Penyiaran Islam' => 'Komunikasi Penyiaran Islam',
        // Teknik Informatika & Sistem Informasi belum ada di SPMI → otomatis dilewati
    ],
];
