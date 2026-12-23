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
    public function monevPdf(MonevPeriode $periode, Request $request)
    {
        $unit = $request->filled('unit') ? \App\Models\UnitKerja::find($request->integer('unit')) : null;
        $scopeUnits = $this->monevExportScopeUnits($unit);

        [$entries, $rekap] = $this->buildMonevLaporanData($periode, $unit, $scopeUnits);
        $perUnit = $entries->pluck('rows', 'unit.nama_unit');

        $pdf = Pdf::loadView('reports.monev', compact('periode', 'rekap', 'perUnit', 'unit'))
            ->setPaper('a4', 'landscape');

        $filename = "Laporan-Monev-{$periode->kode}" . ($unit ? '-' . \Illuminate\Support\Str::slug($unit->nama_unit) : '') . '.pdf';

        return $pdf->download($filename);
    }

    public function monevExcel(MonevPeriode $periode, Request $request)
    {
        $unit = $request->filled('unit') ? \App\Models\UnitKerja::find($request->integer('unit')) : null;
        $scopeUnits = $this->monevExportScopeUnits($unit);

        [$entries, ] = $this->buildMonevLaporanData($periode, $unit, $scopeUnits);

        // Sheet 1: Universitas/Fakultas/Prodi. Sheet 2: unit pendukung (lembaga, unit_pendukung, wakil_rektor).
        $tipeAkademik = ['universitas', 'fakultas', 'program_studi'];
        $akademik  = $entries->filter(fn ($e) => in_array($e['unit']->tipe_unit, $tipeAkademik, true));
        $pendukung = $entries->filter(fn ($e) => !in_array($e['unit']->tipe_unit, $tipeAkademik, true));

        $filename = "Laporan-Monev-{$periode->kode}" . ($unit ? '-' . \Illuminate\Support\Str::slug($unit->nama_unit) : '') . '.xlsx';

        return $this->streamXlsx($filename, function (Writer $w) use ($periode, $unit, $akademik, $pendukung) {
            $headerStyle = $this->headerStyle();
            $unitHeaderStyle = (new Style())->withFontBold(true)->withFontSize(11)->withBackgroundColor(Color::rgb(237, 242, 251));

            $writeSheet = function () use ($w, $periode, $unit, $headerStyle, $unitHeaderStyle) {
                return function ($entries) use ($w, $periode, $unit, $headerStyle, $unitHeaderStyle) {
                    $w->addRow(Row::fromValues(["LAPORAN MONITORING & EVALUASI"]));
                    $w->addRow(Row::fromValues(["Periode: " . $periode->nama]));
                    if ($unit) {
                        $w->addRow(Row::fromValues(["Unit: " . $unit->nama_unit]));
                    }
                    $w->addRow(Row::fromValues([]));

                    if ($entries->isEmpty()) {
                        $w->addRow(Row::fromValues(["Tidak ada unit/indikator pada kelompok ini."]));
                        return;
                    }

                    foreach ($entries as $e) {
                        $rows = $e['rows'];
                        $w->addRow(Row::fromValuesWithStyle([$e['unit']->nama_unit . " ({$rows->count()} indikator)"], $unitHeaderStyle));
                        $w->addRow(Row::fromValuesWithStyle([
                            'No', 'Indikator', 'Sasaran Mutu', 'Standar',
                            'Target', 'Capaian', 'Satuan', '% Capaian', 'Status', 'Analisis', 'Lampiran Bukti',
                        ], $headerStyle));

                        $no = 1; // nomor urut reset tiap unit/prodi
                        foreach ($rows as $r) {
                            $w->addRow(Row::fromValues([
                                $no++,
                                $r->indikator,
                                $r->sasaran ?? '-',
                                $r->standarNama ?? '-',
                                $r->target,
                                $r->capaian,
                                $r->satuan ?? '-',
                                $r->persen_capaian,
                                $r->statusLabel,
                                strip_tags($r->analisis ?? ''),
                                $r->buktiLinks ? implode(' | ', $r->buktiLinks) : '-',
                            ]));
                        }
                        $w->addRow(Row::fromValues([]));
                    }
                };
            };

            $write = $writeSheet();
            $w->getCurrentSheet()->setName('Fakultas & Prodi');
            $write($akademik);

            $w->addNewSheetAndMakeItCurrent()->setName('Unit Pendukung');
            $write($pendukung);
        });
    }

    /**
     * Bangun data laporan Monev dari DAFTAR INDIKATOR PIC EFEKTIF tiap unit (sama sumbernya
     * dgn Monev\Monitoring), bukan cuma baris monev_pelaksanaans yg kebetulan sudah terisi —
     * supaya SEMUA indikator (termasuk yg belum diisi) tampil, dan angkanya konsisten dgn
     * halaman "Monitoring Pengisian".
     *
     * @return array{0: \Illuminate\Support\Collection<int, array{unit: \App\Models\UnitKerja, rows: \Illuminate\Support\Collection}>, 1: array}
     */
    protected function buildMonevLaporanData(MonevPeriode $periode, ?\App\Models\UnitKerja $unit, ?array $scopeUnits): array
    {
        $units = \App\Models\UnitKerja::where('is_active', true)
            ->when($unit, fn ($q) => $q->where('id', $unit->id))
            ->when(!$unit && $scopeUnits !== null, fn ($q) => $q->whereIn('id', $scopeUnits))
            ->orderBy('nama_unit')
            ->get();

        $entries = collect(); // [ ['unit' => UnitKerja, 'rows' => Collection], ... ]
        $rekap = ['total' => 0, 'memenuhi' => 0, 'melampaui' => 0, 'belum_memenuhi' => 0, 'menyimpang' => 0, 'belum_dinilai' => 0, 'belum_diisi' => 0];
        $sumPersen = 0; $countPersen = 0;

        // Edisi Indikator sesuai tahun akademik periode ini (lihat catatan yang sama di
        // Monev\Pelaksanaan\Form::edisiIndikatorTahun) — biar laporan konsisten dgn "Monitoring Pengisian".
        $tsMulai = $periode->tahunAkademik?->tahun_mulai;
        $edisiTahun = ($tsMulai !== null && $tsMulai >= 2026) ? 2026 : 2025;

        foreach ($units as $u) {
            $indikators = \App\Models\StandarIndikator::forPicUnit($u->id)->where('tahun', $edisiTahun)->with('standarMutu')->orderBy('urutan')->get();
            if ($indikators->isEmpty()) continue;

            $monevEntries = MonevPelaksanaan::where('monev_periode_id', $periode->id)
                ->where('unit_kerja_id', $u->id)
                ->whereIn('standar_indikator_id', $indikators->pluck('id'))
                ->with(['sasaranMutu', 'buktiDokumens'])
                ->get()
                ->keyBy('standar_indikator_id');

            $rows = $indikators->map(function ($ind) use ($monevEntries) {
                $p = $monevEntries->get($ind->id);
                $buktiLinks = [];
                if ($p) {
                    foreach ($p->buktiDokumens as $doc) {
                        $buktiLinks[] = route('dokumen.download', $doc);
                    }
                    foreach (($p->bukti_links ?? []) as $link) {
                        $buktiLinks[] = $link;
                    }
                }
                return (object) [
                    'indikator'      => $ind->nama,
                    'sasaran'        => $p?->sasaranMutu?->nama,
                    'standarNama'    => $ind->standarMutu?->nama,
                    'target'         => $p ? $p->targetTampil() : ($ind->target_teks ?: ($ind->target !== null ? (string) $ind->target : '-')),
                    'capaian'        => $p ? $p->capaianTampil() : '-',
                    'satuan'         => $p?->satuan ?? $ind->satuan,
                    'persen_capaian' => $p?->persen_capaian,
                    'status_capaian' => $p?->status_capaian,
                    'statusLabel'    => $p ? $p->statusLabel() : 'Belum Diisi',
                    'analisis'       => $p?->analisis,
                    'terisi'         => $p !== null,
                    'buktiLinks'     => $buktiLinks,
                ];
            });

            $entries->push(['unit' => $u, 'rows' => $rows]);

            foreach ($rows as $r) {
                $rekap['total']++;
                if (!$r->terisi) { $rekap['belum_diisi']++; }
                elseif (($r->status_capaian ?? 'belum_dinilai') === 'belum_dinilai') { $rekap['belum_dinilai']++; }
                elseif (isset($rekap[$r->status_capaian])) { $rekap[$r->status_capaian]++; }
                if ($r->persen_capaian !== null) { $sumPersen += (float) $r->persen_capaian; $countPersen++; }
            }
        }

        $rekap['avg_capaian'] = $countPersen ? round($sumPersen / $countPersen, 1) : 0;

        return [$entries, $rekap];
    }

    // ===== AMI =====
    public function amiPdf(AmiPeriode $periode, Request $request)
    {
        $unit = $request->filled('unit') ? \App\Models\UnitKerja::find($request->integer('unit')) : null;
        $scopeUnits = $this->amiExportScopeUnits($unit);

        [$entries, $rekap] = $this->buildAmiLaporanData($periode, $unit, $scopeUnits);
        $perUnit = $entries->pluck('rows', 'unit.nama_unit');

        $pdf = Pdf::loadView('reports.ami', compact('periode', 'perUnit', 'rekap', 'unit'))
            ->setPaper('a4', 'landscape');

        $filename = "Laporan-AMI-{$periode->kode}" . ($unit ? '-' . \Illuminate\Support\Str::slug($unit->nama_unit) : '') . '.pdf';

        return $pdf->download($filename);
    }

    /**
     * Batas unit utk unduhan laporan AMI: null = pengelola/ketua tim (semua unit).
     * Non-pengelola cuma boleh unduh lingkupnya sendiri — 403 kalau minta unit di luar itu via URL.
     */
    protected function amiExportScopeUnits(?\App\Models\UnitKerja $requestedUnit): ?array
    {
        $user = auth()->user();
        if ($user->canManageAmi() || $user->isKetuaAuditor()) return null;

        $scopeUnits = $user->accessibleUnitIds() ?? [];
        if ($requestedUnit && !in_array($requestedUnit->id, $scopeUnits, true)) {
            abort(403);
        }
        return $scopeUnits;
    }

    /**
     * Bangun data laporan AMI dikelompokkan per unit auditi (unit yg benar2 dijadwalkan
     * audit pada periode ini), lengkap dgn link bukti penyelesaian RTL.
     *
     * @return array{0: \Illuminate\Support\Collection<int, array{unit: \App\Models\UnitKerja, rows: \Illuminate\Support\Collection}>, 1: array}
     */
    protected function buildAmiLaporanData(AmiPeriode $periode, ?\App\Models\UnitKerja $unit, ?array $scopeUnits): array
    {
        $auditiUnitIds = AmiJadwal::where('ami_periode_id', $periode->id)
            ->whereNotNull('auditi_unit_id')
            ->when($unit, fn ($q) => $q->where('auditi_unit_id', $unit->id))
            ->when(!$unit && $scopeUnits !== null, fn ($q) => $q->whereIn('auditi_unit_id', $scopeUnits))
            ->distinct()->pluck('auditi_unit_id');

        $units = \App\Models\UnitKerja::whereIn('id', $auditiUnitIds)->orderBy('nama_unit')->get();

        $temuans = AmiTemuan::whereHas('jadwal', fn ($q) => $q->where('ami_periode_id', $periode->id)->whereIn('auditi_unit_id', $units->pluck('id')))
            ->with(['jadwal.auditiUnit', 'jadwal.leadAuditor', 'standarMutu', 'carRtls.buktiPenyelesaian'])
            ->orderBy('created_at')
            ->get()
            ->groupBy(fn ($t) => $t->jadwal?->auditi_unit_id);

        $entries = collect();
        $rekap = [
            'total' => 0, 'kts_major' => 0, 'kts_minor' => 0, 'observasi' => 0, 'aoc' => 0, 'ofi' => 0, 'positif' => 0,
            'open' => 0, 'in_progress' => 0, 'closed' => 0, 'overdue' => 0,
        ];

        foreach ($units as $u) {
            $rowsRaw = $temuans->get($u->id) ?? collect();
            if ($rowsRaw->isEmpty()) continue;

            $rows = $rowsRaw->map(function ($t) {
                $buktiLinks = [];
                foreach ($t->carRtls as $rtl) {
                    if ($rtl->buktiPenyelesaian) {
                        $buktiLinks[] = route('dokumen.download', $rtl->buktiPenyelesaian);
                    }
                }
                return (object) [
                    'kode'          => $t->nomorPtk(),
                    'kategori'      => $t->kategori,
                    'kategoriLabel' => $t->kategoriLabel(),
                    'leadAuditor'   => $t->jadwal?->leadAuditor?->nama_lengkap,
                    'standarNama'   => $t->standarMutu?->nama,
                    'deskripsi'     => $t->deskripsi_temuan,
                    'rekomendasi'   => $t->rekomendasi,
                    'statusTl'      => $t->status_tindak_lanjut,
                    'statusLabel'   => $t->statusLabel(),
                    'jumlahRtl'     => $t->carRtls->count(),
                    'buktiLinks'    => $buktiLinks,
                ];
            });

            $entries->push(['unit' => $u, 'rows' => $rows]);

            foreach ($rows as $r) {
                $rekap['total']++;
                if (isset($rekap[$r->kategori])) { $rekap[$r->kategori]++; }
                if (isset($rekap[$r->statusTl])) { $rekap[$r->statusTl]++; }
            }
        }

        return [$entries, $rekap];
    }

    /** Laporan AMI JILID (format resmi LPM): sampul, halaman judul, pendahuluan, per-auditi, kesimpulan. */
    /** Data laporan jilid (dipakai bersama oleh versi PDF & DOCX). */
    private function amiLaporanJilidData(AmiPeriode $periode): array
    {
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
        // "Ringkasan Temuan Audit" (tabel OB/Minor/Mayor) HANYA temuan negatif — temuan positif
        // tampil terpisah di bagian "1. Temuan Positif" (bukan struktur checklist KTS).
        $temuanNegatif = $temuans->where('kategori', '!=', 'positif');
        $temuanByUnit = $temuanNegatif->groupBy(fn ($t) => $t->jadwal?->auditi_unit_id);
        $temuanPositifByUnit = $temuans->where('kategori', 'positif')->groupBy(fn ($t) => $t->jadwal?->auditi_unit_id);

        $narasi = \App\Models\AmiLaporanAuditi::where('ami_periode_id', $periode->id)
            ->get()->keyBy('auditi_unit_id');

        $rekap = [
            'observasi' => $temuanNegatif->whereIn('kategori', ['observasi', 'aoc', 'ofi'])->count(),
            'minor'     => $temuanNegatif->where('kategori', 'kts_minor')->count(),
            'mayor'     => $temuanNegatif->where('kategori', 'kts_major')->count(),
            'positif'   => $temuans->where('kategori', 'positif')->count(),
            'total'     => $temuanNegatif->count(),
        ];

        $institusi = \App\Models\InstitusiProfil::first();
        $kepalaLpm = $this->kepalaLpm();

        // Logo institusi sebagai base64 (WAJIB: dgn isPhpEnabled utk Daftar Isi, DomPDF menolak
        // memuat gambar dari path file). Helper terpusat, dipakai juga oleh form PTK & surat tugas.
        $logoSrc = \App\Models\InstitusiProfil::logoSrc();

        // Butir Renop per Standar Mutu temuan — referensi tambahan di tabel Ringkasan Temuan
        // (standar_mutu_id + related_standar_mutu_ids, hasil RenopStandarMutuMappingSeeder).
        $standarIdsDiTemuan = $temuanNegatif->pluck('standar_mutu_id')->filter()->unique()->values();
        $renopByStandar = collect();
        if ($standarIdsDiTemuan->isNotEmpty()) {
            $renopByStandar = \App\Models\SasaranMutu::whereIn('standar_mutu_id', $standarIdsDiTemuan)
                ->orWhere(function ($q) use ($standarIdsDiTemuan) {
                    foreach ($standarIdsDiTemuan as $sid) {
                        $q->orWhereJsonContains('related_standar_mutu_ids', $sid);
                    }
                })
                ->get()
                ->flatMap(function ($sm) use ($standarIdsDiTemuan) {
                    $ids = array_intersect(
                        array_merge($sm->standar_mutu_id ? [$sm->standar_mutu_id] : [], $sm->related_standar_mutu_ids ?? []),
                        $standarIdsDiTemuan->all()
                    );
                    return array_map(fn ($sid) => ['sid' => $sid, 'sm' => $sm], $ids);
                })
                ->groupBy('sid')
                ->map(fn ($rows) => collect($rows)->pluck('sm'));
        }

        return compact('periode', 'ketua', 'anggota', 'auditiUnits', 'temuanByUnit', 'temuanPositifByUnit', 'narasi', 'rekap', 'institusi', 'kepalaLpm', 'logoSrc', 'renopByStandar');
    }

    public function amiLaporanJilid(AmiPeriode $periode)
    {
        // Sama seperti akses halaman Narasi: pengelola (ami.view) atau KETUA tim (ami.audit) boleh cetak.
        abort_unless(auth()->user()->can('ami.view') || auth()->user()->isKetuaAuditor(), 403);

        // Jilid dirender DUA lintasan (rekam nomor halaman → cetak dgn Daftar Isi) + DomPDF boros memori
        // → naikkan batas memori & waktu khusus operasi ini (limit global 128M kerap tak cukup).
        @ini_set('memory_limit', '1024M');
        @set_time_limit(300);

        $viewData = $this->amiLaporanJilidData($periode);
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

    /** Laporan AMI JILID — versi MS Word (.docx), editable oleh LPM sebelum diterbitkan resmi. */
    public function amiLaporanJilidDocx(AmiPeriode $periode)
    {
        abort_unless(auth()->user()->can('ami.view') || auth()->user()->isKetuaAuditor(), 403);
        @ini_set('memory_limit', '1024M');
        @set_time_limit(300);

        // PENTING: PhpWord TIDAK meng-escape karakter XML (&, <, >) secara default — nama unit
        // seperti "Biro Teknologi & Sistem Informasi" akan merusak XML & bikin Word gagal membuka
        // file tanpa ini.
        \PhpOffice\PhpWord\Settings::setOutputEscapingEnabled(true);

        extract($this->amiLaporanJilidData($periode));
        /** @var \App\Models\AmiPeriode $periode */
        /** @var ?\App\Models\AmiTimAuditor $ketua */
        /** @var \Illuminate\Support\Collection $anggota */
        /** @var \Illuminate\Support\Collection $auditiUnits */
        /** @var \Illuminate\Support\Collection $temuanByUnit */
        /** @var \Illuminate\Support\Collection $narasi */
        /** @var array $rekap */
        /** @var ?\App\Models\InstitusiProfil $institusi */
        /** @var ?\App\Models\User $kepalaLpm */
        /** @var ?string $logoSrc */

        $ta = $periode->tahunAkademik?->nama ?? $periode->nama;
        $namaPT = $institusi?->nama_resmi ?? 'Universitas Islam Tazkia';
        $fmt = fn ($d) => $d ? \Carbon\Carbon::parse($d)->translatedFormat('d F Y') : '-';

        $logoTmp = null;
        if ($logoSrc && preg_match('/^data:image\/(\w+);base64,(.+)$/', $logoSrc, $m)) {
            $logoTmp = tempnam(sys_get_temp_dir(), 'logo') . '.' . $m[1];
            file_put_contents($logoTmp, base64_decode($m[2]));
        }

        $phpWord = new \PhpOffice\PhpWord\PhpWord();
        $phpWord->getSettings()->setUpdateFields(true); // Word update Daftar Isi otomatis saat dibuka.
        $phpWord->setDefaultFontName('Calibri');
        $phpWord->setDefaultFontSize(11);
        $phpWord->addTitleStyle(1, ['bold' => true, 'size' => 15, 'color' => '14335F'], ['spaceBefore' => 240, 'spaceAfter' => 160, 'alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);
        $phpWord->addTitleStyle(2, ['bold' => true, 'size' => 12.5, 'color' => '14335F'], ['spaceBefore' => 200, 'spaceAfter' => 100]);
        $phpWord->addTitleStyle(3, ['bold' => true, 'size' => 12, 'color' => '14335F'], ['spaceBefore' => 160, 'spaceAfter' => 80]);

        $tblStyle = ['borderSize' => 6, 'borderColor' => '555555', 'cellMargin' => 80];
        $thStyle  = ['bgColor' => 'E9EEF6'];
        $thFont   = ['bold' => true, 'size' => 9.5];
        $tdFont   = ['size' => 9.5];
        $phpWord->addTableStyle('tbl', $tblStyle);
        $justify = ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::BOTH];
        $center  = ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER];

        // ══════════ SAMPUL ══════════
        $section = $phpWord->addSection(['marginTop' => 1600, 'marginBottom' => 1600]);
        if ($logoTmp) { $section->addImage($logoTmp, ['width' => 90, 'height' => 90, 'alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]); }
        $section->addText(mb_strtoupper($namaPT), ['bold' => true, 'size' => 14, 'color' => '14335F'], $center);
        $section->addTextBreak(1);
        $section->addText('LAPORAN', ['bold' => true, 'size' => 28, 'color' => '14335F'], $center);
        $section->addText('AUDIT MUTU INTERNAL', ['bold' => true, 'size' => 28, 'color' => '14335F'], $center);
        $section->addText($ta, ['bold' => true, 'size' => 20, 'color' => 'F47920'], $center);
        $section->addTextBreak(6);
        $section->addText('Disusun oleh', ['size' => 12], $center);
        $section->addText('TIM AUDITOR MUTU INTERNAL', ['bold' => true, 'size' => 13, 'color' => '14335F'], $center);
        $section->addTextBreak(8);
        $alamat = trim(($institusi?->alamat ?? '') . ($institusi?->kota ? ', ' . $institusi->kota : ''));
        $section->addText(trim(($institusi?->email ?? '') . ($institusi?->website ? ' | ' . $institusi->website : '')), ['size' => 10], $center);
        if ($alamat) $section->addText($alamat, ['size' => 10], $center);

        // ══════════ HALAMAN JUDUL ══════════
        $section->addPageBreak();
        $section->addText('LAPORAN AUDIT MUTU INTERNAL', ['bold' => true, 'size' => 13], $center);
        $section->addText('LEMBAGA PENJAMINAN MUTU', ['bold' => true, 'size' => 13], $center);
        $section->addText(mb_strtoupper($namaPT), ['bold' => true, 'size' => 13], $center);
        $section->addText('Tahun Akademik ' . $ta, ['bold' => true, 'size' => 13], $center);
        $section->addTextBreak(1);
        if ($logoTmp) { $section->addImage($logoTmp, ['width' => 70, 'height' => 70, 'alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]); }
        $section->addText('Auditi', ['bold' => true, 'size' => 12, 'color' => '14335F'], $center);
        $half = (int) ceil($auditiUnits->count() / 2);
        $left = $auditiUnits->take($half)->values();
        $right = $auditiUnits->slice($half)->values();
        $tAuditi = $section->addTable(['borderSize' => 0, 'width' => 90 * 50, 'unit' => 'pct', 'alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);
        for ($i = 0; $i < $half; $i++) {
            $tAuditi->addRow();
            $tAuditi->addCell(5000, ['borderSize' => 0])->addText(($i + 1) . '. ' . $left[$i]->nama_unit, ['size' => 10]);
            $tAuditi->addCell(5000, ['borderSize' => 0])->addText($right->has($i) ? ($half + $i + 1) . '. ' . $right[$i]->nama_unit : '', ['size' => 10]);
        }
        $section->addTextBreak(1);
        $section->addText('Tim Auditor Mutu Internal', ['bold' => true, 'size' => 12.5, 'color' => '14335F', 'underline' => 'single'], $center);
        if ($ketua?->user) $section->addText($ketua->user->nama_lengkap, ['size' => 11], $center);
        foreach ($anggota as $a) { if ($a->user) $section->addText($a->user->nama_lengkap, ['size' => 11], $center); }

        // ══════════ DAFTAR ISI (field TOC otomatis dari Heading 1/2) ══════════
        $section->addPageBreak();
        $section->addTitle('DAFTAR ISI', 1);
        $phpWord->getSettings()->setUpdateFields(true);
        $section->addTOC(['color' => '14335F'], ['tabLeader' => \PhpOffice\PhpWord\Style\TOC::TAB_LEADER_DOT], 1, 2);

        // ══════════ I. PENDAHULUAN ══════════
        $section->addPageBreak();
        $section->addTitle('I. PENDAHULUAN', 1);

        $section->addTitle('1.1. Tujuan AMI', 2);
        $section->addText('Mengevaluasi kesesuaian arah dan pelaksanaan penjaminan mutu akademik internal pada Unit Pengelola Program Studi dan Unit Penunjang terhadap kebijakan akademik, standar dan sasaran mutu, serta manual mutu internal; dan memastikan konsistensi pelaksanaan proses terhadap pencapaian kompetensi lulusan.', [], $justify);

        $section->addTitle('1.2. Lingkup AMI', 2);
        $section->addText("Evaluasi dilakukan berdasarkan laporan kinerja Tahun Akademik {$ta} pada {$auditiUnits->count()} unit auditi berikut:", [], $justify);
        foreach ($auditiUnits as $u) { $section->addListItem($u->nama_unit, 0, [], 'decimal'); }

        $section->addTitle('1.3. Batasan AMI', 2);
        $section->addText('Pemeriksaan meliputi ketercapaian standar mutu dan program kerja, serta deteksi ketidaksesuaian pelaksanaan yang berpengaruh terhadap mutu layanan akademik dan non-akademik, disertai perencanaan perbaikan.', [], $justify);

        $section->addTitle('1.4. Tahapan AMI', 2);
        $section->addText("Pelaksanaan audit periode {$periode->nama} berlangsung {$fmt($periode->tanggal_mulai)} s.d. {$fmt($periode->tanggal_selesai)}, meliputi persiapan, desk evaluation, visitasi lapangan, pembahasan/verifikasi temuan, hingga penyampaian Laporan Akhir kepada RTM.", [], $justify);

        $section->addTitle('1.5. Kesimpulan Umum', 2);
        $section->addText("Observasi: {$rekap['observasi']}   |   Minor: {$rekap['minor']}   |   Mayor: {$rekap['mayor']}   |   Total Temuan: {$rekap['total']}   |   Temuan Positif: {$rekap['positif']}", ['bold' => true, 'size' => 10]);
        $kesUmum = trim((string) $periode->kesimpulan_umum);
        if ($kesUmum !== '') {
            foreach (preg_split('/\r\n|\r|\n/', $kesUmum) as $line) { $section->addText($line, [], $justify); }
        } else {
            $section->addText('[Kesimpulan Umum belum diisi. Lengkapi di menu Laporan AMI → Narasi Laporan.]', ['italic' => true, 'color' => '888888']);
        }

        // ══════════ II. LAPORAN AMI PER-AUDITI ══════════
        $section->addPageBreak();
        $section->addTitle('II. LAPORAN AUDIT MUTU INTERNAL (AMI)', 1);
        $section->addText("Laporan AMI disusun per auditi berdasarkan evaluasi laporan kinerja Tahun Akademik {$ta}.", [], $justify);

        $no2 = 0;
        foreach ($auditiUnits as $u) {
            $no2++;
            $items = ($temuanByUnit[$u->id] ?? collect())->values();
            $itemsPositif = ($temuanPositifByUnit[$u->id] ?? collect())->values();
            $nr = $narasi->get($u->id);
            $positif = collect(preg_split('/\r\n|\r|\n/', (string) ($nr?->temuan_positif)))->map(fn ($x) => trim($x))->filter();

            $section->addTitle("2.{$no2}. " . mb_strtoupper($u->nama_unit), 2);

            $section->addTitle('1. Temuan Positif', 3);
            if ($itemsPositif->isNotEmpty() || $positif->isNotEmpty()) {
                foreach ($itemsPositif as $tp) { $section->addListItem((string) ($tp->checklist?->temuan_auditor ?: $tp->deskripsi_temuan), 0, ['size' => 10]); }
                foreach ($positif as $p) { $section->addListItem($p, 0, ['size' => 10]); }
            } else {
                $section->addText('—', ['italic' => true, 'color' => '888888']);
            }

            $section->addTitle('2. Ringkasan Temuan Audit', 3);
            $t = $section->addTable('tbl');
            $t->addRow();
            foreach (['No', 'No. PTK', 'Sub-area (Standar)', 'Deskripsi / Uraian Temuan', 'OB', 'Minor', 'Mayor'] as $h) {
                $t->addCell(null, $thStyle)->addText($h, $thFont, $center);
            }
            if ($items->isEmpty()) {
                $t->addRow();
                $c = $t->addCell(9000);
                $c->getStyle()->setGridSpan(7);
                $c->addText('Tidak ada temuan.', $tdFont, $center);
            } else {
                $ni = 0;
                foreach ($items as $tm) {
                    $ni++;
                    $ob = in_array($tm->kategori, ['observasi', 'aoc', 'ofi'], true);
                    $minor = $tm->kategori === 'kts_minor';
                    $mayor = $tm->kategori === 'kts_major';
                    $t->addRow();
                    $t->addCell(null)->addText((string) $ni, $tdFont, $center);
                    $t->addCell(null)->addText($tm->nomorPtk(), $tdFont, $center);
                    $sub = $tm->standarMutu?->kode . ($tm->standarMutu?->nama ? ' — ' . $tm->standarMutu->nama : '');
                    $cSub = $t->addCell(null);
                    $cSub->addText($sub ?: '—', $tdFont);
                    $renopRef = $renopByStandar->get($tm->standar_mutu_id);
                    if ($renopRef && $renopRef->isNotEmpty()) {
                        $cSub->addText('Renop: ' . $renopRef->pluck('judul')->implode('; '), ['size' => 7.5, 'italic' => true]);
                    }
                    $t->addCell(null)->addText((string) ($tm->checklist?->temuan_auditor ?: $tm->deskripsi_temuan), $tdFont, $justify);
                    $t->addCell(null)->addText($ob ? '✓' : '', $tdFont, $center);
                    $t->addCell(null)->addText($minor ? '✓' : '', $tdFont, $center);
                    $t->addCell(null)->addText($mayor ? '✓' : '', $tdFont, $center);
                }
            }

            $section->addTitle('3. Kesimpulan Audit', 3);
            $kesAudit = trim((string) ($nr?->kesimpulan_audit));
            if ($kesAudit !== '') {
                foreach (preg_split('/\r\n|\r|\n/', $kesAudit) as $line) { $section->addText($line, [], $justify); }
            } else {
                $section->addText("Secara umum, pengelolaan pada unit {$u->nama_unit} periode {$ta} telah dilaksanakan. [Kesimpulan rinci belum diisi.]", ['italic' => true, 'color' => '888888']);
            }
        }

        // ══════════ LAMPIRAN: PTK (FM-AMI/03) ══════════
        $section->addPageBreak();
        $section->addTitle('LAMPIRAN', 1);
        $section->addText('Permintaan Tindakan Koreksi (PTK) — FM-AMI/03', ['bold' => true, 'size' => 12], $center);
        $section->addText('Formulir Temuan Audit & Permintaan Tindakan Koreksi per temuan.', ['italic' => true, 'color' => '555555'], $center);

        $noPtk = 0;
        $totalPtk = $auditiUnits->sum(fn ($u) => ($temuanByUnit[$u->id] ?? collect())->count());
        foreach ($auditiUnits as $u) {
            foreach (($temuanByUnit[$u->id] ?? collect())->values() as $temuan) {
                $noPtk++;
                $section->addPageBreak();
                $lead = $temuan->jadwal?->auditors->firstWhere('pivot.role', 'lead');
                $anggotaAud = $temuan->jadwal?->auditors->where('pivot.role', 'member') ?? collect();
                $pimpinanAuditi = $temuan->jadwal?->auditiUnit?->pimpinan();
                $jabatanAuditi = $temuan->jadwal?->auditiUnit?->jabatanPimpinan() ?? '—';
                $rtl = $temuan->carRtls->sortByDesc('id')->first();
                $ta2 = $temuan->jadwal?->periode?->tahunAkademik;

                $section->addText(mb_strtoupper($namaPT) . ' — Temuan Audit & Permintaan Tindakan Koreksi (PTK)', ['bold' => true, 'size' => 11]);
                $section->addText("FM-AMI/03/03 · PTK {$noPtk} dari {$totalPtk} · Auditi: {$u->nama_unit}", ['size' => 9, 'color' => '555555']);
                $section->addTextBreak(1);

                $f1 = $section->addTable('tbl');
                $rowPair = function ($t, $l1, $v1, $l2, $v2) use ($thStyle, $thFont, $tdFont) {
                    $t->addRow();
                    $t->addCell(2200, $thStyle)->addText($l1, $thFont);
                    $t->addCell(2600)->addText((string) $v1, $tdFont);
                    $t->addCell(2200, $thStyle)->addText($l2, $thFont);
                    $t->addCell(2600)->addText((string) $v2, $tdFont);
                };
                $rowPair($f1, 'Area Audit', $u->nama_unit, 'Tanggal Audit', $temuan->jadwal?->tanggal_pelaksanaan?->translatedFormat('d F Y') ?? '—');
                $rowPair($f1, 'Auditi', $jabatanAuditi, 'No. PTK', $temuan->nomorPtk());
                $rowPair($f1, 'Periode Audit', $ta2 ? 'Tahun Akademik ' . $ta2->nama : '—', 'Ketua Auditor', $lead?->user?->nama_lengkap ?? '—');
                $f1->addRow();
                $f1->addCell(2200, $thStyle)->addText('Ruang Lingkup', $thFont);
                $cScope = $f1->addCell(7400); $cScope->getStyle()->setGridSpan(3);
                $cScope->addText($temuan->standarMutu ? ($temuan->standarMutu->kode . ' — ' . $temuan->standarMutu->nama) : '—', $tdFont);
                $f1->addRow();
                $f1->addCell(2200, $thStyle)->addText('Anggota Auditor', $thFont);
                $cAng = $f1->addCell(7400); $cAng->getStyle()->setGridSpan(3);
                $cAng->addText($anggotaAud->isNotEmpty() ? $anggotaAud->map(fn ($a) => $a->user?->nama_lengkap)->filter()->implode(', ') : '—', $tdFont);

                $section->addTextBreak(1);
                $f2 = $section->addTable('tbl');
                $rowFull = function ($t, $lbl, $val) use ($thStyle, $thFont, $tdFont) {
                    $t->addRow();
                    $t->addCell(2200, $thStyle)->addText($lbl, $thFont);
                    $t->addCell(7400)->addText((string) $val, $tdFont);
                };
                $rowFull($f2, 'Standar/Kriteria', $temuan->klausul_dilanggar ?: ($temuan->standarMutu ? $temuan->standarMutu->kode . ' — ' . $temuan->standarMutu->nama : '—'));
                $rowFull($f2, 'Deskripsi Kondisi', $temuan->checklist?->temuan_auditor ?: ($temuan->deskripsi_temuan ?: '—'));
                $rowFull($f2, 'Akar Penyebab', $temuan->akar_masalah ?: '—');
                $rowFull($f2, 'Akibat', $temuan->dampak ?: '—');
                $rowFull($f2, 'Rekomendasi', $temuan->rekomendasi ?: '—');
                $rowFull($f2, 'Kategori', $temuan->kategoriLabel());

                $section->addTextBreak(1);
                $section->addText('Rencana Tindakan Koreksi (diisi Auditi)', ['bold' => true, 'size' => 10.5]);
                $f3 = $section->addTable('tbl');
                $rowFull($f3, 'Rencana Perbaikan', $rtl?->rencana_tindak_lanjut ?: '……………………………');
                $rowPair($f3, 'Jadwal Perbaikan', $rtl?->target_selesai?->translatedFormat('d F Y') ?? '……………', 'Penanggung Jawab', $jabatanAuditi);
                $rowPair($f3, 'Batas Waktu Closing', $temuan->deadline_closing?->translatedFormat('d F Y') ?? '……………', 'Status', $rtl?->statusLabel() ?? $temuan->statusLabel());

                $section->addTextBreak(2);
                $section->addText('Tempat Persetujuan', ['bold' => true, 'size' => 10.5]);
                $tSign = $section->addTable(['borderSize' => 0]);
                $tSign->addRow();
                $c1 = $tSign->addCell(4700, ['borderSize' => 0]);
                $c1->addText('Pimpinan Auditi,', ['size' => 9.5]);
                $c1->addTextBreak(3);
                $c1->addText($pimpinanAuditi?->nama_lengkap ?? '………………………', ['bold' => true, 'size' => 9.5]);
                $c1->addText($jabatanAuditi, ['size' => 8.5, 'color' => '555555']);
                $c2 = $tSign->addCell(4700, ['borderSize' => 0]);
                $c2->addText('Bogor, ' . ($temuan->jadwal?->tanggal_pelaksanaan ?? now())->translatedFormat('d F Y'), ['size' => 9.5]);
                $c2->addText('Ketua Auditor,', ['size' => 9.5]);
                $c2->addTextBreak(3);
                $c2->addText($lead?->user?->nama_lengkap ?? '………………………', ['bold' => true, 'size' => 9.5]);
            }
        }
        if ($totalPtk === 0) {
            $section->addText('Tidak ada temuan untuk dilampirkan sebagai PTK.', ['italic' => true, 'color' => '888888'], $center);
        }

        $tmpOut = tempnam(sys_get_temp_dir(), 'jilid') . '.docx';
        $writer = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');
        $writer->save($tmpOut);
        if ($logoTmp) @unlink($logoTmp);

        return response()->download($tmpOut, "Laporan-AMI-{$periode->id}.docx", [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend(true);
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
            ->stream("FM-AMI-03-PTK-{$temuan->nomorPtk()}.pdf");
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
        // Diurutkan berdasarkan nomorPtk() (bukan kode_temuan internal) — sesuai yang ditampilkan di formulir.
        $temuans = $jadwal->temuans()
            ->with(['jadwal.periode.tahunAkademik', 'jadwal.auditiUnit', 'jadwal.auditors.user', 'standarMutu', 'checklist', 'carRtls.pic'])
            ->get()->sortBy(fn ($t) => $t->nomorPtk())->values();
        $kepalaLpm = $this->kepalaLpm();
        return Pdf::loadView('reports.ami-forms.ptk-jadwal', compact('jadwal', 'temuans', 'kepalaLpm'))
            ->setPaper('a4', 'portrait')
            ->stream("FM-AMI-03-PTK-Jadwal-{$jadwal->id}.pdf");
    }

    /** FM-AMI/04 — Log Temuan Audit (per periode). */
    public function amiLogTemuan(AmiPeriode $periode)
    {
        $periode->load('tahunAkademik');
        // Diurutkan per jadwal, lalu berdasarkan nomorPtk() (bukan kode_temuan internal).
        $temuans = AmiTemuan::with('jadwal.auditiUnit', 'jadwal.periode.tahunAkademik')
            ->whereHas('jadwal', fn ($q) => $q->where('ami_periode_id', $periode->id))
            ->orderBy('ami_jadwal_id')->get()
            ->sortBy(fn ($t) => [$t->ami_jadwal_id, $t->nomorPtk()])->values();
        return Pdf::loadView('reports.ami-forms.log-temuan', compact('periode', 'temuans'))
            ->setPaper('a4', 'portrait')
            ->stream("FM-AMI-04-LogTemuan-{$periode->id}.pdf");
    }

    /**
     * FM-AMI/06 — Monitoring Rencana Tindak Lanjut (RTL) AMI, format formulir resmi
     * (kolom centang *M/*MP/*BM/*MY diambil dari status_pemenuhan checklist asal temuan,
     * kolom Status & PIC dari CAR/RTL). Satu baris per RTL; temuan tanpa RTL tetap tampil 1 baris.
     */
    public function amiMonitoringRtl(AmiPeriode $periode, Request $request)
    {
        $periode->load('tahunAkademik');
        $unit = $request->filled('unit') ? \App\Models\UnitKerja::find($request->integer('unit')) : null;
        $rows = $this->buildAmiMonitoringRtlRows($periode, $unit);

        $filename = "FM-AMI-06-MonitoringRTL-{$periode->id}" . ($unit ? '-' . \Illuminate\Support\Str::slug($unit->nama_unit) : '') . '.pdf';
        $kode = 'FM-AMI/06/00';

        return Pdf::loadView('reports.ami-forms.monitoring-rtl', compact('periode', 'unit', 'rows', 'kode'))
            ->setPaper('a4', 'landscape')
            ->stream($filename);
    }

    /** TAZ.AMI/FM.02 — sama isinya dgn FM-AMI/06, kode formulir mengikuti penomoran baru (spt TAZ.RTM/FM.02). */
    public function amiMonitoringRtlTaz(AmiPeriode $periode, Request $request)
    {
        $periode->load('tahunAkademik');
        $unit = $request->filled('unit') ? \App\Models\UnitKerja::find($request->integer('unit')) : null;
        $rows = $this->buildAmiMonitoringRtlRows($periode, $unit);

        $filename = "TAZ-AMI-FM02-MonitoringRTL-{$periode->id}" . ($unit ? '-' . \Illuminate\Support\Str::slug($unit->nama_unit) : '') . '.pdf';
        $kode = 'TAZ.AMI/FM.02';

        return Pdf::loadView('reports.ami-forms.monitoring-rtl', compact('periode', 'unit', 'rows', 'kode'))
            ->setPaper('a4', 'landscape')
            ->stream($filename);
    }

    /** Baris Monitoring RTL AMI (dipakai bersama oleh FM-AMI/06 & TAZ.AMI/FM.02 — isi identik, kode formulir beda). */
    private function buildAmiMonitoringRtlRows(AmiPeriode $periode, ?\App\Models\UnitKerja $unit): \Illuminate\Support\Collection
    {
        $scopeUnits = $this->amiExportScopeUnits($unit);

        $temuans = AmiTemuan::whereHas('jadwal', fn ($q) => $q->where('ami_periode_id', $periode->id)
                ->when($unit, fn ($j) => $j->where('auditi_unit_id', $unit->id))
                ->when(!$unit && $scopeUnits !== null, fn ($j) => $j->whereIn('auditi_unit_id', $scopeUnits)))
            ->with(['jadwal.auditiUnit', 'checklist', 'carRtls.pic'])
            ->orderBy('ami_jadwal_id')->get()
            ->sortBy(fn ($t) => [$t->ami_jadwal_id, $t->nomorPtk()])->values();

        $rows = collect();
        foreach ($temuans as $t) {
            $rtls = $t->carRtls;
            if ($rtls->isEmpty()) {
                $rows->push((object) [
                    'kode' => $t->nomorPtk(),
                    'lingkup' => $t->deskripsi_temuan,
                    'pemenuhan' => $t->checklist?->status_pemenuhan,
                    'statusLabel' => 'Belum ada RTL',
                    'pic' => null,
                ]);
                continue;
            }
            foreach ($rtls as $rtl) {
                $rows->push((object) [
                    'kode' => $t->nomorPtk(),
                    'lingkup' => $rtl->rencana_tindak_lanjut ?: $t->deskripsi_temuan,
                    'pemenuhan' => $t->checklist?->status_pemenuhan,
                    'statusLabel' => $rtl->statusLabel(),
                    'pic' => $rtl->pic?->nama_lengkap,
                ]);
            }
        }

        return $rows;
    }

    /** FM-AMI/05 — Daftar Hadir Pelaksanaan AMI (per jadwal). */
    public function amiDaftarHadir(AmiJadwal $jadwal)
    {
        $jadwal->load(['auditiUnit', 'auditors.user', 'visitLogs']);
        return Pdf::loadView('reports.ami-forms.daftar-hadir', compact('jadwal'))
            ->setPaper('a4', 'portrait')
            ->stream("FM-AMI-05-DaftarHadir-{$jadwal->id}.pdf");
    }

    // ===== Rekap Jadwal Audit =====
    /** @return array{0: \Illuminate\Support\Collection, 1: ?\App\Models\AmiPeriode} */
    private function amiJadwalRekapData(Request $request): array
    {
        $u = auth()->user();
        $auditorId = $u->canPlanAmi() ? null : $u->auditor()->value('id');

        $periodeId = $request->query('periode');
        $periode = $periodeId
            ? \App\Models\AmiPeriode::find($periodeId)
            : \App\Models\AmiPeriode::where('status', 'aktif')->orderByDesc('tanggal_mulai')->first();

        $status = $request->query('status', '');
        $tahap = $request->query('tahap', '');
        $search = $request->query('search', '');

        $jadwals = AmiJadwal::query()
            ->when($auditorId !== null, fn ($q) => $q->where(fn ($w) => $w
                ->where('lead_auditor_id', $auditorId)
                ->orWhereHas('auditors', fn ($a) => $a->where('auditors.id', $auditorId))))
            ->when($periode, fn ($q) => $q->where('ami_periode_id', $periode->id))
            ->when($search, fn ($q) => $q->whereHas('auditiUnit', fn ($qq) => $qq->where('nama_unit', 'like', "%{$search}%")))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($tahap, fn ($q) => $q->where('tahap', $tahap))
            ->with(['periode', 'auditiUnit', 'leadAuditor.user', 'auditors.user',
                'checklists:id,ami_jadwal_id,standar_mutu_id,status_pemenuhan'])
            ->withCount('temuans')
            ->orderBy('tanggal_pelaksanaan')->orderBy('jam_mulai')
            ->get();

        return [$jadwals, $periode];
    }

    /** Baris rekap (1 baris/jadwal) siap pakai untuk PDF/Excel, termasuk progres checklist. */
    private function amiJadwalRekapRows(\Illuminate\Support\Collection $jadwals): array
    {
        return $jadwals->map(function ($j) {
            $scope = $j->scope_standar_ids ?? [];
            $items = empty($scope) ? $j->checklists : $j->checklists->whereIn('standar_mutu_id', $scope);
            $total = $items->count();
            $dinilai = $items->where('status_pemenuhan', '!=', 'belum_dinilai')->count();
            $anggota = $j->auditors->where('pivot.role', 'member')
                ->map(fn ($a) => $a->user?->nama_lengkap ?? '—')->implode(', ');
            return [
                'jadwal'   => $j,
                'pct'      => $total > 0 ? (int) round($dinilai / $total * 100) : 0,
                'scope_n'  => count($scope) ?: $total,
                'anggota'  => $anggota ?: '—',
            ];
        })->all();
    }

    public function amiJadwalRekapPdf(Request $request)
    {
        [$jadwals, $periode] = $this->amiJadwalRekapData($request);
        $rows = $this->amiJadwalRekapRows($jadwals);
        return Pdf::loadView('reports.ami-jadwal-rekap', compact('rows', 'periode'))
            ->setPaper('a4', 'landscape')->stream('Rekap-Jadwal-Audit.pdf');
    }

    public function amiJadwalRekapExcel(Request $request)
    {
        [$jadwals, $periode] = $this->amiJadwalRekapData($request);
        $rows = $this->amiJadwalRekapRows($jadwals);
        return $this->streamXlsx('Rekap-Jadwal-Audit.xlsx', function (Writer $w) use ($rows, $periode) {
            $w->addRow(Row::fromValues(['REKAP JADWAL AUDIT MUTU INTERNAL (AMI)']));
            $w->addRow(Row::fromValues([$periode?->nama ?? 'Seluruh periode']));
            $w->addRow(Row::fromValues([]));
            $w->addRow(Row::fromValuesWithStyle([
                'No', 'Unit Auditi', 'Tipe', 'Tanggal', 'Jam', 'Ruangan', 'Status',
                'Lead Auditor', 'Anggota Auditor', 'Jml Tim Auditor', 'Jml Standar Scope', '% Checklist Dinilai', 'Jml Temuan',
            ], $this->headerStyle()));

            foreach ($rows as $i => $r) {
                $j = $r['jadwal'];
                $w->addRow(Row::fromValues([
                    $i + 1,
                    $j->auditiUnit?->nama_unit ?? '—',
                    $j->tahapLabel(),
                    $j->tanggal_pelaksanaan?->translatedFormat('d M Y') ?? '—',
                    trim(($j->jam_mulai ?? '') . '–' . ($j->jam_selesai ?? '')),
                    $j->ruangan ?? '—',
                    $j->statusLabel(),
                    $j->leadAuditor?->user?->nama_lengkap ?? '—',
                    $r['anggota'],
                    $j->auditors->count(),
                    $r['scope_n'],
                    $r['pct'] . '%',
                    $j->temuans_count,
                ]));
            }
        });
    }

    // ===== Formulir resmi RTM (TAZ.RTM) =====

    /** TAZ.RTM/FM.01 — Notulen Rapat Tinjauan Manajemen (per RTM). */
    public function rtmNotulen(Rtm $rtm)
    {
        $this->abortUnlessBolehLihatRtm($rtm);
        $rtm->load(['tahunAkademik', 'pemimpinRapat', 'creator', 'pesertas.user', 'keputusans.picUser', 'keputusans.picUnit']);
        return Pdf::loadView('reports.rtm-forms.notulen', compact('rtm'))
            ->setPaper('a4', 'portrait')
            ->stream("TAZ-RTM-FM01-Notulen-{$rtm->id}.pdf");
    }

    /** TAZ.RTM/FM.02 — Monitoring RTL RTM (per RTM). */
    public function rtmMonitoringRtl(Rtm $rtm)
    {
        $this->abortUnlessBolehLihatRtm($rtm);
        $rtm->load(['tahunAkademik', 'pemimpinRapat', 'keputusans.picUser', 'keputusans.picUnit']);
        return Pdf::loadView('reports.rtm-forms.monitoring-rtl', compact('rtm'))
            ->setPaper('a4', 'landscape')
            ->stream("TAZ-RTM-FM02-MonitoringRTL-{$rtm->id}.pdf");
    }

    /** RTM & formulirnya dibuka pengelola (pengendalian.view) MAUPUN peserta terdaftar di RTM ini. */
    private function abortUnlessBolehLihatRtm(Rtm $rtm): void
    {
        $user = auth()->user();
        $isPeserta = $rtm->pesertas()->where('user_id', $user->id)->exists();
        abort_unless($user->can('pengendalian.view') || $isPeserta, 403);
    }

    public function amiExcel(AmiPeriode $periode, Request $request)
    {
        $unit = $request->filled('unit') ? \App\Models\UnitKerja::find($request->integer('unit')) : null;
        $scopeUnits = $this->amiExportScopeUnits($unit);

        [$entries, ] = $this->buildAmiLaporanData($periode, $unit, $scopeUnits);

        $tipeAkademik = ['universitas', 'fakultas', 'program_studi'];
        $akademik  = $entries->filter(fn ($e) => in_array($e['unit']->tipe_unit, $tipeAkademik, true));
        $pendukung = $entries->filter(fn ($e) => !in_array($e['unit']->tipe_unit, $tipeAkademik, true));

        $filename = "Laporan-AMI-{$periode->kode}" . ($unit ? '-' . \Illuminate\Support\Str::slug($unit->nama_unit) : '') . '.xlsx';

        return $this->streamXlsx($filename, function (Writer $w) use ($periode, $unit, $akademik, $pendukung) {
            $headerStyle = $this->headerStyle();
            $unitHeaderStyle = (new Style())->withFontBold(true)->withFontSize(11)->withBackgroundColor(Color::rgb(237, 242, 251));

            $writeSheet = function ($entries) use ($w, $periode, $unit, $headerStyle, $unitHeaderStyle) {
                $w->addRow(Row::fromValues(["LAPORAN AUDIT MUTU INTERNAL"]));
                $w->addRow(Row::fromValues(["Periode: " . $periode->nama]));
                if ($unit) {
                    $w->addRow(Row::fromValues(["Unit: " . $unit->nama_unit]));
                }
                $w->addRow(Row::fromValues([]));

                if ($entries->isEmpty()) {
                    $w->addRow(Row::fromValues(["Tidak ada temuan pada kelompok unit ini."]));
                    return;
                }

                foreach ($entries as $e) {
                    $rows = $e['rows'];
                    $w->addRow(Row::fromValuesWithStyle([$e['unit']->nama_unit . " ({$rows->count()} temuan)"], $unitHeaderStyle));
                    $w->addRow(Row::fromValuesWithStyle([
                        'No', 'Kode', 'Lead Auditor', 'Standar', 'Kategori',
                        'Deskripsi Temuan', 'Rekomendasi', 'Status TL', '# CAR/RTL', 'Lampiran Bukti',
                    ], $headerStyle));

                    $no = 1; // nomor urut reset tiap unit
                    foreach ($rows as $r) {
                        $w->addRow(Row::fromValues([
                            $no++,
                            $r->kode,
                            $r->leadAuditor ?? '-',
                            $r->standarNama ?? '-',
                            $r->kategoriLabel,
                            strip_tags($r->deskripsi ?? ''),
                            strip_tags($r->rekomendasi ?? ''),
                            $r->statusLabel,
                            $r->jumlahRtl,
                            $r->buktiLinks ? implode(' | ', $r->buktiLinks) : '-',
                        ]));
                    }
                    $w->addRow(Row::fromValues([]));
                }
            };

            $w->getCurrentSheet()->setName('Fakultas & Prodi');
            $writeSheet($akademik);

            $w->addNewSheetAndMakeItCurrent()->setName('Unit Pendukung');
            $writeSheet($pendukung);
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

    // ===== LKPS — DKPS (Dokumen Kinerja Program Studi), format resmi LAMEMBA =====
    private function lkpsDkpsService(\App\Models\ProgramStudi $prodi, \Illuminate\Http\Request $r): \App\Services\Lkps\LkpsExportService
    {
        $ts = (int) ($r->query('ts') ?: 0) ?: null;
        return new \App\Services\Lkps\LkpsExportService($prodi, $ts);
    }

    public function lkpsDkpsExcel(\App\Models\ProgramStudi $prodi, \Illuminate\Http\Request $r)
    {
        $svc = $this->lkpsDkpsService($prodi, $r);
        return $this->streamXlsx("DKPS-{$prodi->kode}-TS{$svc->ts()}.xlsx", function (Writer $w) use ($svc, $prodi) {
            $headerStyle = $this->headerStyle();
            $w->addRow(Row::fromValuesWithStyle(['DOKUMEN KINERJA PROGRAM STUDI (DKPS) — LAMEMBA'], $headerStyle));
            $w->addRow(Row::fromValues(['Program Studi: ' . $prodi->nama]));
            $w->addRow(Row::fromValues(['TS: ' . $svc->tsLabel($svc->ts())]));
            $w->addRow(Row::fromValues([]));
            $w->addRow(Row::fromValuesWithStyle(['No', 'Sheet', 'Judul Tabel', 'Sumber Data', 'Status'], $headerStyle));
            foreach ($svc->tables() as $i => [$sheet, $judul, $sumber, $auto]) {
                $w->addRow(Row::fromValues([$i + 1, $sheet, $judul, $sumber, $auto ? 'Otomatis' : 'Manual']));
            }
            foreach ($svc->tables() as [$sheet, $judul, $sumber, $auto]) {
                $t = $svc->table($sheet);
                $w->addNewSheetAndMakeItCurrent();
                $w->getCurrentSheet()->setName(mb_substr($sheet, 0, 31));
                $w->addRow(Row::fromValuesWithStyle([$t['title']], $this->headerStyle()));
                if (!($t['auto'] ?? false)) {
                    $w->addRow(Row::fromValues(['(Diisi manual — sumber: ' . ($t['sumber'] ?? '-') . ')']));
                }
                $w->addRow(Row::fromValuesWithStyle($t['cols'], $headerStyle));
                foreach ($t['rows'] as $row) {
                    $w->addRow(Row::fromValues(array_values($row)));
                }
                if (!empty($t['total'])) {
                    $w->addRow(Row::fromValuesWithStyle(array_values($t['total']), $this->headerStyle()));
                }
                if (!($t['auto'] ?? false) && empty($t['rows'])) {
                    for ($i = 0; $i < 5; $i++) $w->addRow(Row::fromValues(array_fill(0, count($t['cols']), '')));
                }
            }
        });
    }

    public function lkpsDkpsPdf(\App\Models\ProgramStudi $prodi, \Illuminate\Http\Request $r)
    {
        $svc = $this->lkpsDkpsService($prodi, $r);
        $tabel = collect($svc->tables())->map(fn ($t) => $svc->table($t[0]))->all();
        return Pdf::loadView('reports.lkps-dkps', ['svc' => $svc, 'prodi' => $prodi, 'tabel' => $tabel])
            ->setPaper('a4', 'landscape')
            ->stream("DKPS-{$prodi->kode}-TS{$svc->ts()}.pdf");
    }

    // ===== RIP =====
    private function ripData(): \Illuminate\Support\Collection
    {
        return \App\Models\Rip::with([
            'unitKerja',
            'fases' => fn ($q) => $q->orderBy('nomor_fase'),
            'renstras:id,nama,rip_id',
        ])->orderByDesc('tahun_awal')->get();
    }

    /** Baris datar (RIP → Fase → tiap pernyataan Arah Strategis), diberi kode RI-XXX berurutan per RIP. */
    private function ripRows(\Illuminate\Support\Collection $rips): array
    {
        $rows = [];
        foreach ($rips as $r) {
            $warisan = $r->renstras->pluck('nama')->implode('; ') ?: '— belum ada Renstra turunan —';
            $no = 0;
            $adaArah = false;
            foreach ($r->fases as $f) {
                foreach (($f->arah_strategis ?? []) as $itm) {
                    $arahText = is_array($itm) ? ($itm['arah'] ?? '') : (string) $itm;
                    if ($arahText === '') continue;
                    $adaArah = true;
                    $no++;
                    $rows[] = [
                        'rip' => $r, 'fase' => $f, 'warisan' => $warisan,
                        'kode' => sprintf('RI-%03d', $no), 'arah' => $arahText,
                    ];
                }
            }
            if (!$adaArah) {
                $rows[] = ['rip' => $r, 'fase' => null, 'warisan' => $warisan, 'kode' => '—', 'arah' => null];
            }
        }
        return $rows;
    }

    public function ripPdf()
    {
        $rows = $this->ripRows($this->ripData());
        return Pdf::loadView('reports.rip', compact('rows'))
            ->setPaper('a4', 'landscape')->stream('RIP.pdf');
    }

    public function ripExcel()
    {
        $rows = $this->ripRows($this->ripData());
        return $this->streamXlsx('RIP.xlsx', function (Writer $w) use ($rows) {
            $w->addRow(Row::fromValues(['RENCANA INDUK PENGEMBANGAN (RIP)']));
            $w->addRow(Row::fromValues(['Universitas Islam Tazkia']));
            $w->addRow(Row::fromValues([]));
            $w->addRow(Row::fromValuesWithStyle([
                'Kode', 'RIP', 'Tahun', 'Fase', 'Tahun Fase', 'Arah Strategis', 'Status Fase',
                'Penanggung Jawab', 'Warisan (Diturunkan ke Renstra)',
            ], $this->headerStyle()));

            foreach ($rows as $r) {
                $f = $r['fase'];
                $w->addRow(Row::fromValues([
                    $r['kode'],
                    $r['rip']->nama,
                    $r['rip']->tahun_awal . '–' . $r['rip']->tahun_akhir,
                    $f?->nama ?? '—',
                    $f ? ($f->tahun_awal . '–' . $f->tahun_akhir) : '',
                    $r['arah'] ?? '—',
                    $f?->statusLabel() ?? '',
                    $r['rip']->unitKerja?->nama_unit ?? '—',
                    $r['warisan'],
                ]));
            }
        });
    }

    // ===== RENSTRA =====
    /** @return array{0: \Illuminate\Support\Collection, 1: string} */
    private function renstraData(Request $request): array
    {
        $u = auth()->user();
        $scopeUnits = $u->isInstitutionalManager() ? null : ($u->accessibleUnitIds() ?? []);

        $level = $request->query('level', '');     // '' | univ | fak
        $status = $request->query('status', '');
        $rip = $request->query('rip', '');
        $periode = $request->query('periode', ''); // "2025-2029"

        $q = \App\Models\Renstra::with([
            'unitKerja', 'rip:id,nama', 'parentRenstra:id,nama',
            'sasaranStrategis' => fn ($qq) => $qq->orderBy('urutan'),
            'sasaranStrategis.ikus' => fn ($qq) => $qq->orderBy('urutan'),
            'sasaranStrategis.picUnits:id,nama_unit',
        ])->when($scopeUnits !== null, fn ($qq) => $qq->whereIn('unit_kerja_id', $scopeUnits))
            ->when($level === 'univ', fn ($qq) => $qq->whereNull('parent_renstra_id'))
            ->when($level === 'fak', fn ($qq) => $qq->whereNotNull('parent_renstra_id'))
            ->when($status, fn ($qq) => $qq->where('status', $status))
            ->when($rip, fn ($qq) => $qq->where(fn ($w) => $w->where('rip_id', $rip)
                ->orWhereHas('parentRenstra', fn ($p) => $p->where('rip_id', $rip))))
            ->when($periode, function ($qq) use ($periode) {
                [$awal, $akhir] = array_pad(explode('-', $periode), 2, null);
                if ($awal && $akhir) $qq->where('tahun_awal', $awal)->where('tahun_akhir', $akhir);
            })
            ->orderByDesc('tahun_awal')->orderBy('nama');

        $label = match ($level) {
            'univ' => 'Renstra Universitas',
            'fak'  => 'Renstra Fakultas',
            default => 'Renstra Universitas & Fakultas',
        };

        return [$q->get(), $label];
    }

    /** Baris datar (Renstra → Sasaran Strategis → IKU) untuk PDF/Excel, disertai PIC & warisan (induk). */
    private function renstraRows(\Illuminate\Support\Collection $renstras): array
    {
        $rows = [];
        foreach ($renstras as $r) {
            $warisan = $r->parent_renstra_id
                ? 'Renstra Universitas: ' . ($r->parentRenstra->nama ?? '—')
                : 'RIP: ' . ($r->rip->nama ?? '—');
            if ($r->sasaranStrategis->isEmpty()) {
                $rows[] = ['renstra' => $r, 'sasaran' => null, 'iku' => null, 'warisan' => $warisan, 'kode' => '—'];
                continue;
            }
            foreach ($r->sasaranStrategis as $s) {
                $pic = $s->picUnits->pluck('nama_unit')->implode(', ') ?: '—';
                $kode = sprintf('RS-%03d', $s->urutan);
                if ($s->ikus->isEmpty()) {
                    $rows[] = ['renstra' => $r, 'sasaran' => $s, 'iku' => null, 'pic' => $pic, 'warisan' => $warisan, 'kode' => $kode];
                    continue;
                }
                foreach ($s->ikus as $iku) {
                    $rows[] = ['renstra' => $r, 'sasaran' => $s, 'iku' => $iku, 'pic' => $pic, 'warisan' => $warisan, 'kode' => $kode];
                }
            }
        }
        return $rows;
    }

    public function renstraPdf(Request $request)
    {
        [$renstras, $label] = $this->renstraData($request);
        $rows = $this->renstraRows($renstras);
        return Pdf::loadView('reports.renstra', compact('rows', 'label'))
            ->setPaper('a4', 'landscape')->stream("Renstra-{$label}.pdf");
    }

    public function renstraExcel(Request $request)
    {
        [$renstras, $label] = $this->renstraData($request);
        $rows = $this->renstraRows($renstras);
        return $this->streamXlsx("Renstra-{$label}.xlsx", function (Writer $w) use ($rows, $label) {
            $w->addRow(Row::fromValues([mb_strtoupper($label)]));
            $w->addRow(Row::fromValues(['Universitas Islam Tazkia']));
            $w->addRow(Row::fromValues([]));
            $w->addRow(Row::fromValuesWithStyle([
                'Kode', 'Renstra', 'Tahun', 'Status', 'Sasaran Strategis', 'IKU/IKT', 'Target', 'Satuan', 'Klasifikasi',
                'Penanggung Jawab (PIC)', 'Warisan (Induk)',
            ], $this->headerStyle()));

            foreach ($rows as $r) {
                $iku = $r['iku'];
                $w->addRow(Row::fromValues([
                    $r['kode'],
                    $r['renstra']->nama,
                    $r['renstra']->tahun_awal . '–' . $r['renstra']->tahun_akhir,
                    ucfirst($r['renstra']->status),
                    $r['sasaran']?->judul ?? '—',
                    $iku?->nama ?? '—',
                    $iku?->target ?? '',
                    $iku?->satuan ?? '',
                    $iku ? $iku->klasifikasiLabel() : '',
                    $r['pic'] ?? '—',
                    $r['warisan'],
                ]));
            }
        });
    }

    // ===== RENOP =====
    /** @return array{0: \Illuminate\Support\Collection, 1: string} */
    private function renopData(Request $request): array
    {
        $u = auth()->user();
        $scopeUnits = $u->isInstitutionalManager() ? null : ($u->accessibleUnitIds() ?? []);

        $status = $request->query('status', '');
        $renstraId = $request->query('renstra', '');

        $q = \App\Models\Renop::with([
            'unitKerja', 'renstra:id,nama', 'tahunAkademik',
            'sasaranMutus' => fn ($qq) => $qq->orderBy('id'),
            'sasaranMutus.sasaranStrategis:id,judul',
        ])->when($scopeUnits !== null, fn ($qq) => $qq->whereIn('unit_kerja_id', $scopeUnits))
            ->when($status, fn ($qq) => $qq->where('status', $status))
            ->when($renstraId, fn ($qq) => $qq->where('renstra_id', $renstraId))
            ->orderByDesc('created_at');

        return [$q->get(), 'Renop'];
    }

    /** Baris datar (Renop → butir Sasaran Mutu) untuk PDF/Excel, disertai PIC & warisan (Sasaran Strategis asal). */
    /** Baris datar (Renop → butir), diberi kode RO-XXX berurutan per Renop. */
    private function renopRows(\Illuminate\Support\Collection $renops): array
    {
        $rows = [];
        foreach ($renops as $r) {
            $pic = $r->unitKerja?->nama_unit ?? '—';
            if ($r->sasaranMutus->isEmpty()) {
                $rows[] = ['renop' => $r, 'butir' => null, 'pic' => $pic, 'kode' => '—'];
                continue;
            }
            $no = 0;
            foreach ($r->sasaranMutus as $b) {
                $no++;
                $warisan = $b->sasaranStrategis
                    ? 'Sasaran Strategis: ' . $b->sasaranStrategis->judul . ' (Renstra: ' . ($r->renstra->nama ?? '—') . ')'
                    : '— tidak tertaut Sasaran Strategis —';
                $rows[] = ['renop' => $r, 'butir' => $b, 'pic' => $pic, 'warisan' => $warisan, 'kode' => sprintf('RO-%03d', $no)];
            }
        }
        return $rows;
    }

    public function renopPdf(Request $request)
    {
        [$renops, $label] = $this->renopData($request);
        $rows = $this->renopRows($renops);
        return Pdf::loadView('reports.renop', compact('rows'))
            ->setPaper('a4', 'landscape')->stream('Renop.pdf');
    }

    public function renopExcel(Request $request)
    {
        [$renops, $label] = $this->renopData($request);
        $rows = $this->renopRows($renops);
        return $this->streamXlsx('Renop.xlsx', function (Writer $w) use ($rows) {
            $w->addRow(Row::fromValues(['RENCANA OPERASIONAL (RENOP)']));
            $w->addRow(Row::fromValues(['Universitas Islam Tazkia']));
            $w->addRow(Row::fromValues([]));
            $w->addRow(Row::fromValuesWithStyle([
                'Kode', 'Renop', 'Tahun Akademik', 'Status', 'Butir (IKU)', 'Target', 'Satuan',
                'Penanggung Jawab (PIC)', 'Warisan (Sasaran Strategis Asal)',
            ], $this->headerStyle()));

            foreach ($rows as $r) {
                $b = $r['butir'];
                $w->addRow(Row::fromValues([
                    $r['kode'],
                    $r['renop']->nama,
                    $r['renop']->tahunAkademik?->nama ?? '—',
                    ucfirst($r['renop']->status),
                    $b?->judul ?? '—',
                    $b?->target_nilai ?? '',
                    $b?->satuan ?? '',
                    $r['pic'],
                    $r['warisan'] ?? '',
                ]));
            }
        });
    }

    // ===== HELPERS =====

    /**
     * Batas unit utk unduhan laporan Monev: null = institusi (semua unit).
     * Non-institusi cuma boleh unduh lingkupnya sendiri — 403 kalau nekat minta unit di luar itu via URL.
     */
    protected function monevExportScopeUnits(?\App\Models\UnitKerja $requestedUnit): ?array
    {
        $user = auth()->user();
        if ($user->isInstitutionalManager()) return null;

        $scopeUnits = $user->accessibleUnitIds() ?? [];
        if ($requestedUnit && !in_array($requestedUnit->id, $scopeUnits, true)) {
            abort(403);
        }
        return $scopeUnits;
    }

    protected function headerStyle(): Style
    {
        return (new Style())
            ->withFontBold(true)
            ->withBackgroundColor(Color::rgb(36, 81, 168))
            ->withFontColor(Color::WHITE);
    }

    /**
     * Standar mutu beserta pernyataan & indikatornya. $kategori = 'all' menggabungkan
     * SN-Dikti + Tambahan PT + Unit Kerja sekaligus (bukan cuma satu tab), diurutkan
     * per-kategori dulu (sesuai urutan tab di UI) baru per-kelompok & urutan.
     */
    private function standarMutuData(string $kategori): \Illuminate\Support\Collection
    {
        $semuaKategori = ['sn_dikti', 'tambahan_pt', 'unit_kerja'];
        abort_unless($kategori === 'all' || in_array($kategori, $semuaKategori, true), 404);

        $q = \App\Models\StandarMutu::query();
        if ($kategori === 'all') {
            $q->whereIn('kategori', $semuaKategori)
              ->orderByRaw("FIELD(kategori, '" . implode("','", $semuaKategori) . "')");
        } else {
            $q->where('kategori', $kategori);
        }

        // Edisi 2026 (konsolidasi butir instrumen akreditasi dari Excel) menggantikan
        // edisi 2025 di katalog ini; lihat catatan yang sama di
        // Monev\Pelaksanaan\Form::edisiIndikatorTahun.
        return $q->with([
                'pernyataans' => fn ($q) => $q->where('tahun', 2026)->orderBy('urutan'),
                'pernyataans.indikators' => fn ($q) => $q->orderBy('urutan'),
                'pernyataans.indikators.picUnits',
                'indikators' => fn ($q) => $q->where('tahun', 2026)->orderBy('urutan'),
                'indikators.picUnits',
                'picPelaksanaan',
                'unitKerja',
            ])
            ->orderBy('kelompok')->orderBy('urutan')->get();
    }

    /** Label PIC Pelaksanaan efektif utk 1 baris (indikator atau standar), + penanda warisan/khusus. */
    private function picWarisanLabel(\App\Models\StandarMutu $standar, ?\App\Models\StandarIndikator $ind): string
    {
        if ($ind) {
            $units = $ind->picEfektif();
            $status = $ind->isPicKhusus() ? 'khusus' : 'warisan standar';
        } else {
            $units = $standar->picPelaksanaan;
            $status = 'warisan standar';
        }
        if ($units->isEmpty()) return '—';
        return $units->pluck('nama_unit')->implode(', ') . ' (' . $status . ')';
    }

    /** Baris datar (Pernyataan, Indikator, Satuan, Target, Strategi, PIC) untuk PDF/Excel. */
    private function standarMutuRows(\Illuminate\Support\Collection $standars): array
    {
        $rows = [];
        foreach ($standars as $s) {
            $handled = [];
            foreach ($s->pernyataans as $p) {
                if ($p->indikators->isEmpty()) {
                    $rows[] = ['standar' => $s, 'pernyataan' => $p->pernyataan_lengkap ?: '—', 'landasan' => $p->landasan, 'ind' => null, 'pic' => $this->picWarisanLabel($s, null)];
                }
                foreach ($p->indikators as $ind) {
                    $handled[] = $ind->id;
                    $rows[] = ['standar' => $s, 'pernyataan' => $p->pernyataan_lengkap ?: '—', 'landasan' => $p->landasan, 'ind' => $ind, 'pic' => $this->picWarisanLabel($s, $ind)];
                }
            }
            foreach ($s->indikators as $ind) {
                if (in_array($ind->id, $handled, true)) continue;
                $rows[] = ['standar' => $s, 'pernyataan' => '—', 'landasan' => null, 'ind' => $ind, 'pic' => $this->picWarisanLabel($s, $ind)];
            }
            if ($s->pernyataans->isEmpty() && $s->indikators->isEmpty()) {
                $rows[] = ['standar' => $s, 'pernyataan' => '—', 'landasan' => null, 'ind' => null, 'pic' => $this->picWarisanLabel($s, null)];
            }
        }
        return $rows;
    }

    private function kategoriLabelStandar(string $kategori): string
    {
        return [
            'sn_dikti'    => 'SN-Dikti',
            'tambahan_pt' => 'Standar Tambahan PT',
            'unit_kerja'  => 'Standar Unit Kerja',
            'all'         => 'Semua Kategori (SN-Dikti + Tambahan PT + Unit Kerja)',
        ][$kategori] ?? $kategori;
    }

    /** Export PDF standar mutu (tabel Pernyataan · Indikator · Satuan · Target · Strategi · PIC). */
    public function standarMutuPdf(string $kategori)
    {
        $standars = $this->standarMutuData($kategori);
        $rows = $this->standarMutuRows($standars);
        $kategoriLabel = $this->kategoriLabelStandar($kategori);

        return Pdf::loadView('reports.standar-mutu', compact('rows', 'kategori', 'kategoriLabel'))
            ->setPaper('a4', 'landscape')
            ->stream('Standar-Mutu-' . ($kategori === 'all' ? 'Semua' : $kategori) . '.pdf');
    }

    /** Export Excel standar mutu. */
    public function standarMutuExcel(string $kategori)
    {
        $standars = $this->standarMutuData($kategori);
        $rows = $this->standarMutuRows($standars);
        $kategoriLabel = $this->kategoriLabelStandar($kategori);

        return $this->streamXlsx('Standar-Mutu-' . ($kategori === 'all' ? 'Semua' : $kategori) . '.xlsx', function (Writer $w) use ($rows, $kategoriLabel) {
            $w->addRow(Row::fromValues(['STANDAR MUTU — ' . $kategoriLabel]));
            $w->addRow(Row::fromValues(['Universitas Islam Tazkia']));
            $w->addRow(Row::fromValues([]));
            $w->addRow(Row::fromValuesWithStyle([
                'No', 'Kategori', 'Standar', 'Pernyataan Standar Mutu', 'Indikator', 'Satuan Capaian', 'Target Capaian', 'Strategi', 'PIC Pelaksanaan (Warisan)', 'Landasan/Referensi',
            ], $this->headerStyle()));

            foreach ($rows as $i => $r) {
                $ind = $r['ind'];
                $landasan = collect($r['landasan'] ?? [])->map(fn ($l) => trim(($l['jenis'] ?? '') . ' ' . ($l['rincian'] ?? '')))->filter()->implode('; ');
                $w->addRow(Row::fromValues([
                    $i + 1,
                    $r['standar']->kategoriLabel(),
                    trim(($r['standar']->kode ? $r['standar']->kode . ' — ' : '') . $r['standar']->nama),
                    strip_tags($r['pernyataan'] ?? '—'),
                    $ind?->nama ?? '—',
                    $ind?->satuan ?? '',
                    $ind ? $ind->targetLabel() : '',
                    $ind?->strategi ?? '',
                    $r['pic'],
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
