<?php

namespace App\Http\Controllers;

use App\Models\AkreditasiProses;
use App\Models\AmiJadwal;
use App\Models\AmiPeriode;
use App\Models\AmiTemuan;
use App\Models\MonevPelaksanaan;
use App\Models\MonevPeriode;
use App\Models\Rtm;
use App\Models\SurveiTemplate;
use App\Models\TracerAlumni;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

class ReportController extends Controller
{
    // ===== MONEV =====
    public function monevPdf(MonevPeriode $periode)
    {
        $pelaksanaans = MonevPelaksanaan::where('monev_periode_id', $periode->id)
            ->with(['sasaranMutu', 'standarMutu', 'unitKerja'])
            ->orderBy('created_at')
            ->get();

        $rekap = [
            'total'          => $pelaksanaans->count(),
            'memenuhi'       => $pelaksanaans->where('status_capaian', 'memenuhi')->count(),
            'melampaui'      => $pelaksanaans->where('status_capaian', 'melampaui')->count(),
            'belum_memenuhi' => $pelaksanaans->where('status_capaian', 'belum_memenuhi')->count(),
            'menyimpang'     => $pelaksanaans->where('status_capaian', 'menyimpang')->count(),
            'avg_capaian'    => round($pelaksanaans->avg('persen_capaian') ?? 0, 1),
        ];

        $pdf = Pdf::loadView('reports.monev', compact('periode', 'pelaksanaans', 'rekap'))
            ->setPaper('a4', 'landscape');

        return $pdf->download("Laporan-Monev-{$periode->kode}.pdf");
    }

    public function monevExcel(MonevPeriode $periode)
    {
        $pelaksanaans = MonevPelaksanaan::where('monev_periode_id', $periode->id)
            ->with(['sasaranMutu', 'standarMutu', 'unitKerja'])
            ->orderBy('created_at')
            ->get();

        return $this->streamXlsx("Laporan-Monev-{$periode->kode}.xlsx", function (Writer $w) use ($periode, $pelaksanaans) {
            $headerStyle = $this->headerStyle();

            $w->addRow(Row::fromValues(["LAPORAN MONITORING & EVALUASI"]));
            $w->addRow(Row::fromValues(["Periode: " . $periode->nama]));
            $w->addRow(Row::fromValues([]));

            $w->addRow(Row::fromValuesWithStyle([
                'No', 'Indikator', 'Sasaran Mutu', 'Standar', 'Unit Kerja',
                'Target', 'Capaian', 'Satuan', 'Deviasi', '% Capaian', 'Status', 'Analisis',
            ], $headerStyle));

            foreach ($pelaksanaans as $i => $p) {
                $w->addRow(Row::fromValues([
                    $i + 1,
                    $p->indikator,
                    $p->sasaranMutu?->nama ?? '-',
                    $p->standarMutu?->nama ?? '-',
                    $p->unitKerja?->nama ?? '-',
                    $p->target,
                    $p->capaian,
                    $p->satuan,
                    $p->deviasi,
                    $p->persen_capaian,
                    $p->statusLabel(),
                    strip_tags($p->analisis ?? ''),
                ]));
            }
        });
    }

    // ===== AMI =====
    public function amiPdf(AmiPeriode $periode)
    {
        $temuans = AmiTemuan::whereHas('jadwal', fn($q) => $q->where('ami_periode_id', $periode->id))
            ->with(['jadwal.auditiUnit', 'jadwal.periode.tahunAkademik', 'jadwal.leadAuditor', 'standarMutu', 'carRtls'])
            ->get();

        $rekap = [
            'total'        => $temuans->count(),
            'major'        => $temuans->where('kategori', 'major')->count(),
            'minor'        => $temuans->where('kategori', 'minor')->count(),
            'observasi'    => $temuans->where('kategori', 'observasi')->count(),
            'open'         => $temuans->whereIn('status_tindak_lanjut', ['open', 'in_progress'])->count(),
            'closed'       => $temuans->where('status_tindak_lanjut', 'closed')->count(),
        ];

        $pdf = Pdf::loadView('reports.ami', compact('periode', 'temuans', 'rekap'))
            ->setPaper('a4', 'landscape');

        return $pdf->download("Laporan-AMI-{$periode->kode}.pdf");
    }

