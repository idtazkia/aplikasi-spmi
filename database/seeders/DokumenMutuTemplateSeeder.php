<?php

namespace Database\Seeders;

use App\Models\FormulirSpmi;
use App\Models\KebijakanSpmi;
use App\Models\ManualSpmi;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Database\Seeder;

class DokumenMutuTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::role('admin')->first() ?? User::first();
        if (! $admin) {
            $this->command->error('User admin tidak ditemukan. Jalankan UserSeeder dulu.');
            return;
        }

        $universitas = UnitKerja::where('tipe_unit', 'universitas')->first()
            ?? UnitKerja::first();

        if (! $universitas) {
            $this->command->error('Unit kerja universitas tidak ditemukan.');
            return;
        }

        $this->seedKebijakan($admin, $universitas);
        $this->seedManual($admin, $universitas);
        $this->seedFormulir($admin, $universitas);

        $this->command->info('DokumenMutuTemplateSeeder: contoh data Kebijakan, Manual, dan Formulir SPMI di-seed.');
    }

    protected function seedKebijakan(User $admin, UnitKerja $unit): void
    {
        KebijakanSpmi::updateOrCreate(
            ['no_dokumen' => 'KEB-SPMI-TZK-001'],
            [
                'judul'           => 'Kebijakan SPMI Universitas Islam Tazkia',
                'unit_kerja_id'   => $unit->id,
                'tanggal_terbit'  => now()->subYear(),
                'tanggal_berlaku' => now()->subYear(),
                'isi'             => '<h3>BAB I — KETENTUAN UMUM</h3>
<p><strong>Pasal 1.</strong> Kebijakan SPMI Universitas Islam Tazkia adalah pernyataan tertulis pimpinan tentang upaya menjamin mutu pendidikan tinggi secara berkelanjutan.</p>
<h3>BAB II — TUJUAN</h3>
<p>Kebijakan SPMI bertujuan untuk:</p>
<ol>
<li>Menjamin pemenuhan Standar Nasional Pendidikan Tinggi (SN-Dikti);</li>
<li>Meningkatkan mutu pendidikan, penelitian, dan pengabdian kepada masyarakat;</li>
<li>Mendorong budaya mutu (quality culture) di seluruh unit kerja;</li>
<li>Mendukung pencapaian visi dan misi Universitas Islam Tazkia.</li>
</ol>
<h3>BAB III — ASAS DAN PRINSIP</h3>
<p>SPMI Universitas Islam Tazkia diselenggarakan berdasarkan asas:</p>
<ol>
<li><strong>Otonom</strong> — dirancang dan dijalankan secara mandiri oleh PT;</li>
<li><strong>Terstandar</strong> — menggunakan SN-Dikti dan standar tambahan PT;</li>
<li><strong>Akurasi</strong> — didasarkan pada data dan informasi yang akurat;</li>
<li><strong>Berkelanjutan</strong> — berdasarkan siklus PPEPP (Penetapan, Pelaksanaan, Evaluasi, Pengendalian, Peningkatan);</li>
<li><strong>Terdokumentasi</strong> — seluruh kegiatan SPMI didokumentasikan dengan baik.</li>
</ol>
<h3>BAB IV — RUANG LINGKUP</h3>
<p>Ruang lingkup SPMI mencakup seluruh proses akademik dan non-akademik di Universitas Islam Tazkia, termasuk fakultas, program studi, lembaga, dan unit pendukung.</p>',
                'rujukan_hukum'   => [
                    ['nama' => 'Undang-Undang RI', 'no' => '12', 'tahun' => '2012'],
                    ['nama' => 'Permendiktisaintek tentang Penjaminan Mutu Pendidikan Tinggi', 'no' => '39', 'tahun' => '2025'],
                    ['nama' => 'Statuta Universitas Islam Tazkia', 'no' => '01', 'tahun' => '2020'],
                ],
                'istilah_definisi' => [
                    ['istilah' => 'SPMI', 'definisi' => 'Sistem Penjaminan Mutu Internal — kegiatan sistemik penjaminan mutu pendidikan tinggi oleh PT secara otonom.'],
                    ['istilah' => 'PPEPP', 'definisi' => 'Penetapan, Pelaksanaan, Evaluasi, Pengendalian, dan Peningkatan Standar Dikti.'],
                    ['istilah' => 'SN-Dikti', 'definisi' => 'Standar Nasional Pendidikan Tinggi, terdiri dari 8 standar pendidikan, 8 standar penelitian, dan 8 standar PkM.'],
                    ['istilah' => 'AMI', 'definisi' => 'Audit Mutu Internal — kegiatan audit untuk menilai pemenuhan standar mutu.'],
                ],
                'status'          => 'approved',
                'versi'           => '1.0',
                'created_by'      => $admin->id,
                'approved_by'     => $admin->id,
                'approved_at'     => now()->subYear(),
            ]
        );
    }

    protected function seedManual(User $admin, UnitKerja $unit): void
    {
        ManualSpmi::updateOrCreate(
            ['no_dokumen' => 'MAN-SPMI-TZK-001'],
            [
                'judul'           => 'Manual SPMI Universitas Islam Tazkia',
                'unit_kerja_id'   => $unit->id,
                'ruang_lingkup'   => 'Manual SPMI ini mengatur tata cara pelaksanaan siklus PPEPP atas seluruh Standar Dikti (SN-Dikti dan Standar Tambahan PT) di lingkungan Universitas Islam Tazkia, mencakup unit kerja universitas, fakultas, program studi, dan unit penunjang.',
                'tujuan'          => 'Memberikan panduan operasional kepada seluruh pelaku SPMI dalam menjalankan siklus penjaminan mutu secara terstandar dan berkelanjutan.',
                'tahapan_penetapan' => '<p>Tahapan <strong>Penetapan Standar</strong> dilaksanakan dengan langkah:</p>
<ol>
<li>Tim perumus mengkaji peraturan, visi-misi, dan kondisi internal;</li>
<li>Penyusunan draf standar dengan rumusan ABCD (Audience, Behavior, Competence, Degree);</li>
<li>Uji publik dan benchmark dengan PT lain;</li>
<li>Pembahasan di Senat Universitas;</li>
<li>Penetapan oleh Rektor melalui SK.</li>
</ol>',
                'tahapan_pelaksanaan' => '<p>Tahapan <strong>Pelaksanaan Standar</strong>:</p>
<ol>
<li>Sosialisasi standar ke seluruh unit kerja;</li>
<li>Penyusunan SOP turunan dari standar;</li>
<li>Implementasi oleh PIC unit terkait sesuai roadmap;</li>
<li>Pencatatan & dokumentasi pelaksanaan;</li>
<li>Monitoring berkala oleh LPM.</li>
</ol>',
                'tahapan_evaluasi'    => '<p>Tahapan <strong>Evaluasi Pelaksanaan Standar</strong> melalui:</p>
<ol>
<li>Monitoring rutin (bulanan/triwulanan);</li>
<li>Audit Mutu Internal (AMI) tahunan;</li>
<li>Survei kepuasan stakeholder (mahasiswa, dosen, alumni, pengguna);</li>
<li>Tracer Study lulusan;</li>
<li>Penyusunan laporan capaian standar.</li>
</ol>',
                'tahapan_pengendalian' => '<p>Tahapan <strong>Pengendalian</strong>:</p>
<ol>
<li>Analisis akar masalah temuan AMI/monev;</li>
<li>Penyusunan Rencana Tindak Lanjut (RTL) oleh auditi;</li>
<li>Verifikasi penyelesaian RTL oleh auditor;</li>
<li>Rapat Tinjauan Manajemen (RTM) tahunan untuk membahas pengendalian;</li>
<li>Pengambilan keputusan strategis oleh pimpinan.</li>
</ol>',
                'tahapan_peningkatan' => '<p>Tahapan <strong>Peningkatan Standar</strong>:</p>
<ol>
<li>Mengkaji hasil pengendalian dan benchmarking;</li>
<li>Mengusulkan peningkatan target standar (kaizen);</li>
<li>Revisi standar melalui workflow approval;</li>
<li>Implementasi standar baru pada siklus PPEPP berikutnya.</li>
</ol>',
                'pihak_terlibat'  => [
                    ['role' => 'Rektor', 'tanggung_jawab' => 'Penetap kebijakan dan standar SPMI'],
                    ['role' => 'Wakil Rektor Bidang Akademik', 'tanggung_jawab' => 'Pengarah implementasi SPMI bidang akademik'],
                    ['role' => 'Lembaga Penjaminan Mutu (LPM)', 'tanggung_jawab' => 'Koordinator pelaksanaan SPMI dan AMI'],
                    ['role' => 'Dekan / Kaprodi', 'tanggung_jawab' => 'PIC pelaksanaan standar di fakultas/prodi'],
                    ['role' => 'Auditor Mutu Internal', 'tanggung_jawab' => 'Pelaksana audit dan verifikasi RTL'],
                ],
                'tanggal_terbit'  => now()->subYear(),
                'tanggal_berlaku' => now()->subYear(),
                'status'          => 'approved',
                'versi'           => '1.0',
                'created_by'      => $admin->id,
                'approved_by'     => $admin->id,
                'approved_at'     => now()->subYear(),
            ]
        );
    }

    protected function seedFormulir(User $admin, UnitKerja $unit): void
    {
        // Buat 10 placeholder document records untuk formulir
        // Note: di production, file actual diupload via UI. Di sini hanya buat metadata reference.
        $formulirData = [
            ['kode' => 'FORM-AMI-001', 'nama' => 'Checklist Audit Mutu Internal — Standar Pendidikan', 'kategori' => 'audit', 'deskripsi' => 'Checklist auditor untuk audit standar pendidikan (kurikulum, dosen, sarpras, pembelajaran).'],
            ['kode' => 'FORM-AMI-002', 'nama' => 'Form Temuan Audit AMI', 'kategori' => 'audit', 'deskripsi' => 'Format pencatatan temuan audit: KTS Major, KTS Minor, Observasi, AOC.'],
            ['kode' => 'FORM-AMI-003', 'nama' => 'Form Corrective Action Report (CAR)', 'kategori' => 'audit', 'deskripsi' => 'Rencana tindak lanjut atas temuan audit oleh auditi.'],
            ['kode' => 'FORM-MONEV-001', 'nama' => 'Form Monitoring Bulanan Sasaran Mutu', 'kategori' => 'monitoring', 'deskripsi' => 'Pelaporan pencapaian sasaran mutu setiap bulan oleh unit kerja.'],
            ['kode' => 'FORM-MONEV-002', 'nama' => 'Form Evaluasi Pelaksanaan Standar', 'kategori' => 'evaluasi', 'deskripsi' => 'Evaluasi capaian standar pada akhir tahun akademik.'],
            ['kode' => 'FORM-SUR-001', 'nama' => 'Kuesioner Kepuasan Mahasiswa', 'kategori' => 'survei', 'deskripsi' => 'Survei kepuasan mahasiswa atas layanan akademik dan non-akademik.'],
            ['kode' => 'FORM-SUR-002', 'nama' => 'Kuesioner Kepuasan Dosen & Tendik', 'kategori' => 'survei', 'deskripsi' => 'Survei kepuasan pegawai atas lingkungan kerja dan dukungan institusi.'],
            ['kode' => 'FORM-SUR-003', 'nama' => 'Kuesioner Tracer Study Alumni', 'kategori' => 'survei', 'deskripsi' => 'Pelacakan masa tunggu dan kesesuaian pekerjaan alumni.'],
            ['kode' => 'FORM-RTM-001', 'nama' => 'Notulen Rapat Tinjauan Manajemen', 'kategori' => 'rtm', 'deskripsi' => 'Template notulen untuk RTM tahunan.'],
            ['kode' => 'FORM-STD-001', 'nama' => 'Form Pernyataan Standar (ABCD)', 'kategori' => 'penetapan', 'deskripsi' => 'Template perumusan pernyataan standar dengan struktur ABCD (Audience, Behavior, Competence, Degree).'],
        ];

        foreach ($formulirData as $f) {
            // Skip kalau sudah ada
            if (FormulirSpmi::where('kode', $f['kode'])->exists()) {
                continue;
            }

            // Buat dummy Document record sebagai placeholder
            $doc = \App\Models\Document::create([
                'nama'          => $f['nama'],
                'tipe'          => 'formulir',
                'no_dokumen'    => $f['kode'],
                'unit_kerja_id' => $unit->id,
                'file_path'     => 'placeholders/' . $f['kode'] . '.pdf',
                'file_size'     => 0,
                'mime_type'     => 'application/pdf',
                'hash'          => hash('sha256', $f['kode']),
                'versi'         => '1.0',
                'status'        => 'approved',
                'created_by'    => $admin->id,
                'is_public'     => false,
            ]);

            FormulirSpmi::create([
                'nama'         => $f['nama'],
                'kode'         => $f['kode'],
                'kategori'     => $f['kategori'],
                'deskripsi'    => $f['deskripsi'],
                'unit_kerja_id' => $unit->id,
                'aktif'        => true,
                'versi'        => '1.0',
                'document_id'  => $doc->id,
                'created_by'   => $admin->id,
            ]);
        }
    }
}
