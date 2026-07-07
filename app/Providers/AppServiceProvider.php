<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Disposisi membuka akses modul: staf yang menerima disposisi AKTIF berjenis tertentu
        // memperoleh izin terkait (lihat/kelola) sehingga rute & menu modul itu terbuka.
        // Pembatasan per-unit tetap ditegakkan di gate masing-masing (canManage…Unit / canHandleRtl).
        $disposisiAbility = [
            'monev.view'            => 'monev',
            'monev.manage'          => 'monev',
            'dokumen.view'          => 'dokumen',
            'dokumen.manage'        => 'dokumen',
            'ami.tindak_lanjut'     => 'ami_rtl',
            'sasaran_mutu.view'     => 'sasaran_mutu',
            'sasaran_mutu.realisasi'=> 'sasaran_mutu',
            'renop.view'            => 'sasaran_mutu',
        ];

        Gate::before(function ($user, string $ability) use ($disposisiAbility) {
            if (isset($disposisiAbility[$ability])
                && method_exists($user, 'hasDisposisiAktifJenis')
                && $user->hasDisposisiAktifJenis($disposisiAbility[$ability])) {
                return true;
            }
            return null; // lanjut ke pemeriksaan izin normal
        });

        // ── Catat aktivitas autentikasi (login / logout / gagal) ke activity log ──
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Login::class, function ($e) {
            activity('auth')->causedBy($e->user)->event('login')
                ->withProperties(['ip' => request()->ip(), 'agent' => substr((string) request()->userAgent(), 0, 255)])
                ->log('Login');
        });
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Logout::class, function ($e) {
            if (! $e->user) return;
            activity('auth')->causedBy($e->user)->event('logout')
                ->withProperties(['ip' => request()->ip()])
                ->log('Logout');
        });
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Failed::class, function ($e) {
            activity('auth')->event('login_gagal')
                ->withProperties(['email' => $e->credentials['email'] ?? null, 'ip' => request()->ip()])
                ->log('Login gagal');
        });

        // ── Catat perubahan ROLE & IZIN (Spatie events_enabled=true) ──
        \Illuminate\Support\Facades\Event::listen(\Spatie\Permission\Events\RoleAttachedEvent::class,
            fn ($e) => $this->catatRbac($e->model, 'role', 'ditambahkan', $e->rolesOrIds));
        \Illuminate\Support\Facades\Event::listen(\Spatie\Permission\Events\RoleDetachedEvent::class,
            fn ($e) => $this->catatRbac($e->model, 'role', 'dicabut', $e->rolesOrIds));
        \Illuminate\Support\Facades\Event::listen(\Spatie\Permission\Events\PermissionAttachedEvent::class,
            fn ($e) => $this->catatRbac($e->model, 'izin', 'ditambahkan', $e->permissionsOrIds));
        \Illuminate\Support\Facades\Event::listen(\Spatie\Permission\Events\PermissionDetachedEvent::class,
            fn ($e) => $this->catatRbac($e->model, 'izin', 'dicabut', $e->permissionsOrIds));
    }

    /** Catat perubahan role/izin ke activity log (log_name 'rbac'). */
    private function catatRbac($model, string $jenis, string $aksi, $raw): void
    {
        try {
            $items = $raw instanceof \Illuminate\Support\Collection ? $raw->all() : (is_array($raw) ? $raw : [$raw]);
            $names = [];
            foreach ($items as $it) {
                if (is_object($it)) {
                    $names[] = $it->name ?? (string) ($it->getKey() ?? '');
                } elseif (is_numeric($it)) {
                    $cls = $jenis === 'role' ? \Spatie\Permission\Models\Role::class : \Spatie\Permission\Models\Permission::class;
                    $names[] = $cls::find($it)?->name ?? ('#' . $it);
                } else {
                    $names[] = (string) $it;
                }
            }
            $names = array_values(array_filter($names, fn ($n) => $n !== ''));
            if (empty($names)) return;

            activity('rbac')
                ->causedBy(auth()->user())
                ->performedOn($model)
                ->event($jenis . '_' . $aksi)
                ->withProperties([
                    $jenis   => $names,
                    'target' => class_basename($model) . ' #' . $model->getKey(),
                ])
                ->log(($jenis === 'role' ? 'Role' : 'Izin') . ' ' . $aksi . ': ' . implode(', ', $names));
        } catch (\Throwable) {
            // Logging tak boleh mengganggu operasi perubahan izin.
        }
    }
}
