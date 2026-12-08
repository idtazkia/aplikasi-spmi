<?php

namespace App\Services\Pddikti;

use App\Models\LkpsMetric;
use App\Models\LkpsMetricValue;
use App\Models\ProgramStudi;
use App\Models\TahunAkademik;

/**
 * Menarik metrik LKPS dari PDDikti Feeder dan mengisinya ke lkps_metric_values
 * (sumber_input = 'api_pddikti'). Hanya metrik yang dipetakan di
 * config('pddikti.metric_queries').
 *
 * Lapis metrik & rumus skor TIDAK berubah — konektor ini hanya "pintu masuk"
 * data, menggantikan import Excel saat akses Feeder tersedia.
 */
class PddiktiSyncService
{
    public function __construct(protected PddiktiClient $client) {}

    /** Memoization agar tidak menarik berulang dalam satu proses sync */
    protected array $dosenTetapCache = [];                       // id_prodi => Collection<id_dosen>
    protected array $mhsBaruCache = [];                          // id_prodi => [tahunMasuk => jumlah]
    protected ?\Illuminate\Support\Collection $s3Set = null;     // himpunan id_dosen bergelar S3

    /**
     * Kode semester PDDikti dari TahunAkademik: tahun_mulai + (ganjil=1, genap=2).
     * Mis. 2024/2025 Ganjil → "20241".
     */
    protected function idSemester(TahunAkademik $tahun): string
    {
        return $tahun->tahun_mulai . (strtolower($tahun->semester ?? '') === 'ganjil' ? '1' : '2');
    }

    /**
     * Jumlah mahasiswa BARU/DITERIMA prodi pada satu tahun akademik (tahun mulai),
     * dari biodata GetListMahasiswa dikelompokkan per tahun masuk. Di-memoize per prodi.
     */
    protected function mahasiswaBaruTahun(string $idProdi, int $tahunMulai): int
    {
        if (!isset($this->mhsBaruCache[$idProdi])) {
            $mhs = collect($this->client->request('GetListMahasiswa', ['filter' => "id_prodi='{$idProdi}'"], 100000));
            $this->mhsBaruCache[$idProdi] = $mhs
                ->groupBy(fn ($m) => $this->tahunMasuk($m))
                ->map->count()->all();
        }
        return (int) ($this->mhsBaruCache[$idProdi][$tahunMulai] ?? 0);
    }

    /** Tahun mulai akademik masuknya mahasiswa (dari nama_periode_masuk / id_periode). */
    protected function tahunMasuk(array $m): ?int
    {
        $nama = (string) ($m['nama_periode_masuk'] ?? '');
        if (preg_match('/(\d{4})\s*\/\s*\d{4}/', $nama, $mt)) return (int) $mt[1];
        $idp = (string) ($m['id_periode'] ?? $m['id_periode_masuk'] ?? '');
        return strlen($idp) >= 4 ? (int) substr($idp, 0, 4) : null;
    }

    /**
     * id_dosen DOSEN TETAP (homebase) prodi & masih aktif pada satu TAHUN AJARAN.
     * id_tahun_ajaran PDDikti = tahun mulai (mis. "2024" untuk 2024/2025).
     */
    protected function dosenTetapIds(string $idProdi, string|int $idTahunAjaran): \Illuminate\Support\Collection
    {
        $key = "{$idProdi}|{$idTahunAjaran}";
        if (!isset($this->dosenTetapCache[$key])) {
            $pen = collect($this->client->request('GetListPenugasanDosen',
                ['filter' => "id_prodi='{$idProdi}' AND id_tahun_ajaran='{$idTahunAjaran}'"], 2000));
            $this->dosenTetapCache[$key] = $pen
                ->filter(fn ($r) => ($r['a_sp_homebase'] ?? '') == '1'
                    && trim((string) ($r['id_jns_keluar'] ?? '')) === '')
                ->pluck('id_dosen')->unique()->values();
        }
        return $this->dosenTetapCache[$key];
    }

    /**
     * Himpunan id_dosen yang punya riwayat pendidikan S3 (se-PT, ditarik sekali).
     */
    protected function s3DosenSet(): \Illuminate\Support\Collection
    {
        if ($this->s3Set === null) {
            $riw = collect($this->client->request('GetRiwayatPendidikanDosen', ['filter' => ''], 5000));
            $this->s3Set = $riw->filter(fn ($r) => ($r['nama_jenjang_pendidikan'] ?? '') === 'S3')
                ->pluck('id_dosen')->unique()->flip();
        }
        return $this->s3Set;
    }

