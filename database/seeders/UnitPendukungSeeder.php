<?php

namespace Database\Seeders;

use App\Models\UnitKerja;
use Illuminate\Database\Seeder;

/**
 * Unit kerja pendukung (biro/UPT/bagian) di bawah universitas.
 * LPM & LPPM sudah ada (tipe lembaga). Di sini menambah unit pendukung lainnya.
 */
class UnitPendukungSeeder extends Seeder
{
    public function run(): void
    {
        $univ = UnitKerja::where('tipe_unit', 'universitas')->first();
        $mulai = (int) (UnitKerja::max('urutan') ?? 13);

        $units = [
            ['IT',     'Biro Teknologi & Sistem Informasi'],
            ['SDM',    'Biro Sumber Daya Manusia'],
            ['KEU',    'Biro Keuangan'],
            ['AKD',    'Biro Administrasi Akademik'],
            ['UMUM',   'Biro Umum (General Affairs)'],
            ['MTK',    'Unit Matrikulasi'],
            ['PERPUS', 'Perpustakaan'],
            ['HUMAS',  'Humas & Publikasi'],
            ['KMHS',   'Kemahasiswaan'],
            ['KERMA',  'Kerjasama'],
        ];

        foreach ($units as $i => [$kode, $nama]) {
            UnitKerja::updateOrCreate(
                ['kode' => $kode],
                [
                    'nama_unit'  => $nama,
                    'tipe_unit'  => 'unit_pendukung',
                    'parent_id'  => $univ?->id,
                    'is_active'  => true,
                    'urutan'     => $mulai + $i + 1,
                ]
            );
        }

        $this->command?->info('UnitPendukungSeeder: ' . count($units) . ' unit pendukung disiapkan.');
    }
}
