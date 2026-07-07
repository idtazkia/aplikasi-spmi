<?php

namespace Database\Seeders;

use App\Models\AkreditasiInstrument;
use App\Models\ProgramStudi;
use App\Models\UnitKerja;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Menetapkan struktur institusi Universitas Islam Tazkia yang sebenarnya
 * beserta pemetaan lembaga akreditasi tiap jenjang:
 *
 *   Universitas              → BAN-PT IAPT (institusi)
 *   FEBS  (Ekonomi & Bisnis Syariah)
 *     S1: Ekonomi Syariah, Akuntansi Syariah, Manajemen Bisnis Syariah → LAMEMBA
 *     S2: Magister Ekonomi Syariah, Magister Akuntansi Syariah         → LAMEMBA
 *   Tarbiyah : Tadris IPS                  → LAMDIK
 *   Syariah  : Hukum Ekonomi Islam         → LAMSOSHUM
 *   Dakwah   : Komunikasi Penyiaran Islam  → LAMSOSHUM
 *
 * Menghapus data contoh yang tidak sesuai (Perbankan Syariah, FTIK/SI/TI).
 * Idempotent: pakai updateOrCreate/firstOrCreate.
 */
class StrukturInstitusiTazkiaSeeder extends Seeder
{
    public function run(): void
    {
        // 0) Pastikan instrumen LAMSOSHUM tersedia
        $lamsoshum = AkreditasiInstrument::firstOrCreate(
            ['kode' => 'lamsoshum'],
            [
                'nama'           => 'LAMSOSHUM (Ilmu Sosial dan Humaniora)',
                'level'          => 'program_studi',
                'lembaga'        => 'LAMSOSHUM',
                'skor_maksimal'  => 400.00,
                'grade_thresholds' => ['unggul' => 361, 'terakreditasi' => 200],
                'deskripsi'      => 'LAM Ilmu Sosial dan Humaniora — hukum, komunikasi, dakwah, dll.',
                'is_active'      => true,
            ]
        );

        $instBanptInst  = AkreditasiInstrument::where('lembaga', 'BAN-PT')->where('level', 'institusi')->value('id');
        $instBanptProdi = AkreditasiInstrument::where('lembaga', 'BAN-PT')->where('level', 'program_studi')->value('id');
        $instLamemba    = AkreditasiInstrument::where('lembaga', 'LAMEMBa')->value('id');
        $instLamdik     = AkreditasiInstrument::where('lembaga', 'LAMDIK')->value('id');
        $instLamsoshum  = $lamsoshum->id;

        $univ = UnitKerja::where('tipe_unit', 'universitas')->first();

        // 1) Bersihkan data contoh yang tidak sesuai struktur nyata
        $this->command?->info('— Menghapus prodi/fakultas yang tidak sesuai —');
        $this->hapusProdi('Perbankan Syariah');
        $this->hapusProdi('Sistem Informasi');
        $this->hapusProdi('Teknik Informatika');
        $this->hapusFakultasKosong('Fakultas Teknologi Informasi dan Komunikasi');

        // 2) Sesuaikan Fakultas Ekonomi & Bisnis → FEBS
        $febs = UnitKerja::where('tipe_unit', 'fakultas')
            ->where(function ($q) {
                $q->where('kode', 'FEBI')->orWhere('kode', 'FEBS')
                  ->orWhere('nama_unit', 'like', '%Ekonomi dan Bisnis%');
            })->first();
        if ($febs) {
            $febs->update([
                'nama_unit' => 'Fakultas Ekonomi dan Bisnis Syariah',
                'kode'      => 'FEBS',
            ]);
        } else {
            $febs = UnitKerja::create([
                'nama_unit' => 'Fakultas Ekonomi dan Bisnis Syariah',
                'tipe_unit' => 'fakultas', 'parent_id' => $univ?->id, 'kode' => 'FEBS',
                'is_active' => true, 'urutan' => 10,
            ]);
        }

        // 3) Fakultas tambahan
        $tarbiyah = $this->fakultas('Fakultas Tarbiyah', 'FTAR', $univ?->id, 11);
        $syariah  = $this->fakultas('Fakultas Syariah', 'FSYA', $univ?->id, 12);
        $dakwah   = $this->fakultas('Fakultas Dakwah', 'FDAK', $univ?->id, 13);

        // 4) Prodi sesuai struktur nyata
        $this->command?->info('— Menata prodi per fakultas —');
        // FEBS S1 (sudah ada → pastikan jenjang + instrumen LAMEMBA benar)
        $this->prodi('Ekonomi Syariah', 'ES', $febs->id, 's1', $instLamemba, 1);
        $this->prodi('Akuntansi Syariah', 'AKS', $febs->id, 's1', $instLamemba, 2);
        $this->prodi('Manajemen Bisnis Syariah', 'MBS', $febs->id, 's1', $instLamemba, 3);
        // FEBS S2
        $this->prodi('Magister Ekonomi Syariah', 'MES', $febs->id, 's2', $instLamemba, 4);
        $this->prodi('Magister Akuntansi Syariah', 'MAKS', $febs->id, 's2', $instLamemba, 5);
        // FEBS S3
        $this->prodi('Doktor Ekonomi Syariah', 'DES', $febs->id, 's3', $instLamemba, 6);
        // Tarbiyah
        $this->prodi('Tadris IPS', 'TIPS', $tarbiyah->id, 's1', $instLamdik, 1);
        // Syariah — masih BAN-PT (IAPS 5.0), belum pindah ke LAMSOSHUM
        $this->prodi('Hukum Ekonomi Islam', 'HEI', $syariah->id, 's1', $instBanptProdi ?? $instLamsoshum, 1);
        // Dakwah
        $this->prodi('Komunikasi Penyiaran Islam', 'KPI', $dakwah->id, 's1', $instLamsoshum, 1);

        // 5) Akreditasi institusi: Universitas → BAN-PT IAPT
        if ($univ && $instBanptInst && DB::getSchemaBuilder()->hasColumn('akreditasi_prodi_aktifs', 'unit_kerja_id')) {
            DB::table('akreditasi_prodi_aktifs')->updateOrInsert(
                ['unit_kerja_id' => $univ->id, 'akreditasi_instrument_id' => $instBanptInst, 'program_studi_id' => null],
                [
                    'peringkat'          => 'Baik Sekali',
                    'no_sk'              => '—',
                    'tanggal_sk'         => now(),
                    'masa_berlaku_mulai' => now(),
                    'masa_berlaku_akhir' => now()->addYears(5),
                    'status'             => 'aktif',
                    'catatan'            => 'Akreditasi institusi (placeholder, lengkapi dgn SK resmi).',
                    'created_by'         => 1,
                    'updated_at'         => now(),
                    'created_at'         => now(),
                ]
            );
            $this->command?->info('  · Universitas → BAN-PT IAPT terpetakan');
        } else {
            $this->command?->warn('  · Lewati akreditasi institusi (kolom unit_kerja_id belum ada — jalankan migration dulu)');
        }

        $this->command?->info('Selesai. Struktur institusi Tazkia tertata.');
    }

