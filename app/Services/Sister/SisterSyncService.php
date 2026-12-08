<?php

namespace App\Services\Sister;

use App\Models\LkpsMetric;
use App\Models\LkpsMetricValue;
use App\Models\ProgramStudi;
use App\Models\TahunAkademik;
use App\Services\Pddikti\PddiktiClient;

/**
 * Menarik metrik portofolio dosen (publikasi, penelitian, PkM) dari SISTER dan
 * mengisinya ke lkps_metric_values (sumber_input = 'api_sister').
 *
 * Jembatan identitas: daftar dosen homebase prodi diambil dari PDDikti
 * (GetListPenugasanDosen), lalu portofolio tiap dosen dihitung di SISTER.
 * NIDN dipakai sebagai penghubung lintas sistem.
 *
 * Kontrak API SISTER terverifikasi terhadap spek resmi (wsv1.yaml,
 * sister-api.kemdiktisaintek.go.id) & data live produksi 2026-09. Aman: no-op
 * bila SISTER belum dikonfigurasi.
 */
class SisterSyncService
{
    public function __construct(
        protected SisterClient $sister,
        protected PddiktiClient $pddikti,
    ) {}

    /**
     * Tarik portofolio prodi dari SISTER. $tahun bisa satu TahunAkademik atau
     * koleksi — API dipanggil SEKALI, hasilnya ditulis ke semua tahun (efisien,
     * karena count lifetime sama tiap tahun).
     */
    public function syncProdi(ProgramStudi $prodi, TahunAkademik|\Illuminate\Support\Collection $tahun): array
    {
        $tahuns = $tahun instanceof TahunAkademik ? collect([$tahun]) : collect($tahun);
        $hasil  = ['prodi' => $prodi->nama, 'diisi' => 0, 'dilewati' => 0, 'detail' => [], 'error' => null];

        if (!$this->sister->isConfigured()) {
            $hasil['error'] = 'Konektor SISTER belum dikonfigurasi.';
            return $hasil;
        }
        if (empty($prodi->id_prodi_pddikti)) {
            $hasil['error'] = "Prodi {$prodi->nama} belum punya id_prodi_pddikti (untuk daftar dosen).";
            return $hasil;
        }

        // Daftar dosen homebase prodi (dari PDDikti): NIDN sebagai kunci ke SISTER
        $dosen = $this->dosenHomebase($prodi->id_prodi_pddikti);
        if ($dosen->isEmpty()) {
            $hasil['error'] = 'Tidak ada dosen homebase aktif untuk prodi ini.';
            return $hasil;
        }

        // Resolusi id_sdm tiap dosen (NIDN → id_sdm via referensi SISTER)
        $idSdm = $dosen->map(fn ($d) => $this->sister->idSdmByNidn((string) ($d['nidn'] ?? '')))
            ->filter()->unique()->values();
        if ($idSdm->isEmpty()) {
            $hasil['error'] = 'Tidak ada dosen yang ter-resolve id_sdm-nya di SISTER (cek NIDN).';
            return $hasil;
        }

        // rentang 0 = lifetime (hitung semua); >0 = jendela TS-(rentang-1)…TS per tahun
        $rentang   = (int) config('sister.rentang_tahun', 3);
        $queries   = (array) config('sister.metric_queries', []);
        $metricIds = LkpsMetric::whereIn('kode', array_keys($queries))->pluck('id', 'kode');

        foreach ($queries as $kodeMetrik => $q) {
            if (!isset($metricIds[$kodeMetrik])) { $hasil['dilewati']++; continue; }

            try {
                // Tarik item portofolio (sekali per dosen) → kumpulkan TAHUN tiap item
                $tahunItem = []; $totalItem = 0; $tanpaTanggal = 0;
                foreach ($idSdm as $sdm) {
                    foreach ($this->sister->get($q['path'], ['id_sdm' => (string) $sdm]) as $it) {
                        $totalItem++;
                        $th = $this->tahunItem($it);
                        $th ? ($tahunItem[] = $th) : $tanpaTanggal++;
                    }
                }

                // Simpan nilai PER TAHUN-TUNGGAL (item bertanggal tahun = tahun_mulai TA).
                // Jendela 3-tahun (TS-2…TS) diterapkan saat SKOR (dariLkps), bukan di sini —
                // agar kolom LKPS tiap tahun benar & jumlahnya ≤ total. rentang 0 = lifetime.
                foreach ($tahuns as $t) {
                    $nilai = $rentang <= 0
                        ? $totalItem
                        : count(array_filter($tahunItem, fn ($y) => $y === (int) $t->tahun_mulai));

                    LkpsMetricValue::updateOrCreate(
                        [
                            'lkps_metric_id'    => $metricIds[$kodeMetrik],
                            'program_studi_id'  => $prodi->id,
                            'unit_kerja_id'     => null,
                            'tahun_akademik_id' => $t->id,
                        ],
                        [
                            'nilai'        => $nilai,
                            'sumber_input' => 'api_sister',
                            'diimpor_at'   => now(),
                            'created_by'   => auth()->id() ?? 1,
                        ]
                    );
                }

                $hasil['diisi']++;
                $hasil['detail'][$kodeMetrik] = $totalItem . " item ({$tanpaTanggal} tanpa tanggal)";
            } catch (SisterException $e) {
                $hasil['dilewati']++;
                $hasil['detail'][$kodeMetrik] = 'ERROR: ' . $e->getMessage();
            }
        }

        // --- Jabatan akademik: jumlah dosen tetap Lektor ke atas (current) ---
        $jab = (array) config('sister.jabatan', []);
        $jabMetricId = !empty($jab) ? LkpsMetric::where('kode', $jab['metrik'])->value('id') : null;
        if ($jabMetricId) {
            try {
                $lektor = 0;
                foreach ($idSdm as $sdm) {
                    if ($this->isLektorKeatas($this->jabatanTerkini($this->sister->get($jab['path'], ['id_sdm' => (string) $sdm])), $jab['lektor_keatas'])) {
                        $lektor++;
                    }
                }
                foreach ($tahuns as $t) {
                    LkpsMetricValue::updateOrCreate(
                        ['lkps_metric_id' => $jabMetricId, 'program_studi_id' => $prodi->id, 'unit_kerja_id' => null, 'tahun_akademik_id' => $t->id],
                        ['nilai' => $lektor, 'sumber_input' => 'api_sister', 'diimpor_at' => now(), 'created_by' => auth()->id() ?? 1]
                    );
                }
                $hasil['diisi']++;
                $hasil['detail'][$jab['metrik']] = "{$lektor} dosen Lektor+";
            } catch (SisterException $e) {
                $hasil['dilewati']++;
                $hasil['detail'][$jab['metrik']] = 'ERROR: ' . $e->getMessage();
            }
        }

        // --- Sertifikasi dosen (serdos): jumlah dosen tetap bersertifikat pendidik ---
        $srd = (array) config('sister.serdos', []);
        $srdMetricId = !empty($srd) ? LkpsMetric::where('kode', $srd['metrik'])->value('id') : null;
        if ($srdMetricId) {
            try {
                $serdos = 0;
                foreach ($idSdm as $sdm) {
                    if (!empty($this->sister->get($srd['path'], ['id_sdm' => (string) $sdm]))) $serdos++;
                }
                foreach ($tahuns as $t) {
                    LkpsMetricValue::updateOrCreate(
                        ['lkps_metric_id' => $srdMetricId, 'program_studi_id' => $prodi->id, 'unit_kerja_id' => null, 'tahun_akademik_id' => $t->id],
                        ['nilai' => $serdos, 'sumber_input' => 'api_sister', 'diimpor_at' => now(), 'created_by' => auth()->id() ?? 1]
                    );
                }
                $hasil['diisi']++;
                $hasil['detail'][$srd['metrik']] = "{$serdos} dosen serdos";
            } catch (SisterException $e) {
                $hasil['dilewati']++;
                $hasil['detail'][$srd['metrik']] = 'ERROR: ' . $e->getMessage();
            }
        }

        return $hasil;
    }

