<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\AkreditasiInstrument;
use App\Models\InstrumentCriteria;

class AkreditasiInstrumentSeeder extends Seeder
{
    public function run(): void
    {
        // 1. BAN-PT IAPT 4.0 (Institusi)
        $banptInstitusi = AkreditasiInstrument::create([
            'nama' => 'BAN-PT IAPT 4.0 (Institusi)',
            'kode' => 'banpt_iapt',
            'level' => 'institusi',
            'lembaga' => 'BAN-PT',
            'skor_maksimal' => 100,
            'grade_thresholds' => ['terakreditasi' => 80],
            'deskripsi' => 'Instrumen Akreditasi Perguruan Tinggi 4.0 - sistem biner terakreditasi/tidak',
            'is_active' => true,
        ]);
        foreach ([
            ['kode'=>'C1','nama'=>'Budaya Mutu','bobot'=>25,'urutan'=>1],
            ['kode'=>'C2','nama'=>'Relevansi','bobot'=>25,'urutan'=>2],
            ['kode'=>'C3','nama'=>'Akuntabilitas','bobot'=>25,'urutan'=>3],
            ['kode'=>'C4','nama'=>'Diferensiasi Misi','bobot'=>25,'urutan'=>4],
        ] as $c) {
            InstrumentCriteria::create(array_merge($c, ['akreditasi_instrument_id' => $banptInstitusi->id, 'kategori' => 'umum']));
        }

        // 2. BAN-PT IAPS 5.0 (Program Studi Umum)
        $banptProdi = AkreditasiInstrument::create([
            'nama' => 'BAN-PT IAPS 5.0 (Program Studi)',
            'kode' => 'banpt_iaps',
            'level' => 'program_studi',
            'lembaga' => 'BAN-PT',
            'skor_maksimal' => 200,
            'grade_thresholds' => ['terakreditasi' => 80, 'unggul' => 160],
            'deskripsi' => 'Instrumen Akreditasi Program Studi 5.0 - 4 kriteria CRAM',
            'is_active' => true,
        ]);
        foreach ([
            ['kode'=>'C1','nama'=>'Budaya Mutu','bobot'=>25,'urutan'=>1],
            ['kode'=>'C2','nama'=>'Relevansi','bobot'=>25,'urutan'=>2],
            ['kode'=>'C3','nama'=>'Akuntabilitas','bobot'=>25,'urutan'=>3],
            ['kode'=>'C4','nama'=>'Diferensiasi Misi','bobot'=>25,'urutan'=>4],
        ] as $c) {
            InstrumentCriteria::create(array_merge($c, ['akreditasi_instrument_id' => $banptProdi->id, 'kategori' => 'umum']));
        }

        // 3. LAMEMBa
        $lamemba = AkreditasiInstrument::create([
            'nama' => 'LAMEMBa (Ekonomi, Manajemen, Bisnis, Akuntansi)',
            'kode' => 'lamemba',
            'level' => 'program_studi',
            'lembaga' => 'LAMEMBa',
            'skor_maksimal' => 400,
            'grade_thresholds' => ['terakreditasi' => 200, 'unggul' => 361],
            'deskripsi' => 'Instrumen Akreditasi LAMEMBa 2025 - 7 kriteria, 21 dimensi, 58 indikator',
            'is_active' => true,
        ]);
        foreach ([
            ['kode'=>'C1','nama'=>'Orientasi Strategis','bobot'=>10,'urutan'=>1,'kategori'=>'umum'],
            ['kode'=>'C2','nama'=>'Tata Pamong dan Tata Kelola','bobot'=>10,'urutan'=>2,'kategori'=>'umum'],
            ['kode'=>'C3','nama'=>'Pengelolaan Mahasiswa','bobot'=>15,'urutan'=>3,'kategori'=>'input'],
            ['kode'=>'C4','nama'=>'Pengelolaan Dosen dan Tenaga Kependidikan','bobot'=>15,'urutan'=>4,'kategori'=>'input'],
            ['kode'=>'C5','nama'=>'Keuangan dan Sarana Prasarana','bobot'=>10,'urutan'=>5,'kategori'=>'input'],
            ['kode'=>'C6','nama'=>'Pendidikan dan Pengajaran','bobot'=>20,'urutan'=>6,'kategori'=>'proses'],
            ['kode'=>'C7','nama'=>'Penelitian dan Pengabdian kepada Masyarakat','bobot'=>20,'urutan'=>7,'kategori'=>'output'],
        ] as $c) {
            InstrumentCriteria::create(array_merge($c, ['akreditasi_instrument_id' => $lamemba->id]));
        }

        // 4. LAMDIK
        $lamdik = AkreditasiInstrument::create([
            'nama' => 'LAMDIK (Kependidikan)',
            'kode' => 'lamdik',
            'level' => 'program_studi',
            'lembaga' => 'LAMDIK',
            'skor_maksimal' => 400,
            'grade_thresholds' => ['terakreditasi' => 200, 'unggul_3thn' => 321, 'unggul_5thn' => 361],
            'deskripsi' => 'Instrumen LAMDIK IAPS 2.0 - 9 kriteria, input 20% / proses 35% / output 45%',
            'is_active' => true,
        ]);
        foreach ([
            ['kode'=>'C1','nama'=>'Visi Keilmuan Program Studi','bobot'=>5,'urutan'=>1,'kategori'=>'umum'],
            ['kode'=>'C2','nama'=>'Tata Kelola Unit Pengelola Program Studi','bobot'=>7.5,'urutan'=>2,'kategori'=>'umum'],
            ['kode'=>'C3','nama'=>'Mahasiswa','bobot'=>6.5,'urutan'=>3,'kategori'=>'input'],
            ['kode'=>'C4','nama'=>'Dosen dan Tenaga Kependidikan','bobot'=>7,'urutan'=>4,'kategori'=>'input'],
            ['kode'=>'C5','nama'=>'Keuangan, Sarana, dan Prasarana Pendidikan','bobot'=>6.5,'urutan'=>5,'kategori'=>'input'],
            ['kode'=>'C6','nama'=>'Pendidikan','bobot'=>14,'urutan'=>6,'kategori'=>'proses'],
            ['kode'=>'C7','nama'=>'Penelitian','bobot'=>7.5,'urutan'=>7,'kategori'=>'proses'],
            ['kode'=>'C8','nama'=>'Pengabdian kepada Masyarakat','bobot'=>7.5,'urutan'=>8,'kategori'=>'proses'],
            ['kode'=>'C9','nama'=>'Penjaminan Mutu','bobot'=>11,'urutan'=>9,'kategori'=>'output'],
        ] as $c) {
            InstrumentCriteria::create(array_merge($c, ['akreditasi_instrument_id' => $lamdik->id]));
        }

        // 5. LAM Teknik
        $lamteknik = AkreditasiInstrument::create([
            'nama' => 'LAM Teknik (Keteknikan)',
            'kode' => 'lamteknik',
            'level' => 'program_studi',
            'lembaga' => 'LAM Teknik',
            'skor_maksimal' => 400,
            'grade_thresholds' => ['baik' => 200, 'baik_sekali' => 301, 'unggul' => 361],
            'deskripsi' => 'Instrumen LAM Teknik 2025 - 7 kriteria berbasis output dan outcome',
            'is_active' => true,
        ]);
        foreach ([
            ['kode'=>'C1','nama'=>'Diferensiasi Misi','bobot'=>10,'urutan'=>1,'kategori'=>'umum'],
            ['kode'=>'C2','nama'=>'Akuntabilitas','bobot'=>10,'urutan'=>2,'kategori'=>'umum'],
            ['kode'=>'C3','nama'=>'Relevansi Pendidikan, Penelitian, dan PkM','bobot'=>20,'urutan'=>3,'kategori'=>'proses'],
            ['kode'=>'C4','nama'=>'Sumber Daya Manusia','bobot'=>15,'urutan'=>4,'kategori'=>'input'],
            ['kode'=>'C5','nama'=>'Sarana dan Prasarana','bobot'=>10,'urutan'=>5,'kategori'=>'input'],
            ['kode'=>'C6','nama'=>'Mahasiswa dan Luaran Mahasiswa','bobot'=>25,'urutan'=>6,'kategori'=>'output'],
            ['kode'=>'C7','nama'=>'Penjaminan Mutu','bobot'=>10,'urutan'=>7,'kategori'=>'umum'],
        ] as $c) {
            InstrumentCriteria::create(array_merge($c, ['akreditasi_instrument_id' => $lamteknik->id]));
        }
    }
}
