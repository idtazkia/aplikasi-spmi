<?php

namespace Database\Seeders;

use App\Models\AkreditasiInstrument;
use App\Models\InstrumentCriteria;
use App\Models\InstrumentIndicator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Restruktur BAN-PT IAPT (institusi) mengikuti Instrumen Akreditasi Perguruan Tinggi 4.1 —
 * Lampiran 3c PerBAN-PT No. 35 Tahun 2025 (PTS Akademik, untuk Status Terakreditasi dan Status
 * Terakreditasi Unggul). Restruktur ke-4, mengikuti pola [[akreditasi-banpt-iaps-resmi]] — struktur
 * PARALEL 1:1 dgn IAPS (4 kriteria sama, butir bernomor sama 1-39, boundary kriteria di butir yg
 * sama: Budaya Mutu@1, Relevansi@16, Akuntabilitas@24, Diferensiasi Misi@36), hanya beda wording
 * institusi (Perguruan Tinggi/PT) vs prodi (Program Studi/UPPS) dan sebagian ambang kuantitatif.
 *
 * Penilaian BINER (sama spt IAPS), grade_thresholds SENGAJA KOSONG (dokumen murni matriks butir,
 * tanpa bab metodologi/ambang persentase agregat Unggul). gate_no_zero=false (sama spt IAPS —
 * tak ada frasa "tidak ada nilai kurang dari 1" berulang; status dasar Terakreditasi diatur
 * dokumen lain di luar matriks Unggul ini).
 *
 * Syarat Perlu BEDA dari IAPS: [1,2,4,7,11,36,39] (7 butir, vs IAPS [1,2,4,12,15,39] 6 butir) —
 * diverifikasi eksplisit dari marka "(Syarat perlu status Terakreditasi Unggul)" di dokumen.
 *
 * Kriteria C1..C4 (Budaya Mutu/Relevansi/Akuntabilitas/Diferensiasi Misi) SUDAH cocok di app →
 * kode kriteria lama dipakai ulang (sama spt IAPS, bukan spt LAMSPAK yg bikin kode baru).
 *
 * Idempoten: butir resmi di-upsert per kode (IAPT-01..IAPT-39); indikator lama non-resmi DIARSIP.
 */
class BanptIaptResmiSeeder extends Seeder
{
    public function run(): void
    {
        $inst = AkreditasiInstrument::where('kode', 'banpt_iapt')->first();
        if (! $inst) { $this->command?->warn('Instrumen BAN-PT IAPT tidak ditemukan; lewati.'); return; }

        DB::transaction(function () use ($inst) {
            $inst->update([
                'metode_penilaian' => 'lam_biner',
                'gate_no_zero'     => false,
                'skor_maksimal'    => 39,
                'grade_thresholds' => [], // SENGAJA kosong — ambang Unggul tak tersedia di dokumen sumber
                'deskripsi' => 'Instrumen Akreditasi Perguruan Tinggi 4.1 (Lampiran 3c PerBAN-PT No. 35/2025, PTS Akademik) — 4 kriteria, 39 butir dinilai biner (melampaui SN-Dikti/tidak). 7 butir bertanda "Syarat Perlu Status Terakreditasi Unggul". Ambang persentase status Unggul belum tersedia di dokumen matriks sumber.',
            ]);

            $kriteriaNama = self::kriteria();
            $kritModel = [];
            foreach ($kriteriaNama as $i => $nama) {
                $kode = 'C' . ($i + 1);
                $c = InstrumentCriteria::firstOrNew(['akreditasi_instrument_id' => $inst->id, 'kode' => $kode]);
                $c->nama   = $nama;
                $c->urutan = $i + 1;
                if ($c->bobot === null) $c->bobot = 0;
                $c->save();
                $kritModel[$i + 1] = $c;
            }

            // GOTCHA: kode LAMA instrumen ini juga berawalan "IAPT-" (mis. "IAPT-1.1", format lawas
            // dgn titik), bentrok dgn kode BARU "IAPT-01".."IAPT-39" (2-digit, tanpa titik) bila
            // hanya difilter prefix. Bangun daftar kode resmi eksplisit, arsipkan SISANYA.
            $kodeResmi = collect(self::struktur())->map(fn ($r) => sprintf('IAPT-%02d', $r[4]));
            InstrumentIndicator::whereIn('instrument_criteria_id', collect($kritModel)->pluck('id'))
                ->whereNotIn('kode', $kodeResmi)
                ->update(['is_arsip' => true]);

            $n = 0;
            foreach (self::struktur() as $row) {
                [$krit, $poin, $syaratPerlu, $kategori, $urut] = $row;
                $kode = sprintf('IAPT-%02d', $urut);
                $c = $kritModel[$krit];
                InstrumentIndicator::updateOrCreate(
                    ['instrument_criteria_id' => $c->id, 'kode' => $kode],
                    [
                        'nama'          => $poin,
                        'dimensi'       => null,
                        'kategori'      => $kategori,
                        'syarat_perlu'  => $syaratPerlu,
                        'is_arsip'      => false,
                        'metode_skor'   => 'kualitatif',
                        'tipe_data'     => 'biner',
                        'skor_maks'     => 1,
                        'bobot'         => 0,
                        'satuan'        => null,
                        'formula'       => null,
                        'lkps_ambang'   => null,
                        'rubrik'        => null,
                        'rubrik_deskriptor' => [
                            '0' => 'Belum memenuhi butir ini.',
                            '1' => 'Memenuhi/melampaui butir ini.',
                        ],
                        'urutan'        => $urut,
                    ]
                );
                $n++;
            }
            $this->command?->info("BAN-PT IAPT resmi: {$n} butir di-upsert; indikator lama diarsip.");
        });
    }

