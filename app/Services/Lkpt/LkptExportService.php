<?php

namespace App\Services\Lkpt;

use App\Models\LkpsMetric;
use App\Models\LkpsMetricValue;
use App\Models\ProgramStudi;
use App\Models\TahunAkademik;
use App\Models\TracerAlumni;
use App\Models\UnitKerja;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Laporan Kinerja Perguruan Tinggi (LKPT) — format BAN-PT IAPT 4.0.
 * Struktur/judul/kolom/total sesuai template resmi; ISI dari data aplikasi
 * (Feeder/SISTER/SPMB/Tracer). Setiap tabel diekspos sebagai struktur array
 * sehingga dipakai bersama oleh ekspor Excel dan dashboard LKPT.
 *
 * Struktur tabel: ['title','cols'=>[],'rows'=>[ list|['section'=>..] ],'total'=>[]|null,'auto'=>bool,'sumber'=>..]
 */
class LkptExportService
{
    private int $ts;
    private array $years;             // luaran: [TS-2, TS-1, TS]
    private array $yearsLulusan;      // tracer: [TS-4, TS-3, TS-2]
    private array $matrix = [];       // [kode][prodiId][tahun]=nilai
    private array $taByYear = [];

    public function __construct(?int $ts = null)
    {
        $this->taByYear = TahunAkademik::where('semester', 'genap')
            ->orderBy('tahun_mulai')->pluck('id', 'tahun_mulai')->toArray();
        $this->ts = $ts ?? (int) (collect(array_keys($this->taByYear))->max() ?: now()->year);
        $this->years = [$this->ts - 2, $this->ts - 1, $this->ts];
        $this->yearsLulusan = [$this->ts - 4, $this->ts - 3, $this->ts - 2];
        $this->preload();
    }

    public function ts(): int { return $this->ts; }
    public function tsLabel(int $y): string { return $y . '/' . ($y + 1); }

    private function preload(): void
    {
        $kodeById = LkpsMetric::pluck('kode', 'id');
        $yearByTaId = array_flip($this->taByYear);
        LkpsMetricValue::whereIn('tahun_akademik_id', array_values($this->taByYear))
            ->whereNotNull('program_studi_id')
            ->get(['lkps_metric_id', 'program_studi_id', 'tahun_akademik_id', 'nilai'])
            ->each(function ($v) use ($kodeById, $yearByTaId) {
                $kode = $kodeById[$v->lkps_metric_id] ?? null;
                $year = $yearByTaId[$v->tahun_akademik_id] ?? null;
                if ($kode && $year !== null) $this->matrix[$kode][$v->program_studi_id][$year] = (float) $v->nilai;
            });
    }

    private function val(string $kode, int $prodiId, int $year): float { return (float) ($this->matrix[$kode][$prodiId][$year] ?? 0); }
    private function totalInstitusi(string $kode, int $year): float { return array_sum(array_map(fn ($p) => $p[$year] ?? 0, $this->matrix[$kode] ?? [])); }
    private function totalFakultas(string $kode, array $ids, int $year): float { $t = 0; foreach ($ids as $id) $t += $this->val($kode, $id, $year); return $t; }

    private function kelJenjang(?string $j): string
    {
        $j = strtolower((string) $j);
        return match (true) {
            str_contains($j, 's3') || str_contains($j, 'doktor') => 'Doktor',
            str_contains($j, 's2') || str_contains($j, 'magister') => 'Magister',
            default => 'Sarjana',
        };
    }

    /** @return array{0:\Illuminate\Support\Collection,1:array<int,array<int,int>>} */
    private function fakultasMap(): array
    {
        $fakultas = UnitKerja::where('tipe_unit', 'fakultas')->orderBy('urutan')->get(['id', 'nama_unit']);
        $prodiByFak = [];
        foreach (ProgramStudi::with('unitKerja:id,parent_id')->get(['id', 'unit_kerja_id']) as $p) {
            if ($fakId = $p->unitKerja?->parent_id) $prodiByFak[$fakId][] = $p->id;
        }
        return [$fakultas, $prodiByFak];
    }