    /** Urutan jenjang untuk menentukan pendidikan TERTINGGI. */
    protected const JENJANG_RANK = ['S1' => 1, 'D4' => 1, 'PROFESI' => 2, 'SP-1' => 3, 'S2' => 3, 'SP-2' => 4, 'S3' => 5];

    /**
     * Daftar pendidikan TERAKHIR (tertinggi) tiap dosen homebase prodi (drill-down).
     * @return array<int,array{dosen:string,jenjang:string,gelar:string,bidang:string,pt:string}>
     */
    public function detailPendidikan(ProgramStudi $prodi, ?string $idTahunAjaran = null): array
    {
        if (!$this->sister->isConfigured() || empty($prodi->id_prodi_pddikti)) return [];
        $path = (string) config('sister.pendidikan_path', 'pendidikan_formal');

        $rows = [];
        foreach ($this->dosenHomebase($prodi->id_prodi_pddikti, $idTahunAjaran) as $d) {
            $sdm = $this->sister->sdmByNidn((string) ($d['nidn'] ?? ''));
            if (!$sdm || empty($sdm['id_sdm'])) continue;

            $list = $this->sister->get($path, ['id_sdm' => $sdm['id_sdm']]);
            usort($list, fn ($a, $b) => ($this->rankJenjang($b['jenjang_pendidikan'] ?? '') <=> $this->rankJenjang($a['jenjang_pendidikan'] ?? '')));
            $top = $list[0] ?? [];

            $rows[] = [
                'dosen'   => (string) ($sdm['nama_sdm'] ?? '-'),
                'nidn'    => (string) ($d['nidn'] ?? '-'),
                'jenjang' => (string) ($top['jenjang_pendidikan'] ?? '—'),
                'gelar'   => (string) ($top['gelar_akademik'] ?? '-'),
                'bidang'  => (string) ($top['bidang_studi'] ?? '-'),
                'pt'      => (string) ($top['nama_perguruan_tinggi'] ?? '-'),
            ];
        }
        usort($rows, fn ($a, $b) => $this->rankJenjang($b['jenjang']) <=> $this->rankJenjang($a['jenjang']) ?: strcmp($a['dosen'], $b['dosen']));
        return $rows;
    }

