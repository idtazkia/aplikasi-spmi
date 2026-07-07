<?php

namespace Database\Seeders;

use App\Models\StandarMutu;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Impor katalog Standar Mutu resmi Universitas Islam Tazkia
 * (Dok. "25- Standar Mutu Universitas Tazkia", Revisi 0, 22 November 2025)
 * berbasis kerangka Permendiktisaintek No. 39 Tahun 2025 (Luaran–Proses–Masukan)
 * + standar tata kelola & pendukung (Tata Pamong/Kelola, VMT, SPMI, Humas).
 *
 * Idempotent: updateOrCreate berdasarkan `nama` agar standar lama yang sudah
 * tertaut (sasaran mutu / mapping akreditasi) ikut diperkaya (kode resmi + metadata)
 * tanpa membuat duplikat, sementara standar baru ditambahkan.
 *
 * Tahap ini mengisi HEADER standar (kode, kategori, kelompok, sub_kelompok,
 * deskripsi/rationale, dokumen acuan). Detail Pernyataan Standar + Indikator
 * (bagian 5 dokumen) diisi pada seeder lanjutan per-standar.
 */
class StandarMutuTazkiaSeeder extends Seeder
{
    public function run(): void
    {
        $unitId = UnitKerja::where('tipe_unit', 'universitas')->value('id') ?? UnitKerja::min('id');
        $createdBy = User::where('email', 'admin@tazkia.ac.id')->value('id') ?? User::min('id');
        $acuanTridharma = 'Permendiktisaintek No. 39 Tahun 2025';

        // [kode, nama, kategori, kelompok, sub_kelompok, dokumen_acuan, deskripsi]
        $standar = [
            // ===== PENDIDIKAN (PDK) — SN-Dikti, Permendiktisaintek 39/2025 =====
            ['TAZ-PDK.SM.01', 'Standar Luaran Pendidikan', 'sn_dikti', 'pendidikan', 'luaran', $acuanTridharma,
                'Standar induk SPMI yang menjamin lulusan memiliki kesatuan kompetensi sikap, pengetahuan, dan keterampilan (capaian pembelajaran lulusan) yang selaras dengan visi keilmuan dan nilai keislaman, berbasis OBE dan KKNI.'],
            ['TAZ-PDK.SM.02', 'Standar Proses Pendidikan', 'sn_dikti', 'pendidikan', 'proses', $acuanTridharma,
                'Kriteria minimal pelaksanaan pembelajaran (karakteristik, perencanaan/RPS, pelaksanaan, dan beban belajar) agar interaktif, holistik, dan berpusat pada mahasiswa untuk mencapai capaian pembelajaran.'],
            ['TAZ-PDK.SM.03', 'Standar Masukan Pendidikan', 'sn_dikti', 'pendidikan', 'masukan', $acuanTridharma,
                'Kriteria minimal masukan pendidikan: isi/kurikulum, dosen dan tenaga kependidikan, serta sarana-prasarana dan pembiayaan pembelajaran.'],
            ['TAZ-PDK.SM.04', 'Standar Validasi dan Pelaporan PDDikti', 'sn_dikti', 'pendidikan', 'validasi', $acuanTridharma,
                'Menjamin keabsahan, kelengkapan, dan ketepatan waktu validasi serta pelaporan data akademik ke Pangkalan Data Pendidikan Tinggi (PDDikti).'],

            // ===== PENELITIAN (PNL) — SN-Dikti =====
            ['TAZ-PNL.SM.01', 'Standar Luaran Penelitian', 'sn_dikti', 'penelitian', 'luaran', $acuanTridharma,
                'Kriteria minimal hasil penelitian dosen dan mahasiswa (dasar/terapan), publikasi, sitasi, dan keterlibatan mahasiswa yang bermanfaat, mutakhir, dan layak dipublikasikan.'],
            ['TAZ-PNL.SM.02', 'Standar Proses Penelitian', 'sn_dikti', 'penelitian', 'proses', $acuanTridharma,
                'Kriteria minimal perencanaan, pelaksanaan, dan pengelolaan penelitian melalui siklus penjaminan mutu (PPEPP) termasuk pengukuran kepuasan peneliti dan mitra.'],
            ['TAZ-PNL.SM.03', 'Standar Masukan Penelitian', 'sn_dikti', 'penelitian', 'masukan', $acuanTridharma,
                'Kriteria minimal isi/relevansi (peta jalan), penilaian (SOP kelayakan proposal), peneliti, serta sarana-prasarana dan pendanaan penelitian.'],

            // ===== PENGABDIAN KEPADA MASYARAKAT (PKM) — SN-Dikti =====
            ['TAZ-PKM.SM.01', 'Standar Luaran Pengabdian kepada Masyarakat', 'sn_dikti', 'pkm', 'luaran', $acuanTridharma,
                'Kriteria minimal hasil PkM dosen dan mahasiswa, publikasi, dan keterlibatan mahasiswa yang bermanfaat, mutakhir, dan layak dipublikasikan.'],
            ['TAZ-PKM.SM.02', 'Standar Proses Pengabdian kepada Masyarakat', 'sn_dikti', 'pkm', 'proses', $acuanTridharma,
                'Kriteria minimal perencanaan, pelaksanaan, dan pengelolaan PkM melalui siklus penjaminan mutu (PPEPP) termasuk pengukuran kepuasan pelaksana dan mitra.'],
            ['TAZ-PKM.SM.03', 'Standar Masukan Pengabdian kepada Masyarakat', 'sn_dikti', 'pkm', 'masukan', $acuanTridharma,
                'Kriteria minimal isi/relevansi (peta jalan), penilaian (SOP kelayakan proposal), pelaksana, serta sarana-prasarana dan pendanaan PkM.'],

            // ===== TATA PAMONG & TATA KELOLA (TPK) — Tambahan PT =====
            ['TAZ-TPK.SM.01', 'Standar Tata Pamong', 'tambahan_pt', 'tata_pamong', 'tata_pamong', 'Statuta & Renstra Universitas Islam Tazkia',
                'Acuan struktur organisasi, mekanisme, dan praktik tata pamong (kredibel, transparan, akuntabel, bertanggung jawab, dan adil) beserta kepemimpinan operasional, organisasional, dan publik.'],
            ['TAZ-TPK.SM.02', 'Standar Tata Kelola', 'tambahan_pt', 'tata_pamong', 'tata_kelola', 'Statuta & Renstra Universitas Islam Tazkia',
                'Landasan pengelolaan fungsional dan operasional (perencanaan, pengorganisasian, pelaksanaan, dan pengendalian) yang efektif dan efisien di seluruh unit.'],

            // ===== VISI MISI (VMT) — Tambahan PT =====
            ['TAZ-VMT.SM.01', 'Standar Visi Misi', 'tambahan_pt', 'tata_pamong', 'visi_misi', 'Statuta Universitas Islam Tazkia',
                'Menjamin penyusunan, sosialisasi, implementasi, dan evaluasi Visi, Misi, Tujuan, dan Strategi (VMTS) yang melibatkan pemangku kepentingan internal dan eksternal.'],

            // ===== SPMI (SPM) — Tambahan PT =====
            ['TAZ-SPM.SM.01', 'Standar SPMI', 'tambahan_pt', 'tata_pamong', 'spmi', 'Permendiktisaintek No. 39 Tahun 2025',
                'Menjamin keberadaan unit penjaminan mutu, kelengkapan dokumen SPMI (kebijakan, manual, standar, formulir), keterlaksanaan siklus PPEPP, serta external benchmarking.'],

            // ===== HUMAS (HUM) — Tambahan PT =====
            ['TAZ-HUM.SM.01', 'Standar Kerjasama', 'tambahan_pt', 'kerjasama', 'kerjasama', 'Renstra Universitas Islam Tazkia',
                'Menjamin kerjasama bidang pendidikan, penelitian, dan PkM yang bermanfaat, meningkatkan kinerja tridharma, serta memberi kepuasan dan keberlanjutan bagi mitra.'],
            ['TAZ-HUM.SM.02', 'Standar Pemasaran', 'tambahan_pt', 'lainnya', 'pemasaran', 'Renstra Universitas Islam Tazkia',
                'Pedoman perencanaan dan pelaksanaan pemasaran/branding institusi untuk meningkatkan citra, jangkauan, dan minat calon mahasiswa.'],
            ['TAZ-HUM.SM.03', 'Standar Penerimaan Mahasiswa Baru', 'tambahan_pt', 'mahasiswa', 'pmb', 'Renstra Universitas Islam Tazkia',
                'Pedoman sistem rekrutmen dan seleksi penerimaan mahasiswa baru yang adil, transparan, dan akuntabel sesuai daya tampung dan mutu masukan.'],
        ];

        $urutan = 1;
        foreach ($standar as [$kode, $nama, $kategori, $kelompok, $sub, $acuan, $deskripsi]) {
            StandarMutu::updateOrCreate(
                ['nama' => $nama],
                [
                    'unit_kerja_id' => $unitId,
                    'kode'          => $kode,
                    'kategori'      => $kategori,
                    'kelompok'      => $kelompok,
                    'sub_kelompok'  => $sub,
                    'deskripsi'     => $deskripsi,
                    'dokumen_acuan' => $acuan,
                    'urutan'        => $urutan++,
                    'created_by'    => $createdBy,
                ]
            );
        }
    }
}