    // ====================================================================
    //  CHART (ringkas, untuk dashboard LKPT)
    // ====================================================================
    public function chartMahasiswaTren(): array
    {
        return array_map(fn ($y) => [
            'year'      => $this->tsLabel($y),
            'pendaftar' => (int) $this->totalInstitusi('JML_PENDAFTAR', $y),
            'diterima'  => (int) $this->totalInstitusi('JML_DITERIMA', $y),
            'aktif'     => (int) $this->totalInstitusi('JML_MHS_AKTIF', $y),
        ], $this->years);
    }

    public function chartRisetTren(): array
    {
        return array_map(fn ($y) => [
            'year'       => $this->tsLabel($y),
            'publikasi'  => (int) $this->totalInstitusi('JML_PUBLIKASI', $y),
            'penelitian' => (int) $this->totalInstitusi('JML_PENELITIAN', $y),
            'pkm'        => (int) $this->totalInstitusi('JML_PKM', $y),
        ], $this->years);
    }

    public function chartPerFakultas(): array
    {
        [$fak, $byFak] = $this->fakultasMap();
        $out = [];
        foreach ($fak as $f) {
            $ids = $byFak[$f->id] ?? [];
            $out[] = [
                'fakultas'  => $f->nama_unit,
                'dosen'     => (int) $this->totalFakultas('JML_DOSEN_TETAP', $ids, $this->ts),
                'mahasiswa' => (int) $this->totalFakultas('JML_MHS_AKTIF', $ids, $this->ts),
            ];
        }
        return $out;
    }

    public function chartProfilDosen(): array
    {
        $tetap = (int) $this->totalInstitusi('JML_DOSEN_TETAP', $this->ts);
        $pct = fn ($a) => $tetap > 0 ? round($a / $tetap * 100, 1) : 0;
        $s3 = (int) $this->totalInstitusi('JML_DOSEN_S3', $this->ts);
        $lk = (int) $this->totalInstitusi('JML_DOSEN_LEKTOR', $this->ts);
        $sd = (int) $this->totalInstitusi('JML_DOSEN_SERDOS', $this->ts);
        return ['tetap' => $tetap, 'items' => [
            ['label' => 'Doktor (S3)', 'val' => $s3, 'pct' => $pct($s3), 'c' => '#16a34a'],
            ['label' => 'Lektor ke atas', 'val' => $lk, 'pct' => $pct($lk), 'c' => '#d97706'],
            ['label' => 'Serdos', 'val' => $sd, 'pct' => $pct($sd), 'c' => '#db2777'],
        ]];
    }

