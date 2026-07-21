<?php

namespace App\Console\Commands;

use App\Models\InstrumentIndicator;
use Illuminate\Console\Command;

/**
 * Koreksi ambang (lkps_ambang) & satuan indikator akreditasi auto-LKPS agar SESUAI
 * matriks penilaian resmi tiap LAM. Sumber terverifikasi dari PDF matriks resmi:
 *   - LAMDIK IAPSK 2.0 (PerLAMDIK 3/2025 Buku 4)
 *   - LAM Teknik 2025 (= template PerBAN-PT)
 *   - LAMSPAK (matriks penilaian sarjana)
 * CATATAN: LAMEMBA (kode I-*) & LAMSOSHUM (kode LS-*) SENGAJA TIDAK diubah —
 * matriks penskoran resminya tidak dipublikasikan (menunggu dokumen).
 *
 * Idempotent. Update by kode (kode di sini unik per instrumen).
 *
 *   php artisan akreditasi:perbaiki-ambang           # terapkan
 *   php artisan akreditasi:perbaiki-ambang --dry     # pratinjau saja
 */
class PerbaikiAmbangAkreditasi extends Command
{
    protected $signature = 'akreditasi:perbaiki-ambang {--dry : Pratinjau tanpa menyimpan}';
    protected $description = 'Koreksi ambang & satuan indikator akreditasi sesuai matriks resmi LAM (LAMDIK/LAM Teknik/LAMSPAK/BAN-PT)';

