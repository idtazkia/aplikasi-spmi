<?php

namespace Database\Seeders;

use App\Models\InstrumentIndicator;
use App\Models\LkpsMetric;
use Illuminate\Database\Seeder;

/**
 * Mendefinisikan metrik LKPS (selaras terminologi PDDikti) dan memasang
 * formula + ambang konversi pada indikator bermetode auto_lkps, sehingga
 * skornya bisa dihitung otomatis dari angka LKPS.
 */
class LkpsMetrikSeeder extends Seeder
{
    /** Definisi metrik standar (kode, nama, satuan, kategori, referensi PDDikti) */
    protected array $metrik = [
        ['JML_PENDAFTAR',    'Jumlah Pendaftar (Calon Mahasiswa)', 'orang', 'mahasiswa', 'RekapMahasiswa: pendaftar'],
        ['JML_DITERIMA',     'Jumlah Mahasiswa Diterima',          'orang', 'mahasiswa', 'RekapMahasiswa: diterima'],
        ['JML_DAYA_TAMPUNG', 'Daya Tampung Program Studi',         'orang', 'mahasiswa', 'Kapasitas prodi'],
        ['JML_MHS_AKTIF',    'Jumlah Mahasiswa Aktif',             'orang', 'mahasiswa', 'GetListMahasiswa (aktif)'],
        ['JML_DOSEN_TETAP',  'Jumlah Dosen Tetap',                 'orang', 'dosen',     'GetListDosen (tetap)'],
        ['JML_DOSEN_S3',     'Jumlah Dosen Bergelar Doktor (S3)',  'orang', 'dosen',     'GetListDosen: jenjang S3'],
        ['JML_PENELITIAN',   'Jumlah Penelitian per Tahun',        'judul', 'penelitian','Penelitian Dosen'],
        ['JML_PUBLIKASI',    'Jumlah Publikasi Terindeks',         'judul', 'penelitian','Publikasi Dosen'],
        ['JML_PKM',          'Jumlah Pengabdian Masyarakat',       'kegiatan','pkm',     'PkM Dosen'],
        ['DANA_OPERASIONAL', 'Dana Operasional Pendidikan',        'rupiah','keuangan',  'Keuangan prodi/tahun'],
        ['JML_KERJASAMA',    'Jumlah Kerjasama Aktif',             'dokumen','kerjasama', 'Kerjasama PT'],
    ];

    /**
     * Formula + ambang per indikator auto_lkps (kode indikator → konfigurasi).
     * arah 'naik' = makin besar makin baik; 'turun' = makin kecil makin baik.
     */
    protected array $rumus = [
        // ---- LAMEMBA ----
        'I3.1' => ['JML_PENDAFTAR / JML_DITERIMA', 'naik', [[5,4],[3,3],[2,2]]],
        'I3.2' => ['JML_MHS_AKTIF',                'naik', [[500,4],[300,3],[150,2]]],
        'I4.1' => ['JML_MHS_AKTIF / JML_DOSEN_TETAP','turun',[[25,4],[35,3],[45,2]]],
        'I5.1' => ['DANA_OPERASIONAL / JML_MHS_AKTIF','naik',[[20000000,4],[15000000,3],[10000000,2]]],
        'I7.1' => ['JML_PENELITIAN',               'naik', [[30,4],[20,3],[10,2]]],
        'I7.3' => ['JML_PKM',                      'naik', [[20,4],[12,3],[6,2]]],
        'I4.2'   => ['JML_DOSEN_S3 / JML_DOSEN_TETAP * 100','naik',[[50,4],[30,3],[15,2]]], // % dosen S3
        // ---- LAMDIK ----
        'LD-3.1' => ['JML_PENDAFTAR / JML_DAYA_TAMPUNG','naik',[[5,4],[3,3],[2,2]]],
        'LD-4.1' => ['JML_MHS_AKTIF / JML_DOSEN_TETAP','turun',[[25,4],[35,3],[45,2]]],
        'LD-4.2' => ['JML_DOSEN_S3 / JML_DOSEN_TETAP * 100','naik',[[50,4],[30,3],[15,2]]],
        'LD-8.1' => ['JML_PKM',                    'naik', [[20,4],[12,3],[6,2]]],
        // ---- LAMSOSHUM ----
        'LS-3.1' => ['JML_PENDAFTAR / JML_DITERIMA','naik', [[5,4],[3,3],[2,2]]],
        'LS-4.1' => ['JML_MHS_AKTIF / JML_DOSEN_TETAP','turun',[[25,4],[35,3],[45,2]]],
        'LS-4.2' => ['JML_DOSEN_S3 / JML_DOSEN_TETAP * 100','naik',[[50,4],[30,3],[15,2]]],
        'LS-8.1' => ['JML_PKM',                    'naik', [[20,4],[12,3],[6,2]]],
    ];

    public function run(): void
    {
        // 1) Metrik
        foreach ($this->metrik as $u => [$kode, $nama, $satuan, $kategori, $ref]) {
            LkpsMetric::updateOrCreate(
                ['kode' => $kode],
                ['nama' => $nama, 'satuan' => $satuan, 'kategori' => $kategori,
                 'sumber' => 'pddikti', 'referensi_pddikti' => $ref, 'urutan' => $u + 1, 'is_active' => true]
            );
        }
        $this->command?->info('  · ' . count($this->metrik) . ' metrik LKPS terdefinisi');

        // 2) Formula + ambang ke indikator
        $dipasang = 0;
        foreach ($this->rumus as $kodeInd => [$formula, $arah, $bandsRaw]) {
            $ind = InstrumentIndicator::where('kode', $kodeInd)->first();
            if (!$ind) continue;
            $bands = array_map(fn ($b) => ['batas' => $b[0], 'skor' => $b[1]], $bandsRaw);
            $ind->update([
                'metode_skor' => 'auto_lkps', // punya formula LKPS → metode lkps
                'formula'     => $formula,
                'lkps_ambang' => ['arah' => $arah, 'bands' => $bands],
            ]);
            $dipasang++;
        }
        $this->command?->info("  · {$dipasang} indikator auto_lkps dipasangi formula+ambang");
    }
}
