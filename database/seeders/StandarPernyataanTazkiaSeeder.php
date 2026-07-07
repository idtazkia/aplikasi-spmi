<?php

namespace Database\Seeders;

use App\Models\StandarMutu;
use App\Models\StandarPernyataan;
use Illuminate\Database\Seeder;

/**
 * Stage 2 — detail bagian-5 (Pernyataan Standar + Indikator + Satuan + Target + Strategi)
 * dokumen Standar Mutu Tazkia (Rev.0, 22 Nov 2025), per-standar.
 * Pemetaan ABCD: audience=subjek, behavior=pernyataan, competence=indikator(+satuan), degree=target.
 * Strategi diagregasi ke StandarMutu.strategi_pencapaian. Idempotent (hapus-isi-ulang per standar).
 */
class StandarPernyataanTazkiaSeeder extends Seeder
{
    public function run(): void
    {
        // ===== TAZ-PDK.SM.01 — Standar Luaran Pendidikan (8 pernyataan) =====
        $this->seedStandar('TAZ-PDK.SM.01', [
            ['Dekan dan KPS masing-masing fakultas', 'memiliki rumusan kompetensi lulusan yang mengacu pada deskripsi capaian kompetensi lulusan sesuai KKNI, yang telah ditetapkan mencakup aspek sikap, pengetahuan, dan keterampilan umum dan keterampilan khusus yang dinyatakan dalam rumusan Capaian Pembelajaran (CP). Capaian Pembelajaran yang dimaksud tersebut terdiri dari: a. Capaian pembelajaran tingkat program studi. b. Capaian pembelajaran untuk masing-masing mata kuliah.', 'Adanya rumusan capaian pembelajaran tingkat fakultas yang selaras dengan rumusan KKNI pada tingkat program studi dan di setiap masing- masing matakuliah. (Satuan: Tabel rumusan kompetensi lulusan sesuai KKNI)', 'Tersedia dokumen rumusan capaian pembelajaran tingkat fakultas yang selaras dengan rumusan KKNI pada tingkat program studi dan di setiap masing- masing matakuliah.'],
            ['Wakil Rektor Bidang Akademik beserta dekan dan KPS', 'memastikan bahwa Standar Kompetensi Lulusan Universitas Tazkia digunakan sebagai acuan utama perumusan dan pengembangan pada standar lainnya.', 'Adanya Standar Luaran Pendidikan yang gunakan sebagai acuan utama perumusan dan pengembangan pada standar lainnya. (Satuan: Dokumen Standar Luaran Pendidikan.)', 'Memiliki dokumen Standar Luaran Pendidikan yang digunakan sebagai acuan utama perumusan dan pengembangan pada standar lainnya.'],
            ['Dekan dan KPS sesuai lingkupnya', 'memastikan CP lulusan untuk seluruh prodi selain diperoleh melalui proses pembelajaran, juga melalui pengalaman kerja mahasiswa, dan/atau penelitian dan/atau pengabdian kepada masyarakat yang terkait pembelajaran, yang terkandung dalam struktur kurikulum. Pengalaman kerja mahasiswa yang dimaksudkan adalah: a. Pengalaman menjalankan magang/Praktik Kerja Lapangan/pencarian data skripsi bagi mahasiswa program studi sarjana; dan b. Pengalaman magang/Praktik Kerja Lapangan/pencarian data dan informasi skripsi/tesis/disertasi dan final project.', 'Adanya dokumen kurikulum yang memuat proses pembelajaran diperoleh selain dari kuliah (Satuan: Dokumen Kurikulum)', 'Memiliki dokumen kurikulum yang memuat proses pembelajaran diperoleh selain dari kuliah (Standar MBKM)'],
            ['Dekan dan KPS sesuai lingkupnya', 'memastikan bahwa dalam perumusan kompetensi lulusan dan CP program studi harus melibatkan dosen, serta pemangku kepentingan internal dan eksternal yang relevan, sesuai Prosedur Penyusunan, Pengembangan, dan Pemutakhiran Kurikulum, serta Buku Pedoman Penyusunan, Pengembangan dan Pemutakhiran Kurikulum Universitas Tazkia.', 'Adanya prosedur penyusunan dokumen kurikulum yang memuat capaian pembelajaran lulusan (Satuan: Dokumen pedoman kurikulum)', 'Tersedia buku pedoman kurikulum program studi yang memuat capaian pembelajaran'],
            ['Dekan dan KPS', 'merumuskan profil dan capaian pembelajaran lulusan yang sesuai dengan visi, misi dan memiliki daya saing nasional dan internasional.', 'Adanya rumusan kompetensi lulusan yang memiliki daya saing internasional (Satuan: Dokumen rumusan kompetensi lulusan)', 'Memiliki target capaian kompetensi lulusan yang berdaya saing internasional.'],
            ['Wakil Rektor Bidang Akademik, Dekan, dan KPS sesuai lingkupnya', 'memastikan adanya kegiatan yang terintegrasi yang direncanakan dan dilaksanakan untuk mendukung pencapaian kompetensi lulusan, terutama pada aspek sikap dan keterampilan umum yang akan dimuat dalam Surat Keterangan Pendamping Ijazah (SKPI), sebelum kurikulum baru pada setiap program studi disahkan senat fakultas dan diberlakukan', 'Adanya dokumen rencana strategis yang memuat strategi untuk mencapai kompetensi lulusan Universitas Tazkia (Satuan: Dokumen rencana strategis)', 'Terdapat dokumen rencana strategis yang memuat strategi untuk mencapai kompetensi lulusan Universitas Tazkia.'],
            ['Wakil Rektor Bidang Akademik, Dekan, KPS, Kepala Biro/Bagian Akademik, dan Kepala IT sesuai lingkupnya', 'memastikan bahwa CP lulusan tercantum secara naratif dalam Surat Keterangan Pendamping Ijazah (SKPI) yang diterbitkan bersamaan dengan Ijazah dan Transkrip Akademik.', 'Adanya rumusan Capaian Pembelajaran tercantum dalam dokumen SKPI (Satuan: Dokumen SKPI)', 'Memiliki rumusan Capaian Pembelajaran tercantum dalam dokumen SKPI'],
            ['Wakil Rektor Bidang Akademik, Dekan, KPS, dan Kepala Biro/Bagian Akademik sesuai lingkupnya masing-masing', 'menjamin tiap lulusan memiliki Sertifikat Kompetensi sesuai bidang ilmunya yang dimuat dalam SKPI.', 'Adanya SKPI yang diterima oleh setiap lulusan (Satuan: Dokumen SKPI)', 'Memiliki dokumen SKPI'],
        ], '1) Melakukan kajian dan sosialisasi berbagai regulasi yang terkait dengan Standar Nasional Pendidikan Tinggi (SN-Dikti), Kerangka Kualifikasi Nasional Indonesia, dan Standar Luaran Pendidikan, serta memantau perubahannya secara berkala. 2) Meningkatkan pemahaman pimpinan pada tingkat universitas, fakultas, dan program studi, serta dosen terhadap visi, misi, dan tujuan universitas, Fakultas, dan Program Studi sehingga mereka mampu merefleksikan dan mengimplementasikan ke dalam rumusan kompetensi mahasiswa. 3) Meningkatkan pemahaman pimpinan pada tingkat universitas, fakultas, dan program studi, serta dosen terhadap visi, misi, dan tujuan universitas, Fakultas, dan Program Studi sehingga mereka mampu merefleksikan dan mengimplementasikan ke dalam rumusan kompetensi mahasiswa. 4) 1) Memfasilitasi pimpinan fakultas, prodi, dan dosen aktif dalam asosiasi profesi. 2) Membina hubungan dengan pemerintah, dunia usaha, industri, dan kelompok ahli. 3) Mengundang narasumber luar kampus dan menyelenggarakan workshop/seminar. 5) 1) Peningkatan pemahaman visi, misi, dan tujuan. 2) Studi banding dan benchmarking ke perguruan tinggi lain. 6) Mengundang narasumber dan menyelenggarakan workshop/seminar penyusunan kompetensi lulusan dan kurikulum. 7) 1) Kajian dan sosialisasi regulasi SKPI dan Standar Luaran Pendidikan. 2) Workshop dan diseminasi penyusunan SKPI. 8) Menjajagi kerjasama dengan asosiasi profesi untuk penerbitan Sertifikat Kompetensi.');
    }

    /** @param array<int,array{0:string,1:string,2:string,3:string}> $rows  [audience, behavior, competence, degree] */
    private function seedStandar(string $kode, array $rows, ?string $strategi = null): void
    {
        $standar = StandarMutu::where('kode', $kode)->first();
        if (! $standar) {
            $this->command?->warn("Standar {$kode} tidak ditemukan, dilewati.");
            return;
        }
        $standar->pernyataans()->delete();
        foreach ($rows as $i => [$aud, $beh, $comp, $deg]) {
            StandarPernyataan::create([
                'standar_mutu_id' => $standar->id,
                'urutan'          => $i + 1,
                'audience'        => $aud,
                'behavior'        => $beh,
                'competence'      => $comp,
                'degree'          => $deg,
            ]);
        }
        if ($strategi !== null) {
            $standar->update(['strategi_pencapaian' => $strategi]);
        }
    }
}