    /**
     * Detail mahasiswa AKTIF prodi (live dari Feeder) untuk tampilan drill-down.
     */
    public function detailMahasiswa(string $idProdi): array
    {
        $rows = $this->client->request('GetListMahasiswa',
            ['filter' => "id_prodi='{$idProdi}' AND nama_status_mahasiswa='AKTIF'"], 3000);

        return collect($rows)->map(fn ($m) => [
            'nim'      => $m['nim'] ?? '-',
            'nama'     => $m['nama_mahasiswa'] ?? '-',
            'jk'       => $m['jenis_kelamin'] ?? '-',
            'ipk'      => $m['ipk'] ?? '-',
            'sks'      => $m['total_sks'] ?? '-',
            'angkatan' => $m['nama_periode_masuk'] ?? '-',
            'status'   => $m['nama_status_mahasiswa'] ?? '-',
        ])->sortBy('nama')->values()->all();
    }

    /** Klausul filter tambahan `AND id_tahun_ajaran='...'` bila $idTahunAjaran diisi, selain itu kosong (perilaku lama: snapshot "saat ini"). */
    private function klausulTahunAjaran(?string $idTahunAjaran): string
    {
        return $idTahunAjaran ? " AND id_tahun_ajaran='{$idTahunAjaran}'" : '';
    }

    /**
     * Detail dosen tetap (homebase aktif) prodi + tanda S3 (live dari Feeder).
     * $idTahunAjaran (mis. "2025") membatasi ke DTPS pada TAHUN itu — bukan
     * cuma homebase "saat ini" — penting utk ekspor histori (DKPS TS lampau).
     */
    public function detailDosen(string $idProdi, ?string $idTahunAjaran = null): array
    {
        $pen = collect($this->client->request('GetListPenugasanDosen', ['filter' => "id_prodi='{$idProdi}'" . $this->klausulTahunAjaran($idTahunAjaran)], 2000));
        $tetap = $pen
            ->filter(fn ($r) => ($r['a_sp_homebase'] ?? '') == '1' && trim((string) ($r['id_jns_keluar'] ?? '')) === '')
            ->unique('id_dosen');

        $s3 = $this->s3DosenSet();

        return $tetap->map(fn ($d) => [
            'nidn'     => $d['nidn'] ?? '-',
            'nama'     => $d['nama_dosen'] ?? '-',
            'jk'       => $d['jk'] ?? '-',
            'homebase' => $d['nama_program_studi'] ?? '-',
            's3'       => $s3->has($d['id_dosen'] ?? '') ? 'Ya' : 'Tidak',
        ])->sortBy('nama')->values()->all();
    }

    /**
     * Semua dosen (Tetap MAUPUN Tidak Tetap) yang ditugaskan di prodi pada
     * TAHUN $idTahunAjaran (null = snapshot "saat ini") — utk Tabel 1 DKPS
     * yg butuh KEDUA status sekaligus (detailDosen() di atas cuma homebase/tetap).
     * @return array<int,array{nidn:string,nama:string,status:string}>
     */
    public function detailDosenSemuaStatus(string $idProdi, ?string $idTahunAjaran = null): array
    {
        if (!$this->client->isConfigured()) return [];
        $pen = collect($this->client->request('GetListPenugasanDosen', ['filter' => "id_prodi='{$idProdi}'" . $this->klausulTahunAjaran($idTahunAjaran)], 2000));
        return $pen
            ->filter(fn ($r) => trim((string) ($r['id_jns_keluar'] ?? '')) === '')
            ->unique('id_dosen')
            ->map(fn ($d) => [
                'nidn'   => $d['nidn'] ?? '-',
                'nama'   => $d['nama_dosen'] ?? '-',
                'status' => ($d['a_sp_homebase'] ?? '') == '1' ? 'Tetap' : 'Tidak Tetap',
            ])
            ->sortBy('nama')->values()->all();
    }

