<?php

namespace App\Services\Sister;

use App\Services\Pddikti\PddiktiClient;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Profil Tridharma dosen dari SISTER (per individu), untuk halaman Profil Dosen.
 *
 * Jembatan identitas sama seperti sync metrik: daftar dosen homebase prodi diambil
 * dari PDDikti (GetListPenugasanDosen), lalu profil tiap dosen ditarik dari SISTER
 * memakai id_sdm yang di-resolve dari NIDN. Berbeda dari SisterSyncService yang
 * MENGHITUNG agregat prodi, service ini menampilkan rincian satu dosen.
 */
class SisterProfileService
{
    /** Urutan jenjang untuk menentukan pendidikan tertinggi (selaras SisterSyncService). */
    protected const JENJANG_RANK = ['S1' => 1, 'D4' => 1, 'PROFESI' => 2, 'SP-1' => 3, 'S2' => 3, 'SP-2' => 4, 'S3' => 5];

    public function __construct(
        protected SisterClient $sister,
        protected PddiktiClient $pddikti,
    ) {}

    public function isConfigured(): bool
    {
        return $this->sister->isConfigured();
    }

    /**
     * Daftar dosen homebase prodi (dari PDDikti) untuk dipilih.
     * @return Collection<int,array{id_dosen:?string,nidn:string,nama:string}>
     */
    public function dosenProdi(string $idProdiPddikti): Collection
    {
        if ($idProdiPddikti === '') return collect();

        return collect($this->pddikti->request('GetListPenugasanDosen', ['filter' => "id_prodi='{$idProdiPddikti}'"], 2000))
            ->filter(fn ($r) => ($r['a_sp_homebase'] ?? '') == '1' && trim((string) ($r['id_jns_keluar'] ?? '')) === '')
            ->unique('id_dosen')
            ->map(fn ($r) => [
                'id_dosen' => $r['id_dosen'] ?? null,
                'nidn'     => (string) ($r['nidn'] ?? ''),
                'nama'     => (string) ($r['nama_dosen'] ?? $r['nm_sdm'] ?? '—'),
            ])
            ->filter(fn ($d) => $d['nidn'] !== '')
            ->sortBy('nama')
            ->values();
    }

    /**
     * Profil lengkap satu dosen dari SISTER (di-resolve dari NIDN).
     * Mengembalikan null bila NIDN tak ditemukan di SISTER.
     */
    public function profil(string $nidn): ?array
    {
        if (! $this->isConfigured() || $nidn === '') return null;

        $sdm = $this->sister->sdmByNidn($nidn);
        if (! $sdm || empty($sdm['id_sdm'])) return null;
        $idSdm = (string) $sdm['id_sdm'];

        // ── Pendidikan formal (urut jenjang tertinggi dulu) ──
        $pend = $this->safeGet('pendidikan_formal', $idSdm);
        usort($pend, fn ($a, $b) => $this->rankJenjang($b['jenjang_pendidikan'] ?? '') <=> $this->rankJenjang($a['jenjang_pendidikan'] ?? ''));
        $pendidikan = array_map(fn ($p) => [
            'jenjang' => (string) ($p['jenjang_pendidikan'] ?? '—'),
            'gelar'   => (string) ($p['gelar_akademik'] ?? '-'),
            'bidang'  => (string) ($p['bidang_studi'] ?? '-'),
            'pt'      => (string) ($p['nama_perguruan_tinggi'] ?? '-'),
            'tahun'   => (string) ($p['tahun_lulus'] ?? (($p['tanggal'] ?? '') !== '' ? substr((string) $p['tanggal'], 0, 4) : '-')),
        ], $pend);

        // ── Jabatan fungsional (terkini + riwayat) ──
        $jab = $this->safeGet('jabatan_fungsional', $idSdm);
        usort($jab, fn ($a, $b) => strcmp((string) ($b['tanggal_mulai'] ?? ''), (string) ($a['tanggal_mulai'] ?? '')));
        $jabatanTerkini = $jab[0]['jabatan_fungsional'] ?? null;
        $jabatanRiwayat = array_map(fn ($j) => [
            'jabatan' => (string) ($j['jabatan_fungsional'] ?? '-'),
            'tmt'     => (string) ($j['tanggal_mulai'] ?? '-'),
        ], $jab);

        // ── Sertifikasi pendidik (serdos) ──
        $srd = $this->safeGet('sertifikasi_dosen', $idSdm);
        $s0  = $srd[0] ?? [];
        $serdos = [
            'bersertifikat' => ! empty($srd),
            'bidang'        => (string) ($s0['bidang_studi'] ?? $s0['bidang_ilmu'] ?? '-'),
            'tahun'         => (string) ($s0['tahun_sertifikasi'] ?? (($s0['tanggal'] ?? '') !== '' ? substr((string) $s0['tanggal'], 0, 4) : '-')),
            'no_peserta'    => (string) ($s0['nomor_peserta'] ?? $s0['no_peserta'] ?? '-'),
        ];

        return [
            'identitas' => [
                'nama'  => (string) ($sdm['nama_sdm'] ?? '-'),
                'nidn'  => $nidn,
                'nip'   => (string) ($sdm['nip'] ?? '-'),
                'jk'    => (string) ($sdm['jenis_kelamin'] ?? '-'),
                'id_sdm' => $idSdm,
            ],
            'pendidikan'      => $pendidikan,
            'jabatan_terkini' => $jabatanTerkini,
            'jabatan_riwayat' => $jabatanRiwayat,
            'serdos'          => $serdos,
            'publikasi'       => $this->portofolio('publikasi', $idSdm, 'judul'),
            'penelitian'      => $this->portofolio('penelitian', $idSdm, 'judul'),
            'pengabdian'      => $this->portofolio('pengabdian', $idSdm, 'judul'),
        ];
    }

