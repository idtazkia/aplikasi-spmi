<?php

namespace Database\Seeders;

use App\Models\AkreditasiInstrument;
use App\Models\InstrumentCriteria;
use App\Models\InstrumentIndicator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Restruktur LAMSPAK mengikuti Matriks Penilaian Akreditasi Unggul LAM-SPAK (Akreditasi Program
 * Studi 2.0): 11 standar → 73 butir, dinilai TERNARY 0/1/2 (0=Tidak Memenuhi, 1=Memenuhi,
 * 2=Pelampauan SN-Dikti) — BEDA dari LAMEMBA yang biner.
 *
 * Sumber (`DOC/Matriks Indikator Penilaian BAN LAM/LAMSPAK-14_Matriks Penilaian Unggul_Sarjana.pdf`)
 * adalah KUTIPAN matriks (mulai hlm. 141) tanpa bab metodologi/ambang Unggul — grade_thresholds
 * SENGAJA dibiarkan kosong (bukan diasumsikan/dipinjam dari LAMEMBA) agar tidak mengklaim ambang
 * yang tak bersumber; Prediksi menampilkan cacah "melampaui" sbg info + gerbang dasar saja.
 * Gerbang dasar YANG BERSUMBER (frasa berulang "tidak ada nilai kurang dari 1" di KETERANGAN):
 * status Terakreditasi mensyaratkan SEMUA butir aktif skor ≥1 → gate_no_zero=true pada instrumen.
 *
 * Idempoten: indikator resmi di-upsert per kode (LS-01..LS-73); indikator lama non-resmi DIARSIP
 * (is_arsip=1), tidak dihapus, agar capaian & tautan justifikasi LAM lama tetap utuh.
 */
