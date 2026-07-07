<?php

namespace Database\Seeders;

use App\Models\AkreditasiInstrument;
use App\Models\AkreditasiMapping;
use App\Models\InstrumentCriteria;
use App\Models\InstrumentIndicator;
use App\Models\SasaranMutu;
use Illuminate\Database\Seeder;

/**
 * Mendefinisikan indikator untuk instrumen lembaga selain LAMEMBA yang
 * dipakai prodi Tazkia: BAN-PT IAPT (institusi), LAMDIK, LAMSOSHUM.
 *
 * Pola sama seperti LAMEMBA: tiap indikator punya metode_skor (auto/rubrik)
 * + deskriptor rubrik 1–4. Idempotent (updateOrCreate by kode).
 */
class LembagaIndikatorSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedInstrument('BAN-PT', 'institusi', $this->banptIaptStruktur());
        $this->seedInstrument('BAN-PT', 'program_studi', $this->banptIapsStruktur());
        $this->seedInstrument('LAMDIK', 'program_studi', $this->lamdikStruktur());
        $this->seedLamsoshum();

        $this->mapSasaranKeBanptInstitusi();

        // Tautkan kapabilitas institusional (SPMI, TI, dosen S3, publikasi) ke
        // indikator auto_sasaran LAMDIK & LAMSOSHUM — menetes ke semua prodi.
        $this->mapSasaranKeIndikator([
            'Audit Mutu Internal'      => ['LD-2.2', 'LD-9.1', 'LS-2.2', 'LS-9.2', 'BP-1.1', 'BP-1.3'],
            'Sistem Informasi Terpadu' => ['LD-5.2', 'LS-5.2', 'BP-3.2'],
            'Smart Campus'             => ['LD-5.2', 'LS-5.2', 'BP-3.2', 'BP-4.2'],
            'Beasiswa Studi Lanjut S3' => ['LD-4.2', 'LS-4.2'],
            'Publikasi Artikel Ilmiah' => ['LD-7.1', 'LD-7.2', 'LS-7.1', 'LS-7.2', 'BP-2.5'],
        ]);

        $this->command?->info('Selesai. Indikator BAN-PT IAPT, LAMDIK, LAMSOSHUM siap.');
    }

    /**
     * Buat/lengkapi indikator untuk instrumen berdasarkan struktur [kodeKriteria => [indikator...]].
     */
    private function seedInstrument(string $lembaga, string $level, array $struktur): void
    {
        $inst = AkreditasiInstrument::where('lembaga', $lembaga)->where('level', $level)->first();
        if (!$inst) {
            $this->command?->warn("Instrumen {$lembaga} ({$level}) tidak ada — dilewati.");
            return;
        }

        $jumlah = 0;
        foreach ($struktur as $kodeKriteria => $indikators) {
            $kriteria = InstrumentCriteria::where('akreditasi_instrument_id', $inst->id)
                ->where('kode', $kodeKriteria)->first();
            if (!$kriteria) continue;

            foreach ($indikators as $u => $ind) {
                InstrumentIndicator::updateOrCreate(
                    ['instrument_criteria_id' => $kriteria->id, 'kode' => $ind['kode']],
                    [
                        'nama'              => $ind['nama'],
                        'bobot'             => $ind['bobot'] ?? 0,
                        'skor_maks'         => 4.00,
                        'tipe_data'         => 'kuantitatif',
                        'metode_skor'       => $ind['metode'],
                        'satuan'            => $ind['satuan'] ?? 'skor',
                        'formula'           => $ind['formula'] ?? null,
                        'lkps_ambang'       => $ind['ambang'] ?? null,
                        'rubrik_deskriptor' => $ind['metode'] === 'rubrik' ? $this->rubrik($ind['nama']) : null,
                        'urutan'            => $u + 1,
                    ]
                );
                $jumlah++;
            }
        }
        $this->command?->info("  · {$lembaga}: {$jumlah} indikator");
    }

    /**
     * LAMSOSHUM belum punya kriteria — buat 9 kriteria standar lalu indikator.
     */
    private function seedLamsoshum(): void
    {
        $inst = AkreditasiInstrument::where('lembaga', 'LAMSOSHUM')->first();
        if (!$inst) return;

        $kriterias = [
            ['C1', 'Visi, Misi, Tujuan, dan Strategi', 5.0],
            ['C2', 'Tata Pamong, Tata Kelola, dan Kerjasama', 10.0],
            ['C3', 'Mahasiswa', 10.0],
            ['C4', 'Sumber Daya Manusia', 15.0],
            ['C5', 'Keuangan, Sarana, dan Prasarana', 10.0],
            ['C6', 'Pendidikan', 20.0],
            ['C7', 'Penelitian', 10.0],
            ['C8', 'Pengabdian kepada Masyarakat', 10.0],
            ['C9', 'Luaran dan Capaian Tridharma', 10.0],
        ];
        foreach ($kriterias as $u => [$kode, $nama, $bobot]) {
            InstrumentCriteria::updateOrCreate(
                ['akreditasi_instrument_id' => $inst->id, 'kode' => $kode],
                ['nama' => $nama, 'bobot' => $bobot, 'urutan' => $u + 1]
            );
        }

        $this->seedInstrument('LAMSOSHUM', 'program_studi', $this->lamsoshumStruktur());
    }

    // ===================== STRUKTUR INDIKATOR =====================

    /** BAN-PT IAPS 5.0 (Program Studi) — 4 dimensi outcome-based. */
    private function banptIapsStruktur(): array
    {
        $ambangRasio  = ['arah' => 'turun', 'bands' => [['skor' => 4, 'batas' => 25], ['skor' => 3, 'batas' => 35], ['skor' => 2, 'batas' => 45]]];
        $ambangDoktor = ['arah' => 'naik',  'bands' => [['skor' => 4, 'batas' => 50], ['skor' => 3, 'batas' => 30], ['skor' => 2, 'batas' => 15]]];

        return [
            'C1' => [ // Budaya Mutu
                ['kode' => 'BP-1.1', 'nama' => 'Efektivitas SPMI dan Siklus PPEPP', 'metode' => 'auto_sasaran', 'bobot' => 8],
                ['kode' => 'BP-1.2', 'nama' => 'Ketersediaan Dokumen Mutu (Kebijakan, Manual, Standar, Formulir)', 'metode' => 'rubrik', 'bobot' => 6],
                ['kode' => 'BP-1.3', 'nama' => 'Pelaksanaan Audit Mutu Internal', 'metode' => 'auto_sasaran', 'bobot' => 6],
            ],
            'C2' => [ // Relevansi
                ['kode' => 'BP-2.1', 'nama' => 'Relevansi Kurikulum Berbasis OBE/KKNI', 'metode' => 'rubrik', 'bobot' => 8],
                ['kode' => 'BP-2.2', 'nama' => 'Rasio Dosen Tetap terhadap Mahasiswa', 'metode' => 'auto_lkps', 'bobot' => 7, 'formula' => 'JML_MHS_AKTIF / JML_DOSEN_TETAP', 'ambang' => $ambangRasio],
                ['kode' => 'BP-2.3', 'nama' => 'Persentase Dosen Tetap Bergelar Doktor', 'metode' => 'auto_lkps', 'bobot' => 7, 'formula' => 'JML_DOSEN_S3 / JML_DOSEN_TETAP * 100', 'ambang' => $ambangDoktor],
                ['kode' => 'BP-2.4', 'nama' => 'Rata-rata IPK Lulusan', 'metode' => 'auto_tracer', 'bobot' => 6],
                ['kode' => 'BP-2.5', 'nama' => 'Produktivitas Penelitian dan Publikasi DTPS', 'metode' => 'auto_sasaran', 'bobot' => 6],
            ],
            'C3' => [ // Akuntabilitas
                ['kode' => 'BP-3.1', 'nama' => 'Akuntabilitas Tata Kelola dan Keuangan', 'metode' => 'rubrik', 'bobot' => 9],
                ['kode' => 'BP-3.2', 'nama' => 'Sistem Informasi Terintegrasi', 'metode' => 'auto_sasaran', 'bobot' => 8],
                ['kode' => 'BP-3.3', 'nama' => 'Kepuasan Pemangku Kepentingan', 'metode' => 'auto_sasaran', 'bobot' => 7],
            ],
            'C4' => [ // Diferensiasi Misi
                ['kode' => 'BP-4.1', 'nama' => 'Keunggulan/Diferensiasi Prodi (Nilai Keislaman)', 'metode' => 'rubrik', 'bobot' => 13],
                ['kode' => 'BP-4.2', 'nama' => 'Peta Jalan Pengembangan Prodi (Roadmap)', 'metode' => 'auto_sasaran', 'bobot' => 12],
            ],
        ];
    }

    private function banptIaptStruktur(): array
    {
        return [
            'C1' => [ // Budaya Mutu
                ['kode' => 'IAPT-1.1', 'nama' => 'Efektivitas Sistem Penjaminan Mutu Internal (SPMI)', 'metode' => 'auto_sasaran', 'bobot' => 8],
                ['kode' => 'IAPT-1.2', 'nama' => 'Ketersediaan Dokumen Mutu (Kebijakan, Manual, Standar, Formulir)', 'metode' => 'rubrik', 'bobot' => 5],
                ['kode' => 'IAPT-1.3', 'nama' => 'Pelaksanaan Siklus PPEPP secara Konsisten', 'metode' => 'rubrik', 'bobot' => 7],
                ['kode' => 'IAPT-1.4', 'nama' => 'Hasil Akreditasi Program Studi di Lingkungan PT', 'metode' => 'auto_lkps', 'bobot' => 5],
            ],
            'C2' => [ // Relevansi
                ['kode' => 'IAPT-2.1', 'nama' => 'Kesesuaian Visi-Misi dengan Penyelenggaraan Tridharma', 'metode' => 'rubrik', 'bobot' => 8],
                ['kode' => 'IAPT-2.2', 'nama' => 'Sistem Informasi Terintegrasi untuk Tata Kelola', 'metode' => 'auto_sasaran', 'bobot' => 9],
                ['kode' => 'IAPT-2.3', 'nama' => 'Kerjasama Nasional dan Internasional', 'metode' => 'auto_lkps', 'bobot' => 8, 'formula' => 'JML_KERJASAMA', 'ambang' => ['arah' => 'naik', 'bands' => [['skor' => 4, 'batas' => 20], ['skor' => 3, 'batas' => 10], ['skor' => 2, 'batas' => 5]]]],
            ],
            'C3' => [ // Akuntabilitas
                ['kode' => 'IAPT-3.1', 'nama' => 'Akuntabilitas Pengelolaan Keuangan', 'metode' => 'rubrik', 'bobot' => 9],
                // ✅ ditarik dari LKPS (agregasi seluruh prodi): JML_DOSEN_S3 / JML_DOSEN_TETAP
                ['kode' => 'IAPT-3.2', 'nama' => 'Persentase Dosen Bergelar Doktor', 'metode' => 'auto_lkps', 'bobot' => 8, 'formula' => 'JML_DOSEN_S3 / JML_DOSEN_TETAP * 100', 'ambang' => ['arah' => 'naik', 'bands' => [['skor' => 4, 'batas' => 50], ['skor' => 3, 'batas' => 30], ['skor' => 2, 'batas' => 15]]]],
                // ✅ ditarik dari LKPS (luaran riset per dosen) — aktif begitu data penelitian/publikasi/PkM tersedia
                ['kode' => 'IAPT-3.3', 'nama' => 'Produktivitas Penelitian dan Publikasi', 'metode' => 'auto_lkps', 'bobot' => 8, 'formula' => '(JML_PENELITIAN + JML_PUBLIKASI + JML_PKM) / JML_DOSEN_TETAP', 'ambang' => ['arah' => 'naik', 'bands' => [['skor' => 4, 'batas' => 1], ['skor' => 3, 'batas' => 0.5], ['skor' => 2, 'batas' => 0.25]]]],
            ],
            'C4' => [ // Diferensiasi Misi
                ['kode' => 'IAPT-4.1', 'nama' => 'Keunggulan/Diferensiasi Institusi (Nilai Keislaman)', 'metode' => 'rubrik', 'bobot' => 13],
                ['kode' => 'IAPT-4.2', 'nama' => 'Peta Jalan Pengembangan Institusi (Smart Campus)', 'metode' => 'auto_sasaran', 'bobot' => 12],
            ],
        ];
    }

    private function lamdikStruktur(): array
    {
        return [
            'C1' => [
                ['kode' => 'LD-1.1', 'nama' => 'Kejelasan Visi Keilmuan Program Studi Kependidikan', 'metode' => 'rubrik', 'bobot' => 5],
            ],
            'C2' => [
                ['kode' => 'LD-2.1', 'nama' => 'Efektivitas Tata Kelola Unit Pengelola', 'metode' => 'rubrik', 'bobot' => 4],
                ['kode' => 'LD-2.2', 'nama' => 'Sistem Penjaminan Mutu Internal Prodi', 'metode' => 'auto_sasaran', 'bobot' => 3.5],
            ],
            'C3' => [
                ['kode' => 'LD-3.1', 'nama' => 'Rasio Pendaftar terhadap Daya Tampung', 'metode' => 'auto_lkps', 'bobot' => 3.5],
                ['kode' => 'LD-3.2', 'nama' => 'Layanan dan Prestasi Mahasiswa', 'metode' => 'rubrik', 'bobot' => 3],
            ],
            'C4' => [
                ['kode' => 'LD-4.1', 'nama' => 'Rasio Dosen terhadap Mahasiswa', 'metode' => 'auto_lkps', 'bobot' => 3.5],
                ['kode' => 'LD-4.2', 'nama' => 'Persentase Dosen Bergelar Doktor', 'metode' => 'auto_sasaran', 'bobot' => 3.5],
            ],
            'C5' => [
                ['kode' => 'LD-5.1', 'nama' => 'Kecukupan Sarana Pembelajaran (Lab Microteaching, dll)', 'metode' => 'rubrik', 'bobot' => 3.5],
                ['kode' => 'LD-5.2', 'nama' => 'Sistem Teknologi Informasi Pendukung Pembelajaran', 'metode' => 'auto_sasaran', 'bobot' => 3],
            ],
            'C6' => [
                ['kode' => 'LD-6.1', 'nama' => 'Kurikulum Berbasis KKNI dan Kebutuhan Profesi Guru', 'metode' => 'rubrik', 'bobot' => 7],
                ['kode' => 'LD-6.2', 'nama' => 'Rata-rata IPK Lulusan', 'metode' => 'auto_tracer', 'bobot' => 4],
                ['kode' => 'LD-6.3', 'nama' => 'Pelaksanaan Program Pengalaman Lapangan (PPL)', 'metode' => 'rubrik', 'bobot' => 3],
            ],
            'C7' => [
                ['kode' => 'LD-7.1', 'nama' => 'Produktivitas Penelitian Dosen Bidang Pendidikan', 'metode' => 'auto_sasaran', 'bobot' => 4],
                ['kode' => 'LD-7.2', 'nama' => 'Publikasi Ilmiah Terindeks', 'metode' => 'auto_sasaran', 'bobot' => 3.5],
            ],
            'C8' => [
                ['kode' => 'LD-8.1', 'nama' => 'Kegiatan Pengabdian kepada Masyarakat Bidang Pendidikan', 'metode' => 'auto_lkps', 'bobot' => 7.5],
            ],
            'C9' => [
                ['kode' => 'LD-9.1', 'nama' => 'Efektivitas Penjaminan Mutu (Siklus PPEPP & AMI)', 'metode' => 'auto_sasaran', 'bobot' => 6],
                ['kode' => 'LD-9.2', 'nama' => 'Tindak Lanjut Hasil Audit Mutu Internal', 'metode' => 'rubrik', 'bobot' => 5],
            ],
        ];
    }

    private function lamsoshumStruktur(): array
    {
        return [
            'C1' => [
                ['kode' => 'LS-1.1', 'nama' => 'Kejelasan dan Kesesuaian Visi-Misi Program Studi', 'metode' => 'rubrik', 'bobot' => 5],
            ],
            'C2' => [
                ['kode' => 'LS-2.1', 'nama' => 'Efektivitas Tata Pamong dan Kepemimpinan', 'metode' => 'rubrik', 'bobot' => 5],
                ['kode' => 'LS-2.2', 'nama' => 'Sistem Penjaminan Mutu Internal (SPMI)', 'metode' => 'auto_sasaran', 'bobot' => 5],
            ],
            'C3' => [
                ['kode' => 'LS-3.1', 'nama' => 'Rasio Keketatan Seleksi Mahasiswa Baru', 'metode' => 'auto_lkps', 'bobot' => 5],
                ['kode' => 'LS-3.2', 'nama' => 'Layanan dan Pembinaan Kemahasiswaan', 'metode' => 'rubrik', 'bobot' => 5],
            ],
            'C4' => [
                ['kode' => 'LS-4.1', 'nama' => 'Rasio Dosen terhadap Mahasiswa', 'metode' => 'auto_lkps', 'bobot' => 8],
                ['kode' => 'LS-4.2', 'nama' => 'Persentase Dosen Bergelar Doktor', 'metode' => 'auto_sasaran', 'bobot' => 7],
            ],
            'C5' => [
                ['kode' => 'LS-5.1', 'nama' => 'Kecukupan Sarana dan Prasarana Pembelajaran', 'metode' => 'rubrik', 'bobot' => 5],
                ['kode' => 'LS-5.2', 'nama' => 'Sistem Teknologi Informasi Pendukung', 'metode' => 'auto_sasaran', 'bobot' => 5],
            ],
            'C6' => [
                ['kode' => 'LS-6.1', 'nama' => 'Kurikulum Berbasis OBE dan Kebutuhan Masyarakat', 'metode' => 'rubrik', 'bobot' => 10],
                ['kode' => 'LS-6.2', 'nama' => 'Rata-rata IPK Lulusan', 'metode' => 'auto_tracer', 'bobot' => 5],
                ['kode' => 'LS-6.3', 'nama' => 'Integrasi Nilai Keislaman dalam Pembelajaran', 'metode' => 'rubrik', 'bobot' => 5],
            ],
            'C7' => [
                ['kode' => 'LS-7.1', 'nama' => 'Produktivitas Penelitian Dosen', 'metode' => 'auto_sasaran', 'bobot' => 5],
                ['kode' => 'LS-7.2', 'nama' => 'Publikasi Ilmiah Terindeks', 'metode' => 'auto_sasaran', 'bobot' => 5],
            ],
            'C8' => [
                ['kode' => 'LS-8.1', 'nama' => 'Kegiatan Pengabdian kepada Masyarakat', 'metode' => 'auto_lkps', 'bobot' => 10],
            ],
            'C9' => [
                ['kode' => 'LS-9.1', 'nama' => 'Capaian Pembelajaran Lulusan dan Daya Saing', 'metode' => 'auto_tracer', 'bobot' => 5],
                ['kode' => 'LS-9.2', 'nama' => 'Efektivitas Penjaminan Mutu (PPEPP & AMI)', 'metode' => 'auto_sasaran', 'bobot' => 5],
            ],
        ];
    }

    /**
     * Petakan Sasaran Mutu universitas ke indikator BAN-PT IAPT (rumah level institusi).
     */
    private function mapSasaranKeBanptInstitusi(): void
    {
        $inst = AkreditasiInstrument::where('lembaga', 'BAN-PT')->where('level', 'institusi')->first();
        if (!$inst) return;

        $kriteriaIds = InstrumentCriteria::where('akreditasi_instrument_id', $inst->id)->pluck('id');
        $ind = InstrumentIndicator::whereIn('instrument_criteria_id', $kriteriaIds)->get()->keyBy('kode');

        $map = [
            'Audit Mutu Internal'      => ['IAPT-1.1'],
            'Sistem Informasi Terpadu' => ['IAPT-2.2'],
            'Smart Campus'             => ['IAPT-4.2'],
            'Beasiswa Studi Lanjut S3' => ['IAPT-3.2'],
            'Publikasi Artikel Ilmiah' => ['IAPT-3.3'],
        ];

        $n = 0;
        foreach (SasaranMutu::all() as $sm) {
            foreach ($map as $kw => $kodes) {
                if (!str_contains($sm->judul ?? '', $kw)) continue;
                foreach ($kodes as $k) {
                    if (!isset($ind[$k])) continue;
                    AkreditasiMapping::firstOrCreate([
                        'mappable_type'           => SasaranMutu::class,
                        'mappable_id'             => $sm->id,
                        'instrument_indicator_id' => $ind[$k]->id,
                    ], ['bobot_kontribusi' => 100, 'created_by' => 1]);
                    $n++;
                }
            }
        }
        $this->command?->info("  · {$n} tautan Sasaran Mutu → BAN-PT IAPT");
    }

    /**
     * Petakan Sasaran Mutu universitas → indikator (lintas instrumen) berdasarkan kode indikator.
     */
    private function mapSasaranKeIndikator(array $map): void
    {
        $indByKode = InstrumentIndicator::whereIn('kode', collect($map)->flatten()->all())->get()->keyBy('kode');
        $n = 0;
        foreach (SasaranMutu::all() as $sm) {
            foreach ($map as $kw => $kodes) {
                if (!str_contains($sm->judul ?? '', $kw)) continue;
                foreach ($kodes as $k) {
                    if (!isset($indByKode[$k])) continue;
                    AkreditasiMapping::firstOrCreate([
                        'mappable_type'           => SasaranMutu::class,
                        'mappable_id'             => $sm->id,
                        'instrument_indicator_id' => $indByKode[$k]->id,
                    ], ['bobot_kontribusi' => 100, 'created_by' => 1]);
                    $n++;
                }
            }
        }
        $this->command?->info("  · {$n} tautan Sasaran Mutu → indikator LAMDIK/LAMSOSHUM");
    }

    private function rubrik(string $nama): array
    {
        return [
            '1' => "Belum/tidak ada bukti pemenuhan untuk: {$nama}.",
            '2' => "Pemenuhan minimal/parsial, belum konsisten untuk: {$nama}.",
            '3' => "Terpenuhi baik & terdokumentasi untuk: {$nama}.",
            '4' => "Terpenuhi sangat baik, melampaui standar & ada bukti peningkatan berkelanjutan untuk: {$nama}.",
        ];
    }
}
