<?php

namespace App\Services\Lkps;

use App\Models\InstitusiProfil;
use App\Models\LkpsMetric;
use App\Models\LkpsMetricValue;
use App\Models\PrestasiMahasiswa;
use App\Models\ProgramStudi;
use App\Models\TahunAkademik;
use App\Models\TracerAlumni;
use App\Models\TracerKepuasanPengguna;
use App\Services\Pddikti\PddiktiSyncService;
use App\Services\Sister\SisterSyncService;

/**
 * Dokumen Kinerja Program Studi (DKPS) — format resmi LAMEMBA, Lampiran 4 Peraturan
 * LAMEMBA No. 2 Tahun 2025 (Instrumen Akreditasi Unggul), sumber: "DL-04 Panduan
 * Penyusunan Dokumen Kinerja Program Studi". 23 tabel resmi, dikelompokkan:
 * A. Sumber Daya Manusia (1-5), B. Keuangan (6), C. Luaran & Capaian Tridharma (7-23).
 *
 * AUTO (terisi dari data aplikasi) hanya utk tabel yg datanya benar-benar tersedia
 * granular per-lulusan/per-prodi (Tracer Alumni, Tracer Kepuasan Pengguna, LkpsMetricValue
 * mahasiswa aktif). Sisanya (profil dosen/tendik per-nama, keuangan, prestasi mahasiswa,
 * publikasi/luaran per-judul) MANUAL — aplikasi ini adalah sistem penjaminan mutu, bukan
 * SIAKAD/kepegawaian, sehingga tak menyimpan roster individual dosen/mahasiswa per mata
 * kuliah/bimbingan. Template kosong tetap disediakan sesuai kolom resmi agar bisa diisi
 * manual sebelum submit ke LAMEMBA.
 */
class LkpsExportService
{
    private ProgramStudi $prodi;
    private int $ts;
    private array $years;         // [TS-2, TS-1, TS]
    private array $yearsLulusan;  // [TS-4, TS-3, TS-2]
    private string $jenjang;      // s1|s2|s3|d3|d4 (dinormalisasi)
    private ?string $provinsiHome;
    private ?array $rosterMengajarCache = null;

    public function __construct(ProgramStudi $prodi, ?int $ts = null)
    {
        $this->prodi = $prodi;
        $taGenap = TahunAkademik::where('semester', 'genap')->orderByDesc('tahun_mulai')->pluck('tahun_mulai');
        $this->ts = $ts ?? (int) ($taGenap->first() ?? now()->year);
        $this->years = [$this->ts - 2, $this->ts - 1, $this->ts];
        $this->yearsLulusan = [$this->ts - 4, $this->ts - 3, $this->ts - 2];
        $this->jenjang = $this->normalisasiJenjang($prodi->jenjang);
        $this->provinsiHome = InstitusiProfil::query()->value('provinsi');
    }

    public function ts(): int { return $this->ts; }
    public function tsLabel(int $y): string { return $y . '/' . ($y + 1); }
    public function prodi(): ProgramStudi { return $this->prodi; }

    private function normalisasiJenjang(?string $j): string
    {
        $j = mb_strtolower((string) $j);
        return match (true) {
            str_contains($j, 's3') || str_contains($j, 'doktor') => 's3',
            str_contains($j, 's2') || str_contains($j, 'magister') => 's2',
            str_contains($j, 'd4') || str_contains($j, 'sarjana terapan') => 'd4',
            str_contains($j, 'd3') || str_contains($j, 'diploma') => 'd3',
            default => 's1',
        };
    }

    private function jenjangLabel(): string
    {
        return match ($this->jenjang) {
            's3' => 'Doktor', 's2' => 'Magister', 'd4' => 'Sarjana Terapan', 'd3' => 'Diploma Tiga',
            default => 'Sarjana',
        };
    }