    // ====================================================================
    //  META — daftar 34 tabel (urutan resmi)
    // ====================================================================
    public function tables(): array
    {
        return [
            ['1a1', 'Tabel 1.a.1) Sertifikasi/Akreditasi Eksternal', 'Manual', false],
            ['1a2', 'Tabel 1.a.2) Akreditasi Internasional Program Studi', 'Manual', false],
            ['1a3', 'Tabel 1.a.3) Audit Eksternal Keuangan', 'Manual', false],
            ['1b', 'Tabel 1.b Akreditasi Program Studi', 'Manual', false],
            ['1c', 'Tabel 1.c Kerjasama Perguruan Tinggi', 'Manual', false],
            ['2a', 'Tabel 2.a Seleksi Mahasiswa Baru', 'SPMB + Feeder', true],
            ['2b', 'Tabel 2.b Mahasiswa Asing', 'Manual', false],
            ['3a1', 'Tabel 3.a.1) Kecukupan Dosen Perguruan Tinggi', 'Feeder/SISTER', true],
            ['3a2', 'Tabel 3.a.2) Jabatan Akademik Dosen Tetap', 'Manual', false],
            ['3a3', 'Tabel 3.a.3) Sertifikasi Dosen', 'SISTER', true],
            ['3a4', 'Tabel 3.a.4) Dosen Tidak Tetap', 'Manual', false],
            ['3b', 'Tabel 3.b Rasio Dosen terhadap Mahasiswa', 'Feeder', true],
            ['3c1', 'Tabel 3.c.1) Produktivitas Penelitian Dosen', 'SISTER', true],
            ['3c2', 'Tabel 3.c.2) Produktivitas PkM Dosen', 'SISTER', true],
            ['3d', 'Tabel 3.d Rekognisi Dosen', 'Manual', false],
            ['4a', 'Tabel 4.a Perolehan Dana', 'Manual', false],
            ['4b', 'Tabel 4.b Penggunaan Dana', 'Manual', false],
            ['5a1', 'Tabel 5.a.1) Indeks Prestasi Mahasiswa (IPK)', 'Manual', false],
            ['5b1', 'Tabel 5.b.1) Prestasi Akademik Mahasiswa', 'Manual', false],
            ['5b2', 'Tabel 5.b.2) Prestasi Non-akademik Mahasiswa', 'Manual', false],
            ['5c1', 'Tabel 5.c.1) Lama Studi Mahasiswa', 'Manual', false],
            ['5c2', 'Tabel 5.c.2) Rasio Kelulusan Tepat Waktu', 'Manual', false],
            ['5d1', 'Tabel 5.d.1) Waktu Tunggu Lulusan', 'Tracer', true],
            ['5d2', 'Tabel 5.d.2) Kesesuaian Bidang Kerja Lulusan', 'Tracer', true],
            ['5e1', 'Tabel 5.e.1) Kepuasan Pengguna Lulusan', 'Survei', true],
            ['5e2', 'Tabel 5.e.2) Tempat Kerja Lulusan', 'Manual', false],
            ['5f', 'Tabel 5.f Publikasi Ilmiah', 'SISTER', true],
            ['5g', 'Tabel 5.g Sitasi Karya Ilmiah', 'Manual', false],
            ['5h1', 'Tabel 5.h.1 HKI (Paten, Paten Sederhana)', 'Manual', false],
            ['5h2', 'Tabel 5.h.2 HKI (Hak Cipta, Desain Produk Industri, dll.)', 'Manual', false],
            ['5h3', 'Tabel 5.h.3 Teknologi Tepat Guna, Produk, Karya Seni', 'Manual', false],
            ['5h4', 'Tabel 5.h.4 Buku ber-ISBN, Book Chapter', 'Manual', false],
        ];
    }

    /** Struktur satu tabel (auto → terisi; manual → header + baris kosong). */
    public function table(string $sheet): array
    {
        return match ($sheet) {
            '2a'  => $this->dataSeleksi(),
            '3a1' => $this->dataKecukupanDosen(),
            '3a3' => $this->dataSerdos(),
            '3b'  => $this->dataRasio(),
            '3c1' => $this->dataProduktivitas('3c1', 'Penelitian', 'JML_PENELITIAN'),
            '3c2' => $this->dataProduktivitas('3c2', 'PkM', 'JML_PKM'),
            '5d1' => $this->dataWaktuTunggu(),
            '5d2' => $this->dataKesesuaian(),
            '5e1' => $this->dataKepuasan(),
            '5f'  => $this->dataPublikasi(),
            default => $this->dataTemplate($sheet),
        };
    }

    private function lbl3(): array
    {
        return ['TS-2 (' . $this->tsLabel($this->years[0]) . ')', 'TS-1 (' . $this->tsLabel($this->years[1]) . ')', 'TS (' . $this->tsLabel($this->years[2]) . ')'];
    }
    private function lbl3Lulusan(): array
    {
        return ['TS-4 (' . $this->tsLabel($this->yearsLulusan[0]) . ')', 'TS-3 (' . $this->tsLabel($this->yearsLulusan[1]) . ')', 'TS-2 (' . $this->tsLabel($this->yearsLulusan[2]) . ')'];
    }

