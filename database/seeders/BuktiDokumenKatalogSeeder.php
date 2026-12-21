<?php

namespace Database\Seeders;

use App\Models\BuktiDokumenKatalog;
use Illuminate\Database\Seeder;

/**
 * Impor katalog contoh bukti dokumen (kode BK01..BK90, 89 baris) dari sheet "Katalog Bukti
 * Dokumen" — identik di kelima file Standar_Mutu_*_FINAL_v2.x.xlsx (naskah TA 2026/2027).
 * Idempoten: updateOrCreate per kode, aman dijalankan ulang.
 */
class BuktiDokumenKatalogSeeder extends Seeder
{
    public function run(): void
    {
        $items = json_decode(file_get_contents(__DIR__.'/data/katalog_bukti_dokumen.json'), true);

        foreach ($items as $item) {
            BuktiDokumenKatalog::updateOrCreate(
                ['kode' => $item['kode']],
                [
                    'kelompok'         => $item['kelompok'] ?? null,
                    'nama'             => $item['nama'],
                    'contoh_nama_file' => $item['contoh_nama_file'] ?? null,
                    'bentuk'           => $item['bentuk'] ?? null,
                    'status_iso75'     => $item['status_iso75'] ?? null,
                    'pic_kode'         => $item['pic_kode'] ?? null,
                    'pengesah'         => $item['pengesah'] ?? null,
                    'lokasi_simpan'    => $item['lokasi_simpan'] ?? null,
                    'frekuensi'        => $item['frekuensi'] ?? null,
                    'rujukan_iso21001' => $item['rujukan_iso21001'] ?? null,
                ]
            );
        }
    }
}
