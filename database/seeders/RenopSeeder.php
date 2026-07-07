<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Renop;
use App\Models\Renstra;
use App\Models\SasaranMutu;
use App\Models\TahunAkademik;
use App\Models\UnitKerja;
use App\Models\User;

class RenopSeeder extends Seeder
{
    public function run(): void
    {
        $uniId   = UnitKerja::where('tipe_unit', 'universitas')->value('id');
        $adminId = User::first()?->id ?? 1;
        $renstra = Renstra::where('status', 'aktif')->orderByDesc('tahun_awal')->first();
        $ta      = TahunAkademik::where('is_aktif', true)->first();

        if (! $renstra) {
            $this->command->warn('Tidak ada Renstra aktif. Jalankan RenstraSeeder terlebih dahulu.');
            return;
        }

        if (! $ta) {
            $this->command->warn('Tidak ada Tahun Akademik aktif. Jalankan TahunAkademikSeeder terlebih dahulu.');
            return;
        }

        // ── Renop Universitas 2025/2026 ────────────────────────────────
        $renop = Renop::updateOrCreate(
            ['renstra_id' => $renstra->id, 'unit_kerja_id' => $uniId, 'tahun_akademik_id' => $ta->id],
            [
                'nama'       => "Renop Universitas Islam Tazkia {$ta->nama}",
                'deskripsi'  => "Rencana Operasional Universitas Islam Tazkia semester {$ta->nama} sebagai turunan Renstra 2025–2029, berfokus pada implementasi SPMI digital, penguatan tata kelola, dan peningkatan kapasitas SDM akademik.",
                'status'     => 'aktif',
                'created_by' => $adminId,
            ]
        );

        // ── Sasaran Mutu — turunan dari 5 Sasaran Strategis Renstra ───
        $sasaranData = [
            [
                'judul'               => 'Pelaksanaan Audit Mutu Internal (AMI) Berbasis Platform Digital',
                'deskripsi'           => 'Seluruh proses AMI (perencanaan, pelaksanaan, pelaporan, tindak lanjut) dilakukan melalui modul SPMI digital yang terintegrasi.',
                'target_nilai'        => 100,
                'satuan'              => '%',
                'kriteria_pengukuran' => 'Persentase unit/prodi yang menyelesaikan siklus AMI penuh melalui platform digital',
                'tanggal_target'      => '2026-12-31',
            ],
            [
                'judul'               => 'Implementasi Sistem Informasi Terpadu — Modul Akademik & Keuangan',
                'deskripsi'           => 'Modul akademik (KRS, nilai, absensi) dan keuangan (anggaran, realisasi) terintegrasi dalam satu platform Sistem Informasi Terpadu.',
                'target_nilai'        => 80,
                'satuan'              => '%',
                'kriteria_pengukuran' => 'Persentase fitur modul akademik dan keuangan yang sudah aktif dan digunakan dalam SIT',
                'tanggal_target'      => '2026-06-30',
            ],
            [
                'judul'               => 'Penyusunan Peta Jalan Smart Campus Universitas Islam Tazkia',
                'deskripsi'           => 'Roadmap transformasi smart campus disusun, divalidasi oleh pimpinan, dan ditetapkan sebagai acuan pengembangan infrastruktur digital kampus.',
                'target_nilai'        => 100,
                'satuan'              => '%',
                'kriteria_pengukuran' => 'Dokumen peta jalan smart campus selesai disusun dan disahkan oleh Rektor',
                'tanggal_target'      => '2026-12-31',
            ],
            [
                'judul'               => 'Pengusulan Dosen ke Program Beasiswa Studi Lanjut S3',
                'deskripsi'           => 'Minimal 5 dosen tetap diusulkan dan mendaftar ke program beasiswa studi lanjut S3 (LPDP, Dikti, atau beasiswa Yayasan) pada semester berjalan.',
                'target_nilai'        => 5,
                'satuan'              => 'orang',
                'kriteria_pengukuran' => 'Jumlah dosen yang submit berkas pendaftaran beasiswa S3 pada semester ini',
                'tanggal_target'      => '2026-06-30',
            ],
            [
                'judul'               => 'Publikasi Artikel Ilmiah Terindeks SINTA ≥ 3 atau Scopus',
                'deskripsi'           => 'Target minimal 12 artikel ilmiah dari dosen Universitas Islam Tazkia tersubmit ke jurnal terindeks SINTA ≥ 3 atau Scopus pada semester berjalan.',
                'target_nilai'        => 12,
                'satuan'              => 'artikel',
                'kriteria_pengukuran' => 'Jumlah artikel yang terdaftar/tersubmit ke jurnal terindeks SINTA ≥ 3 atau Scopus, dibuktikan dengan bukti submisi',
                'tanggal_target'      => '2026-12-31',
            ],
        ];

        foreach ($sasaranData as $data) {
            SasaranMutu::updateOrCreate(
                ['renop_id' => $renop->id, 'judul' => $data['judul']],
                array_merge($data, [
                    'renop_id'   => $renop->id,
                    'created_by' => $adminId,
                ])
            );
        }

        $this->command->info("Renop \"{$renop->nama}\" berhasil di-seed (id: {$renop->id}).");
        $this->command->info('  → 5 Sasaran Mutu');
    }
}
