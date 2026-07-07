<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\UnitKerja;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $byKode  = fn (string $kode) => UnitKerja::where('kode', $kode)->value('id');
        $univ    = UnitKerja::where('tipe_unit', 'universitas')->value('id');
        $fakultas = UnitKerja::where('tipe_unit', 'fakultas')->orderBy('urutan')->value('id');
        $prodi    = UnitKerja::where('tipe_unit', 'program_studi')->orderBy('id')->first();
        $prodiKaprodi = UnitKerja::where('tipe_unit', 'program_studi')->where('id', '!=', $prodi?->id)->orderBy('id')->value('id') ?? $prodi?->id;

        // [nama, email, nip, unit_id, role]
        $users = [
            ['Administrator SPMI',      'admin@tazkia.ac.id',  '000001', $univ,            'admin'],
            ['Kepala LPM',              'lpm@tazkia.ac.id',    '000002', $byKode('LPM'),   'lpm'],

            // Pimpinan berjenjang
            ['Rektorat (Pimpinan Universitas)', 'rektor@tazkia.ac.id',   '000010', $univ,                'pimpinan_universitas'],
            ['Dekan (Pimpinan Fakultas)',       'dekan@tazkia.ac.id',    '000011', $fakultas,            'pimpinan_fakultas'],
            ['Ketua Program Studi',             'kaprodi@tazkia.ac.id',  '000012', $prodiKaprodi,        'pimpinan_prodi'],
            ['Dosen Prodi',                     'dosen@tazkia.ac.id',    '000013', $prodi?->id,          'dosen'],
            ['Staf Prodi',                      'staf@tazkia.ac.id',     '000014', $prodi?->id,          'staf'],

            // Kepala unit pendukung — semua role 'pimpinan_unit' (dibedakan oleh unit_kerja_id).
            ['Ketua LPPM',         'lppm@tazkia.ac.id',          '000020', $byKode('LPPM'),   'pimpinan_unit'],
            ['Kepala Biro Akademik', 'akademik@tazkia.ac.id',    '000021', $byKode('AKD'),    'pimpinan_unit'],
            ['Kepala Biro TI',     'it@tazkia.ac.id',            '000022', $byKode('IT'),     'pimpinan_unit'],
            ['Kepala Biro SDM',    'sdm@tazkia.ac.id',           '000023', $byKode('SDM'),    'pimpinan_unit'],
            ['Kepala Biro Keuangan', 'keuangan@tazkia.ac.id',    '000024', $byKode('KEU'),    'pimpinan_unit'],
            ['Kepala Biro Umum',   'umum@tazkia.ac.id',          '000025', $byKode('UMUM'),   'pimpinan_unit'],
            ['Koordinator Matrikulasi', 'matrikulasi@tazkia.ac.id', '000026', $byKode('MTK'), 'pimpinan_unit'],
            ['Kepala Perpustakaan', 'perpustakaan@tazkia.ac.id', '000027', $byKode('PERPUS'), 'pimpinan_unit'],
            ['Kepala Humas',       'humas@tazkia.ac.id',         '000028', $byKode('HUMAS'),  'pimpinan_unit'],
            ['Kabag Kemahasiswaan', 'kemahasiswaan@tazkia.ac.id', '000029', $byKode('KMHS'),  'pimpinan_unit'],
            ['Kabag Kerjasama',    'kerjasama@tazkia.ac.id',     '000030', $byKode('KERMA'),  'pimpinan_unit'],
        ];

        // Kapabilitas khusus (di luar hak inti Pimpinan Unit) — diberikan LANGSUNG per-user.
        $ekstraPerEmail = [
            'lppm@tazkia.ac.id'          => ['akreditasi.view', 'pengendalian.view'],
            'akademik@tazkia.ac.id'      => ['standar_mutu.evaluate', 'sasaran_mutu.manage', 'akreditasi.view'],
            'kemahasiswaan@tazkia.ac.id' => ['survei.view', 'survei.manage', 'tracer.view'],
            'kerjasama@tazkia.ac.id'     => ['tracer.view'],
        ];

        foreach ($users as [$nama, $email, $nip, $unitId, $role]) {
            $user = User::updateOrCreate(
                ['email' => $email],
                [
                    'nama_lengkap'  => $nama,
                    'nip'           => $nip,
                    'password'      => bcrypt('password'),
                    'unit_kerja_id' => $unitId,
                    'is_active'     => true,
                ]
            );
            $user->syncRoles([$role]);
            if ($extra = ($ekstraPerEmail[$email] ?? null)) {
                $user->givePermissionTo($extra);
            }
        }

        // Bersihkan user lama yang rolenya sudah dihapus
        $lama = User::where('email', 'pimpinan@tazkia.ac.id')->first();
        $lama?->syncRoles(['pimpinan_fakultas']); // pimpinan@ → tetap dekan agar tak yatim-role
    }
}
