<?php

namespace Database\Seeders;

use App\Models\InstrumentCriteria;
use App\Models\InstrumentIndicator;
use Illuminate\Database\Seeder;

/**
 * Menerapkan rentang_tahun + offset_tahun per indikator sesuai MATRIKS resmi:
 *
 *  LAMEMBA / BAN-PT IAPS (Lampiran PerBAN-PT 21/2022 & IAPS 5.0):
 *    5 thn (TS-4…TS)  : masa studi / kelulusan (kohort)
 *    3 thn (TS-2…TS)  : luaran lulusan, publikasi/penelitian/PkM, keuangan, mahasiswa
 *    TS (snapshot)    : profil dosen + indikator rubrik
 *
 *  LAMDIK (IAPS Kependidikan 2.0, PerBAN-PT 13/2021):
 *    sama, KECUALI tracer/lulusan-employment pakai OFFSET → 3 thn (TS-4…TS-2)
 *    (bukti PDF: "jumlah lulusan dalam 3 tahun (TS-4 s.d. TS-2)").
 *
 * Tetap dapat disesuaikan per indikator via halaman Capaian.
 */
class IndikatorRentangSeeder extends Seeder
{
    protected array $limaTahun = [
        'masa studi', 'lama studi', 'kelulusan', 'keberhasilan studi',
        'keberhasilan pendidikan', 'mahasiswa lulus',
    ];

    protected array $tsSaja = [
        'dosen tetap', 'dtps', 'doktor', 'guru besar', 'lektor',
        'jabatan akademik', 'sertifikat', 'nidn', 'rasio dosen', 'rasio mahasiswa',
        'kualifikasi dosen', 'jabatan fungsional',
    ];

    protected array $tigaTahun = [
        'ipk', 'waktu tunggu', 'masa tunggu', 'kesesuaian bidang', 'kepuasan',
        'publikasi', 'sitasi', 'penelitian', 'pengabdian', 'pkm', 'luaran',
        'karya', 'haki', 'hki', 'produk', 'buku', 'bahan ajar',
        'dana', 'keuangan', 'pembiayaan', 'biaya', 'penggunaan dana',
        'mahasiswa', 'seleksi', 'pendaftar', 'daya tampung', 'prestasi',
    ];

    /** Indikator berbasis tracer/lulusan-employment (kena offset di LAMDIK) */
    protected array $tracerEmployment = [
        'waktu tunggu', 'masa tunggu', 'kesesuaian bidang', 'kepuasan pengguna',
        'penyerapan', 'lulusan terlacak', 'kerja lulusan', 'tempat kerja',
    ];

    public function run(): void
    {
        // peta indicator_id => lembaga
        $lembagaPerKriteria = InstrumentCriteria::with('instrument')->get()
            ->mapWithKeys(fn ($c) => [$c->id => $c->instrument?->lembaga]);

        $r1 = 0; $r3 = 0; $r5 = 0; $ofs = 0;

        foreach (InstrumentIndicator::all() as $ind) {
            $nama    = strtolower($ind->nama);
            $lembaga = $lembagaPerKriteria[$ind->instrument_criteria_id] ?? null;

            $rentang = $this->rentangUntuk($nama, $ind->metode_skor ?? 'rubrik');

            // OFFSET: LAMDIK tracer/lulusan → 3 thn TS-4…TS-2
            $offset = 0;
            if ($lembaga === 'LAMDIK' && $this->cocok($nama, $this->tracerEmployment)) {
                $rentang = 3;
                $offset  = 2;
                $ofs++;
            }

            $ind->update(['rentang_tahun' => $rentang, 'offset_tahun' => $offset]);
            $rentang === 1 ? $r1++ : ($rentang === 5 ? $r5++ : $r3++);
        }

        $this->command?->info("Rentang — TS:{$r1} 3thn:{$r3} 5thn:{$r5} | offset(LAMDIK tracer):{$ofs}.");
    }

    protected function rentangUntuk(string $nama, string $metode): int
    {
        if ($this->cocok($nama, $this->limaTahun)) return 5;
        if ($this->cocok($nama, $this->tsSaja))    return 1;
        if ($this->cocok($nama, $this->tigaTahun)) return 3;
        return $metode === 'rubrik' ? 1 : 3;
    }

    protected function cocok(string $nama, array $kw): bool
    {
        return collect($kw)->contains(fn ($k) => str_contains($nama, $k));
    }
}
