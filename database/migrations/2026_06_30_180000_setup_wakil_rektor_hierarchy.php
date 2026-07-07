<?php

use App\Models\UnitKerja;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Hierarki organisasi: Rektor → Wakil Rektor 1/2/3 → unit-unit di bawahnya.
 * - Tambah tipe unit 'wakil_rektor' + role 'wakil_rektor' (oversight, lihat laporan).
 * - Buat 3 unit WR, lalu pindahkan parent unit terkait (dicocokkan via nama).
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1) Perluas enum tipe_unit.
        DB::statement("ALTER TABLE unit_kerjas MODIFY tipe_unit
            ENUM('universitas','fakultas','program_studi','upt','lembaga','unit_pendukung','wakil_rektor') NOT NULL");

        // 2) Role wakil_rektor (oversight: lihat laporan/capaian, tanpa kelola).
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $wrPerms = [
            'dashboard.view', 'dashboard.prodi',
            'visi_misi.view', 'dokumen.view', 'renstra.view', 'renop.view',
            'standar_mutu.view', 'sasaran_mutu.view', 'monev.view', 'akreditasi.view',
            'pengendalian.view', 'survei.view', 'tracer.view', 'laporan.view', 'laporan.export',
        ];
        foreach ($wrPerms as $p) Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'wakil_rektor', 'guard_name' => 'web'])->syncPermissions($wrPerms);

        // 3) Root universitas.
        $root = UnitKerja::where('tipe_unit', 'universitas')->orderBy('id')->first();
        if (! $root) return;

        $mkWR = fn (string $nama) => UnitKerja::firstOrCreate(
            ['nama_unit' => $nama],
            ['tipe_unit' => 'wakil_rektor', 'parent_id' => $root->id, 'is_active' => true]
        );
        $wr1 = $mkWR('Wakil Rektor 1');
        $wr2 = $mkWR('Wakil Rektor 2');
        $wr3 = $mkWR('Wakil Rektor 3');
        // pastikan parent & tipe benar bila sudah ada.
        foreach ([$wr1, $wr2, $wr3] as $wr) $wr->update(['tipe_unit' => 'wakil_rektor', 'parent_id' => $root->id]);

        $assign = function (array $likes, int $parentId) {
            foreach ($likes as $like) {
                UnitKerja::where('nama_unit', 'like', $like)
                    ->whereNotIn('tipe_unit', ['universitas', 'wakil_rektor', 'program_studi'])
                    ->update(['parent_id' => $parentId]);
            }
        };

        // WR1: rumpun akademik — semua Fakultas + Perpustakaan, Matrikulasi, Kemahasiswaan, Biro Adm. Akademik.
        UnitKerja::where('tipe_unit', 'fakultas')->update(['parent_id' => $wr1->id]);
        $assign(['Perpustakaan%', 'Unit Matrikulasi%', '%Matrikulasi%', 'Kemahasiswaan%', 'Biro Administrasi Akademik%'], $wr1->id);

        // WR2: rumpun administrasi/sumber daya.
        $assign(['Biro Teknologi%', 'Biro Sumber Daya Manusia%', 'Biro Keuangan%', 'Biro Umum%'], $wr2->id);

        // WR3: rumpun eksternal.
        $assign(['Humas%', '%Marketing%', 'Kerjasama%', '%Pusat Karir%'], $wr3->id);

        // LPM & LPPM tetap langsung di bawah Rektor (root) — pastikan.
        UnitKerja::where('nama_unit', 'like', '%Penjaminan Mutu%')->update(['parent_id' => $root->id]);
        UnitKerja::where('nama_unit', 'like', '%Penelitian dan Pengabdian%')->update(['parent_id' => $root->id]);
    }

    public function down(): void
    {
        $root = UnitKerja::where('tipe_unit', 'universitas')->orderBy('id')->first();
        $wrs = UnitKerja::where('tipe_unit', 'wakil_rektor')->get();
        if ($root) {
            foreach ($wrs as $wr) {
                UnitKerja::where('parent_id', $wr->id)->update(['parent_id' => $root->id]);
            }
        }
        UnitKerja::where('tipe_unit', 'wakil_rektor')->delete();

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        Role::where('name', 'wakil_rektor')->where('guard_name', 'web')->first()?->delete();
    }
};
