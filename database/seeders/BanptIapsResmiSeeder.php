<?php

namespace Database\Seeders;

use App\Models\AkreditasiInstrument;
use App\Models\InstrumentCriteria;
use App\Models\InstrumentIndicator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Restruktur BAN-PT IAPS mengikuti Instrumen Akreditasi Program Studi 5.1 — Lampiran 3g
 * PerBAN-PT No. 36 Tahun 2025 (Sarjana, untuk Status Terakreditasi dan Status Terakreditasi Unggul):
 * 4 kriteria (Budaya Mutu, Relevansi, Akuntabilitas, Diferensiasi Misi) → 39 butir.
 *
 * Penilaian BINER (spt LAMEMBA, BUKAN ternary spt LAMSPAK): dokumen ini tak punya kolom skor
 * 0/1/2 eksplisit — hanya kolom Kriteria|Sasaran|Justifikasi|Indikator|Butir|Aspek Penilaian/
 * Deskriptor|Sumber Data|Deskripsi Pemenuhan, dengan marka "(Syarat Perlu Status Terakreditasi
 * Unggul)" tersebar di 6 butir. Tak ada frasa "tidak ada nilai kurang dari 1" berulang spt
 * LAMSPAK → gate_no_zero=false (gerbang dasar Terakreditasi diatur dokumen lain di luar matriks
 * Unggul ini, sama seperti LAMEMBA). grade_thresholds SENGAJA KOSONG — dokumen ini murni matriks
 * butir tanpa bab metodologi/ambang persentase Unggul.
 *
 * PENTING beda dari LAMSPAK: kriteria C1..C4 SUDAH BENAR di app (Budaya Mutu/Relevansi/
 * Akuntabilitas/Diferensiasi Misi persis cocok struktur resmi) → kode kriteria LAMA DIPAKAI ULANG
 * (bukan bikin kode baru), sehingga 15 indikator lama (BP-1.1 dst) otomatis ikut diarsipkan tanpa
 * perlu query lintas-kriteria seperti fix yang dilakukan utk LAMSPAK.
 *
 * Idempoten: butir resmi di-upsert per kode (IAPS-01..IAPS-39); indikator lama non-resmi DIARSIP
 * (is_arsip=1), tidak dihapus, agar capaian lama (jika ada) tetap utuh.
 */
