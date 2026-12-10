<?php

namespace App\Console\Commands;

use App\Models\Iku;
use App\Models\SasaranMutu;
use App\Models\SasaranStrategis;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Ganti Sasaran Strategis & IKU FEBS (renstra_id=2) dari struktur lama (24 sasaran,
 * 1 IKU/sasaran, tak sesuai dokumen resmi) ke struktur Renstra FEBS 2025-2029 v1.1
 * Revisi 1 (8 Sep 2026) — 9 Sasaran Strategis (SS-1..SS-9), 60 indikator (48 output
 * Bab 5.2 + 12 outcome Bab 5.3). Butir Renop (SasaranMutu) yang sudah mengait ke 24
 * sasaran/IKU lama dipetakan ulang ke padanan barunya (dicocokkan manual berdasar
 * kesamaan teks indikator, sudah diverifikasi 1:1) sebelum data lama dihapus.
 */
class SyncRenstraFebsV11 extends Command
{
    protected $signature = 'renstra:sync-febs-v11 {--dry-run}';
    protected $description = 'Sinkronkan Sasaran Strategis & IKU FEBS ke struktur resmi Renstra FEBS v1.1 Revisi 1 (8 Sep 2026)';

    private const RENSTRA_ID = 2; // Renstra Fakultas Ekonomi dan Bisnis Syariah 2025-2029
    private const PIC_UNIT_ID = 4; // Fakultas Ekonomi dan Bisnis Syariah

    /** judul => [deskripsi, urutan] */
    private const SASARAN = [
        'SS-1' => ['Meningkatnya jumlah mahasiswa dan mutu lulusan FEBS', 'Tujuan T4: Menghasilkan lulusan FEBS Tazkia yang unggul, berdaya saing, dan berkarakter Islami.'],
        'SS-2' => ['Menguatnya nilai T.A.Z.K.I.A sebagai landasan berpikir dan bertindak', 'Tujuan T1: Menguatkan kualitas dan relevansi pendidikan ekonomi dan bisnis syariah yang adaptif terhadap perkembangan nasional dan global.'],
        'SS-3' => ['Meningkatnya kualitas, digitalisasi, dan internasionalisasi pendidikan menuju seluruh prodi Unggul', 'Tujuan T1, T2, T3.'],
        'SS-4' => ['Meningkatnya kualitas penelitian yang bereputasi internasional', 'Tujuan T6: Mengintegrasikan pendidikan dengan penelitian dan PkM untuk meningkatkan dampak akademik dan sosial.'],
        'SS-5' => ['Meningkatnya peran mitra strategis dalam PkM dan kerja sama', 'Tujuan T3, T6.'],
        'SS-6' => ['Menguatnya tata kelola dan penjaminan mutu fakultas', 'Tujuan T5: Memperkuat sistem penjaminan mutu pendidikan yang berkelanjutan dan akuntabel.'],
        'SS-7' => ['Meningkatnya sarana dan prasarana tridharma yang relevan', 'Tujuan T2: Mewujudkan transformasi pembelajaran digital dan inovatif berbasis teknologi, AI, dan pengalaman praktik.'],
        'SS-8' => ['Meningkatnya kualitas dosen dan tendik', 'Tujuan T2, T5.'],
        'SS-9' => ['Meningkatnya kemampuan finansial fakultas', 'Tujuan T5.'],
    ];

