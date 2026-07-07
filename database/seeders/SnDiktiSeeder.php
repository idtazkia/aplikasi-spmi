<?php

namespace Database\Seeders;

use App\Models\StandarMutu;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Standar Nasional Pendidikan Tinggi (SN Dikti) sesuai
 * PERMENDIKTISAINTEK NOMOR 39 TAHUN 2025 tentang Penjaminan Mutu Pendidikan Tinggi.
 *
 * Struktur baru — tiap kelompok dipecah Luaran · Proses · Masukan:
 *   Pendidikan (8): Luaran(1) + Proses(3) + Masukan(4)
 *   Penelitian (3): Luaran · Proses · Masukan
 *   PkM        (3): Luaran · Proses · Masukan
 * = 14 standar (menggantikan struktur lama 8+8+8 era Permendikbudristek 53/2023).
 */
class SnDiktiSeeder extends Seeder
{
    protected string $acuan = 'Permendiktisaintek No. 39 Tahun 2025';

    public function run(): void
    {
        $admin = User::role('admin')->first() ?? User::first();
        $universitas = UnitKerja::where('tipe_unit', 'universitas')->first() ?? UnitKerja::first();
        if (!$admin || !$universitas) {
            $this->command?->error('User admin / unit universitas tidak ditemukan.');
            return;
        }

        // [kode, nama, kelompok, sub(luaran|proses|masukan), pernyataan]
        $standar = [
            // ===== STANDAR NASIONAL PENDIDIKAN =====
            ['SND-DIK-L1', 'Standar Kompetensi Lulusan', 'pendidikan', 'luaran',
                'Kriteria minimal tentang kualifikasi kemampuan lulusan yang mencakup sikap, pengetahuan, dan keterampilan, dinyatakan dalam capaian pembelajaran lulusan sesuai jenjang KKNI dan profil lulusan.'],
            ['SND-DIK-P1', 'Standar Proses Pembelajaran', 'pendidikan', 'proses',
                'Kriteria minimal pelaksanaan pembelajaran untuk memperoleh kompetensi lulusan: interaktif, holistik, integratif, saintifik, kontekstual, tematik, efektif, kolaboratif, dan berpusat pada mahasiswa.'],
            ['SND-DIK-P2', 'Standar Penilaian', 'pendidikan', 'proses',
                'Kriteria minimal penilaian proses dan hasil belajar mahasiswa, dilakukan secara edukatif, otentik, objektif, akuntabel, dan transparan.'],
            ['SND-DIK-P3', 'Standar Pengelolaan', 'pendidikan', 'proses',
                'Kriteria minimal perencanaan, pelaksanaan, pengendalian, pemantauan-evaluasi, dan pelaporan kegiatan pembelajaran pada program studi yang terdokumentasi.'],
            ['SND-DIK-M1', 'Standar Isi', 'pendidikan', 'masukan',
                'Kriteria minimal tingkat kedalaman dan keluasan materi pembelajaran yang mengacu pada capaian pembelajaran lulusan, dengan memperhatikan perkembangan ilmu dan kebutuhan.'],
            ['SND-DIK-M2', 'Standar Dosen dan Tenaga Kependidikan', 'pendidikan', 'masukan',
                'Kriteria minimal kualifikasi dan kompetensi dosen dan tenaga kependidikan untuk menyelenggarakan pendidikan dalam rangka pemenuhan capaian pembelajaran lulusan.'],
            ['SND-DIK-M3', 'Standar Sarana dan Prasarana', 'pendidikan', 'masukan',
                'Kriteria minimal sarana dan prasarana sesuai kebutuhan isi dan proses pembelajaran dalam rangka pemenuhan capaian pembelajaran lulusan.'],
            ['SND-DIK-M4', 'Standar Pembiayaan', 'pendidikan', 'masukan',
                'Kriteria minimal komponen dan besaran biaya operasional pendidikan tinggi per mahasiswa per tahun yang dikelola secara transparan dan akuntabel.'],

            // ===== STANDAR PENELITIAN =====
            ['SND-LIT-L', 'Standar Luaran Penelitian', 'penelitian', 'luaran',
                'Kriteria minimal mutu hasil/luaran penelitian dalam memenuhi capaian pembelajaran lulusan serta memenuhi ketentuan dan peraturan di perguruan tinggi.'],
            ['SND-LIT-P', 'Standar Proses Penelitian', 'penelitian', 'proses',
                'Kriteria minimal perencanaan, pelaksanaan, dan pelaporan penelitian yang memenuhi kaidah dan metode ilmiah secara sistematis sesuai otonomi keilmuan dan budaya akademik.'],
            ['SND-LIT-M', 'Standar Masukan Penelitian', 'penelitian', 'masukan',
                'Kriteria minimal masukan penelitian mencakup peneliti, sarana-prasarana, dan pendanaan/pembiayaan penelitian.'],

            // ===== STANDAR PENGABDIAN KEPADA MASYARAKAT =====
            ['SND-PKM-L', 'Standar Luaran Pengabdian kepada Masyarakat', 'pkm', 'luaran',
                'Kriteria minimal mutu hasil/luaran pengabdian kepada masyarakat dalam menerapkan, mengamalkan, dan membudayakan ilmu pengetahuan dan teknologi.'],
            ['SND-PKM-P', 'Standar Proses Pengabdian kepada Masyarakat', 'pkm', 'proses',
                'Kriteria minimal perencanaan, pelaksanaan, dan pelaporan kegiatan pengabdian kepada masyarakat yang partisipatif dan berbasis kebutuhan masyarakat.'],
            ['SND-PKM-M', 'Standar Masukan Pengabdian kepada Masyarakat', 'pkm', 'masukan',
                'Kriteria minimal masukan pengabdian kepada masyarakat mencakup pelaksana, sarana-prasarana, dan pendanaan/pembiayaan PkM.'],
        ];

        $subLabel = ['luaran' => 'Luaran', 'proses' => 'Proses', 'masukan' => 'Masukan'];
        $kodeBaru = [];

        foreach ($standar as $idx => [$kode, $nama, $kelompok, $sub, $pernyataan]) {
            StandarMutu::updateOrCreate(
                ['kode' => $kode],
                [
                    'unit_kerja_id'      => $universitas->id,
                    'kategori'           => 'sn_dikti',
                    'kelompok'           => $kelompok,
                    'sub_kelompok'       => $sub,
                    'urutan'             => $idx + 1,
                    'nama'               => $nama,
                    'deskripsi'          => '[' . $subLabel[$sub] . '] ' . $pernyataan,
                    'pernyataan_standar' => $pernyataan,
                    'dokumen_acuan'      => $this->acuan,
                    'created_by'         => $admin->id,
                ]
            );
            $kodeBaru[] = $kode;
        }

        // Hapus standar SN-Dikti lama (struktur 53/2023) yang tak ada di struktur baru.
        // Lepaskan tautan sasaran mutu dulu agar tak menggantung; akan ditaut ulang oleh SasaranMutuLinkSeeder.
        $lama = StandarMutu::where('kategori', 'sn_dikti')->whereNotIn('kode', $kodeBaru)->pluck('id');
        if ($lama->isNotEmpty()) {
            \App\Models\SasaranMutu::whereIn('standar_mutu_id', $lama)->update(['standar_mutu_id' => null]);
            StandarMutu::whereIn('id', $lama)->forceDelete();
        }

        $this->command?->info("SnDiktiSeeder: 14 standar (Permendiktisaintek 39/2025) — Pendidikan 8, Penelitian 3, PkM 3. Standar lama dihapus: {$lama->count()}.");
    }
}
