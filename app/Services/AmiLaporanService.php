<?php

namespace App\Services;

use App\Models\AmiCarRtl;
use App\Models\AmiJadwal;
use App\Models\AmiPeriode;
use App\Models\AmiTemuan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

class AmiLaporanService
{
    public function generateStatistik(AmiPeriode $periode): array
    {
        $jadwalIds = $periode->jadwals->pluck('id');

        $jadwals = AmiJadwal::with('auditiUnit', 'leadAuditor.user')->whereIn('id', $jadwalIds)->get();
        $temuans = AmiTemuan::with('jadwal.auditiUnit', 'standarMutu', 'carRtls')->whereIn('ami_jadwal_id', $jadwalIds)->get();
        $rtls    = AmiCarRtl::whereIn('ami_temuan_id', $temuans->pluck('id'))->get();

        return [
            'jadwal' => [
                'total'       => $jadwals->count(),
                'selesai'     => $jadwals->where('status', 'selesai')->count(),
                'berlangsung' => $jadwals->where('status', 'berlangsung')->count(),
                'terjadwal'   => $jadwals->where('status', 'terjadwal')->count(),
                'ditunda'     => $jadwals->where('status', 'ditunda')->count(),
                'dibatalkan'  => $jadwals->where('status', 'dibatalkan')->count(),
            ],
            'temuan' => [
                // Total = temuan negatif/audit (butuh RTL) saja; temuan positif dihitung terpisah.
                'total'      => $temuans->where('kategori', '!=', 'positif')->count(),
                'kts_major'  => $temuans->where('kategori', 'kts_major')->count(),
                'kts_minor'  => $temuans->where('kategori', 'kts_minor')->count(),
                'observasi'  => $temuans->where('kategori', 'observasi')->count(),
                'aoc'        => $temuans->where('kategori', 'aoc')->count(),
                'ofi'        => $temuans->where('kategori', 'ofi')->count(),
                'positif'    => $temuans->where('kategori', 'positif')->count(),
                'open'       => $temuans->where('status_tindak_lanjut', 'open')->count(),
                'in_progress'=> $temuans->where('status_tindak_lanjut', 'in_progress')->count(),
                'closed'     => $temuans->where('status_tindak_lanjut', 'closed')->count(),
                'overdue'    => $temuans->where('status_tindak_lanjut', 'overdue')->count(),
            ],
            'rtl' => [
                'total'                 => $rtls->count(),
                'closed'                => $rtls->where('status', 'closed')->count(),
                'overdue'               => $rtls->filter(fn($r) => $r->isOverdue())->count(),
                'diterima'              => $rtls->where('verifikasi_status', 'diterima')->count(),
                'ditolak'               => $rtls->where('verifikasi_status', 'ditolak')->count(),
                'belum_diverifikasi'    => $rtls->where('verifikasi_status', 'belum_diverifikasi')->count(),
            ],
            'per_unit'   => $jadwals->groupBy('auditi_unit_id')->map(fn($g) => [
                'nama'    => $g->first()->auditiUnit?->nama_unit,
                'jadwal'  => $g->count(),
                'temuan'  => $temuans->where('jadwal.auditi_unit_id', $g->first()->auditi_unit_id)->count(),
            ])->values()->toArray(),
        ];
    }

    public function buildPdf(AmiPeriode $periode, array $statistik, ?string $ringkasan = null, ?string $rekomendasi = null): string
    {
        $temuans = AmiTemuan::with('jadwal.auditiUnit', 'jadwal.periode.tahunAkademik', 'standarMutu', 'carRtls.pic')
            ->whereIn('ami_jadwal_id', $periode->jadwals->pluck('id'))
            ->orderBy('kategori')->get();

        $pdf = Pdf::loadView('exports.ami-laporan-pdf', [
            'periode'     => $periode,
            'statistik'   => $statistik,
            'temuans'     => $temuans,
            'ringkasan'   => $ringkasan,
            'rekomendasi' => $rekomendasi,
        ])->setPaper('a4', 'portrait');

        $filename = 'documents/laporan/ami/' . now()->format('Y/m') . '/' . 'LAP-AMI-' . $periode->id . '-' . uniqid() . '.pdf';
        Storage::disk('public')->put($filename, $pdf->output());
        return $filename;
    }