    /**
     * Daftar status sertifikasi pendidik (serdos) tiap dosen homebase prodi.
     * @return array<int,array{dosen:string,nidn:string,serdos:string,bidang:string,tahun:string}>
     */
    public function detailSerdos(ProgramStudi $prodi, ?string $idTahunAjaran = null, ?\Illuminate\Support\Collection $dosenList = null): array
    {
        if (!$this->sister->isConfigured() || empty($prodi->id_prodi_pddikti)) return [];
        $path = (string) config('sister.serdos.path', 'sertifikasi_dosen');

        $rows = [];
        foreach ($dosenList ?? $this->dosenHomebase($prodi->id_prodi_pddikti, $idTahunAjaran) as $d) {
            $sdm = $this->sister->sdmByNidn((string) ($d['nidn'] ?? ''));
            if (!$sdm || empty($sdm['id_sdm'])) continue;

            $list = $this->sister->get($path, ['id_sdm' => $sdm['id_sdm']]);
            $s = $list[0] ?? [];
            $rows[] = [
                'dosen'  => (string) ($sdm['nama_sdm'] ?? '-'),
                'nidn'   => (string) ($d['nidn'] ?? '-'),
                'serdos' => $s ? 'Ya' : 'Tidak',
                'bidang' => (string) ($s['bidang_studi'] ?? $s['bidang_ilmu'] ?? '-'),
                'tahun'  => (string) ($s['tahun_sertifikasi'] ?? (($s['tanggal'] ?? '') !== '' ? substr((string) $s['tanggal'], 0, 4) : '-')),
            ];
        }
        usort($rows, fn ($a, $b) => strcmp($b['serdos'], $a['serdos']) ?: strcmp($a['dosen'], $b['dosen']));
        return $rows;
    }