    // ---- 2.a Seleksi Mahasiswa Baru ----
    private function dataSeleksi(): array
    {
        $byJenjang = ProgramStudi::get(['id', 'jenjang'])->groupBy(fn ($p) => $this->kelJenjang($p->jenjang));
        $rows = [];
        foreach (['Doktor', 'Magister', 'Sarjana'] as $kel) {
            $ids = ($byJenjang[$kel] ?? collect())->pluck('id')->all();
            if (!$ids) continue;
            $rows[] = ['section' => "Program {$kel}"];
            foreach ($this->years as $i => $y) {
                $rows[] = [
                    'TS' . ($y === $this->ts ? '' : '-' . ($this->ts - $y)) . ' (' . $this->tsLabel($y) . ')',
                    (int) $this->totalFakultas('JML_DAYA_TAMPUNG', $ids, $y),
                    (int) $this->totalFakultas('JML_PENDAFTAR', $ids, $y),
                    (int) $this->totalFakultas('JML_DITERIMA', $ids, $y),
                    (int) $this->totalFakultas('JML_DITERIMA', $ids, $y),
                    (int) $this->totalFakultas('JML_MHS_AKTIF', $ids, $y),
                ];
            }
        }
        return ['title' => 'Tabel 2.a Seleksi Mahasiswa Baru', 'auto' => true, 'sumber' => 'SPMB + Feeder',
            'cols' => ['Tahun Akademik', 'Daya Tampung', 'Pendaftar', 'Lulus Seleksi', 'Mhs Baru', 'Student Body'],
            'rows' => $rows, 'total' => null];
    }

    // ---- 3.a.1) Kecukupan Dosen ----
    private function dataKecukupanDosen(): array
    {
        [$fak, $byFak] = $this->fakultasMap();
        $rows = []; $no = 0; $g = [0, 0, 0];
        foreach ($fak as $f) {
            $ids = $byFak[$f->id] ?? [];
            $s3 = (int) $this->totalFakultas('JML_DOSEN_S3', $ids, $this->ts);
            $tetap = (int) $this->totalFakultas('JML_DOSEN_TETAP', $ids, $this->ts);
            $mag = max(0, $tetap - $s3); $prof = 0;
            $g[0] += $s3; $g[1] += $mag; $g[2] += $prof;
            $rows[] = [++$no, $f->nama_unit, $s3, $mag, $prof, $s3 + $mag + $prof];
        }
        return ['title' => 'Tabel 3.a.1) Kecukupan Dosen Perguruan Tinggi', 'auto' => true, 'sumber' => 'Feeder/SISTER',
            'cols' => ['No.', 'Unit Pengelola (Fakultas)', 'Doktor/Sp', 'Magister/Sp', 'Profesi', 'Jumlah'],
            'rows' => $rows, 'total' => ['', 'Jumlah', $g[0], $g[1], $g[2], array_sum($g)]];
    }

    // ---- 3.a.3) Sertifikasi Dosen ----
    private function dataSerdos(): array
    {
        [$fak, $byFak] = $this->fakultasMap();
        $rows = []; $no = 0; $gd = 0; $gs = 0;
        foreach ($fak as $f) {
            $ids = $byFak[$f->id] ?? [];
            $d = (int) $this->totalFakultas('JML_DOSEN_TETAP', $ids, $this->ts);
            $s = (int) $this->totalFakultas('JML_DOSEN_SERDOS', $ids, $this->ts);
            $gd += $d; $gs += $s;
            $rows[] = [++$no, $f->nama_unit, $d, $s, $d > 0 ? round($s / $d * 100, 1) . '%' : '-'];
        }
        return ['title' => 'Tabel 3.a.3) Sertifikasi Dosen', 'auto' => true, 'sumber' => 'SISTER',
            'cols' => ['No.', 'Unit Pengelola (Fakultas)', 'Jumlah Dosen', 'Bersertifikat', '%'],
            'rows' => $rows, 'total' => ['', 'Jumlah', $gd, $gs, $gd > 0 ? round($gs / $gd * 100, 1) . '%' : '-']];
    }