    /**
     * DTPS yang benar-benar MENGAJAR (bukan cuma homebase) pada prodi & tahun
     * tertentu — dari GetListKelasKuliah (id_dosen/nama_dosen per kelas).
     * Ini definisi yang dipakai PDDikti sendiri utk "Dosen Penghitung Rasio":
     * dosen homebase prodi LAIN yang mengajar/menguji di prodi ini TETAP
     * terhitung; dosen homebase prodi ini yang TIDAK mengajar kelas apa pun
     * TIDAK terhitung. Status Tetap/Tidak Tetap dicek institusi-wide (bukan
     * cuma homebase di prodi ini) via GetListPenugasanDosen per id_dosen.
     * @return array<int,array{id_dosen:string,nidn:string,nama:string,status:string,mkIniProdi:array<int,string>,mkLainProdi:array<int,string>}>
     */
    public function detailDosenMengajar(string $idProdi, int $tahunMulai): array
    {
        if (!$this->client->isConfigured()) return [];

        $kelasIniProdi = collect();
        foreach (['1', '2'] as $smt) {
            $kelasIniProdi = $kelasIniProdi->concat(
                $this->client->request('GetListKelasKuliah', ['filter' => "id_prodi='{$idProdi}' AND id_semester='{$tahunMulai}{$smt}'"], 2000)
            );
        }

        $rows = [];
        foreach ($kelasIniProdi->groupBy('id_dosen') as $idDosen => $kelasList) {
            if (!$idDosen) continue;
            $nama = $kelasList->first()['nama_dosen'] ?? '-';

            $semuaKelas = collect();
            foreach (['1', '2'] as $smt) {
                $semuaKelas = $semuaKelas->concat(
                    $this->client->request('GetListKelasKuliah', ['filter' => "id_dosen='{$idDosen}' AND id_semester='{$tahunMulai}{$smt}'"], 2000)
                );
            }
            $mkIni = $semuaKelas->where('id_prodi', $idProdi)->pluck('nama_mata_kuliah')->filter()->unique()->values()->all();
            $mkLain = $semuaKelas->where('id_prodi', '!=', $idProdi)->pluck('nama_mata_kuliah')->filter()->unique()->values()->all();

            $nidn = (string) (($this->client->request('GetListDosen', ['filter' => "id_dosen='{$idDosen}'"], 1)[0] ?? [])['nidn'] ?? '-');
            $tetap = collect($this->client->request('GetListPenugasanDosen', ['filter' => "id_dosen='{$idDosen}' AND id_tahun_ajaran='{$tahunMulai}'"], 20))
                ->contains(fn ($r) => ($r['a_sp_homebase'] ?? '') == '1');

            $rows[] = [
                'id_dosen' => (string) $idDosen, 'nidn' => $nidn, 'nama' => $nama,
                'status' => $tetap ? 'Tetap' : 'Tidak Tetap',
                'mkIniProdi' => $mkIni, 'mkLainProdi' => $mkLain,
            ];
        }
        usort($rows, fn ($a, $b) => strcmp($a['nama'], $b['nama']));
        return $rows;
    }

    /**
     * Sinkronkan metrik untuk satu prodi + tahun akademik.
     *
     * @return array{prodi:string, diisi:int, dilewati:int, detail:array, error:?string}
     */
    public function syncProdi(ProgramStudi $prodi, TahunAkademik $tahun): array
    {
        $hasil = ['prodi' => $prodi->nama, 'diisi' => 0, 'dilewati' => 0, 'detail' => [], 'error' => null];

        if (!$this->client->isConfigured()) {
            $hasil['error'] = 'Konektor PDDikti belum dikonfigurasi.';
            return $hasil;
        }
        if (empty($prodi->id_prodi_pddikti)) {
            $hasil['error'] = "Prodi {$prodi->nama} belum memiliki id_prodi_pddikti.";
            return $hasil;
        }

        $queries   = (array) config('pddikti.metric_queries', []);
        $metricIds = LkpsMetric::whereIn('kode', array_keys($queries))->pluck('id', 'kode');

        foreach ($queries as $kodeMetrik => $q) {
            if (!isset($metricIds[$kodeMetrik])) { $hasil['dilewati']++; continue; }

            try {
                $filter = strtr($q['filter'] ?? '', [
                    '{id_prodi}'    => $prodi->id_prodi_pddikti,
                    '{id_semester}' => $this->idSemester($tahun),
                ]);

                $ta = $tahun->tahun_mulai;
                $nilai = match ($q['tipe'] ?? 'count') {
                    'count'          => $this->client->count($q['act'], $filter, $q['count_act'] ?? null),
                    'dosen_tetap'    => $this->dosenTetapIds($prodi->id_prodi_pddikti, $ta)->count(),
                    'dosen_s3'       => $this->dosenTetapIds($prodi->id_prodi_pddikti, $ta)
                        ->filter(fn ($id) => $this->s3DosenSet()->has($id))->count(),
                    'mahasiswa_baru' => $this->mahasiswaBaruTahun($prodi->id_prodi_pddikti, (int) $ta),
                    default          => null,
                };

                if ($nilai === null) { $hasil['dilewati']++; continue; }

                LkpsMetricValue::updateOrCreate(
                    [
                        'lkps_metric_id'    => $metricIds[$kodeMetrik],
                        'program_studi_id'  => $prodi->id,
                        'unit_kerja_id'     => null,
                        'tahun_akademik_id' => $tahun->id,
                    ],
                    [
                        'nilai'        => $nilai,
                        'sumber_input' => 'api_pddikti',
                        'diimpor_at'   => now(),
                        'created_by'   => auth()->id() ?? 1,
                    ]
                );

                $hasil['diisi']++;
                $hasil['detail'][$kodeMetrik] = $nilai;
            } catch (PddiktiException $e) {
                $hasil['dilewati']++;
                $hasil['detail'][$kodeMetrik] = 'ERROR: ' . $e->getMessage();
            }
        }

        return $hasil;
    }