    /**
     * Rekap Tridharma agregat seluruh dosen homebase prodi (untuk dashboard).
     * Memakai cache per-NIDN yang sama dengan halaman Profil Dosen agar hangat bersama.
     */
    public function rekapProdi(string $idProdiPddikti): array
    {
        $dosen = $this->dosenProdi($idProdiPddikti);

        $totPub = $totPen = $totPkm = $serdos = 0;
        $jabatan = [];                                   // nama jabatan => jumlah
        $pendidikan = ['S3' => 0, 'S2' => 0, 'Lainnya' => 0];
        $rows = [];

        foreach ($dosen as $d) {
            $p = Cache::remember('sister:profil:' . $d['nidn'], now()->addMinutes(30), fn () => $this->profil($d['nidn']));

            if (! $p) {
                $rows[] = [
                    'nama' => $d['nama'], 'nidn' => $d['nidn'], 'resolved' => false,
                    'jabatan' => '—', 'pendidikan' => '—', 'serdos' => false,
                    'pub' => 0, 'pen' => 0, 'pkm' => 0,
                ];
                continue;
            }

            $pub = (int) $p['publikasi']['count'];
            $pen = (int) $p['penelitian']['count'];
            $pkm = (int) $p['pengabdian']['count'];
            $totPub += $pub; $totPen += $pen; $totPkm += $pkm;

            $jab = $p['jabatan_terkini'] ? ucwords(strtolower($p['jabatan_terkini'])) : 'Tenaga Pengajar';
            $jabatan[$jab] = ($jabatan[$jab] ?? 0) + 1;

            $topJenjang = strtoupper((string) ($p['pendidikan'][0]['jenjang'] ?? ''));
            $bucket = $topJenjang === 'S3' ? 'S3' : ($topJenjang === 'S2' ? 'S2' : 'Lainnya');
            $pendidikan[$bucket]++;

            $ber = (bool) $p['serdos']['bersertifikat'];
            if ($ber) $serdos++;

            $rows[] = [
                'nama'       => $p['identitas']['nama'],
                'nidn'       => $d['nidn'],
                'resolved'   => true,
                'jabatan'    => $jab,
                'pendidikan' => $p['pendidikan'][0]['jenjang'] ?? '—',
                'serdos'     => $ber,
                'pub'        => $pub, 'pen' => $pen, 'pkm' => $pkm,
            ];
        }

        usort($rows, fn ($a, $b) => ($b['pub'] + $b['pen'] + $b['pkm']) <=> ($a['pub'] + $a['pen'] + $a['pkm']));
        arsort($jabatan);

        $total = $dosen->count();
        return [
            'total_dosen' => $total,
            'resolved'    => collect($rows)->where('resolved', true)->count(),
            'publikasi'   => $totPub,
            'penelitian'  => $totPen,
            'pengabdian'  => $totPkm,
            'serdos'      => $serdos,
            'serdos_pct'  => $total ? round($serdos / $total * 100) : 0,
            's3'          => $pendidikan['S3'],
            'jabatan'     => $jabatan,
            'pendidikan'  => $pendidikan,
            'rows'        => $rows,
        ];
    }

    /**
     * Ringkasan portofolio satu endpoint: total + item terbaru (maks 15).
     * @return array{count:int,items:array<int,array{judul:string,tahun:string}>}
     */
    protected function portofolio(string $path, string $idSdm, string $judulKey): array
    {
        $list = $this->safeGet($path, $idSdm);
        $items = collect($list)->map(fn ($it) => [
            'judul' => (string) ($it[$judulKey] ?? $it['nama_kegiatan'] ?? $it['judul_kegiatan'] ?? '—'),
            'tahun' => (string) ($it['tahun'] ?? $it['tahun_pelaksanaan'] ?? $it['tahun_kegiatan']
                        ?? (($it['tanggal'] ?? $it['tgl_mulai'] ?? '') !== '' ? substr((string) ($it['tanggal'] ?? $it['tgl_mulai']), 0, 4) : '-')),
        ])->sortByDesc('tahun')->take(15)->values()->all();

        return ['count' => count($list), 'items' => $items];
    }

    /** GET yang selalu mengembalikan list (array kosong bila gagal / bukan list). */
    protected function safeGet(string $path, string $idSdm): array
    {
        try {
            $data = $this->sister->get($path, ['id_sdm' => $idSdm]);
            return array_is_list($data) ? $data : ($data ? [$data] : []);
        } catch (\Throwable) {
            return [];
        }
    }

    protected function rankJenjang(?string $j): int
    {
        return self::JENJANG_RANK[strtoupper(trim((string) $j))] ?? 0;
    }
}