    // ====================================================================
    //  META — daftar 23 tabel resmi DKPS LAMEMBA (Lampiran 4/2025)
    // ====================================================================
    public function tables(): array
    {
        [$mtSheet, $mtJudul] = $this->masaStudiMeta();

        $list = [
            ['t1', 'Tabel 1. Profil Dosen Berdasarkan Status Kepegawaian', 'PDDikti Feeder + SISTER', true],
            ['t2', 'Tabel 2. Profil Dosen Berdasarkan Latar Belakang Keahlian', 'SISTER', true],
            ['t3a', 'Tabel 3a. Profil Dosen Berdasarkan Kontribusi Intelektual (Pendidikan & Pengajaran)', 'PDDikti + SISTER (sebagian)', true],
            ['t3b', 'Tabel 3b. Profil Dosen Berdasarkan Kontribusi Intelektual (Penelitian & PkM)', 'Manual', false],
            ['t4', 'Tabel 4. Ekuivalensi Waktu Mengajar Penuh (EWMP)', 'Manual', false],
            ['t5', 'Tabel 5. Profil Tenaga Kependidikan', 'Manual (kepegawaian)', false],
            ['t6', 'Tabel 6. Profil Keuangan Program Studi yang Diakreditasi', 'Manual (keuangan)', false],
            ['t7', 'Tabel 7. Prestasi Akademik dan Non-Akademik Mahasiswa', 'SIAKAD', true],
            [$mtSheet, $mtJudul, 'Manual (PDDikti — rekap kohort)', false],
        ];

        // Tabel 12/13/14 (Waktu Tunggu) & 15/16/17 — hanya resmi utk D3/S1/Sarjana Terapan;
        // dokumen DKPS LAMEMBA tak punya varian S2/S3 utk keluarga tabel ini.
        if (in_array($this->jenjang, ['d3', 's1', 'd4'], true)) {
            [$wtSheet, $wtJudul] = $this->waktuTungguMeta();
            $list[] = [$wtSheet, $wtJudul, 'Tracer Study', true];
            $list[] = ['t15', 'Tabel 15. Kesesuaian Bidang Kerja Lulusan', 'Tracer Study', true];
            $list[] = ['t16', 'Tabel 16. Jangkauan Operasi Kerja Lulusan', 'Tracer Study (estimasi lokasi kerja)', true];
            $list[] = ['t17', 'Tabel 17. Kepuasan Pengguna', 'Tracer Study — Kepuasan Pengguna', true];
        }

        if (in_array($this->jenjang, ['s2', 's3'], true)) {
            $list[] = ['t18', 'Tabel 18. Publikasi Ilmiah Mahasiswa', 'Manual', false];
        }
        if (in_array($this->jenjang, ['d3', 'd4', 's2', 's3'], true) && $this->jenjang !== 's1') {
            $list[] = ['t19', 'Tabel 19. Pagelaran/Pameran/Presentasi/Publikasi Ilmiah Mahasiswa', 'Manual', false];
        }

        $list[] = ['t20', 'Tabel 20. Data Jumlah Mahasiswa Aktif', 'PDDikti/Feeder', true];
        $list[] = ['t21', 'Tabel 21. Produk/Jasa yang Dihasilkan Mahasiswa yang Diadopsi', 'Manual', false];
        $list[] = ['t22', 'Tabel 22. Luaran yang Dihasilkan Mahasiswa', 'Manual', false];
        $list[] = ['t23', 'Tabel 23. Luaran Penelitian/PkM yang Dihasilkan oleh Dosen', 'SISTER', true];

        return $list;
    }