    // ---- 3.b Rasio Dosen : Mahasiswa ----
    private function dataRasio(): array
    {
        [$fak, $byFak] = $this->fakultasMap();
        $rows = []; $no = 0; $gd = 0; $gm = 0;
        foreach ($fak as $f) {
            $ids = $byFak[$f->id] ?? [];
            $d = (int) $this->totalFakultas('JML_DOSEN_TETAP', $ids, $this->ts);
            $m = (int) $this->totalFakultas('JML_MHS_AKTIF', $ids, $this->ts);
            $gd += $d; $gm += $m;
            $rows[] = [++$no, $f->nama_unit, $d, $m, $d > 0 ? '1 : ' . round($m / $d) : '-'];
        }
        return ['title' => 'Tabel 3.b Rasio Dosen terhadap Mahasiswa', 'auto' => true, 'sumber' => 'Feeder',
            'cols' => ['No.', 'Unit Pengelola (Fakultas)', 'Jumlah Dosen', 'Jumlah Mahasiswa', 'Rasio'],
            'rows' => $rows, 'total' => ['', 'Jumlah', $gd, $gm, $gd > 0 ? '1 : ' . round($gm / $gd) : '-']];
    }

    // ---- 3.c.1/3.c.2 Produktivitas ----
    private function dataProduktivitas(string $sheet, string $judul, string $kode): array
    {
        $v = array_map(fn ($y) => (int) $this->totalInstitusi($kode, $y), $this->years);
        return ['title' => "Tabel 3.c Produktivitas {$judul} Dosen", 'auto' => true, 'sumber' => 'SISTER',
            'cols' => array_merge(['No.', 'Sumber Pembiayaan'], $this->lbl3(), ['Jumlah']),
            'rows' => [[1, 'Agregat (PT/mandiri & lembaga)', $v[0], $v[1], $v[2], array_sum($v)]],
            'total' => array_merge(['', 'Jumlah'], $v, [array_sum($v)])];
    }

    // ---- 5.f Publikasi ----
    private function dataPublikasi(): array
    {
        $v = array_map(fn ($y) => (int) $this->totalInstitusi('JML_PUBLIKASI', $y), $this->years);
        return ['title' => 'Tabel 5.f Publikasi Ilmiah', 'auto' => true, 'sumber' => 'SISTER',
            'cols' => array_merge(['No.', 'Jenis Publikasi'], $this->lbl3(), ['Jumlah']),
            'rows' => [[1, 'Publikasi terindeks (agregat)', $v[0], $v[1], $v[2], array_sum($v)]],
            'total' => array_merge(['', 'Jumlah'], $v, [array_sum($v)])];
    }

    /** Agregasi tracer per program pendidikan untuk 3 tahun lulusan (TS-4..TS-2). */
    private function tracerAgg(): array
    {
        $jenjangProdi = ProgramStudi::pluck('jenjang', 'id')->map(fn ($j) => $this->kelJenjang($j));
        $out = []; // [kel][year] = ['n'=>,'sumMt'=>,'sesuai'=>]
        $cocok = ['sesuai', 'sangat sesuai', 'tinggi', 'sangat tinggi'];
        TracerAlumni::whereIn('tahun_lulus', $this->yearsLulusan)
            ->get(['program_studi_id', 'tahun_lulus', 'masa_tunggu_bulan', 'kesesuaian_bidang'])
            ->each(function ($a) use (&$out, $jenjangProdi, $cocok) {
                $kel = $jenjangProdi[$a->program_studi_id] ?? 'Sarjana';
                $y = (int) $a->tahun_lulus;
                $out[$kel][$y]['n'] = ($out[$kel][$y]['n'] ?? 0) + 1;
                $out[$kel][$y]['mt'] = ($out[$kel][$y]['mt'] ?? 0) + (float) $a->masa_tunggu_bulan;
                if (in_array(strtolower((string) $a->kesesuaian_bidang), $cocok, true)) {
                    $out[$kel][$y]['ok'] = ($out[$kel][$y]['ok'] ?? 0) + 1;
                }
            });
        return $out;
    }