    private static function kriteria(): array
    {
        return ['Budaya Mutu', 'Relevansi', 'Akuntabilitas', 'Diferensiasi Misi'];
    }

    /** Baris: [kriteria(1-4), teks butir, syarat_perlu, kategori(input|proses|output), urutan]. */
    private static function struktur(): array
    {
        return [
            [1, 'Efektivitas Sistem Penjaminan Mutu Internal (SPMI) Perguruan Tinggi, mencakup Standar Pendidikan Tinggi, tata kelola implementasi, sistem evaluasi pemenuhan standar, dan sistem peningkatan mutu berkelanjutan.', true, 'input', 1],
            [1, 'Pelaksanaan siklus PPEPP (Penetapan, Pelaksanaan, Evaluasi, Pengendalian, Peningkatan) standar pendidikan tinggi bidang akademik & non-akademik secara konsisten dan berkelanjutan.', true, 'proses', 2],
            [1, 'Laporan implementasi SPMI dan kinerja perguruan tinggi secara berkala & sistematis melalui PD Dikti, mencakup keberfungsian sistem pengelolaan data-informasi.', false, 'output', 3],
            [1, 'Pengakuan eksternal atas capaian target mutu pendidikan berupa akreditasi program studi dari LAM/BAN-PT: persentase prodi Terakreditasi Unggul/peringkat A sesuai skala jumlah prodi PT.', true, 'output', 4],

            [2, 'Kebijakan dan pedoman penyusunan, pelaksanaan, dan evaluasi kurikulum berbasis Outcome Based Education, mempertimbangkan kebutuhan DUDIK dan pengembangan SDM peneliti/perekayasa.', false, 'input', 5],
            [2, 'Kecukupan & kualifikasi dosen: pengembangan profesi-karir dosen, ketersediaan tenaga kependidikan kompeten, dan rasio mahasiswa aktif terhadap dosen tetap (RMDT 20–40).', false, 'input', 6],
            [2, 'Kecukupan jumlah dosen berkualifikasi Doktor per program studi (≥20%, min. 5 orang/prodi sarjana), keterlibatan dosen tidak tetap (PDTT<40%), dan jumlah guru besar homebase program doktor.', true, 'input', 7],
            [2, 'Kebijakan & akses sarana-prasarana sesuai fokus diferensiasi misi (pendidikan/penelitian/PkM) dan implementasi sistem K3 (keamanan-keselamatan-kesehatan) di seluruh fasilitas kampus.', false, 'input', 8],
            [2, 'Sistem TIK andal yang menjamin akses sarana-prasarana pembelajaran: keamanan data akademik, dukungan pengambilan keputusan, pelaporan PD Dikti, dan keteraksesan publik.', false, 'input', 9],
            [2, 'Perbaikan proses pembelajaran berkelanjutan berdasarkan evaluasi (aktivitas per angkatan, masa tempuh, serapan lulusan), pemenuhan beban belajar luar prodi (≥10 sks), dan pelaksanaan proses pembelajaran yang inklusif & fleksibel.', false, 'proses', 10],
            [2, 'Persentase dosen tetap dengan jabatan akademik Guru Besar & Lektor Kepala (DJTA ≥10%).', true, 'output', 11],
            [2, 'Analisis hasil luaran program pendidikan: penurunan lulusan (RPL<20%), kelulusan tepat waktu (PKMTK>35%, PK2MTK>60%), dan pengukuran capaian kompetensi lulusan tahunan.', false, 'output', 12],
            [2, 'Penyelenggaraan pendidikan antikorupsi (PAK) terintegrasi dalam pembelajaran, minimal 4 sks pada Mata Kuliah Wajib Umum atau mata kuliah relevan.', false, 'proses', 13],
            [2, 'Pengakuan & apresiasi kompetensi lulusan oleh pemerintah/masyarakat/DUDIK (sertifikasi profesional, kerja DUDIK global, pengalaman internasional, wirausaha) dan tingkat kepuasan pengguna lulusan via tracer study.', false, 'output', 14],
            [2, 'Analisis prestasi mahasiswa, keterserapan lapangan kerja, dan penurunan mahasiswa baru 5 tahun terakhir: PPM<20%, PMAP>0,01%, PLLK>20%, dengan identifikasi akar masalah dan tindak lanjut.', false, 'output', 15],
            [2, 'Rencana Strategis Penelitian sesuai diferensiasi misi perguruan tinggi serta target berdampak; penugasan & peningkatan kompetensi dosen dalam penelitian; standar masukan penelitian (akses sarana/pembiayaan); sistem TIK pendukung penelitian.', false, 'input', 16],
            [2, 'Pelaksanaan penelitian yang melibatkan mahasiswa sesuai kaidah ilmiah dan otonomi keilmuan; integrasi hasil penelitian ke dalam kurikulum sebagai bahan kajian pengayaan pembelajaran.', false, 'proses', 17],
            [2, 'Analisis luaran penelitian (lisensi terbuka, keberlanjutan sesuai peta jalan) dan ketercapaian indikator kinerja penelitian: publikasi, HKI, produk/jasa, buku ber-ISBN/book chapter.', false, 'output', 18],
            [2, 'Perolehan & analisis pengakuan dosen tetap bidang penelitian: HKI (paten, hak cipta, varietas tanaman, desain tata letak sirkuit terpadu) sesuai fokus diferensiasi misi.', false, 'output', 19],
            [2, 'Rencana Strategis PkM sesuai diferensiasi misi; penugasan & peningkatan kompetensi dosen dalam PkM sesuai peta jalan yang memayungi tema PkM dosen-mahasiswa; standar masukan PkM (akses sarana/pembiayaan/TIK).', false, 'input', 20],
            [2, 'Pelaksanaan Pengabdian kepada Masyarakat oleh dosen bersama mahasiswa (kode etik, HKI, kerja sama PkM, diseminasi hasil); integrasi hasil PkM ke dalam kurikulum.', false, 'proses', 21],
            [2, 'Analisis ketercapaian luaran PkM (lisensi terbuka, pengembangan kapasitas, layanan terlembaga, kepuasan mitra, realisasi dana) dan luaran berupa rekognisi sesuai bidang keilmuan perguruan tinggi.', false, 'output', 22],
            [2, 'Pengakuan kepakaran profesional dosen (visiting professor, keynote speaker, staf ahli, editor jurnal, penghargaan) dan karya dosen/mahasiswa yang terekognisi/diterapkan masyarakat (HKI, teknologi tepat guna).', false, 'output', 23],

            [3, 'Ketersediaan dokumen formal struktur organisasi dan tata kerja (SOTK) beserta tugas pokok dan fungsinya, termasuk renstra pendidikan berkelanjutan perguruan tinggi.', false, 'input', 24],
            [3, 'Sistem tata pamong yang menjamin akuntabilitas, keberlanjutan, transparansi, dan mitigasi risiko: pengawasan-pengendalian kegiatan pendidikan, penanganan pengaduan, dan kepatuhan regulasi ketenagakerjaan.', false, 'input', 25],
            [3, 'Sistem pengelolaan data dan informasi berbasis TIK: keamanan & akurasi data akademik, dukungan pengambilan keputusan, pelaporan PD Dikti, dan keteraksesan publik.', false, 'input', 26],
            [3, 'Efektivitas kepemimpinan perguruan tinggi: kepemimpinan operasional, organisasional, dan publik dalam mencapai VMTS dan menjadikan perguruan tinggi rujukan masyarakat.', false, 'input', 27],
            [3, 'Praktik Good University Governance (kredibilitas, transparansi, akuntabilitas, tanggung jawab, keadilan, manajemen risiko) termasuk penanggulangan kekerasan seksual/perundungan, unit penegakan kode etik, dan keamanan-kenyamanan sivitas.', false, 'proses', 28],
            [3, 'Keberfungsian sistem pengelolaan fungsional dan operasional perguruan tinggi: perencanaan, pengorganisasian, penempatan personil, pengarahan, dan pengawasan.', false, 'proses', 29],
            [3, 'Keterwujudan suasana akademik kondusif: kebijakan otonomi keilmuan, kebebasan akademik, kebebasan mimbar akademik, dan pelaksanaan tridharma yang menjunjung integritas.', false, 'proses', 30],
            [3, 'Kebijakan penerimaan mahasiswa baru yang afirmatif, inklusif, dan adil, serta upaya memperluas akses calon mahasiswa (PJJ, sharing sumber daya, beasiswa, RPL).', false, 'proses', 31],
            [3, 'Sistem pengelolaan mahasiswa, layanan mahasiswa (administrasi akademik, bimbingan konseling, kesehatan, kebutuhan khusus, beban belajar luar prodi), dan pemenuhan standar minimum pendidikan (PKKMB).', false, 'proses', 32],
            [3, 'Implementasi lingkungan layanan yang bersih dan profesional (berintegritas) dalam pendidikan dan pembelajaran, dievaluasi periodik triwulanan.', false, 'proses', 33],
            [3, 'Tingkat kepuasan pemangku kepentingan internal-eksternal terhadap tata pamong pengelolaan perguruan tinggi, diukur dengan instrumen sahih dan ditindaklanjuti untuk perbaikan, termasuk transparansi laporan keuangan ke masyarakat.', false, 'output', 34],
            [3, 'Terwujudnya zona layanan berintegritas (bersih-melayani) di perguruan tinggi, dievaluasi tahunan dengan survei kepuasan stakeholder, menuju komitmen WBK/WBBM.', false, 'output', 35],

            [4, 'Diferensiasi misi perguruan tinggi yang jelas dan realistis: keunggulan khas sesuai mandat pendirian, visi-tujuan terukur, sumber daya berkesesuaian, dan bukti daya saing regional/nasional/internasional.', true, 'input', 36],
            [4, 'Rencana strategis dan peta pengembangan institusi yang jelas, komprehensif, dan relevan dengan pelaksanaan diferensiasi misi dan pencapaian visi institusi.', false, 'input', 37],
            [4, 'Evaluasi ketercapaian tujuan perguruan tinggi: keterlaksanaan sesuai diferensiasi misi, pembandingan dengan institusi rujukan, identifikasi kebutuhan masyarakat/DUDIK, dan pelaporan ke stakeholders.', false, 'output', 38],
            [4, 'Pengakuan dan kontribusi berkelanjutan (≥5 tahun) dari masyarakat/DUDIK atas keunggulan perguruan tinggi sesuai fokus misi, dibuktikan capaian terukur pada level wilayah/nasional/internasional.', true, 'output', 39],
        ];
    }
}
