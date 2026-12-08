<?php

namespace Database\Seeders;

use App\Models\StandarIndikator;
use App\Models\StandarMutu;
use App\Models\StandarPernyataan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Isi Pernyataan Standar (ABCD) + Indikator utk 5 standar baru TA 2026/2027
 * (lihat StandarMutuRestrukturisasi2026Seeder), diambil dari butir-butir terkait
 * pada "Standar_Mutu_UIT_2026-2027_IAPT4.1_FINAL_v2.0.xlsx" sheet 4-SM-UIT-BANPT_IAPT4.1
 * (lihat sheet UIT-Rekap Standar kolom "Butir IAPT 4.1 terkait" utk pemetaan butir->kode).
 *
 * Idempotent per standar: hapus-isi-ulang pernyataan+indikator standar itu bila sudah ada
 * (pola sama dgn StandarPernyataanTazkiaSeeder), supaya aman dijalankan ulang.
 */
class StandarMutuBaru2026DetailSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $this->isi('TAZ-KEU.SM.01', $this->dataKeu());
            $this->isi('TAZ-SDM.SM.01', $this->dataSdm());
            $this->isi('TAZ-UMU.SM.01', $this->dataUmu());
            $this->isi('TAZ-IT.SM.01', $this->dataIt());
            $this->isi('TAZ-MHS.SM.01', $this->dataMhs());
        });
    }

    private function isi(string $kodeStandar, array $pernyataans): void
    {
        $standar = StandarMutu::where('kode', $kodeStandar)->firstOrFail();

        // Idempotent: hapus pernyataan+indikator lama standar ini (bila rerun), lalu isi ulang.
        StandarIndikator::where('standar_mutu_id', $standar->id)->delete();
        StandarPernyataan::where('standar_mutu_id', $standar->id)->delete();

        $urutanP = 0;
        $urutanI = 0;
        foreach ($pernyataans as $p) {
            $urutanP++;
            $pernyataan = StandarPernyataan::create([
                'standar_mutu_id'     => $standar->id,
                'urutan'              => $urutanP,
                'audience'            => $p['a'],
                'behavior'            => $p['b'],
                'competence'          => $p['c'],
                'degree'              => $p['d'],
                'pernyataan_lengkap'  => trim($p['a'] . ' ' . $p['b'] . ' ' . $p['c'] . ' ' . $p['d'] . '.'),
            ]);

            foreach ($p['indikator'] as $i) {
                $urutanI++;
                StandarIndikator::create(array_merge([
                    'standar_mutu_id'       => $standar->id,
                    'standar_pernyataan_id' => $pernyataan->id,
                    'kode'                  => sprintf('%s-IK%02d', $kodeStandar, $urutanI),
                    'urutan'                => $urutanI,
                    'jenis_capaian'         => 'kuantitatif',
                    'jenis_target'          => 'min',
                    'frekuensi'             => 'tahunan',
                    'target'                => null,
                    'target_teks'           => null,
                    'tipe_satuan'           => null,
                ], $i));
            }
        }
    }

    private function dataKeu(): array
    {
        return [
            [
                'a' => 'Wakil Rektor 2 melalui Kepala Biro Keuangan',
                'b' => 'menyusun dan menjalankan',
                'c' => 'Renstra Keuangan 2025–2029 dan RKAT berbasis luaran dengan diversifikasi pendapatan non-mahasiswa (riset, layanan, kerja sama, unit usaha)',
                'd' => 'sehingga pendapatan di luar mahasiswa ≥10% dari total penerimaan dan surplus operasional bersih ≥15% (2026) → ≥25% (2029)',
                'indikator' => [
                    ['nama' => '% pendapatan non-mahasiswa dari total penerimaan', 'satuan' => '%', 'tipe_satuan' => 'persentase', 'target' => 10],
                    ['nama' => '% surplus operasional bersih', 'satuan' => '%', 'tipe_satuan' => 'persentase', 'target_teks' => '≥15% (2026) → ≥25% (2029)'],
                ],
            ],
            [
                'a' => 'Kepala Biro Keuangan bersama Kepala Bagian Kemahasiswaan dan KJM',
                'b' => 'menyalurkan',
                'c' => 'beasiswa dan bantuan biaya pendidikan berbasis kebutuhan ekonomi dan afirmasi',
                'd' => 'sehingga ≥10% mahasiswa aktif menerima bantuan setiap tahun dengan kriteria seleksi terpublikasi',
                'indikator' => [
                    ['nama' => '% mahasiswa penerima beasiswa/bantuan', 'satuan' => '%', 'tipe_satuan' => 'persentase', 'target' => 10],
                ],
            ],
            [
                'a' => 'Kepala Biro Keuangan',
                'b' => 'mengelola',
                'c' => 'anggaran berbasis Standar–Indikator–Program Kerja melalui e-budget dengan SOP penerimaan dan alokasi',
                'd' => 'sehingga 100% mata anggaran RKAT terhubung ke indikator standar mutu dan realisasi anggaran ≥85%',
                'indikator' => [
                    ['nama' => '% mata anggaran RKAT terhubung ke indikator standar mutu', 'satuan' => '%', 'tipe_satuan' => 'persentase', 'target' => 100],
                    ['nama' => '% realisasi anggaran', 'satuan' => '%', 'tipe_satuan' => 'persentase', 'target' => 85],
                ],
            ],
            [
                'a' => 'Ketua YTC bersama Rektor dan Kepala Biro Keuangan',
                'b' => 'memastikan',
                'c' => 'laporan keuangan Yayasan diaudit Kantor Akuntan Publik dan ikhtisarnya dipublikasikan',
                'd' => 'setiap tahun dengan opini Wajar Tanpa Pengecualian',
                'indikator' => [
                    ['nama' => 'Opini audit laporan keuangan oleh Kantor Akuntan Publik (KAP)', 'satuan' => 'opini', 'target_teks' => 'Wajar Tanpa Pengecualian (WTP) setiap tahun'],
                    ['nama' => 'Publikasi ikhtisar laporan keuangan', 'satuan' => 'publikasi', 'jenis_capaian' => 'dokumen', 'tipe_satuan' => 'dokumen', 'target_teks' => 'Ikhtisar laporan keuangan dipublikasikan setiap tahun'],
                ],
            ],
        ];
    }

    private function dataSdm(): array
    {
        return [
            [
                'a' => 'Wakil Rektor 2 melalui Kepala Biro SDM',
                'b' => 'menetapkan, melaksanakan, dan mengevaluasi',
                'c' => 'Renstra Pengembangan SDM 2025–2029 beserta Juknis internal pengembangan profesi dan karier dosen yang mengacu Kepmendiktisaintek 39/M/KEP/2026',
                'd' => 'sehingga 100% dosen tetap memenuhi kualifikasi sesuai jenjang yang diampu dan laporan evaluasi Renstra SDM terbit setiap tahun',
                'indikator' => [
                    ['nama' => '% dosen tetap memenuhi kualifikasi jenjang', 'satuan' => '%', 'tipe_satuan' => 'persentase', 'target' => 100],
                    ['nama' => 'Laporan evaluasi Renstra SDM', 'satuan' => 'laporan/tahun', 'tipe_satuan' => 'angka', 'target' => 1],
                    ['nama' => 'Juknis karier dosen', 'satuan' => 'dokumen', 'jenis_capaian' => 'dokumen', 'tipe_satuan' => 'dokumen', 'target_teks' => 'Juknis karier dosen ditetapkan SK Rektor'],
                ],
            ],
            [
                'a' => 'Kepala Biro SDM',
                'b' => 'memastikan',
                'c' => 'setiap unit layanan memiliki tenaga kependidikan dengan kompetensi sesuai uraian jabatan',
                'd' => 'sehingga ≥75% dosen dan tendik bersertifikat kompetensi pada 2029 (60% pada 2026) dan kepuasan layanan tendik ≥80% responden puas',
                'indikator' => [
                    ['nama' => '% dosen & tenaga kependidikan bersertifikat kompetensi', 'satuan' => '%', 'tipe_satuan' => 'persentase', 'target_teks' => '≥60% (2026) → ≥75% (2029)'],
                    ['nama' => '% responden puas terhadap layanan tenaga kependidikan', 'satuan' => '%', 'tipe_satuan' => 'persentase', 'target' => 80],
                ],
            ],
            [
                'a' => 'Kepala Biro SDM',
                'b' => 'melaksanakan',
                'c' => 'rekrutmen dengan kriteria terpublikasi dan program pengembangan kompetensi termasuk kemampuan bahasa Inggris',
                'd' => 'sehingga 100% rekrutmen terdokumentasi sesuai kriteria dan ≥25% (2026) → ≥35% (2029) dosen memiliki skor TOEFL minimal 450',
                'indikator' => [
                    ['nama' => '% rekrutmen terdokumentasi sesuai kriteria', 'satuan' => '%', 'tipe_satuan' => 'persentase', 'target' => 100],
                    ['nama' => '% dosen dengan skor TOEFL ≥450', 'satuan' => '%', 'tipe_satuan' => 'persentase', 'target_teks' => '≥25% (2026) → ≥35% (2029)'],
                ],
            ],
        ];
    }

    private function dataUmu(): array
    {
        return [
            [
                'a' => 'Kepala Biro Umum',
                'b' => 'menetapkan dan menerapkan',
                'c' => 'kebijakan dan SOP K3 kampus yang mencakup lima unsur (a. keamanan/keselamatan/kesehatan; b. pencegahan & pemadam kebakaran, tanggap darurat bencana; c. pengelolaan sampah & limbah B3; d. fasilitas standar kesehatan kerja; e. kampus bebas NAPZA)',
                'd' => 'sehingga 5/5 unsur terimplementasi, simulasi tanggap darurat terlaksana minimal 1 kali per tahun, dan 0 kejadian K3 berat',
                'indikator' => [
                    ['nama' => 'Unsur K3 terimplementasi', 'satuan' => 'unsur', 'tipe_satuan' => 'angka', 'target_teks' => '5 dari 5 unsur'],
                    ['nama' => 'Frekuensi simulasi tanggap darurat', 'satuan' => 'kali/tahun', 'tipe_satuan' => 'angka', 'target' => 1],
                    ['nama' => 'Jumlah kejadian K3 berat', 'satuan' => 'kejadian', 'tipe_satuan' => 'angka', 'jenis_target' => 'max', 'target' => 0],
                ],
            ],
            [
                'a' => 'Kepala Biro Umum',
                'b' => 'mengevaluasi',
                'c' => 'kinerja penyedia eksternal berdasarkan kriteria seleksi dan pemantauan yang ditetapkan',
                'd' => 'sehingga 100% penyedia eksternal utama dievaluasi minimal 1 kali per tahun dan hasilnya menjadi masukan RTM',
                'indikator' => [
                    ['nama' => '% penyedia eksternal utama yang dievaluasi tahunan', 'satuan' => '%', 'tipe_satuan' => 'persentase', 'target' => 100],
                ],
            ],
        ];
    }

    private function dataIt(): array
    {
        return [
            [
                'a' => 'Kepala Biro TSI',
                'b' => 'mengembangkan dan mengintegrasikan',
                'c' => 'sistem informasi akademik, LMS, dan sistem pendukung (SMILE, SPMB, HRIS, finance, GA, library, LPPM, CDC, SPMI)',
                'd' => 'sehingga ≥80% proses bisnis terdigitalisasi pada 2026 dan 100% pada 2029, ketersediaan layanan (uptime) ≥99%, dan skor kepuasan LMS ≥3,6 (2026) → ≥4,0 (2029)',
                'indikator' => [
                    ['nama' => '% proses bisnis terdigitalisasi', 'satuan' => '%', 'tipe_satuan' => 'persentase', 'target_teks' => '≥80% (2026) → 100% (2029)'],
                    ['nama' => 'Uptime layanan inti', 'satuan' => '%', 'tipe_satuan' => 'persentase', 'target' => 99],
                    ['nama' => 'Skor kepuasan LMS', 'satuan' => 'skor (1–5)', 'tipe_satuan' => 'angka', 'target_teks' => '≥3,6 (2026) → ≥4,0 (2029)'],
                ],
            ],
            [
                'a' => 'Kepala Biro TSI',
                'b' => 'menetapkan dan menjalankan',
                'c' => 'Kebijakan Tata Kelola Data & Rencana Induk TIK 2025–2029 yang mencakup data kemahasiswaan, akademik, SDM, dan keuangan',
                'd' => 'sehingga kebijakan ditetapkan SK Rektor dan ≥80% program Rencana Induk TIK terealisasi setiap tahun',
                'indikator' => [
                    ['nama' => 'Status Kebijakan Tata Kelola Data & Rencana Induk TIK', 'satuan' => 'dokumen', 'jenis_capaian' => 'dokumen', 'tipe_satuan' => 'dokumen', 'target_teks' => 'Kebijakan Tata Kelola Data & Rencana Induk TIK ditetapkan SK Rektor'],
                    ['nama' => '% realisasi program Rencana Induk TIK', 'satuan' => '%/tahun', 'tipe_satuan' => 'persentase', 'target' => 80],
                ],
            ],
            [
                'a' => 'Kepala Biro TSI',
                'b' => 'menetapkan dan menjalankan',
                'c' => 'kebijakan perlindungan data pembelajar yang mengatur jenis data, hak akses, pembagian ke pihak ketiga dengan persetujuan, masa retensi, dan hak mahasiswa memperbarui datanya',
                'd' => 'sehingga 100% sistem yang menyimpan data mahasiswa menerapkan hak akses berbasis peran dan 0 insiden kebocoran data',
                'indikator' => [
                    ['nama' => '% sistem dengan hak akses berbasis peran', 'satuan' => '%', 'tipe_satuan' => 'persentase', 'target' => 100],
                    ['nama' => 'Jumlah insiden kebocoran data', 'satuan' => 'insiden', 'tipe_satuan' => 'angka', 'jenis_target' => 'max', 'target' => 0],
                ],
            ],
        ];
    }

    private function dataMhs(): array
    {
        return [
            [
                'a' => 'Kepala Bagian Kemahasiswaan bersama Unit Matrikulasi',
                'b' => 'menyelenggarakan',
                'c' => 'PKKMB dan program matrikulasi yang memuat empat aspek IAPT dan nilai T.A.Z.K.I.A',
                'd' => 'sehingga 100% mahasiswa baru mengikuti PKKMB, 4/4 aspek tercakup, dan hasil monev ditindaklanjuti',
                'indikator' => [
                    ['nama' => '% mahasiswa baru mengikuti PKKMB', 'satuan' => '%', 'tipe_satuan' => 'persentase', 'target' => 100],
                    ['nama' => 'Aspek IAPT tercakup dalam PKKMB/matrikulasi', 'satuan' => 'aspek', 'tipe_satuan' => 'angka', 'target_teks' => '4 dari 4 aspek'],
                ],
            ],
            [
                'a' => 'Kepala Bagian Kemahasiswaan',
                'b' => 'menyediakan',
                'c' => 'lima layanan mahasiswa (a. administrasi akademik; b. bimbingan konseling; c. kesehatan; d. keperluan dasar mahasiswa berkebutuhan khusus; e. layanan MBKM) dengan standar waktu layanan',
                'd' => 'sehingga 5/5 layanan tersedia dan ≥80% mahasiswa puas pada survei tahunan',
                'indikator' => [
                    ['nama' => 'Layanan mahasiswa tersedia', 'satuan' => 'layanan', 'tipe_satuan' => 'angka', 'target_teks' => '5 dari 5 layanan'],
                    ['nama' => '% mahasiswa puas pada survei tahunan', 'satuan' => '%', 'tipe_satuan' => 'persentase', 'target' => 80],
                ],
            ],
        ];
    }
}