    // ---- 5.d.1 Waktu Tunggu (rata-rata bulan) ----
    private function dataWaktuTunggu(): array
    {
        $agg = $this->tracerAgg(); $rows = []; $no = 0;
        foreach (['Doktor', 'Magister', 'Sarjana'] as $kel) {
            $r = [++$no, "Program {$kel}"];
            foreach ($this->yearsLulusan as $y) {
                $n = $agg[$kel][$y]['n'] ?? 0; $mt = $agg[$kel][$y]['mt'] ?? 0;
                $r[] = $n > 0 ? round($mt / $n, 1) : 0;
            }
            $rows[] = $r;
        }
        return ['title' => 'Tabel 5.d.1) Waktu Tunggu Lulusan (rata-rata bulan)', 'auto' => true, 'sumber' => 'Tracer Study',
            'cols' => array_merge(['No.', 'Program Pendidikan'], $this->lbl3Lulusan()), 'rows' => $rows, 'total' => null];
    }

    // ---- 5.d.2 Kesesuaian Bidang Kerja (%) ----
    private function dataKesesuaian(): array
    {
        $agg = $this->tracerAgg(); $rows = []; $no = 0;
        foreach (['Doktor', 'Magister', 'Sarjana'] as $kel) {
            $r = [++$no, "Program {$kel}"];
            foreach ($this->yearsLulusan as $y) {
                $n = $agg[$kel][$y]['n'] ?? 0; $ok = $agg[$kel][$y]['ok'] ?? 0;
                $r[] = $n > 0 ? round($ok / $n * 100, 1) . '%' : '0%';
            }
            $rows[] = $r;
        }
        return ['title' => 'Tabel 5.d.2) Kesesuaian Bidang Kerja Lulusan (%)', 'auto' => true, 'sumber' => 'Tracer Study',
            'cols' => array_merge(['No.', 'Program Pendidikan'], $this->lbl3Lulusan()), 'rows' => $rows, 'total' => null];
    }

    // ---- 5.e.1 Kepuasan Pengguna Lulusan (7 aspek) ----
    private function dataKepuasan(): array
    {
        $aspek = ['Etika', 'Keahlian pada bidang ilmu (kompetensi utama)', 'Kemampuan berbahasa asing',
            'Penggunaan teknologi informasi', 'Kemampuan berkomunikasi', 'Kerjasama tim', 'Pengembangan diri'];
        $rows = [];
        foreach ($aspek as $i => $a) $rows[] = [$i + 1, $a, '', '', '', ''];
        return ['title' => 'Tabel 5.e.1) Kepuasan Pengguna Lulusan (%)', 'auto' => false, 'sumber' => 'Survei (isi manual bila belum ada data)',
            'cols' => ['No', 'Aspek Penilaian', 'Sangat Baik', 'Baik', 'Cukup', 'Kurang'], 'rows' => $rows, 'total' => null];
    }