    /**
     * Auto-isi id_prodi_pddikti: ambil daftar prodi dari Feeder lalu cocokkan
     * ke prodi lokal berdasarkan nama + jenjang. Menghindari salin UUID manual.
     *
     * @return array{cocok:array, tak_cocok:array, error:?string}
     */
    public function mapProdiIds(): array
    {
        $out = ['cocok' => [], 'tak_cocok' => [], 'error' => null];

        if (!$this->client->isConfigured()) {
            $out['error'] = 'Konektor PDDikti belum dikonfigurasi.';
            return $out;
        }

        try {
            // GetProdi = prodi milik PT ini saja (GetAllProdi = referensi nasional → salah).
            $feederProdis = $this->client->request('GetProdi');
        } catch (PddiktiException $e) {
            $out['error'] = $e->getMessage();
            return $out;
        }

        // Index prodi Feeder: "namabasis|jenjang" => id_prodi
        $index = [];
        foreach ($feederProdis as $fp) {
            $key = $this->normalisasi(
                (string) ($fp['nama_program_studi'] ?? ''),
                (string) ($fp['nama_jenjang_pendidikan'] ?? '')
            );
            if ($key !== '|') $index[$key] = (string) ($fp['id_prodi'] ?? '');
        }

        foreach (ProgramStudi::where('is_active', true)->get() as $prodi) {
            $key = $this->normalisasi($prodi->nama, $prodi->jenjang);
            $idProdi = $index[$key] ?? null;

            if ($idProdi) {
                $prodi->update(['id_prodi_pddikti' => $idProdi]);
                $out['cocok'][] = ['prodi' => $prodi->nama, 'id_prodi' => $idProdi];
            } else {
                $out['tak_cocok'][] = $prodi->nama;
            }
        }

        return $out;
    }

    /**
     * Normalisasi nama prodi + jenjang menjadi kunci pencocokan.
     * "Magister Ekonomi Syariah" + "s2" → "ekonomi syariah|s2"
     */
    protected function normalisasi(string $nama, string $jenjang): string
    {
        $n = mb_strtolower(trim($nama));
        // buang prefiks gelar agar setara antara lokal & Feeder
        $n = preg_replace('/^(magister|sarjana|doktor|diploma\s*\w*|profesi)\s+/u', '', $n);
        $n = preg_replace('/\s+/', ' ', trim($n));
        $j = mb_strtolower(trim($jenjang)); // s1/s2/...
        return "{$n}|{$j}";
    }

    /**
     * Sinkronkan semua prodi aktif yang punya id_prodi_pddikti.
     */
    public function syncSemua(TahunAkademik $tahun): array
    {
        $out = [];
        $prodis = ProgramStudi::where('is_active', true)
            ->whereNotNull('id_prodi_pddikti')
            ->get();

        foreach ($prodis as $prodi) {
            $out[] = $this->syncProdi($prodi, $tahun);
        }
        return $out;
    }
}
