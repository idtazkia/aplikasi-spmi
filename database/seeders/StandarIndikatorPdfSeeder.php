<?php

namespace Database\Seeders;

use App\Models\StandarIndikator;
use App\Models\StandarMutu;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Impor indikator pencapaian RESMI dari dokumen "Standar Mutu Universitas Tazkia" (Rev.0, 22 Nov 2025).
 * Sumber per standar: tabel "Pernyataan Isi Standar" (kolom Indikator/Target) ATAU bagian 7
 * "Indikator Pencapaian Standar" (daftar/ tabel Indikator Kinerja–Target), sesuai format tiap standar.
 *
 * Format baris: [nama, satuan, target, jenis?]
 *   - jenis 'dokumen'      → target = teks ketersediaan/kelengkapan (target_teks), target angka null.
 *   - jenis 'kuantitatif'  → target = angka; satuan diisi.
 *   - jenis tak diisi      → diklasifikasi otomatis dari teks target.
 *
 * Idempotent: indikator standar yang diimpor di sini dihapus lalu diisi ulang. Standar lain tak diubah.
 */
class StandarIndikatorPdfSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->data() as $kode => $indikators) {
            $s = StandarMutu::where('kode', $kode)->first();
            if (! $s) {
                continue;
            }

            StandarIndikator::where('standar_mutu_id', $s->id)->delete();