    /**
     * Daftar pendidikan LENGKAP (magister & doktor terpisah, bukan cuma tertinggi)
     * tiap dosen homebase prodi — utk Tabel 2 DKPS yg butuh kedua jenjang sekaligus.
     * @return array<int,array{nidn:string,dosen:string,magister:?array,doktor:?array}>
     */
    public function detailPendidikanLengkap(ProgramStudi $prodi, ?string $idTahunAjaran = null, ?\Illuminate\Support\Collection $dosenList = null): array
    {
        if (!$this->sister->isConfigured() || empty($prodi->id_prodi_pddikti)) return [];
        $path = (string) config('sister.pendidikan_path', 'pendidikan_formal');

        $rows = [];
        foreach ($dosenList ?? $this->dosenHomebase($prodi->id_prodi_pddikti, $idTahunAjaran) as $d) {
            $sdm = $this->sister->sdmByNidn((string) ($d['nidn'] ?? ''));
            if (!$sdm || empty($sdm['id_sdm'])) continue;

            $list = $this->sister->get($path, ['id_sdm' => $sdm['id_sdm']]);
            $pick = function (array $jenjangs) use ($list) {
                foreach ($list as $it) {
                    if (in_array(strtoupper(trim((string) ($it['jenjang_pendidikan'] ?? ''))), $jenjangs, true)) {
                        return [
                            'gelar'  => (string) ($it['gelar_akademik'] ?? '-'),
                            'bidang' => (string) ($it['bidang_studi'] ?? '-'),
                            'pt'     => (string) ($it['nama_perguruan_tinggi'] ?? '-'),
                        ];
                    }
                }
                return null;
            };

            $rows[] = [
                'nidn'     => (string) ($d['nidn'] ?? '-'),
                'dosen'    => (string) ($sdm['nama_sdm'] ?? '-'),
                'magister' => $pick(['S2', 'SP-1']),
                'doktor'   => $pick(['S3', 'SP-2']),
            ];
        }
        usort($rows, fn ($a, $b) => strcmp($a['dosen'], $b['dosen']));
        return $rows;
    }

    protected function rankJenjang(?string $j): int
    {
        return self::JENJANG_RANK[strtoupper(trim((string) $j))] ?? 0;
    }

    /** Jabatan fungsional terkini (tanggal_mulai terbaru) dari daftar riwayat. */
    protected function jabatanTerkini(array $list): ?string
    {
        if (empty($list)) return null;
        usort($list, fn ($a, $b) => strcmp((string) ($b['tanggal_mulai'] ?? ''), (string) ($a['tanggal_mulai'] ?? '')));
        return $list[0]['jabatan_fungsional'] ?? null;
    }

    /** Apakah nama jabatan termasuk Lektor ke atas (Lektor / Lektor Kepala / Guru Besar). */
    protected function isLektorKeatas(?string $jabatan, array $daftar): bool
    {
        if (!$jabatan) return false;
        return in_array(strtolower(trim($jabatan)), array_map('strtolower', $daftar), true);
    }

    public function syncSemua(TahunAkademik $tahun): array
    {
        $out = [];
        foreach (ProgramStudi::where('is_active', true)->whereNotNull('id_prodi_pddikti')->get() as $prodi) {
            $out[] = $this->syncProdi($prodi, $tahun);
        }
        return $out;
    }

