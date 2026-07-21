<?php

namespace Database\Seeders;

use App\Models\AkreditasiInstrument;
use App\Models\InstrumentCriteria;
use App\Models\InstrumentIndicator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Restruktur LAMEMBA mengikuti Instrumen Akreditasi Unggul LAMEMBA (12 Jan 2026):
 * 7 kriteria → 21 dimensi → 58 poin "Panduan Asesmen dan Bukti".
 *
 * Penilaian BINER: tiap poin dinilai "melampaui SN-Dikti" (1) / tidak (0), tanpa NA berbobot.
 * Status Unggul (LAMEMBA 2.3):
 *   - Unggul 2 tahun : ≥70% (≥40 poin) melampaui + 8 syarat perlu melampaui + kualifikasi dosen.
 *   - Unggul 5 tahun : ≥90% (≥52 poin) melampaui + 8 syarat perlu + kualifikasi & luaran dosen.
 *
 * Idempoten: indikator resmi di-upsert per kode; indikator lama non-resmi DIARSIP (is_arsip=1),
 * tidak dihapus, agar capaian & tautan justifikasi LAM lama tetap utuh.
 */
class LamembaResmiSeeder extends Seeder
{
    public function run(): void
    {
        $inst = AkreditasiInstrument::where('kode', 'lamemba')->first();
        if (! $inst) { $this->command?->warn('Instrumen LAMEMBA tidak ditemukan; lewati.'); return; }

        DB::transaction(function () use ($inst) {
            // 1) Instrumen → mode LAM biner + ambang cacah.
            $inst->update([
                'metode_penilaian' => 'lam_biner',
                'skor_maksimal'    => 58, // total poin (persentase = cacah/58 × 100)
                'grade_thresholds' => [
                    'unggul_5thn' => 52,   // ≥90%
                    'unggul_2thn' => 40,   // ≥70%
                    // Terakreditasi = memenuhi SN-Dikti (semua kriteria min terpenuhi) — dinilai manual/asesor.
                ],
                'deskripsi' => 'Instrumen Akreditasi Unggul LAMEMBA (12 Jan 2026) — 7 kriteria, 21 dimensi, 58 poin asesmen biner (melampaui SN-Dikti). Status Unggul mensyaratkan 8 indikator syarat perlu terpenuhi.',
            ]);

            // 2) Pastikan 7 kriteria (cocokkan by kode C1..C7 yang sudah ada).
            $kriteriaNama = self::kriteria();
            $kritModel = [];
            foreach ($kriteriaNama as $i => $nama) {
                $kode = 'C' . ($i + 1);
                $c = InstrumentCriteria::firstOrNew(['akreditasi_instrument_id' => $inst->id, 'kode' => $kode]);
                $c->nama   = $nama;
                $c->urutan = $i + 1;
                if ($c->bobot === null) $c->bobot = 0; // tak dipakai pada biner
                $c->save();
                $kritModel[$i + 1] = $c;
            }

            // 3) Arsipkan indikator lama non-resmi (kode tidak diawali "L-").
            InstrumentIndicator::whereIn('instrument_criteria_id', collect($kritModel)->pluck('id'))
                ->where('kode', 'not like', 'L-%')
                ->update(['is_arsip' => true]);

            // 4) Upsert 58 poin resmi.
            $data = self::struktur();
            $n = 0;
            foreach ($data as $row) {
                [$krit, $dim, $kategori, $poin, $syaratPerlu, $urut] = $row;
                $kode = sprintf('L-%d.%02d', $krit, $urut); // mis. L-1.03
                $c = $kritModel[$krit];
                InstrumentIndicator::updateOrCreate(
                    ['instrument_criteria_id' => $c->id, 'kode' => $kode],
                    [
                        'nama'          => $poin,
                        'dimensi'       => $dim,
                        'kategori'      => $kategori,
                        'syarat_perlu'  => $syaratPerlu,
                        'is_arsip'      => false,
                        'metode_skor'   => 'kualitatif',
                        'tipe_data'     => 'biner',
                        'skor_maks'     => 1,
                        'bobot'         => 0,
                        'satuan'        => null,
                        'formula'       => null,
                        'lkps_ambang'   => null,
                        'rubrik'        => null,
                        'rubrik_deskriptor' => [
                            '0' => 'Belum melampaui SN-Dikti untuk poin ini.',
                            '1' => 'Melampaui SN-Dikti untuk poin ini.',
                        ],
                        'urutan'        => $urut,
                    ]
                );
                $n++;
            }
            $this->command?->info("LAMEMBA resmi: {$n} poin di-upsert; indikator lama diarsip.");
        });
    }

