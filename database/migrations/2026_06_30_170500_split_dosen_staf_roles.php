<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Pisahkan role 'dosen_staf' menjadi 'dosen' (akademik) & 'staf' (administratif, default tanpa akses).
 * Pengguna 'dosen_staf' lama dipindah ke 'dosen' agar akses tidak hilang.
 */
return new class extends Migration
{
    public function up(): void
    {
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        $dosenPerms = [
            'dashboard.view', 'visi_misi.view', 'dokumen.view', 'renop.view', 'standar_mutu.view',
            'sasaran_mutu.view', 'sasaran_mutu.realisasi', 'akreditasi.view', 'tracer.view', 'laporan.view',
        ];
        foreach (array_unique([...$dosenPerms, 'dashboard.view']) as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }

        $dosen = Role::firstOrCreate(['name' => 'dosen', 'guard_name' => 'web']);
        $dosen->syncPermissions($dosenPerms);

        $staf = Role::firstOrCreate(['name' => 'staf', 'guard_name' => 'web']);
        $staf->syncPermissions(['dashboard.view']);

        // Pindahkan semua pengguna 'dosen_staf' → 'dosen', lalu hapus role lama.
        // (Hindari subquery ke tabel yang sama saat UPDATE — tidak didukung MySQL.)
        $old = Role::where('name', 'dosen_staf')->where('guard_name', 'web')->first();
        if ($old) {
            $rows = DB::table('model_has_roles')->where('role_id', $old->id)->get();
            foreach ($rows as $row) {
                $sudahDosen = DB::table('model_has_roles')
                    ->where('role_id', $dosen->id)
                    ->where('model_id', $row->model_id)
                    ->where('model_type', $row->model_type)->exists();
                $key = DB::table('model_has_roles')
                    ->where('role_id', $old->id)
                    ->where('model_id', $row->model_id)
                    ->where('model_type', $row->model_type);
                $sudahDosen ? $key->delete() : $key->update(['role_id' => $dosen->id]);
            }
            $old->delete();
        }

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $old = Role::firstOrCreate(['name' => 'dosen_staf', 'guard_name' => 'web']);
        $dosen = Role::where('name', 'dosen')->where('guard_name', 'web')->first();
        if ($dosen) {
            DB::table('model_has_roles')->where('role_id', $dosen->id)->update(['role_id' => $old->id]);
        }
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