    /** Laporan AMI JILID (format resmi LPM): sampul, halaman judul, pendahuluan, per-auditi, kesimpulan. */
    public function amiLaporanJilid(AmiPeriode $periode)
    {
        // Jilid dirender DUA lintasan (rekam nomor halaman → cetak dgn Daftar Isi) + DomPDF boros memori
        // → naikkan batas memori & waktu khusus operasi ini (limit global 128M kerap tak cukup).
        @ini_set('memory_limit', '1024M');
        @set_time_limit(300);

        $periode->load('tahunAkademik');
        $ketua   = $periode->ketuaTim()->with('user')->first();
        $anggota = $periode->timAuditors()->wherePivot('peran', '!=', 'ketua')->with('user')->get();

        // Auditi mengikuti urutan jadwal.
        $jadwals = AmiJadwal::where('ami_periode_id', $periode->id)->whereNotNull('auditi_unit_id')
            ->with('auditiUnit.parent')->orderBy('id')->get();
        $auditiUnitIds = $jadwals->pluck('auditi_unit_id')->unique()->values();
        $auditiUnits = $auditiUnitIds
            ->map(fn ($id) => $jadwals->firstWhere('auditi_unit_id', $id)?->auditiUnit)
            ->filter()->values();

        $temuans = AmiTemuan::whereHas('jadwal', fn ($q) => $q->where('ami_periode_id', $periode->id))
            ->with([
                'jadwal.periode.tahunAkademik', 'jadwal.auditiUnit', 'jadwal.auditors.user',
                'standarMutu', 'checklist', 'carRtls.pic',
            ])->orderBy('id')->get();
        $temuanByUnit = $temuans->groupBy(fn ($t) => $t->jadwal?->auditi_unit_id);

        $narasi = \App\Models\AmiLaporanAuditi::where('ami_periode_id', $periode->id)
            ->get()->keyBy('auditi_unit_id');

        $rekap = [
            'observasi' => $temuans->whereIn('kategori', ['observasi', 'aoc', 'ofi'])->count(),
            'minor'     => $temuans->where('kategori', 'kts_minor')->count(),
            'mayor'     => $temuans->where('kategori', 'kts_major')->count(),
            'total'     => $temuans->count(),
        ];

        $institusi = \App\Models\InstitusiProfil::first();
        $kepalaLpm = $this->kepalaLpm();

        // Logo institusi sebagai base64 (WAJIB: dgn isPhpEnabled utk Daftar Isi, DomPDF menolak
        // memuat gambar dari path file). Helper terpusat, dipakai juga oleh form PTK & surat tugas.
        $logoSrc = \App\Models\InstitusiProfil::logoSrc();

        $viewData = compact('periode', 'ketua', 'anggota', 'auditiUnits', 'temuanByUnit', 'narasi', 'rekap', 'institusi', 'kepalaLpm', 'logoSrc');
        $build = fn (array $extra) => Pdf::loadView('reports.ami-laporan-jilid', $viewData + $extra)
            ->setPaper('a4', 'portrait')
            ->setOptions(['isPhpEnabled' => true]);

        // Lintasan 1: rekam nomor halaman tiap seksi (via <script type="text/php"> di view).
        $GLOBALS['ami_toc'] = [];
        $build(['tocPages' => null, 'frontMatter' => 0])->output();
        $toc = $GLOBALS['ami_toc'] ?? [];
        $frontMatter = max(0, (int) ($toc['pendahuluan'] ?? 1) - 1);

        // Lintasan 2: cetak dengan Daftar Isi berhalaman + nomor halaman (offset front-matter).
        return $build(['tocPages' => $toc, 'frontMatter' => $frontMatter])
            ->stream("Laporan-AMI-{$periode->id}.pdf");
    }

    /**
     * Unduh dokumen SK / Sertifikat akreditasi prodi. Digated route akreditasi.view;
     * TIDAK memakai scoping visibilitas Pusat Arsip (dokumen akreditasi lintas-unit).
     */
    public function akreditasiDokumen(\App\Models\Document $document)
    {
        $dipakai = \App\Models\AkreditasiProdiAktif::where('sk_document_id', $document->id)
            ->orWhere('sertifikat_document_id', $document->id)->exists();
        abort_unless($dipakai, 404);
        abort_unless(\Illuminate\Support\Facades\Storage::disk('public')->exists($document->file_path), 404, 'File tidak ditemukan');

        $ext = pathinfo($document->file_path, PATHINFO_EXTENSION) ?: 'pdf';
        $nama = $document->nama_file ?: ($document->nama . '.' . $ext);

        return \Illuminate\Support\Facades\Storage::disk('public')->download($document->file_path, $nama);
    }

