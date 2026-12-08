<?php

namespace Database\Seeders;

use App\Models\AkreditasiInstrument;
use App\Models\InstrumentCriteria;
use App\Models\InstrumentIndicator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Restruktur LAMDIK mengikuti matriks resmi IAPSK 3.0 — Lampiran Peraturan LAMDIK No. 5 Tahun
 * 2025 tentang Instrumen Akreditasi Program Studi Kependidikan (Buku 4, untuk Perpanjangan
 * Status Terakreditasi): 9 kriteria → 65 elemen, dinilai skala 1-4 (expert judgement/rubrik),
 * bobot tiap elemen bersumber dari dokumen, Σbobot = 100 persis (NA = Σ skor_i × bobot_i).
 *
 * BEDA dari LAMEMBA/LAMSPAK/BAN-PT yang sudah direstruktur sebelumnya: instrumen ini TETAP
 * memakai model skor 1-4 berbobot (metode_penilaian='weighted', paradigma lama), bukan
 * biner/ternary — jadi tidak perlu gate_no_zero/lam_biner. Status kelulusan HANYA biner:
 * NA≥200 → Terakreditasi (berlaku 5 tahun); NA<200 → Tidak Terakreditasi. TIDAK ADA tingkat
 * "Unggul" bertingkat masa berlaku pada dokumen sumber ini — grade_thresholds lama yang punya
 * unggul_3thn/unggul_5thn (321/361) tidak bersumber & dibuang.
 *
 * Otomasi LKPS: dari 65 elemen, hanya 6 yang auto_lkps (kode LD3-10, 11, 19, 53, 55, 59) karena
 * katalog metrik LKPS aplikasi (LkpsMetrikSeeder) baru punya 11 metrik mentah — elemen kuantitatif
 * resmi lain (mis. rekognisi kepakaran R_RD, dana penelitian per sumber dana, pelibatan mahasiswa
 * dalam riset/PkM, IPK/masa studi/waktu tunggu lulusan) butuh metrik yang belum tersedia, jadi
 * tetap 'rubrik' (dinilai manual oleh asesor/LPM berdasar deskriptor level 1-4 yang diringkas dari
 * dokumen). 3 dari 6 elemen auto juga APPROKSIMASI (produktivitas penelitian/publikasi/PkM dihitung
 * dari cacah total JML_PENELITIAN/JML_PUBLIKASI/JML_PKM, bukan rumus resmi berjenjang sumber dana
 * & tingkat nasional/internasional yang sebenarnya — proxy yang sama dipakai LAMEMBA/LAMDIK lama).
 *
 * Idempoten: elemen resmi di-upsert per kode (LD3-01..LD3-65); indikator lama (LD-1.1 dst, 17
 * baris generik warisan pola LAMEMBA) DIARSIP (is_arsip=1), tidak dihapus, agar capaian & tautan
 * justifikasi lama tetap utuh.
 */
