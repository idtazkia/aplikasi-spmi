<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Konektor PDDikti Feeder (Neo Feeder Web Service v2.1)
    |--------------------------------------------------------------------------
    | Endpoint: POST {base_url}  (mis. http://host:8082/ws/live2.php)
    | Auth    : {"act":"GetToken","username":..,"password":..} → data.token
    | Data    : {"act":"GetListXxx","token":..,"filter":..,"limit":..,"offset":..}
    |
    | Aktifkan & isi kredensial lewat .env saat akses Feeder kampus tersedia.
    */

    'enabled'  => env('PDDIKTI_ENABLED', false),
    'base_url' => env('PDDIKTI_BASE_URL', 'https://feeder.tazkia.ac.id/ws/live2.php'),
    'username' => env('PDDIKTI_USERNAME', ''),
    'password' => env('PDDIKTI_PASSWORD', ''),
    'timeout'  => env('PDDIKTI_TIMEOUT', 30),
    'verify_ssl' => env('PDDIKTI_VERIFY_SSL', true),

    // Cache token (detik). Token Feeder umumnya berumur beberapa jam.
    'token_ttl' => env('PDDIKTI_TOKEN_TTL', 3600),

    /*
    |--------------------------------------------------------------------------
    | Pemetaan Metrik LKPS → Query Feeder
    |--------------------------------------------------------------------------
    | Tiap entri menghasilkan nilai satu metrik LKPS (kode metrik = key).
    | Hanya metrik yang DATANYA ADA di PDDikti Feeder (mahasiswa & dosen).
    | Metrik lain (publikasi, penelitian, PkM, keuangan) berasal dari sumber
    | lain (SISTER/internal) → tetap via Excel/manual.
    |
    | Tipe:
    |   - 'count'      : hitung jumlah baris hasil act (pakai count_act bila ada)
    | Placeholder {id_prodi} & {id_periode} disubstitusi saat runtime.
    | NB: nama kolom filter & kode jenjang dapat berbeda antar versi Feeder —
    |     verifikasi terhadap Feeder kampus Anda lalu sesuaikan di sini.
    | Diverifikasi terhadap Feeder Tazkia (feeder.tazkia.ac.id) — kolom & nilai
    | status sudah disesuaikan dengan respons nyata.
    */
    'metric_queries' => [

        // ✅ Mahasiswa aktif PER SEMESTER (AKM) — beda tiap semester via {id_semester}.
        //    GetListPerkuliahanMahasiswa = 1 baris per mhs yang kuliah di semester itu.
        'JML_MHS_AKTIF' => [
            'tipe'      => 'count',
            'act'       => 'GetListPerkuliahanMahasiswa',
            'count_act' => null, // tak ada count act → hitung baris hasil list
            'filter'    => "id_prodi='{id_prodi}' AND id_semester='{id_semester}' AND id_status_mahasiswa='A'",
            'satuan'    => 'orang',
        ],

        // ✅ Dosen tetap = penugasan homebase aktif (GetListPenugasanDosen), distinct dosen
        'JML_DOSEN_TETAP' => [
            'tipe'   => 'dosen_tetap',
            'satuan' => 'orang',
        ],

        // ✅ Dosen S3 = dosen tetap yang punya riwayat pendidikan S3 (GetRiwayatPendidikanDosen)
        'JML_DOSEN_S3' => [
            'tipe'   => 'dosen_s3',
            'satuan' => 'orang',
        ],

        // Catatan: JML_DITERIMA kini ditarik dari konektor PMB (spmb.tazkia.ac.id),
        // sumber otoritatif penerimaan (4 tahun, per prodi). Lihat config/pmb.php.
    ],
];