    /**
     * Unduh dokumen SK Kebijakan/Manual/Formulir SPMI. Digated route permission:dokumen.view
     * (sama seperti halaman Kebijakan/Manual/Formulir sendiri) — TIDAK memakai scoping
     * visibilitas per-unit Pusat Arsip, karena dokumen mutu institusi ini memang boleh
     * diunduh siapa pun yang bisa melihat halamannya, terlepas dari unit_kerja_id-nya.
     */
    public function dokumenMutuDownload(\App\Models\Document $document)
    {
        $dipakai = \App\Models\KebijakanSpmi::where('document_id', $document->id)->exists()
            || \App\Models\ManualSpmi::where('document_id', $document->id)->exists()
            || \App\Models\FormulirSpmi::where('document_id', $document->id)->exists();
        abort_unless($dipakai, 404);
        abort_unless(\Illuminate\Support\Facades\Storage::disk('public')->exists($document->file_path), 404, 'File tidak ditemukan');

        $ext = pathinfo($document->file_path, PATHINFO_EXTENSION) ?: 'pdf';
        $nama = $document->nama_file ?: ($document->nama . '.' . $ext);

        return \Illuminate\Support\Facades\Storage::disk('public')->download($document->file_path, $nama);
    }

    /**
     * Unduh dokumen SK atau Korespondensi milik periode AMI (dapat diakses auditor).
     * Divalidasi: dokumen HARUS SK periode ini, atau korespondensi periode ini.
     */
    public function amiPeriodeDokumen(AmiPeriode $periode, \App\Models\Document $document)
    {
        $milikPeriode = ((int) $periode->sk_document_id === $document->id)
            || ($document->tipe === 'korespondensi_ami_periode'
                && $document->kategori_type === AmiPeriode::class
                && (int) $document->kategori_id === $periode->id);
        abort_unless($milikPeriode, 404);
        abort_unless(\Illuminate\Support\Facades\Storage::disk('public')->exists($document->file_path), 404, 'File tidak ditemukan');

        $ext = pathinfo($document->file_path, PATHINFO_EXTENSION) ?: 'pdf';
        $nama = ($document->nama_file ?: ($document->nama . '.' . $ext));

        return \Illuminate\Support\Facades\Storage::disk('public')->download($document->file_path, $nama);
    }

    /** SK Tim Auditor per periode (Ketua/Sekretaris/Anggota). */
    public function amiSkTim(AmiPeriode $periode)
    {
        $periode->load(['timAuditors.user.unitKerja', 'tahunAkademik']);
        $ketua      = $periode->ketuaTim()->with('user.unitKerja')->first();
        $sekretaris = $periode->sekretarisTim()->with('user.unitKerja')->first();
        $anggota    = $periode->anggotaTim()->with('user.unitKerja')->get();

        $pdf = Pdf::loadView('reports.ami-sk-tim', compact('periode', 'ketua', 'sekretaris', 'anggota'))
            ->setPaper('a4', 'portrait');

        return $pdf->stream("SK-Tim-Auditor-{$periode->id}.pdf");
    }

    /** Berita Acara Pembukaan / Penutupan periode AMI. */
    public function amiBeritaAcara(AmiPeriode $periode, string $mode)
    {
        abort_unless(in_array($mode, ['opening', 'closing'], true), 404);
        $periode->load('tahunAkademik');

        $rekap = null;
        if ($mode === 'closing') {
            $temuan = AmiTemuan::whereHas('jadwal', fn ($q) => $q->where('ami_periode_id', $periode->id))->get();
            $rekap = [
                'jadwal'         => $periode->jadwals()->count(),
                'jadwal_selesai' => $periode->jadwals()->where('status', 'selesai')->count(),
                'temuan_total'   => $temuan->count(),
                'temuan_open'    => $temuan->where('status_tindak_lanjut', '!=', 'closed')->count(),
                'per_kategori'   => [
                    'kts_major' => $temuan->where('kategori', 'kts_major')->count(),
                    'kts_minor' => $temuan->where('kategori', 'kts_minor')->count(),
                    'observasi' => $temuan->where('kategori', 'observasi')->count(),
                    'aoc'       => $temuan->where('kategori', 'aoc')->count(),
                    'ofi'       => $temuan->where('kategori', 'ofi')->count(),
                ],
            ];
        }

        $kepalaLpm = $this->kepalaLpm();
        return Pdf::loadView('reports.ami-forms.berita-acara', compact('periode', 'mode', 'rekap', 'kepalaLpm'))
            ->setPaper('a4', 'portrait')
            ->stream('BeritaAcara-' . ucfirst($mode) . "-{$periode->id}.pdf");
    }