    public function table(string $sheet): array
    {
        return match (true) {
            $sheet === 't1'  => $this->dataDosenKepegawaian(),
            $sheet === 't2'  => $this->dataDosenKeahlian(),
            $sheet === 't3a' => $this->dataDosenPendidikanPengajaran(),
            $sheet === 't3b' => $this->tpl('Tabel 3b. Profil Dosen — Penelitian dan PkM', ['No.', 'Nama Dosen', 'Judul Penelitian', 'Kerjasama Instansi (Penelitian)', 'Rekognisi Penelitian', 'Nama Kegiatan PkM', 'Kerjasama Instansi (PkM)', 'Rekognisi PkM']),
            $sheet === 't4'  => $this->tpl('Tabel 4. Ekuivalensi Waktu Mengajar Penuh (EWMP)', ['No.', 'Nama Dosen', 'Pembelajaran: PS Diakreditasi (sks)', 'Pembelajaran: PS Lain dalam PT (sks)', 'Pembelajaran: PS Lain luar PT (sks)', 'Penelitian (sks)', 'PkM (sks)', 'Tugas Tambahan/Penunjang (sks)', 'Jumlah (sks)', 'Rata-rata/Semester (sks)']),
            $sheet === 't5'  => $this->tpl('Tabel 5. Profil Tenaga Kependidikan', ['No.', 'Nama Tenaga Kependidikan', 'Status (Tetap/Tidak Tetap)', 'Jabatan', 'Pend. Diploma', 'Pend. Sarjana/Sarjana Terapan', 'Pend. Magister/Magister Terapan', 'Pend. Doktor/Doktor Terapan', 'Sertifikat Kompetensi/Profesi/Industri']),
            $sheet === 't6'  => $this->dataKeuangan(),
            $sheet === 't7'  => $this->dataPrestasiMahasiswa(),
            $sheet === 't8'  => $this->dataMasaStudi(8, 'Diploma Tiga', ['TS-4', 'TS-3', 'TS-2'], ['Akhir TS-4', 'Akhir TS-3', 'Akhir TS-2', 'Akhir TS-1', 'Akhir TS']),
            $sheet === 't9'  => $this->dataMasaStudi(9, 'Sarjana dan Sarjana Terapan', ['TS-6', 'TS-5', 'TS-4', 'TS-3'], ['Akhir TS-6', 'Akhir TS-5', 'Akhir TS-4', 'Akhir TS-3', 'Akhir TS-2', 'Akhir TS-1', 'Akhir TS']),
            $sheet === 't10' => $this->dataMasaStudi(10, 'Magister dan Magister Terapan', ['TS-3', 'TS-2', 'TS-1'], ['Akhir TS-3', 'Akhir TS-2', 'Akhir TS-1', 'Akhir TS']),
            $sheet === 't11' => $this->dataMasaStudi(11, 'Doktor dan Doktor Terapan', ['TS-6', 'TS-5', 'TS-4', 'TS-3', 'TS-2'], ['Akhir TS-6', 'Akhir TS-5', 'Akhir TS-4', 'Akhir TS-3', 'Akhir TS-2', 'Akhir TS-1', 'Akhir TS']),
            $sheet === 't12' => $this->dataWaktuTunggu(12, 'Diploma Tiga', ['WT < 3 bulan', '3 s.d. 6 bulan', 'WT > 6 bulan'], 3, 6),
            $sheet === 't13' => $this->dataWaktuTunggu(13, 'Sarjana', ['WT < 6 bulan', '6 s.d. 18 bulan', 'WT > 18 bulan'], 6, 18),
            $sheet === 't14' => $this->dataWaktuTunggu(14, 'Sarjana Terapan', ['WT < 3 bulan', '3 s.d. 6 bulan', 'WT > 6 bulan'], 3, 6),
            $sheet === 't15' => $this->dataKesesuaian(),
            $sheet === 't16' => $this->dataJangkauan(),
            $sheet === 't17' => $this->dataKepuasan(),
            $sheet === 't18' => $this->dataPublikasiMahasiswa(),
            $sheet === 't19' => $this->tpl('Tabel 19. Pagelaran/Pameran/Presentasi/Publikasi Ilmiah Mahasiswa', ['No.', 'Jenis', 'Jumlah Judul TS-2', 'Jumlah Judul TS-1', 'Jumlah Judul TS', 'Jumlah']),
            $sheet === 't20' => $this->dataMahasiswaAktif(),
            $sheet === 't21' => $this->tpl('Tabel 21. Produk/Jasa yang Dihasilkan Mahasiswa yang Diadopsi', ['No.', 'Nama Mahasiswa', 'Nama Produk/Jasa', 'Deskripsi Produk/Jasa', 'Tautan Bukti']),
            $sheet === 't22' => $this->tpl('Tabel 22. Luaran yang Dihasilkan Mahasiswa', ['Kategori', 'Judul Luaran', 'Jumlah', 'Tahun', 'Tautan Bukti']),
            $sheet === 't23' => $this->dataLuaranDosen(),
            default => $this->tpl('Tabel ' . $sheet, ['No.', 'Uraian']),
        };
    }

    private function masaStudiMeta(): array
    {
        return match ($this->jenjang) {
            'd3' => ['t8', 'Tabel 8. Masa Studi Lulusan Program Studi (Khusus Program Diploma Tiga)'],
            's2' => ['t10', 'Tabel 10. Masa Studi Lulusan Program Studi (Khusus Program Magister dan Magister Terapan)'],
            's3' => ['t11', 'Tabel 11. Masa Studi Lulusan Program Studi (Khusus Program Doktor dan Doktor Terapan)'],
            default => ['t9', 'Tabel 9. Masa Studi Lulusan Program Studi (Khusus Program Sarjana dan Sarjana Terapan)'],
        };
    }

    private function waktuTungguMeta(): array
    {
        return match ($this->jenjang) {
            'd3' => ['t12', 'Tabel 12. Waktu Tunggu Lulusan (Khusus Program Diploma Tiga)'],
            'd4' => ['t14', 'Tabel 14. Waktu Tunggu Lulusan (Khusus Program Sarjana Terapan)'],
            default => ['t13', 'Tabel 13. Waktu Tunggu Lulusan (Khusus Program Sarjana)'],
        };
    }

    /** Template kosong (tabel manual) — header resmi + 5 baris kosong siap isi. */
    private function tpl(string $title, array $cols): array
    {
        return ['title' => $title, 'auto' => false, 'sumber' => 'Input manual', 'cols' => $cols, 'rows' => [], 'total' => null];
    }

