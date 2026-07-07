<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Konektor SISTER (Sistem Informasi Sumber Daya Terintegrasi)
    |--------------------------------------------------------------------------
    | SISTER mengelola portofolio Tridharma dosen: publikasi, penelitian, PkM.
    | Konektor ini mengisi metrik LKPS yang BUKAN dari PDDikti Feeder.
    |
    | ⚠️ Kontrak API SISTER BELUM diverifikasi (beda versi bisa berbeda).
    |    Nilai di bawah adalah placeholder yang dapat disesuaikan via .env /
    |    config tanpa mengubah kode, mengikuti pola web service umum:
    |      POST {base_url}  body JSON {"act":"GetToken","username":..,"password":..}
    |      → {"data":{"token":".."}}
    |    Saat endpoint & dokumentasi resmi tersedia, sesuaikan bagian
    |    'auth' dan 'metric_queries' lalu uji (lihat command `sister:sync`).
    */

    'enabled'  => env('SISTER_ENABLED', false),
    // API SISTER (REST) — host terverifikasi resolve & merespons /authorize.
    // Produksi: sister-api.kemdiktisaintek.go.id/ws.php/1.0 (sandbox: .../ws-sandbox.php/1.0)
    'base_url' => env('SISTER_BASE_URL', 'https://sister-api.kemdiktisaintek.go.id/ws.php/1.0'),
    'username' => env('SISTER_USERNAME', ''),       // kredensial WS dari Manajemen Akses SISTER PT
    'password' => env('SISTER_PASSWORD', ''),
    'id_pengguna' => env('SISTER_ID_PENGGUNA', ''), // id pengguna WS (dari Manajemen Akses)
    'timeout'  => env('SISTER_TIMEOUT', 30),
    'verify_ssl' => env('SISTER_VERIFY_SSL', true),
    'token_ttl' => env('SISTER_TOKEN_TTL', 3600),

    /*
    | Kontrak REST resmi SISTER (Pusat Informasi API):
    |   Auth : POST {base}/authorize {username,password,id_pengguna} → token (60 mnt)
    |   Data : GET {base}/{path} dgn header Authorization: Bearer {token}
    */
    'auth' => [
        'endpoint'   => 'authorize',
        'token_path' => 'token',     // fallback 'data.token' ditangani klien
    ],
    'request' => [
        'data_path' => 'data',       // lokasi array hasil; fallback root bila tak ada
    ],

    // Endpoint referensi untuk resolusi id_sdm dosen dari NIDN
    'referensi_sdm' => env('SISTER_REF_SDM', 'referensi/sdm'),

    // Jendela tahun portofolio per LKPS: TS-(n-1) … TS (default 3 = TS-2…TS).
    // Item dihitung per tahun berdasarkan tanggalnya; yang tanpa tanggal tak masuk hitungan.
    // Set 0 untuk HITUNG SEMUA (lifetime, nilai sama tiap tahun).
    'rentang_tahun' => (int) env('SISTER_RENTANG_TAHUN', 3),

    /*
    |--------------------------------------------------------------------------
    | Pemetaan Metrik LKPS → Endpoint SISTER (portofolio dosen)
    |--------------------------------------------------------------------------
    | Pola: untuk tiap dosen homebase prodi (NIDN dari PDDikti → id_sdm via
    | referensi), GET endpoint portofolio, hitung item dalam jendela tahun TS,
    | lalu dijumlahkan se-prodi.
    */
    'metric_queries' => [
        'JML_PUBLIKASI'  => ['path' => 'publikasi',  'satuan' => 'judul'],
        'JML_PENELITIAN' => ['path' => 'penelitian', 'satuan' => 'judul'],
        'JML_PKM'        => ['path' => 'pengabdian', 'satuan' => 'kegiatan'],
    ],

    /*
    | Jabatan akademik (fungsional) dosen — GET /jabatan_fungsional?id_sdm=
    | Mengisi JML_DOSEN_LEKTOR = jumlah dosen tetap dgn jabatan TERKINI Lektor ke atas.
    */
    'jabatan' => [
        'metrik'        => 'JML_DOSEN_LEKTOR',
        'path'          => 'jabatan_fungsional',
        'lektor_keatas' => ['lektor', 'lektor kepala', 'profesor', 'guru besar'], // dicocokkan lowercase
    ],

    // Sertifikasi dosen (serdos) — GET /sertifikasi_dosen?id_sdm= ; ada isi = bersertifikat
    'serdos' => [
        'metrik' => 'JML_DOSEN_SERDOS',
        'path'   => 'sertifikasi_dosen',
    ],

    // Pendidikan formal — GET /pendidikan_formal?id_sdm= (jenjang_pendidikan S1/S2/S3 → terakhir)
    'pendidikan_path' => 'pendidikan_formal',
];