    private function fakultas(string $nama, string $kode, ?int $parentId, int $urutan): UnitKerja
    {
        return UnitKerja::firstOrCreate(
            ['kode' => $kode],
            ['nama_unit' => $nama, 'tipe_unit' => 'fakultas', 'parent_id' => $parentId, 'is_active' => true, 'urutan' => $urutan]
        );
    }

    private function prodi(string $nama, string $kode, int $fakultasUnitId, string $jenjang, ?int $instrumenId, int $urutan): void
    {
        // a) unit_kerja (tipe program_studi) sebagai simpul organisasi
        $unit = UnitKerja::updateOrCreate(
            ['kode' => $kode],
            [
                'nama_unit' => $nama, 'tipe_unit' => 'program_studi',
                'parent_id' => $fakultasUnitId, 'is_active' => true, 'urutan' => $urutan,
            ]
        );

        // b) program_studi (entitas akademik + akreditasi)
        //    Cocokkan by NAMA agar tidak menduplikasi prodi lama yang berkode berbeda.
        ProgramStudi::updateOrCreate(
            ['nama' => $nama],
            [
                'unit_kerja_id'            => $unit->id,
                'akreditasi_instrument_id' => $instrumenId,
                'kode'                     => $kode,
                'jenjang'                  => $jenjang,
                'is_active'                => true,
            ]
        );
    }

    private function hapusProdi(string $nama): void
    {
        $ps = ProgramStudi::where('nama', $nama)->first();
        if ($ps) {
            $unitId = $ps->unit_kerja_id;
            $ps->delete();
            if ($unitId) UnitKerja::where('id', $unitId)->where('tipe_unit', 'program_studi')->delete();
            $this->command?->info("  · Dihapus prodi: {$nama}");
        }
    }

    private function hapusFakultasKosong(string $nama): void
    {
        $fak = UnitKerja::where('nama_unit', $nama)->where('tipe_unit', 'fakultas')->first();
        if ($fak && UnitKerja::where('parent_id', $fak->id)->doesntExist()) {
            $fak->delete();
            $this->command?->info("  · Dihapus fakultas kosong: {$nama}");
        }
    }
}
