<?php

namespace Database\Seeders;

use App\Models\BuktiDokumenKatalog;
use App\Models\StandarBuktiDokumen;
use App\Models\StandarMutu;
use Illuminate\Database\Seeder;

/**
 * Tautkan Standar Mutu -> Katalog Bukti Dokumen, diekstrak dari kolom X (Contoh Bukti Dokumen
 * Pemenuhan Indikator) kelima file Standar_Mutu_*_FINAL_v2.x.xlsx, dikelompokkan per Kode
 * Standar (kolom Q) lalu diambil semua kode BK## yang disebut di baris2 butir standar itu.
 * Jalankan BuktiDokumenKatalogSeeder lebih dulu. Idempoten: cek sebelum attach.
 */
class StandarBuktiDokumenSeeder extends Seeder
{
    public function run(): void
    {
        $map = json_decode(file_get_contents(__DIR__.'/data/standar_bukti_dokumen_map.json'), true);

        foreach ($map as $kode => $bkCodes) {
            $standar = StandarMutu::where('kode', $kode)->first();
            if (! $standar) {
                $this->command?->warn("Kode standar tidak ditemukan, dilewati: {$kode}");
                continue;
            }

            foreach ($bkCodes as $bkKode) {
                $katalog = BuktiDokumenKatalog::where('kode', $bkKode)->first();
                if (! $katalog) {
                    $this->command?->warn("Kode katalog bukti tidak ditemukan, dilewati: {$bkKode}");
                    continue;
                }

                StandarBuktiDokumen::firstOrCreate([
                    'standar_mutu_id'          => $standar->id,
                    'bukti_dokumen_katalog_id' => $katalog->id,
                ]);
            }
        }
    }
}
