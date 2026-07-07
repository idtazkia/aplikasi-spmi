<?php

namespace Database\Seeders;

use App\Models\StandarMutu;
use App\Models\UnitKerja;
use Illuminate\Database\Seeder;

/**
 * Mengisi PIC Penetapan & Pelaksanaan setiap Standar Mutu (pivot standar_mutu_pics).
 * Idempotent: syncPics() menimpa PIC lama. Resolusi unit via nama (tahan perubahan id).
 */
class StandarPicSeeder extends Seeder
{
    public function run(): void
    {
        $unit = fn (string $like) => UnitKerja::where('nama_unit', 'like', $like)->value('id');

        $univ          = UnitKerja::whereNull('parent_id')->value('id') ?? 1;
        $lpm           = $unit('%Penjaminan Mutu%');
        $lppm          = $unit('%Penelitian dan Pengabdian%');
        $sdm           = $unit('%Sumber Daya Manusia%');
        $keuangan      = $unit('%Keuangan%');
        $umum          = $unit('%Umum%');
        $perpus        = $unit('%Perpustakaan%');
        $akademik      = $unit('%Administrasi Akademik%');
        $humas         = $unit('%Humas%');
        $kemahasiswaan = $unit('%Kemahasiswaan%');
        $kerjasama     = $unit('%Kerjasama%');

        // Prodi = anak dari unit Fakultas.
        $fakultasIds = UnitKerja::where('parent_id', $univ)->where('nama_unit', 'like', 'Fakultas%')->pluck('id');
        $prodi = UnitKerja::whereIn('parent_id', $fakultasIds)->pluck('id')->all();

        $validIds = UnitKerja::pluck('id')->all();
        $clean = fn (array $ids) => array_values(array_unique(array_filter($ids, fn ($id) => $id && in_array($id, $validIds, true))));

        $ringkas = [];
        foreach (StandarMutu::all() as $s) {
            $name = strtolower($s->nama);

            // PIC Penetapan
            $penetapan = $s->kelompok === 'tata_pamong' ? [$univ, $lpm] : [$lpm];

            // PIC Pelaksanaan
            $pelaksanaan = match ($s->kelompok) {
                'pendidikan' => match (true) {
                    str_contains($name, 'dosen') || str_contains($name, 'tenaga kependidikan') => array_merge([$sdm], $prodi),
                    str_contains($name, 'sarana')                                              => array_merge([$umum, $perpus], $prodi),
                    str_contains($name, 'pembiayaan')                                          => array_merge([$keuangan], $prodi),
                    str_contains($name, 'pddikti') || str_contains($name, 'pelaporan')         => array_merge([$akademik], $prodi),
                    default                                                                    => $prodi,
                },
                'penelitian', 'pkm' => array_merge([$lppm], $prodi),
                'tata_pamong'       => str_contains($name, 'spmi') ? [$lpm] : [$univ],
                'mahasiswa'         => [$humas, $kemahasiswaan],
                'kerjasama'         => [$kerjasama],
                default             => [$humas], // lainnya (mis. Pemasaran)
            };

            $penetapan   = $clean($penetapan);
            $pelaksanaan = $clean($pelaksanaan);
            $s->syncPics($penetapan, $pelaksanaan);

            $ringkas[] = sprintf('%-13s %-40s pen=%d pel=%d', $s->kode, \Illuminate\Support\Str::limit($s->nama, 38), count($penetapan), count($pelaksanaan));
        }

        $this->command?->info('PIC standar terisi untuk ' . count($ringkas) . ' standar.');
        foreach ($ringkas as $r) {
            $this->command?->line('  ' . $r);
        }
    }
}