    // ---- Tabel 6: Keuangan (murni template — tak ada model keuangan prodi di aplikasi) ----
    private function dataKeuangan(): array
    {
        $lbl3 = array_map(fn ($y) => 'TS' . ($y === $this->ts ? '' : '-' . ($this->ts - $y)) . ' (' . $this->tsLabel($y) . ')', $this->years);
        $jenis = [
            'Pendapatan — a) Pemerintah', 'Pendapatan — b) Mahasiswa', 'Pendapatan — c) Kegiatan Profesional', 'Pendapatan — d) Sumber Lainnya', 'Jumlah Pendapatan',
            'Biaya Operasional — a) Dosen (Gaji, Honor)', 'Biaya Operasional — b) Tenaga Kependidikan (Gaji, Honor)', 'Biaya Operasional — c) Pembelajaran (Bahan & Peralatan)', 'Biaya Operasional — d) Tidak Langsung', 'Biaya Operasional Kemahasiswaan', 'Jumlah Biaya Operasional',
            'Biaya Penelitian', 'Biaya PkM', 'Biaya Investasi SDM', 'Biaya Investasi Sarana', 'Biaya Investasi Prasarana', 'Jumlah Investasi',
        ];
        $rows = [];
        foreach ($jenis as $i => $j) {
            $rows[] = array_merge([$i + 1, $j], array_fill(0, 4, ''), array_fill(0, 3, ''));
        }
        return [
            'title' => 'Tabel 6. Profil Keuangan Program Studi yang Diakreditasi', 'auto' => false,
            'sumber' => 'Input manual (data keuangan tak tersedia di aplikasi SPMI)',
            'cols' => array_merge(['No.', 'Jenis Sumber/Penggunaan'], $lbl3, ['Rata-rata (Juta Rp)'], ['Program Studi Diakreditasi (%) TS-2', '(%) TS-1', '(%) TS']),
            'rows' => $rows, 'total' => null,
        ];
    }

    /**
     * Tabel 7: Prestasi Akademik & Non-Akademik Mahasiswa (AUTO dari SIAKAD, disinkron
     * ke tabel lokal prestasi_mahasiswas — lihat SiakadPrestasiSyncService). Dibatasi
     * jendela TS-2 s.d. TS (konsisten dgn tabel lain); catatan tanpa tahun (legacy,
     * belum pernah direkam tahunnya) SENGAJA tak masuk jendela ini — itu bukan hilang,
     * cuma tak bisa ditaruh di tahun tertentu.
     */
    private function dataPrestasiMahasiswa(): array
    {
        $cols = ['No.', 'Nama Mahasiswa', 'Nama Kegiatan', 'Akademik/Non-Akademik', 'Tahun Perolehan', 'Tingkat: Lokal/Wilayah', 'Tingkat: Nasional', 'Tingkat: Internasional', 'Prestasi yang Dicapai', 'Tautan Bukti'];
        $sumber = 'SIAKAD (menu Rekognisi Prestasi, disetujui) — bukti disalin ke Pusat Arsip, jendela TS-2 s.d. TS';

        $recs = PrestasiMahasiswa::where('program_studi_id', $this->prodi->id)
            ->whereIn('tahun', $this->years)
            ->with('documents')
            ->orderBy('tahun')->orderBy('kegiatan')
            ->get();

        $rows = [];
        foreach ($recs as $i => $r) {
            $tingkat = mb_strtolower((string) $r->tingkat);
            $buktiLinks = $r->documents->map(fn ($d) => route('dokumen.preview', $d->id))->implode('; ');

            $rows[] = [
                $i + 1, $r->nama, $r->kegiatan, $r->kategori, $r->tahun,
                str_contains($tingkat, 'lokal') || str_contains($tingkat, 'wilayah') ? 'V' : '',
                $tingkat === 'nasional' ? 'V' : '',
                str_contains($tingkat, 'internasional') ? 'V' : '',
                $r->peringkat, $buktiLinks,
            ];
        }

        return ['title' => 'Tabel 7. Prestasi Akademik dan Non-Akademik Mahasiswa', 'auto' => true, 'sumber' => $sumber, 'cols' => $cols, 'rows' => $rows, 'total' => null];
    }

    /** Tabel 8-11: Masa Studi Lulusan — perlu data kohort per-mahasiswa yang tak dilacak aplikasi ini → template dgn baris Tahun Masuk terisi. */
    private function dataMasaStudi(int $nomor, string $label, array $tahunMasukRows, array $kolomLulus): array
    {
        $cols = array_merge(['Tahun Masuk', 'Jumlah Mhs Diterima'], $kolomLulus, ['Jumlah Lulusan s.d. Akhir TS', 'Rata-rata Masa Studi']);
        $rows = [];
        foreach ($tahunMasukRows as $tm) {
            $rows[] = array_merge([$tm], array_fill(0, count($cols) - 1, ''));
        }
        return [
            'title' => "Tabel {$nomor}. Masa Studi Lulusan Program Studi (Khusus Program {$label})", 'auto' => false,
            'sumber' => 'Input manual (rekap kohort PDDikti)', 'cols' => $cols, 'rows' => $rows, 'total' => null,
        ];
    }

