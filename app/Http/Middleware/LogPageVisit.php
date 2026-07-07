<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mencatat kunjungan halaman (buka menu) oleh pengguna login ke activity log
 * (log_name = 'navigasi'). Hanya GET halaman ber-nama route; di-throttle 60 detik
 * per pengguna+route agar tidak membanjiri (mis. prefetch wire:navigate / re-render).
 */
class LogPageVisit
{
    /** Route yang tidak perlu dicatat. */
    private const SKIP = [
        'login', 'logout', 'password.request', 'password.reset', 'password.email',
        'calendar.events', 'survei.public',
        'context.set', 'context.auditor', // dicatat khusus sbg log 'konteks', bukan navigasi
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            $user = $request->user();
            $name = $request->route()?->getName();

            $eligible = $user
                && $request->isMethod('get')
                && ! $request->ajax()
                && ! $request->hasHeader('X-Livewire')
                && ! $request->is('livewire/*', 'api/*', 'up')
                && $response->getStatusCode() < 400;

            if ($eligible) {
                // 1) Unduh/ekspor berkas (PDF/Excel/CSV) → dicatat khusus sbg 'ekspor'.
                $ct = strtolower((string) $response->headers->get('content-type'));
                $cd = strtolower((string) $response->headers->get('content-disposition'));
                $isUnduh = str_contains($cd, 'attachment')
                    || str_contains($ct, 'pdf')
                    || str_contains($ct, 'spreadsheet') || str_contains($ct, 'excel')
                    || str_contains($ct, 'csv');

                if ($isUnduh) {
                    $file = null;
                    if (preg_match('/filename\*?=(?:UTF-8\'\')?"?([^";]+)"?/i', (string) $response->headers->get('content-disposition'), $m)) {
                        $file = rawurldecode($m[1]);
                    }
                    activity('ekspor')->causedBy($user)->event('unduh')
                        ->withProperties(['route' => $name, 'url' => $request->fullUrl(), 'file' => $file, 'ip' => $request->ip()])
                        ->log('Ekspor/unduh: ' . ($file ?: ($name ? $this->labelRoute($name) : $request->path())));
                } elseif ($name !== null && ! in_array($name, self::SKIP, true)) {
                    // 2) Kunjungan halaman (buka menu) → 'navigasi', di-throttle 60 dtk/route.
                    $key = "pv:{$user->id}:{$name}";
                    if (Cache::add($key, 1, now()->addSeconds(60))) {
                        activity('navigasi')->causedBy($user)
                            ->withProperties(['route' => $name, 'url' => $request->fullUrl(), 'ip' => $request->ip()])
                            ->log('Membuka ' . $this->labelRoute($name));
                    }
                }
            }
        } catch (\Throwable) {
            // Jangan pernah mengganggu respons hanya karena logging gagal.
        }

        return $response;
    }

    /** Label ramah dari nama route (mis. "ami.pelaksanaan.show" → "Ami / Pelaksanaan / Show"). */
    private function labelRoute(string $name): string
    {
        return collect(explode('.', $name))
            ->map(fn ($p) => ucfirst(str_replace(['-', '_'], ' ', $p)))
            ->implode(' / ');
    }
}