    /**
     * Daftar detail item portofolio (publikasi/penelitian/pengabdian) seluruh
     * dosen homebase prodi — untuk drill-down. $path = publikasi|penelitian|pengabdian.
     * @return array<int,array{dosen:string,judul:string,tahun:string,kategori:string}>
     */
    public function detailPortofolio(ProgramStudi $prodi, string $path, ?string $idTahunAjaran = null): array
    {
        if (!$this->sister->isConfigured() || empty($prodi->id_prodi_pddikti)) return [];

        $rows = [];
        foreach ($this->dosenHomebase($prodi->id_prodi_pddikti, $idTahunAjaran) as $d) {
            $sdm = $this->sister->sdmByNidn((string) ($d['nidn'] ?? ''));
            if (!$sdm || empty($sdm['id_sdm'])) continue;
            $nama = (string) ($sdm['nama_sdm'] ?? $d['nama'] ?? '-');

            foreach ($this->sister->get($path, ['id_sdm' => $sdm['id_sdm']]) as $it) {
                $rows[] = [
                    'dosen'    => $nama,
                    'judul'    => (string) ($it['judul'] ?? $it['nama_kegiatan'] ?? $it['judul_kegiatan'] ?? '-'),
                    'tahun'    => (string) ($this->tahunItem($it) ?? '—'),
                    'kategori' => (string) ($it['jenis_publikasi'] ?? $it['kategori_kegiatan'] ?? $it['kelompok_bidang'] ?? $it['jenis_penelitian'] ?? '-'),
                ];
            }
        }

        usort($rows, fn ($a, $b) => strcmp($b['tahun'], $a['tahun']) ?: strcmp($a['dosen'], $b['dosen']));
        return $rows;
    }

    /**
     * Daftar jabatan akademik terkini tiap dosen homebase prodi (drill-down).
     * @return array<int,array{dosen:string,jabatan:string,sejak:string,lektor:string}>
     */
    public function detailJabatan(ProgramStudi $prodi, ?string $idTahunAjaran = null, ?\Illuminate\Support\Collection $dosenList = null): array
    {
        if (!$this->sister->isConfigured() || empty($prodi->id_prodi_pddikti)) return [];
        $jab = (array) config('sister.jabatan', []);

        $rows = [];
        foreach ($dosenList ?? $this->dosenHomebase($prodi->id_prodi_pddikti, $idTahunAjaran) as $d) {
            $sdm = $this->sister->sdmByNidn((string) ($d['nidn'] ?? ''));
            if (!$sdm || empty($sdm['id_sdm'])) continue;

            $list = $this->sister->get($jab['path'] ?? 'jabatan_fungsional', ['id_sdm' => $sdm['id_sdm']]);
            usort($list, fn ($a, $b) => strcmp((string) ($b['tanggal_mulai'] ?? ''), (string) ($a['tanggal_mulai'] ?? '')));
            $cur = $list[0] ?? [];
            $nama = $cur['jabatan_fungsional'] ?? null;

            $rows[] = [
                'dosen'   => (string) ($sdm['nama_sdm'] ?? '-'),
                'nidn'    => (string) ($d['nidn'] ?? '-'),
                'jabatan' => $nama ?: '— belum ada —',
                'sejak'   => (string) ($cur['tanggal_mulai'] ?? '-'),
                'lektor'  => $this->isLektorKeatas($nama, $jab['lektor_keatas'] ?? []) ? 'Ya' : 'Tidak',
            ];
        }

        usort($rows, fn ($a, $b) => strcmp($b['lektor'], $a['lektor']) ?: strcmp($a['dosen'], $b['dosen']));
        return $rows;
    }

    /** Ekstrak tahun (int) dari item portofolio; null bila tak ada tanggal. */
    protected function tahunItem(array $item): ?int
    {
        $raw = $item['tahun'] ?? $item['tahun_pelaksanaan'] ?? $item['tahun_kegiatan'] ?? null;
        if (!$raw) {
            $tgl = $item['tanggal'] ?? $item['tgl_mulai'] ?? $item['tanggal_mulai'] ?? null;
            $raw = $tgl ? substr((string) $tgl, 0, 4) : null;
        }
        $th = (int) $raw;
        return ($th >= 1990 && $th <= 2100) ? $th : null;
    }

