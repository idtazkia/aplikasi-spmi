<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Klasifikasi IKU/IKT pada Renstra (pola sama dgn StandarIndikator::klasifikasi) + tambah 14 IKU
 * baru ke 5 Sasaran Strategis Renstra Universitas yang SUDAH ADA (bukan sasaran baru), menutup
 * indikator BAN-PT IAPT 4.1 yang belum terwakili — hasil analisis kesesuaian Renstra vs IAPT
 * (22 Juli 2026). IKU existing yang tak berpadanan langsung ke IAPT direklasifikasi jadi IKT.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ikus', function (Blueprint $table) {
            $table->enum('klasifikasi', ['iku', 'ikt'])->default('iku')->after('sasaran_strategis_id');
        });

        // Reklasifikasi 3 IKU existing (id 5,6,8) yang tak berpadanan langsung ke butir IAPT.
        DB::table('ikus')->whereIn('id', [5, 6, 8])->update(['klasifikasi' => 'ikt']);

        $now = now();
        $createdBy = DB::table('sasaran_strategis')->where('id', 1)->value('created_by') ?? 1;

        $baru = [
            // Sasaran #1 — Penguatan SPMI Berbasis Digital
            1 => [
                ['nama' => 'Pelaksanaan Siklus PPEPP Lengkap per Standar Mutu per Tahun', 'satuan' => '%', 'target' => 100],
                ['nama' => 'Ketepatan Waktu Pelaporan Kinerja PT melalui PD Dikti', 'satuan' => '%', 'target' => 100],
            ],
            // Sasaran #2 — Tata Kelola Akuntabel
            2 => [
                ['nama' => 'Indeks Efektivitas Kepemimpinan Institusi', 'satuan' => 'skor (1–5)', 'target' => 4.00],
                ['nama' => 'Efektivitas Satgas Pencegahan & Penanganan Kekerasan Seksual (PPKS)', 'satuan' => '% laporan tertangani', 'target' => 100],
                ['nama' => 'Tahapan Menuju Status WBK/WBBM', 'satuan' => 'tahap', 'target' => null],
            ],
            // Sasaran #3 — Smart Campus / Relevansi Kurikulum
            3 => [
                ['nama' => 'Persentase Kurikulum Program Studi Tervalidasi OBE/KKNI', 'satuan' => '%', 'target' => 100],
                ['nama' => 'Persentase Kelulusan Tepat Waktu', 'satuan' => '%', 'target' => 60],
                ['nama' => 'Indeks Kepuasan Pengguna Lulusan (Tracer Study)', 'satuan' => 'skor (1–5)', 'target' => 4.00],
            ],
            // Sasaran #4 — Kualifikasi Akademik & Kompetensi SDM
            4 => [
                ['nama' => 'Rasio Mahasiswa Aktif terhadap Dosen Tetap', 'satuan' => 'rasio', 'target' => 40],
                ['nama' => 'Persentase Dosen Tetap Berjabatan Guru Besar & Lektor Kepala', 'satuan' => '%', 'target' => 10],
                ['nama' => 'Persentase Dosen Doktor per Program Studi (minimal)', 'satuan' => '%', 'target' => 20],
            ],
            // Sasaran #5 — Pusat Riset Halal & Digital Entrepreneurship
            5 => [
                ['nama' => 'Jumlah Kegiatan Pengabdian kepada Masyarakat Dosen bersama Mahasiswa per Tahun', 'satuan' => 'kegiatan', 'target' => 30],
                ['nama' => 'Jumlah Mitra Kerjasama Pengabdian kepada Masyarakat', 'satuan' => 'mitra', 'target' => 10],
                ['nama' => 'Jumlah HKI (Paten/Hak Cipta) Dosen Terdaftar per Tahun', 'satuan' => 'HKI', 'target' => 5],
            ],
        ];

        foreach ($baru as $sasaranId => $items) {
            $urutan = (int) (DB::table('ikus')->where('sasaran_strategis_id', $sasaranId)->max('urutan') ?? 0);
            foreach ($items as $item) {
                $urutan++;
                DB::table('ikus')->insert([
                    'sasaran_strategis_id' => $sasaranId,
                    'klasifikasi'          => 'iku',
                    'nama'                 => $item['nama'],
                    'satuan'               => $item['satuan'],
                    'target'               => $item['target'],
                    'urutan'               => $urutan,
                    'created_by'           => $createdBy,
                    'created_at'           => $now,
                    'updated_at'           => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('ikus')->where('nama', 'Pelaksanaan Siklus PPEPP Lengkap per Standar Mutu per Tahun')->delete();
        DB::table('ikus')->where('nama', 'Ketepatan Waktu Pelaporan Kinerja PT melalui PD Dikti')->delete();
        DB::table('ikus')->where('nama', 'Indeks Efektivitas Kepemimpinan Institusi')->delete();
        DB::table('ikus')->where('nama', 'Efektivitas Satgas Pencegahan & Penanganan Kekerasan Seksual (PPKS)')->delete();
        DB::table('ikus')->where('nama', 'Tahapan Menuju Status WBK/WBBM')->delete();
        DB::table('ikus')->where('nama', 'Persentase Kurikulum Program Studi Tervalidasi OBE/KKNI')->delete();
        DB::table('ikus')->where('nama', 'Persentase Kelulusan Tepat Waktu')->delete();
        DB::table('ikus')->where('nama', 'Indeks Kepuasan Pengguna Lulusan (Tracer Study)')->delete();
        DB::table('ikus')->where('nama', 'Rasio Mahasiswa Aktif terhadap Dosen Tetap')->delete();
        DB::table('ikus')->where('nama', 'Persentase Dosen Tetap Berjabatan Guru Besar & Lektor Kepala')->delete();
        DB::table('ikus')->where('nama', 'Persentase Dosen Doktor per Program Studi (minimal)')->delete();
        DB::table('ikus')->where('nama', 'Jumlah Kegiatan Pengabdian kepada Masyarakat Dosen bersama Mahasiswa per Tahun')->delete();
        DB::table('ikus')->where('nama', 'Jumlah Mitra Kerjasama Pengabdian kepada Masyarakat')->delete();
        DB::table('ikus')->where('nama', 'Jumlah HKI (Paten/Hak Cipta) Dosen Terdaftar per Tahun')->delete();

        DB::table('ikus')->whereIn('id', [5, 6, 8])->update(['klasifikasi' => 'iku']);

        Schema::table('ikus', function (Blueprint $table) {
            $table->dropColumn('klasifikasi');
        });
    }
};
