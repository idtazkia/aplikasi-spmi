<?php

namespace Database\Seeders;

use App\Models\StandarMutu;
use Illuminate\Database\Seeder;

/**
 * Mengisi StandarMutu.pernyataan_standar dengan kalimat pembuka RATIONALE (bagian 2)
 * dari dokumen Standar Mutu Tazkia (Rev.0, 22 Nov 2025) — menggantikan ringkasan placeholder.
 * Hanya 17 standar TAZ (yang ada di PDF). Idempotent.
 */
class StandarRationaleSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->data() as $kode => $teks) {
            StandarMutu::where('kode', $kode)->update(['pernyataan_standar' => $teks]);
        }
        $this->command?->info('Rationale (pernyataan_standar) 17 standar TAZ terisi dari PDF.');
    }

    private function data(): array
    {
        return [
            'TAZ-PDK.SM.01' => 'Standar Luaran Pendidikan Universitas Islam Tazkia disusun sebagai standar induk dalam Sistem Penjaminan Mutu Internal untuk menjamin bahwa lulusan memiliki kesatuan kompetensi sikap, pengetahuan, dan keterampilan yang selaras dengan visi keilmuan dan nilai- nilai keislaman universitas, serta memenuhi ketentuan …',
            'TAZ-PDK.SM.02' => 'Untuk wewujudkan lulusan yang kompeten, memiliki ilmu pengetahuan, sikap dan keterampilan yang memadai untuk menjadi calon akademisi, pengusaha, pengembang masyarakat dan profesional diperlukan proses pembelajaran yang berkualitas.',
            'TAZ-PDK.SM.03' => 'Standar Isi Pembelajaran disusun untuk menjamin bahwa materi pembelajaran pada setiap program studi di Universitas Islam Tazkia memiliki kedalaman, keluasan, dan relevansi yang memadai guna mencapai Capaian Pembelajaran Lulusan (CPL).',
            'TAZ-PDK.SM.04' => 'Standar Validasi dan Pelaporan PDDikti di Universitas Islam Tazkia disusun sebagai landasan dalam menjamin akurasi, ketepatan waktu, dan keterandalan data penyelenggaraan pendidikan tinggi yang dilaporkan secara nasional.',
            'TAZ-PNL.SM.01' => 'Sebagaimana tercantum dalam Misi Universitas Islam Tazkia, diantaranya disebutkan mengembangakan dan menyebarluaskan pengetahuan di bidang ekonomi, manajemen, dan keuangan Islam berdasarkan nilai – nilai Tazkia, maka Lembaga Penelitian dan Pengabdian Masysrakat (LPPM) dibentuk untuk mengelola, mengkoordinasikan …',
            'TAZ-PNL.SM.02' => 'Sebagaimana tercantum dalam Misi Universitas Islam Tazkia, diantaranya disebutkan mengembangakan dan menyebarluaskan pengetahuan di bidang ekonomi, manajemen, dan keuangan Islam berdasarkan nilai – nilai Tazkia, maka Lembaga Penelitian dan Pengabdian Masysrakat (LPPM) dibentuk untuk mengelola, mengkoordinasikan …',
            'TAZ-PNL.SM.03' => 'Standar isi penelitian merupakan kriteria minimal tentang kedalaman dan keluasan materi penelitian.',
            'TAZ-PKM.SM.01' => 'Sebagaimana tercantum dalam Misi Universitas Islam Tazkia, diantaranya disebutkan menghasilkan model–model pemberdayaan masyarakat yang islami, maka Lembaga Penelitian dan Pengabdian Masysrakat LPPM) dibentuk untuk mengelola, mengkoordinasikan, memfasilitasi, menyediakan pendanaan serta sarana prasarana yang memadai …',
            'TAZ-PKM.SM.02' => 'Pengabdian masyarakat merupakan bagian penting dari fungsi dan peran perguruan tinggi kepada masyarakat.',
            'TAZ-PKM.SM.03' => 'Standar masukan pengabdian kepada masyarakat merupakan kriteria minimal mengenai akses terhadap sarana, prasarana, pembiayaan, penugasan dosen, dan penggunaan teknologi informasi dan komunikasi berdasarkan misi perguruan tinggi sesuai Peraturan Menteri Pendidikan Tinggi, Sains, dan Teknologi Republik Indonesia nomor …',
            'TAZ-TPK.SM.01' => 'Tata pamong Universitas Islam Tazkia merupakan sistem pengelolaan institusi yang mencerminkan prinsip good university governance, yaitu transparansi, akuntabilitas, tanggung jawab, independensi, dan keadilan, dalam rangka menjamin penyelenggaraan tridharma perguruan tinggi yang bermutu.',
            'TAZ-TPK.SM.02' => 'Standar Tata Kelola di Universitas Islam Tazkia disusun sebagai landasan dalam mewujudkan penyelenggaraan pendidikan tinggi yang efektif, akuntabel, dan berorientasi pada mutu.',
            'TAZ-VMT.SM.01' => 'Visi Universitas Islam Tazkia merupakan arah strategis jangka panjang yang menjadi cita-cita dan kondisi ideal yang ingin dicapai oleh institusi dalam penyelenggaraan tridharma perguruan tinggi.',
            'TAZ-SPM.SM.01' => 'Sistem Penjaminan Mutu Internal (SPMI) di Universitas Islam Tazkia merupakan suatu sistem yang dirancang secara sistematis, terencana, dan berkelanjutan untuk menjamin serta meningkatkan mutu pendidikan tinggi melalui penyelenggaraan tridharma perguruan tinggi, yang meliputi pendidikan, penelitian, dan pengabdian …',
            'TAZ-HUM.SM.01' => 'Standar Kerjasama di Universitas Islam Tazkia disusun sebagai pedoman dalam merencanakan, melaksanakan, mengevaluasi, dan mengembangkan kemitraan strategis dengan berbagai pihak, baik di tingkat nasional maupun internasional.',
            'TAZ-HUM.SM.02' => 'Standar Pemasaran di Universitas Islam Tazkia disusun sebagai pedoman dalam merencanakan, melaksanakan, dan mengevaluasi strategi promosi serta rekrutmen mahasiswa baru secara sistematis, terarah, dan berkelanjutan.',
            'TAZ-HUM.SM.03' => 'Standar Penerimaan Mahasiswa Baru di Universitas Islam Tazkia disusun sebagai landasan strategis dalam menjamin mutu input pendidikan tinggi yang berkualitas, terukur, dan berkelanjutan.',
        ];
    }
}