class LamdikResmiSeeder extends Seeder
{
    public function run(): void
    {
        $inst = AkreditasiInstrument::where('kode', 'lamdik')->first();
        if (! $inst) { $this->command?->warn('Instrumen LAMDIK tidak ditemukan; lewati.'); return; }

        DB::transaction(function () use ($inst) {
            $inst->update([
                'metode_penilaian' => 'weighted',
                'skor_maksimal'    => 400, // NA = Σskor(1-4)×bobot, Σbobot=100 → maks 4×100=400
                'grade_thresholds' => ['terakreditasi' => 200], // SENGAJA biner saja — dok. sumber tak punya tingkat Unggul
                'deskripsi' => 'Instrumen Akreditasi Program Studi Kependidikan (IAPSK) 3.0 — Lampiran Peraturan LAMDIK No. 5 Tahun 2025, Buku 4 (untuk Perpanjangan Status Terakreditasi). 9 kriteria, 65 elemen, dinilai skala 1-4. Status: Terakreditasi (NA≥200, berlaku 5 tahun) / Tidak Terakreditasi.',
            ]);

            $kriteriaData = self::kriteria(); // kode(sama, reuse C1..C9) => [nama, bobot, kategori, urutan]
            $kritModel = [];
            foreach ($kriteriaData as $kode => [$nama, $bobot, $kategori, $urutan]) {
                $c = InstrumentCriteria::firstOrNew(['akreditasi_instrument_id' => $inst->id, 'kode' => $kode]);
                $c->nama     = $nama;
                $c->bobot    = $bobot;
                $c->kategori = $kategori;
                $c->urutan   = $urutan;
                $c->save();
                $kritModel[$kode] = $c;
            }

            $struktur = self::struktur();
            $auto     = self::autoLkps();
            $kodeResmi = [];

            $n = 0;
            foreach ($struktur as $urut => [$kritKode, $nama, $bobot, $kategori, $deskriptor]) {
                $kode = sprintf('LD3-%02d', $urut);
                $kodeResmi[] = $kode;
                $c = $kritModel[$kritKode];

                $a = $auto[$urut] ?? null;

                InstrumentIndicator::updateOrCreate(
                    ['instrument_criteria_id' => $c->id, 'kode' => $kode],
                    [
                        'nama'              => $nama,
                        'bobot'             => $bobot,
                        'skor_maks'         => 4,
                        'tipe_data'         => $a ? 'kuantitatif' : 'kualitatif',
                        'metode_skor'       => $a ? 'auto_lkps' : 'rubrik',
                        'satuan'            => $a['satuan'] ?? null,
                        'formula'           => $a['formula'] ?? null,
                        'rentang_tahun'     => $a['rentang_tahun'] ?? 1,
                        'offset_tahun'      => 0,
                        'lkps_ambang'       => $a['ambang'] ?? null,
                        'rubrik'            => null,
                        'rubrik_deskriptor' => $a ? null : $deskriptor,
                        'kategori'          => $kategori,
                        'dimensi'           => null,
                        'syarat_perlu'      => false,
                        'is_arsip'          => false,
                        'urutan'            => $urut,
                    ]
                );
                $n++;
            }

            // Arsipkan indikator lama non-resmi (pola generik warisan LAMEMBA, kode LD-x.y).
            $semuaKritIds = InstrumentCriteria::where('akreditasi_instrument_id', $inst->id)->pluck('id');
            InstrumentIndicator::whereIn('instrument_criteria_id', $semuaKritIds)
                ->whereNotIn('kode', $kodeResmi)
                ->update(['is_arsip' => true]);

            $this->command?->info("LAMDIK resmi (IAPSK 3.0): {$n} elemen di-upsert (Σbobot=" . array_sum(array_column($struktur, 2)) . "); indikator lama diarsip.");
        });
    }

    /** kode kriteria (reuse C1..C9) => [nama resmi, bobot (Σelemen), kategori label, urutan] */
    private static function kriteria(): array
    {
        return [
            'C1' => ['Visi Keilmuan Program Studi', 5.25, 'umum', 1],
            'C2' => ['Tata Pamong dan Tata Kelola UPPS', 5.75, 'umum', 2],
            'C3' => ['Mahasiswa', 14.00, 'input', 3],
            'C4' => ['Dosen dan Tenaga Kependidikan', 10.25, 'input', 4],
            'C5' => ['Keuangan, Sarana, dan Prasarana Pendidikan', 7.75, 'input', 5],
            'C6' => ['Pendidikan', 32.75, 'proses', 6],
            'C7' => ['Penelitian', 12.25, 'proses', 7],
            'C8' => ['Pengabdian kepada Masyarakat', 4.50, 'proses', 8],
            'C9' => ['Penjaminan Mutu', 7.50, 'output', 9],
        ];
    }

    /** 6 elemen auto_lkps: urutan => [formula, ambang, satuan, rentang_tahun]. Sisanya 'rubrik'. */
    private static function autoLkps(): array
    {
        return [
            10 => [ // Kualitas Input Mahasiswa — rasio pendaftar:diterima (proxy lulus seleksi)
                'formula' => 'JML_PENDAFTAR / JML_DITERIMA', 'satuan' => 'rasio', 'rentang_tahun' => 1,
                'ambang'  => ['arah' => 'naik', 'bands' => [['batas' => 4, 'skor' => 4], ['batas' => 3, 'skor' => 3], ['batas' => 2, 'skor' => 2]]],
            ],
            11 => [ // Rasio DTPS:Mahasiswa — rentang ideal rumpun Sosial Humaniora (Tadris IPS)
                'formula' => 'JML_MHS_AKTIF / JML_DOSEN_TETAP', 'satuan' => 'rasio', 'rentang_tahun' => 1,
                'ambang'  => ['tipe' => 'rentang', 'ideal_min' => 25, 'ideal_max' => 35, 'nol_bawah' => 0, 'nol_atas' => 50, 'skor' => 4],
            ],
            19 => [ // Kualifikasi Akademik DTPS — proxy %Doktor saja (bagian jabatan akademik tak ada metriknya)
                'formula' => 'JML_DOSEN_S3 / JML_DOSEN_TETAP * 100', 'satuan' => '%', 'rentang_tahun' => 1,
                'ambang'  => ['arah' => 'naik', 'bands' => [['batas' => 50, 'skor' => 4], ['batas' => 30, 'skor' => 3], ['batas' => 15, 'skor' => 2]]],
            ],
            53 => [ // Produktivitas Penelitian DTPS — proxy cacah total (rumus resmi berjenjang sumber dana)
                'formula' => 'JML_PENELITIAN', 'satuan' => 'judul', 'rentang_tahun' => 3,
                'ambang'  => ['arah' => 'naik', 'bands' => [['batas' => 30, 'skor' => 4], ['batas' => 20, 'skor' => 3], ['batas' => 10, 'skor' => 2]]],
            ],
            55 => [ // Jumlah Publikasi Karya Ilmiah DTPS — proxy cacah total
                'formula' => 'JML_PUBLIKASI', 'satuan' => 'judul', 'rentang_tahun' => 3,
                'ambang'  => ['arah' => 'naik', 'bands' => [['batas' => 20, 'skor' => 4], ['batas' => 10, 'skor' => 3], ['batas' => 5, 'skor' => 2]]],
            ],
            59 => [ // Produktivitas PkM DTPS — proxy cacah total
                'formula' => 'JML_PKM', 'satuan' => 'kegiatan', 'rentang_tahun' => 3,
                'ambang'  => ['arah' => 'naik', 'bands' => [['batas' => 20, 'skor' => 4], ['batas' => 12, 'skor' => 3], ['batas' => 6, 'skor' => 2]]],
            ],
        ];
    }