    /**
     * Dosen homebase aktif prodi (dari PDDikti) — beserta NIDN untuk SISTER.
     * $idTahunAjaran (mis. "2025") membatasi ke DTPS pada TAHUN itu (null =
     * snapshot "saat ini") — penting utk ekspor histori (DKPS TS lampau).
     */
    protected function dosenHomebase(string $idProdi, ?string $idTahunAjaran = null): \Illuminate\Support\Collection
    {
        $filter = "id_prodi='{$idProdi}'" . ($idTahunAjaran ? " AND id_tahun_ajaran='{$idTahunAjaran}'" : '');
        $pen = collect($this->pddikti->request('GetListPenugasanDosen', ['filter' => $filter], 2000));
        return $pen
            ->filter(fn ($r) => ($r['a_sp_homebase'] ?? '') == '1' && trim((string) ($r['id_jns_keluar'] ?? '')) === '')
            ->unique('id_dosen')
            ->map(fn ($r) => ['id_dosen' => $r['id_dosen'] ?? null, 'nidn' => $r['nidn'] ?? null])
            ->values();
    }

    /**
     * Kode semester SISTER (sama format PDDikti): tahun + (ganjil=1, genap=2).
     */
    protected function idSemester(int $tahunMulai, string $semester): string
    {
        return $tahunMulai . (mb_strtolower($semester) === 'ganjil' ? '1' : '2');
    }

    /**
     * Bimbingan Tugas Akhir tiap dosen homebase prodi, per tahun (ganjil+genap
     * digabung), dipisah PS diakreditasi vs PS lain — dari /bimbingan_mahasiswa
     * (field `program_studi` & `jenis_bimbingan` eksplisit, tanpa heuristik).
     * $years = daftar tahun_mulai (mis. [TS-2, TS-1, TS]). $jenisTa dicocokkan
     * substring case-insensitive (mis. 'skripsi', 'tesis', 'disertasi').
     * @return array<int,array{nidn:string,dosen:string,iniProdi:array<int,int>,psLain:array<int,int>}>
     */
    public function detailBimbinganTa(ProgramStudi $prodi, array $years, string $jenisTa, ?string $idTahunAjaran = null, ?\Illuminate\Support\Collection $dosenList = null): array
    {
        if (!$this->sister->isConfigured() || empty($prodi->id_prodi_pddikti)) return [];

        $rows = [];
        foreach ($dosenList ?? $this->dosenHomebase($prodi->id_prodi_pddikti, $idTahunAjaran) as $d) {
            $sdm = $this->sister->sdmByNidn((string) ($d['nidn'] ?? ''));
            if (!$sdm || empty($sdm['id_sdm'])) continue;

            $iniProdi = []; $psLain = [];
            foreach ($years as $y) {
                $count = ['ini' => 0, 'lain' => 0];
                foreach (['ganjil', 'genap'] as $sem) {
                    $idSmt = $this->idSemester((int) $y, $sem);
                    foreach ($this->sister->get('bimbingan_mahasiswa', ['id_sdm' => $sdm['id_sdm'], 'id_semester' => $idSmt]) as $it) {
                        if (!str_contains(mb_strtolower((string) ($it['jenis_bimbingan'] ?? '')), mb_strtolower($jenisTa))) continue;
                        $samaProdi = mb_strtolower(trim((string) ($it['program_studi'] ?? ''))) === mb_strtolower(trim($prodi->nama));
                        $samaProdi ? $count['ini']++ : $count['lain']++;
                    }
                }
                $iniProdi[$y] = $count['ini'];
                $psLain[$y] = $count['lain'];
            }

            $rows[] = ['nidn' => (string) ($d['nidn'] ?? '-'), 'dosen' => (string) ($sdm['nama_sdm'] ?? '-'), 'iniProdi' => $iniProdi, 'psLain' => $psLain];
        }
        usort($rows, fn ($a, $b) => strcmp($a['dosen'], $b['dosen']));
        return $rows;
    }

