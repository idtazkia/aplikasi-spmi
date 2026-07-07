<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\AkreditasiInstrument;
use App\Models\InstrumentCriteria;
use App\Models\InstrumentIndicator;

class InstrumentIndicatorSeeder extends Seeder
{
    public function run(): void
    {
        $lamembaId = AkreditasiInstrument::where('kode', 'lamemba')->value('id');

        if (! $lamembaId) {
            $this->command->error('Instrumen LAMEMBa tidak ditemukan. Pastikan AkreditasiInstrumentSeeder sudah dijalankan.');
            return;
        }

        $indicatorsByCriteria = [
            'C1' => [
                'kategori'   => 'umum',
                'indicators' => [
                    ['kode' => 'I1.1', 'nama' => 'Kejelasan Visi, Misi, Tujuan, dan Sasaran PS',                      'bobot' => 20, 'satuan' => 'skor', 'urutan' => 1],
                    ['kode' => 'I1.2', 'nama' => 'Kesesuaian Visi-Misi dengan Rencana Strategis Universitas',         'bobot' => 20, 'satuan' => null,   'urutan' => 2],
                    ['kode' => 'I1.3', 'nama' => 'Strategi Pencapaian Sasaran dan Target Terukur',                    'bobot' => 20, 'satuan' => null,   'urutan' => 3],
                    ['kode' => 'I1.4', 'nama' => 'Sistem Monitoring dan Evaluasi Pencapaian Visi-Misi',               'bobot' => 20, 'satuan' => null,   'urutan' => 4],
                    ['kode' => 'I1.5', 'nama' => 'Keterlibatan Pemangku Kepentingan dalam Perumusan Visi-Misi',       'bobot' => 20, 'satuan' => null,   'urutan' => 5],
                ],
            ],
            'C2' => [
                'kategori'   => 'umum',
                'indicators' => [
                    ['kode' => 'I2.1', 'nama' => 'Sistem Tata Pamong yang Menjamin Akuntabilitas Kelembagaan',        'bobot' => 20, 'satuan' => null,   'urutan' => 1],
                    ['kode' => 'I2.2', 'nama' => 'Kepemimpinan Operasional dan Organisasional',                       'bobot' => 20, 'satuan' => null,   'urutan' => 2],
                    ['kode' => 'I2.3', 'nama' => 'Sistem Pengelolaan Administrasi dan Penjaminan Mutu Internal',      'bobot' => 20, 'satuan' => null,   'urutan' => 3],
                    ['kode' => 'I2.4', 'nama' => 'Kerjasama Nasional dan Internasional yang Relevan',                 'bobot' => 20, 'satuan' => null,   'urutan' => 4],
                    ['kode' => 'I2.5', 'nama' => 'Sistem Informasi dan Komunikasi yang Mendukung Tata Kelola',        'bobot' => 20, 'satuan' => null,   'urutan' => 5],
                ],
            ],
            'C3' => [
                'kategori'   => 'input',
                'indicators' => [
                    ['kode' => 'I3.1', 'nama' => 'Rasio Pendaftar terhadap Mahasiswa Diterima (Daya Tarik PS)',       'bobot' => 20, 'satuan' => 'rasio', 'urutan' => 1],
                    ['kode' => 'I3.2', 'nama' => 'Jumlah Mahasiswa Aktif',                                            'bobot' => 20, 'satuan' => 'orang', 'urutan' => 2],
                    ['kode' => 'I3.3', 'nama' => 'Layanan Kemahasiswaan dan Kegiatan Ekstrakurikuler',                'bobot' => 20, 'satuan' => null,    'urutan' => 3],
                    ['kode' => 'I3.4', 'nama' => 'Ketersediaan Beasiswa dan Bantuan Pendidikan',                      'bobot' => 20, 'satuan' => '%',     'urutan' => 4],
                    ['kode' => 'I3.5', 'nama' => 'Layanan Bimbingan Akademik dan Konseling Mahasiswa',                'bobot' => 20, 'satuan' => null,    'urutan' => 5],
                ],
            ],
            'C4' => [
                'kategori'   => 'input',
                'indicators' => [
                    ['kode' => 'I4.1', 'nama' => 'Rasio Dosen Tetap terhadap Mahasiswa',                              'bobot' => 25, 'satuan' => 'rasio', 'urutan' => 1],
                    ['kode' => 'I4.2', 'nama' => 'Persentase Dosen Tetap Bergelar Doktor (S3)',                        'bobot' => 25, 'satuan' => '%',     'urutan' => 2],
                    ['kode' => 'I4.3', 'nama' => 'Jabatan Akademik Dosen Tetap (Rata-rata Lektor ke atas)',            'bobot' => 25, 'satuan' => '%',     'urutan' => 3],
                    ['kode' => 'I4.4', 'nama' => 'Beban Kerja Dosen Sesuai Standar Dikti',                            'bobot' => 25, 'satuan' => '%',     'urutan' => 4],
                ],
            ],
            'C5' => [
                'kategori'   => 'input',
                'indicators' => [
                    ['kode' => 'I5.1', 'nama' => 'Pembiayaan Pendidikan per Mahasiswa per Tahun',                     'bobot' => 25, 'satuan' => 'juta Rp', 'urutan' => 1],
                    ['kode' => 'I5.2', 'nama' => 'Ketersediaan Ruang Kelas dan Laboratorium Sesuai Standar',          'bobot' => 25, 'satuan' => null,      'urutan' => 2],
                    ['kode' => 'I5.3', 'nama' => 'Sistem Perpustakaan dan Akses E-Resources',                         'bobot' => 25, 'satuan' => null,      'urutan' => 3],
                    ['kode' => 'I5.4', 'nama' => 'Sistem Teknologi Informasi Pendukung Proses Belajar-Mengajar',      'bobot' => 25, 'satuan' => null,      'urutan' => 4],
                ],
            ],
            'C6' => [
                'kategori'   => 'proses',
                'indicators' => [
                    ['kode' => 'I6.1', 'nama' => 'Kualitas Kurikulum Berbasis OBE dan Kebutuhan DUDI',                'bobot' => 20, 'satuan' => null,       'urutan' => 1],
                    ['kode' => 'I6.2', 'nama' => 'Kesesuaian Metode Pembelajaran dengan Capaian Pembelajaran Lulusan','bobot' => 20, 'satuan' => null,       'urutan' => 2],
                    ['kode' => 'I6.3', 'nama' => 'Integrasi Hasil Penelitian dan PkM dalam Pembelajaran',             'bobot' => 20, 'satuan' => null,       'urutan' => 3],
                    ['kode' => 'I6.4', 'nama' => 'Rata-rata IPK Lulusan',                                             'bobot' => 20, 'satuan' => 'nilai',    'urutan' => 4],
                    ['kode' => 'I6.5', 'nama' => 'Rata-rata Lama Studi Lulusan',                                      'bobot' => 20, 'satuan' => 'semester', 'urutan' => 5],
                ],
            ],
            'C7' => [
                'kategori'   => 'output',
                'indicators' => [
                    ['kode' => 'I7.1', 'nama' => 'Jumlah Penelitian Dosen per Tahun',                                 'bobot' => 20, 'satuan' => 'judul',    'urutan' => 1],
                    ['kode' => 'I7.2', 'nama' => 'Jumlah Publikasi Terindeks SINTA ≥ 3 atau Scopus per Tahun',        'bobot' => 20, 'satuan' => 'artikel',  'urutan' => 2],
                    ['kode' => 'I7.3', 'nama' => 'Jumlah Kegiatan Pengabdian kepada Masyarakat per Tahun',            'bobot' => 20, 'satuan' => 'kegiatan', 'urutan' => 3],
                    ['kode' => 'I7.4', 'nama' => 'Rekognisi/Penghargaan atas Karya Ilmiah Dosen',                     'bobot' => 20, 'satuan' => null,       'urutan' => 4],
                    ['kode' => 'I7.5', 'nama' => 'Tingkat Keterlibatan Mahasiswa dalam Penelitian dan PkM',           'bobot' => 20, 'satuan' => '%',        'urutan' => 5],
                ],
            ],
        ];

        $totalSeeded = 0;

        foreach ($indicatorsByCriteria as $criteriaKode => $config) {
            $criteria = InstrumentCriteria::where('akreditasi_instrument_id', $lamembaId)
                ->where('kode', $criteriaKode)
                ->first();

            if (! $criteria) {
                $this->command->warn("Kriteria {$criteriaKode} tidak ditemukan untuk LAMEMBa.");
                continue;
            }

            foreach ($config['indicators'] as $ind) {
                InstrumentIndicator::updateOrCreate(
                    [
                        'instrument_criteria_id' => $criteria->id,
                        'kode'                   => $ind['kode'],
                    ],
                    [
                        'nama'      => $ind['nama'],
                        'bobot'     => $ind['bobot'],
                        'skor_maks' => 4,
                        'tipe_data' => 'kuantitatif',
                        'satuan'    => $ind['satuan'] ?? null,
                        'formula'   => null,
                        'rubrik'    => null,
                        'kategori'  => $config['kategori'] === 'umum' ? 'proses' : $config['kategori'],
                        'urutan'    => $ind['urutan'],
                    ]
                );

                $totalSeeded++;
            }
        }

        $this->command->info("InstrumentIndicator LAMEMBa: {$totalSeeded} indicators di-seed.");
    }
}
