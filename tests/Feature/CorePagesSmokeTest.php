<?php

namespace Tests\Feature;

use App\Models\User;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Jaring regresi murah utk ~100 komponen Livewire aplikasi ini: cukup pastikan tiap
 * halaman utama bisa mount+render tanpa exception sebagai admin (akses penuh via RBAC).
 * Tak menguji isi/logika tiap halaman — itu tugas test lain yg lebih spesifik — tapi
 * ini akan menangkap persis jenis masalah yang kejadian manual sebelumnya di sesi ini:
 * blade pecah, view cache basi, kolom/relasi yg direname tapi referensinya ketinggalan.
 *
 * Daftar komponen: diambil dari yg TIDAK butuh parameter mount() (mount() tanpa args
 * atau tak punya mount() sama sekali). Komponen yg wajib menerima model (Show/Edit per
 * record) sengaja tak dimasukkan di sini — itu perlu fixture per komponen.
 */
class CorePagesSmokeTest extends TestCase
{
    public static function komponenProvider(): array
    {
        return [
            ['App\\Livewire\\Dashboard'],
            ['App\\Livewire\\Profile'],
            ['App\\Livewire\\Calendar\\Index'],
            ['App\\Livewire\\Notifikasi\\Index'],
            ['App\\Livewire\\Notifikasi\\Bell'],
            ['App\\Livewire\\Disposisi\\Index'],
            ['App\\Livewire\\Dokumen\\Library'],
            ['App\\Livewire\\Dokumen\\Referensi'],
            ['App\\Livewire\\DokumenMutu\\Kebijakan\\Index'],
            ['App\\Livewire\\DokumenMutu\\Manual\\Index'],
            ['App\\Livewire\\DokumenMutu\\Formulir\\Index'],
            ['App\\Livewire\\Mutu\\StandarIndex'],
            ['App\\Livewire\\Mutu\\SasaranIndex'],
            ['App\\Livewire\\VisiMisi\\Index'],
            ['App\\Livewire\\Perencanaan\\Rip\\Index'],
            ['App\\Livewire\\Perencanaan\\Renstra\\Index'],
            ['App\\Livewire\\Perencanaan\\Renop\\Index'],
            ['App\\Livewire\\Perencanaan\\Roadmap'],
            ['App\\Livewire\\Monev\\Periode\\Index'],
            ['App\\Livewire\\Monev\\Monitoring'],
            ['App\\Livewire\\Monev\\Pelaksanaan\\Index'],
            ['App\\Livewire\\Ami\\Periode\\Index'],
            ['App\\Livewire\\Ami\\Jadwal\\Index'],
            ['App\\Livewire\\Ami\\Temuan\\Index'],
            ['App\\Livewire\\Ami\\Auditor\\Index'],
            ['App\\Livewire\\Ami\\Laporan\\Index'],
            ['App\\Livewire\\Pengendalian\\Rtm\\Index'],
            ['App\\Livewire\\Pengendalian\\Ci\\Index'],
            ['App\\Livewire\\Pengendalian\\Benchmarking\\Index'],
            ['App\\Livewire\\Pengendalian\\RevisiStandar\\Index'],
            ['App\\Livewire\\DampakTridarma\\Index'],
            ['App\\Livewire\\Histori\\Tahunan'],
            ['App\\Livewire\\Tracer\\Index'],
            ['App\\Livewire\\Survei\\Index'],
            ['App\\Livewire\\Reports\\Center'],
            ['App\\Livewire\\Approval\\Workflow\\Index'],
            ['App\\Livewire\\Approval\\Request\\Index'],
            ['App\\Livewire\\Akreditasi\\Proses\\Index'],
            ['App\\Livewire\\Akreditasi\\Capaian'],
            ['App\\Livewire\\Akreditasi\\Prediksi'],
            ['App\\Livewire\\Akreditasi\\Master\\Index'],
            ['App\\Livewire\\Akreditasi\\Matriks\\Editor'],
            ['App\\Livewire\\Akreditasi\\Institusi\\Index'],
            ['App\\Livewire\\Akreditasi\\Institusi\\Profil'],
            ['App\\Livewire\\Akreditasi\\Lkps\\Dashboard'],
            ['App\\Livewire\\Akreditasi\\Lkps\\DataMetrik'],
            ['App\\Livewire\\Akreditasi\\Lkps\\RekapTs'],
            ['App\\Livewire\\Akreditasi\\Lkps\\LkptDashboard'],
            ['App\\Livewire\\Akreditasi\\Lkps\\DashboardTridharma'],
            ['App\\Livewire\\Akreditasi\\Lkps\\ProfilDosen'],
            ['App\\Livewire\\Admin\\Master\\Index'],
            ['App\\Livewire\\Admin\\Master\\ProgramStudiManager'],
            ['App\\Livewire\\Admin\\Master\\UnitKerjaManager'],
            ['App\\Livewire\\Admin\\Master\\TahunAkademikManager'],
            ['App\\Livewire\\Admin\\Users\\Index'],
            ['App\\Livewire\\Admin\\ActivityLog\\Index'],
        ];
    }

    #[DataProvider('komponenProvider')]
    public function test_halaman_render_tanpa_exception(string $class): void
    {
        $admin = User::where('email', 'admin@tazkia.ac.id')->firstOrFail();

        Livewire::actingAs($admin)->test($class)->assertOk();
    }
}
