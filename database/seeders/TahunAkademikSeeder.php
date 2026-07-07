<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\TahunAkademik;

class TahunAkademikSeeder extends Seeder
{
    public function run(): void
    {
        // Deactivate all first
        TahunAkademik::query()->update(['is_aktif' => false]);

        $semesters = [
            ['nama' => '2024/2025 Ganjil', 'tahun_mulai' => 2024, 'tahun_selesai' => 2025, 'semester' => 'ganjil', 'is_aktif' => false],
            ['nama' => '2024/2025 Genap',  'tahun_mulai' => 2024, 'tahun_selesai' => 2025, 'semester' => 'genap',  'is_aktif' => false],
            ['nama' => '2025/2026 Ganjil', 'tahun_mulai' => 2025, 'tahun_selesai' => 2026, 'semester' => 'ganjil', 'is_aktif' => false],
            ['nama' => '2025/2026 Genap',  'tahun_mulai' => 2025, 'tahun_selesai' => 2026, 'semester' => 'genap',  'is_aktif' => true],
            ['nama' => '2026/2027 Ganjil', 'tahun_mulai' => 2026, 'tahun_selesai' => 2027, 'semester' => 'ganjil', 'is_aktif' => false],
            ['nama' => '2026/2027 Genap',  'tahun_mulai' => 2026, 'tahun_selesai' => 2027, 'semester' => 'genap',  'is_aktif' => false],
        ];

        foreach ($semesters as $data) {
            TahunAkademik::updateOrCreate(
                ['tahun_mulai' => $data['tahun_mulai'], 'semester' => $data['semester']],
                $data
            );
        }

        $this->command->info('TahunAkademik 2024–2027 berhasil di-seed (aktif: 2025/2026 Genap).');
    }
}
