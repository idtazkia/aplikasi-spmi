<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\VisiMisiPeriode;
use App\Models\VisiMisiDokumen;
use App\Models\UnitKerja;
use App\Models\User;

class VisiMisiSeeder extends Seeder
{
    public function run(): void
    {
        $uniId   = UnitKerja::where('tipe_unit', 'universitas')->value('id');
        $adminId = User::first()?->id ?? 1;

        // Update atau buat periode aktif yang sesuai RIP 2025-2049
        VisiMisiPeriode::where('is_active', true)->update(['is_active' => false]);

        $periode = VisiMisiPeriode::updateOrCreate(
            ['tahun_awal' => 2025, 'tahun_akhir' => 2049],
            [
                'unit_kerja_id' => $uniId,
                'nama'          => 'Visi Misi Universitas Islam Tazkia 2025–2049',
                'deskripsi'     => 'Periode visi misi yang selaras dengan Rencana Induk Pengembangan (RIP) Universitas Islam Tazkia 2025–2049, ditetapkan berdasarkan SK Ketua Yayasan Tazkia Cendekia Nomor 41 Tahun 2025.',
                'is_active'     => true,
                'created_by'    => $adminId,
            ]
        );

        $visi = <<<HTML
<p><em>"Menjadi universitas terkemuka dalam pengembangan ilmu pengetahuan dan teknologi berbasis nilai-nilai TAZKIA untuk membangun ekosistem industri halal yang berdaya saing global."</em></p>
HTML;

        $misi = <<<HTML
<ol>
<li>Menyelenggarakan pendidikan tinggi yang holistik dengan mengintegrasikan nilai-nilai Islam, ilmu pengetahuan, dan teknologi untuk menghasilkan lulusan yang kompeten, beretika, inovatif, dan berdaya saing global.</li>
<li>Melaksanakan penelitian dan pengembangan ilmu pengetahuan yang berkontribusi pada penguatan ekosistem industri halal yang berkelanjutan serta pengembangan keilmuan Islam di berbagai bidang.</li>
<li>Melaksanakan pengabdian kepada masyarakat melalui penerapan ilmu pengetahuan, inovasi, dan etika Islam untuk meningkatkan kesejahteraan sosial serta mendukung pembangunan berkelanjutan (<em>sustainable development</em>).</li>
<li>Mengembangkan tata kelola universitas yang akuntabel, transparan, dan kolaboratif, didukung oleh sistem penjaminan mutu, transformasi digital, dan kemitraan global yang berorientasi pada keunggulan dan keberlanjutan.</li>
<li>Menanamkan dan mengembangkan nilai-nilai TAZKIA sebagai landasan seluruh kegiatan akademik dan non-akademik untuk membentuk integritas, keunggulan, serta tanggung jawab sosial di lingkungan universitas.</li>
</ol>
HTML;

        $tujuan = <<<HTML
<ol>
<li>Terselenggaranya pendidikan tinggi berkualitas tinggi yang melahirkan lulusan berkarakter TAZKIA, unggul secara keilmuan dan kompetitif di tingkat nasional maupun internasional.</li>
<li>Tercapainya keunggulan riset dan inovasi dalam bidang industri halal, ekonomi syariah, <em>digital entrepreneurship</em>, dan pengembangan keilmuan Islam kontemporer.</li>
<li>Terwujudnya tata kelola universitas modern yang profesional, transparan, akuntabel, dan berorientasi mutu sesuai prinsip <em>good university governance</em>.</li>
<li>Meningkatnya kontribusi universitas bagi masyarakat, melalui program pengabdian dan pemberdayaan berbasis etika Islam dan ilmu pengetahuan terapan.</li>
<li>Terbentuknya ekosistem akademik berkelanjutan yang mendukung transformasi digital, internasionalisasi, dan kerja sama strategis lintas negara.</li>
<li>Terwujudnya universitas berdaya saing global, dengan reputasi unggul di bidang riset, inovasi, dan penguatan nilai moral serta spiritual dalam kehidupan akademik.</li>
</ol>
HTML;

        $nilai = <<<HTML
<ol>
<li><strong>T – Tauhid</strong><br>Segala sesuatu dilaksanakan didasarkan semata-mata untuk mencari ridha Allah SWT berdasarkan ketentuan dan kehendak-Nya. <em>Implementasi: penguatan spiritualitas dalam proses belajar-mengajar, riset, dan pengabdian masyarakat.</em></li>
<li><strong>A – Amanah</strong><br>Menjalankan tugas dan kepercayaan yang diberikan sesuai dengan standar dan komitmen yang telah dibuat. <em>Implementasi: penegakan integritas, kejujuran akademik, dan tata kelola yang transparan.</em></li>
<li><strong>Z – Zero Defect &amp; Quality</strong><br>Berusaha untuk menghindar dari kesalahan-kesalahan yang terulang dan berorientasi pada <em>best practice</em> dunia pendidikan. <em>Implementasi: sistem penjaminan mutu internal (SPMI) berbasis continuous improvement.</em></li>
<li><strong>K – Knowledge &amp; Competence</strong><br>Mendorong segenap <em>stakeholder</em> untuk mencintai ilmu, mengamalkannya serta memiliki kompetensi di bidangnya. <em>Implementasi: penguatan kurikulum, pelatihan SDM, dan riset berorientasi industri halal dan teknologi digital.</em></li>
<li><strong>I – Innovation &amp; Istiqamah</strong><br>Senantiasa berpegang teguh pada ketentuan Syariah dan memiliki gagasan-gagasan kreatif yang memberikan nilai tambah. <em>Implementasi: pengembangan riset inovatif dan startup berbasis etika serta keberlanjutan.</em></li>
<li><strong>A – Achievement through Teamwork</strong><br>Mencapai sasaran dan tujuan secara berjamaah dan karya kolektif. <em>Implementasi: kolaborasi lintas prodi, fakultas, dan mitra global dalam tridharma perguruan tinggi.</em></li>
</ol>
HTML;

        // Update atau buat dokumen universitas
        VisiMisiDokumen::updateOrCreate(
            [
                'visi_misi_periode_id' => $periode->id,
                'unit_kerja_id'        => $uniId,
            ],
            [
                'visi'       => trim($visi),
                'misi'       => trim($misi),
                'tujuan'     => trim($tujuan),
                'nilai'      => trim($nilai),
                'created_by' => $adminId,
            ]
        );

        $this->command->info("Visi Misi Universitas Islam Tazkia 2025–2049 berhasil di-seed.");
    }
}
