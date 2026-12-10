<?php

namespace Database\Seeders;

use App\Models\Renop;
use App\Models\Renstra;
use App\Models\SasaranMutu;
use App\Models\SasaranStrategis;
use App\Models\StandarMutu;
use Illuminate\Database\Seeder;

/**
 * Isi standar_mutu_id + related_standar_mutu_ids tiap butir Renop (SasaranMutu),
 * dari kolom "Butir Standar Mutu terkait" Renop_*.xlsx (field butir_sm_terkait,
 * sudah diselesaikan ke kode Standar Mutu lewat kolom Q "Kode Standar" masing2
 * sheet 4-SM-{prodi}-{instrumen} Standar_Mutu_*.xlsx, DISIMPAN sbg
 * `standar_kode_resolved` di database/seeders/data/renop/{FAK}.json —
 * lihat memory akreditasi-renop-standar-mapping-2026-12 utk cara resolusinya).
 * Celah ini sebelumnya 0% terhubung struktural (lihat
 * renstra-fakultas-naskah-v1.1-rantai-keterkaitan: "Standar↔Renstra tanpa FK").
 *
 * Replay LOGIKA PENCOCOKAN YANG SAMA dgn RenopFakultasTA20262027Seeder (posisi
 * kode SS-x.y -> urutan SasaranStrategis+Iku utk butir ber-IKU; judul exact-match
 * utk butir manual "(SM)") supaya tiap baris JSON dipasangkan ke SasaranMutu DB
 * yg BENAR — bukan menduga ulang dari nol.
 *
 * Referensi SAJA (related_standar_mutu_ids sibling dari related_standar_indikator_ids
 * yg sudah ada, sifatnya sama: manual/konteks, BUKAN sumber derivasi status/skor).
 * Idempoten: update-in-place, tak membuat/menghapus baris SasaranMutu.
 */
class RenopStandarMutuMappingSeeder extends Seeder
{
    private const FAKULTAS = [
        'FSYA' => ['renstra_nama' => 'Renstra Fakultas Syariah 2025–2029 (Versi 1.1)', 'nama_lengkap' => 'Fakultas Syariah', 'data' => 'dataFsya'],
        'FEBS' => ['renstra_nama' => 'Renstra Fakultas Ekonomi dan Bisnis Syariah 2025–2029 (Versi 1.1)', 'nama_lengkap' => 'Fakultas Ekonomi dan Bisnis Syariah', 'data' => 'dataFebs'],
        'FDAK' => ['renstra_nama' => 'Renstra Fakultas Dakwah 2025–2029 (Versi 1.1)', 'nama_lengkap' => 'Fakultas Dakwah', 'data' => 'dataFdak'],
        'FTAR' => ['renstra_nama' => 'Renstra Fakultas Tarbiyah 2025–2029 (Versi 1.1)', 'nama_lengkap' => 'Fakultas Tarbiyah', 'data' => 'dataFtar'],
    ];

    public function run(): void
    {
        $standarIds = StandarMutu::pluck('id', 'kode');

        foreach (self::FAKULTAS as $kode => $meta) {
            $this->importFakultas($kode, $meta, $standarIds);
        }
    }

    /** kode "SS-x.y" -> ['ss' => urutan SasaranStrategis, 'iku' => urutan Iku dlm SS itu]. Sama persis RenopFakultasTA20262027Seeder. */
    private function petaKodePosisi(string $dataMethod): array
    {
        $data = RenstraFakultasV11Seeder::$dataMethod();
        $peta = [];
        foreach ($data as $ssUrutan => $ss) {
            $urutanIku = 0;
            foreach (array_merge($ss['output'], $ss['outcome']) as $ind) {
                $urutanIku++;
                $peta[$ind['kode']] = ['ss' => $ssUrutan, 'iku' => $urutanIku];
            }
        }
        return $peta;
    }

    private function importFakultas(string $kode, array $meta, $standarIds): void
    {
        $renstra = Renstra::where('nama', $meta['renstra_nama'])->firstOrFail();
        $renop = Renop::where('nama', "Renop {$meta['nama_lengkap']} TA 2026/2027")->firstOrFail();

        $butirByPosisi = SasaranMutu::where('renop_id', $renop->id)
            ->whereNotNull('iku_id')
            ->with(['iku', 'sasaranStrategis'])
            ->get()
            ->keyBy(fn ($b) => $b->sasaranStrategis->urutan . '-' . $b->iku->urutan);

        $butirManual = SasaranMutu::where('renop_id', $renop->id)->whereNull('iku_id')->get()->keyBy('judul');

        $kodePosisi = $this->petaKodePosisi($meta['data']);
        $rows = json_decode(file_get_contents(__DIR__ . "/data/renop/{$kode}.json"), true);

        $diisi = 0; $kosong = 0; $gagal = [];
        foreach ($rows as $row) {
            $kodeStandar = $row['standar_kode_resolved'] ?? [];
            if (empty($kodeStandar)) { $kosong++; continue; }

            $posisi = $kodePosisi[$row['kode']] ?? null;
            $butir = $posisi ? ($butirByPosisi[$posisi['ss'] . '-' . $posisi['iku']] ?? null) : null;
            $butir ??= $butirManual[$row['nama']] ?? null;

            if (!$butir) { $gagal[] = $row['kode']; continue; }

            $ids = collect($kodeStandar)->map(fn ($k) => $standarIds[$k] ?? null)->filter()->values();
            if ($ids->isEmpty()) { $gagal[] = $row['kode'] . ' (kode standar tak dikenal: ' . implode(',', $kodeStandar) . ')'; continue; }

            $butir->update([
                'standar_mutu_id'          => $ids->first(),
                'related_standar_mutu_ids' => $ids->all(),
            ]);
            $diisi++;
        }

        $this->command?->info("{$meta['nama_lengkap']}: {$diisi} butir diisi mapping Standar Mutu, {$kosong} tak py referensi di sumber.");
        if ($gagal) {
            $this->command?->warn('  GAGAL cocokkan: ' . implode('; ', $gagal));
        }
    }
}