class BanptIapsResmiSeeder extends Seeder
{
    public function run(): void
    {
        $inst = AkreditasiInstrument::where('kode', 'banpt_iaps')->first();
        if (! $inst) { $this->command?->warn('Instrumen BAN-PT IAPS tidak ditemukan; lewati.'); return; }

        DB::transaction(function () use ($inst) {
            $inst->update([
                'metode_penilaian' => 'lam_biner',
                'gate_no_zero'     => false,
                'skor_maksimal'    => 39,
                'grade_thresholds' => [], // SENGAJA kosong — ambang Unggul tak tersedia di dokumen sumber
                'deskripsi' => 'Instrumen Akreditasi Program Studi 5.1 (Lampiran 3g PerBAN-PT No. 36/2025, Sarjana) — 4 kriteria, 39 butir dinilai biner (melampaui SN-Dikti/tidak). 6 butir bertanda "Syarat Perlu Status Terakreditasi Unggul". Ambang persentase status Unggul belum tersedia di dokumen matriks sumber.',
            ]);

            // Kriteria SUDAH cocok struktur resmi (Budaya Mutu/Relevansi/Akuntabilitas/Diferensiasi Misi)
            // — pakai ulang kode lama C1..C4, jangan bikin kode baru (beda dgn kasus LAMSPAK).
            $kriteriaNama = self::kriteria();
            $kritModel = [];
            foreach ($kriteriaNama as $i => $nama) {
                $kode = 'C' . ($i + 1);
                $c = InstrumentCriteria::firstOrNew(['akreditasi_instrument_id' => $inst->id, 'kode' => $kode]);
                $c->nama   = $nama;
                $c->urutan = $i + 1;
                if ($c->bobot === null) $c->bobot = 0; // tak dipakai pada model cacah
                $c->save();
                $kritModel[$i + 1] = $c;
            }

            // Arsipkan indikator lama non-resmi (kode tidak diawali "IAPS-").
            InstrumentIndicator::whereIn('instrument_criteria_id', collect($kritModel)->pluck('id'))
                ->where('kode', 'not like', 'IAPS-%')
                ->update(['is_arsip' => true]);

            $n = 0;
            foreach (self::struktur() as $row) {
                [$krit, $poin, $syaratPerlu, $kategori, $urut] = $row;
                $kode = sprintf('IAPS-%02d', $urut);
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
            $this->command?->info("BAN-PT IAPS resmi: {$n} butir di-upsert; indikator lama diarsip.");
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
            [1, 'Efektivitas Sistem Penjaminan Mutu Internal (SPMI) Program Studi/UPPS, mencakup Standar Pendidikan Tinggi, tata kelola implementasi, sistem evaluasi pemenuhan standar, dan sistem peningkatan mutu berkelanjutan.', true, 'input', 1],
            [1, 'Pelaksanaan siklus PPEPP (Penetapan, Pelaksanaan, Evaluasi, Pengendalian, Peningkatan) pada implementasi kurikulum program studi secara konsisten; hasil evaluasi dipakai sebagai umpan balik pengembangan kurikulum.', true, 'proses', 2],
            [1, 'Sistem pelaporan implementasi dan luaran SPMI program studi secara berkala melalui PD Dikti, mencakup laporan Audit Mutu Internal dan keberfungsian sistem pengelolaan data-informasi.', false, 'output', 3],
            [1, 'Pengakuan atas efektivitas implementasi SPMI program studi: akreditasi BAN-PT/LAM, tingkat kepuasan pemangku kepentingan terhadap lulusan, dan hasil Audit Mutu Internal.', true, 'output', 4],

            [2, 'Kelengkapan dokumen kurikulum program studi: keunikan program studi, profil lulusan, capaian pembelajaran lulusan (kesesuaian KKNI), struktur kurikulum, silabus mata kuliah, dan rencana pembelajaran semester.', false, 'input', 5],
            [2, 'Kompetensi dan kualifikasi Dosen Penghitung Rasio (DPR): kompetensi pedagogik/profesional, kualifikasi minimal magister, kecukupan jumlah (≥9 DPR, ≥25% Doktor), persentase jabatan akademik (PDJA≥80%), persentase dosen tidak tetap (≤10%), dan beban kerja (EWMP 12–16 sks).', false, 'input', 6],
            [2, 'Kecukupan tenaga kependidikan yang berkompeten dan berkualifikasi minimal diploma tiga, bekerja penuh waktu, mendukung layanan administrasi dan akademik program studi.', false, 'input', 7],
            [2, 'Kecukupan & akses sarana-prasarana, implementasi sistem K3 (keamanan-keselamatan-kesehatan), dan pembiayaan pendidikan (biaya investasi >5% anggaran, biaya operasional ≥Rp15 juta/mahasiswa/tahun) mendukung fokus diferensiasi misi UPPS.', false, 'input', 8],
            [2, 'Sistem TIK andal yang mendukung penyelenggaraan pendidikan: materi & pelaksanaan pembelajaran, keamanan data akademik, pelaporan PD Dikti, dan keteraksesan publik.', false, 'input', 9],
            [2, 'Penetapan standar proses pembelajaran (perencanaan-pelaksanaan-penilaian) dan fleksibilitas proses pendidikan: tatap muka/daring/kombinasi, rekognisi pembelajaran lampau, inklusi peserta berbagai latar belakang.', false, 'proses', 10],
            [2, 'Penerapan standar penilaian hasil belajar mahasiswa secara valid, reliabel, transparan, akuntabel, berkeadilan, objektif, dan edukatif, dilengkapi rubrik/portofolio penilaian minimum 70% mata kuliah.', false, 'proses', 11],
            [2, 'Efektivitas kinerja program studi: persentase penurunan lulusan (RPL≤15%), kelulusan tepat waktu (PK1MTK≥45%, PK2MTK≥75%), dan keterlibatan mahasiswa berprestasi tingkat wilayah/nasional/internasional (RPMP≥1%).', true, 'output', 12],
            [2, 'Praktik baik pendidikan antikorupsi terintegrasi dalam pembelajaran, minimal 10 sks pada Mata Kuliah Wajib Umum atau mata kuliah relevan.', false, 'proses', 13],
            [2, 'Pengakuan dan apresiasi kompetensi lulusan oleh pemerintah, masyarakat, dan DUDIK sesuai fokus diferensiasi misi, sekurang-kurangnya 3 pengakuan nasional atau 1 internasional.', false, 'output', 14],
            [2, 'Trend daya tarik program studi dan keterserapan lulusan 5 tahun terakhir: persentase penurunan mahasiswa baru (RPPM≤15%) dan persentase lulusan terserap kerja/lanjut studi/wirausaha ≤1 tahun (PLLK≥40%).', true, 'output', 15],
            [2, 'Penugasan & peningkatan kompetensi dosen dalam penelitian sesuai peta jalan yang memayungi tema penelitian dosen-mahasiswa; standar masukan penelitian (akses sarana/pembiayaan); dan sistem TIK pendukung penelitian.', false, 'input', 16],
            [2, 'Pelaksanaan penelitian yang melibatkan mahasiswa sesuai kaidah ilmiah dan otonomi keilmuan; integrasi hasil penelitian ke dalam kurikulum sebagai bahan kajian pengayaan pembelajaran.', false, 'proses', 17],
            [2, 'Analisis luaran penelitian (lisensi terbuka, keberlanjutan sesuai peta jalan) dan ketercapaian indikator kinerja penelitian: publikasi, HKI, produk/jasa, buku ber-ISBN/book chapter.', false, 'output', 18],
            [2, 'Perolehan & analisis pengakuan dosen tetap bidang penelitian: HKI (paten, hak cipta, varietas tanaman, desain tata letak sirkuit terpadu) sesuai fokus diferensiasi misi.', false, 'output', 19],
            [2, 'Penugasan & peningkatan kompetensi dosen dalam PkM sesuai peta jalan yang memayungi tema PkM dosen-mahasiswa serta hilirisasi keilmuan; dan standar masukan PkM (akses sarana/pembiayaan/TIK).', false, 'input', 20],
            [2, 'Pelaksanaan Pengabdian kepada Masyarakat oleh dosen bersama mahasiswa (kode etik, HKI, kerja sama PkM, diseminasi hasil); integrasi hasil PkM ke dalam kurikulum.', false, 'proses', 21],
            [2, 'Analisis ketercapaian luaran PkM (lisensi terbuka, pengembangan kapasitas, layanan terlembaga, kepuasan mitra, realisasi dana) dan luaran berupa rekognisi sesuai bidang keilmuan program studi.', false, 'output', 22],
            [2, 'Pengakuan kepakaran profesional dosen (visiting professor, keynote speaker, staf ahli, editor jurnal, penghargaan) dan karya dosen/mahasiswa yang terekognisi/diterapkan masyarakat (HKI, teknologi tepat guna).', false, 'output', 23],

            [3, 'Ketersediaan dokumen formal struktur organisasi dan tata kerja (SOTK) beserta tugas pokok dan fungsinya, termasuk renstra pendidikan berkelanjutan program studi.', false, 'input', 24],
            [3, 'Sistem tata pamong yang menjamin akuntabilitas, keberlanjutan, transparansi, dan mitigasi risiko: pengawasan-pengendalian kegiatan pendidikan, penanganan pengaduan, dan kepatuhan regulasi ketenagakerjaan.', false, 'input', 25],
            [3, 'Sistem pengelolaan data dan informasi berbasis TIK: keamanan & akurasi data akademik, dukungan pengambilan keputusan, pelaporan PD Dikti, dan keteraksesan publik.', false, 'input', 26],
            [3, 'Efektivitas kepemimpinan UPPS: kepemimpinan operasional, organisasional, dan publik dalam mencapai VMTS dan menjadikan program studi rujukan masyarakat.', false, 'input', 27],
            [3, 'Praktik Good University Governance (kredibilitas, transparansi, akuntabilitas, tanggung jawab, keadilan, manajemen risiko) termasuk penanggulangan kekerasan seksual/perundungan, unit penegakan kode etik, dan keamanan-kenyamanan sivitas.', false, 'proses', 28],
            [3, 'Keberfungsian sistem pengelolaan fungsional dan operasional program studi: perencanaan, pengorganisasian, penempatan personil, pengarahan, dan pengawasan.', false, 'proses', 29],
            [3, 'Keterwujudan suasana akademik kondusif: kebijakan otonomi keilmuan, kebebasan akademik, kebebasan mimbar akademik, dan pelaksanaan tridharma yang menjunjung integritas.', false, 'proses', 30],
            [3, 'Kebijakan penerimaan mahasiswa baru yang afirmatif, inklusif, dan adil, serta upaya memperluas akses calon mahasiswa (PJJ, sharing sumber daya, beasiswa, RPL).', false, 'proses', 31],
            [3, 'Sistem pengelolaan mahasiswa, layanan mahasiswa (administrasi akademik, bimbingan konseling, kesehatan, kebutuhan khusus, beban belajar luar prodi), dan pemenuhan standar minimum pendidikan (PKKMB).', false, 'proses', 32],
            [3, 'Implementasi lingkungan layanan yang bersih dan profesional (berintegritas) dalam pendidikan dan pembelajaran, dievaluasi periodik triwulanan.', false, 'proses', 33],
            [3, 'Tingkat kepuasan pemangku kepentingan internal-eksternal terhadap tata pamong pengelolaan program studi, diukur dengan instrumen sahih dan ditindaklanjuti untuk perbaikan.', false, 'output', 34],
            [3, 'Terwujudnya zona layanan berintegritas (bersih-melayani) di UPPS, dievaluasi tahunan dengan survei kepuasan stakeholder, menuju komitmen WBK/WBBM.', false, 'output', 35],

            [4, 'Visi keilmuan (keunggulan/penciri) dan tujuan program studi yang selaras dengan diferensiasi misi UPPS, didukung rencana strategis pengembangan yang jelas dan komprehensif.', false, 'input', 36],
            [4, 'Pelaksanaan program pendidikan & pembelajaran sesuai fokus diferensiasi misi: project/case-based learning (pendidikan), research-based learning (penelitian), community service-based learning (PkM).', false, 'proses', 37],
            [4, 'Evaluasi ketercapaian tujuan program studi: keterlaksanaan sesuai diferensiasi misi, pembandingan dengan institusi rujukan, identifikasi kebutuhan masyarakat/DUDIK, dan pelaporan ke stakeholders.', false, 'output', 38],
            [4, 'Pengakuan dan apresiasi dari masyarakat/DUDIK atas keunggulan program studi sesuai fokus misi (pendidikan/penelitian/PkM) pada level nasional/internasional dalam 5 tahun terakhir.', true, 'output', 39],
        ];
    }
}