    // ---- Tabel 12/13/14: Waktu Tunggu Lulusan (AUTO dari Tracer Alumni) ----
    private function dataWaktuTunggu(int $nomor, string $label, array $bucketLabels, int $b1, int $b2): array
    {
        $rows = [];
        foreach ($this->yearsLulusan as $y) {
            $data = TracerAlumni::where('program_studi_id', $this->prodi->id)
                ->where('tahun_lulus', $y)
                ->get(['masa_tunggu_bulan', 'status_pekerjaan']);
            $terlacak = $data->count();
            $lulusan = $terlacak; // hanya lulusan terlacak yg tercatat di aplikasi
            $b = [0, 0, 0];
            foreach ($data as $d) {
                $mt = (float) $d->masa_tunggu_bulan;
                if ($mt < $b1) $b[0]++;
                elseif ($mt <= $b2) $b[1]++;
                else $b[2]++;
            }
            $rows[] = ['TS-' . ($this->ts - $y), $lulusan, $terlacak, $b[0], $b[1], $b[2]];
        }
        return [
            'title' => "Tabel {$nomor}. Waktu Tunggu Lulusan (Khusus Program {$label})", 'auto' => true, 'sumber' => 'Tracer Study',
            'cols' => array_merge(['Tahun Lulus', 'Jumlah Lulusan', 'Jumlah Terlacak'], $bucketLabels),
            'rows' => $rows, 'total' => null,
        ];
    }

    // ---- Tabel 15: Kesesuaian Bidang Kerja (AUTO) ----
    private function dataKesesuaian(): array
    {
        $sesuaiSet = ['sangat_sesuai', 'sesuai'];
        $rows = [];
        foreach ($this->yearsLulusan as $y) {
            $data = TracerAlumni::where('program_studi_id', $this->prodi->id)->where('tahun_lulus', $y)
                ->get(['kesesuaian_bidang']);
            $terlacak = $data->count();
            $sesuai = $data->filter(fn ($d) => in_array($d->kesesuaian_bidang, $sesuaiSet, true))->count();
            $rows[] = ['TS-' . ($this->ts - $y), $terlacak, $terlacak, $terlacak - $sesuai, $sesuai];
        }
        return [
            'title' => 'Tabel 15. Kesesuaian Bidang Kerja Lulusan', 'auto' => true, 'sumber' => 'Tracer Study',
            'cols' => ['Tahun Lulus', 'Jumlah Lulusan', 'Jumlah Terlacak', 'Tidak Sesuai', 'Sesuai'],
            'rows' => $rows, 'total' => null,
        ];
    }

    // ---- Tabel 16: Jangkauan Operasi Kerja (AUTO, estimasi dari lokasi kerja tracer) ----
    private function dataJangkauan(): array
    {
        $rows = [];
        foreach ($this->yearsLulusan as $y) {
            $data = TracerAlumni::where('program_studi_id', $this->prodi->id)->where('tahun_lulus', $y)
                ->whereIn('status_pekerjaan', ['bekerja', 'wirausaha'])
                ->get(['negara_kerja', 'provinsi_kerja']);
            $terlacak = $data->count();
            $b = [0, 0, 0]; // lokal, nasional, multinasional
            foreach ($data as $d) {
                $negara = mb_strtolower(trim((string) $d->negara_kerja));
                if ($negara !== '' && !str_contains($negara, 'indonesia')) { $b[2]++; continue; }
                $prov = mb_strtolower(trim((string) $d->provinsi_kerja));
                $home = mb_strtolower(trim((string) $this->provinsiHome));
                if ($prov !== '' && $home !== '' && $prov !== $home) { $b[1]++; continue; }
                $b[0]++;
            }
            $rows[] = ['TS-' . ($this->ts - $y), $terlacak, $terlacak, $b[0], $b[1], $b[2]];
        }
        return [
            'title' => 'Tabel 16. Jangkauan Operasi Kerja Lulusan', 'auto' => true,
            'sumber' => 'Tracer Study — estimasi dari provinsi/negara kerja (status berizin wirausaha tak dilacak sistem, mohon periksa ulang sebelum submit)',
            'cols' => ['Tahun Lulus', 'Jumlah Lulusan', 'Jumlah Terlacak', 'Lokal/Wilayah/Berwirausaha tdk Berizin', 'Nasional/Berwirausaha Berizin', 'Multinasional/Internasional'],
            'rows' => $rows, 'total' => null,
        ];
    }