    /** kode => [sasaran, klasifikasi, nama, satuan, baseline, target_tahunan[2025..2029]] */
    private const INDIKATOR = [
        // SS-1 — Bab 5.2
        '1.1' => ['SS-1', 'iku', 'Mahasiswa aktif FEBS (PDDikti, semester ganjil)', 'orang', '787', ['830', '870', '920', '970', '1020']],
        '1.2' => ['SS-1', 'iku', 'Lulusan bekerja/berwirausaha/studi lanjut dengan masa tunggu ≤ 6 bulan', '% responden', '68', ['75', '78', '80', '83', '≥85']],
        '1.3' => ['SS-1', 'iku', 'Tingkat respons tracer study (seluruh prodi; magister dipantau terpisah)', '% lulusan', '69', ['70', '75', '80', '80', '80']],
        '1.4' => ['SS-1', 'iku', 'Lulusan tepat waktu (sarjana ≤ 4 tahun; magister ≤ 2 tahun)', '% lulusan', null, ['100', '100', '100', '100', '100']],
        '1.5' => ['SS-1', 'iku', 'Mitra magang aktif per prodi', 'mitra/prodi', null, ['6', '6', '6', '6', '6']],
        '1.6' => ['SS-1', 'iku', 'Mahasiswa bersertifikat kompetensi', '% mhs', null, ['30', '40', '50', '60', '≥70']],
        '1.7' => ['SS-1', 'iku', 'Mahasiswa penerima beasiswa', '% mhs', null, ['10', '10', '10', '10', '10']],
        '1.8' => ['SS-1', 'ikt', 'Mahasiswa mengikuti program soft skills', '% mhs', null, ['60', '70', '80', '90', '100']],
        // SS-2
        '2.1' => ['SS-2', 'ikt', 'Mata kuliah terintegrasi nilai Islam dan etika', '% MK', null, ['70', '80', '90', '100', '100']],
        '2.2' => ['SS-2', 'ikt', 'Student Dynamic Session diikuti mahasiswa FEBS', 'sesi/thn', null, ['14', '14', '14', '14', '14']],
        // SS-3
        '3.1' => ['SS-3', 'iku', 'Prodi FEBS berperingkat Unggul', '% prodi berperingkat', '60', ['100', '100', '100', '100', '100']],
        '3.2' => ['SS-3', 'iku', 'Status akreditasi DES', 'status', null, ['-', 'Terakreditasi pertama', 'Terakreditasi pertama', 'Pengajuan terakreditasi', 'Terakreditasi']],
        '3.3' => ['SS-3', 'iku', 'Prodi menerapkan OBE', '% prodi', null, ['60', '75', '90', '100', '100']],
        '3.4' => ['SS-3', 'iku', 'Kurikulum ditinjau secara periodik', 'prodi', null, ['Seluruh', 'Seluruh', 'Seluruh', 'Seluruh', 'Seluruh']],
        '3.5' => ['SS-3', 'ikt', 'Mata kuliah berbasis digital/PBL/CBL', '% MK', null, ['40', '55', '70', '85', '≥90']],
        '3.6' => ['SS-3', 'iku', 'Mata kuliah memiliki RPS dan bahan ajar digital', '% MK', null, ['75', '90', '100', '100', '100']],
        '3.7' => ['SS-3', 'iku', 'Mahasiswa mengikuti MBKM', '% mhs', null, ['100', '100', '100', '100', '100']],
        '3.8' => ['SS-3', 'iku', 'Mata kuliah menggunakan referensi internasional', '% MK', null, ['100', '100', '100', '100', '100']],
        '3.9' => ['SS-3', 'iku', 'Kelas/kuliah tamu internasional', 'kegiatan/thn', null, ['2', '3', '4', '5', '≥6']],
        '3.10' => ['SS-3', 'iku', 'Peserta program mobilitas internasional (mahasiswa/dosen)', 'orang/thn', null, ['10', '15', '20', '25', '≥30']],
        '3.11' => ['SS-3', 'iku', 'Prestasi mahasiswa terhadap jumlah mahasiswa', '%', null, ['15', '15', '20', '20', '25']],
        '3.12' => ['SS-3', 'iku', 'Nilai EDOM', 'skor (1-5)', null, ['4,0', '4,1', '4,2', '4,3', '4,4']],
        '3.13' => ['SS-3', 'iku', 'Mata kuliah yang melibatkan dosen praktisi', '% MK', null, ['10', '10', '12', '13', '15']],
        // SS-4
        '4.1' => ['SS-4', 'iku', 'Publikasi dosen tetap (semua kategori)', 'judul/dosen/thn', '6.9', ['1', '1', '1', '2', '2']],
        '4.2' => ['SS-4', 'iku', 'Publikasi Scopus/WoS', 'judul/thn', '6', ['8', '10', '12', '14', '16']],
        '4.3' => ['SS-4', 'iku', 'Dosen penerima hibah riset/PkM', '% dosen', null, ['10', '12', '15', '15', '18']],
        '4.4' => ['SS-4', 'ikt', 'Dosen dan mahasiswa dalam penelitian nasional dan internasional', '%', null, ['75', '78', '80', '83', '≥85']],
        '4.5' => ['SS-4', 'ikt', 'Mata kuliah berbasis hasil riset', '% MK', null, ['100', '100', '100', '100', '100']],
        // SS-5
        '5.1' => ['SS-5', 'iku', 'MoU/MoA internasional aktif', 'dokumen', '1', ['3', '5', '7', '9', '≥10']],
        '5.2' => ['SS-5', 'ikt', 'Mata kuliah berbasis kasus industri/masyarakat', '% MK', null, ['100', '100', '100', '100', '100']],
        '5.3' => ['SS-5', 'ikt', 'Luaran tridharma berupa publikasi/HKI/policy brief', '% target luaran', null, ['60', '70', '80', '90', '100']],
        '5.4' => ['SS-5', 'iku', 'PkM dosen tetap tercatat di lppm/SISTER', 'kegiatan/thn', '10', ['20', '25', '30', '35', '40']],
        // SS-6
        '6.1' => ['SS-6', 'iku', 'Unit di FEBS menjalankan PPEPP', '% unit', null, ['100', '100', '100', '100', '100']],
        '6.2' => ['SS-6', 'ikt', 'Sistem dokumen mutu digital', '% dokumen', null, ['60', '70', '80', '90', '100']],
        '6.3' => ['SS-6', 'ikt', 'Temuan AMI ditutup tepat waktu', '% temuan', null, ['80', '90', '100', '100', '100']],
        '6.4' => ['SS-6', 'iku', 'Kesesuaian data mahasiswa dan dosen internal-PDDikti', '%', null, ['95', '100', '100', '100', '100']],
        '6.5' => ['SS-6', 'iku', 'Layanan inklusif dan mekanisme pencegahan serta penanganan kekerasan berjalan di FEBS', 'laporan/thn', null, ['-', '1', '1', '1', '1']],
        // SS-7
        '7.1' => ['SS-7', 'iku', 'Kepuasan terhadap fasilitas pembelajaran utama', 'skor', null, ['3,8', '4,0', '4,1', '4,2', '4,3']],
        '7.2' => ['SS-7', 'iku', 'Kepuasan terhadap fasilitas pendukung', 'skor', null, ['4,0', '4,0', '4,1', '4,2', '4,5']],
        '7.3' => ['SS-7', 'ikt', 'Laboratorium AI dan laboratorium halal', 'lab', '0', ['-', '1', '2', '2', '2']],
        // SS-8
        '8.1' => ['SS-8', 'iku', 'Dosen tetap FEBS bergelar S3', '% dosen', '71', ['70', '75', '80', '85', '90']],
        '8.2' => ['SS-8', 'iku', 'Dosen tetap prodi magister berjabatan Lektor Kepala/Guru Besar', '% per prodi', null, ['-', '≥40', '≥40', '≥40', '≥40']],
        '8.3' => ['SS-8', 'iku', 'Dosen tetap FEBS berjabatan Lektor Kepala atau Guru Besar', 'orang', '4', ['4', '5', '7', '9', '11']],
        '8.4' => ['SS-8', 'iku', 'Dosen tersertifikasi pelatihan pembelajaran digital', '% dosen', null, ['50', '65', '80', '90', '100']],
        '8.5' => ['SS-8', 'iku', 'Dosen dan tendik mengikuti pelatihan kompetensi', '% SDM', null, ['50', '60', '65', '70', '75']],
        '8.6' => ['SS-8', 'ikt', 'Dosen dengan skor TOEFL ≥ 450', '% dosen', null, ['20', '25', '30', '30', '35']],
        // SS-9
        '9.1' => ['SS-9', 'ikt', 'Realisasi RKAT fakultas sesuai rencana', '%', null, ['85', '90', '90', '95', '95']],
        '9.2' => ['SS-9', 'ikt', 'Pendanaan eksternal (hibah/kerja sama) yang dikelola FEBS', 'Rp juta/thn', null, ['Ditetapkan bersama KEU dalam RKAT', null, null, null, null]],

        // Bab 5.3 — Indikator Outcome (Dampak); "pasangan output" dicatat di deskripsi via formula null
        '1.9' => ['SS-1', 'iku', 'Kepuasan pengguna lulusan (puas-sangat puas) — pasangan output 1.2', '% responden', null, ['≥80', '≥82', '≥85', '≥87', '≥90']],
        '1.10' => ['SS-1', 'iku', 'Kesesuaian bidang kerja lulusan (sedang-tinggi) — pasangan output 1.2', '% responden', '90', ['≥90', '≥90', '≥90', '≥90', '≥90']],
        '1.11' => ['SS-1', 'iku', 'Kepuasan alumni terhadap layanan pendidikan — pasangan output 1.2', 'skor (1-4)', '3.28', ['3,30', '3,40', '3,50', '3,55', '3,60']],
        '1.12' => ['SS-1', 'iku', 'Mahasiswa mengundurkan diri per tahun — pasangan output 3.12', 'orang', '151', ['≤100', '≤80', '≤60', '≤50', '≤40']],
        '2.3' => ['SS-2', 'ikt', 'Internalisasi nilai T.A.Z.K.I.A pada mahasiswa dan lulusan — pasangan output 2.1, 2.2', 'skor survei', null, ['baseline', '+0,1', '+0,2', '+0,3', '+0,4']],
        '3.14' => ['SS-3', 'iku', 'Capaian CPL lulusan terukur — pasangan output 3.3, 3.4', '% CPL tercapai', null, ['75', '78', '80', '83', '≥85']],
        '3.15' => ['SS-3', 'iku', 'Mahasiswa non-aktif terhadap total terdaftar — pasangan output 3.12', '%', '13.6', ['12', '10', '8', '7', '6']],
        '4.6' => ['SS-4', 'iku', 'Sitasi karya dosen tetap FEBS — pasangan output 4.1, 4.2', 'sitasi/tahun', null, ['baseline', '+15%', '+15%', '+15%', '+15%']],
        '4.7' => ['SS-4', 'iku', 'Hasil riset dimanfaatkan (bahan ajar, HKI, rujukan kebijakan) — pasangan output 4.5', 'judul/tahun', null, ['5', '8', '10', '12', '15']],
        '5.5' => ['SS-5', 'ikt', 'Model pemberdayaan/PkM dengan dampak terukur — pasangan output 5.4', 'program/tahun', null, ['2', '3', '4', '5', '6']],
        '5.6' => ['SS-5', 'ikt', 'Kerja sama yang menghasilkan luaran (mobilitas, double degree, riset/PkM bersama) — pasangan output 5.1', '% kerja sama aktif', null, ['50', '60', '70', '75', '80']],
        '8.7' => ['SS-8', 'iku', 'Rekognisi dosen (keynote, reviewer, editor, pakar nasional/internasional) — pasangan output 8.1, 8.3', 'orang/tahun', null, ['10', '12', '14', '16', '18']],
    ];