    // ---- Template kosong (tabel manual) ----
    private function dataTemplate(string $sheet): array
    {
        $defs = [
            '1a1' => ['Tabel 1.a.1) Sertifikasi/Akreditasi Eksternal', ['No.', 'Lembaga', 'Jenis (Sertifikasi/Akreditasi)', 'Lingkup (PT/Fakultas/Unit)', 'Tingkat (Nasional/Internasional)', 'Status/Peringkat', 'Masa Berlaku', 'Keterangan']],
            '1a2' => ['Tabel 1.a.2) Akreditasi Internasional Program Studi', ['No.', 'Lembaga Akreditasi Internasional', 'Program Studi', 'Status/Peringkat', 'Masa Berlaku (Tahun Berakhir)', 'Keterangan']],
            '1a3' => ['Tabel 1.a.3) Audit Eksternal Keuangan', ['No.', 'Lembaga Audit', 'Tahun Perolehan', 'Opini', 'Keterangan']],
            '1b'  => ['Tabel 1.b Akreditasi Program Studi', ['No.', 'Status dan Peringkat Akreditasi', 'Jenjang', 'Jumlah Program Studi']],
            '1c'  => ['Tabel 1.c Kerjasama Perguruan Tinggi', ['No.', 'Lembaga Mitra', 'Tingkat (Lokal/Nasional/Internasional)', 'Judul Kegiatan Kerjasama', 'Manfaat bagi PT', 'Durasi (Mulai-Akhir)', 'Bukti']],
            '2b'  => ['Tabel 2.b Mahasiswa Asing', array_merge(['No.', 'Fakultas/Program Studi'], $this->lbl3())],
            '3a2' => ['Tabel 3.a.2) Jabatan Akademik Dosen Tetap', ['No.', 'Pendidikan', 'Guru Besar', 'Lektor Kepala', 'Lektor', 'Asisten Ahli', 'Tenaga Pengajar', 'Jumlah']],
            '3a4' => ['Tabel 3.a.4) Dosen Tidak Tetap', ['No.', 'Pendidikan', 'Guru Besar', 'Lektor Kepala', 'Lektor', 'Asisten Ahli', 'Tenaga Pengajar', 'Jumlah']],
            '3d'  => ['Tabel 3.d Rekognisi Dosen', ['No.', 'Nama Dosen', 'Bidang Keahlian', 'Rekognisi/Bukti', 'Tingkat (Wilayah/Nasional/Internasional)', 'Tahun']],
            '4a'  => ['Tabel 4.a Perolehan Dana', array_merge(['No.', 'Sumber Dana', 'Jenis Dana'], $this->lbl3(), ['Jumlah'])],
            '4b'  => ['Tabel 4.b Penggunaan Dana', array_merge(['No.', 'Jenis Penggunaan'], $this->lbl3(), ['Jumlah'])],
            '5a1' => ['Tabel 5.a.1) Indeks Prestasi Mahasiswa (IPK)', ['No.', 'Program Pendidikan', 'Jumlah Lulusan TS-2', 'Jumlah Lulusan TS-1', 'Jumlah Lulusan TS', 'Rata IPK TS-2', 'Rata IPK TS-1', 'Rata IPK TS']],
            '5b1' => ['Tabel 5.b.1) Prestasi Akademik Mahasiswa', ['No.', 'Nama Kegiatan/Prestasi', 'Tahun', 'Tingkat (Lokal/Nasional/Internasional)', 'Prestasi yang Dicapai']],
            '5b2' => ['Tabel 5.b.2) Prestasi Non-akademik Mahasiswa', ['No.', 'Nama Kegiatan/Prestasi', 'Tahun', 'Tingkat (Lokal/Nasional/Internasional)', 'Prestasi yang Dicapai']],
            '5c1' => ['Tabel 5.c.1) Lama Studi Mahasiswa', ['No.', 'Program Pendidikan', 'Jumlah Lulusan TS-2', 'Jumlah Lulusan TS-1', 'Jumlah Lulusan TS', 'Rata Masa Studi TS-2', 'Rata Masa Studi TS-1', 'Rata Masa Studi TS']],
            '5c2' => ['Tabel 5.c.2) Rasio Kelulusan Tepat Waktu & Keberhasilan Studi', ['Tahun Masuk', 'Jumlah Diterima', 'Jumlah Lulus Tepat Waktu', 'Jumlah Lulus s.d. Akhir TS', 'Rasio Tepat Waktu', 'Rasio Keberhasilan']],
            '5e2' => ['Tabel 5.e.2) Tempat Kerja Lulusan', ['No.', 'Program Pendidikan', 'Jumlah Lulusan Bekerja', 'Lokal/Wilayah', 'Nasional', 'Multinasional/Internasional']],
            '5g'  => ['Tabel 5.g Sitasi Karya Ilmiah', ['No.', 'Nama Penulis', 'Judul Artikel yang Disitasi', 'Jumlah Artikel yang Mensitasi']],
            '5h1' => ['Tabel 5.h.1 HKI (Paten, Paten Sederhana)', ['No.', 'Judul Luaran Penelitian/PkM', 'Tahun Perolehan', 'Keterangan']],
            '5h2' => ['Tabel 5.h.2 HKI (Hak Cipta, Desain Produk Industri, dll.)', ['No.', 'Judul Luaran Penelitian/PkM', 'Tahun Perolehan', 'Keterangan']],
            '5h3' => ['Tabel 5.h.3 Teknologi Tepat Guna, Produk, Karya Seni, Rekayasa Sosial', ['No.', 'Judul Luaran Penelitian/PkM', 'Tahun Perolehan', 'Keterangan']],
            '5h4' => ['Tabel 5.h.4 Buku ber-ISBN, Book Chapter', ['No.', 'Judul Luaran Penelitian/PkM', 'Tahun Perolehan', 'Keterangan']],
        ];
        [$title, $cols] = $defs[$sheet] ?? ['Tabel ' . $sheet, ['No.', 'Uraian']];
        return ['title' => $title, 'auto' => false, 'sumber' => 'Input manual', 'cols' => $cols, 'rows' => [], 'total' => null];
    }

