<?php

namespace Database\Seeders;

use App\Models\AkreditasiInstrument;
use App\Models\InstrumentCriteria;
use App\Models\InstrumentIndicator;
use App\Models\ProgramStudi;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Bangun instrumen LAMGAMA (Lembaga Akreditasi Mandiri Keagamaan) — sumber: Lampiran 3i
 * Peraturan LAMGAMA No. 02/MA/PERLAMGAMA/II/2026, Buku 3 "Sistem dan Acuan Penilaian
 * Akreditasi-Unggul" IAPS 1.0 Sarjana, Program Studi Rumpun Ilmu Agama (PSRIA).
 *
 * Model skor: 62 butir resmi → 6 kriteria (DIFERENSIASI MISI, AKUNTABILITAS, BUDAYA MUTU,
 * RELEVANSI PENDIDIKAN, RELEVANSI PENELITIAN, RELEVANSI PkM). Tiap butir dinilai BINER-2-TINGKAT:
 * "Tidak Melampaui" = skor 1, "Melampaui" = skor 2 (TIDAK PERNAH 0 pada rubrik resminya) —
 * beda dari LAMEMBA (skor_maks=1, biner 0/1) & LAMSPAK (skor_maks=2, ternary 0/1/2); di sini
 * skor_maks=2 juga tapi skala dasarnya mulai dari 1, bukan 0. Pakai metode generik 'lam_biner'
 * yang sama (Prediksi::hitungPrediksiLam menghitung "melampaui" = skor>=skor_maks, otomatis benar
 * utk skala manapun) — lihat app/Livewire/Akreditasi/Prediksi.php.
 *
 * GAP YANG SENGAJA DIBIARKAN (jangan isi dgn tebakan):
 * - Dokumen sumber ("Buku 3") HANYA berisi rubrik per-butir utk tier Unggul; TIDAK memuat kolom
 *   Bobot/pembobotan maupun ambang numerik persentase utk status Unggul (beda dari LAMDIK yg py
 *   bobot eksplisit). `grade_thresholds` SENGAJA kosong, `bobot` kriteria&indikator SENGAJA 0
 *   (tak dipakai mode cacah) — SAMA SEPERTI precedent LamspakResmiSeeder. JANGAN tambahkan bobot
 *   buatan sendiri; kalau nanti ada "Buku 2"/lampiran bobot resmi, baru isi dari situ.
 * - `gate_no_zero` = false: dokumen ini tak pernah menyatakan "tidak boleh ada nilai <1" (beda dari
 *   LAMSPAK yg eksplisit menyebutnya) — lagipula skala LAMGAMA memang tak punya nilai 0 di rubrik.
 * - 11 butir ditandai syarat_perlu=true krn ADA frasa eksplisit "(Syarat Perlu Status Terakreditasi
 *   Unggul)" tertulis di sel deskripsi butir tsb: 4, 20, 21, 23, 24, 26, 28, 32, 40, 44, 53.
 *   (Diverifikasi ulang terhadap PDF asli 2026-12-08: penanda yg sebelumnya dikira ambigu antara
 *   butir 4 & 5 ternyata jelas milik AKHIR sel deskripsi butir 4/Dampak — "...Tabel 1. Rekognisi
 *   Program Studi Bidang Tridharma. Syarat perlu status Terakreditasi Unggul" lalu baris BARU butir
 *   5/Masukan dimulai bersih tanpa penanda apa pun.)
 * - Butir 15–17 (AKUNTABILITAS): kategori 'proses' — diverifikasi ulang terhadap PDF asli 2026-12-08,
 *   kolom Sasaran pada baris 15-17 memang KOSONG di tabel sumber (lanjutan cell-merge dari "Proses"
 *   di butir 10), BUKAN awal blok "Masukan" baru seperti tebakan awal berdasar isi butir — baru di
 *   butir 18 label "Luaran" muncul eksplisit sbg awal blok baru.
 * - Butir 33–35 (RELEVANSI PENDIDIKAN: Implementasi K3, Pembiayaan, Sistem TIK Pendidikan): kategori
 *   'input'/Masukan (BUKAN 'proses' spt versi awal) — diverifikasi ulang 2026-12-08, kolom Sasaran
 *   baris 25-35 SEMUA kosong (lanjutan cell-merge dari "Masukan" eksplisit di butir 24); label
 *   "Proses" baru muncul fresh & eksplisit tepat di butir 36.
 * - QA SELURUH 62 butir (1x pass awal + 1x verifikasi silang penuh thd PDF, 2026-12-08) sudah
 *   dilakukan baris-per-baris; 2 temuan di atas sudah diperbaiki, sisanya cocok.
 * - Catatan kecil (bukan kesalahan, disengaja): butir 57 ("Penggunaan TIK dalam PkM") di DOKUMEN
 *   SUMBER kolom Indikator & Deskripsi-nya literally menyebut "...dalam Penelitian" (salah
 *   copy-paste dari pola butir 46 yg persis sama strukturnya) padahal konteksnya jelas Kriteria 6
 *   RELEVANSI PkM (diapit butir 56 & 58 yg keduanya ttg PkM) — `nama` di sini SENGAJA dikoreksi jadi
 *   "PkM", bukan diikuti verbatim typo sumber.
 * - Sasaran "Dampak" (4 tingkat L-P-M-D resmi LAMGAMA) dipetakan ke kategori DB 'output' krn kolom
 *   `instrument_indicators.kategori` cuma enum input/proses/output (pola sama persis dgn LAMEMBA/
 *   LAMSPAK/BAN-PT yg jg memetakan Dampak→output, bukan keputusan baru).
 *
 * Idempoten: upsert instrumen by kode 'lamgama'; kriteria by kode LG-C1..LG-C6; indikator by kode
 * LG-01..LG-62 (= nomor butir resmi).
 */
class LamgamaResmiSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $inst = AkreditasiInstrument::updateOrCreate(
                ['kode' => 'lamgama'],
                [
                    'nama'             => 'LAMGAMA (Program Studi Rumpun Ilmu Agama)',
                    'level'            => 'program_studi',
                    'lembaga'          => 'Lembaga Akreditasi Mandiri Keagamaan (LAMGAMA)',
                    'metode_penilaian' => 'lam_biner',
                    'gate_no_zero'     => false,
                    'skor_maksimal'    => 62,
                    'grade_thresholds' => [],
                    'is_active'        => true,
                    'deskripsi'        => 'Instrumen Akreditasi Program Studi (IAPS) 1.0 Sarjana LAMGAMA, Lampiran 3i Perlamgama No. 02/MA/PERLAMGAMA/II/2026 Buku 3 (Sistem dan Acuan Penilaian Akreditasi-Unggul), utk Program Studi Rumpun Ilmu Agama (PSRIA) — 6 kriteria, 62 butir dinilai biner 2-tingkat (1=Tidak Melampaui, 2=Melampaui). Bobot & ambang numerik status Unggul belum tersedia di dokumen sumber ini.',
                ]
            );

            $kritModel = [];
            foreach (self::kriteria() as $i => $nama) {
                $kode = 'LG-C' . ($i + 1);
                $c = InstrumentCriteria::firstOrNew(['akreditasi_instrument_id' => $inst->id, 'kode' => $kode]);
                $c->nama   = $nama;
                $c->urutan = $i + 1;
                if ($c->bobot === null) $c->bobot = 0; // tak dipakai pada model cacah
                $c->save();
                $kritModel[$i + 1] = $c;
            }

            // Arsipkan indikator lama non-resmi (bila ada sisa dari percobaan sebelumnya).
            $semuaKritIds = collect($kritModel)->pluck('id');
            InstrumentIndicator::whereIn('instrument_criteria_id', $semuaKritIds)
                ->where('kode', 'not like', 'LG-%')
                ->update(['is_arsip' => true]);

            $n = 0;
            foreach (self::butir() as $row) {
                [$krit, $butir, $sasaran, $nama, $syaratPerlu] = $row;
                $kode = sprintf('LG-%02d', $butir);
                $c = $kritModel[$krit];
                InstrumentIndicator::updateOrCreate(
                    ['instrument_criteria_id' => $c->id, 'kode' => $kode],
                    [
                        'nama'          => $nama,
                        'dimensi'       => $sasaran, // Masukan/Proses/Luaran/Dampak (label asli, utk tampilan)
                        'kategori'      => match ($sasaran) {
                            'Masukan' => 'input',
                            'Proses'  => 'proses',
                            default   => 'output', // Luaran & Dampak
                        },
                        'syarat_perlu'      => $syaratPerlu,
                        'is_arsip'          => false,
                        'metode_skor'       => 'kualitatif',
                        'tipe_data'         => 'biner',
                        'skor_maks'         => 2,
                        'bobot'             => 0,
                        'satuan'            => null,
                        'formula'           => null,
                        'lkps_ambang'       => null,
                        'rubrik'            => null,
                        'rubrik_deskriptor' => [
                            '1' => 'Tidak Melampaui — memenuhi ketentuan dasar kriteria butir ini.',
                            '2' => 'Melampaui — memenuhi seluruh aspek/unsur tambahan sesuai kolom "Melampaui" pada acuan resmi.',
                        ],
                        'urutan' => $butir,
                    ]
                );
                $n++;
            }
            $this->command?->info("LAMGAMA resmi: {$n} butir di-upsert pada 6 kriteria.");

            // Arahkan prodi Rumpun Ilmu Agama yang masih memakai instrumen generik ke LAMGAMA.
            $pindah = ProgramStudi::whereIn('id', self::prodiRumpunAgama())->update(['akreditasi_instrument_id' => $inst->id]);
            $this->command?->info("{$pindah} program studi rumpun ilmu agama diarahkan ke instrumen LAMGAMA.");
        });
    }

    /** Prodi di Fakultas Syariah (rumpun ilmu agama) — unit_kerja_id 18 (HES). Tambah di sini bila ada prodi agama lain. */
    private static function prodiRumpunAgama(): array
    {
        return ProgramStudi::where('unit_kerja_id', 18)->pluck('id')->all();
    }

    private static function kriteria(): array
    {
        return [
            'Diferensiasi Misi',
            'Akuntabilitas',
            'Budaya Mutu',
            'Relevansi Pendidikan',
            'Relevansi Penelitian',
            'Relevansi Pengabdian kepada Masyarakat',
        ];
    }

    /**
     * Baris: [kriteria(1-6), no_butir(1-62), sasaran(Masukan|Proses|Luaran|Dampak), nama/indikator, syarat_perlu].
     * `nama` = label "Indikator" resmi (ringkas); uraian "Deskripsi Kriteria" lengkap (sub-aspek
     * bernomor) ada di dokumen sumber, tidak diketik ulang penuh di sini — rujuk PDF asli saat asesmen.
     */
    private static function butir(): array
    {
        return [
            // ── KRITERIA 1: DIFERENSIASI MISI ──
            [1, 1, 'Masukan', 'Misi dan visi yang memayungi visi keilmuan Program Studi yang disertai substansi keagamaan sebagai keunggulan/penciri dijalankan secara konsisten.', false],
            [1, 2, 'Proses', 'Pelaksanaan dan pengembangan program pendidikan dan pembelajaran secara efektif dan efisien untuk tercapainya visi, misi, dan tujuan.', false],
            [1, 3, 'Luaran', 'Evaluasi ketercapaian tujuan Program Studi yang diakreditasi.', false],
            [1, 4, 'Dampak', 'Pengakuan dan apresiasi dari masyarakat/DUDIKA atas keunggulan Program Studi yang diselenggarakan.', true],

            // ── KRITERIA 2: AKUNTABILITAS ──
            [2, 5, 'Masukan', 'Tata pamong dan tata kelola: dokumen struktur organisasi dan tata kerja serta tugas pokok dan fungsi serta ketetapan formalnya.', false],
            [2, 6, 'Masukan', 'Sistem tata pamong sesuai konteks institusi untuk menjamin akuntabilitas, keberlanjutan, transparan, dan mitigasi potensi risiko.', false],
            [2, 7, 'Masukan', 'Sistem pengelolaan data dan informasi berbasis Teknologi Informasi dan Komunikasi (TIK).', false],
            [2, 8, 'Masukan', 'Dokumen formal pelaksanaan kerjasama Tridharma Perguruan Tinggi.', false],
            [2, 9, 'Masukan', 'UPPS dan Program Studi memiliki bukti efektivitas dari kepemimpinan operasional, organisasi dan publik.', false],
            [2, 10, 'Proses', 'Praktik baik perwujudan Good University Governance (GUG) termasuk penanggulangan dan penindakan terhadap kekerasan seksual, perundungan, dan intoleransi.', false],
            [2, 11, 'Proses', 'Ketersediaan kebijakan dokumen formal prosedur serta perangkat pendukung keamanan, kenyamanan, dan kesejahteraan hidup sivitas akademika di UPPS serta bukti keberfungsiannya.', false],
            [2, 12, 'Proses', 'Keberfungsian sistem tata pengelolaan fungsional dan operasional perguruan tinggi.', false],
            [2, 13, 'Proses', 'Pelaksanaan Kerjasama Tridharma Perguruan Tinggi.', false],
            [2, 14, 'Proses', 'Suasana akademik UPPS.', false],
            [2, 15, 'Proses', 'Ketersediaan dokumen kebijakan dan pedoman penerimaan mahasiswa baru.', false],
            [2, 16, 'Proses', 'Sistem pengelolaan dan pelayanan kepada mahasiswa baru.', false],
            [2, 17, 'Proses', 'Tersedianya dokumen formal yang mengatur mengenai layanan yang berintegritas (bersih dan profesional) serta bukti keterlaksanaannya.', false],
            [2, 18, 'Luaran', 'Tingkat kepuasan pemangku kepentingan terhadap tata pamong dan pengelolaan organisasi di UPPS.', false],
            [2, 19, 'Dampak', 'Terwujudnya layanan yang berintegritas (bersih dan profesional) serta bukti sahih yang mendukungnya secara konsisten.', false],

            // ── KRITERIA 3: BUDAYA MUTU ──
            [3, 20, 'Masukan', 'Perangkat Sistem Penjaminan Mutu Internal (SPMI) dan Implementasi Siklus Penetapan, Pelaksanaan, Evaluasi, Pengendalian, dan Peningkatan (PPEPP).', true],
            [3, 21, 'Proses', 'Sistem Penjaminan Mutu Internal (SPMI) melalui siklus PPEPP pada implementasi kurikulum.', true],
            [3, 22, 'Luaran', 'Sistem pelaporan implementasi dan luaran SPMI berisi hasil asesmen ketercapaian target kinerja Program Studi dan data/informasi yang tervalidasi pada PD Dikti.', false],
            [3, 23, 'Dampak', 'Pengakuan atas efektivitas implementasi SPMI di Program Studi.', true],

            // ── KRITERIA 4: RELEVANSI PENDIDIKAN ──
            [4, 24, 'Masukan', 'Kelengkapan Dokumen Kurikulum.', true],
            [4, 25, 'Masukan', 'Kecukupan Dosen Penghitung Rasio (DPR).', false],
            [4, 26, 'Masukan', 'Rasio DPR terhadap mahasiswa aktif.', true],
            [4, 27, 'Masukan', 'Kompetensi dan Kualifikasi DPR.', false],
            [4, 28, 'Masukan', 'Persentase jabatan akademik DPR pada Program Studi (PDJA).', true],
            [4, 29, 'Masukan', 'Beban Kerja DPR.', false],
            [4, 30, 'Masukan', 'Dosen Tidak Tetap (PDTT) yang relevan dengan Program Studi.', false],
            [4, 31, 'Masukan', 'Kecukupan Tenaga Kependidikan.', false],
            [4, 32, 'Masukan', 'Kecukupan & Akses Sarana dan Prasarana.', true],
            [4, 33, 'Masukan', 'Implementasi Sistem K3 (Keamanan, Keselamatan dan Kesehatan).', false],
            [4, 34, 'Masukan', 'Pembiayaan pendidikan untuk mencapai Standar Kompetensi Lulusan (SKL).', false],
            [4, 35, 'Masukan', 'Sistem Teknologi, Informasi, dan Komunikasi (TIK) Pendukung Penyelenggaraan Pendidikan.', false],
            [4, 36, 'Proses', 'Penetapan standar proses pembelajaran.', false],
            [4, 37, 'Proses', 'Fleksibilitas Proses Pembelajaran.', false],
            [4, 38, 'Proses', 'Penerapan Standar Penilaian hasil belajar mahasiswa untuk mencapai SKL.', false],
            [4, 39, 'Proses', 'Pelaksanaan praktikum keagamaan atau bentuk lainnya yang relevan dengan bidang keilmuan Program Studi.', false],
            [4, 40, 'Luaran', 'Efektivitas Kinerja Program Studi (penyelesaian studi lulusan dan prestasi mahasiswa).', true],
            [4, 41, 'Luaran', 'Pengukuran dan evaluasi Capaian Pembelajaran Lulusan (CPL).', false],
            [4, 42, 'Dampak', 'Pengakuan dan Apresiasi Kompetensi Lulusan.', false],
            [4, 43, 'Dampak', 'Kepuasan Pengguna Lulusan dan Tindak Lanjut.', false],
            [4, 44, 'Dampak', 'Tren Daya Tarik Program Studi dan Keterserapan Lulusan.', true],

            // ── KRITERIA 5: RELEVANSI PENELITIAN ──
            [5, 45, 'Masukan', 'Standar Masukan Penelitian.', false],
            [5, 46, 'Masukan', 'Penggunaan TIK dalam Penelitian.', false],
            [5, 47, 'Proses', 'Proses dan Pengelolaan Penelitian.', false],
            [5, 48, 'Proses', 'Pelaksanaan Penelitian.', false],
            [5, 49, 'Proses', 'Penelitian DPR yang menjadi rujukan tema skripsi mahasiswa.', false],
            [5, 50, 'Luaran', 'Luaran penelitian DPR dan/atau bersama mahasiswa yang mengadopsi lisensi terbuka.', false],
            [5, 51, 'Luaran', 'Mutu, relevansi, dan kemanfaatan hasil penelitian.', false],
            [5, 52, 'Luaran', 'Hasil-hasil penelitian atau PkM bidang keilmuan Program Studi diintegrasikan ke dalam pembelajaran.', false],
            [5, 53, 'Luaran', 'Luaran Penelitian DPR dalam bentuk Publikasi Ilmiah.', true],
            [5, 54, 'Dampak', 'Perolehan dan analisis terhadap pengakuan yang diperoleh DPR dalam bidang penelitian.', false],
            [5, 55, 'Dampak', 'Artikel karya ilmiah mahasiswa yang dihasilkan secara mandiri atau bersama DPR yang disitasi.', false],

            // ── KRITERIA 6: RELEVANSI PENGABDIAN KEPADA MASYARAKAT ──
            [6, 56, 'Masukan', 'Standar masukan Pengabdian kepada Masyarakat (PkM).', false],
            [6, 57, 'Masukan', 'Penggunaan TIK dalam PkM.', false],
            [6, 58, 'Proses', 'Proses dan pengelolaan PkM.', false],
            [6, 59, 'Proses', 'Pelaksanaan PkM oleh Dosen bersama mahasiswa.', false],
            [6, 60, 'Luaran', 'Luaran PkM DPR dan/atau bersama mahasiswa yang mengadopsi lisensi terbuka.', false],
            [6, 61, 'Dampak', 'Pengakuan kepakaran profesional DPR dalam bidang PkM baik secara individu maupun lembaga dari masyarakat/DUDIKA.', false],
            [6, 62, 'Dampak', 'Karya PkM mahasiswa yang dihasilkan secara mandiri atau bersama DPR.', false],
        ];
    }
}
