<?php

namespace Database\Seeders;

use App\Models\StandarIndikator;
use App\Models\StandarMutu;
use Illuminate\Database\Seeder;

/**
 * Mengisi DETAIL standar: indikator pencapaian (StandarIndikator) + melengkapi
 * pernyataan_standar yang masih kosong. Idempotent (updateOrCreate per kode indikator;
 * pernyataan hanya diisi bila kosong). Indikator = penggerak MONEV & checklist AMI.
 *
 * Format indikator: [nama, satuan, jenis_target(min|max), target, frekuensi(semester|tahunan)]
 */
class StandarDetailSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->data() as $kode => $def) {
            $s = StandarMutu::where('kode', $kode)->first();
            if (! $s) {
                continue;
            }

            if (! empty($def['pernyataan']) && empty($s->pernyataan_standar)) {
                $s->update(['pernyataan_standar' => $def['pernyataan']]);
            }

            foreach (($def['indikator'] ?? []) as $i => $row) {
                [$nama, $satuan, $jenis, $target, $frekuensi] = $row;
                StandarIndikator::updateOrCreate(
                    ['standar_mutu_id' => $s->id, 'kode' => sprintf('%s-IK%02d', $s->kode, $i + 1)],
                    [
                        'nama'         => $nama,
                        'satuan'       => $satuan,
                        'jenis_target' => $jenis,
                        'target'       => $target,
                        'frekuensi'    => $frekuensi,
                        'urutan'       => $i + 1,
                    ]
                );
            }
        }

        $this->command?->info('Detail standar terisi. Total indikator: ' . StandarIndikator::count());
    }

    private function data(): array
    {
        $T = 'tahunan';
        $S = 'semester';

        return [
            // ── Pendidikan (SN-Dikti) ──
            'SND-DIK-L1' => ['indikator' => [
                ['Rata-rata IPK lulusan', 'skala 4', 'min', 3.25, $T],
                ['Persentase lulus tepat waktu', '%', 'min', 80, $T],
                ['Rata-rata masa studi', 'tahun', 'max', 4.5, $T],
                ['Masa tunggu kerja pertama lulusan', 'bulan', 'max', 6, $T],
                ['Kesesuaian bidang kerja lulusan', '%', 'min', 80, $T],
                ['Tingkat kepuasan pengguna lulusan', 'skala 4', 'min', 3.25, $T],
                ['Skor kemampuan bahasa Inggris (EPT) lulusan', 'skor', 'min', 450, $T],
            ]],
            'SND-DIK-P1' => ['indikator' => [
                ['Mata kuliah memiliki RPS sesuai standar', '%', 'min', 100, $S],
                ['Tingkat kehadiran dosen mengajar', '%', 'min', 95, $S],
                ['Rata-rata kehadiran mahasiswa', '%', 'min', 80, $S],
                ['MK menerapkan pembelajaran berpusat mahasiswa (SCL)', '%', 'min', 80, $T],
            ]],
            'SND-DIK-P2' => ['indikator' => [
                ['MK memiliki rubrik/instrumen penilaian', '%', 'min', 100, $S],
                ['Nilai akhir diumumkan tepat waktu', '%', 'min', 95, $S],
                ['Kesesuaian penilaian dengan CPL', '%', 'min', 90, $T],
            ]],
            'SND-DIK-P3' => ['indikator' => [
                ['Prodi dengan dokumen mutu lengkap', '%', 'min', 100, $T],
                ['Pelaksanaan AMI per tahun', 'kali', 'min', 1, $T],
                ['Tindak lanjut hasil RTM', '%', 'min', 90, $T],
            ]],
            'SND-DIK-M1' => ['indikator' => [
                ['Kurikulum mengacu KKNI/OBE', '%', 'min', 100, $T],
                ['Peninjauan kurikulum (siklus maksimal)', 'tahun', 'max', 4, $T],
                ['CPL termuat lengkap dalam kurikulum', '%', 'min', 100, $T],
            ]],
            'SND-DIK-M2' => ['indikator' => [
                ['Rasio mahasiswa per dosen tetap', 'mhs/dosen', 'max', 30, $T],
                ['Dosen berkualifikasi doktor (S3)', '%', 'min', 30, $T],
                ['Dosen jabatan Lektor ke atas', '%', 'min', 50, $T],
                ['Dosen bersertifikat pendidik (Serdos)', '%', 'min', 50, $T],
                ['Dosen tetap terhadap total dosen', '%', 'min', 90, $T],
            ]],
            'SND-DIK-M3' => ['indikator' => [
                ['Luas ruang kuliah per mahasiswa', 'm²', 'min', 1.5, $T],
                ['Judul pustaka relevan per prodi', 'judul', 'min', 400, $T],
                ['Ketersediaan sarana pembelajaran', '%', 'min', 90, $T],
                ['Bandwidth internet per mahasiswa', 'Kbps', 'min', 10, $T],
            ]],
            'SND-DIK-M4' => ['indikator' => [
                ['Biaya operasional pendidikan per mahasiswa', 'juta/thn', 'min', 20, $T],
                ['Realisasi anggaran terhadap rencana', '%', 'min', 90, $T],
                ['Dana penelitian per dosen', 'juta/thn', 'min', 5, $T],
                ['Dana PkM per dosen', 'juta/thn', 'min', 2.5, $T],
            ]],

            // ── Pendidikan (Tambahan Tazkia) ──
            'TAZ-PDK.SM.01' => [
                'pernyataan' => 'Lulusan Tazkia memiliki kompetensi sikap, pengetahuan, dan keterampilan sesuai capaian pembelajaran lulusan serta nilai keislaman, dan terserap di dunia kerja atau melanjutkan studi.',
                'indikator' => [
                    ['Lulusan memiliki sertifikat kompetensi/profesi', '%', 'min', 50, $T],
                    ['Prestasi mahasiswa tingkat nasional', 'prestasi', 'min', 10, $T],
                    ['Prestasi mahasiswa tingkat internasional', 'prestasi', 'min', 2, $T],
                ],
            ],
            'TAZ-PDK.SM.02' => [
                'pernyataan' => 'Proses pendidikan diselenggarakan secara interaktif, holistik, dan terintegrasi nilai keislaman, sesuai RPS dan kalender akademik yang ditetapkan.',
                'indikator' => [
                    ['Perkuliahan terlaksana sesuai kalender akademik', '%', 'min', 100, $S],
                    ['Pertemuan tatap muka per MK per semester', 'pertemuan', 'min', 16, $S],
                    ['Integrasi nilai keislaman dalam pembelajaran', '%', 'min', 80, $T],
                ],
            ],
            'TAZ-PDK.SM.03' => [
                'pernyataan' => 'Masukan pendidikan (calon mahasiswa, kurikulum, dosen, dan sarana) memenuhi kualifikasi yang ditetapkan untuk menjamin mutu proses dan luaran pendidikan.',
                'indikator' => [
                    ['Rasio keketatan (pendaftar : diterima)', 'rasio', 'min', 2, $T],
                    ['Registrasi mahasiswa baru dari yang diterima', '%', 'min', 85, $T],
                    ['Mahasiswa baru lulus matrikulasi', '%', 'min', 90, $T],
                ],
            ],
            'TAZ-PDK.SM.04' => [
                'pernyataan' => 'Data akademik dan institusi dilaporkan ke PDDikti secara lengkap, valid, dan tepat waktu setiap semester sesuai ketentuan yang berlaku.',
                'indikator' => [
                    ['Pelaporan PDDikti tepat waktu', '%', 'min', 100, $S],
                    ['Kesesuaian/validitas data PDDikti', '%', 'min', 98, $S],
                ],
            ],

            // ── Penelitian ──
            'TAZ-PNL.SM.01' => ['indikator' => [
                ['Publikasi jurnal terakreditasi per dosen', 'artikel/thn', 'min', 1, $T],
                ['Publikasi internasional bereputasi (institusi)', 'artikel', 'min', 5, $T],
                ['Perolehan HKI per tahun', 'HKI', 'min', 3, $T],
            ]],
            'TAZ-PNL.SM.02' => ['indikator' => [
                ['Penelitian sesuai roadmap/peta jalan', '%', 'min', 80, $T],
                ['Dosen melaksanakan penelitian per tahun', '%', 'min', 80, $T],
            ]],
            'TAZ-PNL.SM.03' => ['indikator' => [
                ['Dana penelitian per dosen', 'juta/thn', 'min', 5, $T],
                ['Proposal penelitian lolos seleksi', '%', 'min', 60, $T],
            ]],

            // ── PkM ──
            'TAZ-PKM.SM.01' => ['indikator' => [
                ['Kegiatan PkM per dosen per tahun', 'kegiatan', 'min', 1, $T],
                ['Publikasi/luaran PkM (institusi)', 'luaran', 'min', 5, $T],
            ]],
            'TAZ-PKM.SM.02' => ['indikator' => [
                ['PkM sesuai roadmap/peta jalan', '%', 'min', 80, $T],
                ['Dosen melaksanakan PkM per tahun', '%', 'min', 80, $T],
            ]],
            'TAZ-PKM.SM.03' => ['indikator' => [
                ['Dana PkM per dosen', 'juta/thn', 'min', 2.5, $T],
                ['Kemitraan PkM aktif', 'mitra', 'min', 3, $T],
            ]],

            // ── Tata Pamong & Tata Kelola ──
            'TAZ-TPK.SM.01' => [
                'pernyataan' => 'Perguruan tinggi memiliki tata pamong yang kredibel, transparan, akuntabel, bertanggung jawab, dan adil sesuai prinsip Good University Governance bernafaskan nilai keislaman.',
                'indikator' => [
                    ['Ketersediaan struktur organisasi & tupoksi', '%', 'min', 100, $T],
                    ['Jabatan struktural terisi sesuai kualifikasi', '%', 'min', 90, $T],
                    ['Keterlaksanaan rapat koordinasi terjadwal', '%', 'min', 90, $T],
                ],
            ],
            'TAZ-TPK.SM.02' => [
                'pernyataan' => 'Perguruan tinggi menyelenggarakan tata kelola yang efektif melalui sistem perencanaan, pelaksanaan, dan pengendalian yang terdokumentasi serta audit yang akuntabel.',
                'indikator' => [
                    ['Ketersediaan SOP proses utama', '%', 'min', 90, $T],
                    ['Opini audit keuangan minimal Wajar Tanpa Pengecualian', 'level', 'min', 1, $T],
                    ['Tindak lanjut temuan audit', '%', 'min', 90, $T],
                ],
            ],
            'TAZ-VMT.SM.01' => [
                'pernyataan' => 'Perguruan tinggi memiliki visi, misi, dan tujuan yang jelas, realistis, terukur, dipahami seluruh sivitas, dan menjadi acuan penyusunan rencana strategis.',
                'indikator' => [
                    ['Sivitas akademika memahami visi-misi', '%', 'min', 80, $T],
                    ['Ketercapaian sasaran strategis (Renstra)', '%', 'min', 80, $T],
                ],
            ],
            'TAZ-SPM.SM.01' => [
                'pernyataan' => 'Perguruan tinggi menjalankan Sistem Penjaminan Mutu Internal dengan siklus PPEPP secara konsisten pada seluruh unit untuk peningkatan mutu berkelanjutan.',
                'indikator' => [
                    ['Unit menjalankan siklus PPEPP lengkap', '%', 'min', 100, $T],
                    ['Unit teraudit AMI per siklus', '%', 'min', 100, $T],
                    ['Temuan AMI ditindaklanjuti', '%', 'min', 90, $T],
                ],
            ],

            // ── Humas, Kerjasama, Pemasaran, PMB ──
            'TAZ-HUM.SM.01' => [
                'pernyataan' => 'Perguruan tinggi menjalin dan mengelola kerjasama yang produktif dan saling menguntungkan dengan mitra dalam dan luar negeri untuk mendukung tridarma.',
                'indikator' => [
                    ['Dokumen kerjasama (MoU/MoA) aktif', 'dokumen', 'min', 10, $T],
                    ['Kerjasama yang ditindaklanjuti (implementatif)', '%', 'min', 70, $T],
                    ['Kerjasama tingkat internasional', 'dokumen', 'min', 3, $T],
                ],
            ],
            'TAZ-HUM.SM.02' => [
                'pernyataan' => 'Perguruan tinggi melaksanakan pemasaran dan promosi institusi secara terencana, beretika, dan efektif untuk meningkatkan animo serta citra positif lembaga.',
                'indikator' => [
                    ['Pertumbuhan jumlah pendaftar', '%', 'min', 10, $T],
                    ['Jangkauan promosi (sekolah/daerah sasaran)', 'sekolah', 'min', 50, $T],
                ],
            ],
            'TAZ-HUM.SM.03' => [
                'pernyataan' => 'Perguruan tinggi menyelenggarakan penerimaan mahasiswa baru secara objektif, transparan, dan akuntabel sesuai daya tampung serta kualifikasi yang ditetapkan.',
                'indikator' => [
                    ['Rasio keketatan seleksi (pendaftar : diterima)', 'rasio', 'min', 2, $T],
                    ['Pemenuhan kuota daya tampung', '%', 'min', 90, $T],
                    ['Registrasi dari calon yang diterima', '%', 'min', 85, $T],
                ],
            ],
        ];
    }
}
