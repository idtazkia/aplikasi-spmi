<?php

namespace App\Services\Pddikti;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Klien low-level PDDikti Feeder (Neo Feeder Web Service v2.1).
 *
 * Kontrak:
 *   POST {base_url}  body JSON {"act": "...", ...}
 *   GetToken → {"error_code":"0","data":{"token":"..."}}
 *   GetListXxx (pakai token) → {"error_code":"0","data":[...]}
 */
class PddiktiClient
{
    public function __construct(
        protected ?string $baseUrl = null,
        protected ?string $username = null,
        protected ?string $password = null,
    ) {
        $this->baseUrl  ??= (string) config('pddikti.base_url');
        $this->username ??= (string) config('pddikti.username');
        $this->password ??= (string) config('pddikti.password');
    }

    public function isConfigured(): bool
    {
        return config('pddikti.enabled')
            && $this->baseUrl !== ''
            && $this->username !== ''
            && $this->password !== '';
    }

    protected function assertConfigured(): void
    {
        if (!$this->isConfigured()) {
            throw new PddiktiException(
                'Konektor PDDikti belum dikonfigurasi. Set PDDIKTI_ENABLED=true beserta '
                . 'PDDIKTI_BASE_URL, PDDIKTI_USERNAME, PDDIKTI_PASSWORD di .env.'
            );
        }
    }

    /**
     * Ambil token (di-cache sesuai token_ttl). $force untuk paksa refresh.
     */
    public function getToken(bool $force = false): string
    {
        $this->assertConfigured();
        $cacheKey = 'pddikti_token_' . md5($this->baseUrl . $this->username);

        if (!$force) {
            $cached = Cache::get($cacheKey);
            if ($cached) return $cached;
        }

        $resp = $this->post([
            'act'      => 'GetToken',
            'username' => $this->username,
            'password' => $this->password,
        ]);

        $token = data_get($resp, 'data.token');
        if (!$token) {
            throw new PddiktiException('Gagal memperoleh token PDDikti: '
                . data_get($resp, 'error_desc', 'respons tidak terduga'));
        }

        Cache::put($cacheKey, $token, (int) config('pddikti.token_ttl', 3600));
        return $token;
    }

    /**
     * Jalankan satu aksi data dengan token. Mengembalikan array `data`.
     */
    public function request(string $act, array $params = [], int $limit = 0, int $offset = 0): array
    {
        $this->assertConfigured();

        $payload = array_merge([
            'act'    => $act,
            'token'  => $this->getToken(),
            'filter' => '',
            'order'  => '',
            'limit'  => $limit,
            'offset' => $offset,
        ], $params);

        $resp = $this->post($payload);

        // Token kedaluwarsa → refresh sekali lalu ulangi
        if ((string) data_get($resp, 'error_code') !== '0'
            && str_contains(strtolower((string) data_get($resp, 'error_desc', '')), 'token')) {
            $payload['token'] = $this->getToken(true);
            $resp = $this->post($payload);
        }

        if ((string) data_get($resp, 'error_code') !== '0') {
            throw new PddiktiException("PDDikti '{$act}' gagal: " . data_get($resp, 'error_desc', '?'));
        }

        return (array) data_get($resp, 'data', []);
    }

    /**
     * Hitung jumlah baris untuk suatu act+filter.
     * Pakai count_act (mis. GetCountDosen) bila tersedia; selain itu fallback
     * mengambil list lalu menghitung.
     */
    public function count(string $listAct, string $filter, ?string $countAct = null): int
    {
        if ($countAct) {
            $data = $this->request($countAct, ['filter' => $filter]);
            // GetCountXxx umumnya mengembalikan angka langsung atau {"count":N}
            if (is_numeric($data)) return (int) $data;
            return (int) (data_get($data, 'count') ?? data_get($data, '0') ?? 0);
        }

        // Fallback: ambil list dengan limit besar lalu hitung
        $data = $this->request($listAct, ['filter' => $filter], limit: 100000);
        return is_array($data) ? count($data) : 0;
    }

    protected function post(array $body): array
    {
        $response = Http::timeout((int) config('pddikti.timeout', 30))
            ->withOptions(['verify' => (bool) config('pddikti.verify_ssl', true)])
            ->acceptJson()
            ->asJson()
            ->post($this->baseUrl, $body);

        if ($response->failed()) {
            throw new PddiktiException("HTTP {$response->status()} dari PDDikti Feeder.");
        }

        return (array) $response->json();
    }
}