    private static function kriteria(): array
    {
        return [
            'Orientasi Strategis',
            'Tata Pamong dan Tata Kelola',
            'Pengelolaan Mahasiswa',
            'Pengelolaan Dosen dan Tenaga Kependidikan',
            'Keuangan dan Sarana Prasarana',
            'Pendidikan dan Pengajaran',
            'Penelitian dan Pengabdian kepada Masyarakat',
        ];
    }

    /**
     * Baris: [kriteria(1-7), dimensi, kategori(input|proses|output), teks poin, syarat_perlu(bool), urutan].
     * Urutan berjalan per-kriteria (1..n) sesuai dokumen resmi.
     */
    private static function struktur(): array
    {
        return [
            // ── KRITERIA 1: ORIENTASI STRATEGIS (input) ──
            [1, 'Misi', 'input', 'UPPS/PS menunjukkan bukti pencapaian misinya yang sesuai dengan pemangku kepentingan yang dilayani, cakupan layanan yang disediakan, hasil dan kontribusi yang diharapkan berdasar nilai-nilai dan keyakinan yang menjadi landasan moral bagi keputusan, kegiatan, dan kontribusi UPPS/PS.', true, 1],
            [1, 'Misi', 'input', 'UPPS/PS menunjukkan bukti bahwa misi disusun dan ditetapkan dengan melibatkan pemangku kepentingan.', false, 2],
            [1, 'Misi', 'input', 'UPPS/PS menunjukkan bukti bahwa misi ditinjau dan dievaluasi agar tetap relevan dengan kebutuhan pemangku kepentingan pada saat ini dan di masa datang.', false, 3],
            [1, 'Misi', 'input', 'UPPS/PS menunjukkan bukti bahwa misi telah digunakan sebagai landasan dan pedoman bagi kebijakan, keputusan, kegiatan, hasil, dan kontribusinya.', false, 4],
            [1, 'Visi', 'input', 'UPPS/PS menunjukkan bukti pencapaian visi yang selaras dengan visi institusi.', true, 5],
            [1, 'Visi', 'input', 'UPPS/PS merumuskan visi dengan jelas, realistis, kredibel, dan selaras dengan visi institusi.', false, 6],
            [1, 'Visi', 'input', 'UPPS/PS menunjukkan bukti bahwa visi mampu menjadi standar kinerja UPPS/PS, dosen, tenaga kependidikan, dan mahasiswa.', false, 7],
            [1, 'Visi', 'input', 'UPPS/PS menunjukkan bukti proses dan hasil evaluasi relevansi visi yang memerhatikan arah perkembangan lingkungan internal dan eksternal dengan melibatkan pemangku kepentingan.', false, 8],
            [1, 'Visi', 'input', 'UPPS/PS menunjukkan bukti bahwa visi telah digunakan sebagai landasan dan pedoman atas kebijakan, keputusan, kegiatan, hasil, dan kontribusinya.', false, 9],
            [1, 'Tujuan dan Sasaran', 'input', 'UPPS/PS menunjukkan bukti pencapaian tujuan yang diturunkan dari misi dan visi serta dievaluasi dan ditinjau ulang secara berkala agar relevan dengan kebutuhan pemangku kepentingan, serta selaras dengan arah perkembangan lingkungan internal dan eksternal.', true, 10],
            [1, 'Tujuan dan Sasaran', 'input', 'UPPS/PS menunjukkan bukti pencapaian sasaran yang diturunkan dari tujuan dan dinyatakan secara spesifik, yaitu dengan menetapkan ukuran pencapaian, waktu, dan pemangku kepentingan sasaran.', true, 11],
            [1, 'Tujuan dan Sasaran', 'input', 'UPPS/PS menunjukkan upaya dan tingkat pencapaian tujuan dan sasaran.', false, 12],
            [1, 'Strategi', 'input', 'UPPS/PS menunjukkan bukti dalam menjalankan strateginya yang sesuai dengan misi, visi, tujuan dan sasarannya, serta mengintegrasikan manajemen risiko.', false, 13],
            [1, 'Strategi', 'input', 'UPPS/PS menunjukkan bukti bahwa strategi ditetapkan dan dilaksanakan dengan mengintegrasikan manajemen risiko.', false, 14],
            [1, 'Strategi', 'input', 'UPPS/PS menunjukkan bukti bahwa perancangan dan pelaksanaan strategi melibatkan pemangku kepentingan dalam mendapatkan, mengembangkan, dan memanfaatkan sumber daya dengan memerhatikan keefektifan dan efisiensi.', false, 15],

            // ── KRITERIA 2: TATA PAMONG DAN TATA KELOLA (proses) ──
            [2, 'Tata Pamong', 'proses', 'UPPS/PS menunjukkan struktur dan proses tata pamong.', false, 1],
            [2, 'Tata Pamong', 'proses', 'UPPS/PS menunjukkan bukti dilaksanakannya proses pengawasan, pembentukan sinergi, penyediaan sumber daya, penjagaan, dan penguatan nilai-nilai yang mengacu pada misi dan visi institusi dengan efektif dan efisien.', false, 2],
            [2, 'Tata Kelola', 'proses', 'UPPS/PS menunjukkan bukti pelaksanaan perencanaan, pengorganisasian, pengarahan, dan pengendalian usaha untuk mendapatkan, mengembangkan, dan memanfaatkan sumber daya untuk mewujudkan visi, mencapai tujuan dan sasarannya.', false, 3],
            [2, 'Tata Kelola', 'proses', 'UPPS/PS menunjukkan bukti bahwa sistem tata kelola mampu mendorong UPPS/PS menjalankan tugas dan kewajibannya secara efektif, efisien, akuntabel, bertanggung jawab, transparan, adil, dan terhindar dari konflik kepentingan.', false, 4],
            [2, 'Tata Kelola', 'proses', 'UPPS/PS menjalankan sistem manajemen mutu internal yang diimplementasikan secara konsisten, efektif, dan efisien, serta melaporkan hasil penjaminan mutu secara berkala untuk tindak lanjut peningkatan mutu UPPS dan PS dalam menjalankan Tridharma.', true, 5],

            // ── KRITERIA 3: PENGELOLAAN MAHASISWA (proses) ──
            [3, 'Penerimaan Mahasiswa', 'input', 'UPPS/PS menunjukkan bukti bahwa penerimaan mahasiswa dilaksanakan secara transparan dan selaras dengan misi, visi, tujuan dan sasaran, strategi, nilai-nilai dan profil/kompetensi lulusan yang diharapkan.', false, 1],
            [3, 'Penerimaan Mahasiswa', 'input', 'UPPS/PS menunjukkan bukti bahwa pelaksanaan dan hasil penerimaan mahasiswa bersifat inklusif, afirmatif, adil, dan mempertimbangkan asas pemerataan.', false, 2],
            [3, 'Layanan Akademik Mahasiswa', 'proses', 'UPPS/PS menunjukkan bukti tingkat penggunaan (partisipasi pengguna) modalitas dan pedagogi (tangible and intangible resources) yang sesuai dengan kompetensi/CPL mahasiswa, serta penggunaan teknologi dan AI.', false, 3],
            [3, 'Layanan Akademik Mahasiswa', 'proses', 'UPPS/PS menunjukkan bukti tingkat penggunaan (partisipasi pengguna) fasilitas/dukungan pada kegiatan unit mahasiswa yang selaras dengan misi, visi, tujuan dan sasaran, serta strategi UPPS/PS.', false, 4],
            [3, 'Kinerja Akademik Mahasiswa', 'output', 'UPPS/PS menunjukkan bukti kinerja akademik mahasiswa yang selaras dengan tujuan pendidikan Program Studi dan Standar Pendidikan Tinggi UPPS/PS, yang diukur dengan berbagai indikator, antara lain: IPK, masa studi, dan hasil keterlibatan mahasiswa dalam kegiatan intrakurikuler maupun ekstrakurikuler.', false, 5],
            [3, 'Kesejahteraan Mahasiswa', 'proses', 'UPPS/PS menunjukkan bukti pemanfaatan layanan kesehatan fisik dan mental serta fasilitas belajar dan proses belajar yang memerhatikan kesejahteraan fisik dan mental mahasiswa.', false, 6],
            [3, 'Kesejahteraan Mahasiswa', 'proses', 'UPPS/PS menunjukkan bukti pemanfaatan (partisipasi pengguna) fasilitas belajar, olahraga, kesehatan, kesenian, kantin, dan/atau fasilitas lainnya yang sesuai misi, visi, tujuan dan sasaran, serta strategi, yang memenuhi standar kebersihan, kesehatan, keamanan, dan keselamatan, serta memerhatikan kesetaraan gender dan ramah difabel.', false, 7],
            [3, 'Kesejahteraan Mahasiswa', 'proses', 'UPPS/PS menunjukkan bukti ketersediaan kebijakan, peraturan, dan tindakan yang menjamin lingkungan belajar terbebas dari berbagai tindak diskriminasi, pelecehan, perundungan, dan kekerasan.', false, 8],
            [3, 'Pengembangan Karir Mahasiswa', 'output', 'UPPS/PS menunjukkan bukti memiliki rencana dan melaksanakan program yang mendukung pengembangan karir mahasiswa, antara lain berupa pembekalan memasuki dunia kerja, pelaksanaan bursa kerja, dan penyaluran lulusan.', false, 9],

            // ── KRITERIA 4: PENGELOLAAN DOSEN DAN TENAGA KEPENDIDIKAN (input) ──
            [4, 'Kecukupan dan Kualifikasi Dosen', 'input', 'UPPS/PS menunjukkan bukti penetapan dan penggunaan kriteria dalam menentukan kualifikasi dosen untuk mendukung fokus Tridharma dengan memerhatikan SN-Dikti, SAN-Dikti, misi, visi, tujuan dan sasaran, serta strategi UPPS/PS yang berkaitan dengan tingkat pendidikan, jenjang jabatan akademik, bidang keilmuan, kepakaran, dan rekognisi dosen dengan jumlah yang cukup sesuai fokus Tridharma.', false, 1],
            [4, 'Kecukupan dan Kualifikasi Dosen', 'input', 'UPPS menunjukkan bukti penggunaan matriks yang menggambarkan rencana dan pelaksanaan penugasan dosen di berbagai PS yang dikelolanya.', false, 2],
            [4, 'Kecukupan dan Kualifikasi Dosen', 'input', 'UPPS/PS menerapkan beban kerja dosen (dosen tetap, dosen tidak tetap/praktisi) yang konsisten dengan fokus Tridharma.', false, 3],
            [4, 'Pengelolaan Dosen', 'proses', 'UPPS/PS menunjukkan bukti pelaksanaan rencana rekrutmen dan pengembangan dosen secara terstruktur dan berkelanjutan, sehingga memiliki dosen dengan jumlah dan kualifikasi sesuai kebutuhan UPPS/PS dan misi, visi, tujuan dan sasaran, serta strategi.', false, 4],
            [4, 'Pengelolaan Dosen', 'proses', 'UPPS menunjukkan bukti telah memberi dukungan dan fasilitas secara terstruktur dan berkelanjutan kepada dosen untuk memajukan pendidikan, ilmu pengetahuan, praktik profesional, kerjasama/keterlibatan, dan rekognisi di bidang EMBA.', false, 5],
            [4, 'Pengelolaan Dosen', 'proses', 'UPPS/PS menunjukkan bukti pengembangan dosen secara sistematik, terstruktur, dan berkelanjutan dalam bidang pendidikan.', false, 6],
            [4, 'Kecukupan dan Kualifikasi Tenaga Kependidikan', 'input', 'UPPS/PS menunjukkan bukti telah memiliki dan menggunakan kriteria untuk menentukan kualifikasi dan jumlah tenaga kependidikan dengan memerhatikan SN-Dikti untuk mendukung kegiatan UPPS/PS dalam mencapai misi, visi, tujuan dan sasaran, serta strategi.', false, 7],
            [4, 'Kecukupan dan Kualifikasi Tenaga Kependidikan', 'input', 'UPPS/PS menunjukkan bukti bahwa kualifikasi tenaga kependidikan (pendidikan dan kompetensi) sesuai dengan tugas yang diembannya.', false, 8],
            [4, 'Pengelolaan Tenaga Kependidikan', 'proses', 'UPPS/PS menunjukkan bukti memiliki dan melaksanakan rencana rekrutmen dan pengembangan tenaga kependidikan secara sistematik, terstruktur, dan berkelanjutan.', false, 9],
            [4, 'Pengelolaan Tenaga Kependidikan', 'proses', 'UPPS/PS menunjukkan bukti pengelolaan tenaga kependidikan dalam lingkup perencanaan dan pengembangan yang terstruktur sesuai dengan arah pengembangan UPPS/PS termasuk untuk memenuhi kebutuhan layanan mahasiswa dan mendukung karir serta kinerja tenaga kependidikan.', false, 10],

            // ── KRITERIA 5: KEUANGAN DAN SARANA PRASARANA (input) ──
            [5, 'Keuangan', 'input', 'UPPS/PS menunjukkan bukti telah merencanakan penerimaan dan pengeluaran/pemanfaatan sumber keuangan untuk mendukung, mempertahankan, dan meningkatkan kualitas layanan, terutama pemenuhan kebutuhan operasional pendidikan, penelitian, dan pengabdian kepada masyarakat serta investasi yang selaras dengan misi, visi, tujuan dan sasaran, serta strategi.', false, 1],
            [5, 'Keuangan', 'input', 'UPPS/PS menunjukkan bukti telah melakukan usaha dan menunjukkan hasil-hasilnya untuk menjamin keberlanjutan sumber daya keuangan.', false, 2],
            [5, 'Sarana dan Prasarana', 'input', 'UPPS/PS menunjukkan bukti penyediaan dan pengelolaan serta rencana pengembangan sarana dan prasarana yang dapat dimanfaatkan oleh mahasiswa dan dosen untuk kegiatan pendidikan, penelitian, pengabdian kepada masyarakat, dan oleh tenaga kependidikan untuk mendukung kegiatan tersebut.', false, 3],
            [5, 'Sarana dan Prasarana', 'input', 'UPPS/PS menunjukkan bukti bahwa sarana dan prasarana memenuhi standar kebersihan, kesehatan, keamanan, dan keselamatan, serta memerhatikan kesetaraan gender dan ramah difabel.', false, 4],

            // ── KRITERIA 6: PENDIDIKAN DAN PENGAJARAN (proses) ──
            [6, 'Kurikulum', 'proses', 'UPPS/PS menunjukkan bukti penggunaan peta kurikulum untuk menjamin struktur mata kuliah dan kegiatan pembelajaran konsisten dan relevan dengan kompetensi (CPL) yang diharapkan dan selaras dengan misi, visi, tujuan dan sasaran, serta strategi.', true, 1],
            [6, 'Kurikulum', 'proses', 'UPPS/PS menunjukkan bukti implementasi kurikulum mampu memfasilitasi keterlibatan aktif mahasiswa dalam proses pembelajaran, interaksi produktif antara mahasiswa, dosen, praktisi, dan masyarakat umum untuk mencapai tujuan pembelajaran, dengan memanfaatkan kerjasama mitra yang dievaluasi dan ditindaklanjuti secara berkala.', false, 2],
            [6, 'Kurikulum', 'proses', 'UPPS/PS menunjukkan bukti penggunaan materi dan metoda pembelajaran yang mutakhir dan relevan dengan kebutuhan EMBA saat ini dan di masa depan, memiliki perspektif global, selaras dengan misi, visi, tujuan dan sasaran, serta strategi untuk mencapai kompetensi (CPL) yang ditetapkan.', false, 3],
            [6, 'Kurikulum', 'proses', 'UPPS/PS menunjukkan bukti evaluasi, perbaikan, dan pengembangan kurikulum agar sesuai dan relevan dengan perkembangan ilmu pengetahuan, praktik profesional, dan tantangan di masa yang akan datang dengan melibatkan pemangku kepentingan.', false, 4],
            [6, 'Jaminan Pembelajaran', 'output', 'UPPS/PS menunjukkan bukti pengukuran langsung atas ketercapaian kompetensi (CPL) mahasiswa dengan menggunakan pedoman standar pemenuhan capaian pembelajaran (rubrik) dan instrumen yang valid dan handal dengan metode yang relevan.', false, 5],
            [6, 'Jaminan Pembelajaran', 'output', 'UPPS/PS melakukan pengukuran tidak langsung atas ketercapaian kompetensi (CPL) mahasiswa, antara lain melalui survei pengguna maupun studi pelacakan lulusan (tracer study), dan mempertimbangkan masukan hasil pengukuran tersebut ke dalam intervensi perbaikan kualitas pembelajaran.', false, 6],
            [6, 'Jaminan Pembelajaran', 'output', 'UPPS/PS menunjukkan bukti intervensi sebagai tindak lanjut hasil pengukuran ketercapaian kompetensi (CPL) mahasiswa, untuk perbaikan kualitas pembelajaran dan tingkat pemenuhan CPL.', false, 7],

            // ── KRITERIA 7: PENELITIAN DAN PENGABDIAN KEPADA MASYARAKAT (output) ──
            [7, 'Penelitian', 'output', 'UPPS/PS menunjukkan bukti perencanaan strategis pada kegiatan, hasil, dan kontribusi penelitiannya dalam memajukan pendidikan, ilmu pengetahuan, dan praktik profesional bagi pemangku kepentingan.', false, 1],
            [7, 'Penelitian', 'output', 'UPPS/PS menunjukkan bukti bahwa kegiatan dan hasil penelitiannya mampu berkontribusi dalam memajukan ilmu pengetahuan, pendidikan, dan praktik profesional pemangku kepentingan.', false, 2],
            [7, 'Penelitian', 'output', 'UPPS dan PS menunjukkan bukti kegiatan dan hasil kerja sama/keterlibatan penelitian (rekognisi) dengan para mitranya di bidang penelitian dan/atau praktik profesional telah mendukung dan selaras dengan misi, visi, tujuan dan sasaran, serta strategi UPPS/PS.', true, 3],
            [7, 'Penelitian', 'output', 'UPPS/PS menunjukkan bukti pengintegrasian kegiatan, hasil, dan kontribusi penelitian dalam evaluasi kinerja dosen.', false, 4],
            [7, 'Pengabdian kepada Masyarakat', 'output', 'UPPS/PS menunjukkan bukti perencanaan strategis pada kegiatan, hasil, dan kontribusi PKM dalam memajukan pendidikan, ilmu pengetahuan, dan praktik profesional bagi pemangku kepentingan.', false, 5],
            [7, 'Pengabdian kepada Masyarakat', 'output', 'UPPS/PS menunjukkan bukti bahwa kegiatan dan hasil PKM mampu berkontribusi dalam memajukan ilmu pengetahuan, pendidikan, dan praktik profesional pemangku kepentingan.', false, 6],
            [7, 'Pengabdian kepada Masyarakat', 'output', 'UPPS/PS menunjukkan bukti kegiatan dan hasil kerja sama/keterlibatan pengabdian kepada masyarakat (rekognisi) dengan para mitranya di bidang PKM dan/atau praktik profesional mendukung dan selaras dengan misi, visi, tujuan dan sasaran, serta strategi UPPS/PS.', true, 7],
            [7, 'Pengabdian kepada Masyarakat', 'output', 'UPPS/PS menunjukkan bukti pengintegrasian kegiatan, hasil, dan kontribusi PKM dalam evaluasi kinerja dosen.', false, 8],
        ];
    }
}
