<?php

namespace Database\Seeders;

use App\Models\Iku;
use App\Models\Renstra;
use App\Models\SasaranStrategis;
use App\Models\UnitKerja;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Impor Renstra Fakultas TA 2025-2029 Versi 1.1 (naskah penetapan) utk 4 fakultas:
 * FSYA, FEBS, FDAK, FTAR — sumber: "Renstra_{KODE}_UIT_2025-2029_v1.1_Naskah_Penetapan.docx".
 * Batas data naskah 8 September 2026, baseline TS 2024/2025.
 *
 * Renstra Fakultas LAMA (id 2 FEBS, 3 FDAK, 7 FSYA, 8 FTAR, dibuat Juli 2026) adalah
 * placeholder generik — FSYA & FTAR bahkan punya 8 Sasaran Strategis dgn judul IDENTIK
 * persis ("Pengembangan Kelembagaan/Pendidikan dan Pengajaran/.../Kemahasiswaan dan
 * Alumni"), jelas bukan dari dokumen spesifik fakultas. TAK SATU PUN cocok dgn kerangka
 * 9-SS Balanced Scorecard (SS-1..SS-9, kaskade 1:1 ke Renstra Universitas id=1) yg
 * dipakai KONSISTEN di naskah v1.1. Maka: diarsipkan (status->'selesai', `renstras` TAK
 * py kolom deleted_at jadi bukan soft-delete beneran, pola reuse status existing sesuai
 * arahan user), BUKAN dihapus — Sasaran/Iku lama ikut tertinggal dgn parent non-aktif,
 * tak terhapus (tak ada cascade on delete krn tak ada delete).
 *
 * GAP YANG SENGAJA DIBIARKAN (keputusan user: impor dulu, celah dibenahi belakangan):
 * - Kolom "Dasar" (provenance target: R-UIT/R-FEBS/U/kode LAM spesifik spt "LAMDIK el.11")
 *   TIDAK tersimpan sbg field terstruktur (tak ada kolomnya di `ikus`) — hilang dari impor
 *   ini, cuma ada di naskah asli. Jangan anggap app sudah melacak ini.
 * - Iku TIDAK punya field pembeda output/outcome atau relasi "pasangan output" resmi.
 *   Workaround MINIMAL: indikator outcome (bagian 5.3 naskah) diberi prefix "[Outcome] "
 *   pada `nama` + urutan dilanjutkan setelah seluruh output SS tsb — bukan solusi
 *   struktural, cuma penanda visual sementara.
 * - Baseline "b.t." (belum tersedia, ditunda ke Lampiran L7 per fakultas) disimpan
 *   `baseline=null` — tak ada tempat utk catat PIC/tenggat pengukuran pertama.
 * - Baseline majemuk/bertingkat (mis. "61 (Genap); 71 (Ganjil)", "2 (33%)") diambil SATU
 *   angka paling representatif (biasanya genap/pertama) sbg penyederhanaan.
 * - PIC disederhanakan jadi SATU unit utama (bukan seluruh daftar PIC majemuk di naskah)
 *   krn `iku_pic_units` many-to-many ADA tapi parsing semua kombinasi PIC di naskah
 *   (free text, banyak variasi "A, B" / "A; B") terlalu berisiko salah pisah di scope ini.
 * - Renop TIDAK dibuat di seeder ini (diminta user, menyusul terpisah).
 *
 * Idempoten: idamkan via nama unik + updateOrCreate; aman dijalankan ulang (hapus-isi
 * ulang SasaranStrategis+Iku tiap Renstra fakultas v1.1 bila sudah ada sebelum re-run).
 */
class RenstraFakultasV11Seeder extends Seeder
{
    private const RENSTRA_UNIV_ID = 1;
    /** Mapping SS-1..SS-9 -> id SasaranStrategis Renstra Universitas (urutan 1..9, id 58..66). */
    private const PARENT_SS = [1 => 58, 2 => 59, 3 => 60, 4 => 61, 5 => 62, 6 => 63, 7 => 64, 8 => 65, 9 => 66];

    /** kode unit dipakai di naskah => id unit_kerjas (dicek lgsg ke DB produksi 2026-12). */
    private const UNIT = [
        'UIT' => 1, 'LPM' => 2, 'LPPM' => 3, 'FEBS' => 4, 'ESY' => 6, 'ASY' => 8, 'MBS' => 9,
        'FTAR' => 12, 'FSYA' => 13, 'FDAK' => 14, 'MES' => 15, 'MAS' => 16, 'TIP' => 17,
        'HES' => 18, 'KPI' => 19, 'DES' => 20, 'IT' => 21, 'SDM' => 22, 'KEU' => 23, 'AKD' => 24,
        'UMU' => 25, 'MTK' => 26, 'PST' => 27, 'HUM' => 28, 'MHS' => 29, 'KJM' => 30,
        'WR1' => 31, 'WR2' => 32, 'WR3' => 33, 'ADS' => 34, 'PRO' => 35, 'OPD' => 36,
    ];

    private const OLD_RENSTRA_FAKULTAS_IDS = [2, 3, 7, 8];

    public function run(): void
    {
        DB::transaction(function () {
            foreach (self::OLD_RENSTRA_FAKULTAS_IDS as $id) {
                Renstra::whereKey($id)->update(['status' => 'selesai']);
            }
            $this->command?->info('Renstra Fakultas lama (id ' . implode(',', self::OLD_RENSTRA_FAKULTAS_IDS) . ') diarsipkan (status=selesai).');

            $this->importFakultas('Fakultas Syariah', 'FSYA', self::dataFsya());
            $this->importFakultas('Fakultas Ekonomi dan Bisnis Syariah', 'FEBS', self::dataFebs());
            $this->importFakultas('Fakultas Dakwah', 'FDAK', self::dataFdak());
            $this->importFakultas('Fakultas Tarbiyah', 'FTAR', self::dataFtar());
        });
    }

    private function importFakultas(string $namaFakultas, string $kodeUnit, array $sasaranData): void
    {
        $unitId = self::UNIT[$kodeUnit];
        $nama = "Renstra {$namaFakultas} 2025–2029 (Versi 1.1)";

        $renstra = Renstra::updateOrCreate(
            ['nama' => $nama],
            [
                'rip_id'            => null,
                'parent_renstra_id' => self::RENSTRA_UNIV_ID,
                'unit_kerja_id'     => $unitId,
                'tahun_awal'        => 2025,
                'tahun_akhir'       => 2029,
                'deskripsi'         => "Naskah Penetapan Versi 1.1, batas data 8 September 2026, baseline TS 2024/2025.",
                'status'            => 'aktif',
                'created_by'        => 1,
            ]
        );

        // Idempoten: bersihkan SS+Iku lama milik Renstra v1.1 ini bila rerun.
        $oldSsIds = SasaranStrategis::where('renstra_id', $renstra->id)->pluck('id');
        Iku::whereIn('sasaran_strategis_id', $oldSsIds)->delete();
        SasaranStrategis::where('renstra_id', $renstra->id)->delete();

        $n = 0;
        foreach ($sasaranData as $urutan => $ss) {
            $sasaran = SasaranStrategis::create([
                'renstra_id'         => $renstra->id,
                'judul'              => $ss['judul'],
                'deskripsi'          => $ss['perspektif'] . '. Tujuan fakultas terkait: ' . $ss['tujuan'] . '.',
                'pic_unit_id'        => $unitId,
                'parent_sasaran_ids' => [self::PARENT_SS[$urutan]],
                'urutan'             => $urutan,
                'created_by'         => 1,
            ]);
            $sasaran->picUnits()->sync([$unitId]);

            $urutanIku = 0;
            foreach ($ss['output'] as $ind) {
                $urutanIku++;
                $this->buatIku($sasaran->id, $ind, $urutanIku, false);
                $n++;
            }
            foreach ($ss['outcome'] as $ind) {
                $urutanIku++;
                $this->buatIku($sasaran->id, $ind, $urutanIku, true);
                $n++;
            }
        }

        $this->command?->info("{$namaFakultas}: Renstra #{$renstra->id}, " . count($sasaranData) . " Sasaran Strategis, {$n} indikator.");
    }

    private function buatIku(int $sasaranId, array $ind, int $urutan, bool $outcome): void
    {
        $picUnitId = self::UNIT[$ind['pic']] ?? null;

        $iku = Iku::create([
            'sasaran_strategis_id' => $sasaranId,
            'klasifikasi'          => $ind['jenis'],
            'nama'                 => ($outcome ? '[Outcome] ' : '') . $ind['nama'],
            'formula'              => null,
            'satuan'               => $ind['satuan'],
            'target'               => $ind['target'] ?? null,
            'target_tahunan'       => $ind['th'],
            'baseline'             => $ind['baseline'] ?? null,
            'frekuensi'            => 'tahunan',
            'urutan'               => $urutan,
            'created_by'           => 1,
        ]);

        if ($picUnitId) {
            $iku->picUnits()->sync([$picUnitId]);
        }
    }

    // ============================================================
    //  DATA PER FAKULTAS
    //  th = target_tahunan ['2025'=>..,'2026'=>..,'2027'=>..,'2028'=>..,'2029'=>..]
    //  target = angka tahun terakhir (2029) bila bisa diparse bersih, else null
    //  baseline = angka representatif bila bisa diparse bersih, else null ("b.t." dsb)
    // ============================================================

    public static function dataFsya(): array
    {
        return [
            1 => ['judul' => 'Meningkatnya jumlah mahasiswa dan mutu lulusan HES', 'perspektif' => 'Stakeholders', 'tujuan' => 'T1',
                'output' => [
                    ['kode' => 'SS-1.1', 'nama' => 'Mahasiswa aktif HES (PDDikti, semester ganjil)', 'jenis' => 'iku', 'satuan' => 'orang', 'baseline' => 61, 'target' => 150, 'th' => ['2025' => '70', '2026' => '85', '2027' => '105', '2028' => '125', '2029' => '150'], 'pic' => 'HES'],
                    ['kode' => 'SS-1.2', 'nama' => 'Lulusan bekerja/berwirausaha/studi lanjut dengan masa tunggu ≤ 6 bulan', 'jenis' => 'iku', 'satuan' => '% responden', 'baseline' => 56, 'target' => 80, 'th' => ['2025' => '65', '2026' => '70', '2027' => '75', '2028' => '78', '2029' => '80'], 'pic' => 'HES'],
                    ['kode' => 'SS-1.3', 'nama' => 'Tingkat respons tracer study lulusan HES', 'jenis' => 'iku', 'satuan' => '% lulusan', 'baseline' => null, 'target' => 80, 'th' => ['2025' => '50', '2026' => '60', '2027' => '70', '2028' => '75', '2029' => '80'], 'pic' => 'KJM'],
                    ['kode' => 'SS-1.4', 'nama' => 'Lulusan reguler lulus ≤ 4 tahun', 'jenis' => 'iku', 'satuan' => '% lulusan', 'baseline' => 24, 'target' => 70, 'th' => ['2025' => '50', '2026' => '55', '2027' => '60', '2028' => '65', '2029' => '70'], 'pic' => 'HES'],
                    ['kode' => 'SS-1.5', 'nama' => 'Mitra magang aktif', 'jenis' => 'iku', 'satuan' => 'mitra', 'baseline' => null, 'target' => 6, 'th' => ['2025' => '6', '2026' => '6', '2027' => '6', '2028' => '6', '2029' => '6'], 'pic' => 'HES'],
                    ['kode' => 'SS-1.6', 'nama' => 'Program pelatihan dan sertifikasi kompetensi mahasiswa', 'jenis' => 'ikt', 'satuan' => 'program/thn', 'baseline' => null, 'target' => 1, 'th' => ['2025' => '1', '2026' => '1', '2027' => '1', '2028' => '1', '2029' => '1'], 'pic' => 'HES'],
                    ['kode' => 'SS-1.7', 'nama' => 'Mahasiswa penerima beasiswa', 'jenis' => 'iku', 'satuan' => '% mhs', 'baseline' => null, 'target' => 10, 'th' => ['2025' => '10', '2026' => '10', '2027' => '10', '2028' => '10', '2029' => '10'], 'pic' => 'KJM'],
                ],
                'outcome' => [
                    ['kode' => 'SS-1.8', 'nama' => 'Lulusan yang memiliki sertifikat kompetensi/profesi', 'jenis' => 'iku', 'satuan' => '% lulusan', 'baseline' => null, 'target' => 60, 'th' => ['2025' => '20', '2026' => '30', '2027' => '40', '2028' => '50', '2029' => '60'], 'pic' => 'HES'],
                    ['kode' => 'SS-1.9', 'nama' => 'Kepuasan pengguna lulusan (puas–sangat puas)', 'jenis' => 'iku', 'satuan' => '% responden', 'baseline' => null, 'target' => 90, 'th' => ['2025' => '≥80', '2026' => '≥82', '2027' => '≥85', '2028' => '≥87', '2029' => '≥90'], 'pic' => 'KJM'],
                    ['kode' => 'SS-1.10', 'nama' => 'Kesesuaian bidang kerja lulusan dengan HES (sedang–tinggi)', 'jenis' => 'iku', 'satuan' => '% responden', 'baseline' => 44, 'target' => 70, 'th' => ['2025' => '50', '2026' => '55', '2027' => '60', '2028' => '65', '2029' => '70'], 'pic' => 'HES'],
                    ['kode' => 'SS-1.11', 'nama' => 'Kepuasan alumni terhadap layanan pendidikan', 'jenis' => 'iku', 'satuan' => 'skor (1–4)', 'baseline' => 3.05, 'target' => 3.50, 'th' => ['2025' => '3,10', '2026' => '3,20', '2027' => '3,30', '2028' => '3,40', '2029' => '3,50'], 'pic' => 'HES'],
                ],
            ],
            2 => ['judul' => 'Menguatnya nilai T.A.Z.K.I.A sebagai landasan berpikir dan bertindak', 'perspektif' => 'Internal process', 'tujuan' => 'T6',
                'output' => [
                    ['kode' => 'SS-2.1', 'nama' => 'RPS yang memuat integrasi nilai Islam/maqashid syariah', 'jenis' => 'ikt', 'satuan' => '% MK', 'baseline' => null, 'target' => 100, 'th' => ['2025' => '70', '2026' => '80', '2027' => '90', '2028' => '100', '2029' => '100'], 'pic' => 'HES'],
                    ['kode' => 'SS-2.2', 'nama' => 'Student Dynamic Session diikuti mahasiswa HES', 'jenis' => 'ikt', 'satuan' => 'sesi/thn', 'baseline' => null, 'target' => 14, 'th' => ['2025' => '14', '2026' => '14', '2027' => '14', '2028' => '14', '2029' => '14'], 'pic' => 'MHS'],
                ],
                'outcome' => [
                    ['kode' => 'SS-2.3', 'nama' => 'Internalisasi nilai T.A.Z.K.I.A pada mahasiswa dan lulusan', 'jenis' => 'ikt', 'satuan' => 'skor survei', 'baseline' => null, 'target' => null, 'th' => ['2025' => 'baseline', '2026' => '+0,1', '2027' => '+0,2', '2028' => '+0,3', '2029' => '+0,4'], 'pic' => 'HES'],
                ],
            ],
            3 => ['judul' => 'Meningkatnya kualitas pendidikan HES yang relevan dengan industri halal dan menuju akreditasi Unggul', 'perspektif' => 'Internal process', 'tujuan' => 'T1, T5',
                'output' => [
                    ['kode' => 'SS-3.1', 'nama' => 'Status akreditasi Prodi HES', 'jenis' => 'iku', 'satuan' => 'peringkat', 'baseline' => null, 'target' => null, 'th' => ['2025' => 'Baik Sekali', '2026' => 'Reakreditasi diajukan sebelum 7 Okt 2026', '2027' => 'Terakreditasi', '2028' => 'Pengajuan Unggul', '2029' => 'Unggul'], 'pic' => 'HES'],
                    ['kode' => 'SS-3.2', 'nama' => 'Prestasi mahasiswa terhadap jumlah mahasiswa', 'jenis' => 'iku', 'satuan' => '%', 'baseline' => null, 'target' => 25, 'th' => ['2025' => '15', '2026' => '15', '2027' => '20', '2028' => '20', '2029' => '25'], 'pic' => 'HES'],
                    ['kode' => 'SS-3.3', 'nama' => 'Nilai EDOM', 'jenis' => 'iku', 'satuan' => 'skor (1–5)', 'baseline' => null, 'target' => 4.4, 'th' => ['2025' => '4,0', '2026' => '4,1', '2027' => '4,2', '2028' => '4,3', '2029' => '4,4'], 'pic' => 'HES'],
                    ['kode' => 'SS-3.4', 'nama' => 'Mata kuliah yang melibatkan dosen praktisi', 'jenis' => 'iku', 'satuan' => '% MK', 'baseline' => null, 'target' => 15, 'th' => ['2025' => '10', '2026' => '10', '2027' => '12', '2028' => '13', '2029' => '15'], 'pic' => 'HES'],
                    ['kode' => 'SS-3.5', 'nama' => 'Pertemuan dosen Pembimbing Akademik', 'jenis' => 'iku', 'satuan' => 'kali/smt', 'baseline' => null, 'target' => 2, 'th' => ['2025' => '2', '2026' => '2', '2027' => '2', '2028' => '2', '2029' => '2'], 'pic' => 'HES'],
                    ['kode' => 'SS-3.6', 'nama' => 'Kurikulum OBE ditinjau dengan pengguna lulusan dan industri halal', 'jenis' => 'iku', 'satuan' => 'kali/thn', 'baseline' => null, 'target' => 1, 'th' => ['2025' => '1', '2026' => '1', '2027' => '1', '2028' => '1', '2029' => '1'], 'pic' => 'HES'],
                ],
                'outcome' => [
                    ['kode' => 'SS-3.7', 'nama' => 'Capaian CPL lulusan terukur', 'jenis' => 'iku', 'satuan' => '% CPL tercapai', 'baseline' => null, 'target' => 85, 'th' => ['2025' => '75', '2026' => '78', '2027' => '80', '2028' => '83', '2029' => '≥85'], 'pic' => 'HES'],
                    ['kode' => 'SS-3.8', 'nama' => 'Mahasiswa non-aktif terhadap total terdaftar', 'jenis' => 'iku', 'satuan' => '%', 'baseline' => 21.8, 'target' => 8, 'th' => ['2025' => '18', '2026' => '15', '2027' => '12', '2028' => '10', '2029' => '8'], 'pic' => 'AKD'],
                ],
            ],
            4 => ['judul' => 'Meningkatnya kualitas penelitian hukum ekonomi syariah yang bereputasi', 'perspektif' => 'Internal process', 'tujuan' => 'T2',
                'output' => [
                    ['kode' => 'SS-4.1', 'nama' => 'Publikasi dosen tetap (semua kategori)', 'jenis' => 'iku', 'satuan' => 'judul/dosen/thn', 'baseline' => 1.7, 'target' => 2, 'th' => ['2025' => '1', '2026' => '1', '2027' => '1', '2028' => '2', '2029' => '2'], 'pic' => 'LPPM'],
                    ['kode' => 'SS-4.2', 'nama' => 'Publikasi bereputasi (SINTA 1–2/Scopus/WoS)', 'jenis' => 'iku', 'satuan' => 'judul/thn', 'baseline' => 0, 'target' => 4, 'th' => ['2025' => '1', '2026' => '2', '2027' => '2', '2028' => '3', '2029' => '4'], 'pic' => 'LPPM'],
                    ['kode' => 'SS-4.3', 'nama' => 'Dosen penerima hibah riset/PkM', 'jenis' => 'iku', 'satuan' => '% dosen', 'baseline' => 0, 'target' => 18, 'th' => ['2025' => '10', '2026' => '12', '2027' => '15', '2028' => '15', '2029' => '18'], 'pic' => 'LPPM'],
                    ['kode' => 'SS-4.4', 'nama' => 'Penelitian yang melibatkan mahasiswa', 'jenis' => 'ikt', 'satuan' => '% judul', 'baseline' => null, 'target' => 50, 'th' => ['2025' => '20', '2026' => '30', '2027' => '40', '2028' => '45', '2029' => '50'], 'pic' => 'HES'],
                ],
                'outcome' => [
                    ['kode' => 'SS-4.5', 'nama' => 'Sitasi karya dosen tetap HES', 'jenis' => 'iku', 'satuan' => 'sitasi/tahun', 'baseline' => null, 'target' => null, 'th' => ['2025' => 'baseline', '2026' => '+15%', '2027' => '+15%', '2028' => '+15%', '2029' => '+15%'], 'pic' => 'LPPM'],
                    ['kode' => 'SS-4.6', 'nama' => 'Hasil riset dimanfaatkan (bahan ajar, HKI, rujukan kebijakan/regulasi)', 'jenis' => 'iku', 'satuan' => 'judul/tahun', 'baseline' => null, 'target' => 3, 'th' => ['2025' => '1', '2026' => '2', '2027' => '2', '2028' => '3', '2029' => '3'], 'pic' => 'LPPM'],
                ],
            ],
            5 => ['judul' => 'Meningkatnya peran mitra strategis dalam PkM', 'perspektif' => 'Internal process', 'tujuan' => 'T3',
                'output' => [
                    ['kode' => 'SS-5.1', 'nama' => 'PkM dosen tetap tercatat', 'jenis' => 'iku', 'satuan' => 'kegiatan/dosen/thn', 'baseline' => 0, 'target' => 1, 'th' => ['2025' => '1', '2026' => '1', '2027' => '1', '2028' => '1', '2029' => '1'], 'pic' => 'LPPM'],
                    ['kode' => 'SS-5.2', 'nama' => 'PkM pendukung industri halal/zakat/wakaf/waris', 'jenis' => 'ikt', 'satuan' => 'program/thn', 'baseline' => null, 'target' => 3, 'th' => ['2025' => '1', '2026' => '1', '2027' => '2', '2028' => '2', '2029' => '3'], 'pic' => 'LPPM'],
                    ['kode' => 'SS-5.3', 'nama' => 'Kerja sama terimplementasi (aktif)', 'jenis' => 'iku', 'satuan' => 'dokumen', 'baseline' => 2, 'target' => 6, 'th' => ['2025' => '3', '2026' => '4', '2027' => '5', '2028' => '5', '2029' => '6'], 'pic' => 'KJM'],
                ],
                'outcome' => [
                    ['kode' => 'SS-5.4', 'nama' => 'Mitra PkM dengan dampak terukur (mis. UMKM bersertifikat halal setelah pendampingan)', 'jenis' => 'iku', 'satuan' => 'mitra/tahun', 'baseline' => null, 'target' => 10, 'th' => ['2025' => '1', '2026' => '3', '2027' => '5', '2028' => '7', '2029' => '10'], 'pic' => 'LPPM'],
                    ['kode' => 'SS-5.5', 'nama' => 'Kepuasan mitra PkM dan kerja sama', 'jenis' => 'iku', 'satuan' => '% puas', 'baseline' => null, 'target' => 85, 'th' => ['2025' => '75', '2026' => '78', '2027' => '80', '2028' => '83', '2029' => '85'], 'pic' => 'KJM'],
                    ['kode' => 'SS-5.6', 'nama' => 'Kerja sama yang menghasilkan luaran (magang, mobilitas, riset/PkM bersama)', 'jenis' => 'iku', 'satuan' => '% kerja sama aktif', 'baseline' => null, 'target' => 80, 'th' => ['2025' => '50', '2026' => '60', '2027' => '70', '2028' => '75', '2029' => '80'], 'pic' => 'KJM'],
                ],
            ],
            6 => ['judul' => 'Menguatnya tata kelola dan operational excellence fakultas', 'perspektif' => 'Internal process', 'tujuan' => 'T5',
                'output' => [
                    ['kode' => 'SS-6.1', 'nama' => 'Temuan AMI fakultas/prodi ditutup tepat waktu', 'jenis' => 'ikt', 'satuan' => '% temuan', 'baseline' => null, 'target' => 100, 'th' => ['2025' => '80', '2026' => '90', '2027' => '100', '2028' => '100', '2029' => '100'], 'pic' => 'FSYA'],
                    ['kode' => 'SS-6.2', 'nama' => 'Kesesuaian data mahasiswa internal–PDDikti', 'jenis' => 'iku', 'satuan' => '%', 'baseline' => null, 'target' => 100, 'th' => ['2025' => '95', '2026' => '100', '2027' => '100', '2028' => '100', '2029' => '100'], 'pic' => 'AKD'],
                    ['kode' => 'SS-6.3', 'nama' => 'Renop dan RKAT fakultas tersusun dan dimonev', 'jenis' => 'ikt', 'satuan' => 'dok/thn', 'baseline' => null, 'target' => 1, 'th' => ['2025' => '1', '2026' => '1', '2027' => '1', '2028' => '1', '2029' => '1'], 'pic' => 'FSYA'],
                    ['kode' => 'SS-6.4', 'nama' => 'Layanan inklusif dan mekanisme pencegahan serta penanganan kekerasan berjalan di FSYA', 'jenis' => 'iku', 'satuan' => 'laporan/thn', 'baseline' => null, 'target' => 1, 'th' => ['2025' => '-', '2026' => '1', '2027' => '1', '2028' => '1', '2029' => '1'], 'pic' => 'FSYA'],
                ],
                'outcome' => [],
            ],
            7 => ['judul' => 'Meningkatnya sarana dan prasarana tridharma yang relevan', 'perspektif' => 'Organization capability', 'tujuan' => 'T1',
                'output' => [
                    ['kode' => 'SS-7.1', 'nama' => 'Kepuasan terhadap fasilitas pembelajaran utama', 'jenis' => 'iku', 'satuan' => 'skor', 'baseline' => null, 'target' => 4.3, 'th' => ['2025' => '3,8', '2026' => '4,0', '2027' => '4,1', '2028' => '4,2', '2029' => '4,3'], 'pic' => 'UMU'],
                    ['kode' => 'SS-7.2', 'nama' => 'Kepuasan terhadap fasilitas pendukung', 'jenis' => 'iku', 'satuan' => 'skor', 'baseline' => null, 'target' => 4.5, 'th' => ['2025' => '4,0', '2026' => '4,0', '2027' => '4,1', '2028' => '4,2', '2029' => '4,5'], 'pic' => 'UMU'],
                    ['kode' => 'SS-7.3', 'nama' => 'Laboratorium peradilan semu/klinik hukum ekonomi syariah', 'jenis' => 'ikt', 'satuan' => 'lab', 'baseline' => null, 'target' => 1, 'th' => ['2025' => '-', '2026' => '1', '2027' => '1', '2028' => '1', '2029' => '1'], 'pic' => 'UMU'],
                ],
                'outcome' => [],
            ],
            8 => ['judul' => 'Meningkatnya kualitas dosen dan tendik', 'perspektif' => 'Organization capability', 'tujuan' => 'T4',
                'output' => [
                    ['kode' => 'SS-8.1', 'nama' => 'Dosen tetap HES bergelar S3', 'jenis' => 'iku', 'satuan' => 'orang', 'baseline' => 2, 'target' => 4, 'th' => ['2025' => '2', '2026' => '3', '2027' => '3', '2028' => '4', '2029' => '4 (≥ 50%)'], 'pic' => 'SDM'],
                    ['kode' => 'SS-8.2', 'nama' => 'Dosen tetap HES berjabatan Lektor Kepala atau lebih', 'jenis' => 'iku', 'satuan' => 'orang', 'baseline' => 0, 'target' => 2, 'th' => ['2025' => '0', '2026' => '0', '2027' => '1', '2028' => '1', '2029' => '2'], 'pic' => 'SDM'],
                    ['kode' => 'SS-8.3', 'nama' => 'Dosen dan tendik mengikuti pelatihan kompetensi', 'jenis' => 'iku', 'satuan' => '% SDM', 'baseline' => null, 'target' => 75, 'th' => ['2025' => '50', '2026' => '60', '2027' => '65', '2028' => '70', '2029' => '75'], 'pic' => 'SDM'],
                    ['kode' => 'SS-8.4', 'nama' => 'Dosen dengan skor TOEFL ≥ 450', 'jenis' => 'ikt', 'satuan' => '% dosen', 'baseline' => null, 'target' => 35, 'th' => ['2025' => '20', '2026' => '25', '2027' => '30', '2028' => '30', '2029' => '35'], 'pic' => 'SDM'],
                    ['kode' => 'SS-8.5', 'nama' => 'Dosen tetap HES', 'jenis' => 'iku', 'satuan' => 'orang', 'baseline' => 6, 'target' => 8, 'th' => ['2025' => '6', '2026' => '6', '2027' => '7', '2028' => '8', '2029' => '8'], 'pic' => 'SDM'],
                ],
                'outcome' => [
                    ['kode' => 'SS-8.6', 'nama' => 'Rekognisi dosen (narasumber, reviewer, editor, pakar nasional/internasional)', 'jenis' => 'iku', 'satuan' => 'orang/tahun', 'baseline' => null, 'target' => 6, 'th' => ['2025' => '2', '2026' => '3', '2027' => '4', '2028' => '5', '2029' => '6'], 'pic' => 'SDM'],
                ],
            ],
            9 => ['judul' => 'Meningkatnya kemampuan finansial fakultas', 'perspektif' => 'Financial', 'tujuan' => 'T5',
                'output' => [
                    ['kode' => 'SS-9.1', 'nama' => 'Realisasi RKAT fakultas sesuai rencana', 'jenis' => 'ikt', 'satuan' => '%', 'baseline' => null, 'target' => 95, 'th' => ['2025' => '85', '2026' => '90', '2027' => '90', '2028' => '95', '2029' => '95'], 'pic' => 'KEU'],
                    ['kode' => 'SS-9.2', 'nama' => 'Pendanaan eksternal (hibah/kerja sama) yang dikelola HES', 'jenis' => 'ikt', 'satuan' => 'Rp juta/thn', 'baseline' => 0, 'target' => null, 'th' => ['2025' => 'Ditetapkan bersama KEU dalam RKAT', '2026' => '', '2027' => '', '2028' => '', '2029' => ''], 'pic' => 'KEU'],
                ],
                'outcome' => [],
            ],
        ];
    }

    public static function dataFebs(): array
    {
        return [
            1 => ['judul' => 'Meningkatnya jumlah mahasiswa dan mutu lulusan FEBS', 'perspektif' => 'Stakeholders', 'tujuan' => 'T4',
                'output' => [
                    ['kode' => 'SS-1.1', 'nama' => 'Mahasiswa aktif FEBS (PDDikti, semester ganjil)', 'jenis' => 'iku', 'satuan' => 'orang', 'baseline' => 713, 'target' => 1020, 'th' => ['2025' => '830', '2026' => '870', '2027' => '920', '2028' => '970', '2029' => '1.020'], 'pic' => 'FEBS'],
                    ['kode' => 'SS-1.2', 'nama' => 'Lulusan bekerja/berwirausaha/studi lanjut dengan masa tunggu ≤ 6 bulan', 'jenis' => 'iku', 'satuan' => '% responden', 'baseline' => 68, 'target' => 85, 'th' => ['2025' => '75', '2026' => '78', '2027' => '80', '2028' => '83', '2029' => '≥85'], 'pic' => 'FEBS'],
                    ['kode' => 'SS-1.3', 'nama' => 'Tingkat respons tracer study (seluruh prodi; magister dipantau terpisah)', 'jenis' => 'iku', 'satuan' => '% lulusan', 'baseline' => 69, 'target' => 80, 'th' => ['2025' => '70', '2026' => '75', '2027' => '80', '2028' => '80', '2029' => '80'], 'pic' => 'KJM'],
                    ['kode' => 'SS-1.4', 'nama' => 'Lulusan tepat waktu (sarjana ≤ 4 tahun; magister ≤ 2 tahun)', 'jenis' => 'iku', 'satuan' => '% lulusan', 'baseline' => 61, 'target' => 100, 'th' => ['2025' => '100', '2026' => '100', '2027' => '100', '2028' => '100', '2029' => '100'], 'pic' => 'FEBS'],
                    ['kode' => 'SS-1.5', 'nama' => 'Mitra magang aktif per prodi', 'jenis' => 'iku', 'satuan' => 'mitra/prodi', 'baseline' => null, 'target' => 6, 'th' => ['2025' => '6', '2026' => '6', '2027' => '6', '2028' => '6', '2029' => '6'], 'pic' => 'FEBS'],
                    ['kode' => 'SS-1.6', 'nama' => 'Mahasiswa bersertifikat kompetensi', 'jenis' => 'iku', 'satuan' => '% mhs', 'baseline' => null, 'target' => 70, 'th' => ['2025' => '30', '2026' => '40', '2027' => '50', '2028' => '60', '2029' => '≥70'], 'pic' => 'FEBS'],
                    ['kode' => 'SS-1.7', 'nama' => 'Mahasiswa penerima beasiswa', 'jenis' => 'iku', 'satuan' => '% mhs', 'baseline' => null, 'target' => 10, 'th' => ['2025' => '10', '2026' => '10', '2027' => '10', '2028' => '10', '2029' => '10'], 'pic' => 'KJM'],
                    ['kode' => 'SS-1.8', 'nama' => 'Mahasiswa mengikuti program soft skills', 'jenis' => 'ikt', 'satuan' => '% mhs', 'baseline' => null, 'target' => 100, 'th' => ['2025' => '60', '2026' => '70', '2027' => '80', '2028' => '90', '2029' => '100'], 'pic' => 'MHS'],
                ],
                'outcome' => [
                    ['kode' => 'SS-1.9', 'nama' => 'Kepuasan pengguna lulusan (puas–sangat puas)', 'jenis' => 'iku', 'satuan' => '% responden', 'baseline' => null, 'target' => 90, 'th' => ['2025' => '≥80', '2026' => '≥82', '2027' => '≥85', '2028' => '≥87', '2029' => '≥90'], 'pic' => 'KJM'],
                    ['kode' => 'SS-1.10', 'nama' => 'Kesesuaian bidang kerja lulusan (sedang–tinggi)', 'jenis' => 'iku', 'satuan' => '% responden', 'baseline' => 90, 'target' => 90, 'th' => ['2025' => '≥90', '2026' => '≥90', '2027' => '≥90', '2028' => '≥90', '2029' => '≥90'], 'pic' => 'KJM'],
                    ['kode' => 'SS-1.11', 'nama' => 'Kepuasan alumni terhadap layanan pendidikan', 'jenis' => 'iku', 'satuan' => 'skor (1–4)', 'baseline' => 3.28, 'target' => 3.60, 'th' => ['2025' => '3,30', '2026' => '3,40', '2027' => '3,50', '2028' => '3,55', '2029' => '3,60'], 'pic' => 'KJM'],
                    ['kode' => 'SS-1.12', 'nama' => 'Mahasiswa mengundurkan diri per tahun', 'jenis' => 'iku', 'satuan' => 'orang', 'baseline' => 151, 'target' => 40, 'th' => ['2025' => '≤100', '2026' => '≤80', '2027' => '≤60', '2028' => '≤50', '2029' => '≤40'], 'pic' => 'MHS'],
                ],
            ],
            2 => ['judul' => 'Menguatnya nilai T.A.Z.K.I.A sebagai landasan berpikir dan bertindak', 'perspektif' => 'Internal process', 'tujuan' => 'T1',
                'output' => [
                    ['kode' => 'SS-2.1', 'nama' => 'Mata kuliah terintegrasi nilai Islam dan etika', 'jenis' => 'ikt', 'satuan' => '% MK', 'baseline' => null, 'target' => 100, 'th' => ['2025' => '70', '2026' => '80', '2027' => '90', '2028' => '100', '2029' => '100'], 'pic' => 'FEBS'],
                    ['kode' => 'SS-2.2', 'nama' => 'Student Dynamic Session diikuti mahasiswa FEBS', 'jenis' => 'ikt', 'satuan' => 'sesi/thn', 'baseline' => null, 'target' => 14, 'th' => ['2025' => '14', '2026' => '14', '2027' => '14', '2028' => '14', '2029' => '14'], 'pic' => 'MHS'],
                ],
                'outcome' => [
                    ['kode' => 'SS-2.3', 'nama' => 'Internalisasi nilai T.A.Z.K.I.A pada mahasiswa dan lulusan', 'jenis' => 'ikt', 'satuan' => 'skor survei', 'baseline' => null, 'target' => null, 'th' => ['2025' => 'baseline', '2026' => '+0,1', '2027' => '+0,2', '2028' => '+0,3', '2029' => '+0,4'], 'pic' => 'FEBS'],
                ],
            ],
            3 => ['judul' => 'Meningkatnya kualitas, digitalisasi, dan internasionalisasi pendidikan menuju seluruh prodi Unggul', 'perspektif' => 'Internal process', 'tujuan' => 'T1, T2, T3',
                'output' => [
                    ['kode' => 'SS-3.1', 'nama' => 'Prodi FEBS berperingkat Unggul', 'jenis' => 'iku', 'satuan' => '% prodi berperingkat', 'baseline' => 60, 'target' => 100, 'th' => ['2025' => '100', '2026' => '100', '2027' => '100', '2028' => '100', '2029' => '100'], 'pic' => 'FEBS'],
                    ['kode' => 'SS-3.2', 'nama' => 'Status akreditasi DES', 'jenis' => 'iku', 'satuan' => 'status', 'baseline' => null, 'target' => null, 'th' => ['2025' => '-', '2026' => 'Terakreditasi pertama', '2027' => 'Terakreditasi pertama', '2028' => 'Pengajuan terakreditasi', '2029' => 'Terakreditasi'], 'pic' => 'DES'],
                    ['kode' => 'SS-3.3', 'nama' => 'Prodi menerapkan OBE', 'jenis' => 'iku', 'satuan' => '% prodi', 'baseline' => null, 'target' => 100, 'th' => ['2025' => '60', '2026' => '75', '2027' => '90', '2028' => '100', '2029' => '100'], 'pic' => 'FEBS'],
                    ['kode' => 'SS-3.4', 'nama' => 'Kurikulum ditinjau secara periodik', 'jenis' => 'iku', 'satuan' => 'prodi', 'baseline' => null, 'target' => null, 'th' => ['2025' => 'Seluruh', '2026' => 'Seluruh', '2027' => 'Seluruh', '2028' => 'Seluruh', '2029' => 'Seluruh'], 'pic' => 'FEBS'],
                    ['kode' => 'SS-3.5', 'nama' => 'Mata kuliah berbasis digital/PBL/CBL', 'jenis' => 'ikt', 'satuan' => '% MK', 'baseline' => null, 'target' => 90, 'th' => ['2025' => '40', '2026' => '55', '2027' => '70', '2028' => '85', '2029' => '≥90'], 'pic' => 'FEBS'],
                    ['kode' => 'SS-3.6', 'nama' => 'Mata kuliah memiliki RPS dan bahan ajar digital', 'jenis' => 'iku', 'satuan' => '% MK', 'baseline' => null, 'target' => 100, 'th' => ['2025' => '75', '2026' => '90', '2027' => '100', '2028' => '100', '2029' => '100'], 'pic' => 'FEBS'],
                    ['kode' => 'SS-3.7', 'nama' => 'Mahasiswa mengikuti MBKM', 'jenis' => 'iku', 'satuan' => '% mhs', 'baseline' => null, 'target' => 100, 'th' => ['2025' => '100', '2026' => '100', '2027' => '100', '2028' => '100', '2029' => '100'], 'pic' => 'FEBS'],
                    ['kode' => 'SS-3.8', 'nama' => 'Mata kuliah menggunakan referensi internasional', 'jenis' => 'iku', 'satuan' => '% MK', 'baseline' => null, 'target' => 100, 'th' => ['2025' => '100', '2026' => '100', '2027' => '100', '2028' => '100', '2029' => '100'], 'pic' => 'FEBS'],
                    ['kode' => 'SS-3.9', 'nama' => 'Kelas/kuliah tamu internasional', 'jenis' => 'iku', 'satuan' => 'kegiatan/thn', 'baseline' => null, 'target' => 6, 'th' => ['2025' => '2', '2026' => '3', '2027' => '4', '2028' => '5', '2029' => '≥6'], 'pic' => 'FEBS'],
                    ['kode' => 'SS-3.10', 'nama' => 'Peserta program mobilitas internasional (mahasiswa/dosen)', 'jenis' => 'iku', 'satuan' => 'orang/thn', 'baseline' => null, 'target' => 30, 'th' => ['2025' => '10', '2026' => '15', '2027' => '20', '2028' => '25', '2029' => '≥30'], 'pic' => 'KJM'],
                    ['kode' => 'SS-3.11', 'nama' => 'Prestasi mahasiswa terhadap jumlah mahasiswa', 'jenis' => 'iku', 'satuan' => '%', 'baseline' => null, 'target' => 25, 'th' => ['2025' => '15', '2026' => '15', '2027' => '20', '2028' => '20', '2029' => '25'], 'pic' => 'MHS'],
                    ['kode' => 'SS-3.12', 'nama' => 'Nilai EDOM', 'jenis' => 'iku', 'satuan' => 'skor (1–5)', 'baseline' => null, 'target' => 4.4, 'th' => ['2025' => '4,0', '2026' => '4,1', '2027' => '4,2', '2028' => '4,3', '2029' => '4,4'], 'pic' => 'AKD'],
                    ['kode' => 'SS-3.13', 'nama' => 'Mata kuliah yang melibatkan dosen praktisi', 'jenis' => 'iku', 'satuan' => '% MK', 'baseline' => null, 'target' => 15, 'th' => ['2025' => '10', '2026' => '10', '2027' => '12', '2028' => '13', '2029' => '15'], 'pic' => 'FEBS'],
                ],
                'outcome' => [
                    ['kode' => 'SS-3.14', 'nama' => 'Capaian CPL lulusan terukur', 'jenis' => 'iku', 'satuan' => '% CPL tercapai', 'baseline' => null, 'target' => 85, 'th' => ['2025' => '75', '2026' => '78', '2027' => '80', '2028' => '83', '2029' => '≥85'], 'pic' => 'FEBS'],
                    ['kode' => 'SS-3.15', 'nama' => 'Mahasiswa non-aktif terhadap total terdaftar', 'jenis' => 'iku', 'satuan' => '%', 'baseline' => 13.6, 'target' => 6, 'th' => ['2025' => '12', '2026' => '10', '2027' => '8', '2028' => '7', '2029' => '6'], 'pic' => 'AKD'],
                ],
            ],
            4 => ['judul' => 'Meningkatnya kualitas penelitian yang bereputasi internasional', 'perspektif' => 'Internal process', 'tujuan' => 'T6',
                'output' => [
                    ['kode' => 'SS-4.1', 'nama' => 'Publikasi dosen tetap (semua kategori)', 'jenis' => 'iku', 'satuan' => 'judul/dosen/thn', 'baseline' => 6.9, 'target' => 2, 'th' => ['2025' => '1', '2026' => '1', '2027' => '1', '2028' => '2', '2029' => '2'], 'pic' => 'LPPM'],
                    ['kode' => 'SS-4.2', 'nama' => 'Publikasi Scopus/WoS', 'jenis' => 'iku', 'satuan' => 'judul/thn', 'baseline' => 6, 'target' => 16, 'th' => ['2025' => '8', '2026' => '10', '2027' => '12', '2028' => '14', '2029' => '16'], 'pic' => 'LPPM'],
                    ['kode' => 'SS-4.3', 'nama' => 'Dosen penerima hibah riset/PkM', 'jenis' => 'iku', 'satuan' => '% dosen', 'baseline' => null, 'target' => 18, 'th' => ['2025' => '10', '2026' => '12', '2027' => '15', '2028' => '15', '2029' => '18'], 'pic' => 'LPPM'],
                    ['kode' => 'SS-4.4', 'nama' => 'Dosen dan mahasiswa dalam penelitian nasional dan internasional', 'jenis' => 'ikt', 'satuan' => '%', 'baseline' => null, 'target' => 85, 'th' => ['2025' => '75', '2026' => '78', '2027' => '80', '2028' => '83', '2029' => '≥85'], 'pic' => 'LPPM'],
                    ['kode' => 'SS-4.5', 'nama' => 'Mata kuliah berbasis hasil riset', 'jenis' => 'ikt', 'satuan' => '% MK', 'baseline' => null, 'target' => 100, 'th' => ['2025' => '100', '2026' => '100', '2027' => '100', '2028' => '100', '2029' => '100'], 'pic' => 'FEBS'],
                ],
                'outcome' => [
                    ['kode' => 'SS-4.6', 'nama' => 'Sitasi karya dosen tetap FEBS', 'jenis' => 'iku', 'satuan' => 'sitasi/tahun', 'baseline' => null, 'target' => null, 'th' => ['2025' => 'baseline', '2026' => '+15%', '2027' => '+15%', '2028' => '+15%', '2029' => '+15%'], 'pic' => 'LPPM'],
                    ['kode' => 'SS-4.7', 'nama' => 'Hasil riset dimanfaatkan (bahan ajar, HKI, rujukan kebijakan)', 'jenis' => 'iku', 'satuan' => 'judul/tahun', 'baseline' => null, 'target' => 15, 'th' => ['2025' => '5', '2026' => '8', '2027' => '10', '2028' => '12', '2029' => '15'], 'pic' => 'LPPM'],
                ],
            ],
            5 => ['judul' => 'Meningkatnya peran mitra strategis dalam PkM dan kerja sama', 'perspektif' => 'Internal process', 'tujuan' => 'T3, T6',
                'output' => [
                    ['kode' => 'SS-5.1', 'nama' => 'MoU/MoA internasional aktif', 'jenis' => 'iku', 'satuan' => 'dokumen', 'baseline' => 1, 'target' => 10, 'th' => ['2025' => '3', '2026' => '5', '2027' => '7', '2028' => '9', '2029' => '≥10'], 'pic' => 'KJM'],
                    ['kode' => 'SS-5.2', 'nama' => 'Mata kuliah berbasis kasus industri/masyarakat', 'jenis' => 'ikt', 'satuan' => '% MK', 'baseline' => null, 'target' => 100, 'th' => ['2025' => '100', '2026' => '100', '2027' => '100', '2028' => '100', '2029' => '100'], 'pic' => 'FEBS'],
                    ['kode' => 'SS-5.3', 'nama' => 'Luaran tridharma berupa publikasi/HKI/policy brief', 'jenis' => 'ikt', 'satuan' => '% target luaran', 'baseline' => null, 'target' => 100, 'th' => ['2025' => '60', '2026' => '70', '2027' => '80', '2028' => '90', '2029' => '100'], 'pic' => 'LPPM'],
                    ['kode' => 'SS-5.4', 'nama' => 'PkM dosen tetap tercatat di lppm/SISTER', 'jenis' => 'iku', 'satuan' => 'kegiatan/thn', 'baseline' => 10, 'target' => 40, 'th' => ['2025' => '20', '2026' => '25', '2027' => '30', '2028' => '35', '2029' => '40'], 'pic' => 'LPPM'],
                ],
                'outcome' => [
                    ['kode' => 'SS-5.5', 'nama' => 'Model pemberdayaan/PkM dengan dampak terukur', 'jenis' => 'iku', 'satuan' => 'program/tahun', 'baseline' => null, 'target' => 6, 'th' => ['2025' => '2', '2026' => '3', '2027' => '4', '2028' => '5', '2029' => '6'], 'pic' => 'LPPM'],
                    ['kode' => 'SS-5.6', 'nama' => 'Kerja sama yang menghasilkan luaran (mobilitas, double degree, riset/PkM bersama)', 'jenis' => 'iku', 'satuan' => '% kerja sama aktif', 'baseline' => null, 'target' => 80, 'th' => ['2025' => '50', '2026' => '60', '2027' => '70', '2028' => '75', '2029' => '80'], 'pic' => 'KJM'],
                ],
            ],
            6 => ['judul' => 'Menguatnya tata kelola dan penjaminan mutu fakultas', 'perspektif' => 'Internal process', 'tujuan' => 'T5',
                'output' => [
                    ['kode' => 'SS-6.1', 'nama' => 'Unit di FEBS menjalankan PPEPP', 'jenis' => 'iku', 'satuan' => '% unit', 'baseline' => null, 'target' => 100, 'th' => ['2025' => '100', '2026' => '100', '2027' => '100', '2028' => '100', '2029' => '100'], 'pic' => 'FEBS'],
                    ['kode' => 'SS-6.2', 'nama' => 'Sistem dokumen mutu digital', 'jenis' => 'ikt', 'satuan' => '% dokumen', 'baseline' => null, 'target' => 100, 'th' => ['2025' => '60', '2026' => '70', '2027' => '80', '2028' => '90', '2029' => '100'], 'pic' => 'FEBS'],
                    ['kode' => 'SS-6.3', 'nama' => 'Temuan AMI ditutup tepat waktu', 'jenis' => 'ikt', 'satuan' => '% temuan', 'baseline' => null, 'target' => 100, 'th' => ['2025' => '80', '2026' => '90', '2027' => '100', '2028' => '100', '2029' => '100'], 'pic' => 'FEBS'],
                    ['kode' => 'SS-6.4', 'nama' => 'Kesesuaian data mahasiswa dan dosen internal–PDDikti', 'jenis' => 'iku', 'satuan' => '%', 'baseline' => null, 'target' => 100, 'th' => ['2025' => '95', '2026' => '100', '2027' => '100', '2028' => '100', '2029' => '100'], 'pic' => 'AKD'],
                    ['kode' => 'SS-6.5', 'nama' => 'Layanan inklusif dan mekanisme pencegahan serta penanganan kekerasan berjalan di FEBS', 'jenis' => 'iku', 'satuan' => 'laporan/thn', 'baseline' => null, 'target' => 1, 'th' => ['2025' => '-', '2026' => '1', '2027' => '1', '2028' => '1', '2029' => '1'], 'pic' => 'FEBS'],
                ],
                'outcome' => [],
            ],
            7 => ['judul' => 'Meningkatnya sarana dan prasarana tridharma yang relevan', 'perspektif' => 'Organization capability', 'tujuan' => 'T2',
                'output' => [
                    ['kode' => 'SS-7.1', 'nama' => 'Kepuasan terhadap fasilitas pembelajaran utama', 'jenis' => 'iku', 'satuan' => 'skor', 'baseline' => null, 'target' => 4.3, 'th' => ['2025' => '3,8', '2026' => '4,0', '2027' => '4,1', '2028' => '4,2', '2029' => '4,3'], 'pic' => 'UMU'],
                    ['kode' => 'SS-7.2', 'nama' => 'Kepuasan terhadap fasilitas pendukung', 'jenis' => 'iku', 'satuan' => 'skor', 'baseline' => null, 'target' => 4.5, 'th' => ['2025' => '4,0', '2026' => '4,0', '2027' => '4,1', '2028' => '4,2', '2029' => '4,5'], 'pic' => 'UMU'],
                    ['kode' => 'SS-7.3', 'nama' => 'Laboratorium AI dan laboratorium halal', 'jenis' => 'ikt', 'satuan' => 'lab', 'baseline' => 0, 'target' => 2, 'th' => ['2025' => '-', '2026' => '1', '2027' => '2', '2028' => '2', '2029' => '2'], 'pic' => 'UMU'],
                ],
                'outcome' => [],
            ],
            8 => ['judul' => 'Meningkatnya kualitas dosen dan tendik', 'perspektif' => 'Organization capability', 'tujuan' => 'T2, T5',
                'output' => [
                    ['kode' => 'SS-8.1', 'nama' => 'Dosen tetap FEBS bergelar S3', 'jenis' => 'iku', 'satuan' => '% dosen', 'baseline' => 71, 'target' => 90, 'th' => ['2025' => '70', '2026' => '75', '2027' => '80', '2028' => '85', '2029' => '90'], 'pic' => 'SDM'],
                    ['kode' => 'SS-8.2', 'nama' => 'Dosen tetap prodi magister berjabatan Lektor Kepala/Guru Besar', 'jenis' => 'iku', 'satuan' => '% per prodi', 'baseline' => null, 'target' => 40, 'th' => ['2025' => '-', '2026' => '≥40', '2027' => '≥40', '2028' => '≥40', '2029' => '≥40'], 'pic' => 'SDM'],
                    ['kode' => 'SS-8.3', 'nama' => 'Dosen tetap FEBS berjabatan Lektor Kepala atau Guru Besar', 'jenis' => 'iku', 'satuan' => 'orang', 'baseline' => 4, 'target' => 11, 'th' => ['2025' => '4', '2026' => '5', '2027' => '7', '2028' => '9', '2029' => '11'], 'pic' => 'SDM'],
                    ['kode' => 'SS-8.4', 'nama' => 'Dosen tersertifikasi pelatihan pembelajaran digital', 'jenis' => 'iku', 'satuan' => '% dosen', 'baseline' => null, 'target' => 100, 'th' => ['2025' => '50', '2026' => '65', '2027' => '80', '2028' => '90', '2029' => '100'], 'pic' => 'SDM'],
                    ['kode' => 'SS-8.5', 'nama' => 'Dosen dan tendik mengikuti pelatihan kompetensi', 'jenis' => 'iku', 'satuan' => '% SDM', 'baseline' => null, 'target' => 75, 'th' => ['2025' => '50', '2026' => '60', '2027' => '65', '2028' => '70', '2029' => '75'], 'pic' => 'SDM'],
                    ['kode' => 'SS-8.6', 'nama' => 'Dosen dengan skor TOEFL ≥ 450', 'jenis' => 'ikt', 'satuan' => '% dosen', 'baseline' => null, 'target' => 35, 'th' => ['2025' => '20', '2026' => '25', '2027' => '30', '2028' => '30', '2029' => '35'], 'pic' => 'SDM'],
                ],
                'outcome' => [
                    ['kode' => 'SS-8.7', 'nama' => 'Rekognisi dosen (keynote, reviewer, editor, pakar nasional/internasional)', 'jenis' => 'iku', 'satuan' => 'orang/tahun', 'baseline' => null, 'target' => 18, 'th' => ['2025' => '10', '2026' => '12', '2027' => '14', '2028' => '16', '2029' => '18'], 'pic' => 'SDM'],
                ],
            ],
            9 => ['judul' => 'Meningkatnya kemampuan finansial fakultas', 'perspektif' => 'Financial', 'tujuan' => 'T5',
                'output' => [
                    ['kode' => 'SS-9.1', 'nama' => 'Realisasi RKAT fakultas sesuai rencana', 'jenis' => 'ikt', 'satuan' => '%', 'baseline' => null, 'target' => 95, 'th' => ['2025' => '85', '2026' => '90', '2027' => '90', '2028' => '95', '2029' => '95'], 'pic' => 'KEU'],
                    ['kode' => 'SS-9.2', 'nama' => 'Pendanaan eksternal (hibah/kerja sama) yang dikelola FEBS', 'jenis' => 'ikt', 'satuan' => 'Rp juta/thn', 'baseline' => null, 'target' => null, 'th' => ['2025' => 'Ditetapkan bersama KEU dalam RKAT', '2026' => '', '2027' => '', '2028' => '', '2029' => ''], 'pic' => 'KEU'],
                ],
                'outcome' => [],
            ],
        ];
    }

    public static function dataFdak(): array
    {
        return [
            1 => ['judul' => 'Meningkatnya jumlah mahasiswa dan mutu lulusan KPI', 'perspektif' => 'Stakeholders', 'tujuan' => 'T1',
                'output' => [
                    ['kode' => 'SS-1.1', 'nama' => 'Mahasiswa aktif KPI (PDDikti, semester ganjil)', 'jenis' => 'iku', 'satuan' => 'orang', 'baseline' => 156, 'target' => 240, 'th' => ['2025' => '165', '2026' => '180', '2027' => '200', '2028' => '220', '2029' => '240'], 'pic' => 'KPI'],
                    ['kode' => 'SS-1.2', 'nama' => 'Lulusan bekerja/berwirausaha/studi lanjut dengan masa tunggu ≤ 6 bulan', 'jenis' => 'iku', 'satuan' => '% responden', 'baseline' => null, 'target' => 85, 'th' => ['2025' => '75', '2026' => '78', '2027' => '80', '2028' => '83', '2029' => '85'], 'pic' => 'KPI'],
                    ['kode' => 'SS-1.3', 'nama' => 'Tingkat respons tracer study lulusan KPI', 'jenis' => 'iku', 'satuan' => '% lulusan', 'baseline' => 19, 'target' => 80, 'th' => ['2025' => '50', '2026' => '60', '2027' => '70', '2028' => '75', '2029' => '80'], 'pic' => 'KJM'],
                    ['kode' => 'SS-1.4', 'nama' => 'Lulusan lulus ≤ 4 tahun', 'jenis' => 'iku', 'satuan' => '% lulusan', 'baseline' => 100, 'target' => 80, 'th' => ['2025' => '≥80', '2026' => '≥80', '2027' => '≥80', '2028' => '≥80', '2029' => '≥80'], 'pic' => 'KPI'],
                    ['kode' => 'SS-1.5', 'nama' => 'Mitra magang aktif (media, humas, lembaga dakwah)', 'jenis' => 'iku', 'satuan' => 'mitra', 'baseline' => 4, 'target' => 6, 'th' => ['2025' => '6', '2026' => '6', '2027' => '6', '2028' => '6', '2029' => '6'], 'pic' => 'KPI'],
                    ['kode' => 'SS-1.6', 'nama' => 'Program pelatihan dan sertifikasi kompetensi mahasiswa (penyiaran, jurnalistik, media digital)', 'jenis' => 'ikt', 'satuan' => 'program/thn', 'baseline' => null, 'target' => 1, 'th' => ['2025' => '1', '2026' => '1', '2027' => '1', '2028' => '1', '2029' => '1'], 'pic' => 'KPI'],
                    ['kode' => 'SS-1.7', 'nama' => 'Mahasiswa penerima beasiswa', 'jenis' => 'iku', 'satuan' => '% mhs', 'baseline' => null, 'target' => 10, 'th' => ['2025' => '10', '2026' => '10', '2027' => '10', '2028' => '10', '2029' => '10'], 'pic' => 'KJM'],
                ],
                'outcome' => [
                    ['kode' => 'SS-1.8', 'nama' => 'Lulusan yang memiliki sertifikat kompetensi media/penyiaran', 'jenis' => 'iku', 'satuan' => '% lulusan', 'baseline' => null, 'target' => 60, 'th' => ['2025' => '20', '2026' => '30', '2027' => '40', '2028' => '50', '2029' => '60'], 'pic' => 'KPI'],
                    ['kode' => 'SS-1.9', 'nama' => 'Kepuasan pengguna lulusan (puas–sangat puas)', 'jenis' => 'iku', 'satuan' => '% responden', 'baseline' => null, 'target' => 90, 'th' => ['2025' => '≥80', '2026' => '≥82', '2027' => '≥85', '2028' => '≥87', '2029' => '≥90'], 'pic' => 'KJM'],
                    ['kode' => 'SS-1.10', 'nama' => 'Kesesuaian bidang kerja lulusan dengan KPI', 'jenis' => 'iku', 'satuan' => '% responden', 'baseline' => null, 'target' => 70, 'th' => ['2025' => '60', '2026' => '62', '2027' => '65', '2028' => '68', '2029' => '70'], 'pic' => 'KPI'],
                    ['kode' => 'SS-1.11', 'nama' => 'Kepuasan alumni terhadap layanan pendidikan', 'jenis' => 'iku', 'satuan' => 'skor (1–4)', 'baseline' => 3.20, 'target' => 3.60, 'th' => ['2025' => '3,20', '2026' => '3,30', '2027' => '3,40', '2028' => '3,50', '2029' => '3,60'], 'pic' => 'KPI'],
                ],
            ],
            2 => ['judul' => 'Menguatnya nilai T.A.Z.K.I.A sebagai landasan berpikir dan bertindak', 'perspektif' => 'Internal process', 'tujuan' => 'T6',
                'output' => [
                    ['kode' => 'SS-2.1', 'nama' => 'RPS yang memuat integrasi nilai Islam', 'jenis' => 'ikt', 'satuan' => '% MK', 'baseline' => null, 'target' => 100, 'th' => ['2025' => '70', '2026' => '80', '2027' => '90', '2028' => '100', '2029' => '100'], 'pic' => 'KPI'],
                    ['kode' => 'SS-2.2', 'nama' => 'Student Dynamic Session diikuti mahasiswa KPI', 'jenis' => 'ikt', 'satuan' => 'sesi/thn', 'baseline' => null, 'target' => 14, 'th' => ['2025' => '14', '2026' => '14', '2027' => '14', '2028' => '14', '2029' => '14'], 'pic' => 'MHS'],
                ],
                'outcome' => [
                    ['kode' => 'SS-2.3', 'nama' => 'Internalisasi nilai T.A.Z.K.I.A pada mahasiswa dan lulusan', 'jenis' => 'ikt', 'satuan' => 'skor survei', 'baseline' => null, 'target' => null, 'th' => ['2025' => 'baseline', '2026' => '+0,1', '2027' => '+0,2', '2028' => '+0,3', '2029' => '+0,4'], 'pic' => 'KPI'],
                ],
            ],
            3 => ['judul' => 'Meningkatnya kualitas pendidikan KPI yang relevan dan menuju akreditasi Unggul', 'perspektif' => 'Internal process', 'tujuan' => 'T1, T5',
                'output' => [
                    ['kode' => 'SS-3.1', 'nama' => 'Status akreditasi Prodi KPI', 'jenis' => 'iku', 'satuan' => 'status', 'baseline' => null, 'target' => null, 'th' => ['2025' => 'Baik', '2026' => 'Baik', '2027' => 'Persiapan LAMSPAK', '2028' => 'Pengajuan LAMSPAK (sebelum 14 Mei 2029)', '2029' => 'Terakreditasi LAMSPAK Unggul'], 'pic' => 'FDAK'],
                    ['kode' => 'SS-3.2', 'nama' => 'Prestasi mahasiswa terhadap jumlah mahasiswa', 'jenis' => 'iku', 'satuan' => '%', 'baseline' => null, 'target' => 25, 'th' => ['2025' => '15', '2026' => '15', '2027' => '20', '2028' => '20', '2029' => '25'], 'pic' => 'KPI'],
                    ['kode' => 'SS-3.3', 'nama' => 'Nilai EDOM', 'jenis' => 'iku', 'satuan' => 'skor (1–5)', 'baseline' => null, 'target' => 4.4, 'th' => ['2025' => '4,0', '2026' => '4,1', '2027' => '4,2', '2028' => '4,3', '2029' => '4,4'], 'pic' => 'AKD'],
                    ['kode' => 'SS-3.4', 'nama' => 'Mata kuliah yang melibatkan dosen praktisi media', 'jenis' => 'iku', 'satuan' => '% MK', 'baseline' => null, 'target' => 15, 'th' => ['2025' => '10', '2026' => '10', '2027' => '12', '2028' => '13', '2029' => '15'], 'pic' => 'KPI'],
                    ['kode' => 'SS-3.5', 'nama' => 'Pertemuan dosen Pembimbing Akademik', 'jenis' => 'iku', 'satuan' => 'kali/smt', 'baseline' => null, 'target' => 2, 'th' => ['2025' => '2', '2026' => '2', '2027' => '2', '2028' => '2', '2029' => '2'], 'pic' => 'KPI'],
                    ['kode' => 'SS-3.6', 'nama' => 'Kurikulum OBE ditinjau dengan mitra media dan pengguna lulusan', 'jenis' => 'iku', 'satuan' => 'kali/thn', 'baseline' => null, 'target' => 1, 'th' => ['2025' => '1', '2026' => '1', '2027' => '1', '2028' => '1', '2029' => '1'], 'pic' => 'KPI'],
                    ['kode' => 'SS-3.9', 'nama' => 'Karya media mahasiswa yang dipublikasikan/ditayangkan', 'jenis' => 'ikt', 'satuan' => 'karya/thn', 'baseline' => null, 'target' => 30, 'th' => ['2025' => '10', '2026' => '15', '2027' => '20', '2028' => '25', '2029' => '30'], 'pic' => 'KPI'],
                ],
                'outcome' => [
                    ['kode' => 'SS-3.7', 'nama' => 'Capaian CPL lulusan terukur', 'jenis' => 'iku', 'satuan' => '% CPL tercapai', 'baseline' => null, 'target' => 85, 'th' => ['2025' => '75', '2026' => '78', '2027' => '80', '2028' => '83', '2029' => '≥85'], 'pic' => 'KPI'],
                    ['kode' => 'SS-3.8', 'nama' => 'Mahasiswa non-aktif terhadap total terdaftar', 'jenis' => 'iku', 'satuan' => '%', 'baseline' => 12.2, 'target' => 6, 'th' => ['2025' => '11', '2026' => '10', '2027' => '8', '2028' => '7', '2029' => '6'], 'pic' => 'AKD'],
                    ['kode' => 'SS-3.10', 'nama' => 'Mahasiswa mengundurkan diri per tahun', 'jenis' => 'iku', 'satuan' => 'orang', 'baseline' => 12, 'target' => 3, 'th' => ['2025' => '≤8', '2026' => '≤6', '2027' => '≤5', '2028' => '≤4', '2029' => '≤3'], 'pic' => 'MHS'],
                ],
            ],
            4 => ['judul' => 'Meningkatnya kualitas penelitian komunikasi dakwah yang bereputasi', 'perspektif' => 'Internal process', 'tujuan' => 'T2',
                'output' => [
                    ['kode' => 'SS-4.1', 'nama' => 'Publikasi dosen tetap (semua kategori)', 'jenis' => 'iku', 'satuan' => 'judul/dosen/thn', 'baseline' => 2.5, 'target' => 2, 'th' => ['2025' => '1', '2026' => '1', '2027' => '1', '2028' => '2', '2029' => '2'], 'pic' => 'LPPM'],
                    ['kode' => 'SS-4.2', 'nama' => 'Publikasi bereputasi (SINTA 1–2/Scopus/WoS)', 'jenis' => 'iku', 'satuan' => 'judul/thn', 'baseline' => 2, 'target' => 4, 'th' => ['2025' => '2', '2026' => '2', '2027' => '3', '2028' => '3', '2029' => '4'], 'pic' => 'LPPM'],
                    ['kode' => 'SS-4.3', 'nama' => 'Publikasi jurnal internasional dosen tetap (rata-rata 3 tahun)', 'jenis' => 'iku', 'satuan' => '% NDPRPS', 'baseline' => null, 'target' => 50, 'th' => ['2025' => '25', '2026' => '35', '2027' => '50', '2028' => '50', '2029' => '50'], 'pic' => 'LPPM'],
                    ['kode' => 'SS-4.4', 'nama' => 'Dosen penerima hibah riset/PkM', 'jenis' => 'iku', 'satuan' => '% dosen', 'baseline' => 25, 'target' => 30, 'th' => ['2025' => '25', '2026' => '25', '2027' => '25', '2028' => '30', '2029' => '30'], 'pic' => 'LPPM'],
                    ['kode' => 'SS-4.5', 'nama' => 'Penelitian yang melibatkan mahasiswa', 'jenis' => 'ikt', 'satuan' => '% judul', 'baseline' => null, 'target' => 50, 'th' => ['2025' => '20', '2026' => '30', '2027' => '40', '2028' => '45', '2029' => '50'], 'pic' => 'KPI'],
                ],
                'outcome' => [
                    ['kode' => 'SS-4.6', 'nama' => 'Sitasi karya dosen tetap KPI', 'jenis' => 'iku', 'satuan' => 'sitasi/tahun', 'baseline' => null, 'target' => null, 'th' => ['2025' => 'baseline', '2026' => '+15%', '2027' => '+15%', '2028' => '+15%', '2029' => '+15%'], 'pic' => 'LPPM'],
                    ['kode' => 'SS-4.7', 'nama' => 'Hasil riset dimanfaatkan (bahan ajar, karya media, HKI)', 'jenis' => 'iku', 'satuan' => 'judul/tahun', 'baseline' => null, 'target' => 3, 'th' => ['2025' => '1', '2026' => '2', '2027' => '2', '2028' => '3', '2029' => '3'], 'pic' => 'LPPM'],
                ],
            ],
            5 => ['judul' => 'Meningkatnya peran mitra strategis dalam PkM', 'perspektif' => 'Internal process', 'tujuan' => 'T3',
                'output' => [
                    ['kode' => 'SS-5.1', 'nama' => 'PkM dosen tetap tercatat', 'jenis' => 'iku', 'satuan' => 'kegiatan/dosen/thn', 'baseline' => 1.5, 'target' => 1, 'th' => ['2025' => '1', '2026' => '1', '2027' => '1', '2028' => '1', '2029' => '1'], 'pic' => 'LPPM'],
                    ['kode' => 'SS-5.2', 'nama' => 'PkM literasi media dan dakwah digital', 'jenis' => 'ikt', 'satuan' => 'program/thn', 'baseline' => null, 'target' => 3, 'th' => ['2025' => '1', '2026' => '2', '2027' => '2', '2028' => '3', '2029' => '3'], 'pic' => 'LPPM'],
                    ['kode' => 'SS-5.3', 'nama' => 'Kerja sama terimplementasi (aktif)', 'jenis' => 'iku', 'satuan' => 'dokumen', 'baseline' => 4, 'target' => 8, 'th' => ['2025' => '5', '2026' => '6', '2027' => '7', '2028' => '8', '2029' => '8'], 'pic' => 'KJM'],
                ],
                'outcome' => [
                    ['kode' => 'SS-5.4', 'nama' => 'Mitra/komunitas PkM dengan peningkatan literasi media terukur', 'jenis' => 'iku', 'satuan' => 'mitra/tahun', 'baseline' => null, 'target' => 5, 'th' => ['2025' => '1', '2026' => '2', '2027' => '3', '2028' => '4', '2029' => '5'], 'pic' => 'LPPM'],
                    ['kode' => 'SS-5.5', 'nama' => 'Kepuasan mitra PkM dan kerja sama', 'jenis' => 'iku', 'satuan' => '% puas', 'baseline' => null, 'target' => 85, 'th' => ['2025' => '75', '2026' => '78', '2027' => '80', '2028' => '83', '2029' => '85'], 'pic' => 'KJM'],
                    ['kode' => 'SS-5.6', 'nama' => 'Kerja sama yang menghasilkan luaran (magang, produksi bersama, riset/PkM bersama)', 'jenis' => 'iku', 'satuan' => '% kerja sama aktif', 'baseline' => null, 'target' => 80, 'th' => ['2025' => '50', '2026' => '60', '2027' => '70', '2028' => '75', '2029' => '80'], 'pic' => 'KJM'],
                ],
            ],
            6 => ['judul' => 'Menguatnya tata kelola dan operational excellence fakultas', 'perspektif' => 'Internal process', 'tujuan' => 'T5',
                'output' => [
                    ['kode' => 'SS-6.1', 'nama' => 'Temuan AMI fakultas/prodi ditutup tepat waktu', 'jenis' => 'ikt', 'satuan' => '% temuan', 'baseline' => null, 'target' => 100, 'th' => ['2025' => '80', '2026' => '90', '2027' => '100', '2028' => '100', '2029' => '100'], 'pic' => 'FDAK'],
                    ['kode' => 'SS-6.2', 'nama' => 'Kesesuaian data mahasiswa dan dosen internal–PDDikti', 'jenis' => 'iku', 'satuan' => '%', 'baseline' => null, 'target' => 100, 'th' => ['2025' => '95', '2026' => '100', '2027' => '100', '2028' => '100', '2029' => '100'], 'pic' => 'AKD'],
                    ['kode' => 'SS-6.3', 'nama' => 'Renop dan RKAT fakultas tersusun dan dimonev', 'jenis' => 'ikt', 'satuan' => 'dok/thn', 'baseline' => null, 'target' => 1, 'th' => ['2025' => '1', '2026' => '1', '2027' => '1', '2028' => '1', '2029' => '1'], 'pic' => 'FDAK'],
                    ['kode' => 'SS-6.4', 'nama' => 'Layanan inklusif dan mekanisme pencegahan serta penanganan kekerasan berjalan di FDAK', 'jenis' => 'iku', 'satuan' => 'laporan/thn', 'baseline' => null, 'target' => 1, 'th' => ['2025' => '-', '2026' => '1', '2027' => '1', '2028' => '1', '2029' => '1'], 'pic' => 'FDAK'],
                ],
                'outcome' => [],
            ],
            7 => ['judul' => 'Meningkatnya sarana dan prasarana tridharma yang relevan', 'perspektif' => 'Organization capability', 'tujuan' => 'T1',
                'output' => [
                    ['kode' => 'SS-7.1', 'nama' => 'Kepuasan terhadap fasilitas pembelajaran utama', 'jenis' => 'iku', 'satuan' => 'skor', 'baseline' => null, 'target' => 4.3, 'th' => ['2025' => '3,8', '2026' => '4,0', '2027' => '4,1', '2028' => '4,2', '2029' => '4,3'], 'pic' => 'UMU'],
                    ['kode' => 'SS-7.2', 'nama' => 'Kepuasan terhadap fasilitas pendukung', 'jenis' => 'iku', 'satuan' => 'skor', 'baseline' => null, 'target' => 4.5, 'th' => ['2025' => '4,0', '2026' => '4,0', '2027' => '4,1', '2028' => '4,2', '2029' => '4,5'], 'pic' => 'UMU'],
                    ['kode' => 'SS-7.3', 'nama' => 'Studio PPTD (TV, radio, multimedia) memenuhi standar produksi', 'jenis' => 'ikt', 'satuan' => 'studio', 'baseline' => null, 'target' => 3, 'th' => ['2025' => '-', '2026' => '1', '2027' => '2', '2028' => '2', '2029' => '3'], 'pic' => 'UMU'],
                ],
                'outcome' => [],
            ],
            8 => ['judul' => 'Meningkatnya kecukupan, kualitas, dan ketahanan dosen dan tendik', 'perspektif' => 'Organization capability', 'tujuan' => 'T4',
                'output' => [
                    ['kode' => 'SS-8.1', 'nama' => 'Dosen tetap KPI (dosen pembagi rasio)', 'jenis' => 'iku', 'satuan' => 'orang', 'baseline' => 4, 'target' => 8, 'th' => ['2025' => '5', '2026' => '6', '2027' => '7', '2028' => '8', '2029' => '8'], 'pic' => 'SDM'],
                    ['kode' => 'SS-8.2', 'nama' => 'Dosen tetap KPI bergelar S3', 'jenis' => 'iku', 'satuan' => 'orang', 'baseline' => 1, 'target' => 3, 'th' => ['2025' => '1', '2026' => '2', '2027' => '2', '2028' => '3', '2029' => '3'], 'pic' => 'SDM'],
                    ['kode' => 'SS-8.3', 'nama' => 'Dosen tetap KPI berjabatan Lektor Kepala atau lebih', 'jenis' => 'iku', 'satuan' => 'orang', 'baseline' => 0, 'target' => 2, 'th' => ['2025' => '0', '2026' => '0', '2027' => '1', '2028' => '1', '2029' => '2'], 'pic' => 'SDM'],
                    ['kode' => 'SS-8.4', 'nama' => 'Sks KPI yang diampu dosen tetap KPI', 'jenis' => 'iku', 'satuan' => '% sks', 'baseline' => 60, 'target' => 80, 'th' => ['2025' => '65', '2026' => '70', '2027' => '75', '2028' => '80', '2029' => '80'], 'pic' => 'KPI'],
                    ['kode' => 'SS-8.5', 'nama' => 'Dosen dan tendik mengikuti pelatihan kompetensi', 'jenis' => 'iku', 'satuan' => '% SDM', 'baseline' => null, 'target' => 75, 'th' => ['2025' => '50', '2026' => '60', '2027' => '65', '2028' => '70', '2029' => '75'], 'pic' => 'SDM'],
                    ['kode' => 'SS-8.6', 'nama' => 'Dosen dengan skor TOEFL ≥ 450', 'jenis' => 'ikt', 'satuan' => '% dosen', 'baseline' => null, 'target' => 35, 'th' => ['2025' => '20', '2026' => '25', '2027' => '30', '2028' => '30', '2029' => '35'], 'pic' => 'SDM'],
                ],
                'outcome' => [
                    ['kode' => 'SS-8.7', 'nama' => 'Rekognisi dosen (narasumber, reviewer, editor, pakar)', 'jenis' => 'iku', 'satuan' => 'orang/tahun', 'baseline' => null, 'target' => 4, 'th' => ['2025' => '1', '2026' => '2', '2027' => '2', '2028' => '3', '2029' => '4'], 'pic' => 'SDM'],
                ],
            ],
            9 => ['judul' => 'Meningkatnya kemampuan finansial fakultas', 'perspektif' => 'Financial', 'tujuan' => 'T5',
                'output' => [
                    ['kode' => 'SS-9.1', 'nama' => 'Realisasi RKAT fakultas sesuai rencana', 'jenis' => 'ikt', 'satuan' => '%', 'baseline' => null, 'target' => 95, 'th' => ['2025' => '85', '2026' => '90', '2027' => '90', '2028' => '95', '2029' => '95'], 'pic' => 'KEU'],
                    ['kode' => 'SS-9.2', 'nama' => 'Pendanaan eksternal (hibah/kerja sama) yang dikelola KPI', 'jenis' => 'ikt', 'satuan' => 'Rp juta/thn', 'baseline' => 20, 'target' => null, 'th' => ['2025' => 'Ditetapkan bersama KEU dalam RKAT', '2026' => '', '2027' => '', '2028' => '', '2029' => ''], 'pic' => 'KEU'],
                ],
                'outcome' => [],
            ],
        ];
    }

    public static function dataFtar(): array
    {
        return [
            1 => ['judul' => 'Meningkatnya jumlah mahasiswa dan mutu lulusan TIP', 'perspektif' => 'Stakeholders', 'tujuan' => 'T1',
                'output' => [
                    ['kode' => 'SS-1.1', 'nama' => 'Mahasiswa aktif TIP (PDDikti, semester ganjil)', 'jenis' => 'iku', 'satuan' => 'orang', 'baseline' => 51, 'target' => 125, 'th' => ['2025' => '55', '2026' => '65', '2027' => '80', '2028' => '100', '2029' => '125'], 'pic' => 'TIP'],
                    ['kode' => 'SS-1.2', 'nama' => 'Lulusan bekerja/berwirausaha/studi lanjut/PPG dengan masa tunggu ≤ 6 bulan', 'jenis' => 'iku', 'satuan' => '% responden', 'baseline' => 80, 'target' => 85, 'th' => ['2025' => '80', '2026' => '80', '2027' => '82', '2028' => '84', '2029' => '85'], 'pic' => 'TIP'],
                    ['kode' => 'SS-1.3', 'nama' => 'Tingkat respons tracer study lulusan TIP', 'jenis' => 'iku', 'satuan' => '% lulusan', 'baseline' => 75, 'target' => 80, 'th' => ['2025' => '75', '2026' => '78', '2027' => '80', '2028' => '80', '2029' => '80'], 'pic' => 'KJM'],
                    ['kode' => 'SS-1.4', 'nama' => 'Lulusan reguler lulus ≤ 4 tahun', 'jenis' => 'iku', 'satuan' => '% lulusan', 'baseline' => 50, 'target' => 80, 'th' => ['2025' => '60', '2026' => '65', '2027' => '70', '2028' => '75', '2029' => '80'], 'pic' => 'TIP'],
                    ['kode' => 'SS-1.5', 'nama' => 'Sekolah/madrasah/pesantren mitra magang kependidikan aktif', 'jenis' => 'iku', 'satuan' => 'mitra', 'baseline' => null, 'target' => 6, 'th' => ['2025' => '6', '2026' => '6', '2027' => '6', '2028' => '6', '2029' => '6'], 'pic' => 'TIP'],
                    ['kode' => 'SS-1.6', 'nama' => 'Program pelatihan dan sertifikasi kompetensi mahasiswa', 'jenis' => 'ikt', 'satuan' => 'program/thn', 'baseline' => null, 'target' => 1, 'th' => ['2025' => '1', '2026' => '1', '2027' => '1', '2028' => '1', '2029' => '1'], 'pic' => 'TIP'],
                    ['kode' => 'SS-1.7', 'nama' => 'Mahasiswa penerima beasiswa', 'jenis' => 'iku', 'satuan' => '% mhs', 'baseline' => null, 'target' => 10, 'th' => ['2025' => '10', '2026' => '10', '2027' => '10', '2028' => '10', '2029' => '10'], 'pic' => 'KJM'],
                ],
                'outcome' => [
                    ['kode' => 'SS-1.8', 'nama' => 'Lulusan yang mengikuti/lulus PPG atau bekerja sebagai pendidik', 'jenis' => 'iku', 'satuan' => '% responden', 'baseline' => null, 'target' => 60, 'th' => ['2025' => '40', '2026' => '45', '2027' => '50', '2028' => '55', '2029' => '60'], 'pic' => 'TIP'],
                    ['kode' => 'SS-1.9', 'nama' => 'Kepuasan pengguna lulusan (puas–sangat puas)', 'jenis' => 'iku', 'satuan' => '% responden', 'baseline' => null, 'target' => 90, 'th' => ['2025' => '≥80', '2026' => '≥82', '2027' => '≥85', '2028' => '≥87', '2029' => '≥90'], 'pic' => 'KJM'],
                    ['kode' => 'SS-1.10', 'nama' => 'Kesesuaian bidang kerja lulusan dengan TIP (sedang–tinggi)', 'jenis' => 'iku', 'satuan' => '% responden', 'baseline' => 100, 'target' => 80, 'th' => ['2025' => '≥80', '2026' => '≥80', '2027' => '≥80', '2028' => '≥80', '2029' => '≥80'], 'pic' => 'TIP'],
                    ['kode' => 'SS-1.11', 'nama' => 'Kepuasan alumni terhadap layanan pendidikan', 'jenis' => 'iku', 'satuan' => 'skor (1–4)', 'baseline' => 3.58, 'target' => 3.80, 'th' => ['2025' => '3,60', '2026' => '3,65', '2027' => '3,70', '2028' => '3,75', '2029' => '3,80'], 'pic' => 'TIP'],
                ],
            ],
            2 => ['judul' => 'Menguatnya nilai T.A.Z.K.I.A sebagai landasan berpikir dan bertindak', 'perspektif' => 'Internal process', 'tujuan' => 'T6',
                'output' => [
                    ['kode' => 'SS-2.1', 'nama' => 'RPS yang memuat integrasi nilai Islam', 'jenis' => 'ikt', 'satuan' => '% MK', 'baseline' => null, 'target' => 100, 'th' => ['2025' => '70', '2026' => '80', '2027' => '90', '2028' => '100', '2029' => '100'], 'pic' => 'TIP'],
                    ['kode' => 'SS-2.2', 'nama' => 'Student Dynamic Session diikuti mahasiswa TIP', 'jenis' => 'ikt', 'satuan' => 'sesi/thn', 'baseline' => null, 'target' => 14, 'th' => ['2025' => '14', '2026' => '14', '2027' => '14', '2028' => '14', '2029' => '14'], 'pic' => 'MHS'],
                ],
                'outcome' => [
                    ['kode' => 'SS-2.3', 'nama' => 'Internalisasi nilai T.A.Z.K.I.A pada mahasiswa dan lulusan', 'jenis' => 'ikt', 'satuan' => 'skor survei', 'baseline' => null, 'target' => null, 'th' => ['2025' => 'baseline', '2026' => '+0,1', '2027' => '+0,2', '2028' => '+0,3', '2029' => '+0,4'], 'pic' => 'TIP'],
                ],
            ],
            3 => ['judul' => 'Meningkatnya kualitas pendidikan calon guru IPS yang relevan dan menuju akreditasi Unggul', 'perspektif' => 'Internal process', 'tujuan' => 'T1, T5',
                'output' => [
                    ['kode' => 'SS-3.1', 'nama' => 'Status akreditasi Prodi TIP', 'jenis' => 'iku', 'satuan' => 'status', 'baseline' => null, 'target' => null, 'th' => ['2025' => 'Baik', '2026' => 'Reakreditasi LAMDIK diajukan sebelum 2 Nov 2026', '2027' => 'Terakreditasi (NA ≥ 200)', '2028' => 'Persiapan Unggul', '2029' => 'Pengajuan Unggul'], 'pic' => 'TIP'],
                    ['kode' => 'SS-3.2', 'nama' => 'Prestasi mahasiswa terhadap jumlah mahasiswa', 'jenis' => 'iku', 'satuan' => '%', 'baseline' => null, 'target' => 25, 'th' => ['2025' => '15', '2026' => '15', '2027' => '20', '2028' => '20', '2029' => '25'], 'pic' => 'TIP'],
                    ['kode' => 'SS-3.3', 'nama' => 'Nilai EDOM', 'jenis' => 'iku', 'satuan' => 'skor (1–5)', 'baseline' => null, 'target' => 4.4, 'th' => ['2025' => '4,0', '2026' => '4,1', '2027' => '4,2', '2028' => '4,3', '2029' => '4,4'], 'pic' => 'AKD'],
                    ['kode' => 'SS-3.4', 'nama' => 'Mata kuliah yang melibatkan dosen praktisi/guru penggerak', 'jenis' => 'iku', 'satuan' => '% MK', 'baseline' => null, 'target' => 15, 'th' => ['2025' => '10', '2026' => '10', '2027' => '12', '2028' => '13', '2029' => '15'], 'pic' => 'TIP'],
                    ['kode' => 'SS-3.5', 'nama' => 'Pertemuan dosen Pembimbing Akademik', 'jenis' => 'iku', 'satuan' => 'kali/smt', 'baseline' => null, 'target' => 2, 'th' => ['2025' => '2', '2026' => '2', '2027' => '2', '2028' => '2', '2029' => '2'], 'pic' => 'TIP'],
                    ['kode' => 'SS-3.6', 'nama' => 'Kurikulum OBE ditinjau dengan sekolah mitra dan pengguna lulusan', 'jenis' => 'iku', 'satuan' => 'kali/thn', 'baseline' => null, 'target' => 1, 'th' => ['2025' => '1', '2026' => '1', '2027' => '1', '2028' => '1', '2029' => '1'], 'pic' => 'TIP'],
                    ['kode' => 'SS-3.9', 'nama' => 'Mahasiswa menyelesaikan microteaching dan magang kependidikan sesuai standar', 'jenis' => 'iku', 'satuan' => '% peserta', 'baseline' => null, 'target' => 100, 'th' => ['2025' => '90', '2026' => '95', '2027' => '100', '2028' => '100', '2029' => '100'], 'pic' => 'TIP'],
                ],
                'outcome' => [
                    ['kode' => 'SS-3.7', 'nama' => 'Capaian CPL lulusan terukur', 'jenis' => 'iku', 'satuan' => '% CPL tercapai', 'baseline' => null, 'target' => 85, 'th' => ['2025' => '75', '2026' => '78', '2027' => '80', '2028' => '83', '2029' => '≥85'], 'pic' => 'TIP'],
                    ['kode' => 'SS-3.8', 'nama' => 'Mahasiswa non-aktif terhadap total terdaftar', 'jenis' => 'iku', 'satuan' => '%', 'baseline' => 13.6, 'target' => 6, 'th' => ['2025' => '12', '2026' => '10', '2027' => '8', '2028' => '7', '2029' => '6'], 'pic' => 'AKD'],
                    ['kode' => 'SS-3.10', 'nama' => 'Mahasiswa mengundurkan diri per tahun', 'jenis' => 'iku', 'satuan' => 'orang', 'baseline' => 13, 'target' => 2, 'th' => ['2025' => '≤5', '2026' => '≤4', '2027' => '≤3', '2028' => '≤3', '2029' => '≤2'], 'pic' => 'MHS'],
                ],
            ],
            4 => ['judul' => 'Meningkatnya kualitas penelitian pendidikan IPS dan pendidikan ekonomi Islam yang bereputasi', 'perspektif' => 'Internal process', 'tujuan' => 'T2',
                'output' => [
                    ['kode' => 'SS-4.1', 'nama' => 'Publikasi dosen tetap (semua kategori)', 'jenis' => 'iku', 'satuan' => 'judul/dosen/thn', 'baseline' => 4.4, 'target' => 2, 'th' => ['2025' => '1', '2026' => '1', '2027' => '1', '2028' => '2', '2029' => '2'], 'pic' => 'LPPM'],
                    ['kode' => 'SS-4.2', 'nama' => 'Publikasi bereputasi (SINTA 1–2/Scopus/WoS)', 'jenis' => 'iku', 'satuan' => 'judul/thn', 'baseline' => 3, 'target' => 6, 'th' => ['2025' => '3', '2026' => '4', '2027' => '4', '2028' => '5', '2029' => '6'], 'pic' => 'LPPM'],
                    ['kode' => 'SS-4.3', 'nama' => 'Dosen penerima hibah riset/PkM', 'jenis' => 'iku', 'satuan' => '% dosen', 'baseline' => 20, 'target' => 25, 'th' => ['2025' => '20', '2026' => '20', '2027' => '20', '2028' => '25', '2029' => '25'], 'pic' => 'LPPM'],
                    ['kode' => 'SS-4.4', 'nama' => 'Penelitian yang melibatkan mahasiswa', 'jenis' => 'ikt', 'satuan' => '% judul', 'baseline' => null, 'target' => 75, 'th' => ['2025' => '30', '2026' => '40', '2027' => '50', '2028' => '60', '2029' => '75'], 'pic' => 'TIP'],
                ],
                'outcome' => [
                    ['kode' => 'SS-4.5', 'nama' => 'Sitasi karya dosen tetap TIP', 'jenis' => 'iku', 'satuan' => 'sitasi/tahun', 'baseline' => null, 'target' => null, 'th' => ['2025' => 'baseline', '2026' => '+15%', '2027' => '+15%', '2028' => '+15%', '2029' => '+15%'], 'pic' => 'LPPM'],
                    ['kode' => 'SS-4.6', 'nama' => 'Hasil riset dimanfaatkan (bahan ajar, media/model pembelajaran, HKI)', 'jenis' => 'iku', 'satuan' => 'judul/tahun', 'baseline' => null, 'target' => 3, 'th' => ['2025' => '1', '2026' => '2', '2027' => '2', '2028' => '3', '2029' => '3'], 'pic' => 'LPPM'],
                ],
            ],
            5 => ['judul' => 'Meningkatnya peran mitra strategis dalam PkM', 'perspektif' => 'Internal process', 'tujuan' => 'T3',
                'output' => [
                    ['kode' => 'SS-5.1', 'nama' => 'PkM dosen tetap tercatat', 'jenis' => 'iku', 'satuan' => 'kegiatan/dosen/thn', 'baseline' => 2.6, 'target' => 2, 'th' => ['2025' => '2', '2026' => '2', '2027' => '2', '2028' => '2', '2029' => '2'], 'pic' => 'LPPM'],
                    ['kode' => 'SS-5.2', 'nama' => 'PkM pengembangan guru dan literasi ekonomi syariah di sekolah/pesantren', 'jenis' => 'ikt', 'satuan' => 'program/thn', 'baseline' => null, 'target' => 3, 'th' => ['2025' => '1', '2026' => '2', '2027' => '2', '2028' => '3', '2029' => '3'], 'pic' => 'LPPM'],
                    ['kode' => 'SS-5.3', 'nama' => 'Kerja sama terimplementasi (aktif)', 'jenis' => 'iku', 'satuan' => 'dokumen', 'baseline' => null, 'target' => 6, 'th' => ['2025' => '2', '2026' => '3', '2027' => '4', '2028' => '5', '2029' => '6'], 'pic' => 'KJM'],
                    ['kode' => 'SS-5.7', 'nama' => 'PkM yang melibatkan mahasiswa', 'jenis' => 'ikt', 'satuan' => '% judul', 'baseline' => null, 'target' => 75, 'th' => ['2025' => '30', '2026' => '40', '2027' => '50', '2028' => '60', '2029' => '75'], 'pic' => 'TIP'],
                ],
                'outcome' => [
                    ['kode' => 'SS-5.4', 'nama' => 'Sekolah/guru mitra PkM dengan peningkatan kompetensi terukur', 'jenis' => 'iku', 'satuan' => 'mitra/tahun', 'baseline' => null, 'target' => 10, 'th' => ['2025' => '2', '2026' => '3', '2027' => '5', '2028' => '7', '2029' => '10'], 'pic' => 'LPPM'],
                    ['kode' => 'SS-5.5', 'nama' => 'Kepuasan mitra PkM dan kerja sama', 'jenis' => 'iku', 'satuan' => '% puas', 'baseline' => null, 'target' => 85, 'th' => ['2025' => '75', '2026' => '78', '2027' => '80', '2028' => '83', '2029' => '85'], 'pic' => 'KJM'],
                    ['kode' => 'SS-5.6', 'nama' => 'Kerja sama yang menghasilkan luaran (magang, mobilitas, riset/PkM bersama)', 'jenis' => 'iku', 'satuan' => '% kerja sama aktif', 'baseline' => null, 'target' => 80, 'th' => ['2025' => '50', '2026' => '60', '2027' => '70', '2028' => '75', '2029' => '80'], 'pic' => 'KJM'],
                ],
            ],
            6 => ['judul' => 'Menguatnya tata kelola dan operational excellence fakultas', 'perspektif' => 'Internal process', 'tujuan' => 'T5',
                'output' => [
                    ['kode' => 'SS-6.1', 'nama' => 'Temuan AMI fakultas/prodi ditutup tepat waktu', 'jenis' => 'ikt', 'satuan' => '% temuan', 'baseline' => null, 'target' => 100, 'th' => ['2025' => '80', '2026' => '90', '2027' => '100', '2028' => '100', '2029' => '100'], 'pic' => 'FTAR'],
                    ['kode' => 'SS-6.2', 'nama' => 'Kesesuaian data mahasiswa dan dosen internal–PDDikti', 'jenis' => 'iku', 'satuan' => '%', 'baseline' => null, 'target' => 100, 'th' => ['2025' => '95', '2026' => '100', '2027' => '100', '2028' => '100', '2029' => '100'], 'pic' => 'AKD'],
                    ['kode' => 'SS-6.3', 'nama' => 'Renop dan RKAT fakultas tersusun dan dimonev', 'jenis' => 'ikt', 'satuan' => 'dok/thn', 'baseline' => null, 'target' => 1, 'th' => ['2025' => '1', '2026' => '1', '2027' => '1', '2028' => '1', '2029' => '1'], 'pic' => 'FTAR'],
                    ['kode' => 'SS-6.4', 'nama' => 'Layanan inklusif dan mekanisme pencegahan serta penanganan kekerasan berjalan di FTAR', 'jenis' => 'iku', 'satuan' => 'laporan/thn', 'baseline' => null, 'target' => 1, 'th' => ['2025' => '-', '2026' => '1', '2027' => '1', '2028' => '1', '2029' => '1'], 'pic' => 'FTAR'],
                ],
                'outcome' => [],
            ],
            7 => ['judul' => 'Meningkatnya sarana dan prasarana tridharma yang relevan', 'perspektif' => 'Organization capability', 'tujuan' => 'T1',
                'output' => [
                    ['kode' => 'SS-7.1', 'nama' => 'Kepuasan terhadap fasilitas pembelajaran utama', 'jenis' => 'iku', 'satuan' => 'skor', 'baseline' => null, 'target' => 4.3, 'th' => ['2025' => '3,8', '2026' => '4,0', '2027' => '4,1', '2028' => '4,2', '2029' => '4,3'], 'pic' => 'UMU'],
                    ['kode' => 'SS-7.2', 'nama' => 'Kepuasan terhadap fasilitas pendukung', 'jenis' => 'iku', 'satuan' => 'skor', 'baseline' => null, 'target' => 4.5, 'th' => ['2025' => '4,0', '2026' => '4,0', '2027' => '4,1', '2028' => '4,2', '2029' => '4,5'], 'pic' => 'UMU'],
                    ['kode' => 'SS-7.3', 'nama' => 'Laboratorium microteaching dan media pembelajaran IPS', 'jenis' => 'ikt', 'satuan' => 'lab', 'baseline' => null, 'target' => 1, 'th' => ['2025' => '-', '2026' => '1', '2027' => '1', '2028' => '1', '2029' => '1'], 'pic' => 'UMU'],
                ],
                'outcome' => [],
            ],
            8 => ['judul' => 'Meningkatnya kualitas dan ketahanan dosen dan tendik', 'perspektif' => 'Organization capability', 'tujuan' => 'T4',
                'output' => [
                    ['kode' => 'SS-8.1', 'nama' => 'Dosen tetap TIP bergelar S3', 'jenis' => 'iku', 'satuan' => 'orang', 'baseline' => 2, 'target' => 4, 'th' => ['2025' => '2', '2026' => '2', '2027' => '3', '2028' => '3', '2029' => '4 (≥ 50%)'], 'pic' => 'SDM'],
                    ['kode' => 'SS-8.2', 'nama' => 'Dosen tetap TIP berjabatan Lektor Kepala atau lebih', 'jenis' => 'iku', 'satuan' => 'orang', 'baseline' => 0, 'target' => 2, 'th' => ['2025' => '0', '2026' => '0', '2027' => '1', '2028' => '1', '2029' => '2'], 'pic' => 'SDM'],
                    ['kode' => 'SS-8.3', 'nama' => 'Dosen dan tendik mengikuti pelatihan kompetensi', 'jenis' => 'iku', 'satuan' => '% SDM', 'baseline' => null, 'target' => 75, 'th' => ['2025' => '50', '2026' => '60', '2027' => '65', '2028' => '70', '2029' => '75'], 'pic' => 'SDM'],
                    ['kode' => 'SS-8.4', 'nama' => 'Dosen dengan skor TOEFL ≥ 450', 'jenis' => 'ikt', 'satuan' => '% dosen', 'baseline' => null, 'target' => 35, 'th' => ['2025' => '20', '2026' => '25', '2027' => '30', '2028' => '30', '2029' => '35'], 'pic' => 'SDM'],
                    ['kode' => 'SS-8.5', 'nama' => 'Dosen tetap TIP', 'jenis' => 'iku', 'satuan' => 'orang', 'baseline' => 5, 'target' => 7, 'th' => ['2025' => '5', '2026' => '6', '2027' => '6', '2028' => '7', '2029' => '7'], 'pic' => 'SDM'],
                ],
                'outcome' => [
                    ['kode' => 'SS-8.6', 'nama' => 'Rekognisi dosen (narasumber, reviewer, editor, pakar nasional/internasional)', 'jenis' => 'iku', 'satuan' => 'orang/tahun', 'baseline' => null, 'target' => 5, 'th' => ['2025' => '2', '2026' => '3', '2027' => '4', '2028' => '5', '2029' => '5'], 'pic' => 'SDM'],
                ],
            ],
            9 => ['judul' => 'Meningkatnya kemampuan finansial fakultas', 'perspektif' => 'Financial', 'tujuan' => 'T5',
                'output' => [
                    ['kode' => 'SS-9.1', 'nama' => 'Realisasi RKAT fakultas sesuai rencana', 'jenis' => 'ikt', 'satuan' => '%', 'baseline' => null, 'target' => 95, 'th' => ['2025' => '85', '2026' => '90', '2027' => '90', '2028' => '95', '2029' => '95'], 'pic' => 'KEU'],
                    ['kode' => 'SS-9.2', 'nama' => 'Pendanaan eksternal (hibah/kerja sama) yang dikelola TIP', 'jenis' => 'ikt', 'satuan' => 'Rp juta/thn', 'baseline' => 20, 'target' => null, 'th' => ['2025' => 'Ditetapkan bersama KEU dalam RKAT', '2026' => '', '2027' => '', '2028' => '', '2029' => ''], 'pic' => 'KEU'],
                    ['kode' => 'SS-9.3', 'nama' => 'Biaya operasional pendidikan TIP per mahasiswa', 'jenis' => 'iku', 'satuan' => 'Rp juta/mhs/thn', 'baseline' => null, 'target' => 18, 'th' => ['2025' => '-', '2026' => '≥18', '2027' => '≥18', '2028' => '≥18', '2029' => '≥18'], 'pic' => 'KEU'],
                ],
                'outcome' => [],
            ],
        ];
    }
}
