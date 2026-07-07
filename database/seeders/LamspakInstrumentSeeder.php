<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\AkreditasiInstrument;
use App\Models\InstrumentCriteria;
use App\Models\ProgramStudi;

/**
 * LAMSPAK — Lembaga Akreditasi Mandiri rumpun Ilmu Sosial, Politik, Administrasi, dan Komunikasi.
 * Mengakreditasi prodi rumpun komunikasi termasuk Komunikasi dan Penyiaran Islam (KPI).
 * Peringkat: Terakreditasi / Terakreditasi Unggul / Tidak Terakreditasi (skala 400, 9 kriteria).
 * Idempotent: aman dijalankan ulang.
 */
class LamspakInstrumentSeeder extends Seeder
{
    public function run(): void
    {
        $lamspak = AkreditasiInstrument::updateOrCreate(
            ['kode' => 'lamspak'],
            [
                'nama' => 'LAMSPAK (Sosial, Politik, Administrasi, Komunikasi)',
                'level' => 'program_studi',
                'lembaga' => 'LAMSPAK',
                'skor_maksimal' => 400,
                'grade_thresholds' => ['terakreditasi' => 200, 'unggul' => 361],
                'deskripsi' => 'LAM rumpun Ilmu Sosial, Politik, Administrasi, dan Komunikasi — termasuk Komunikasi dan Penyiaran Islam (KPI). Peringkat: Terakreditasi / Terakreditasi Unggul / Tidak Terakreditasi.',
                'is_active' => true,
            ]
        );

        // 9 kriteria standar LAM (selaras format LAMSOSHUM).
        $criterias = [
            ['kode' => 'C1', 'nama' => 'Visi, Misi, Tujuan, dan Strategi', 'bobot' => 5, 'urutan' => 1],
            ['kode' => 'C2', 'nama' => 'Tata Pamong, Tata Kelola, dan Kerjasama', 'bobot' => 10, 'urutan' => 2],
            ['kode' => 'C3', 'nama' => 'Mahasiswa', 'bobot' => 10, 'urutan' => 3],
            ['kode' => 'C4', 'nama' => 'Sumber Daya Manusia', 'bobot' => 15, 'urutan' => 4],
            ['kode' => 'C5', 'nama' => 'Keuangan, Sarana, dan Prasarana', 'bobot' => 10, 'urutan' => 5],
            ['kode' => 'C6', 'nama' => 'Pendidikan', 'bobot' => 20, 'urutan' => 6],
            ['kode' => 'C7', 'nama' => 'Penelitian', 'bobot' => 10, 'urutan' => 7],
            ['kode' => 'C8', 'nama' => 'Pengabdian kepada Masyarakat', 'bobot' => 10, 'urutan' => 8],
            ['kode' => 'C9', 'nama' => 'Luaran dan Capaian Tridharma', 'bobot' => 10, 'urutan' => 9],
        ];
        InstrumentCriteria::where('akreditasi_instrument_id', $lamspak->id)->delete();
        foreach ($criterias as $c) {
            InstrumentCriteria::create(array_merge($c, [
                'akreditasi_instrument_id' => $lamspak->id,
                'kategori' => 'umum',
            ]));
        }

        // Alihkan prodi Komunikasi dan Penyiaran Islam (KPI) ke LAMSPAK.
        $diubah = ProgramStudi::where('nama', 'like', '%Komunikasi%Penyiaran%')
            ->orWhere('nama', 'like', '%Penyiaran Islam%')
            ->get();
        foreach ($diubah as $prodi) {
            $prodi->update(['akreditasi_instrument_id' => $lamspak->id]);
            $this->command?->info("Prodi '{$prodi->nama}' dialihkan ke LAMSPAK.");
        }
    }
}