class LamspakResmiSeeder extends Seeder
{
    public function run(): void
    {
        $inst = AkreditasiInstrument::where('kode', 'lamspak')->first();
        if (! $inst) { $this->command?->warn('Instrumen LAMSPAK tidak ditemukan; lewati.'); return; }

        DB::transaction(function () use ($inst) {
            $inst->update([
                'metode_penilaian' => 'lam_biner', // "LAM cacah" generik — dipakai biner (LAMEMBA) & ternary (LAMSPAK)
                'gate_no_zero'     => true,        // "tidak ada nilai kurang dari 1" berlaku semua butir (sourced)
                'skor_maksimal'    => 73,          // total butir
                'grade_thresholds' => [],          // SENGAJA kosong — ambang Unggul tak tersedia di dokumen sumber
                'deskripsi' => 'Matriks Penilaian Akreditasi Unggul LAM-SPAK (Akreditasi Program Studi 2.0) — 11 standar, 73 butir dinilai ternary (0 Tidak Memenuhi/1 Memenuhi/2 Pelampauan SN-Dikti). Ambang numerik status Unggul belum tersedia di dokumen sumber; status dasar Terakreditasi mensyaratkan tidak ada butir bernilai 0.',
            ]);

            $kriteriaNama = self::kriteria();
            $kritModel = [];
            foreach ($kriteriaNama as $i => $nama) {
                $kode = 'CS' . ($i + 1);
                $c = InstrumentCriteria::firstOrNew(['akreditasi_instrument_id' => $inst->id, 'kode' => $kode]);
                $c->nama   = $nama;
                $c->urutan = $i + 1;
                if ($c->bobot === null) $c->bobot = 0; // tak dipakai pada model cacah
                $c->save();
                $kritModel[$i + 1] = $c;
            }

            // Arsipkan indikator lama non-resmi (kode tidak diawali "LS-"). PENTING: cari di SEMUA
            // kriteria milik instrumen ini (kriteria lama C1..C9 ikut, bukan cuma CS1..CS11 baru) —
            // struktur resmi 11 standar tak 1:1 dgn 9 kriteria lama, jadi indikator lama tak otomatis
            // tercakup bila hanya menyaring kriteria baru.
            $semuaKritIds = InstrumentCriteria::where('akreditasi_instrument_id', $inst->id)->pluck('id');
            InstrumentIndicator::whereIn('instrument_criteria_id', $semuaKritIds)
                ->where('kode', 'not like', 'LS-%')
                ->update(['is_arsip' => true]);

            $n = 0;
            foreach (self::struktur() as $row) {
                [$krit, $poin, $bobot, $syaratPerlu, $kategori, $urut] = $row;
                $kode = sprintf('LS-%02d', $urut);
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
                        'skor_maks'     => 2,       // ternary: 0/1/2
                        'bobot'         => $bobot,  // dicatat sesuai dokumen (0/1/5); tak dipakai NA (belum ada rumus resmi)
                        'satuan'        => null,
                        'formula'       => null,
                        'lkps_ambang'   => null,
                        'rubrik'        => null,
                        'rubrik_deskriptor' => [
                            '0' => 'Tidak Memenuhi SN-Dikti untuk butir ini.',
                            '1' => 'Memenuhi SN-Dikti untuk butir ini.',
                            '2' => 'Pelampauan SN-Dikti (melebihi standar minimal) untuk butir ini.',
                        ],
                        'urutan'        => $urut,
                    ]
                );
                $n++;
            }
            $this->command?->info("LAMSPAK resmi: {$n} butir di-upsert; indikator lama diarsip.");
        });
    }

    private static function kriteria(): array
    {
        return [
            'Kompetensi Lulusan',
            'Proses Pembelajaran',
            'Penilaian Pembelajaran',
            'Pengelolaan',
            'Isi Pembelajaran',
            'Dosen dan Tenaga Kependidikan',
            'Sarana dan Prasarana',
            'Pembiayaan',
            'Penelitian',
            'Pengabdian kepada Masyarakat',
            'Penjaminan Mutu',
        ];
    }

    /** Baris: [kriteria(1-11), teks butir, bobot, syarat_perlu, kategori(input|proses|output), urutan]. */
    private static function struktur(): array
    {
        return [
            [1, 'Program Studi memiliki Visi Keilmuan yang memuat keunikan program studi sesuai perkembangan IPTEKS dan kebutuhan pengguna, serta mendukung pengembangan program studi dengan data implementasi yang konsisten.', 1, false, 'input', 1],
            [1, 'Kesesuaian Visi, Misi, Tujuan dan Strategi (VMTS) Unit Pengelola Program Studi (UPPS) terhadap VMTS Perguruan Tinggi (PT) dan visi keilmuan Program Studi (PS) yang dikelolanya.', 1, false, 'input', 2],
            [1, 'Profil Lulusan program studi ditetapkan berdasarkan hasil kajian terhadap kebutuhan pasar kerja yang dibutuhkan pemerintah dan dunia usaha maupun industri, serta kebutuhan pengembangan ilmu pengetahuan dan teknologi, dan telah disepakati oleh asosiasi program studi.', 1, false, 'input', 3],
            [1, 'Capaian pembelajaran lulusan mencakup kompetensi: penguasaan ilmu pengetahuan dan teknologi beserta aplikasinya, kecakapan umum, pengetahuan dan keterampilan untuk dunia kerja, kemampuan intelektual mandiri dan kritis, serta kompetensi tambahan penunjuk kekhasan dan daya saing program studi.', 1, false, 'input', 4],
            [1, 'Kesesuaian Capaian Pembelajaran Lulusan dengan visi-misi perguruan tinggi, Kerangka Kualifikasi Nasional Indonesia, kebutuhan kompetensi kerja, ranah keilmuan program studi, kompetensi utama lulusan, dan kurikulum program studi sejenis, dimutakhirkan berkala setiap 4-5 tahun.', 1, false, 'input', 5],
            [1, 'Mekanisme penyusunan dan penetapan, serta keterlibatan pemangku kepentingan dalam penyusunan Capaian Pembelajaran Lulusan.', 1, false, 'proses', 6],
            [1, 'Program studi menginformasikan Capaian Pembelajaran Lulusan kepada mahasiswa.', 1, false, 'proses', 7],
            [1, 'UPPS melaksanakan monitoring dan evaluasi pemenuhan Capaian Pembelajaran Lulusan dengan metode yang sesuai dan terdapat bukti tindak lanjut.', 1, false, 'proses', 8],
            [1, 'IPK lulusan (RIPK = rata-rata IPK lulusan dalam 3 tahun terakhir).', 5, true, 'output', 9],
            [1, 'Prestasi mahasiswa di bidang akademik dalam 3 tahun terakhir.', 5, false, 'output', 10],
            [1, 'Prestasi mahasiswa di bidang nonakademik dalam 3 tahun terakhir.', 5, false, 'output', 11],
            [1, 'Masa studi (rata-rata masa studi lulusan, dalam tahun).', 5, false, 'output', 12],
            [1, 'Kelulusan tepat waktu (persentase kelulusan tepat waktu).', 5, false, 'output', 13],
            [1, 'Keberhasilan studi (persentase keberhasilan studi).', 5, false, 'output', 14],
            [1, 'Waktu tunggu lulusan untuk mendapatkan pekerjaan pertama dalam 3 tahun (TS-4 s.d. TS-2).', 5, false, 'output', 15],
            [1, 'Kesesuaian bidang kerja lulusan saat mendapatkan pekerjaan pertama dalam 3 tahun (TS-4 s.d. TS-2).', 5, true, 'output', 16],
            [1, 'Tingkat dan ukuran tempat kerja lulusan.', 5, false, 'output', 17],
            [1, 'Tingkat kepuasan pengguna lulusan terhadap etika, keahlian bidang ilmu, kemampuan berbahasa asing, penggunaan TI, kemampuan berkomunikasi, kerja sama, dan pengembangan diri.', 5, false, 'output', 18],

            [2, 'Ketersediaan dan kelengkapan dokumen Rencana Pembelajaran Semester (RPS).', 1, false, 'input', 19],
            [2, 'Kedalaman dan keluasan RPS sesuai dengan Capaian Pembelajaran Lulusan.', 1, false, 'proses', 20],
            [2, 'Mekanisme perumusan, monitoring, dan evaluasi RPS dalam koordinasi UPPS.', 1, false, 'proses', 21],
            [2, 'Pemantauan kesesuaian proses pembelajaran dengan RPS dan penggunaan sumber pembelajaran yang tepat.', 1, false, 'proses', 22],
            [2, 'Pelaksanaan proses belajar menunjang suasana belajar yang menyenangkan, inklusif, kolaboratif, kreatif, dan efektif, tanpa membedakan latar belakang mahasiswa.', 1, false, 'proses', 23],
            [2, 'Fleksibilitas pembelajaran — dilaksanakan secara tatap muka, jarak jauh, atau kombinasi keduanya.', 1, false, 'proses', 24],
            [2, 'Kesesuaian metode dan beban pembelajaran dengan pemenuhan Capaian Pembelajaran Lulusan.', 1, false, 'proses', 25],
            [2, 'Terpenuhinya beban belajar mahasiswa dalam bentuk pembelajaran di luar program studi.', 1, false, 'proses', 26],
            [2, 'Monitoring dan evaluasi pelaksanaan proses pembelajaran mencakup karakteristik, perencanaan, pelaksanaan, dan beban belajar mahasiswa.', 1, false, 'proses', 27],

            [3, 'Pemenuhan jumlah mata kuliah yang telah melaksanakan penilaian hasil belajar mahasiswa secara valid, reliabel, transparan, akuntabel, berkeadilan, objektif, dan edukatif.', 1, false, 'proses', 28],
            [3, 'Mekanisme penilaian hasil belajar mahasiswa berbentuk penilaian formatif dan sumatif, ditetapkan perguruan tinggi dan disosialisasikan kepada mahasiswa.', 1, false, 'proses', 29],

            [4, 'Kelengkapan struktur organisasi dan keefektifan penyelenggaraan organisasi UPPS, menjamin tata kelola yang otonom dengan kapasitas kelembagaan memadai dan profesional.', 1, false, 'input', 30],
            [4, 'Perguruan tinggi melaksanakan tata kelola yang baik berdasarkan prinsip Good University Governance (akuntabilitas, transparansi, nirlaba, efektivitas-efisiensi, peningkatan mutu berkelanjutan, check and balances).', 1, false, 'proses', 31],
            [4, 'Kerja sama pendidikan, penelitian, dan PkM yang relevan dengan program studi dan dikelola UPPS dalam 3 tahun terakhir.', 1, false, 'proses', 32],
            [4, 'Kerja sama tingkat internasional, nasional, wilayah/lokal yang relevan dengan program studi dan dikelola UPPS dalam 3 tahun terakhir.', 1, false, 'proses', 33],
            [4, 'Mutu, manfaat, kepuasan, dan keberlanjutan kerja sama pendidikan, penelitian, dan PkM yang relevan dengan program studi.', 5, false, 'output', 34],
            [4, 'UPPS menjunjung tinggi integritas dan etika akademik dalam kerangka kebebasan akademik, kebebasan mimbar akademik, dan otonomi keilmuan yang bertanggung jawab.', 1, false, 'proses', 35],
            [4, 'Metode rekrutmen — kebijakan penerimaan mahasiswa baru berdasarkan potensi dan prestasi mahasiswa, dilaksanakan terbuka, transparan, akuntabel, afirmatif, inklusif, dan adil.', 1, false, 'proses', 36],
            [4, 'Peningkatan animo calon mahasiswa.', 1, false, 'output', 37],
            [4, 'UPPS menyediakan layanan mahasiswa: administrasi akademik, bimbingan konseling, kesehatan, minat bakat, kesejahteraan, kebutuhan khusus, dengan aksesibilitas dan mutu layanan yang baik.', 1, false, 'proses', 38],

            [5, 'Kedalaman dan keluasan isi materi pembelajaran sesuai jenis, program, dan standar kompetensi lulusan, memperhatikan perkembangan IPTEKS, konsep baru penelitian, dan dunia kerja.', 1, false, 'input', 39],
            [5, 'Kurikulum Program Studi mencakup Capaian Pembelajaran Lulusan, masa tempuh, metode & modalitas pembelajaran, syarat kompetensi calon mahasiswa, penilaian hasil belajar, materi pembelajaran, dan tata cara penerimaan mahasiswa.', 1, false, 'input', 40],
            [5, 'Struktur kurikulum memuat keterkaitan antara mata kuliah dengan Capaian Pembelajaran Lulusan yang digambarkan dalam peta kurikulum.', 1, false, 'input', 41],
            [5, 'Masa tempuh kurikulum memenuhi beban belajar sesuai program pendidikan, tidak melebihi masa studi maksimal (2 kali masa tempuh kurikulum).', 1, false, 'input', 42],
            [5, 'Pembelajaran dalam bentuk responsi, tutorial, seminar, praktikum, praktik, studio, penelitian, perancangan, pengembangan, tugas akhir, bela negara, pertukaran pelajar, magang, wirausaha, atau PkM (persentase PJP).', 1, false, 'proses', 43],

            [6, 'Kecukupan jumlah Dosen Pembagi Rasio Program Studi (DPRPS) yang ditugaskan sebagai pengampu mata kuliah sesuai kompetensi inti program studi.', 1, false, 'input', 44],
            [6, 'Kualifikasi akademik DPRPS (persentase DPRPS bergelar Doktor).', 1, false, 'input', 45],
            [6, 'Jabatan akademik DPRPS (persentase Guru Besar/Lektor Kepala/Lektor).', 1, false, 'input', 46],
            [6, 'Persentase DPRPS yang memiliki sertifikasi dosen (Serdos) atau sertifikasi kompetensi lainnya.', 1, false, 'input', 47],
            [6, 'Rasio jumlah DPRPS terhadap mahasiswa aktif dalam 3 tahun terakhir (RMD).', 1, false, 'input', 48],
            [6, 'Rata-rata jumlah mahasiswa tugas akhir yang dibimbing sebagai pembimbing utama dalam 3 tahun terakhir.', 1, false, 'proses', 49],
            [6, 'Rata-rata pemenuhan beban kinerja DPRPS dalam 3 tahun terakhir.', 1, false, 'proses', 50],
            [6, 'Rasio Dosen Tidak Tetap dalam 3 tahun terakhir.', 1, false, 'input', 51],
            [6, 'Pengakuan/rekognisi atas kepakaran/prestasi/kinerja DPRPS.', 5, false, 'output', 52],
            [6, 'Jumlah penelitian DPRPS dengan pembiayaan internal dan/atau institusi di luar PT/internasional yang relevan dengan program studi dalam 3 tahun terakhir.', 1, false, 'proses', 53],
            [6, 'Jumlah PkM DPRPS dengan pembiayaan internal dan/atau institusi di luar PT/internasional yang relevan dengan program studi dalam 3 tahun terakhir.', 1, false, 'proses', 54],
            [6, 'Publikasi ilmiah pada jurnal internasional dengan tema relevan yang dihasilkan dosen penghitung rasio program studi dalam 3 tahun terakhir.', 5, true, 'output', 55],
            [6, 'Persentase DPRPS yang menjadi anggota asosiasi keilmuan yang masih berlaku.', 1, true, 'proses', 56],
            [6, 'Kualifikasi dan kecukupan tenaga kependidikan berdasarkan jenis pekerjaannya (administrasi, pustakawan, teknisi, dan lain-lain).', 1, false, 'input', 57],
            [6, 'Konsistensi upaya UPPS dalam pengembangan dosen sesuai kebutuhan program studi dan Rencana Strategi SDM perguruan tinggi.', 1, false, 'proses', 58],

            [7, 'Kecukupan, aksesibilitas, dan mutu sarana-prasarana teknologi informasi dan komunikasi serta sumber pembelajaran.', 1, false, 'input', 59],
            [7, 'UPPS memfasilitasi sumber pembelajaran berupa laboratorium yang mendukung kompetensi inti program studi.', 1, true, 'input', 60],
            [7, 'Ketersediaan sumber pembelajaran terbuka yang dapat diakses oleh mahasiswa, dosen, tutor, instruktur, asisten, dan pembimbing.', 1, false, 'input', 61],
            [7, 'Ketersediaan kebijakan dan bukti sahih upaya menjamin keamanan, keselamatan, dan kesehatan dalam pemanfaatan sarana-prasarana, termasuk pencegahan kebakaran, penanggulangan bencana, dan pengelolaan limbah B3.', 1, false, 'proses', 67],

            [8, 'Dana operasional pendidikan per-mahasiswa yang dikelola UPPS dalam 3 tahun terakhir.', 1, false, 'input', 62],
            [8, 'Dana penelitian per-DPRPS dalam 3 tahun.', 1, false, 'input', 63],
            [8, 'Dana PkM per-DPRPS dalam 3 tahun.', 1, false, 'input', 64],
            [8, 'Realisasi investasi (SDM, sarana dan prasarana) yang mendukung penyelenggaraan tridharma.', 1, false, 'proses', 65],
            [8, 'Kecukupan dana untuk menjamin pencapaian Capaian Pembelajaran Lulusan.', 1, false, 'input', 66],

            [9, 'Relevansi penelitian pada UPPS: peta jalan penelitian, pelaksanaan penelitian dosen & mahasiswa sesuai peta jalan, evaluasi kesesuaian, dan pemanfaatan hasil evaluasi untuk perbaikan relevansi penelitian.', 1, false, 'proses', 68],
            [9, 'Penelitian DPRPS yang dalam pelaksanaannya melibatkan mahasiswa program studi dalam 3 tahun terakhir.', 1, false, 'output', 69],

            [10, 'Relevansi PkM pada UPPS: peta jalan PkM, pelaksanaan PkM dosen & mahasiswa sesuai peta jalan, evaluasi kesesuaian, dan pemanfaatan hasil evaluasi untuk perbaikan relevansi PkM.', 5, false, 'proses', 70],
            [10, 'PkM DPRPS yang dalam pelaksanaannya melibatkan mahasiswa program studi dalam 3 tahun terakhir.', 1, false, 'output', 71],

            [11, 'Keterlaksanaan Sistem Penjaminan Mutu Internal (akademik & nonakademik): dokumen legal, dokumen mutu, siklus PPEPP, bukti efektivitas, pendokumentasian via PD Dikti, dan external benchmarking.', 5, false, 'proses', 72],
            [11, 'Pelampauan SN-Dikti melalui indikator kinerja tambahan yang ditetapkan perguruan tinggi, menunjukkan daya saing UPPS dan program studi di tingkat internasional, terukur & dievaluasi berkala.', 5, false, 'output', 73],
        ];
    }
}