    /**
     * 65 elemen resmi. Baris: urutan(1-65) => [kriteria(C1-C9), nama elemen, bobot, kategori,
     * rubrik_deskriptor level 4..1 (diringkas dari harkat penskoran dokumen; null utk elemen auto)].
     */
    private static function struktur(): array
    {
        return [
            // C1 — Visi Keilmuan Program Studi (Σ5,25)
            1 => ['C1', 'Ketepatan Rumusan Visi Keilmuan PS', 1.00, 'proses', [
                '4' => 'Rumusan visi memenuhi 5 aspek: tepat, kekhasan PS, visioner, relevan IPTEKS, selaras visi kelembagaan.',
                '3' => 'Memenuhi 4 aspek.', '2' => 'Memenuhi 3 aspek.', '1' => 'Memenuhi <3 aspek.',
            ]],
            2 => ['C1', 'Sosialisasi dan Tingkat Pemahaman Visi Keilmuan PS', 1.25, 'proses', [
                '4' => 'Sosialisasi ≥5 cara, evaluasi pemahaman dilakukan 1x/3thn, ada tindak lanjut.',
                '3' => '4 cara, evaluasi 1x/3thn, ada tindak lanjut.',
                '2' => '3 cara, evaluasi 1x/3thn, tindak lanjut tanpa bukti.',
                '1' => '<3 cara atau tidak ada evaluasi pemahaman.',
            ]],
            3 => ['C1', 'Peran Visi Keilmuan dalam Pelaksanaan Tridharma PT', 1.50, 'proses', [
                '4' => 'Visi keilmuan menjadi rujukan ≥4 kegiatan (kurikulum, pembelajaran, penelitian, PkM).',
                '3' => 'Rujukan bagi 3 kegiatan.', '2' => 'Rujukan bagi 2 kegiatan.', '1' => 'Rujukan bagi <2 kegiatan.',
            ]],
            4 => ['C1', 'Evaluasi dan Refleksi terhadap Kriteria Visi Keilmuan PS dan Tindak Lanjut', 1.50, 'proses', [
                '4' => 'Evaluasi memenuhi 5 aspek & tindak lanjut memenuhi 5 aspek.',
                '3' => 'Evaluasi 4 aspek & tindak lanjut 4 aspek.',
                '2' => 'Evaluasi 3 aspek & tindak lanjut 3 aspek.',
                '1' => 'Evaluasi/tindak lanjut memenuhi <3 aspek.',
            ]],

            // C2 — Tata Pamong dan Tata Kelola UPPS (Σ5,75)
            5 => ['C2', 'Keberadaan Tata Pamong', 1.25, 'proses', [
                '4' => 'Struktur tata pamong 5 aspek lengkap & memenuhi 5 prinsip good governance.',
                '3' => '5 aspek & 4 prinsip.', '2' => '4 aspek & 3 prinsip.', '1' => '<3 aspek atau <3 prinsip.',
            ]],
            6 => ['C2', 'Pelaksanaan Tata Kelola', 1.50, 'proses', [
                '4' => 'Tata kelola mencakup 6 aspek (perencanaan, pengorganisasian, penempatan personel, pelaksanaan, pengendalian/pengawasan, pelaporan tindak lanjut).',
                '3' => '5 aspek.', '2' => '4 aspek.', '1' => '<4 aspek.',
            ]],
            7 => ['C2', 'Kerja Sama Tridharma Perguruan Tinggi', 1.50, 'proses', [
                '4' => 'Kerja sama luas (internasional/nasional/wilayah) & efektif — kontribusi nyata, berkelanjutan, terukur bagi mutu & reputasi PS.',
                '3' => 'Kerja sama memadai, efektivitasnya teranalisis sebagian.',
                '2' => 'Kerja sama terbatas, analisis keefektifan minim.',
                '1' => 'Kerja sama minim/tidak ada, tanpa analisis keefektifan.',
            ]],
            8 => ['C2', 'Evaluasi dan Refleksi terhadap Kriteria Tata Pamong dan Tata Kelola UPPS dan Tindak Lanjut', 1.50, 'proses', [
                '4' => 'Evaluasi & tindak lanjut memenuhi 5 aspek.', '3' => 'Memenuhi 4 aspek.',
                '2' => 'Memenuhi 3 aspek.', '1' => 'Memenuhi <3 aspek.',
            ]],

            // C3 — Mahasiswa (Σ14,00)
            9 => ['C3', 'Pelaksanaan Penerimaan Mahasiswa Baru', 1.25, 'input', [
                '4' => 'Seleksi mahasiswa baru memenuhi 6 prinsip (kualitas, keadilan, inklusivitas, transparansi, akuntabilitas, fleksibilitas).',
                '3' => '5 prinsip.', '2' => '4 prinsip.', '1' => '<4 prinsip.',
            ]],
            10 => ['C3', 'Kualitas Input Mahasiswa', 1.25, 'input', null], // AUTO
            11 => ['C3', 'Rasio Jumlah DTPS terhadap Jumlah Mahasiswa', 1.25, 'input', null], // AUTO
            12 => ['C3', 'Ketersediaan, Aksesibilitas, dan Kualitas Layanan Mahasiswa', 1.25, 'input', [
                '4' => '7 jenis layanan tersedia & dapat diakses semua mahasiswa dengan kualitas baik.',
                '3' => '4 jenis layanan lengkap + 1-2 jenis lainnya.', '2' => '4 jenis layanan, kualitas terbatas.', '1' => '<4 jenis layanan.',
            ]],
            13 => ['C3', 'Perlindungan Mahasiswa', 1.50, 'input', [
                '4' => '4 aspek lengkap (unit/satgas, panduan, sosialisasi & pelatihan, bukti pelaksanaan) utk perundungan/pelecehan seksual/intoleransi.',
                '3' => '3 aspek.', '2' => '2 aspek.', '1' => '≤1 aspek.',
            ]],
            14 => ['C3', 'Prestasi Akademik dan Non-Akademik Mahasiswa', 2.00, 'input', [
                '4' => 'Prestasi internasional/nasional tinggi & kontribusinya (reputasi PS, jejaring, profil lulusan) teranalisis.',
                '3' => 'Prestasi nasional/wilayah memadai, analisis kontribusi sebagian.',
                '2' => 'Prestasi terbatas, analisis minim.', '1' => 'Prestasi sangat minim/tidak ada, tanpa analisis.',
            ]],
            15 => ['C3', 'Produktivitas Karya Inovatif dan/atau Publikasi Ilmiah Mahasiswa', 2.50, 'input', [
                '4' => '≥20% mahasiswa menghasilkan karya inovatif/publikasi ilmiah/karya seni.', '3' => '≥15%.', '2' => '≥10%.', '1' => '<10%.',
            ]],
            16 => ['C3', 'Kepuasan Mahasiswa', 1.50, 'input', [
                '4' => 'Tingkat kepuasan mahasiswa (TKM) ≥75% & pengukuran memenuhi 6 aspek (instrumen valid, tiap akhir semester, dianalisis, direview, ditindaklanjuti, dipublikasikan).',
                '3' => '50%≤TKM<75%.', '2' => '25%≤TKM<50%.', '1' => 'TKM<25%.',
            ]],
            17 => ['C3', 'Evaluasi dan Refleksi terhadap Kriteria Mahasiswa dan Tindak Lanjut', 1.50, 'input', [
                '4' => 'Evaluasi & tindak lanjut memenuhi 5 aspek.', '3' => '4 aspek.', '2' => '3 aspek.', '1' => '<3 aspek.',
            ]],

            // C4 — Dosen dan Tenaga Kependidikan (Σ10,25)
            18 => ['C4', 'Pelaksanaan Seleksi Dosen dan Tenaga Kependidikan', 1.25, 'input', [
                '4' => 'Seleksi memenuhi 6 aspek (analisis kebutuhan, pengumuman transparan, seleksi berbasis kompetensi, metode beragam, pengumuman hasil, kesempatan banding).',
                '3' => '5 aspek.', '2' => '4 aspek.', '1' => '<4 aspek.',
            ]],
            19 => ['C4', 'Kualifikasi Akademik dan Jabatan Akademik DTPS', 1.50, 'input', null], // AUTO (proxy %S3)
            20 => ['C4', 'Beban Kerja DTPS', 1.25, 'input', [
                '4' => 'Beban kerja DTPS ideal 12-16 sks ekuivalen (BKD) dalam setahun terakhir.',
                '3' => 'Sedikit di luar rentang ideal (6-12 atau 16-18).', '2' => 'Jauh di luar rentang ideal.', '1' => 'BKD<6 atau >18 (jauh dari ideal, tanpa analisis distribusi).',
            ]],
            21 => ['C4', 'Pengakuan Kepakaran DTPS', 1.75, 'input', [
                '4' => 'Rekognisi kepakaran DTPS memadai (R_RD≥1) — mis. visiting scholar/lecturer, keynote/invited speaker, editor jurnal, staf ahli/konsultan.',
                '3' => 'R_RD mendekati 1.', '2' => 'R_RD rendah.', '1' => 'Tidak ada rekognisi kepakaran DTPS (R_RD=0).',
            ]],
            22 => ['C4', 'Pengembangan Kompetensi DTPS', 1.75, 'input', [
                '4' => '≥80% DTPS mengikuti pengembangan kompetensi (academic recharging, sertifikasi BNSP/internasional, workshop ≥32jam, seminar/konferensi) 3 tahun terakhir.',
                '3' => '70%≤N<80%.', '2' => '60%≤N<70%.', '1' => '<60%.',
            ]],
            23 => ['C4', 'Pengembangan Kompetensi Tenaga Kependidikan', 1.25, 'input', [
                '4' => '≥40% tenaga kependidikan mengikuti pengembangan kompetensi (studi lanjut, sertifikasi, workshop ≥16jam) 3 tahun terakhir.',
                '3' => '25%≤N<40%.', '2' => '10%≤N<25%.', '1' => '<10%.',
            ]],
            24 => ['C4', 'Evaluasi dan Refleksi terhadap Kriteria Dosen dan Tenaga Kependidikan dan Tindak Lanjut', 1.50, 'input', [
                '4' => 'Evaluasi & tindak lanjut memenuhi 5 aspek.', '3' => '4 aspek.', '2' => '3 aspek.', '1' => '<3 aspek.',
            ]],

            // C5 — Keuangan, Sarana, dan Prasarana Pendidikan (Σ7,75)
            25 => ['C5', 'Perencanaan dan Pengelolaan Keuangan', 1.00, 'input', [
                '4' => 'Prinsip keuangan transparan tercermin dari 5 aspek (perencanaan, pelaksanaan, evaluasi, tindak lanjut, berbasis sistem informasi).',
                '3' => '4 aspek.', '2' => '3 aspek.', '1' => '<3 aspek.',
            ]],
            26 => ['C5', 'Penggunaan Anggaran', 1.50, 'input', [
                '4' => 'Biaya operasional ≥18jt/mhs/thn, dana penelitian ≥10jt/dosen/thn, dana PkM ≥5jt/dosen/thn, + analisis dampak 2 aspek.',
                '3' => '10-18jt / 7-10jt / 3-5jt, analisis 1 aspek.', '2' => '5-10jt / 4-7jt / 1-3jt.', '1' => '<5jt / <4jt / <1jt, tanpa analisis.',
            ]],
            27 => ['C5', 'Ketersediaan dan Aksesibilitas Sarana dan Prasarana Utama Pendidikan', 1.25, 'input', [
                '4' => '7 aspek (kelengkapan, kualitas, aksesibilitas, keterawatan, kemutakhiran, kemanfaatan, analisis dampak).',
                '3' => '5-6 aspek.', '2' => '3-4 aspek.', '1' => '<3 aspek.',
            ]],
            28 => ['C5', 'Ketersediaan dan Aksesibilitas Teknologi Informasi', 1.25, 'input', [
                '4' => '7 aspek (kelengkapan, kualitas, kemutakhiran, keterintegrasian, keterawatan, aksesibilitas, analisis dampak) platform digital TI.',
                '3' => '5-6 aspek.', '2' => '3-4 aspek.', '1' => '<3 aspek.',
            ]],
            29 => ['C5', 'Keamanan, Keselamatan, dan Kesehatan Lingkungan (K3L)', 1.25, 'input', [
                '4' => '5 aspek (kebijakan, sistem manajemen, sarana-fasilitas, sosialisasi/edukasi, audit berkala) pemenuhan standar K3L.',
                '3' => '4 aspek.', '2' => '3 aspek.', '1' => '<3 aspek.',
            ]],
            30 => ['C5', 'Evaluasi dan Refleksi terhadap Kriteria Keuangan, Sarana, dan Prasarana Pendidikan dan Tindak Lanjut', 1.50, 'input', [
                '4' => 'Evaluasi & tindak lanjut memenuhi 5 aspek.', '3' => '4 aspek.', '2' => '3 aspek.', '1' => '<3 aspek.',
            ]],

            // C6 — Pendidikan (Σ32,75)
            31 => ['C6', 'Pengembangan Kurikulum', 1.50, 'proses', [
                '4' => 'Kurikulum OBE disusun 6 tahapan sistematis (evaluasi, penyusunan, review, pelaksanaan, evaluasi & tindak lanjut) & memenuhi 7 karakteristik kurikulum baik.',
                '3' => '5 tahapan & 6 karakteristik.', '2' => '4 tahapan & 5 karakteristik.', '1' => '<4 tahapan atau <5 karakteristik.',
            ]],
            32 => ['C6', 'Pelaksanaan Pembelajaran', 2.00, 'proses', [
                '4' => 'Pembelajaran memenuhi 8 aspek (sesuai RPS, suasana kondusif-inklusif, realisasi CPL via sub-CPMK, fleksibel luring/daring/hybrid, assessment for learning, integrasi riset/PkM, TI relevan, refleksi).',
                '3' => '6-7 aspek.', '2' => '4-5 aspek.', '1' => '<4 aspek.',
            ]],
            33 => ['C6', 'Integrasi Penelitian dan/atau PkM dalam Pembelajaran', 2.00, 'proses', [
                '4' => 'Integrasi penuh (≥3 aspek) + ≥50% DTPS mengintegrasikan hasil riset/PkM + ≥25% mata kuliah inti berbasis integrasi.',
                '3' => 'Integrasi sebagian, 30-50% DTPS, 15-25% MK.', '2' => 'Integrasi minim, 10-30% DTPS, <15% MK.', '1' => 'Tidak ada integrasi.',
            ]],
            34 => ['C6', 'Penilaian Pembelajaran', 2.00, 'proses', [
                '4' => '5 aspek (sesuai tujuan/sub-CPMK, teknik bervariasi, tingkat kesulitan proporsional, umpan balik konstruktif, kesempatan banding).',
                '3' => '4 aspek.', '2' => '3 aspek.', '1' => '<3 aspek.',
            ]],
            35 => ['C6', 'Perkuliahan Microteaching atau Keterampilan Sejenis', 2.00, 'proses', [
                '4' => 'Lab microteaching lengkap & berfungsi, praktik ≥3x/semester, melatih 8 keterampilan dasar mengajar, ada refleksi diri mahasiswa.',
                '3' => 'Praktik ≥2x/semester, 8 keterampilan, refleksi.', '2' => 'Praktik ≥1x/semester, keterampilan/refleksi terbatas.', '1' => 'Tidak ada lab microteaching atau praktik melatih <8 keterampilan.',
            ]],
            36 => ['C6', 'Magang Kependidikan', 1.75, 'proses', [
                '4' => '7 aspek (kerja sama mitra, panduan, unit pelaksana, laporan pelaksanaan, monev, tindak lanjut, analisis keefektifan) & durasi 3-6 bulan.',
                '3' => '6 aspek, durasi 2-3 bulan.', '2' => '5 aspek, durasi 1-2 bulan.', '1' => '<5 aspek, durasi <1 bulan.',
            ]],
            37 => ['C6', 'Pembimbingan Magang Kependidikan', 1.50, 'proses', [
                '4' => '6 aspek (aksesibilitas, frekuensi memadai, umpan balik, refleksi tiap praktik, dokumentasi lengkap, analisis keefektifan) & ≥4x kunjungan.',
                '3' => '≥3x kunjungan.', '2' => '2x kunjungan.', '1' => '1x kunjungan, <4 aspek.',
            ]],
            38 => ['C6', 'Peningkatan Suasana Akademik', 1.50, 'proses', [
                '4' => '≥4x/semester kegiatan di luar kelas, memenuhi 4 aspek (beragam, intensif-berkelanjutan, relevan visi keilmuan, terdokumentasi).',
                '3' => '2-3x/semester, 3 aspek.', '2' => '1x/semester, 2 aspek.', '1' => '<1x/semester, ≤1 aspek.',
            ]],
            39 => ['C6', 'Pembimbingan Tugas Akhir', 1.75, 'proses', [
                '4' => 'Panduan & sistem informasi TA lengkap-dipakai penuh, rasio pembimbing:mahasiswa 1:1-6, frekuensi bimbingan ≥16x, ada analisis keefektifan.',
                '3' => 'Rasio 1:7-12, bimbingan 14-15x.', '2' => 'Rasio 1:13-18, bimbingan 12-13x.', '1' => 'Rasio >1:18, bimbingan <12x, tanpa analisis.',
            ]],
            40 => ['C6', 'Indeks Prestasi Kumulatif (IPK) Rata-Rata Lulusan', 1.00, 'proses', [
                '4' => 'Rata-rata IPK lulusan 3 tahun terakhir ≥3,25.', '3' => 'Mendekati 3,25 (skala linear 2,00-3,25).', '2' => 'Sekitar pertengahan skala.', '1' => 'IPK<2,00.',
            ]],
            41 => ['C6', 'Masa Studi Lulusan', 1.50, 'proses', [
                '4' => 'Rata-rata masa studi lulusan 3,5-4,0 tahun.', '3' => '4,0-5,0 tahun.', '2' => 'Mendekati 5 tahun.', '1' => '>5 tahun.',
            ]],
            42 => ['C6', 'Kelulusan Tepat Waktu', 1.50, 'proses', [
                '4' => '≥50% mahasiswa lulus sesuai masa tempuh kurikulum.', '3' => 'Sekitar 35-50%.', '2' => 'Sekitar 15-35%.', '1' => '<15%.',
            ]],
            43 => ['C6', 'Keberhasilan Studi Mahasiswa', 1.50, 'proses', [
                '4' => '≥85% mahasiswa berhasil menyelesaikan studi.', '3' => 'Sekitar 65-85%.', '2' => 'Sekitar 45-65%.', '1' => '<45%.',
            ]],
            44 => ['C6', 'Tracer Study', 1.50, 'proses', [
                '4' => 'Tracer study memenuhi 6 aspek (terkoordinasi PT/UPPS, regular tahunan & terdokumentasi, instrumen lengkap, target lulusan TS-4 s.d TS-2, dianalisis, hasil disosialisasikan & dipakai).',
                '3' => '5 aspek.', '2' => '4 aspek.', '1' => '<4 aspek atau tidak dilaksanakan.',
            ]],
            45 => ['C6', 'Kesiapkerjaan, Kewirausahaan, dan Studi Lanjut', 1.25, 'proses', [
                '4' => '≥80% lulusan bekerja/wirausaha/studi lanjut S2/mengikuti PPG.', '3' => '60-80%.', '2' => '40-60%.', '1' => '<40%.',
            ]],
            46 => ['C6', 'Waktu Tunggu mendapatkan Pekerjaan Pertama', 1.00, 'proses', [
                '4' => 'Waktu tunggu mendapat pekerjaan pertama <6 bulan.', '3' => '6-12 bulan.', '2' => 'Mendekati 12 bulan.', '1' => '>12 bulan.',
            ]],
            47 => ['C6', 'Kesesuaian Bidang Kerja Lulusan', 1.00, 'proses', [
                '4' => '≥60% lulusan bekerja sesuai bidang keilmuan PS.', '3' => 'Sekitar 15-60%.', '2' => 'Mendekati 15%.', '1' => '≤15%.',
            ]],
            48 => ['C6', 'Kepuasan Pengguna Lulusan', 1.50, 'proses', [
                '4' => 'Tingkat kepuasan pengguna tinggi pada 9 aspek (etika, keahlian bidang ilmu, bahasa asing, TI, komunikasi, kerja sama, pengembangan diri, berpikir kritis, kreativitas).',
                '3' => 'Sedang-tinggi.', '2' => 'Sedang.', '1' => 'Rendah atau tidak dievaluasi.',
            ]],
            49 => ['C6', 'Asesmen Pencapaian CPL', 2.00, 'proses', [
                '4' => 'Asesmen pencapaian CPL pada mata kuliah penciri keilmuan PS minimal 20%, didukung bukti sahih, evaluasi rinci-komprehensif & tindak lanjut lengkap.',
                '3' => '≥15%, evaluasi terbatas.', '2' => '≥10%, evaluasi umum.', '1' => '<10% atau tanpa evaluasi/tindak lanjut.',
            ]],
            50 => ['C6', 'Evaluasi Kurikulum', 1.50, 'proses', [
                '4' => '5 aspek (evaluasi mikro ≤1thn sekali, makro ≤5thn sekali, acuan kebijakan/visi keilmuan/IPTEKS/IDUKA/abad-21, melibatkan stakeholder internal-eksternal, terdokumentasi lengkap).',
                '3' => '4 aspek.', '2' => '3 aspek.', '1' => '<3 aspek.',
            ]],
            51 => ['C6', 'Evaluasi dan Refleksi terhadap Kriteria Pendidikan dan Tindak Lanjut', 1.50, 'proses', [
                '4' => 'Evaluasi & tindak lanjut memenuhi 5 aspek.', '3' => '4 aspek.', '2' => '3 aspek.', '1' => '<3 aspek.',
            ]],

            // C7 — Penelitian (Σ12,25)
            52 => ['C7', 'Peta Jalan Penelitian', 1.00, 'proses', [
                '4' => '4 aspek (mendukung visi keilmuan PS, fokus & tahapan jelas, didukung SDM kompeten, dianalisis ketepatan/relevansinya).',
                '3' => '3 aspek.', '2' => '2 aspek.', '1' => '1 aspek.',
            ]],
            53 => ['C7', 'Produktivitas Penelitian DTPS', 2.25, 'proses', null], // AUTO (proxy cacah)
            54 => ['C7', 'Pelibatan Mahasiswa dalam Penelitian DTPS', 1.00, 'proses', [
                '4' => '≥75% judul penelitian DTPS melibatkan mahasiswa program studi.', '3' => 'Sekitar 55-75%.', '2' => 'Sekitar 35-55%.', '1' => '<35% atau tidak ada.',
            ]],
            55 => ['C7', 'Jumlah Publikasi Karya Ilmiah DTPS', 2.50, 'proses', null], // AUTO (proxy cacah)
            56 => ['C7', 'Jumlah DTPS yang melakukan Publikasi Karya Ilmiah', 2.00, 'proses', [
                '4' => '≥20% DTPS mempublikasikan di jurnal nasional terakreditasi minimal Sinta 4 dan/atau internasional sbg penulis pertama/corresponding author.',
                '3' => '15-20%.', '2' => '10-15%.', '1' => '<10%.',
            ]],
            57 => ['C7', 'Jumlah Artikel Ilmiah DTPS yang Disitasi', 2.00, 'proses', [
                '4' => 'Rasio artikel disitasi per DTPS ≥9 (3 tahun terakhir).', '3' => '6 ≤ rasio < 9.', '2' => '3 ≤ rasio < 6.', '1' => '<3.',
            ]],
            58 => ['C7', 'Evaluasi dan Refleksi terhadap Kriteria Penelitian dan Tindak Lanjut', 1.50, 'proses', [
                '4' => 'Evaluasi & tindak lanjut memenuhi 5 aspek.', '3' => '4 aspek.', '2' => '3 aspek.', '1' => '<3 aspek.',
            ]],

            // C8 — Pengabdian kepada Masyarakat (Σ4,50)
            59 => ['C8', 'Produktivitas PkM DTPS', 2.00, 'proses', null], // AUTO (proxy cacah)
            60 => ['C8', 'Pelibatan Mahasiswa dalam PkM DTPS', 1.00, 'proses', [
                '4' => '≥75% judul PkM DTPS melibatkan mahasiswa program studi.', '3' => 'Sekitar 55-75%.', '2' => 'Sekitar 35-55%.', '1' => '<35% atau tidak ada.',
            ]],
            61 => ['C8', 'Evaluasi dan Refleksi terhadap Kriteria Pengabdian kepada Masyarakat dan Tindak Lanjut', 1.50, 'proses', [
                '4' => 'Evaluasi & tindak lanjut memenuhi 5 aspek.', '3' => '4 aspek.', '2' => '3 aspek.', '1' => '<3 aspek.',
            ]],

            // C9 — Penjaminan Mutu (Σ7,50)
            62 => ['C9', 'Terbentuknya Unsur Pelaksana Penjaminan Mutu', 1.75, 'output', [
                '4' => '4 aspek (SK pembentukan unit penjaminan mutu, struktur organisasi, deskripsi kerja personil, personil kompeten di bidang penjaminan mutu).',
                '3' => '3 aspek.', '2' => '2 aspek.', '1' => '<2 aspek.',
            ]],
            63 => ['C9', 'Ketersediaan Perangkat Penjaminan Mutu', 1.75, 'output', [
                '4' => '4 perangkat SPMI lengkap (kebijakan SPMI, pedoman siklus PPEPP, standar/kriteria penyelenggaraan, tata cara pendokumentasian) + TI lengkap-andal.',
                '3' => '4 perangkat + TI terbatas.', '2' => '4 perangkat sesuai SN Dikti saja, tanpa TI.', '1' => '<4 perangkat, tanpa pemanfaatan TI.',
            ]],
            64 => ['C9', 'Pelaksanaan SPMI dengan Siklus PPEPP Standar Pendidikan Tinggi', 2.50, 'output', [
                '4' => 'SPMI berbasis TI, lengkap 5 tahap siklus PPEPP (Penetapan, Pelaksanaan, Evaluasi, Pengendalian, Peningkatan) utk SN Dikti & standar PT.',
                '3' => '5 tahap PPEPP tanpa basis TI penuh.', '2' => 'PPEPP hanya mencakup SN Dikti (belum standar PT).', '1' => 'SPMI tidak dilaksanakan melalui siklus PPEPP.',
            ]],
            65 => ['C9', 'Evaluasi dan Refleksi terhadap Kriteria Penjaminan Mutu dan Tindak Lanjut', 1.50, 'output', [
                '4' => 'Evaluasi & tindak lanjut memenuhi 5 aspek.', '3' => '4 aspek.', '2' => '3 aspek.', '1' => '<3 aspek.',
            ]],
        ];
    }
}