    // ---- Tabel 17: Kepuasan Pengguna (AUTO, banding sesuai konvensi app: >=4.2 Sangat Baik / >=3.4 Baik / >=2.6 Cukup / else Kurang, skala 1-5) ----
    private function dataKepuasan(): array
    {
        $aspek = [
            'nilai_etika' => 'Etika',
            'nilai_keahlian_bidang' => 'Keahlian pada bidang ilmu (kompetensi utama)',
            'nilai_bahasa_asing' => 'Kemampuan berbahasa asing',
            'nilai_penggunaan_teknologi' => 'Penggunaan teknologi informasi',
            'nilai_komunikasi' => 'Kemampuan berkomunikasi',
            'nilai_kerjasama_tim' => 'Kerjasama tim',
            'nilai_pengembangan_diri' => 'Pengembangan diri',
        ];
        $alumniIds = TracerAlumni::where('program_studi_id', $this->prodi->id)->pluck('id');
        $penilaian = TracerKepuasanPengguna::whereIn('tracer_alumni_id', $alumniIds)->get(array_keys($aspek));

        $band = function (?float $v): ?int {
            if ($v === null) return null;
            return match (true) {
                $v >= 4.2 => 0, $v >= 3.4 => 1, $v >= 2.6 => 2, default => 3,
            };
        };
        $rows = [];
        $i = 0;
        foreach ($aspek as $field => $label) {
            $i++;
            $n = 0; $count = [0, 0, 0, 0];
            foreach ($penilaian as $p) {
                $idx = $band($p->{$field} !== null ? (float) $p->{$field} : null);
                if ($idx === null) continue;
                $n++; $count[$idx]++;
            }
            $pct = fn ($c) => $n > 0 ? round($c / $n * 100, 1) . '%' : '0%';
            $rows[] = [$i, $label, $pct($count[0]), $pct($count[1]), $pct($count[2]), $pct($count[3])];
        }
        return [
            'title' => 'Tabel 17. Kepuasan Pengguna', 'auto' => true, 'sumber' => 'Tracer Study — Kepuasan Pengguna',
            'cols' => ['No.', 'Jenis Kemampuan', 'Sangat Baik', 'Baik', 'Cukup', 'Kurang'],
            'rows' => $rows, 'total' => null,
        ];
    }

    private function dataPublikasiMahasiswa(): array
    {
        $jenis = [
            'Jurnal nasional tidak terakreditasi', 'Jurnal nasional terakreditasi', 'Jurnal internasional', 'Jurnal internasional bereputasi',
            'Seminar wilayah/lokal/perguruan tinggi', 'Seminar nasional', 'Seminar nasional terindeks', 'Seminar internasional', 'Seminar internasional terindeks',
            'Tulisan di media massa wilayah', 'Tulisan di media massa nasional', 'Tulisan di media massa internasional',
        ];
        $rows = [];
        foreach ($jenis as $i => $j) $rows[] = [$i + 1, $j, '', '', '', ''];
        return [
            'title' => 'Tabel 18. Publikasi Ilmiah Mahasiswa (Khusus Program Magister dan Doktor)', 'auto' => false,
            'sumber' => 'Input manual', 'cols' => ['No.', 'Media Publikasi', 'TS-2', 'TS-1', 'TS', 'Jumlah'],
            'rows' => $rows, 'total' => null,
        ];
    }

    // ---- Tabel 20: Jumlah Mahasiswa Aktif (AUTO dari LkpsMetricValue JML_MHS_AKTIF, ganjil+genap TS) ----
    private function dataMahasiswaAktif(): array
    {
        $metricId = LkpsMetric::where('kode', 'JML_MHS_AKTIF')->value('id');
        $rows = [];
        foreach (['ganjil', 'genap'] as $sem) {
            $taId = TahunAkademik::where('tahun_mulai', $this->ts)->where('semester', $sem)->value('id');
            $nilai = ($metricId && $taId)
                ? (float) LkpsMetricValue::where('lkps_metric_id', $metricId)
                    ->where('program_studi_id', $this->prodi->id)->where('tahun_akademik_id', $taId)->value('nilai')
                : null;
            $rows[] = [ucfirst($sem), $nilai !== null ? (int) $nilai : '', ''];
        }
        return [
            'title' => 'Tabel 20. Data Jumlah Mahasiswa Aktif', 'auto' => true, 'sumber' => 'PDDikti/Feeder',
            'cols' => ['TS', 'Jumlah Mahasiswa Aktif', 'Jumlah Mahasiswa PD-Dikti (verifikasi manual)'],
            'rows' => $rows, 'total' => null,
        ];
    }

