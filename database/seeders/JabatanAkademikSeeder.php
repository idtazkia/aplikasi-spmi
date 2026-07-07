<?php

namespace Database\Seeders;

use App\Models\AkreditasiInstrument;
use App\Models\InstrumentCriteria;
use App\Models\InstrumentIndicator;
use App\Models\LkpsMetric;
use Illuminate\Database\Seeder;

/**
 * Metrik & indikator profil DTPS dari SISTER:
 *  - JML_DOSEN_LEKTOR  : jabatan akademik Lektor ke atas  (/jabatan_fungsional)
 *  - JML_DOSEN_SERDOS  : bersertifikat pendidik (serdos)  (/sertifikasi_dosen)
 *
 * Strategi: bila instrumen SUDAH punya indikator setara (mis. LAMEMBA I4.3
 * "Jabatan Akademik Dosen Tetap"), KONVERSI menjadi auto_lkps (bukan menambah
 * duplikat). Bila belum ada, BUAT indikator baru di kriteria SDM.
 */
class JabatanAkademikSeeder extends Seeder
{
    public function run(): void
    {
        $this->metrik('JML_DOSEN_LEKTOR', 'Jumlah Dosen Tetap Jabatan Lektor ke atas', 'SISTER /jabatan_fungsional');
        $this->metrik('JML_DOSEN_SERDOS', 'Jumlah Dosen Tetap Bersertifikat Pendidik (Serdos)', 'SISTER /sertifikasi_dosen');

        $ambang = ['arah' => 'naik', 'bands' => [['skor' => 4, 'batas' => 70], ['skor' => 3, 'batas' => 50], ['skor' => 2, 'batas' => 30]]];
        $konversi = 0; $baru = 0;

        foreach (AkreditasiInstrument::all() as $inst) {
            // Jabatan Lektor ke atas
            [$k, $b] = $this->terapkan($inst,
                kataKunci: ['lektor', 'jabatan akademik'],
                kodeSuffix: 'LKT',
                nama: 'Persentase DTPS Jabatan Akademik Lektor ke atas',
                formula: 'JML_DOSEN_LEKTOR / JML_DOSEN_TETAP * 100',
                ambang: $ambang);
            $konversi += $k; $baru += $b;

            // Sertifikasi Pendidik (Serdos)
            [$k, $b] = $this->terapkan($inst,
                kataKunci: ['sertifikat pendidik', 'serdos', 'sertifikasi dosen', 'sertifikasi pendidik'],
                kodeSuffix: 'SRD',
                nama: 'Persentase DTPS Bersertifikat Pendidik (Serdos)',
                formula: 'JML_DOSEN_SERDOS / JML_DOSEN_TETAP * 100',
                ambang: $ambang);
            $konversi += $k; $baru += $b;
        }

        $this->command?->info("JabatanAkademikSeeder: konversi indikator asli {$konversi}, indikator baru {$baru}.");
    }

    private function metrik(string $kode, string $nama, string $ref): void
    {
        LkpsMetric::updateOrCreate(
            ['kode' => $kode],
            ['nama' => $nama, 'satuan' => 'orang', 'kategori' => 'dosen', 'sumber' => 'sister',
             'referensi_pddikti' => $ref, 'is_active' => true]
        );
    }

    /**
     * Konversi indikator existing yang cocok (jadi auto_lkps) ATAU buat baru.
     * @return array{0:int,1:int} [jumlahKonversi, jumlahBaru]
     */
    private function terapkan(AkreditasiInstrument $inst, array $kataKunci, string $kodeSuffix, string $nama, string $formula, array $ambang): array
    {
        $kriteriaIds = InstrumentCriteria::where('akreditasi_instrument_id', $inst->id)->pluck('id');

        // Cari indikator existing yang setara (bukan hasil bikinan .{suffix})
        $existing = InstrumentIndicator::whereIn('instrument_criteria_id', $kriteriaIds)
            ->where('kode', 'not like', '%.' . $kodeSuffix)
            ->where(function ($q) use ($kataKunci) {
                foreach ($kataKunci as $kw) $q->orWhere('nama', 'like', '%' . $kw . '%');
            })->first();

        $isi = [
            'metode_skor'   => 'auto_lkps',
            'rentang_tahun' => 1,
            'offset_tahun'  => 0,
            'satuan'        => '%',
            'formula'       => $formula,
            'lkps_ambang'   => $ambang,
        ];

        if ($existing) {
            $existing->update($isi);
            // Bersihkan duplikat .{suffix} bila ada (dari seed sebelumnya)
            InstrumentIndicator::whereIn('instrument_criteria_id', $kriteriaIds)
                ->where('kode', 'like', '%.' . $kodeSuffix)->forceDelete();
            return [1, 0];
        }

        // Belum ada → buat di kriteria SDM (yang memuat indikator dosen)
        $kriteriaId = $this->kriteriaSdm($inst, $kriteriaIds);
        if (!$kriteriaId) return [0, 0];

        InstrumentIndicator::updateOrCreate(
            ['instrument_criteria_id' => $kriteriaId, 'kode' => InstrumentCriteria::find($kriteriaId)->kode . '.' . $kodeSuffix],
            array_merge($isi, ['nama' => $nama, 'bobot' => 5, 'skor_maks' => 4.00, 'tipe_data' => 'kuantitatif', 'urutan' => 90]),
        );
        return [0, 1];
    }

    private function kriteriaSdm(AkreditasiInstrument $inst, $kriteriaIds): ?int
    {
        return InstrumentIndicator::whereIn('instrument_criteria_id', $kriteriaIds)
            ->where('formula', 'like', '%JML_DOSEN_TETAP%')->value('instrument_criteria_id')
            ?? InstrumentCriteria::whereIn('id', $kriteriaIds)
                ->where(fn ($q) => $q->where('nama', 'like', '%Dosen%')->orWhere('nama', 'like', '%Sumber Daya%')->orWhere('nama', 'like', '%SDM%'))
                ->value('id');
    }
}
