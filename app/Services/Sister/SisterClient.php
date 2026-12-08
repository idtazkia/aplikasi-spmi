<?php

namespace App\Services\Sister;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Klien SISTER (kontrak REST resmi — Pusat Informasi API SISTER):
 *   Auth : POST {base}/authorize {username,password,id_pengguna} → token (60 mnt)
 *   Data : GET  {base}/{path}    header Authorization: Bearer {token}
 *
 * Identitas dosen di SISTER = id_sdm (di-resolve dari NIDN via endpoint referensi).
 * Aman: melempar SisterException bila belum dikonfigurasi (caller menangani no-op).
 */
class SisterClient
{
    public function __construct(
        protected ?string $baseUrl = null,
        protected ?string $username = null,
        protected ?string $password = null,
        protected ?string $idPengguna = null,
    ) {
        $this->baseUrl    ??= rtrim((string) config('sister.base_url'), '/');
        $this->username   ??= (string) config('sister.username');
        $this->password   ??= (string) config('sister.password');
        $this->idPengguna ??= (string) config('sister.id_pengguna');
    }

    public function isConfigured(): bool
    {
        return (bool) config('sister.enabled')
            && $this->baseUrl !== '' && $this->username !== '' && $this->password !== '';
    }

    protected function assertConfigured(): void
    {
        if (!$this->isConfigured()) {
            throw new SisterException(
                'Konektor SISTER belum dikonfigurasi. Set SISTER_ENABLED=true beserta '
                . 'SISTER_BASE_URL, SISTER_USERNAME, SISTER_PASSWORD, SISTER_ID_PENGGUNA di .env.'
            );
        }
    }

    /** Token Bearer (POST /authorize), di-cache. */
    public function getToken(bool $force = false): string
    {
        $this->assertConfigured();
        $cacheKey = 'sister_token_' . md5($this->baseUrl . $this->username);
        if (!$force && ($cached = Cache::get($cacheKey))) return $cached;

        $resp = $this->http()->asJson()->post($this->url(config('sister.auth.endpoint', 'authorize')), array_filter([
            'username'    => $this->username,
            'password'    => $this->password,
            'id_pengguna' => $this->idPengguna ?: null,
        ], fn ($v) => $v !== null));

        if ($resp->failed()) {
            throw new SisterException("Authorize SISTER gagal: HTTP {$resp->status()}.");
        }
        $json  = (array) $resp->json();
        $token = data_get($json, config('sister.auth.token_path', 'token')) ?? data_get($json, 'data.token');
        if (!$token) {
            throw new SisterException('Token SISTER tidak ditemukan pada respons authorize.');
        }

        Cache::put($cacheKey, $token, (int) config('sister.token_ttl', 3600));
        return (string) $token;
    }

    /** GET resource dengan Bearer token → array data hasil. */
    public function get(string $path, array $query = []): array
    {
        $this->assertConfigured();
        $query = array_filter($query, fn ($v) => $v !== null && $v !== '');

        $call = fn (string $tok) => $this->http()->withToken($tok)->acceptJson()->get($this->url($path), $query);

        $resp = $call($this->getToken());
        if ($resp->status() === 401) {                 // token kedaluwarsa → refresh sekali
            $resp = $call($this->getToken(true));
        }
        if ($resp->failed()) {
            throw new SisterException("SISTER GET {$path} → HTTP {$resp->status()}.");
        }

        $json = $resp->json();
        return (array) (data_get($json, config('sister.request.data_path', 'data')) ?? $json);
    }

    /** Baris referensi SDM dosen dari NIDN (berisi id_sdm, nama_sdm, …). Null bila tak ketemu. */
    public function sdmByNidn(string $nidn): ?array
    {
        if ($nidn === '') return null;
        try {
            $data = $this->get((string) config('sister.referensi_sdm', 'referensi/sdm'), ['nidn' => $nidn]);
            $row  = array_is_list($data) ? ($data[0] ?? null) : ($data ?: null);
            return $row ?: null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** Resolusi id_sdm dosen dari NIDN. Null bila tak ketemu. */
    public function idSdmByNidn(string $nidn): ?string
    {
        $row = $this->sdmByNidn($nidn);
        return $row ? ((string) (data_get($row, 'id_sdm') ?: '') ?: null) : null;
    }

    /**
     * Hitung item portofolio dosen pada satu endpoint, opsional difilter tahun.
     * @param array<int,int> $tahunWindow tahun-tahun yang dihitung (kosong = semua)
     */
    public function countItems(string $path, string $idSdm, array $tahunWindow = []): int
    {
        $data = $this->get($path, ['id_sdm' => $idSdm]);
        if (!array_is_list($data)) $data = $data ? [$data] : [];
        if (empty($tahunWindow)) return count($data);

        return collect($data)->filter(function ($item) use ($tahunWindow) {
            $raw = data_get($item, 'tahun')
                ?? data_get($item, 'tahun_pelaksanaan')
                ?? data_get($item, 'tahun_kegiatan')
                ?? Str::substr((string) (data_get($item, 'tanggal') ?? data_get($item, 'tgl_mulai') ?? ''), 0, 4);
            return in_array((int) $raw, $tahunWindow, true);
        })->count();
    }

    /**
     * Unduh berkas biner dokumen SISTER — GET /dokumen/{id}/download.
     * (/dokumen/{id} tanpa suffix cuma balas metadata JSON, bukan berkasnya.)
     * @return array{content:string,mime:string}
     */
    public function downloadDokumen(string $id): array
    {
        $this->assertConfigured();
        $call = fn (string $tok) => $this->http()->withToken($tok)->get($this->url("dokumen/{$id}/download"));

        $resp = $call($this->getToken());
        if ($resp->status() === 401) $resp = $call($this->getToken(true));
        if ($resp->failed()) {
            throw new SisterException("SISTER unduh dokumen {$id} gagal: HTTP {$resp->status()}.");
        }

        return ['content' => $resp->body(), 'mime' => $resp->header('Content-Type') ?: 'application/octet-stream'];
    }

    /**
     * Unduh foto profil SDM — GET /data_pribadi/foto/{id_sdm}.
     * Body kosong (belum pernah unggah foto) bukan error → content '' , bukan exception.
     * @return array{content:string,mime:string}
     */
    public function downloadFoto(string $idSdm): array
    {
        $this->assertConfigured();
        $call = fn (string $tok) => $this->http()->withToken($tok)->get($this->url("data_pribadi/foto/{$idSdm}"));

        $resp = $call($this->getToken());
        if ($resp->status() === 401) $resp = $call($this->getToken(true));
        if ($resp->failed()) {
            throw new SisterException("SISTER unduh foto {$idSdm} gagal: HTTP {$resp->status()}.");
        }

        return ['content' => $resp->body(), 'mime' => $resp->header('Content-Type') ?: 'application/octet-stream'];
    }

    protected function http()
    {
        return Http::timeout((int) config('sister.timeout', 30))
            ->withOptions(['verify' => (bool) config('sister.verify_ssl', true)]);
    }

    protected function url(string $path): string
    {
        return $this->baseUrl . '/' . ltrim($path, '/');
    }
}