    /**
     * Judul bahan ajar tiap dosen homebase prodi — dari /bahan_ajar.
     * @return array<int,array{nidn:string,dosen:string,judul:array<int,string>}>
     */
    public function detailBahanAjar(ProgramStudi $prodi, ?string $idTahunAjaran = null, ?\Illuminate\Support\Collection $dosenList = null): array
    {
        if (!$this->sister->isConfigured() || empty($prodi->id_prodi_pddikti)) return [];

        $rows = [];
        foreach ($dosenList ?? $this->dosenHomebase($prodi->id_prodi_pddikti, $idTahunAjaran) as $d) {
            $sdm = $this->sister->sdmByNidn((string) ($d['nidn'] ?? ''));
            if (!$sdm || empty($sdm['id_sdm'])) continue;

            $judul = collect($this->sister->get('bahan_ajar', ['id_sdm' => $sdm['id_sdm']]))
                ->pluck('judul')->filter()->values()->all();

            $rows[] = ['nidn' => (string) ($d['nidn'] ?? '-'), 'dosen' => (string) ($sdm['nama_sdm'] ?? '-'), 'judul' => $judul];
        }
        usort($rows, fn ($a, $b) => strcmp($a['dosen'], $b['dosen']));
        return $rows;
    }

    /** Kata kunci pencarian `jenis_dokumen` SISTER per jenis SK yang dipakai Tabel 1 DKPS. */
    public const JENIS_DOKUMEN_KEYWORD = [
        'status'     => 'sk dosen',          // "SK Dosen/Instruktur/Tutor" — kolom Status Kepegawaian
        'jabatan'    => 'jabatan fungsional', // "SK Jabatan Fungsional" — kolom Jabatan Akademik
        'akademisi'  => 'serdos',             // "Sertifikat Dosen (Serdos)" — kolom Akademisi/Praktisi (bila berisi "Akademisi")
    ];

    /**
     * SK TERBARU dosen (by NIDN) dari /dokumen SISTER, dicocokkan ke $jenis
     * ('status'|'jabatan', lihat JENIS_DOKUMEN_KEYWORD). Null bila tak ada/gagal.
     * @return array{id:string,nama_file:string,jenis_file:string,tanggal_upload:string}|null
     */
    public function cariSkDosen(string $nidn, string $jenis = 'status'): ?array
    {
        if (!$this->sister->isConfigured() || $nidn === '') return null;
        $keyword = self::JENIS_DOKUMEN_KEYWORD[$jenis] ?? self::JENIS_DOKUMEN_KEYWORD['status'];
        $idSdm = $this->sister->idSdmByNidn($nidn);
        if (!$idSdm) return null;

        try {
            $docs = $this->sister->get('dokumen', ['id_sdm' => $idSdm]);
        } catch (SisterException) {
            return null;
        }

        $sk = collect($docs)
            ->filter(fn ($d) => str_contains(mb_strtolower((string) ($d['jenis_dokumen'] ?? '')), $keyword))
            ->sortByDesc('tanggal_upload')
            ->first();

        return $sk ?: null;
    }

    /**
     * SEMUA dokumen "Ijazah" dosen (by NIDN) dari /dokumen SISTER — tanpa coba pisahkan
     * per jenjang (S2/S3), karena SISTER tak punya field jenjang eksplisit di sana & nama
     * file bebas/tak konsisten (kadang tak menyebut jenjang sama sekali). Admin yang
     * verifikasi mana cocok dari daftar nama filenya. "Ijazah" (z) sengaja TIDAK menangkap
     * kategori terpisah "SK Penyetaraan Ijasah" (s, utk penyetaraan ijazah luar negeri).
     * @return array<int,array{id:string,nama_file:string,jenis_file:string,tanggal_upload:string}>
     */
    public function cariIjazahList(string $nidn): array
    {
        if (!$this->sister->isConfigured() || $nidn === '') return [];
        $idSdm = $this->sister->idSdmByNidn($nidn);
        if (!$idSdm) return [];

        try {
            $docs = $this->sister->get('dokumen', ['id_sdm' => $idSdm]);
        } catch (SisterException) {
            return [];
        }

        return collect($docs)
            ->filter(fn ($d) => str_contains(mb_strtolower((string) ($d['jenis_dokumen'] ?? '')), 'ijazah'))
            ->sortByDesc('tanggal_upload')
            ->values()->all();
    }
}
