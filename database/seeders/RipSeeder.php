<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Rip;
use App\Models\RipFase;
use App\Models\UnitKerja;
use App\Models\User;

class RipSeeder extends Seeder
{
    public function run(): void
    {
        $uniId   = UnitKerja::where('tipe_unit', 'universitas')->value('id');
        $adminId = User::first()?->id ?? 1;

        // Hapus data lama jika ada
        Rip::where('tahun_awal', 2025)->where('tahun_akhir', 2049)->delete();

        $rip = Rip::create([
            'nama'             => 'RIP Universitas Islam Tazkia 2025–2049',
            'tahun_awal'       => 2025,
            'tahun_akhir'      => 2049,
            'is_aktif'         => true,
            'unit_kerja_id'    => $uniId,
            'created_by'       => $adminId,
            'deskripsi'        => 'Rencana Induk Pengembangan Universitas Islam Tazkia untuk periode 2025–2049, ditetapkan melalui SK Ketua Yayasan Tazkia Cendekia Nomor 41 Tahun 2025 tanggal 28 Maret 2025. Dokumen ini merupakan arah strategis pengembangan universitas selama 25 tahun ke depan, seiring transformasi kelembagaan dari Institut Agama Islam Tazkia menjadi Universitas Islam Tazkia.',
            'target_strategis' => implode("\n", [
                '1. Menjadi rujukan nasional dan internasional dalam pengembangan industri halal.',
                '2. Terbangunnya kampus digital terpadu (smart campus) berbasis teknologi informasi dan sistem pembelajaran global.',
                '3. Minimal 1.500 publikasi jurnal internasional bereputasi pada tahun 2049.',
                '4. Minimal 65% dosen bergelar doktor dan 15% bergelar profesor pada tahun 2049.',
                '5. 100 mitra kerja sama internasional aktif.',
                '6. Tata kelola universitas unggul yang memenuhi standar akreditasi internasional.',
                '7. QS World Ranking: Top 500 pada tahun 2049.',
                '8. Dana abadi universitas ≥ Rp 250 miliar.',
                '9. Alumni aktif di ≥ 50 negara.',
            ]),
        ]);

        $fases = [
            [
                'nomor_fase'     => 1,
                'nama'           => 'Fase I',
                'tema'           => 'Digital Transformation and Islamic Foundation',
                'deskripsi'      => 'Fase transisi dan konsolidasi setelah perubahan bentuk kelembagaan dari institut menjadi universitas. Fokus utama diarahkan pada penguatan sistem tata kelola, budaya mutu, serta pengembangan infrastruktur dan sistem digital.',
                'tahun_awal'     => 2025,
                'tahun_akhir'    => 2029,
                'arah_strategis' => [
                    'Menyusun sistem penjaminan mutu internal universitas yang terintegrasi (SPMI & SPME)',
                    'Memperkuat struktur organisasi dan mekanisme tata kelola berbasis akuntabilitas',
                    'Membangun smart campus ecosystem dan digital academic platform',
                    'Mengembangkan kapasitas dosen melalui studi lanjut dan pelatihan akademik',
                    'Menginisiasi pusat riset unggulan bidang ekonomi dan industri halal',
                ],
                'indikator'      => [
                    'Akreditasi institusi: Terakreditasi Unggul, 70% Prodi Terakreditasi Unggul',
                    'Sistem digital kampus terimplementasi penuh',
                    '45% dosen bergelar doktor',
                    'Jumlah mahasiswa aktif ± 2.500',
                    'Publikasi nasional meningkat 100% dibandingkan tahun 2024',
                ],
            ],
            [
                'nomor_fase'     => 2,
                'nama'           => 'Fase II',
                'tema'           => 'Research Excellence and Halal Innovation',
                'deskripsi'      => 'Fase penguatan fungsi universitas sebagai pusat riset dan inovasi yang relevan dengan kebutuhan masyarakat dan industri halal global.',
                'tahun_awal'     => 2030,
                'tahun_akhir'    => 2034,
                'arah_strategis' => [
                    'Membangun Center for Halal Studies dan Islamic Digital Economy Lab',
                    'Meningkatkan publikasi ilmiah internasional dan paten berbasis riset terapan',
                    'Memperluas kemitraan dengan lembaga riset, industri, dan pemerintah',
                    'Mendorong start-up mahasiswa dan dosen di bidang halal innovation',
                    'Meningkatkan kapasitas laboratorium dan fasilitas penelitian terintegrasi',
                ],
                'indikator'      => [
                    'Minimal 5 pusat riset unggulan berdiri',
                    'Publikasi internasional (Scopus) ≥ 50',
                    '50% dosen bergelar doktor',
                    'Mahasiswa aktif ± 4.000',
                    'Kerja sama riset aktif ≥ 50 lembaga',
                ],
            ],
            [
                'nomor_fase'     => 3,
                'nama'           => 'Fase III',
                'tema'           => 'Global Collaboration and Academic Recognition',
                'deskripsi'      => 'Fase internasionalisasi untuk memperoleh pengakuan internasional dan memperkuat kolaborasi akademik lintas negara.',
                'tahun_awal'     => 2035,
                'tahun_akhir'    => 2039,
                'arah_strategis' => [
                    'Meningkatkan jumlah program studi berakreditasi internasional',
                    'Mengembangkan program joint degree dan student exchange',
                    'Menjadi anggota aktif dalam asosiasi universitas Islam dunia',
                    'Membangun reputasi publikasi dan riset global',
                    'Meningkatkan proporsi mahasiswa dan dosen asing',
                ],
                'indikator'      => [
                    'Minimal 3 prodi terakreditasi internasional',
                    '50 mahasiswa internasional',
                    'Publikasi Scopus ≥ 150',
                    '60% dosen bergelar doktor',
                    'Masuk Top 200 Islamic University Ranking',
                ],
            ],
            [
                'nomor_fase'     => 4,
                'nama'           => 'Fase IV',
                'tema'           => 'Leadership in Knowledge, Ethics, and Governance',
                'deskripsi'      => 'Fase pengakuan Universitas Islam Tazkia sebagai leading university dalam pengembangan ilmu pengetahuan, etika, dan tata kelola berbasis nilai Islam.',
                'tahun_awal'     => 2040,
                'tahun_akhir'    => 2044,
                'arah_strategis' => [
                    'Mengembangkan model tata kelola universitas berbasis nilai Islam (Islamic University Governance Model)',
                    'Memperluas jejaring riset internasional dan proyek multilateral',
                    'Menghasilkan karya akademik dan kebijakan publik yang berdampak global',
                    'Meningkatkan peran universitas sebagai pusat pemikiran dan dialog peradaban',
                ],
                'indikator'      => [
                    'Akreditasi institusi unggul (internasional)',
                    '10% dosen bergelar profesor',
                    '7 pusat studi internasional',
                    'Dana riset eksternal meningkat 3x lipat dari fase sebelumnya',
                ],
            ],
            [
                'nomor_fase'     => 5,
                'nama'           => 'Fase V',
                'tema'           => 'Impact University for Global Sustainability',
                'deskripsi'      => 'Puncak roadmap pengembangan Universitas Islam Tazkia, dengan fokus pada keberlanjutan, dampak sosial, dan kontribusi terhadap peradaban global.',
                'tahun_awal'     => 2045,
                'tahun_akhir'    => 2049,
                'arah_strategis' => [
                    'Menjadi universitas rujukan global dalam pengembangan industri halal dan etika bisnis Islam',
                    'Membangun Tazkia Endowment Fund sebagai basis kemandirian keuangan',
                    'Mengembangkan Global Islamic Research Network',
                    'Memperkuat kontribusi terhadap tujuan pembangunan berkelanjutan (SDGs)',
                    'Menghasilkan lulusan berdaya saing global dan berintegritas spiritual',
                ],
                'indikator'      => [
                    'QS World Ranking: Top 500',
                    '15% dosen bergelar profesor',
                    'Dana abadi universitas ≥ Rp 250 miliar',
                    'Publikasi internasional ≥ 1.500',
                    'Alumni aktif di ≥ 50 negara',
                ],
            ],
        ];

        foreach ($fases as $data) {
            RipFase::create(array_merge($data, ['rip_id' => $rip->id]));
        }
    }
}