    public function handle(): int
    {
        // Rentang ideal rasio dosen:mahasiswa (RMD = mhs/dosen) kelompok Sosial-Humaniora:
        // skor 4 pada 25–35; menurun linear ke luar (nol di 50 pada sisi atas). (LAMDIK/BAN-PT Soshum)
        $rasioSoshum = ['tipe' => 'rentang', 'ideal_min' => 25, 'ideal_max' => 35, 'nol_bawah' => 0, 'nol_atas' => 50, 'skor' => 4];

        // Keketatan seleksi (pendaftar : lulus seleksi) — skor 4 ≥ 3:1, 3=2:1, 2=1:1 (LAMDIK/LAMSPAK)
        $keketatan = ['tipe' => 'tangga', 'arah' => 'naik', 'bands' => [
            ['skor' => 4, 'batas' => 3], ['skor' => 3, 'batas' => 2], ['skor' => 2, 'batas' => 1],
        ]];

        // % Doktor (PDS3) — linear "2 + gradasi" hingga skor 4 pada batas. LAMDIK ≥40%, BAN-PT/Teknik ≥50%.
        $doktor = fn (int $batas) => ['tipe' => 'linear', 'arah' => 'naik', 'batas' => $batas, 'skor' => 4, 'dasar_nilai' => 0, 'dasar_skor' => 2];

        // Jabatan akademik (linear) — skor 4 pada batas, turun linear ke dasar_skor di 0.
        //   BAN-PT IAPS: Lektor+ ≥60% (Skor=4-2*(60%-P)/60% → dasar_skor 2).
        //   BAN-PT IAPT: LK+GB ≥25% (Skor=1+12×PLKGB → dasar_skor 1).
        $jabatan = fn (int $batas, float $dasarSkor) => ['tipe' => 'linear', 'arah' => 'naik', 'batas' => $batas, 'skor' => 4, 'dasar_nilai' => 0, 'dasar_skor' => $dasarSkor];

        // Konversi ke penilaian RUBRIK/manual (indikator tanpa padanan kuantitatif resmi).
        $keRubrik = ['metode' => 'rubrik', 'ambang' => null];

        // kode => [satuan?, ambang?, metode?]  (hanya key yang diisi yang diubah; ambang null = hapus)
        // Semua angka dari MATRIKS RESMI tiap LAM (instrumen yang benar-benar dipakai prodi Tazkia).
        $fix = [
            // ══════════ LAMDIK (Tadris IPS) — IAPSK 2.0 (verified exact) ══════════
            'LD-3.1' => ['satuan' => 'rasio', 'ambang' => $keketatan],     // keketatan ≥3:1
            'LD-4.1' => ['satuan' => 'rasio', 'ambang' => $rasioSoshum],   // rasio 25–35
            'LD-4.2' => ['satuan' => '%', 'ambang' => $doktor(40)],        // doktor ≥40%

            // ══════════ BAN-PT IAPS (Hukum Ekonomi Islam) — PerBAN-PT 15/2021 ══════════
            'BP-2.3' => ['satuan' => '%', 'ambang' => $doktor(50)],        // doktor PS3 ≥50%
            'C2.LKT' => ['satuan' => '%', 'ambang' => $jabatan(60, 2)],    // jabatan Lektor+ ≥60% (bukan 70)
            'BP-2.2' => $keRubrik,                                          // rasio DTPS:mhs TAK dinilai BAN-PT → rubrik

            // ══════════ BAN-PT IAPT (Institusi) — PerBAN-PT 3/2019 ══════════
            'IAPT-3.2' => ['satuan' => '%', 'ambang' => $doktor(50)],      // doktor PDS ≥50%
            'C3.LKT'   => ['satuan' => '%', 'ambang' => $jabatan(25, 1)],  // jabatan LK+GB ≥25% (bukan 70)
            'IAPT-3.3' => ['satuan' => 'per dosen'],                       // label (was 'skor')
            'IAPT-2.3' => $keRubrik,                                        // kerjasama = kualitatif → rubrik

            // ══════════ LAMSPAK (Komunikasi Penyiaran Islam) ══════════
            'LP-4.1' => ['satuan' => 'rasio', 'ambang' => $rasioSoshum],   // rasio 25–35 (verified)
            'LP-3.1' => $keRubrik,                                          // keketatan LAMSPAK = "kenaikan pendaftar", bukan rasio → rubrik

            // ══════════ LAMEMBA (6 prodi ekonomi) — Panduan Unggul (kualitatif) ══════════
            'I4.3' => ['satuan' => '%', 'ambang' => $doktor(40)],          // RESMI: Jabatan Lektor+ ≥40%
            'I4.2' => ['satuan' => '%', 'ambang' => $doktor(40)],          // doktor ≥40% (syarat Magister/Doktor)
            'I3.1' => $keRubrik,                                            // keketatan tak diband LAMEMBA → rubrik
            'I4.1' => $keRubrik,                                            // rasio tak diband LAMEMBA → rubrik

            // ── Perapian tampilan ──
            'I3.2' => ['ambang' => null],                                // "Jml Mahasiswa ≥500" = angka contoh PDF, bukan target → keluarkan dari tabel
            'I5.1' => ['satuan' => 'juta'],                              // DOP: format juta agar terbaca (nilai rupiah penuh)
        ];

        $dry = (bool) $this->option('dry');
        $diubah = 0; $lewat = 0;

        foreach ($fix as $kode => $set) {
            $inds = InstrumentIndicator::where('kode', $kode)->get();
            if ($inds->isEmpty()) {
                $this->warn("  · {$kode}: tidak ditemukan, dilewati.");
                $lewat++;
                continue;
            }

            foreach ($inds as $ind) {
                $payload = [];
                if (isset($set['satuan']))                 $payload['satuan'] = $set['satuan'];
                if (isset($set['metode']))                 $payload['metode_skor'] = $set['metode']; // mis. 'rubrik' (manual)
                if (array_key_exists('ambang', $set))      $payload['lkps_ambang'] = $set['ambang']; // null = hapus dari tabel target

                $sebelum = 'metode=' . $ind->metode_skor . ' satuan=' . $ind->satuan . ' ambang=' . json_encode($ind->lkps_ambang);
                $this->line("  {$kode} (#{$ind->id}): {$sebelum}");
                $ambangBaru = array_key_exists('lkps_ambang', $payload) ? $payload['lkps_ambang'] : $ind->lkps_ambang;
                $this->info('    → metode=' . ($payload['metode_skor'] ?? $ind->metode_skor) . ' satuan=' . ($payload['satuan'] ?? $ind->satuan) . ' ambang=' . json_encode($ambangBaru));

                if (! $dry) {
                    $ind->update($payload);
                    // Konversi ke rubrik: buang skor OTOMATIS basi agar keluar dari tabel Target vs Capaian.
                    if (($payload['metode_skor'] ?? null) === 'rubrik') {
                        \App\Models\IndicatorAchievement::where('instrument_indicator_id', $ind->id)
                            ->where('metode', 'otomatis')->delete();
                    }
                }
                $diubah++;
            }
        }

        $this->newLine();
        $this->info(($dry ? '[DRY] ' : '') . "Selesai. Indikator diproses: {$diubah}, dilewati: {$lewat}.");
        if ($dry) $this->comment('Jalankan tanpa --dry untuk menyimpan.');

        return self::SUCCESS;
    }
}
