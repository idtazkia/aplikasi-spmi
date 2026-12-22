<?php

namespace Database\Seeders;

use App\Models\StandarMutu;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Impor Strategi Pelaksanaan (kolom P, naskah Standar Mutu TA 2026/2027) ke
 * StandarMutu::strategi_pencapaian — dikelompokkan per instrumen sumber
 * (UIT/TIP/KPI/HES/FEBS), BUKAN digabung rata jadi satu daftar panjang,
 * supaya standar yang dipakai lintas prodi (mis. standar universitas) tetap
 * terbaca jelas asal tiap butirnya. Setiap kelompok ditandai header "== Label =="
 * yang di-render khusus oleh view (lihat standar-show.blade.php).
 *
 * PENTING: seeder ini OVERWRITE penuh (deterministik), bukan merge-parse teks
 * lama — supaya idempoten tanpa bergantung pada regex pem-parse teks berisiko.
 * Isian manual yang sudah ada SEBELUM Excel diimpor (hanya TAZ-PDK.SM.01)
 * di-hardcode di self::LEGACY_PREAMBLE agar tidak hilang, ditaruh di awal
 * tanpa header kelompok. Jangan jalankan ulang seeder ini setelah ada
 * revisi manual baru pada strategi_pencapaian via alur Revisi Standar,
 * krn akan tertimpa balik ke versi hasil impor ini.
 */
class StandarStrategiPencapaianSeeder extends Seeder
{
    private const LEGACY_PREAMBLE = [
        'TAZ-PDK.SM.01' => [
            'Melakukan kajian dan sosialisasi berbagai regulasi yang terkait dengan Standar Nasional Pendidikan Tinggi (SN-Dikti), Kerangka Kualifikasi Nasional Indonesia, dan Standar Luaran Pendidikan, serta memantau perubahannya secara berkala.',
            'Meningkatkan pemahaman pimpinan pada tingkat universitas, fakultas, dan program studi, serta dosen terhadap visi, misi, dan tujuan universitas, Fakultas, dan Program Studi sehingga mereka mampu merefleksikan dan mengimplementasikan ke dalam rumusan kompetensi mahasiswa.',
            'Meningkatkan pemahaman pimpinan pada tingkat universitas, fakultas, dan program studi, serta dosen terhadap visi, misi, dan tujuan universitas, Fakultas, dan Program Studi sehingga mereka mampu merefleksikan dan mengimplementasikan ke dalam rumusan kompetensi mahasiswa.',
            'Memfasilitasi pimpinan fakultas, prodi, dan dosen aktif dalam asosiasi profesi.',
            'Membina hubungan dengan pemerintah, dunia usaha, industri, dan kelompok ahli.',
            'Mengundang narasumber luar kampus dan menyelenggarakan workshop/seminar.',
            'Peningkatan pemahaman visi, misi, dan tujuan.',
            'Studi banding dan benchmarking ke perguruan tinggi lain.',
            'Mengundang narasumber dan menyelenggarakan workshop/seminar penyusunan kompetensi lulusan dan kurikulum.',
            'Kajian dan sosialisasi regulasi SKPI dan Standar Luaran Pendidikan.',
            'Workshop dan diseminasi penyusunan SKPI.',
            'Menjajagi kerjasama dengan asosiasi profesi untuk penerbitan Sertifikat Kompetensi.',
        ],
    ];

    public function run(): void
    {
        $map = json_decode(file_get_contents(__DIR__.'/data/standar_strategi_pencapaian_2026_2027.json'), true);

        DB::transaction(function () use ($map) {
            foreach ($map as $kode => $groups) {
                $standar = StandarMutu::where('kode', $kode)->first();
                if (! $standar) {
                    $this->command?->warn("Kode standar tidak ditemukan, dilewati: {$kode}");
                    continue;
                }

                $lines = [];
                foreach (self::LEGACY_PREAMBLE[$kode] ?? [] as $i => $item) {
                    $lines[] = ($i + 1).') '.$item;
                }

                foreach ($groups as $label => $items) {
                    if (empty($items)) {
                        continue;
                    }
                    if (! empty($lines)) {
                        $lines[] = '';
                    }
                    $lines[] = "== {$label} ==";
                    foreach (array_values($items) as $i => $item) {
                        $lines[] = ($i + 1).') '.$item;
                    }
                }

                $new = trim(implode("\n", $lines));

                if ($new !== ($standar->strategi_pencapaian ?? '')) {
                    $standar->strategi_pencapaian = $new;
                    $standar->save();
                }
            }
        });
    }
}
