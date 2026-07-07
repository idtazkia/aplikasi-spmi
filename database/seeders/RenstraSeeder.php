<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Rip;
use App\Models\Renstra;
use App\Models\SasaranStrategis;
use App\Models\Iku;
use App\Models\RoadmapInisiatif;
use App\Models\UnitKerja;
use App\Models\User;

class RenstraSeeder extends Seeder
{
    public function run(): void
    {
        $uniId   = UnitKerja::where('tipe_unit', 'universitas')->value('id');
        $adminId = User::first()?->id ?? 1;
        $rip     = Rip::where('is_aktif', true)->first();

        if (! $rip) {
            $this->command->warn('Tidak ada RIP aktif. Jalankan RipSeeder terlebih dahulu.');
            return;
        }

        // ── Renstra 2025–2029 ──────────────────────────────────────────
        $renstra = Renstra::updateOrCreate(
            ['rip_id' => $rip->id, 'tahun_awal' => 2025, 'tahun_akhir' => 2029],
            [
                'unit_kerja_id' => $uniId,
                'nama'          => 'Renstra Universitas Islam Tazkia 2025–2029',
                'deskripsi'     => 'Rencana Strategis Universitas Islam Tazkia periode 2025–2029 sebagai turunan Fase I RIP 2025–2049, berfokus pada transformasi digital, penguatan SPMI, dan peningkatan kapasitas akademik menuju akreditasi Unggul.',
                'status'        => 'aktif',
                'created_by'    => $adminId,
            ]
        );

        // ── Sasaran Strategis & IKU ────────────────────────────────────
        $sasaranData = [
            [
                'judul'    => 'Penguatan Sistem Penjaminan Mutu Internal (SPMI) Berbasis Digital',
                'deskripsi' => 'Membangun dan mengoperasionalkan SPMI berbasis platform digital yang mencakup siklus PPEPP secara menyeluruh, sehingga universitas dapat meraih akreditasi institusi dengan predikat Unggul dari BAN-PT pada 2029.',
                'urutan'   => 1,
                'ikus'     => [
                    [
                        'nama'      => 'Skor Akreditasi Institusi BAN-PT',
                        'formula'   => 'Nilai akhir matriks penilaian BAN-PT pada siklus akreditasi',
                        'satuan'    => 'skor',
                        'target'    => 361,
                        'baseline'  => 300,
                        'frekuensi' => 'tahunan',
                        'urutan'    => 1,
                    ],
                    [
                        'nama'      => 'Persentase Prodi dengan Akreditasi Minimal Baik Sekali',
                        'formula'   => '(Jumlah prodi terakreditasi B/Unggul / Total prodi) × 100',
                        'satuan'    => '%',
                        'target'    => 100,
                        'baseline'  => 60,
                        'frekuensi' => 'tahunan',
                        'urutan'    => 2,
                    ],
                ],
                'roadmaps' => [
                    [
                        'nama'           => 'Audit Mutu Internal (AMI) Siklus Pertama Berbasis Digital',
                        'deskripsi'      => 'Pelaksanaan AMI menggunakan platform SPMI digital untuk seluruh unit kerja dan program studi.',
                        'tanggal_mulai'  => '2025-07-01',
                        'tanggal_selesai' => '2025-12-31',
                        'status'         => 'berjalan',
                        'urutan'         => 1,
                    ],
                    [
                        'nama'           => 'Pendampingan Akreditasi BAN-PT Seluruh Prodi',
                        'deskripsi'      => 'Pendampingan penyusunan borang akreditasi program studi oleh GKM dengan target predikat Baik Sekali.',
                        'tanggal_mulai'  => '2026-01-01',
                        'tanggal_selesai' => '2027-12-31',
                        'status'         => 'belum_dimulai',
                        'urutan'         => 2,
                    ],
                    [
                        'nama'           => 'Pengajuan Akreditasi Institusi Unggul',
                        'deskripsi'      => 'Penyusunan dokumen LED dan LKPT untuk akreditasi institusi dengan target predikat Unggul BAN-PT.',
                        'tanggal_mulai'  => '2028-01-01',
                        'tanggal_selesai' => '2029-12-31',
                        'status'         => 'belum_dimulai',
                        'urutan'         => 3,
                    ],
                ],
            ],
            [
                'judul'    => 'Peningkatan Tata Kelola Kelembagaan yang Akuntabel dan Transparan',
                'deskripsi' => 'Mengembangkan sistem tata kelola universitas yang akuntabel, transparan, dan berorientasi mutu melalui transformasi digital administrasi, penguatan regulasi internal, dan integrasi seluruh sistem informasi akademik-administrasi dalam satu platform.',
                'urutan'   => 2,
                'ikus'     => [
                    [
                        'nama'      => 'Persentase Sistem Informasi Administrasi & Akademik Terintegrasi',
                        'formula'   => '(Jumlah modul sistem terintegrasi / Total modul yang direncanakan) × 100',
                        'satuan'    => '%',
                        'target'    => 100,
                        'baseline'  => 40,
                        'frekuensi' => 'tahunan',
                        'urutan'    => 1,
                    ],
                    [
                        'nama'      => 'Indeks Kepuasan Tata Kelola (survei stakeholder internal)',
                        'formula'   => 'Rata-rata skor survei kepuasan terhadap layanan administrasi dan tata kelola',
                        'satuan'    => 'skor (1–5)',
                        'target'    => 4.2,
                        'baseline'  => 3.5,
                        'frekuensi' => 'tahunan',
                        'urutan'    => 2,
                    ],
                ],
                'roadmaps' => [
                    [
                        'nama'           => 'Implementasi Sistem Informasi Terpadu (SIT) Universitas',
                        'deskripsi'      => 'Pengembangan dan implementasi platform digital terpadu yang mengintegrasikan modul akademik, keuangan, kepegawaian, dan perencanaan.',
                        'tanggal_mulai'  => '2025-01-01',
                        'tanggal_selesai' => '2026-12-31',
                        'status'         => 'berjalan',
                        'urutan'         => 1,
                    ],
                    [
                        'nama'           => 'Revisi dan Harmonisasi Regulasi Internal Universitas',
                        'deskripsi'      => 'Review dan pembaruan seluruh SK, peraturan, dan SOP universitas agar selaras dengan RIP 2025–2049 dan standar BAN-PT terbaru.',
                        'tanggal_mulai'  => '2025-03-01',
                        'tanggal_selesai' => '2025-12-31',
                        'status'         => 'berjalan',
                        'urutan'         => 2,
                    ],
                ],
            ],
            [
                'judul'    => 'Pengembangan Smart Campus dan Ekosistem E-Learning',
                'deskripsi' => 'Membangun infrastruktur kampus cerdas (smart campus) yang mendukung proses belajar-mengajar berbasis teknologi, termasuk pengembangan platform e-learning, digitalisasi kurikulum, dan peningkatan literasi digital seluruh sivitas akademika.',
                'urutan'   => 3,
                'ikus'     => [
                    [
                        'nama'      => 'Persentase Mata Kuliah dengan Konten E-Learning Terstruktur',
                        'formula'   => '(Jumlah MK dengan modul e-learning lengkap / Total MK aktif) × 100',
                        'satuan'    => '%',
                        'target'    => 80,
                        'baseline'  => 20,
                        'frekuensi' => 'tahunan',
                        'urutan'    => 1,
                    ],
                    [
                        'nama'      => 'Indeks Literasi Digital Mahasiswa',
                        'formula'   => 'Rata-rata skor tes literasi digital yang diikuti seluruh mahasiswa aktif',
                        'satuan'    => 'skor (0–100)',
                        'target'    => 75,
                        'baseline'  => 50,
                        'frekuensi' => 'tahunan',
                        'urutan'    => 2,
                    ],
                ],
                'roadmaps' => [
                    [
                        'nama'           => 'Pembangunan Infrastruktur Jaringan & IoT Smart Campus',
                        'deskripsi'      => 'Pemasangan jaringan fiber optik, WiFi 6, dan perangkat IoT di seluruh gedung kampus untuk mendukung smart campus.',
                        'tanggal_mulai'  => '2025-06-01',
                        'tanggal_selesai' => '2026-06-30',
                        'status'         => 'belum_dimulai',
                        'urutan'         => 1,
                    ],
                    [
                        'nama'           => 'Pengembangan LMS dan Digitalisasi Konten Pembelajaran',
                        'deskripsi'      => 'Implementasi Learning Management System (LMS) dan pelatihan dosen untuk menghasilkan modul e-learning terstruktur.',
                        'tanggal_mulai'  => '2025-08-01',
                        'tanggal_selesai' => '2027-07-31',
                        'status'         => 'belum_dimulai',
                        'urutan'         => 2,
                    ],
                ],
            ],
            [
                'judul'    => 'Peningkatan Kualifikasi Akademik dan Kompetensi SDM',
                'deskripsi' => 'Meningkatkan kualifikasi akademik dosen minimal ke jenjang Doktor (S3) dan mengembangkan kompetensi pedagogis, manajerial, serta teknologi bagi dosen dan tenaga kependidikan, sehingga 45% dosen bergelar S3 pada 2029.',
                'urutan'   => 4,
                'ikus'     => [
                    [
                        'nama'      => 'Persentase Dosen Bergelar Doktor (S3)',
                        'formula'   => '(Jumlah dosen bergelar S3 / Total dosen tetap) × 100',
                        'satuan'    => '%',
                        'target'    => 45,
                        'baseline'  => 25,
                        'frekuensi' => 'tahunan',
                        'urutan'    => 1,
                    ],
                    [
                        'nama'      => 'Jumlah Mahasiswa Aktif',
                        'formula'   => 'Jumlah mahasiswa yang terdaftar aktif pada semester berjalan',
                        'satuan'    => 'orang',
                        'target'    => 2500,
                        'baseline'  => 1800,
                        'frekuensi' => 'tahunan',
                        'urutan'    => 2,
                    ],
                ],
                'roadmaps' => [
                    [
                        'nama'           => 'Program Beasiswa Studi Lanjut S3 bagi Dosen',
                        'deskripsi'      => 'Pengusulan dan penyaluran beasiswa studi lanjut S3 (LPDP, Dikti, Yayasan) bagi dosen yang memenuhi kualifikasi.',
                        'tanggal_mulai'  => '2025-01-01',
                        'tanggal_selesai' => '2029-12-31',
                        'status'         => 'berjalan',
                        'urutan'         => 1,
                    ],
                    [
                        'nama'           => 'Pelatihan Pedagogi & Teknologi Pembelajaran bagi Dosen',
                        'deskripsi'      => 'Program pelatihan berkala bidang pedagogi, teknologi pembelajaran digital, dan pengembangan kurikulum berbasis OBE.',
                        'tanggal_mulai'  => '2025-02-01',
                        'tanggal_selesai' => '2029-12-31',
                        'status'         => 'berjalan',
                        'urutan'         => 2,
                    ],
                    [
                        'nama'           => 'Rekrutmen Dosen Baru Bergelar S3 di Bidang Strategis',
                        'deskripsi'      => 'Perekrutan dosen baru dengan kualifikasi minimal S3, terutama di bidang ekonomi syariah, teknologi pangan halal, dan kewirausahaan digital.',
                        'tanggal_mulai'  => '2025-07-01',
                        'tanggal_selesai' => '2028-06-30',
                        'status'         => 'belum_dimulai',
                        'urutan'         => 3,
                    ],
                ],
            ],
            [
                'judul'    => 'Pendirian Pusat Riset Halal dan Digital Entrepreneurship',
                'deskripsi' => 'Mendirikan dan mengoperasionalkan Pusat Riset Halal serta Pusat Digital Entrepreneurship sebagai motor inovasi universitas, dengan target peningkatan publikasi ilmiah nasional dan internasional sebesar 100% dari baseline.',
                'urutan'   => 5,
                'ikus'     => [
                    [
                        'nama'      => 'Jumlah Publikasi Ilmiah Nasional/Internasional per Tahun',
                        'formula'   => 'Jumlah artikel yang terindeks SINTA ≥ 3 atau Scopus per tahun akademik',
                        'satuan'    => 'artikel',
                        'target'    => 50,
                        'baseline'  => 25,
                        'frekuensi' => 'tahunan',
                        'urutan'    => 1,
                    ],
                    [
                        'nama'      => 'Jumlah Kerjasama Riset dengan Industri/Lembaga Eksternal',
                        'formula'   => 'Jumlah MoU/PKS aktif dengan lembaga industri, pemerintah, atau perguruan tinggi mitra untuk riset bersama',
                        'satuan'    => 'kerjasama',
                        'target'    => 15,
                        'baseline'  => 5,
                        'frekuensi' => 'tahunan',
                        'urutan'    => 2,
                    ],
                ],
                'roadmaps' => [
                    [
                        'nama'           => 'Pembentukan dan Operasionalisasi Pusat Riset Halal',
                        'deskripsi'      => 'Pendirian Pusat Riset Halal dengan fokus kajian industri halal, produk halal, dan sertifikasi halal.',
                        'tanggal_mulai'  => '2025-07-01',
                        'tanggal_selesai' => '2026-12-31',
                        'status'         => 'belum_dimulai',
                        'urutan'         => 1,
                    ],
                    [
                        'nama'           => 'Pembentukan Pusat Digital Entrepreneurship & Inkubator Bisnis',
                        'deskripsi'      => 'Pengembangan inkubator bisnis digital berbasis nilai Islam untuk mendorong startup mahasiswa dan alumni.',
                        'tanggal_mulai'  => '2026-01-01',
                        'tanggal_selesai' => '2027-06-30',
                        'status'         => 'belum_dimulai',
                        'urutan'         => 2,
                    ],
                    [
                        'nama'           => 'Program Hibah Penelitian Internal & Publikasi Terindeks',
                        'deskripsi'      => 'Pemberian hibah penelitian internal bagi dosen dengan kewajiban output publikasi terindeks SINTA 2 ke atas.',
                        'tanggal_mulai'  => '2025-03-01',
                        'tanggal_selesai' => '2029-12-31',
                        'status'         => 'berjalan',
                        'urutan'         => 3,
                    ],
                ],
            ],
        ];

        foreach ($sasaranData as $ssData) {
            $ss = SasaranStrategis::updateOrCreate(
                ['renstra_id' => $renstra->id, 'urutan' => $ssData['urutan']],
                [
                    'judul'      => $ssData['judul'],
                    'deskripsi'  => $ssData['deskripsi'],
                    'created_by' => $adminId,
                ]
            );

            foreach ($ssData['ikus'] as $ikuData) {
                Iku::updateOrCreate(
                    ['sasaran_strategis_id' => $ss->id, 'urutan' => $ikuData['urutan']],
                    array_merge($ikuData, ['created_by' => $adminId])
                );
            }

            foreach ($ssData['roadmaps'] as $rmData) {
                RoadmapInisiatif::updateOrCreate(
                    ['sasaran_strategis_id' => $ss->id, 'urutan' => $rmData['urutan']],
                    array_merge($rmData, [
                        'sasaran_strategis_id' => $ss->id,
                        'created_by'           => $adminId,
                    ])
                );
            }
        }

        $this->command->info("Renstra Universitas Islam Tazkia 2025–2029 berhasil di-seed ({$renstra->id}).");
        $this->command->info("  → 5 Sasaran Strategis");
        $this->command->info("  → 10 IKU");
        $this->command->info("  → 13 Roadmap Inisiatif");
    }
}