    /**
     * Bungkus tabel yang datanya ditarik live dari PDDikti/SISTER: aman dari
     * hiccup jaringan/timeout sesaat (mis. "Periksa Koneksi Internet Anda" dari
     * Feeder) — kalau gagal, tabel tetap tampil kosong dgn catatan, bukan bikin
     * seluruh dokumen DKPS gagal ter-generate.
     */
    private function autoTableAman(string $title, string $sumber, array $cols, \Closure $buildRows): array
    {
        if (empty($this->prodi->id_prodi_pddikti)) {
            return ['title' => $title, 'auto' => true, 'sumber' => $sumber . ' — prodi belum terhubung id_prodi_pddikti', 'cols' => $cols, 'rows' => [], 'total' => null];
        }
        try {
            $rows = $buildRows();
        } catch (\Throwable $e) {
            return ['title' => $title, 'auto' => true, 'sumber' => $sumber . ' — gagal tarik data live (' . $e->getMessage() . '); coba unduh ulang', 'cols' => $cols, 'rows' => [], 'total' => null];
        }
        return ['title' => $title, 'auto' => true, 'sumber' => $sumber, 'cols' => $cols, 'rows' => $rows, 'total' => null];
    }

    /**
     * DTPS yang MENGAJAR pada TS ini (dari GetListKelasKuliah) — bukan cuma dosen
     * homebase. Ini definisi resmi dipakai PDDikti sendiri utk "Dosen Penghitung
     * Rasio": dosen homebase prodi lain yang mengajar/menguji di prodi ini tetap
     * terhitung; dosen homebase prodi ini yang tak mengajar apa pun tak terhitung.
     * Di-memoize karena dipakai bersama Tabel 1, 2, 3a (hindari tarik data 2x).
     */
    private function rosterMengajar(): array
    {
        return $this->rosterMengajarCache ??= app(PddiktiSyncService::class)->detailDosenMengajar($this->prodi->id_prodi_pddikti, $this->ts);
    }

    // ---- Tabel 1: Profil Dosen Berdasarkan Status Kepegawaian (AUTO: PDDikti [dosen MENGAJAR] + SISTER) ----
    private function dataDosenKepegawaian(): array
    {
        $cols = ['No.', 'Nama Dosen', 'Status (Tetap/Tidak Tetap)', 'NIDN/NIDK', 'Jabatan Akademik', 'Akademisi/Praktisi', 'Perusahaan/Industri'];
        return $this->autoTableAman(
            'Tabel 1. Profil Dosen Berdasarkan Status Kepegawaian',
            'PDDikti Feeder (DTPS yang mengajar via GetListKelasKuliah) + SISTER (jabatan akademik)',
            $cols,
            function () {
                $roster = $this->rosterMengajar();
                $dosenList = collect($roster)->map(fn ($d) => ['nidn' => $d['nidn']]);
                $jabatanByNidn = collect(app(SisterSyncService::class)->detailJabatan($this->prodi, (string) $this->ts, $dosenList))->keyBy('nidn');

                $rows = [];
                foreach ($roster as $i => $d) {
                    $jab = $jabatanByNidn->get($d['nidn']);
                    $rows[] = [$i + 1, $d['nama'], $d['status'], $d['nidn'], $jab['jabatan'] ?? '', 'Akademisi', ''];
                }
                return $rows;
            }
        );
    }

    // ---- Tabel 2: Profil Dosen Berdasarkan Latar Belakang Keahlian (AUTO: SISTER) ----
    private function dataDosenKeahlian(): array
    {
        $cols = ['No.', 'Nama Dosen', 'Pend. Pascasarjana: Magister/Sp', 'Pend. Pascasarjana: Doktor/Sp', 'Bidang Keahlian', 'Sertifikat Pendidik Profesional', 'Sertifikat Kompetensi/Profesi/Industri'];
        return $this->autoTableAman(
            'Tabel 2. Profil Dosen Berdasarkan Latar Belakang Keahlian',
            'SISTER (pendidikan formal & sertifikasi dosen)',
            $cols,
            function () {
                $dosenList = collect($this->rosterMengajar())->map(fn ($d) => ['nidn' => $d['nidn']]);
                $pendidikan = app(SisterSyncService::class)->detailPendidikanLengkap($this->prodi, (string) $this->ts, $dosenList);
                $serdosByNidn = collect(app(SisterSyncService::class)->detailSerdos($this->prodi, (string) $this->ts, $dosenList))->keyBy('nidn');

                $fmt = fn (?array $p) => $p ? trim($p['gelar'] . ' — ' . $p['pt'], ' —') : '';
                $rows = [];
                foreach ($pendidikan as $i => $d) {
                    $serdos = $serdosByNidn->get($d['nidn']);
                    $bidang = $d['doktor']['bidang'] ?? $d['magister']['bidang'] ?? '';
                    $sertifikatPendidik = $serdos ? ($serdos['serdos'] . ($serdos['tahun'] !== '-' ? " ({$serdos['tahun']})" : '')) : '';
                    $rows[] = [$i + 1, $d['dosen'], $fmt($d['magister']), $fmt($d['doktor']), $bidang, $sertifikatPendidik, ''];
                }
                return $rows;
            }
        );
    }