    /** SasaranMutu.id lama (sasaran_strategis_id, iku_id) => kode indikator baru, dicocokkan manual (verifikasi 1:1 oleh teks). */
    private const REMAP = [
        8  => '3.3',   // % Prodi menerapkan OBE
        9  => '1.9',   // Kepuasan pengguna lulusan
        10 => '2.1',   // Mata kuliah terintegrasi nilai
        11 => '3.4',   // Review kurikulum periodik
        12 => '3.5',   // % MK berbasis digital/PBL/CBL
        13 => '8.4',   // % dosen tersertifikasi pelatihan digital
        14 => '3.7',   // % mahasiswa ikut MBKM
        15 => '3.6',   // % MK punya RPS & bahan ajar digital
        16 => '3.8',   // MK menggunakan referensi internasional
        17 => '3.9',   // Kelas/kuliah tamu internasional
        18 => '3.10',  // Peserta program internasional
        19 => '5.1',   // MoU/MoA internasional aktif
        20 => '1.4',   // % lulusan tepat waktu
        21 => '1.2',   // % lulusan bekerja/studi ≤6 bln
        22 => '1.6',   // % mahasiswa bersertifikat
        23 => '1.8',   // Mahasiswa ikut program soft skills
        24 => '6.1',   // % unit menjalankan PPEPP
        25 => '3.14',  // Capaian CPL terukur
        26 => '3.1',   // Status akreditasi prodi Unggul
        27 => '6.2',   // Sistem dokumen mutu digital
        28 => '4.5',   // % MK berbasis hasil riset
        29 => '4.4',   // Dosen & mahasiswa dalam penelitian nasional/internasional
        30 => '5.2',   // MK berbasis kasus industri/masyarakat
        31 => '5.3',   // Publikasi/HKI/Policy brief
    ];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $oldSasaranIds = SasaranStrategis::where('renstra_id', self::RENSTRA_ID)->pluck('id', 'id');
        if ($oldSasaranIds->count() !== count(self::REMAP)) {
            $this->error('Jumlah sasaran lama ('.$oldSasaranIds->count().') tidak sama dengan REMAP ('.count(self::REMAP).') — berhenti, periksa dulu.');
            return self::FAILURE;
        }