    public function buildExcel(AmiPeriode $periode, array $statistik): string
    {
        $temuans = AmiTemuan::with('jadwal.auditiUnit', 'jadwal.periode.tahunAkademik', 'standarMutu', 'carRtls.pic')
            ->whereIn('ami_jadwal_id', $periode->jadwals->pluck('id'))
            ->orderBy('kategori')->get();

        $folder = 'documents/laporan/ami/' . now()->format('Y/m');
        $filename = $folder . '/LAP-AMI-' . $periode->id . '-' . uniqid() . '.xlsx';
        Storage::disk('public')->makeDirectory($folder);
        $fullPath = Storage::disk('public')->path($filename);

        $writer = new Writer();
        $writer->openToFile($fullPath);

        $headerStyle = (new Style())
            ->withFontBold(true)
            ->withBackgroundColor(Color::rgb(36, 81, 168))
            ->withFontColor(Color::WHITE);
        $sectionStyle = (new Style())->withFontBold(true)->withFontSize(13);

        // Sheet ringkasan
        $writer->getCurrentSheet()->setName('Ringkasan');
        $writer->addRow(Row::fromValuesWithStyle(['LAPORAN AUDIT MUTU INTERNAL'], $sectionStyle));
        $writer->addRow(Row::fromValues([$periode->nama]));
        $writer->addRow(Row::fromValues(['Periode: ' . $periode->tanggal_mulai?->format('d M Y') . ' – ' . $periode->tanggal_selesai?->format('d M Y')]));
        $writer->addRow(Row::fromValues([]));
        $writer->addRow(Row::fromValuesWithStyle(['STATISTIK JADWAL'], $sectionStyle));
        $writer->addRow(Row::fromValuesWithStyle(['Kategori', 'Jumlah'], $headerStyle));
        foreach ($statistik['jadwal'] as $k => $v) {
            $writer->addRow(Row::fromValues([ucfirst(str_replace('_', ' ', $k)), $v]));
        }
        $writer->addRow(Row::fromValues([]));
        $writer->addRow(Row::fromValuesWithStyle(['STATISTIK TEMUAN'], $sectionStyle));
        $writer->addRow(Row::fromValuesWithStyle(['Kategori', 'Jumlah'], $headerStyle));
        foreach ($statistik['temuan'] as $k => $v) {
            $writer->addRow(Row::fromValues([ucfirst(str_replace('_', ' ', $k)), $v]));
        }
        $writer->addRow(Row::fromValues([]));
        $writer->addRow(Row::fromValuesWithStyle(['STATISTIK RTL'], $sectionStyle));
        $writer->addRow(Row::fromValuesWithStyle(['Kategori', 'Jumlah'], $headerStyle));
        foreach ($statistik['rtl'] as $k => $v) {
            $writer->addRow(Row::fromValues([ucfirst(str_replace('_', ' ', $k)), $v]));
        }

        // Sheet temuan detail
        $writer->addNewSheetAndMakeItCurrent()->setName('Temuan Detail');
        $writer->addRow(Row::fromValuesWithStyle(['Kode', 'Kategori', 'Auditi', 'Standar', 'Deskripsi Temuan', 'Akar Masalah', 'Rekomendasi', 'Status RTL'], $headerStyle));
        foreach ($temuans as $t) {
            $writer->addRow(Row::fromValues([
                $t->nomorPtk(),
                $t->kategoriLabel(),
                $t->jadwal?->auditiUnit?->nama_unit ?? '-',
                $t->standarMutu?->kode ?? '-',
                $t->deskripsi_temuan,
                $t->akar_masalah ?? '-',
                $t->rekomendasi ?? '-',
                $t->statusLabel(),
            ]));
        }

        // Sheet RTL detail
        $writer->addNewSheetAndMakeItCurrent()->setName('RTL Detail');
        $writer->addRow(Row::fromValuesWithStyle(['Kode Temuan', 'Rencana Tindak Lanjut', 'PIC', 'Target Selesai', 'Status', 'Verifikasi', 'Tanggal Realisasi'], $headerStyle));
        foreach ($temuans as $t) {
            foreach ($t->carRtls as $rtl) {
                $writer->addRow(Row::fromValues([
                    $t->nomorPtk(),
                    $rtl->rencana_tindak_lanjut,
                    $rtl->pic?->nama_lengkap ?? '-',
                    $rtl->target_selesai?->format('d M Y') ?? '-',
                    $rtl->statusLabel(),
                    ucfirst(str_replace('_', ' ', $rtl->verifikasi_status)),
                    $rtl->tanggal_realisasi?->format('d M Y') ?? '-',
                ]));
            }
        }

        $writer->close();
        return $filename;
    }
}
