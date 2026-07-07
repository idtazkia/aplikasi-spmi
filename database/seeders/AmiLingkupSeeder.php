<?php

namespace Database\Seeders;

use App\Models\AmiLingkupReferensi;
use Illuminate\Database\Seeder;

/**
 * Template Lingkup Audit Mutu Internal — Tabel 1 Panduan AMI Universitas Islam Tazkia 2025.
 * 11 dokumen, 69 butir lingkup audit (daftar tilik).
 */
class AmiLingkupSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            [1, 'Statuta, Renstra dan Uraian Tugas', [
                'Adanya milestone pencapaian visi dalam jangka panjang',
                'Pedoman/SOP dalam penyusunan program dan sasaran',
                'Tersedia indikator dan sasaran pencapaian kebijakan fakultas tahunan',
                'Kebijakan dan program kerja prioritas tertuang dalam perencanaan fakultas (RKAKL-POK)',
                'Evaluasi ketercapaian program dan sasaran (output-outcome) POK',
                'Ketersediaan SK Rektor tentang Uraian Tugas',
                'Tersedia pedoman penilaian dan pengukuran kinerja pegawai sesuai uraian tugas',
                'Feedback manajerial',
            ]],
            [2, 'Kebijakan & Peraturan Akademik, Kode Etik, Spesifikasi Jurusan', [
                'Ketersediaan peraturan dan kebijakan akademik',
                'Ketersediaan standar mutu akademik',
                'Ketersediaan kode etik mahasiswa',
                'Ketersediaan spesifikasi jurusan',
            ]],
            [3, 'Dosen Wali', [
                'Jumlah pertemuan perwalian',
                'Pengendalian perwalian',
            ]],
            [4, 'Perkuliahan', [
                'Ketersediaan RPS',
                'Ketersediaan Kontrak Perkuliahan',
                'Kualifikasi Dosen',
                'Ketersediaan Fasilitas',
                'Kesiapan Jadwal Kuliah',
                'Ketersediaan buku Panduan Akademik',
                'Jumlah mahasiswa KRS tepat waktu',
                'Ketersediaan buku ajar/handout',
                'Koordinator MK paralel',
                'Jumlah kehadiran dosen',
                'Kehadiran mahasiswa',
                'Kesesuaian mengajar dengan RPS',
                'Evaluasi Perkuliahan',
            ]],
            [5, 'Pengendalian Proses Ujian Sarjana dan Pascasarjana', [
                'Sarana dan prasarana ujian',
                'Jadwal ujian, kehadiran dosen pengampu',
                'Ketersediaan soal ujian',
                'Soal ujian yang diralat',
                'Pengiriman lembar jawab',
                'Nilai ujian diterima',
                'Standarisasi soal ujian',
            ]],
            [6, 'Desain & Pengendalian Kurikulum Sarjana dan Pascasarjana', [
                'Arsip RPS dan Kurikulum',
                'Pengesahan RPS',
                'Evaluasi RPS dan Kurikulum',
                'Pihak-pihak yang terlibat dalam pengembangan kurikulum (dosen, pakar, mahasiswa, stakeholders)',
                'Pengembangan kurikulum didukung pendanaan, pedoman/SOP, dan jangka waktu penggunaan',
                'Kelengkapan komposisi kurikulum (karakter keislaman, keahlian khusus, keahlian berkarya, kecakapan sosial)',
            ]],
            [7, 'SOP Skripsi, Komprehensif dan Yudisium', [
                'Pemetaan dosen pembimbing',
                'Jumlah pertemuan pembimbingan',
                'Pemetaan judul skripsi',
                'Ketepatan waktu mulai skripsi',
                'Materi skripsi berhubungan dengan integrasi keislaman',
            ]],
            [8, 'Dosen dan SDM', [
                'Rekruitmen dosen tidak tetap & dosen tetap',
                'Ketentuan tentang pengelolaan SDM',
                'Ketersediaan dosen tetap dan tidak tetap',
                'Dosen yang mengajar menggunakan buku ajar buatan sendiri',
                'Reputasi dosen bagi mahasiswa',
                'Reputasi tendik bagi mahasiswa',
                'Reputasi tendik bagi dosen',
                'Dosen memiliki kualifikasi pendidikan doktor',
                'Penelitian Integratif',
                'Jumlah karya ilmiah dosen di jurnal terakreditasi dan jurnal internasional',
            ]],
            [9, 'Wisuda/Lulusan', [
                'Keterlibatan pengguna lulusan',
                'Pembekalan calon lulusan',
                'Ketepatan waktu studi',
                'IPK minimal mahasiswa',
                'Kemampuan membaca Al-Quran, hafalan ayat ahkam, dll',
                'Nilai TOEFL/IELTS',
                'Nilai TOAFL/Arab',
                'Kemampuan aplikasi teknologi informasi',
                'Proses pengukuran masa tunggu lulusan',
            ]],
            [10, 'Sistem Informasi', [
                'Ketersediaan website jurusan',
                'Aplikasi sistem informasi layanan akademik',
                'Ketersediaan sistem informasi evaluasi kinerja',
            ]],
            [11, 'Alumni', [
                'Berkarya sesuai bidangnya maksimal 1 tahun setelah lulus',
                'Ketersediaan sistem purna layanan',
            ]],
        ];

        $noLingkup = 0;
        foreach ($data as [$noDok, $dokumen, $items]) {
            foreach ($items as $item) {
                $noLingkup++;
                AmiLingkupReferensi::updateOrCreate(
                    ['no_lingkup' => $noLingkup],
                    ['no_dokumen' => $noDok, 'dokumen' => $dokumen, 'lingkup' => $item, 'is_active' => true]
                );
            }
        }

        $this->command?->info("AmiLingkupSeeder: {$noLingkup} butir lingkup audit (11 dokumen) — Panduan AMI Tazkia 2025.");
    }
}