        DB::beginTransaction();
        try {
            // 1) Buat 9 Sasaran Strategis baru
            $sasaranBaruId = [];
            foreach (array_values(self::SASARAN) as $i => [$judul, $deskripsi]) {
                $kode = array_keys(self::SASARAN)[$i];
                $s = SasaranStrategis::create([
                    'renstra_id' => self::RENSTRA_ID,
                    'judul' => $kode.' '.$judul,
                    'deskripsi' => $deskripsi,
                    'pic_unit_id' => self::PIC_UNIT_ID,
                    'urutan' => $i + 1,
                    'created_by' => 1,
                ]);
                $sasaranBaruId[$kode] = $s->id;
                DB::table('sasaran_strategis_pic_units')->insert([
                    'sasaran_strategis_id' => $s->id,
                    'unit_kerja_id' => self::PIC_UNIT_ID,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // 2) Buat 60 IKU/IKT baru
            $ikuBaruId = [];
            $urutanPerSasaran = [];
            foreach (self::INDIKATOR as $kode => [$sasaranKode, $klasifikasi, $nama, $satuan, $baseline, $targetTahunan]) {
                $urutanPerSasaran[$sasaranKode] = ($urutanPerSasaran[$sasaranKode] ?? 0) + 1;
                $tt = array_combine(['2025', '2026', '2027', '2028', '2029'], $targetTahunan);
                $tt = array_filter($tt, fn ($v) => $v !== null);
                $targetAkhir = $targetTahunan[4] ?? $targetTahunan[3] ?? null; // target 2029, fallback 2028
                $iku = Iku::create([
                    'sasaran_strategis_id' => $sasaranBaruId[$sasaranKode],
                    'klasifikasi' => $klasifikasi,
                    'nama' => $nama,
                    'formula' => null,
                    'satuan' => $satuan,
                    'target' => is_numeric(str_replace(['≥', '≤', ','], ['', '', '.'], (string) $targetAkhir)) ? str_replace(['≥', '≤', ','], ['', '', '.'], (string) $targetAkhir) : null,
                    'target_tahunan' => $tt,
                    'baseline' => $baseline,
                    'frekuensi' => 'tahunan',
                    'urutan' => $urutanPerSasaran[$sasaranKode],
                    'created_by' => 1,
                ]);
                $ikuBaruId[$kode] = $iku->id;
            }

            // 3) Remap SasaranMutu (butir Renop) yang mengait ke sasaran/IKU lama
            $jmlRemap = 0;
            foreach (self::REMAP as $sasaranLamaId => $kodeBaru) {
                $sasaranKode = self::INDIKATOR[$kodeBaru][0];
                $jmlRemap += SasaranMutu::where('sasaran_strategis_id', $sasaranLamaId)->update([
                    'sasaran_strategis_id' => $sasaranBaruId[$sasaranKode],
                    'iku_id' => $ikuBaruId[$kodeBaru],
                ]);
            }

            // 4) Hapus 24 sasaran+IKU lama (sudah tak direferensikan SasaranMutu manapun)
            $ikuLamaIds = Iku::whereIn('sasaran_strategis_id', $oldSasaranIds)->pluck('id');
            $sisaRujukan = SasaranMutu::whereIn('sasaran_strategis_id', $oldSasaranIds)
                ->orWhereIn('iku_id', $ikuLamaIds)->count();
            if ($sisaRujukan > 0) {
                throw new \RuntimeException("Masih ada {$sisaRujukan} SasaranMutu yang merujuk sasaran/IKU lama setelah remap — batalkan.");
            }
            $hapusIku = Iku::whereIn('sasaran_strategis_id', $oldSasaranIds)->delete();
            $hapusSasaran = SasaranStrategis::whereIn('id', $oldSasaranIds)->delete();

            $this->info("Sasaran baru: ".count($sasaranBaruId));
            $this->info("IKU/IKT baru: ".count($ikuBaruId));
            $this->info("SasaranMutu (Renop) diremap: {$jmlRemap}");
            $this->info("Sasaran lama dihapus: {$hapusSasaran} | IKU lama dihapus: {$hapusIku}");

            if ($dryRun) {
                $this->warn('--dry-run: rollback, tidak ada yang disimpan.');
                DB::rollBack();
                return self::SUCCESS;
            }

            DB::commit();
            $this->info('Selesai & disimpan.');
            return self::SUCCESS;
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error('Gagal, rollback: '.$e->getMessage());
            return self::FAILURE;
        }
    }
}
