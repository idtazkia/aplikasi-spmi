<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\UnitKerja;

class UnitKerjaSeeder extends Seeder
{
    public function run(): void
    {
        // Universitas
        $universitas = UnitKerja::create(['nama_unit' => 'Universitas Islam Tazkia', 'tipe_unit' => 'universitas', 'kode' => 'UIT', 'urutan' => 1]);

        // Lembaga
        $lpm = UnitKerja::create(['nama_unit' => 'Lembaga Penjaminan Mutu (LPM)', 'tipe_unit' => 'lembaga', 'kode' => 'LPM', 'parent_id' => $universitas->id, 'urutan' => 2]);
        $lppm = UnitKerja::create(['nama_unit' => 'Lembaga Penelitian dan Pengabdian Masyarakat (LPPM)', 'tipe_unit' => 'lembaga', 'kode' => 'LPPM', 'parent_id' => $universitas->id, 'urutan' => 3]);

        // Fakultas (sesuai Tazkia)
        $febi = UnitKerja::create(['nama_unit' => 'Fakultas Ekonomi dan Bisnis Islam', 'tipe_unit' => 'fakultas', 'kode' => 'FEBI', 'parent_id' => $universitas->id, 'urutan' => 10]);
        $ftik = UnitKerja::create(['nama_unit' => 'Fakultas Teknologi Informasi dan Komunikasi', 'tipe_unit' => 'fakultas', 'kode' => 'FTIK', 'parent_id' => $universitas->id, 'urutan' => 11]);

        // Program Studi FEBI
        UnitKerja::create(['nama_unit' => 'Ekonomi Syariah', 'tipe_unit' => 'program_studi', 'kode' => 'ES', 'parent_id' => $febi->id, 'urutan' => 1]);
        UnitKerja::create(['nama_unit' => 'Perbankan Syariah', 'tipe_unit' => 'program_studi', 'kode' => 'PBS', 'parent_id' => $febi->id, 'urutan' => 2]);
        UnitKerja::create(['nama_unit' => 'Akuntansi Syariah', 'tipe_unit' => 'program_studi', 'kode' => 'AKS', 'parent_id' => $febi->id, 'urutan' => 3]);
        UnitKerja::create(['nama_unit' => 'Manajemen Bisnis Syariah', 'tipe_unit' => 'program_studi', 'kode' => 'MBS', 'parent_id' => $febi->id, 'urutan' => 4]);

        // Program Studi FTIK
        UnitKerja::create(['nama_unit' => 'Sistem Informasi', 'tipe_unit' => 'program_studi', 'kode' => 'SI', 'parent_id' => $ftik->id, 'urutan' => 1]);
        UnitKerja::create(['nama_unit' => 'Teknik Informatika', 'tipe_unit' => 'program_studi', 'kode' => 'TI', 'parent_id' => $ftik->id, 'urutan' => 2]);
    }
}
