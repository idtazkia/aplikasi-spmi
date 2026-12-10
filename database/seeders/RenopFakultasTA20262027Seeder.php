<?php

namespace Database\Seeders;

use App\Models\Renop;
use App\Models\Renstra;
use App\Models\SasaranMutu;
use App\Models\SasaranStrategis;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Impor Renop TA 2026/2027 utk 4 fakultas (FSYA/FEBS/FDAK/FTAR) — sumber:
 * "Renop_{KODE}_TA2026-2027_FINAL_v1.0.xlsx", data mentah dipindah ke JSON
 * (`database/seeders/data/renop/{KODE}.json`, dihasilkan via openpyxl, bukan
 * ditranskrip manual — volume 223 baris teks bebas terlalu besar utk hand-transcribe
 * tanpa risiko salah ketik).
 *
 * Alur: (1) buat Renop per fakultas, (2) `Renop::generateButirDariSasaranStrategis()`
 * — method BAWAAN app — otomatis membuat butir utk semua IKU yg SasaranStrategis-nya
 * ber-PIC unit fakultas ini (persis yg diisi `RenstraFakultasV11Seeder`), (3) cocokkan
 * tiap baris JSON ke butir auto-generate via POSISI STRUKTURAL (kode "SS-x.y" dari
 * dokumen → urutan SasaranStrategis + urutan Iku, direplay dari
 * `RenstraFakultasV11Seeder::data{Fakultas}()` yg sama persis dipakai saat impor
 * Renstra) — BUKAN cocok teks nama, krn dua dokumen independen (Renstra vs Renop)
 * kadang beda kata sedikit utk indikator yg sama (mis. "mis." vs "misalnya", atau
 * kutipan regulasi yg di salah satu dokumen dibuang saat transkrip) — posisi kode
 * jauh lebih tahan terhadap itu drpd exact-text-match.
 * (4) baris JSON yg kodenya berakhiran "(SM)" (bersumber Standar Mutu/simulasi
 * akreditasi, BUKAN dari IKU Renstra — ditemukan 8 baris khusus di FTAR, tak py
 * padanan posisi krn memang tak ada di data Renstra) dibuat manual tanpa `iku_id`.
 *
 * GAP YANG SENGAJA DIBIARKAN (konsisten dgn keputusan user di RenstraFakultasV11Seeder):
 * - `program_kerja` (JSON array) TAK py sub-field anggaran/pendanaan — kolom Excel
 *   "Pendanaan" (teks spt "RKAT TA 2026/2027 — HES") DIBUANG, tak disimpan di mana pun.
 * - Kolom "Butir Standar Mutu terkait" (mis. "HES: 15, 26") — celah #1 yg sudah
 *   diidentifikasi ([[renstra-fakultas-naskah-v1.1-rantai-keterkaitan]]: Standar Mutu↔
 *   Renstra tanpa relasi terstruktur) — DIBUANG utk butir yg match ke Iku (biar tak
 *   menimpa `deskripsi` perspektif Sasaran yg sudah terisi); utk butir "(SM)" manual,
 *   info ini ditaruh di `deskripsi` sbg teks bebas saja.
 * - "Target Renop" kualitatif (bukan angka murni, mis. "Melampaui realisasi TA
 *   2025/2026 ... dan ≥1 usulan hibah eksternal") → `target_nilai` NULL, teks lengkap
 *   dipindah ke `kriteria_pengukuran` digabung dgn kolom "Tahap" supaya tak hilang.
 * - PIC Excel (kode unit majemuk spt "HES, ADS, PRO") TAK disimpan — `pic_user_id`
 *   SasaranMutu itu kolom USER tunggal, bukan unit majemuk; PIC unit sendiri sudah
 *   tercatat di level Iku (`iku_pic_units`, dari seeder Renstra) utk butir yg match.
 *
 * Idempoten: hapus-isi-ulang SasaranMutu milik Renop fakultas ini tiap re-run.
 */
class RenopFakultasTA20262027Seeder extends Seeder
{
    private const TAHUN_AKADEMIK_ID = 6; // 2026/2027 Genap

    private const FAKULTAS = [
        'FSYA' => ['unit' => 13, 'renstra_nama' => 'Renstra Fakultas Syariah 2025–2029 (Versi 1.1)', 'nama_lengkap' => 'Fakultas Syariah', 'data' => 'dataFsya'],
        'FEBS' => ['unit' => 4, 'renstra_nama' => 'Renstra Fakultas Ekonomi dan Bisnis Syariah 2025–2029 (Versi 1.1)', 'nama_lengkap' => 'Fakultas Ekonomi dan Bisnis Syariah', 'data' => 'dataFebs'],
        'FDAK' => ['unit' => 14, 'renstra_nama' => 'Renstra Fakultas Dakwah 2025–2029 (Versi 1.1)', 'nama_lengkap' => 'Fakultas Dakwah', 'data' => 'dataFdak'],
        'FTAR' => ['unit' => 12, 'renstra_nama' => 'Renstra Fakultas Tarbiyah 2025–2029 (Versi 1.1)', 'nama_lengkap' => 'Fakultas Tarbiyah', 'data' => 'dataFtar'],
    ];

    public function run(): void
    {
        DB::transaction(function () {
            foreach (self::FAKULTAS as $kode => $meta) {
                $this->importFakultas($kode, $meta);
            }
        });
    }

    /** kode "SS-x.y" -> ['ss' => urutan SasaranStrategis, 'iku' => urutan Iku dlm SS itu]. */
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

    private function importFakultas(string $kode, array $meta): void
    {
        $renstra = Renstra::where('nama', $meta['renstra_nama'])->firstOrFail();

        $renop = Renop::updateOrCreate(
            ['nama' => "Renop {$meta['nama_lengkap']} TA 2026/2027"],
            [
                'renstra_id'        => $renstra->id,
                'unit_kerja_id'     => $meta['unit'],
                'tahun_akademik_id' => self::TAHUN_AKADEMIK_ID,
                'deskripsi'         => 'Rencana Operasional TA 2026/2027, turunan Renstra Versi 1.1 Bab V.',
                'status'            => 'aktif',
                'created_by'        => 1,
            ]
        );

        // Idempoten: bersihkan butir lama Renop ini bila rerun.
        SasaranMutu::where('renop_id', $renop->id)->delete();

        $jumlahAuto = $renop->generateButirDariSasaranStrategis(1);

        // Peta posisi (ss_urutan, iku_urutan) -> id SasaranMutu, via join ke iku+sasaranStrategis.
        $butirByPosisi = SasaranMutu::where('renop_id', $renop->id)
            ->whereNotNull('iku_id')
            ->with(['iku', 'sasaranStrategis'])
            ->get()
            ->keyBy(fn ($b) => $b->sasaranStrategis->urutan . '-' . $b->iku->urutan);

        $kodePosisi = $this->petaKodePosisi($meta['data']);

        $rows = json_decode(file_get_contents(__DIR__ . "/data/renop/{$kode}.json"), true);

        $cocok = 0; $manual = 0; $gagal = [];
        foreach ($rows as $row) {
            $targetNumerik = is_numeric(str_replace(',', '.', trim((string) $row['target_renop']))) ? (float) str_replace(',', '.', $row['target_renop']) : null;
            $kriteria = trim(($row['tahap'] ?: '') . ($targetNumerik === null && $row['target_renop'] ? ' | Target: ' . $row['target_renop'] : ''));
            $programKerja = [[
                'nama'    => trim(($row['program'] ? $row['program'] . ' — ' : '') . $row['kegiatan']),
                'selesai' => false,
                'jadwal'  => [['tanggal' => (string) $row['waktu'], 'keterangan' => (string) ($row['output_rekaman'] ?? '')]],
            ]];

            $posisi = $kodePosisi[$row['kode']] ?? null;
            $butir = $posisi ? ($butirByPosisi[$posisi['ss'] . '-' . $posisi['iku']] ?? null) : null;

            if ($butir) {
                $butir->update([
                    'target_nilai'        => $targetNumerik,
                    'kriteria_pengukuran' => $kriteria,
                    'program_kerja'       => $programKerja,
                ]);
                $cocok++;
            } else {
                // Butir "(SM)" (bersumber Standar Mutu, bukan IKU Renstra) atau kode tak dikenal —
                // buat manual, tautkan ke SasaranStrategis via prefix "SS-N" pada kode.
                preg_match('/^SS-(\d+)/', (string) $row['kode'], $m);
                $urutanSs = isset($m[1]) ? (int) $m[1] : null;
                $sasaran = $urutanSs ? SasaranStrategis::where('renstra_id', $renstra->id)->where('urutan', $urutanSs)->first() : null;

                SasaranMutu::create([
                    'renop_id'             => $renop->id,
                    'sasaran_strategis_id' => $sasaran?->id,
                    'iku_id'               => null,
                    'judul'                => $row['nama'],
                    'deskripsi'            => trim(($sasaran?->deskripsi ? $sasaran->deskripsi . ' | ' : '') . 'Sumber: Standar Mutu/simulasi akreditasi (bukan IKU Renstra).' . ($row['butir_sm_terkait'] ? ' Butir Standar Mutu terkait: ' . $row['butir_sm_terkait'] . '.' : '') . ($row['pic'] ? ' PIC: ' . $row['pic'] . '.' : '')),
                    'target_nilai'         => $targetNumerik,
                    'satuan'               => $row['satuan'],
                    'kriteria_pengukuran'  => $kriteria,
                    'program_kerja'        => $programKerja,
                    'created_by'           => 1,
                ]);
                $manual++;
                if (!str_contains((string) $row['kode'], '(SM)')) {
                    $gagal[] = $row['kode']; // tak match & bukan (SM) yg memang diharapkan manual = janggal
                }
            }
        }

        $this->command?->info("{$meta['nama_lengkap']}: Renop #{$renop->id}, {$jumlahAuto} butir auto-generate, {$cocok} dicocokkan ke data Excel via posisi kode, {$manual} dibuat manual (termasuk butir (SM)).");
        if ($gagal) {
            $this->command?->warn('  TAK MATCH (bukan (SM), perlu dicek manual): ' . implode(', ', $gagal));
        }
    }
}