    // ====================================================================
    //  EXPORT EXCEL
    // ====================================================================
    public function stream(string $filename): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        return response()->stream(function () {
            $w = new Writer();
            $w->openToFile('php://output');
            $this->writeDaftar($w);
            foreach ($this->tables() as [$sheet, $judul, $sumber, $auto]) {
                $w->addNewSheetAndMakeItCurrent();
                $w->getCurrentSheet()->setName($sheet);
                $this->writeTable($w, $this->table($sheet));
            }
            $w->close();
        }, 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control'       => 'no-store, no-cache',
        ]);
    }

    private function styBold(): Style { return (new Style())->withFontBold(true); }
    private function styHead(): Style { return (new Style())->withFontBold(true)->withBackgroundColor(Color::rgb(36, 81, 168))->withFontColor(Color::WHITE); }
    private function styTotal(): Style { return (new Style())->withFontBold(true)->withBackgroundColor(Color::rgb(235, 240, 250)); }

    private function writeDaftar(Writer $w): void
    {
        $w->getCurrentSheet()->setName('Daftar Tabel');
        $w->addRow(Row::fromValuesWithStyle(['LAPORAN KINERJA PERGURUAN TINGGI (LKPT) — BAN-PT IAPT 4.0'], $this->styBold()));
        $w->addRow(Row::fromValues(['Universitas Islam Tazkia · TS = ' . $this->tsLabel($this->ts)]));
        $w->addRow(Row::fromValues([]));
        $w->addRow(Row::fromValuesWithStyle(['No', 'Sheet', 'Nomor & Judul Tabel', 'Sumber Data', 'Status'], $this->styHead()));
        foreach ($this->tables() as $i => [$sheet, $judul, $sumber, $auto]) {
            $w->addRow(Row::fromValues([$i + 1, $sheet, $judul, $sumber, $auto ? 'Otomatis' : 'Manual']));
        }
    }

    private function writeTable(Writer $w, array $t): void
    {
        $w->addRow(Row::fromValuesWithStyle([$t['title']], $this->styBold()));
        if (!($t['auto'] ?? false)) {
            $w->addRow(Row::fromValues(['(Diisi manual — sumber: ' . ($t['sumber'] ?? '-') . ')']));
        }
        $w->addRow(Row::fromValuesWithStyle($t['cols'], $this->styHead()));
        foreach ($t['rows'] as $r) {
            if (isset($r['section'])) {
                $w->addRow(Row::fromValuesWithStyle([$r['section']], $this->styBold()));
            } else {
                $w->addRow(Row::fromValues(array_values($r)));
            }
        }
        if (!empty($t['total'])) {
            $w->addRow(Row::fromValuesWithStyle(array_values($t['total']), $this->styTotal()));
        }
        // baris kosong untuk template manual (ruang isi)
        if (!($t['auto'] ?? false) && empty($t['rows'])) {
            for ($i = 0; $i < 5; $i++) $w->addRow(Row::fromValues(array_fill(0, count($t['cols']), '')));
        }
    }
}
