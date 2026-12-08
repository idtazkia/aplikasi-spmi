<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            // Master data
            'master.view', 'master.manage',
            // Perencanaan
            'rip.view', 'rip.manage',
            'renstra.view', 'renstra.manage',
            'renop.view', 'renop.manage',
            // Mutu
            'sasaran_mutu.view', 'sasaran_mutu.manage', 'sasaran_mutu.realisasi',
            'standar_mutu.view', 'standar_mutu.manage', 'standar_mutu.evaluate',
            // Dokumen & VMT
            'visi_misi.view', 'visi_misi.manage',
            'dokumen.view', 'dokumen.manage',
            // Akreditasi
            'akreditasi.view', 'akreditasi.manage',
            // Monev / AMI / Pengendalian
            'monev.view', 'monev.manage',
            'ami.view', 'ami.manage', 'ami.tindak_lanjut', 'ami.audit',
            'pengendalian.view', 'pengendalian.manage',
            // Survei / Tracer
            'survei.view', 'survei.manage',
            'tracer.view', 'tracer.manage',
            // Dashboard
            'dashboard.view', 'dashboard.institusi', 'dashboard.prodi',
            // Laporan
            'laporan.view', 'laporan.export',
            // Pengguna
            'users.manage',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        // Hak kelola lingkup unit (dipakai pimpinan fakultas & prodi — beda hanya pada scoping unit)
        $pimpinanScope = [
            'dashboard.view', 'dashboard.prodi',
            'visi_misi.view', 'visi_misi.manage', 'dokumen.view', 'dokumen.manage',
            'rip.view', 'renstra.view', 'renstra.manage', 'renop.view', 'renop.manage',
            'standar_mutu.view', 'standar_mutu.evaluate', 'standar_mutu.manage',
            'sasaran_mutu.view', 'sasaran_mutu.manage', 'sasaran_mutu.realisasi',
            'akreditasi.view', 'akreditasi.manage',
            'monev.view', 'monev.manage',
            'ami.tindak_lanjut',
            'pengendalian.view', 'pengendalian.manage',
            'survei.view', 'survei.manage',
            'tracer.view', 'tracer.manage',
            'laporan.view', 'laporan.export',
        ];

        // Hak INTI kepala unit pendukung (Biro/Lembaga/Bagian) — satu role generik 'pimpinan_unit'.
        // Unit yang dikelola dibedakan oleh unit_kerja_id (scoping otomatis), BUKAN oleh role.
        // Kapabilitas khusus (survei, tracer, akreditasi, pengendalian) diberikan LANGSUNG per-user.
        $supportBase = [
            'dashboard.view',
            'visi_misi.view', 'visi_misi.manage', 'dokumen.view', 'dokumen.manage',
            'renstra.view', 'renstra.manage', 'renop.view', 'renop.manage',
            'standar_mutu.view', 'standar_mutu.manage',
            'sasaran_mutu.view', 'sasaran_mutu.realisasi',
            'monev.view', 'monev.manage', 'ami.tindak_lanjut',
            'laporan.view', 'laporan.export',
        ];

        $roles = [
            // ===== Inti =====
            'admin' => $permissions,
            'lpm'   => array_values(array_filter($permissions, fn ($p) => $p !== 'users.manage')),

            // ===== Pimpinan berjenjang (scoping otomatis dari unit) =====
            'pimpinan_universitas' => array_values(array_filter($permissions, fn ($p) => !in_array($p, ['users.manage', 'master.manage', 'master.view'], true))),

            // Wakil Rektor — OVERSIGHT: melihat laporan/capaian seluruh unit di bawahnya (rekursif), tanpa kelola.
            'wakil_rektor' => [
                'dashboard.view', 'dashboard.prodi',
                'visi_misi.view', 'dokumen.view', 'renstra.view', 'renop.view',
                'standar_mutu.view', 'sasaran_mutu.view', 'monev.view', 'akreditasi.view',
                'pengendalian.view', 'survei.view', 'tracer.view', 'laporan.view', 'laporan.export',
            ],
            'pimpinan_fakultas' => $pimpinanScope,
            'pimpinan_prodi'    => $pimpinanScope,

            // ===== Kepala unit pendukung (generik) =====
            'pimpinan_unit' => $supportBase,

            // ===== Dosen (akademik) — lingkup individu akademik; TANPA akreditasi/laporan/tracer
            // (itu ranah pengelola). Menu Akreditasi, Report Center/Histori, & Tracer disembunyikan. =====
            'dosen' => [
                'dashboard.view', 'visi_misi.view', 'dokumen.view',
                'renop.view', 'standar_mutu.view',
                'sasaran_mutu.view', 'sasaran_mutu.realisasi',
            ],

            // ===== Staf (administratif) — default TANPA akses; wewenang hanya dari DISPOSISI atasan. =====
            'staf' => [
                'dashboard.view',
            ],

            // ===== Asesor Internal — HANYA menu Akreditasi (lihat + kelola data LKPS/LED/proses). =====
            'asesor_internal' => [
                'dashboard.view', 'akreditasi.view', 'akreditasi.manage',
            ],
        ];

        foreach ($roles as $roleName => $rolePermissions) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $role->syncPermissions(array_values($rolePermissions));
        }

        // Migrasi role per-unit LAMA → 'pimpinan_unit'. Kapabilitas khusus tiap unit
        // dipindah jadi permission LANGSUNG pada user terkait, lalu role lama dihapus.
        $unitLama = [
            'lppm'          => ['akreditasi.view', 'pengendalian.view'],
            'akademik'      => ['standar_mutu.evaluate', 'sasaran_mutu.manage', 'akreditasi.view'],
            'kemahasiswaan' => ['survei.view', 'survei.manage', 'tracer.view'],
            'kerjasama'     => ['tracer.view'],
            'it' => [], 'sdm' => [], 'keuangan' => [], 'umum' => [],
            'matrikulasi' => [], 'perpustakaan' => [], 'humas' => [],
        ];
        foreach ($unitLama as $namaLama => $ekstra) {
            $roleLama = Role::where('name', $namaLama)->first();
            if (! $roleLama) continue;
            foreach ($roleLama->users()->get() as $u) {
                $u->syncRoles(['pimpinan_unit']);
                if ($ekstra) $u->givePermissionTo($ekstra);
            }
            $roleLama->delete();
        }
    }
}
