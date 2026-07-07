<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ProgramStudi;
use App\Models\UnitKerja;
use App\Models\AkreditasiInstrument;

class ProgramStudiSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            [
                'nama_unit'          => 'Ekonomi Syariah',
                'kode'               => 'ES-S1',
                'jenjang'            => 's1',
                'instrument_kode'    => 'lamemba',
                'status_akreditasi'  => 'Baik Sekali',
                'berlaku_sampai'     => '2027-05-31',
            ],
            [
                'nama_unit'          => 'Perbankan Syariah',
                'kode'               => 'PS-S1',
                'jenjang'            => 's1',
                'instrument_kode'    => 'lamemba',
                'status_akreditasi'  => 'Baik',
                'berlaku_sampai'     => '2026-09-30',
            ],
            [
                'nama_unit'          => 'Akuntansi Syariah',
                'kode'               => 'AS-S1',
                'jenjang'            => 's1',
                'instrument_kode'    => 'lamemba',
                'status_akreditasi'  => 'Baik',
                'berlaku_sampai'     => '2027-03-31',
            ],
            [
                'nama_unit'          => 'Manajemen Bisnis Syariah',
                'kode'               => 'MBS-S1',
                'jenjang'            => 's1',
                'instrument_kode'    => 'lamemba',
                'status_akreditasi'  => 'Baik Sekali',
                'berlaku_sampai'     => '2028-01-31',
            ],
            [
                'nama_unit'          => 'Sistem Informasi',
                'kode'               => 'SI-S1',
                'jenjang'            => 's1',
                'instrument_kode'    => 'banpt_iaps',
                'status_akreditasi'  => 'Baik',
                'berlaku_sampai'     => '2026-06-30',
            ],
            [
                'nama_unit'          => 'Teknik Informatika',
                'kode'               => 'TI-S1',
                'jenjang'            => 's1',
                'instrument_kode'    => 'lamteknik',
                'status_akreditasi'  => 'Baik',
                'berlaku_sampai'     => '2027-07-31',
            ],
        ];

        $created = 0;
        $updated = 0;

        foreach ($data as $row) {
            $unitKerja  = UnitKerja::where('nama_unit', $row['nama_unit'])->first();
            $instrumentId = AkreditasiInstrument::where('kode', $row['instrument_kode'])->value('id');

            if (! $unitKerja) {
                $this->command->warn("Unit kerja tidak ditemukan: {$row['nama_unit']}");
                continue;
            }

            $nama = $row['nama_unit'];

            $exists = ProgramStudi::where('kode', $row['kode'])->exists();

            ProgramStudi::updateOrCreate(
                ['kode' => $row['kode']],
                [
                    'unit_kerja_id'             => $unitKerja->id,
                    'akreditasi_instrument_id'  => $instrumentId,
                    'nama'                      => $nama,
                    'jenjang'                   => $row['jenjang'],
                    'status_akreditasi'         => $row['status_akreditasi'],
                    'akreditasi_berlaku_sampai' => $row['berlaku_sampai'],
                    'is_active'                 => true,
                ]
            );

            if ($exists) {
                $updated++;
            } else {
                $created++;
            }
        }

        $this->command->info("ProgramStudiSeeder selesai: {$created} dibuat, {$updated} diperbarui.");
    }
}
