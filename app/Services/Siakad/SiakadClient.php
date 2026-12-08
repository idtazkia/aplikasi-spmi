<?php

namespace App\Services\Siakad;

use Illuminate\Support\Facades\Http;

/**
 * Klien SIAKAD (kontrak resmi dari tim SIAKAD, akses "prestasi:baca" saja):
 *   Auth : header X-Api-Key (statis, tak ada endpoint token)
 *   Data : GET {base_url}/api/integrasi/prestasi
 *   Bukti: GET {base_url}{url}  — $url dari field bukti[].url, root-relative,
 *          SUDAH termasuk prefix /api/..., jangan disusun ulang.
 */
class SiakadClient
{
    public function __construct(
        protected ?string $baseUrl = null,
        protected ?string $apiKey = null,
    ) {
        $this->baseUrl ??= rtrim((string) config('siakad.base_url'), '/');
        $this->apiKey  ??= (string) config('siakad.api_key');
    }

    public function isConfigured(): bool
    {
        return (bool) config('siakad.enabled') && $this->baseUrl !== '' && $this->apiKey !== '';
    }

    protected function assertConfigured(): void
    {
        if (!$this->isConfigured()) {
            throw new SiakadException(
                'Konektor SIAKAD belum dikonfigurasi. Set SIAKAD_ENABLED=true beserta '
                . 'SIAKAD_BASE_URL, SIAKAD_API_KEY di .env.'
            );
        }
    }

    protected function http()
    {
        return Http::timeout((int) config('siakad.timeout', 30))
            ->withHeaders(['X-Api-Key' => $this->apiKey]);
    }

    /** GET endpoint JSON (path root-relative, mis. "/api/integrasi/prestasi"). */
    public function get(string $path, array $query = []): array
    {
        $this->assertConfigured();
        $resp = $this->http()->acceptJson()->get($this->url($path), array_filter(
            $query, fn ($v) => $v !== null && $v !== ''
        ));

        if ($resp->status() === 401) {
            throw new SiakadException('SIAKAD menolak X-Api-Key (401) — kunci tidak ada atau tidak dikenal.');
        }
        if ($resp->status() === 403) {
            throw new SiakadException('SIAKAD: kunci sah tapi tidak berizin "prestasi:baca" (403).');
        }
        if ($resp->failed()) {
            throw new SiakadException("SIAKAD GET {$path} → HTTP {$resp->status()}.");
        }

        return (array) $resp->json();
    }

    /** Unduh berkas biner bukti. $path = bukti[].url APA ADANYA (root-relative). */
    public function download(string $path): array
    {
        $this->assertConfigured();
        $resp = $this->http()->get($this->url($path));

        if ($resp->failed()) {
            throw new SiakadException("SIAKAD unduh {$path} → HTTP {$resp->status()}.");
        }

        return ['content' => $resp->body(), 'mime' => $resp->header('Content-Type') ?: 'application/octet-stream'];
    }

    protected function url(string $path): string
    {
        return $this->baseUrl . '/' . ltrim($path, '/');
    }
}