    // ===== Formulir resmi AMI (FM-AMI) =====

    /** Surat Tugas / Pemberitahuan Pelaksanaan Audit Mutu Internal (per jadwal). */
    public function amiSuratTugas(AmiJadwal $jadwal)
    {
        $jadwal->load(['periode.tahunAkademik', 'auditiUnit', 'leadAuditor.user', 'auditors.user']);
        $scopeIds = $jadwal->scope_standar_ids ?? [];
        $scopeStandars = \App\Models\StandarMutu::whereIn('id', $scopeIds)
            ->orderBy('kategori')->orderBy('urutan')->get();
        $pimpinanAuditi = $jadwal->auditiUnit?->pimpinan();
        $kepalaLpm = $this->kepalaLpm();
        $institusi = \App\Models\InstitusiProfil::first();

        // Nomor surat otomatis: {urut}/AMI/LPM/{bulan romawi}/{tahun} — urut = posisi jadwal dalam periode.
        $romawi = [1 => 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        $tgl = $jadwal->tanggal_pelaksanaan ?? now();
        $jadwalIds = $jadwal->periode ? $jadwal->periode->jadwals()->orderBy('id')->pluck('id')->all() : [];
        $pos = array_search($jadwal->id, $jadwalIds, true);
        $urut = $pos === false ? 1 : $pos + 1;
        $nomorSurat = sprintf('%03d/AMI/LPM/%s/%s', $urut, $romawi[(int) $tgl->format('n')] ?? '-', $tgl->format('Y'));

        return Pdf::loadView('reports.ami-surat-tugas', compact('jadwal', 'scopeStandars', 'pimpinanAuditi', 'kepalaLpm', 'institusi', 'nomorSurat'))
            ->setPaper('a4', 'portrait')
            ->stream("Surat-Tugas-AMI-{$jadwal->id}.pdf");
    }

    /** FM-AMI/01 — Rencana Audit Mutu Internal (per jadwal/auditi). */
    public function amiRencana(AmiJadwal $jadwal)
    {
        $jadwal->load(['periode.tahunAkademik', 'auditiUnit', 'leadAuditor.user', 'auditors.user', 'visitLogs']);
        return Pdf::loadView('reports.ami-forms.rencana', compact('jadwal'))
            ->setPaper('a4', 'portrait')
            ->stream("FM-AMI-01-Rencana-{$jadwal->id}.pdf");
    }

    /** FM-AMI/02 — Checklist Audit Mutu Internal (per jadwal). */
    public function amiChecklist(AmiJadwal $jadwal)
    {
        $jadwal->load(['periode', 'auditiUnit', 'auditors.user', 'checklists.standarMutu']);
        return Pdf::loadView('reports.ami-forms.checklist', compact('jadwal'))
            ->setPaper('a4', 'portrait')
            ->stream("FM-AMI-02-Checklist-{$jadwal->id}.pdf");
    }

    /** FM-AMI/03 — Temuan Audit & PTK (per temuan). */
    public function amiPtk(AmiTemuan $temuan)
    {
        $temuan->load(['jadwal.periode.tahunAkademik', 'jadwal.auditiUnit', 'jadwal.auditors.user', 'standarMutu', 'checklist', 'carRtls.pic']);
        $kepalaLpm = $this->kepalaLpm();
        return Pdf::loadView('reports.ami-forms.ptk', compact('temuan', 'kepalaLpm'))
            ->setPaper('a4', 'portrait')
            ->stream("FM-AMI-03-PTK-{$temuan->kode_temuan}.pdf");
    }

    /** Kepala LPM (untuk tanda tangan review). Pimpinan unit LPM, fallback pengguna role 'lpm'. */
    private function kepalaLpm(): ?\App\Models\User
    {
        return \App\Models\UnitKerja::where('kode', 'LPM')
            ->orWhere('nama_unit', 'like', '%Penjaminan Mutu%')->first()?->pimpinan()
            ?? \App\Models\User::role('lpm')->orderBy('id')->first();
    }

    /** FM-AMI/03 — semua PTK temuan dalam satu jadwal audit (gabungan). */
    public function amiPtkJadwal(AmiJadwal $jadwal)
    {
        $jadwal->load(['periode.tahunAkademik', 'auditiUnit', 'auditors.user']);
        $temuans = $jadwal->temuans()
            ->with(['jadwal.periode.tahunAkademik', 'jadwal.auditiUnit', 'jadwal.auditors.user', 'standarMutu', 'checklist', 'carRtls.pic'])
            ->orderBy('kode_temuan')->get();
        $kepalaLpm = $this->kepalaLpm();
        return Pdf::loadView('reports.ami-forms.ptk-jadwal', compact('jadwal', 'temuans', 'kepalaLpm'))
            ->setPaper('a4', 'portrait')
            ->stream("FM-AMI-03-PTK-Jadwal-{$jadwal->id}.pdf");
    }

    /** FM-AMI/04 — Log Temuan Audit (per periode). */
    public function amiLogTemuan(AmiPeriode $periode)
    {
        $periode->load('tahunAkademik');
        $temuans = AmiTemuan::with('jadwal.auditiUnit')
            ->whereHas('jadwal', fn ($q) => $q->where('ami_periode_id', $periode->id))
            ->orderBy('ami_jadwal_id')->orderBy('kode_temuan')->get();
        return Pdf::loadView('reports.ami-forms.log-temuan', compact('periode', 'temuans'))
            ->setPaper('a4', 'portrait')
            ->stream("FM-AMI-04-LogTemuan-{$periode->id}.pdf");
    }

    /** FM-AMI/05 — Daftar Hadir Pelaksanaan AMI (per jadwal). */
    public function amiDaftarHadir(AmiJadwal $jadwal)
    {
        $jadwal->load(['auditiUnit', 'auditors.user', 'visitLogs']);
        return Pdf::loadView('reports.ami-forms.daftar-hadir', compact('jadwal'))
            ->setPaper('a4', 'portrait')
            ->stream("FM-AMI-05-DaftarHadir-{$jadwal->id}.pdf");
    }

    // ===== Formulir resmi RTM (TAZ.RTM) =====

    /** TAZ.RTM/FM.01 — Notulen Rapat Tinjauan Manajemen (per RTM). */
    public function rtmNotulen(Rtm $rtm)
    {
        $rtm->load(['tahunAkademik', 'pemimpinRapat', 'creator', 'pesertas.user', 'keputusans.picUser', 'keputusans.picUnit']);
        return Pdf::loadView('reports.rtm-forms.notulen', compact('rtm'))
            ->setPaper('a4', 'portrait')
            ->stream("TAZ-RTM-FM01-Notulen-{$rtm->id}.pdf");
    }

    /** TAZ.RTM/FM.02 — Monitoring RTL RTM (per RTM). */
    public function rtmMonitoringRtl(Rtm $rtm)
    {
        $rtm->load(['tahunAkademik', 'pemimpinRapat', 'keputusans.picUser', 'keputusans.picUnit']);
        return Pdf::loadView('reports.rtm-forms.monitoring-rtl', compact('rtm'))
            ->setPaper('a4', 'landscape')
            ->stream("TAZ-RTM-FM02-MonitoringRTL-{$rtm->id}.pdf");
    }

    public function amiExcel(AmiPeriode $periode)
    {
        $temuans = AmiTemuan::whereHas('jadwal', fn($q) => $q->where('ami_periode_id', $periode->id))
            ->with(['jadwal.auditiUnit', 'jadwal.periode.tahunAkademik', 'jadwal.leadAuditor', 'standarMutu', 'carRtls'])
            ->get();

        return $this->streamXlsx("Laporan-AMI-{$periode->kode}.xlsx", function (Writer $w) use ($periode, $temuans) {
            $headerStyle = $this->headerStyle();

            $w->addRow(Row::fromValues(["LAPORAN AUDIT MUTU INTERNAL"]));
            $w->addRow(Row::fromValues(["Periode: " . $periode->nama]));
            $w->addRow(Row::fromValues([]));

            $w->addRow(Row::fromValuesWithStyle([
                'No', 'Kode', 'Auditee', 'Lead Auditor', 'Standar', 'Kategori', 'Klausul',
                'Deskripsi Temuan', 'Akar Masalah', 'Dampak', 'Rekomendasi', 'Status TL', '# CAR/RTL',
            ], $headerStyle));

            foreach ($temuans as $i => $t) {
                $w->addRow(Row::fromValues([
                    $i + 1,
                    $t->kode_temuan,
                    $t->jadwal?->auditiUnit?->nama ?? '-',
                    $t->jadwal?->leadAuditor?->nama_lengkap ?? '-',
                    $t->standarMutu?->nama ?? '-',
                    $t->kategori,
                    $t->klausul_dilanggar ?? '-',
                    strip_tags($t->deskripsi_temuan ?? ''),
                    strip_tags($t->akar_masalah ?? ''),
                    strip_tags($t->dampak ?? ''),
                    strip_tags($t->rekomendasi ?? ''),
                    $t->status_tindak_lanjut,
                    $t->carRtls->count(),
                ]));
            }
        });
    }

    // ===== IKM =====
    public function ikmPdf(SurveiTemplate $template)
    {
        $template->load(['pertanyaans', 'respons.jawabans']);

        $pertanyaanStats = $template->pertanyaans->map(function ($p) use ($template) {
            $jawabans = $template->respons->flatMap->jawabans
                ->where('survei_pertanyaan_id', $p->id);
            $nilai = $jawabans->pluck('nilai_skala')->filter()->values();
            return [
                'pertanyaan' => $p,
                'count'      => $jawabans->count(),
                'mean'       => $nilai->isNotEmpty() ? round($nilai->avg(), 2) : null,
                'ikm'        => $nilai->isNotEmpty() ? round($nilai->avg() * 25, 2) : null,
            ];
        });

        $valid = $pertanyaanStats->filter(fn($s) => $s['ikm'] !== null);
        $ikmAggregate = $valid->isNotEmpty() ? round($valid->avg('ikm'), 2) : null;

        $pdf = Pdf::loadView('reports.ikm', compact('template', 'pertanyaanStats', 'ikmAggregate'))
            ->setPaper('a4', 'portrait');

        return $pdf->download("IKM-{$template->kode}.pdf");
    }

    public function ikmExcel(SurveiTemplate $template)
    {
        $template->load(['pertanyaans', 'respons.jawabans']);

        return $this->streamXlsx("IKM-{$template->kode}.xlsx", function (Writer $w) use ($template) {
            $headerStyle = $this->headerStyle();

            $w->addRow(Row::fromValues(["LAPORAN IKM (Indeks Kepuasan Masyarakat)"]));
            $w->addRow(Row::fromValues(["Template: " . $template->nama]));
            $w->addRow(Row::fromValues([]));

            $w->addRow(Row::fromValuesWithStyle([
                'No', 'Pertanyaan', 'Tipe', 'N Respons', 'Mean (1-4)', 'IKM (Mean × 25)', 'Mutu',
            ], $headerStyle));

            foreach ($template->pertanyaans as $i => $p) {
                $jawabans = $template->respons->flatMap->jawabans
                    ->where('survei_pertanyaan_id', $p->id);
                $nilai = $jawabans->pluck('nilai_skala')->filter()->values();
                $mean = $nilai->isNotEmpty() ? round($nilai->avg(), 2) : null;
                $ikm = $mean ? round($mean * 25, 2) : null;
                $mutu = $ikm === null ? '-' : match(true) {
                    $ikm >= 88.31 => 'A (Sangat Baik)',
                    $ikm >= 76.61 => 'B (Baik)',
                    $ikm >= 65.00 => 'C (Kurang Baik)',
                    default       => 'D (Tidak Baik)',
                };
                $w->addRow(Row::fromValues([
                    $i + 1,
                    strip_tags($p->pertanyaan ?? ''),
                    $p->tipe,
                    $jawabans->count(),
                    $mean ?? '-',
                    $ikm ?? '-',
                    $mutu,
                ]));
            }
        });
    }

    // ===== TRACER STUDY =====
    public function tracerPdf(Request $request)
    {
        $tahun = (int) $request->get('tahun', now()->year);
        $alumni = TracerAlumni::where('tahun_lulus', $tahun)->with('programStudi')->get();

        $rekap = [
            'total'         => $alumni->count(),
            'bekerja'       => $alumni->where('status_pekerjaan', 'bekerja')->count(),
            'wirausaha'     => $alumni->where('status_pekerjaan', 'wirausaha')->count(),
            'studi_lanjut'  => $alumni->where('status_pekerjaan', 'melanjutkan_studi')->count(),
            'belum'         => $alumni->where('status_pekerjaan', 'belum_bekerja')->count(),
            'avg_masa'      => round($alumni->avg('masa_tunggu_bulan') ?? 0, 1),
            'avg_gaji'      => round($alumni->avg('gaji_pertama') ?? 0, 0),
        ];

        $pdf = Pdf::loadView('reports.tracer', compact('alumni', 'rekap', 'tahun'))
            ->setPaper('a4', 'landscape');

        return $pdf->download("Tracer-Study-{$tahun}.pdf");
    }

    public function tracerExcel(Request $request)
    {
        $tahun = (int) $request->get('tahun', now()->year);
        $alumni = TracerAlumni::where('tahun_lulus', $tahun)->with('programStudi')->get();

        return $this->streamXlsx("Tracer-Study-{$tahun}.xlsx", function (Writer $w) use ($alumni, $tahun) {
            $headerStyle = $this->headerStyle();

            $w->addRow(Row::fromValues(["LAPORAN TRACER STUDY"]));
            $w->addRow(Row::fromValues(["Tahun Lulus: " . $tahun]));
            $w->addRow(Row::fromValues([]));

            $w->addRow(Row::fromValuesWithStyle([
                'No', 'NIM', 'Nama', 'Prodi', 'Tahun Lulus', 'IPK', 'Status Pekerjaan',
                'Bidang', 'Posisi', 'Perusahaan', 'Masa Tunggu (bln)', 'Gaji Pertama', 'Email',
            ], $headerStyle));

            foreach ($alumni as $i => $a) {
                $w->addRow(Row::fromValues([
                    $i + 1,
                    $a->nim,
                    $a->nama_lengkap,
                    $a->programStudi?->nama ?? '-',
                    $a->tahun_lulus,
                    $a->ipk,
                    $a->status_pekerjaan,
                    $a->bidang_pekerjaan,
                    $a->posisi_pekerjaan,
                    $a->nama_perusahaan,
                    $a->masa_tunggu_bulan,
                    $a->gaji_pertama,
                    $a->email,
                ]));
            }
        });
    }

    // ===== LED =====
    public function ledPdf(AkreditasiProses $proses)
    {
        $proses->load(['programStudi', 'instrument', 'ledSections' => fn($q) => $q->orderBy('urutan')]);

        $pdf = Pdf::loadView('reports.led', compact('proses'))
            ->setPaper('a4', 'portrait');

        return $pdf->download("LED-{$proses->programStudi?->kode}-{$proses->id}.pdf");
    }

    // ===== LKPS =====
    public function lkpsExcel(AkreditasiProses $proses)
    {
        $proses->load(['programStudi', 'instrument', 'lkpsTables' => fn($q) => $q->orderBy('nomor_tabel')]);

        return $this->streamXlsx("LKPS-{$proses->programStudi?->kode}-{$proses->id}.xlsx", function (Writer $w) use ($proses) {
            $headerStyle = $this->headerStyle();

            $w->addRow(Row::fromValues(["LAPORAN KINERJA PROGRAM STUDI"]));
            $w->addRow(Row::fromValues(["Prodi: " . $proses->programStudi?->nama]));
            $w->addRow(Row::fromValues(["Instrument: " . $proses->instrument?->nama]));
            $w->addRow(Row::fromValues([]));

            foreach ($proses->lkpsTables as $tabel) {
                $w->addRow(Row::fromValuesWithStyle(["Tabel {$tabel->nomor_tabel}: {$tabel->judul}"], $headerStyle));

                // headers berbentuk [{nama,lebar}] → ambil nama-nya saja
                $headers = collect(is_array($tabel->headers) ? $tabel->headers : [])
                    ->map(fn ($h) => is_array($h) ? ($h['nama'] ?? '') : (is_object($h) ? ($h->nama ?? '') : (string) $h))
                    ->all();
                if (!empty($headers)) {
                    $w->addRow(Row::fromValuesWithStyle($headers, $headerStyle));
                }

                $rows = is_array($tabel->data_baris) ? $tabel->data_baris : [];
                foreach ($rows as $baris) {
                    if (is_array($baris)) {
                        $w->addRow(Row::fromValues(array_map(
                            fn ($c) => is_scalar($c) ? $c : ($c === null ? '' : json_encode($c)),
                            array_values($baris)
                        )));
                    }
                }
                $w->addRow(Row::fromValues([]));
            }
        });
    }

    // ===== HELPERS =====
    protected function headerStyle(): Style
    {
        return (new Style())
            ->withFontBold(true)
            ->withBackgroundColor(Color::rgb(36, 81, 168))
            ->withFontColor(Color::WHITE);
    }

    /** Standar mutu satu kategori beserta pernyataan & indikatornya. */
    private function standarMutuData(string $kategori): \Illuminate\Support\Collection
    {
        abort_unless(in_array($kategori, ['sn_dikti', 'tambahan_pt', 'unit_kerja'], true), 404);
        return \App\Models\StandarMutu::where('kategori', $kategori)
            ->with([
                'pernyataans' => fn ($q) => $q->orderBy('urutan'),
                'pernyataans.indikators' => fn ($q) => $q->orderBy('urutan'),
                'indikators' => fn ($q) => $q->orderBy('urutan'),
                'unitKerja',
            ])
            ->orderBy('kelompok')->orderBy('urutan')->get();
    }

    /** Baris datar (Pernyataan, Indikator, Satuan, Target, Strategi) untuk PDF/Excel. */
    private function standarMutuRows(\Illuminate\Support\Collection $standars): array
    {
        $rows = [];
        foreach ($standars as $s) {
            $handled = [];
            foreach ($s->pernyataans as $p) {
                if ($p->indikators->isEmpty()) {
                    $rows[] = ['standar' => $s, 'pernyataan' => $p->pernyataan_lengkap ?: '—', 'landasan' => $p->landasan, 'ind' => null];
                }
                foreach ($p->indikators as $ind) {
                    $handled[] = $ind->id;
                    $rows[] = ['standar' => $s, 'pernyataan' => $p->pernyataan_lengkap ?: '—', 'landasan' => $p->landasan, 'ind' => $ind];
                }
            }
            foreach ($s->indikators as $ind) {
                if (in_array($ind->id, $handled, true)) continue;
                $rows[] = ['standar' => $s, 'pernyataan' => '—', 'landasan' => null, 'ind' => $ind];
            }
            if ($s->pernyataans->isEmpty() && $s->indikators->isEmpty()) {
                $rows[] = ['standar' => $s, 'pernyataan' => '—', 'landasan' => null, 'ind' => null];
            }
        }
        return $rows;
    }

    private function kategoriLabelStandar(string $kategori): string
    {
        return ['sn_dikti' => 'SN-Dikti', 'tambahan_pt' => 'Standar Tambahan PT', 'unit_kerja' => 'Standar Unit Kerja'][$kategori] ?? $kategori;
    }

    /** Export PDF standar mutu (tabel Pernyataan · Indikator · Satuan · Target · Strategi). */
    public function standarMutuPdf(string $kategori)
    {
        $standars = $this->standarMutuData($kategori);
        $rows = $this->standarMutuRows($standars);
        $kategoriLabel = $this->kategoriLabelStandar($kategori);

        return Pdf::loadView('reports.standar-mutu', compact('rows', 'kategori', 'kategoriLabel'))
            ->setPaper('a4', 'landscape')
            ->stream("Standar-Mutu-{$kategori}.pdf");
    }

    /** Export Excel standar mutu. */
    public function standarMutuExcel(string $kategori)
    {
        $standars = $this->standarMutuData($kategori);
        $rows = $this->standarMutuRows($standars);
        $kategoriLabel = $this->kategoriLabelStandar($kategori);

        return $this->streamXlsx("Standar-Mutu-{$kategori}.xlsx", function (Writer $w) use ($rows, $kategoriLabel) {
            $w->addRow(Row::fromValues(['STANDAR MUTU — ' . $kategoriLabel]));
            $w->addRow(Row::fromValues(['Universitas Islam Tazkia']));
            $w->addRow(Row::fromValues([]));
            $w->addRow(Row::fromValuesWithStyle([
                'No', 'Standar', 'Pernyataan Standar Mutu', 'Indikator', 'Satuan Capaian', 'Target Capaian', 'Strategi', 'Landasan/Referensi',
            ], $this->headerStyle()));

            foreach ($rows as $i => $r) {
                $ind = $r['ind'];
                $landasan = collect($r['landasan'] ?? [])->map(fn ($l) => trim(($l['jenis'] ?? '') . ' ' . ($l['rincian'] ?? '')))->filter()->implode('; ');
                $w->addRow(Row::fromValues([
                    $i + 1,
                    trim(($r['standar']->kode ? $r['standar']->kode . ' — ' : '') . $r['standar']->nama),
                    strip_tags($r['pernyataan'] ?? '—'),
                    $ind?->nama ?? '—',
                    $ind?->satuan ?? '',
                    $ind ? $ind->targetLabel() : '',
                    $ind?->strategi ?? '',
                    $landasan,
                ]));
            }
        });
    }

    protected function streamXlsx(string $filename, \Closure $callback): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        return response()->stream(function () use ($callback) {
            $writer = new Writer();
            $writer->openToFile('php://output');
            $callback($writer);
            $writer->close();
        }, 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control'       => 'no-store, no-cache',
        ]);
    }
}