            foreach ($indikators as $i => $row) {
                $nama   = $row[0];
                $satuan = $row[1];
                $tgt    = $row[2];
                $jenis  = $row[3] ?? ($this->isDokumen((string) $tgt) ? 'dokumen' : 'kuantitatif');
                $jenisTarget = $row[4] ?? 'min'; // 'min' (≥, makin besar makin baik) | 'max' (≤, makin kecil makin baik)
                $dokumen = $jenis === 'dokumen';

                StandarIndikator::create([
                    'standar_mutu_id' => $s->id,
                    'kode'            => sprintf('%s-IK%02d', $s->kode, $i + 1),
                    'nama'            => Str::limit($nama, 250, ''),
                    'satuan'          => $satuan ? Str::limit($satuan, 50, '') : null,
                    'jenis_capaian'   => $jenis,
                    'target_teks'     => $dokumen ? $tgt : null,
                    'jenis_target'    => $jenisTarget,
                    'target'          => $dokumen ? null : (is_numeric($tgt) ? (float) $tgt : $this->parseAngka((string) $tgt)),
                    'frekuensi'       => 'tahunan',
                    'urutan'          => $i + 1,
                ]);
            }
        }

        $this->command?->info('Impor indikator PDF selesai. Total indikator: ' . StandarIndikator::count());
    }

    private function isDokumen(string $target): bool
    {
        $t = strtolower($target);
        $adaKunci = (bool) preg_match('/\b(tersedia|tersedianya|memiliki|terdapat|adanya|dokumen|tersusun|terselenggara|tercantum|disahkan|ditetapkan|ada )\b/', $t);
        $adaAngka = (bool) preg_match('/\d+\s*(%|persen|orang|hari|bulan|tahun|kali|judul|artikel)/', $t);
        return $adaKunci && ! $adaAngka;
    }

    private function parseAngka(string $target): ?float
    {
        if (preg_match('/(\d+(?:[.,]\d+)?)/', $target, $m)) {
            return (float) str_replace(',', '.', $m[1]);
        }
        return null;
    }

    private function data(): array
    {
        return [
            // ════════ TAZ-PDK.SM.01 — Luaran Pendidikan (tabel Pernyataan Isi Standar) ════════
            'TAZ-PDK.SM.01' => [
                ['Adanya rumusan capaian pembelajaran tingkat fakultas yang selaras dengan rumusan KKNI pada tingkat program studi dan di setiap mata kuliah', 'Tabel rumusan kompetensi lulusan', 'Tersedia dokumen rumusan capaian pembelajaran tingkat fakultas yang selaras dengan KKNI pada tingkat program studi dan di setiap mata kuliah.', 'dokumen'],
                ['Adanya Standar Luaran Pendidikan yang digunakan sebagai acuan utama perumusan dan pengembangan pada standar lainnya', 'Dokumen Standar Luaran Pendidikan', 'Memiliki dokumen Standar Luaran Pendidikan yang digunakan sebagai acuan utama perumusan dan pengembangan pada standar lainnya.', 'dokumen'],
                ['Adanya dokumen kurikulum yang memuat proses pembelajaran diperoleh selain dari kuliah (Standar MBKM)', 'Dokumen Kurikulum', 'Memiliki dokumen kurikulum yang memuat proses pembelajaran diperoleh selain dari kuliah (Standar MBKM).', 'dokumen'],
                ['Adanya prosedur penyusunan dokumen kurikulum yang memuat capaian pembelajaran lulusan', 'Dokumen pedoman kurikulum', 'Tersedia buku pedoman kurikulum program studi yang memuat capaian pembelajaran.', 'dokumen'],
                ['Adanya rumusan kompetensi lulusan yang memiliki daya saing internasional', 'Dokumen rumusan kompetensi', 'Memiliki target capaian kompetensi lulusan yang berdaya saing internasional.', 'dokumen'],
                ['Adanya dokumen rencana strategis yang memuat strategi untuk mencapai kompetensi lulusan Universitas Tazkia', 'Dokumen rencana strategis', 'Terdapat dokumen rencana strategis yang memuat strategi untuk mencapai kompetensi lulusan Universitas Tazkia.', 'dokumen'],
                ['Adanya rumusan Capaian Pembelajaran tercantum dalam dokumen SKPI', 'Dokumen SKPI', 'Memiliki rumusan Capaian Pembelajaran tercantum dalam dokumen SKPI.', 'dokumen'],
                ['Adanya SKPI yang diterima oleh setiap lulusan', 'Dokumen SKPI', 'Memiliki dokumen SKPI.', 'dokumen'],
            ],

            // ════════ TAZ-PDK.SM.02 — Proses Pendidikan (bagian 7, daftar indikator) ════════
            'TAZ-PDK.SM.02' => [
                ['Tingkat kehadiran mahasiswa dalam pembelajaran', '%', 80, 'kuantitatif'],
                ['Tingkat kelulusan mahasiswa dengan nilai A', '%', 85, 'kuantitatif'],
                ['Tingkat kehadiran dosen selama pembelajaran', '%', 100, 'kuantitatif'],
                ['Rata-rata IPS dan IPK mahasiswa', 'skala 4', 3.5, 'kuantitatif'],
                ['Adanya RPS yang menjelaskan secara spesifik penilaian pembelajaran dan diketahui seluruh peserta didik', 'Dokumen RPS', 'Tersedia RPS yang menjelaskan penilaian pembelajaran untuk seluruh mata kuliah.', 'dokumen'],
                ['Pengampu mata kuliah mengimplementasikan teknik, instrumen, mekanisme, dan prosedur penilaian sesuai RPS', 'Dokumen penilaian', 'Penilaian dilaksanakan sesuai teknik/instrumen/prosedur yang ditetapkan pada RPS.', 'dokumen'],
                ['IPK minimal lulusan program studi', 'skala 4', 2.75, 'kuantitatif'],
                ['Lulusan memiliki Nilai Mutu minimal C (kecuali maksimal 2 mata kuliah non-inti prodi)', 'Dokumen transkrip', 'Seluruh lulusan memiliki NM minimal C kecuali maksimal 2 mata kuliah non-inti.', 'dokumen'],
                ['Seluruh alumni mendapatkan Ijazah, Transkrip nilai, SKPI, dan gelar sesuai ketentuan', 'Dokumen Ijazah/Transkrip/SKPI', 'Seluruh alumni menerima Ijazah, Transkrip, SKPI, dan gelar sesuai PMA yang berlaku.', 'dokumen'],
                ['Tersedianya Kalender Akademik', 'Dokumen Kalender Akademik', 'Tersedia Kalender Akademik.', 'dokumen'],
                ['Tersusunnya jadwal perkuliahan sebelum perkuliahan dimulai', 'Dokumen jadwal perkuliahan', 'Jadwal perkuliahan tersusun dan tersedia sebelum perkuliahan dimulai.', 'dokumen'],
                ['Tingkat penyesuaian jadwal perkuliahan yang telah ditetapkan', '%', 0, 'kuantitatif', 'max'],
                ['Jumlah pertemuan perkuliahan per semester', 'pertemuan', 14, 'kuantitatif'],
                ['Terselenggaranya evaluasi pembelajaran pada tengah dan akhir semester dengan tertib', 'Dokumen evaluasi', 'Evaluasi pembelajaran tengah dan akhir semester terselenggara dengan baik dan tertib.', 'dokumen'],
                ['Berita Acara dan absensi perkuliahan masuk pada SIMAK sesuai jumlah pertemuan', 'SIMAK', 'Berita Acara dan absensi perkuliahan terinput pada SIMAK sesuai jumlah pertemuan.', 'dokumen'],
                ['Penerbitan nilai evaluasi mahasiswa pada aplikasi SIMAK paling lambat dua pekan setelah ujian', 'SIMAK', 'Nilai evaluasi terbit di SIMAK paling lambat dua pekan setelah ujian.', 'dokumen'],
                ['Pelaporan kegiatan pembelajaran mahasiswa pada PDDikti dan EMIS', 'Dokumen pelaporan', 'Kegiatan pembelajaran mahasiswa dilaporkan pada PDDikti (Kemdiktisaintek) dan EMIS (Kemenag).', 'dokumen'],
            ],

            // ════════ TAZ-PDK.SM.03 — Masukan Pendidikan (bagian 7) ════════
            'TAZ-PDK.SM.03' => [
                ['Kurikulum disusun sesuai visi, misi, tujuan, peraturan perundangan, dan kompetensi masing-masing program studi', 'Dokumen Kurikulum', 'Tersedia kurikulum yang sesuai visi-misi-tujuan, peraturan, dan kompetensi program studi.', 'dokumen'],
                ['Pelaksanaan kegiatan pembelajaran berjalan sesuai kalender akademik', 'Dokumen kalender akademik', 'Kegiatan pembelajaran terlaksana sesuai kalender akademik.', 'dokumen'],
                ['Tingkat efisiensi pelaksanaan program pembelajaran meningkat dan sesuai Visi-Misi Universitas', 'Dokumen evaluasi program', 'Efisiensi pelaksanaan program pembelajaran meningkat dan selaras Visi-Misi.', 'dokumen'],
                ['Lulusan memiliki kemampuan bersikap profesional dan bertanggung jawab secara etika', 'Capaian Pembelajaran', 'Lulusan menunjukkan sikap profesional dan tanggung jawab etika.', 'dokumen'],
                ['Lulusan memiliki kemampuan berpandangan luas untuk memahami dampak solusi dalam konteks sosial dan global', 'Capaian Pembelajaran', 'Lulusan mampu memahami dampak solusi dalam konteks sosial dan global.', 'dokumen'],
                ['Lulusan memiliki kemampuan mengenali kebutuhan dan belajar sepanjang hayat', 'Capaian Pembelajaran', 'Lulusan mampu mengenali kebutuhan dan belajar sepanjang hayat.', 'dokumen'],
                ['Waktu tunggu lulusan untuk diterima di dunia kerja', 'bulan', 3, 'kuantitatif', 'max'],
                ['Rasio dosen tetap terhadap mahasiswa', 'mhs/dosen', 30, 'kuantitatif', 'max'],
                ['Persentase dosen tetap bergelar Doktor (seluruh dosen tetap minimal S2)', '%', 5, 'kuantitatif'],
                ['Seluruh dosen memiliki jabatan fungsional minimal Asisten Ahli', 'Dokumen jabatan fungsional', 'Seluruh dosen memiliki jabatan fungsional minimal Asisten Ahli.', 'dokumen'],
                ['Seluruh perlengkapan ruang kelas dapat digunakan dalam kondisi baik', 'Daftar sarana', 'Seluruh perlengkapan ruang kelas dalam kondisi baik dan dapat digunakan.', 'dokumen'],
                ['Tersedianya daftar pengecekan perlengkapan kelas secara intensif', 'Dokumen checklist', 'Tersedia daftar pengecekan perlengkapan kelas yang dilakukan intensif.', 'dokumen'],
                ['Kebersihan lantai dan ruangan siap pada pukul 07.00 dan setelah pukul 17.00', 'Jadwal kebersihan', 'Lantai dan ruangan bersih dan siap pada pukul 07.00 serta setelah pukul 17.00.', 'dokumen'],
                ['Ketersediaan tempat sampah di setiap ruang kerja dan di luar ruang kelas', 'Daftar sarana', 'Tersedia tempat sampah di setiap ruang kerja dan di luar ruang kelas.', 'dokumen'],
                ['Tersedianya anggaran kebersihan yang memadai', 'Dokumen anggaran', 'Tersedia anggaran kebersihan yang memadai.', 'dokumen'],
                ['Tersedianya kebijakan mengenai mekanisme dan prosedur kebersihan', 'Dokumen kebijakan/SOP', 'Tersedia kebijakan dan SOP mekanisme/prosedur kebersihan.', 'dokumen'],
            ],

            // ════════ TAZ-PDK.SM.04 — Validasi & Pelaporan PDDikti (tabel, metode "Cek Dokumen") ════════
            'TAZ-PDK.SM.04' => [
                ['Melaporkan validitas data mahasiswa ke PDDikti setiap semester ganjil dan genap', 'Cek Dokumen', 'Setiap periode semester ganjil dan genap pelaporan validitas data mahasiswa ke PDDikti mencapai 100%.', 'dokumen'],
                ['Ketersediaan data mahasiswa valid dari bagian Keuangan untuk diteruskan ke Akademik', 'Cek Dokumen', 'Pada awal pertemuan ketiga perkuliahan tersedia data mahasiswa dengan status sudah melakukan pembayaran untuk diteruskan ke Akademik.', 'dokumen'],
                ['Ketersediaan status data mahasiswa (Aktif, Non-Aktif, Cuti) dari bagian Akademik', 'Cek Dokumen', 'Pada awal pertemuan keenam tersedia data mahasiswa yang sudah dan belum mengisi KRS beserta statusnya.', 'dokumen'],
                ['Finalisasi status data mahasiswa untuk ditetapkan Dekan dan Warek 1 Bidang Akademik', 'Cek Dokumen', 'Setiap awal semester Prodi menyediakan data final status mahasiswa untuk ditetapkan Dekan dan Warek 1.', 'dokumen'],
                ['Pelaporan Data Final oleh Operator PDDikti sesuai batas waktu', 'Cek Dokumen', 'Operator melaporkan data mahasiswa & status ke PDDikti; batas semester ganjil 15 April dan semester genap 15 Oktober.', 'dokumen'],
            ],

            // ════════ TAZ-PNL.SM.01 — Luaran Penelitian (bagian 7, semua kuantitatif) ════════
            'TAZ-PNL.SM.01' => [
                ['Jumlah artikel dipublikasikan dalam jurnal internasional (semua prodi)', 'artikel/tahun', 3, 'kuantitatif'],
                ['Jumlah artikel dipublikasikan dalam jurnal nasional terakreditasi/tidak terakreditasi (semua prodi)', 'artikel/tahun', 10, 'kuantitatif'],
                ['Hasil penelitian ditulis dalam buku ajar/buku teks yang dipublikasikan (semua prodi)', 'buku/tahun', 5, 'kuantitatif'],
                ['Jumlah pemakalah internasional (semua prodi)', 'pemakalah/tahun', 2, 'kuantitatif'],
                ['Jumlah pemakalah nasional (semua prodi)', 'pemakalah/tahun', 5, 'kuantitatif'],
                ['Jumlah pemakalah regional/lokal (semua prodi)', 'pemakalah/tahun', 10, 'kuantitatif'],
                ['Jumlah Hak Kekayaan Intelektual/Paten (semua prodi)', 'HKI/tahun', 2, 'kuantitatif'],
                ['Hasil penelitian mahasiswa yang memenuhi capaian pembelajaran lulusan', '%', 100, 'kuantitatif'],
                ['Hasil penelitian mahasiswa yang dipublikasikan pada jurnal ilmiah', '%', 100, 'kuantitatif'],
            ],

            // ════════ TAZ-PNL.SM.02 — Proses Penelitian (proses + contoh indikator pengelolaan) ════════
            'TAZ-PNL.SM.02' => [
                ['Pelaksanaan jadwal proposal penelitian dosen per semester', '%', 50, 'kuantitatif'],
                ['Setiap dosen melakukan penelitian per semester', 'kali/semester', 1, 'kuantitatif'],
                ['Jadwal penelitian mahasiswa dan dosen terlaksana per tahun', '%', 70, 'kuantitatif'],
                ['Dosen yang melakukan penelitian', '%', 80, 'kuantitatif'],
                ['Jumlah proposal penelitian yang diajukan dosen/peneliti/mahasiswa', 'proposal', null, 'kuantitatif'],
                ['Proporsi proposal penelitian yang disetujui', '%', null, 'kuantitatif'],
                ['Proporsi publikasi hasil penelitian dalam jurnal ilmiah bereputasi', '%', null, 'kuantitatif'],
                ['Peningkatan H-Index atau indeks sejenis', 'indeks', null, 'kuantitatif'],
                ['Proporsi keterlibatan mahasiswa dalam penelitian', '%', null, 'kuantitatif'],
                ['Jumlah kolaborasi penelitian dengan industri/lembaga eksternal', 'kolaborasi', null, 'kuantitatif'],
                ['Rata-rata waktu penyelesaian proyek penelitian', 'bulan', null, 'kuantitatif', 'max'],
                ['Proporsi dana penelitian yang digunakan sesuai rencana', '%', null, 'kuantitatif'],
                ['Jumlah presentasi hasil penelitian dalam konferensi ilmiah', 'presentasi', null, 'kuantitatif'],
                ['Partisipasi dalam kolaborasi penelitian internasional', 'kolaborasi', null, 'kuantitatif'],
                ['Jumlah penghargaan/pengakuan dalam penelitian', 'penghargaan', null, 'kuantitatif'],
                ['Proporsi penerapan rekomendasi penelitian dalam kebijakan/industri', '%', null, 'kuantitatif'],
                ['Dampak sosial atau industri dari hasil penelitian', 'Dokumen dampak', 'Terdapat bukti dampak positif hasil penelitian terhadap masyarakat/industri.', 'dokumen'],
                ['Tingkat kepuasan peneliti dan mahasiswa terhadap dukungan institusi (survei)', 'Dokumen survei', 'Tersedia hasil survei kepuasan peneliti & mahasiswa terhadap dukungan institusi.', 'dokumen'],
                ['Diversitas topik penelitian', 'Dokumen pemetaan topik', 'Tersedia pemetaan keragaman topik penelitian institusi.', 'dokumen'],
            ],

            // ════════ TAZ-PNL.SM.03 — Masukan Penelitian (isi/peneliti/sarana/pembiayaan) ════════
            'TAZ-PNL.SM.03' => [
                ['Tersedianya pedoman kedalaman dan keluasan isi penelitian (ditetapkan SK Rektor)', 'Dokumen pedoman', 'Tersedia pedoman kedalaman & keluasan isi penelitian yang ditetapkan via SK Rektor.', 'dokumen'],
                ['Kesesuaian topik penelitian dengan RIP dan prioritas nasional', 'Dokumen RIP', 'Topik penelitian sesuai RIP dan prioritas nasional.', 'dokumen'],
                ['Tersedianya pedoman etika penelitian', 'Dokumen pedoman etika', 'Tersedia pedoman etika penelitian.', 'dokumen'],
                ['Tersedianya template proposal dan laporan penelitian', 'Dokumen template', 'Tersedia template proposal dan laporan penelitian.', 'dokumen'],
                ['Penelitian dilaksanakan sesuai proposal', 'Dokumen laporan', 'Penelitian dilaksanakan sesuai proposal yang disetujui.', 'dokumen'],
                ['Ketepatan penulisan ilmiah sesuai konstruksi sistematika', 'Dokumen penelitian', 'Penulisan ilmiah tepat sesuai konstruksi sistematika.', 'dokumen'],
                ['Ketepatan pemilihan metodologi dan jenis penelitian', 'Dokumen penelitian', 'Pemilihan metodologi dan jenis penelitian tepat.', 'dokumen'],
                ['Ketepatan penggunaan alat penelitian sesuai fungsinya', 'Dokumen penelitian', 'Penggunaan alat penelitian tepat sesuai fungsi.', 'dokumen'],
                ['Ketepatan merujuk pustaka sesuai topik penelitian', 'Dokumen penelitian', 'Rujukan pustaka tepat sesuai topik penelitian.', 'dokumen'],
                ['Penelitian linier dengan bidang ilmu peneliti', 'Dokumen penelitian', 'Penelitian linier dengan bidang ilmu peneliti.', 'dokumen'],
                ['Kualitas dan kuantitas penelitian meningkat', 'Dokumen evaluasi', 'Kualitas dan kuantitas penelitian semakin meningkat.', 'dokumen'],
                ['Jumlah publikasi hasil penelitian meningkat', 'Dokumen evaluasi', 'Jumlah publikasi hasil penelitian semakin meningkat.', 'dokumen'],
                ['Jumlah kegiatan dan mahasiswa yang terlibat penelitian meningkat', 'Dokumen evaluasi', 'Jumlah kegiatan & mahasiswa terlibat penelitian meningkat.', 'dokumen'],
                ['Sarana prasarana pendukung penelitian meningkat', 'Daftar sarana', 'Sarana prasarana pendukung penelitian meningkat.', 'dokumen'],
                ['Tersedianya dana penelitian yang memadai sesuai jenis penelitian', 'Dokumen anggaran', 'Tersedia dana penelitian yang memadai sesuai jenis penelitian.', 'dokumen'],
                ['Tersedianya kebijakan mekanisme pengelolaan dana penelitian', 'Dokumen kebijakan', 'Tersedia kebijakan mekanisme pengelolaan dana penelitian.', 'dokumen'],
                ['Tersedianya kebijakan evaluasi dan monitoring dana penelitian', 'Dokumen kebijakan', 'Tersedia kebijakan evaluasi & monitoring dana penelitian.', 'dokumen'],
                ['Terserapnya dana penelitian yang telah ditetapkan', 'Dokumen realisasi', 'Dana penelitian yang ditetapkan terserap.', 'dokumen'],
            ],

            // ════════ TAZ-PKM.SM.01 — Luaran PkM (semua kualitatif "meningkat") ════════
            'TAZ-PKM.SM.01' => [
                ['Kualitas dan kuantitas pengabdian kepada masyarakat meningkat', 'Dokumen evaluasi', 'Kualitas & kuantitas PkM semakin meningkat.', 'dokumen'],
                ['Jumlah publikasi hasil pengabdian kepada masyarakat meningkat', 'Dokumen evaluasi', 'Jumlah publikasi hasil PkM semakin meningkat.', 'dokumen'],
                ['Jumlah kegiatan dan mahasiswa yang terlibat PkM meningkat', 'Dokumen evaluasi', 'Jumlah kegiatan & mahasiswa terlibat PkM meningkat.', 'dokumen'],
                ['Sarana prasarana pendukung PkM meningkat', 'Daftar sarana', 'Sarana prasarana pendukung PkM meningkat.', 'dokumen'],
            ],

            // ════════ TAZ-PKM.SM.02 — Proses PkM (proses + contoh indikator penilaian) ════════
            'TAZ-PKM.SM.02' => [
                ['Pelaksanaan jadwal proposal PkM dosen per semester', '%', 50, 'kuantitatif'],
                ['Setiap dosen melakukan program pemberdayaan per semester', 'kali/semester', 1, 'kuantitatif'],
                ['Jadwal pengabdian mahasiswa dan dosen terlaksana per tahun', '%', 70, 'kuantitatif'],
                ['Dampak sosial: perubahan positif dalam masyarakat akibat program pengabdian', 'Dokumen dampak', 'Terdapat bukti perubahan positif dalam masyarakat akibat program PkM.', 'dokumen'],
                ['Tingkat partisipasi aktif masyarakat dalam perencanaan, pelaksanaan, dan evaluasi program', '%', null, 'kuantitatif'],
                ['Jumlah dan kualitas kemitraan dengan pemerintah/industri/lembaga masyarakat', 'kemitraan', null, 'kuantitatif'],
                ['Persentase mahasiswa yang terlibat dalam program pengabdian', '%', null, 'kuantitatif'],
                ['Jumlah dan kualitas solusi inovatif yang dihasilkan program pengabdian', 'solusi', null, 'kuantitatif'],
                ['Tingkat peningkatan kapasitas masyarakat untuk mengatasi masalahnya sendiri', 'Dokumen evaluasi', 'Terdapat peningkatan kapasitas masyarakat dalam mengatasi masalahnya.', 'dokumen'],
                ['Persentase umpan balik positif dari masyarakat yang dilayani', '%', null, 'kuantitatif'],
                ['Jumlah program pengabdian yang berhasil direplikasi/diperluas', 'program', null, 'kuantitatif'],
                ['Tingkat kontribusi program pengabdian dalam pengembangan kebijakan publik', 'Dokumen kontribusi', 'Terdapat kontribusi program PkM dalam pengembangan kebijakan publik.', 'dokumen'],
                ['Kualitas pelaporan dan dokumentasi kegiatan serta hasil program pengabdian', 'Dokumen pelaporan', 'Tersedia pelaporan & dokumentasi kegiatan/hasil PkM yang berkualitas.', 'dokumen'],
                ['Efisiensi penggunaan sumber daya (dana, waktu, tenaga) program pengabdian', 'Dokumen evaluasi', 'Penggunaan sumber daya program PkM efisien.', 'dokumen'],
                ['Tingkat peningkatan pengetahuan masyarakat pada topik program pengabdian', 'Dokumen pengukuran', 'Terdapat peningkatan pengetahuan masyarakat pada topik PkM.', 'dokumen'],
                ['Tingkat kesesuaian program pengabdian dengan kebutuhan nyata masyarakat', 'Dokumen analisis kebutuhan', 'Program PkM sesuai kebutuhan nyata masyarakat.', 'dokumen'],
                ['Upaya kesinambungan/keberlanjutan program pengabdian jangka panjang', 'Dokumen keberlanjutan', 'Terdapat upaya keberlanjutan program PkM jangka panjang.', 'dokumen'],
                ['Kontribusi program pengabdian dalam mengatasi masalah sosial masyarakat', 'Dokumen dampak', 'Terdapat kontribusi PkM dalam mengatasi masalah sosial masyarakat.', 'dokumen'],
                ['Penilaian/akreditasi eksternal terhadap kualitas program pengabdian', 'Dokumen penilaian eksternal', 'Terdapat penilaian/akreditasi eksternal atas kualitas program PkM.', 'dokumen'],
            ],

            // ════════ TAZ-PKM.SM.03 — Masukan PkM (isi/pelaksana/sarana/pembiayaan) ════════
            'TAZ-PKM.SM.03' => [
                ['Tersedianya sarana dan prasarana pendukung kegiatan PkM tingkat universitas', 'Daftar sarana', 'Tersedia sarana & prasarana pendukung PkM tingkat universitas.', 'dokumen'],
                ['Koordinasi Rektor/KPS dengan dosen & mahasiswa untuk perencanaan, pelaksanaan, evaluasi PkM tingkat prodi', 'Dokumen koordinasi', 'Terselenggara koordinasi perencanaan-pelaksanaan-evaluasi PkM tingkat prodi.', 'dokumen'],
                ['Pelatihan menulis artikel ilmiah dan hasil PkM minimal setahun sekali', 'kali/tahun', 1, 'kuantitatif'],
                ['Jumlah usul kegiatan PkM terhadap jumlah dosen per tahun', '%', 10, 'kuantitatif'],
                ['Pengajuan usul kegiatan PkM oleh dosen sesuai bidang keahlian', 'Dokumen usulan', 'Usulan PkM dosen sesuai bidang keahlian.', 'dokumen'],
                ['Kedalaman sasaran kegiatan PkM menjawab permasalahan masyarakat sasaran', 'Dokumen proposal', 'Sasaran kegiatan PkM menjawab permasalahan masyarakat sasaran.', 'dokumen'],
                ['Terpenuhinya Standar Barang Perguruan Tinggi', 'Dokumen standar barang', 'Standar Barang PT terpenuhi.', 'dokumen'],
                ['Pelaporan Hasil Audit KAP setahun sekali', 'kali/tahun', 1, 'kuantitatif'],
                ['Adanya laporan akuntansi pengelolaan keuangan', 'Dokumen laporan keuangan', 'Tersedia laporan akuntansi pengelolaan keuangan.', 'dokumen'],
                ['Tersedianya dana PkM yang memadai sesuai jenis PkM', 'Dokumen anggaran', 'Tersedia dana PkM yang memadai sesuai jenis PkM.', 'dokumen'],
                ['Tersedianya kebijakan mekanisme pengelolaan dana PkM', 'Dokumen kebijakan', 'Tersedia kebijakan mekanisme pengelolaan dana PkM.', 'dokumen'],
                ['Tersedianya kebijakan evaluasi dan monitoring dana PkM', 'Dokumen kebijakan', 'Tersedia kebijakan evaluasi & monitoring dana PkM.', 'dokumen'],
                ['Terserapnya dana PkM yang telah ditetapkan', 'Dokumen realisasi', 'Dana PkM yang ditetapkan terserap.', 'dokumen'],
            ],

            // ════════ TAZ-TPK.SM.01 — Tata Pamong (semua dokumen) ════════
            'TAZ-TPK.SM.01' => [
                ['Ketersediaan dokumen formal Statuta, RIP, Renstra, dan rencana tahunan (universitas/fakultas/prodi)', 'Dokumen formal', 'Tersedia dokumen formal Statuta, RIP, Renstra, dan rencana tahunan universitas/fakultas/prodi.', 'dokumen'],
                ['Ketersediaan kebijakan dan peraturan yang menjamin integritas dan kualitas institusi', 'Dokumen kebijakan', 'Tersedia kebijakan & peraturan yang menjamin integritas dan kualitas institusi, dilaksanakan efektif & efisien.', 'dokumen'],
                ['Ketersediaan dokumen formal struktur organisasi dan tata kerja beserta fungsinya', 'Dokumen struktur organisasi', 'Tersedia dokumen formal struktur organisasi dan tata kerja beserta fungsinya.', 'dokumen'],
                ['Pelaksanaan perwujudan praktik Good University Governance (kredibilitas, transparansi, tanggung jawab, adil, manajemen risiko)', 'Bukti praktik GUG', 'Terdapat bukti pelaksanaan praktik GUG: kredibilitas, transparansi, tanggung jawab, adil, dan manajemen risiko.', 'dokumen'],
                ['Pengumuman ringkasan tahunan universitas kepada pemangku kepentingan', 'Dokumen laporan tahunan', 'Universitas mengumumkan ringkasan tahunan kepada pemangku kepentingan.', 'dokumen'],
                ['Keberadaan lembaga kode etik yang berjalan efektif dan efisien', 'Dokumen lembaga kode etik', 'Terdapat lembaga kode etik yang berjalan efektif dan efisien.', 'dokumen'],
                ['Bukti formal keberfungsian sistem pengelolaan fungsional dan operasional', 'Bukti formal', 'Tersedia bukti formal keberfungsian sistem pengelolaan fungsional dan operasional.', 'dokumen'],
                ['Dokumentasi formal dan pendokumentasian tata pamong', 'Dokumen dokumentasi', 'Tersedia dokumentasi formal dan pendokumentasian tata pamong.', 'dokumen'],
                ['Implementasi kebijakan pengelolaan', 'Bukti implementasi', 'Terdapat bukti implementasi kebijakan pengelolaan.', 'dokumen'],
                ['Mekanisme penetapan rencana strategis (Renstra)', 'Dokumen mekanisme', 'Tersedia mekanisme penetapan Renstra.', 'dokumen'],
            ],

            // ════════ TAZ-TPK.SM.02 — Tata Kelola (tabel "Cek Dokumen", semua dokumen) ════════
            'TAZ-TPK.SM.02' => [
                ['Ketersediaan dokumen formal sistem tata kelola untuk menyusun arah strategis (akuntabilitas, keberlanjutan, transparansi, mitigasi risiko)', 'Cek Dokumen', 'Setiap tahun akademik tersedia dokumen formal sistem tata kelola yang disahkan dan disosialisasikan.', 'dokumen'],
                ['Ketersediaan dokumen formal struktur organisasi dan tata kerja institusi beserta tugas pokok dan fungsinya', 'Cek Dokumen', 'Setiap tahun akademik tersedia dokumen formal struktur organisasi & tata kerja beserta tupoksi, disahkan & disosialisasikan.', 'dokumen'],
                ['Ketersediaan bukti sahih praktek 5 pilar (kredibilitas, transparansi, akuntabilitas, tanggung jawab, berkeadilan)', 'Cek Dokumen', 'Setiap tahun akademik ada bukti sahih praktek 5 pilar dan implementasinya.', 'dokumen'],
                ['Ketersediaan dokumen formal dan bukti sahih efektivitas kepemimpinan (operasional, organisasional, publik)', 'Cek Dokumen', 'Setiap tahun akademik tersedia dokumen & bukti sahih efektivitas kepemimpinan.', 'dokumen'],
                ['Ketersediaan bukti formal keberfungsian sistem pengelolaan fungsional dan operasional (planning, organizing, dst.)', 'Cek Dokumen', 'Setiap tahun akademik tersedia bukti formal keberfungsian sistem pengelolaan fungsional & operasional.', 'dokumen'],
                ['Ketersediaan dokumen formal dan pedoman pengelolaan 10 aspek (pendidikan, suasana akademik, kemahasiswaan, penelitian, PkM, SDM, keuangan, sarpras, SPM, kerjasama)', 'Cek Dokumen', 'Setiap tahun akademik tersedia dokumen & pedoman pengelolaan 10 aspek tridarma & penunjang.', 'dokumen'],
                ['Ketersediaan bukti sahih implementasi kebijakan dan pedoman pengelolaan 10 aspek', 'Cek Dokumen', 'Setiap tahun akademik tersedia bukti sahih implementasi kebijakan & pedoman pengelolaan 10 aspek.', 'dokumen'],
                ['Ketersediaan dokumen formal dan bukti mekanisme persetujuan & penetapan rencana strategis (finansial, sumber daya, pengendalian risiko, kepatuhan, audit)', 'Cek Dokumen', 'Setiap tahun akademik tersedia dokumen & bukti mekanisme persetujuan/penetapan Renstra.', 'dokumen'],
                ['Ketersediaan dokumen formal pengembangan sistem penjaminan mutu perguruan tinggi', 'Cek Dokumen', 'Setiap tahun akademik tersedia dokumen formal pengembangan sistem penjaminan mutu.', 'dokumen'],
                ['Terbangunnya sistem penjaminan mutu internal yang fungsional (dokumen mutu, rencana implementasi, bukti PPEPP, monev)', 'Cek Dokumen', 'Setiap tahun akademik terbangun sistem penjaminan mutu internal yang fungsional.', 'dokumen'],
                ['Ketersediaan bukti sahih praktek baik pengembangan budaya mutu di perguruan tinggi', 'Cek Dokumen', 'Setiap tahun akademik tersedia bukti sahih praktek baik pengembangan budaya mutu.', 'dokumen'],
                ['Bukti sahih hasil Sertifikasi/Akreditasi/Audit Eksternal', 'Cek Dokumen', 'Setiap tahun akademik tersedia bukti sahih hasil Sertifikasi/Akreditasi/Audit Eksternal.', 'dokumen'],
            ],

            // ════════ TAZ-VMT.SM.01 — Visi Misi (semua dokumen/kualitatif) ════════
            'TAZ-VMT.SM.01' => [
                ['Visi dan misi menggambarkan nilai-nilai Islam dan T.A.Z.K.I.A', 'Dokumen Visi-Misi', 'Visi dan misi menggambarkan nilai-nilai Islam dan T.A.Z.K.I.A.', 'dokumen'],
                ['Visi dan misi menggambarkan tujuan Tridharma perguruan tinggi', 'Dokumen Visi-Misi', 'Visi dan misi menggambarkan tujuan Tridharma perguruan tinggi.', 'dokumen'],
                ['Visi-misi rasional, logis, dan terukur ketercapaiannya', 'Dokumen Visi-Misi', 'Visi-misi rasional, logis, dan dapat diukur ketercapaiannya.', 'dokumen'],
                ['Visi-misi mudah dipahami semua pemangku kepentingan', 'Dokumen sosialisasi', 'Visi-misi mudah dipahami semua pemangku kepentingan.', 'dokumen'],
            ],

            // ════════ TAZ-SPM.SM.01 — Standar SPMI ════════
            'TAZ-SPM.SM.01' => [
                ['Setiap bagian mampu mendefinisikan dan menyebutkan standar-standar yang dibutuhkan', 'Dokumen standar', 'Setiap bagian mampu mendefinisikan & menyebutkan standar yang dibutuhkan.', 'dokumen'],
                ['Semua anggota tiap bagian memahami standar dan pedoman bagiannya', 'Dokumen sosialisasi', 'Semua anggota tiap bagian memahami standar dan pedoman bagiannya.', 'dokumen'],
                ['Jumlah standar minimal yang dimiliki tiap bagian', 'standar', 3, 'kuantitatif'],
                ['Semua standar dan pedoman disusun sesuai template yang ditetapkan SPMI', 'Dokumen standar', 'Semua standar & pedoman disusun sesuai template yang ditetapkan SPMI.', 'dokumen'],
                ['Memiliki jumlah minimum standar sesuai ketetapan SN-Dikti', 'Dokumen standar', 'Tersedia jumlah minimum standar sesuai ketetapan SN-Dikti.', 'dokumen'],
            ],

            // ════════ TAZ-HUM.SM.01 — Kerjasama (tabel "Cek Dokumen", semua dokumen) ════════
            'TAZ-HUM.SM.01' => [
                ['Ketersediaan dokumen formal kebijakan dan prosedur pengembangan jejaring dan kemitraan (dalam & luar negeri) serta monev kepuasan mitra', 'Cek Dokumen', 'Setiap tahun akademik tersedia dokumen formal kebijakan & prosedur pengembangan jejaring/kemitraan dan monev kepuasan mitra kerjasama.', 'dokumen'],
                ['Ketersediaan dokumen perencanaan pengembangan jejaring dan kemitraan untuk mencapai visi, misi, dan tujuan strategis', 'Cek Dokumen', 'Setiap tahun akademik tersedia dokumen perencanaan pengembangan jejaring & kemitraan untuk mencapai visi/misi/tujuan strategis.', 'dokumen'],
                ['Ketersediaan data jumlah, lingkup, relevansi, dan kemanfaatan kerjasama', 'Cek Dokumen', 'Setiap tahun akademik tersedia data jumlah, lingkup, relevansi, dan kemanfaatan kerjasama.', 'dokumen'],
                ['Ketersediaan bukti monitoring dan evaluasi pelaksanaan program kemitraan, tingkat kepuasan mitra (instrumen sahih), dan upaya perbaikan mutu jejaring', 'Cek Dokumen', 'Setiap tahun akademik tersedia bukti monev pelaksanaan program kemitraan, tingkat kepuasan mitra, dan upaya perbaikan mutu jejaring.', 'dokumen'],
                ['Bukti sahih kerjasama tridharma yang dilengkapi hasil analisis data', 'Cek Dokumen', 'Setiap tahun akademik tersedia bukti sahih kerjasama tridharma dilengkapi hasil analisis data.', 'dokumen'],
            ],

            // ════════ TAZ-HUM.SM.02 — Pemasaran ════════
            'TAZ-HUM.SM.02' => [
                ['Jumlah Sekolah Nasional sasaran pemasaran yang terlaksana dengan baik', 'sekolah', 150, 'kuantitatif'],
                ['Keaktifan Web & Media Sosial menyampaikan informasi kampus', 'kali/pekan', 2, 'kuantitatif'],
            ],

            // ════════ TAZ-HUM.SM.03 — Penerimaan Mahasiswa Baru ════════
            'TAZ-HUM.SM.03' => [
                ['Ketersediaan data mahasiswa baru sesuai ketentuan dalam standar', 'Dokumen data PMB', 'Tersedia data mahasiswa baru sesuai ketentuan yang ditetapkan dalam standar.', 'dokumen'],
                ['Kepuasan pelayanan rekrutmen mahasiswa baru', 'Dokumen survei kepuasan', 'Tersedia hasil survei kepuasan pelayanan rekrutmen mahasiswa baru dengan nilai minimal "Baik".', 'dokumen'],
            ],
        ];
    }
}