    /** Jenis bimbingan Tugas Akhir per jenjang, dicocokkan substring case-insensitive ke `jenis_bimbingan` SISTER. */
    private function jenisTaUntukJenjang(): string
    {
        return match ($this->jenjang) {
            's2' => 'tesis', 's3' => 'disertasi', 'd3' => 'tugas akhir', default => 'skripsi',
        };
    }

    // ---- Tabel 3a: Profil Dosen — Pendidikan & Pengajaran (AUTO SEBAGIAN: Bimbingan TA & Bahan Ajar dari SISTER) ----
    private function dataDosenPendidikanPengajaran(): array
    {
        $cols = ['No.', 'Nama Dosen', 'MK Diampu pada PS Diakreditasi', 'MK Diampu pada PS Lain', 'Judul Bahan Ajar', 'Bimbingan TA TS-2', 'Bimbingan TA TS-1', 'Bimbingan TA TS', 'Rata-rata', 'Bimbingan PS Lain TS-2', 'Bimbingan PS Lain TS-1', 'Bimbingan PS Lain TS', 'Rata-rata', 'Rata2 Bimbingan/Semester', 'Rekognisi Pendidikan'];
        return $this->autoTableAman(
            'Tabel 3a. Profil Dosen Berdasarkan Kontribusi Intelektual (Pendidikan & Pengajaran)',
            'PDDikti (DTPS mengajar & MK diampu via GetListKelasKuliah) + SISTER (Bimbingan TA & Bahan Ajar) — Rekognisi tetap manual',
            $cols,
            function () {
                $roster = $this->rosterMengajar();
                $dosenList = collect($roster)->map(fn ($d) => ['nidn' => $d['nidn']]);
                $svc = app(SisterSyncService::class);
                $bimbinganByNidn = collect($svc->detailBimbinganTa($this->prodi, $this->years, $this->jenisTaUntukJenjang(), (string) $this->ts, $dosenList))->keyBy('nidn');
                $bahanAjarByNidn = collect($svc->detailBahanAjar($this->prodi, (string) $this->ts, $dosenList))->keyBy('nidn');

                [$y2, $y1, $y0] = $this->years;
                $rows = [];
                foreach ($roster as $i => $d) {
                    $nidn = $d['nidn'];
                    $b = $bimbinganByNidn->get($nidn);
                    $ba = $bahanAjarByNidn->get($nidn);

                    $ini = $b ? [$b['iniProdi'][$y2] ?? 0, $b['iniProdi'][$y1] ?? 0, $b['iniProdi'][$y0] ?? 0] : [0, 0, 0];
                    $lain = $b ? [$b['psLain'][$y2] ?? 0, $b['psLain'][$y1] ?? 0, $b['psLain'][$y0] ?? 0] : [0, 0, 0];
                    $rataIni = round(array_sum($ini) / 3, 1);
                    $rataLain = round(array_sum($lain) / 3, 1);
                    $rataSemester = round((array_sum($ini) + array_sum($lain)) / 6, 1);

                    $rows[] = [
                        $i + 1, $d['nama'], implode('; ', $d['mkIniProdi']), implode('; ', $d['mkLainProdi']), $ba ? implode('; ', $ba['judul']) : '',
                        $ini[0], $ini[1], $ini[2], $rataIni,
                        $lain[0], $lain[1], $lain[2], $rataLain,
                        $rataSemester, '',
                    ];
                }
                return $rows;
            }
        );
    }

    // ---- Tabel 23: Luaran Penelitian/PkM Dosen (AUTO: SISTER, difilter jendela TS-2..TS) ----
    private function dataLuaranDosen(): array
    {
        $cols = ['No.', 'Luaran Penelitian dan PkM', 'Tahun (YYYY)', 'Keterangan', 'a) Perguruan Tinggi/b) Mandiri', 'Lembaga Dalam Negeri', 'Lembaga Luar Negeri'];
        return $this->autoTableAman(
            'Tabel 23. Luaran Penelitian/PkM yang Dihasilkan oleh Dosen',
            'SISTER (portofolio publikasi/penelitian/pengabdian dosen), jendela TS-2 s.d. TS — sumber pembiayaan tak tersedia di SISTER, mohon lengkapi manual',
            $cols,
            function () {
                $svc = app(SisterSyncService::class);
                $items = collect();
                foreach (['publikasi', 'penelitian', 'pengabdian'] as $path) {
                    $items = $items->concat($svc->detailPortofolio($this->prodi, $path, (string) $this->ts));
                }
                $items = $items->filter(fn ($it) => in_array((int) $it['tahun'], $this->years, true))
                    ->sortByDesc('tahun')->values();

                $rows = [];
                foreach ($items as $i => $it) {
                    $rows[] = [$i + 1, $it['judul'], $it['tahun'], $it['kategori'], '', '', ''];
                }
                return $rows;
            }
        );
    }
}
