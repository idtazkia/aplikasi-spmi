<?php

namespace App\Services;

use App\Models\AkreditasiProdiAktif;
use App\Models\AkreditasiProses;
use App\Models\AmiCarRtl;
use App\Models\AmiJadwal;
use App\Models\MonevPeriode;
use App\Models\RtmKeputusan;
use Carbon\CarbonInterface;

class CalendarService
{
    /**
     * Sumber-sumber event yang tersedia di kalender SPMI.
     */
    public const SOURCES = [
        'ami_jadwal'          => ['label' => 'Jadwal AMI',            'color' => '#2451a8'],
        'monev_periode'       => ['label' => 'Periode Monev',         'color' => '#0ea5e9'],
        'monev_deadline'      => ['label' => 'Deadline Pengisian Monev', 'color' => '#f07820'],
        'rtl_target'          => ['label' => 'Target RTL AMI',        'color' => '#dc2626'],
        'rtm_target'          => ['label' => 'Target Keputusan RTM',  'color' => '#7c3aed'],
        'akreditasi_expired'  => ['label' => 'Berakhirnya Akreditasi','color' => '#dc2626'],
        'akreditasi_target'   => ['label' => 'Target Proses Akreditasi', 'color' => '#16a34a'],
    ];

    /**
     * Ambil semua event dalam rentang waktu, filter optional by sources.
     * Output: array event compatible dengan FullCalendar v6.
     */
    public function events(CarbonInterface $from, CarbonInterface $to, array $sources = []): array
    {
        $all = collect();

        if (empty($sources) || in_array('ami_jadwal', $sources)) {
            $all = $all->concat($this->amiJadwalEvents($from, $to));
        }
        if (empty($sources) || in_array('monev_periode', $sources)) {
            $all = $all->concat($this->monevPeriodeEvents($from, $to));
        }
        if (empty($sources) || in_array('monev_deadline', $sources)) {
            $all = $all->concat($this->monevDeadlineEvents($from, $to));
        }
        if (empty($sources) || in_array('rtl_target', $sources)) {
            $all = $all->concat($this->rtlTargetEvents($from, $to));
        }
        if (empty($sources) || in_array('rtm_target', $sources)) {
            $all = $all->concat($this->rtmTargetEvents($from, $to));
        }
        if (empty($sources) || in_array('akreditasi_expired', $sources)) {
            $all = $all->concat($this->akreditasiExpiredEvents($from, $to));
        }
        if (empty($sources) || in_array('akreditasi_target', $sources)) {
            $all = $all->concat($this->akreditasiTargetEvents($from, $to));
        }

        return $all->values()->all();
    }

    protected function amiJadwalEvents(CarbonInterface $from, CarbonInterface $to): array
    {
        return AmiJadwal::with(['auditiUnit', 'periode', 'leadAuditor.user', 'auditors.user'])
            ->whereBetween('tanggal_pelaksanaan', [$from, $to])
            ->get()
            ->map(function ($j) {
                $color = self::SOURCES['ami_jadwal']['color'];
                $start = $j->tanggal_pelaksanaan->format('Y-m-d');
                if ($j->jam_mulai) {
                    $start .= 'T' . substr($j->jam_mulai, 0, 8);
                }
                $end = null;
                if ($j->jam_selesai) {
                    $end = $j->tanggal_pelaksanaan->format('Y-m-d') . 'T' . substr($j->jam_selesai, 0, 8);
                }

                $auditi = $j->auditiUnit?->nama_unit ?? 'Tanpa Auditee';
                $pimpinanAuditi = $j->auditiUnit?->pimpinan()?->nama_lengkap;

                // Susun ringkasan tim auditor: Ketua + jumlah anggota.
                $ketua = $j->leadAuditor?->user?->nama_lengkap;
                $anggota = $j->auditors
                    ->reject(fn ($a) => $j->lead_auditor_id && (int) $a->id === (int) $j->lead_auditor_id)
                    ->map(fn ($a) => $a->user?->nama_lengkap)
                    ->filter()
                    ->values();
                $timParts = [];
                if ($ketua) {
                    $timParts[] = 'Ketua: ' . $ketua;
                }
                if ($anggota->isNotEmpty()) {
                    $timParts[] = 'Anggota: ' . $anggota->implode(', ');
                }
                $tim = $timParts ? implode(' · ', $timParts) : 'Tim auditor belum ditetapkan';

                // Detail popover: auditi, periode/tahap, lalu tim auditor.
                $detailBits = array_filter([
                    'Auditi: ' . $auditi,
                    'Pimpinan Auditi: ' . ($pimpinanAuditi ?: 'belum ditetapkan'),
                    $j->periode?->nama ? 'Periode: ' . $j->periode->nama : null,
                    $j->tahap ? 'Tahap: ' . ucfirst($j->tahap) : null,
                    $tim,
                ]);

                return [
                    'id'              => 'amijadwal-' . $j->id,
                    'title'           => '🔍 AMI: ' . $auditi,
                    'start'           => $start,
                    'end'             => $end,
                    'allDay'          => !$j->jam_mulai,
                    'backgroundColor' => $color,
                    'borderColor'     => $color,
                    'extendedProps'   => [
                        'source'      => 'ami_jadwal',
                        'sourceLabel' => 'Jadwal AMI',
                        'detail'      => implode("\n", $detailBits),
                        'url'         => route('ami.pelaksanaan.show', $j),
                    ],
                ];
            })->all();
    }

    protected function monevPeriodeEvents(CarbonInterface $from, CarbonInterface $to): array
    {
        return MonevPeriode::where(function ($q) use ($from, $to) {
                $q->whereBetween('tanggal_mulai', [$from, $to])
                  ->orWhereBetween('tanggal_selesai', [$from, $to])
                  ->orWhere(function ($qq) use ($from, $to) {
                      $qq->where('tanggal_mulai', '<=', $from)->where('tanggal_selesai', '>=', $to);
                  });
            })
            ->get()
            ->map(function ($p) {
                $color = self::SOURCES['monev_periode']['color'];
                return [
                    'id'              => 'monevperiode-' . $p->id,
                    'title'           => '📊 Monev: ' . $p->nama,
                    'start'           => $p->tanggal_mulai?->format('Y-m-d'),
                    'end'             => $p->tanggal_selesai?->copy()->addDay()->format('Y-m-d'),
                    'allDay'          => true,
                    'backgroundColor' => $color,
                    'borderColor'     => $color,
                    'extendedProps'   => [
                        'source'      => 'monev_periode',
                        'sourceLabel' => 'Periode Monev',
                        'detail'      => $p->kode,
                        'url'         => route('monev.pelaksanaan.index'),
                    ],
                ];
            })->all();
    }

    protected function monevDeadlineEvents(CarbonInterface $from, CarbonInterface $to): array
    {
        return MonevPeriode::whereNotNull('deadline_pengisian')
            ->whereBetween('deadline_pengisian', [$from, $to])
            ->get()
            ->map(function ($p) {
                $color = self::SOURCES['monev_deadline']['color'];
                return [
                    'id'              => 'monevdeadline-' . $p->id,
                    'title'           => '⏰ Deadline Monev: ' . $p->nama,
                    'start'           => $p->deadline_pengisian?->format('Y-m-d'),
                    'allDay'          => true,
                    'backgroundColor' => $color,
                    'borderColor'     => $color,
                    'extendedProps'   => [
                        'source'      => 'monev_deadline',
                        'sourceLabel' => 'Deadline Pengisian Monev',
                        'detail'      => $p->kode,
                        'url'         => route('monev.pelaksanaan.index'),
                    ],
                ];
            })->all();
    }

    protected function rtlTargetEvents(CarbonInterface $from, CarbonInterface $to): array
    {
        return AmiCarRtl::with('temuan.jadwal.periode.tahunAkademik', 'temuan.jadwal.auditiUnit')
            ->whereNotNull('target_selesai')
            ->whereBetween('target_selesai', [$from, $to])
            ->get()
            ->map(function ($r) {
                $isOverdue = $r->target_selesai->isPast() && $r->status !== 'closed';
                $color = $isOverdue ? '#dc2626' : self::SOURCES['rtl_target']['color'];
                return [
                    'id'              => 'rtl-' . $r->id,
                    'title'           => ($isOverdue ? '⚠️ ' : '🛠 ') . 'RTL: ' . ($r->temuan?->nomorPtk() ?? '-'),
                    'start'           => $r->target_selesai->format('Y-m-d'),
                    'allDay'          => true,
                    'backgroundColor' => $color,
                    'borderColor'     => $color,
                    'extendedProps'   => [
                        'source'      => 'rtl_target',
                        'sourceLabel' => 'Target RTL',
                        'detail'      => $r->deskripsi_tindakan ? mb_substr(strip_tags($r->deskripsi_tindakan), 0, 100) : null,
                        'url'         => route('ami.temuan.index'),
                    ],
                ];
            })->all();
    }

    protected function rtmTargetEvents(CarbonInterface $from, CarbonInterface $to): array
    {
        return RtmKeputusan::with('rtm')
            ->whereNotNull('target_selesai')
            ->whereBetween('target_selesai', [$from, $to])
            ->get()
            ->map(function ($k) {
                $isOverdue = $k->target_selesai->isPast() && $k->status !== 'closed';
                $color = $isOverdue ? '#dc2626' : self::SOURCES['rtm_target']['color'];
                return [
                    'id'              => 'rtm-' . $k->id,
                    'title'           => ($isOverdue ? '⚠️ ' : '⚖️ ') . 'RTM: ' . mb_substr(strip_tags($k->keputusan ?? '-'), 0, 50),
                    'start'           => $k->target_selesai->format('Y-m-d'),
                    'allDay'          => true,
                    'backgroundColor' => $color,
                    'borderColor'     => $color,
                    'extendedProps'   => [
                        'source'      => 'rtm_target',
                        'sourceLabel' => 'Target Keputusan RTM',
                        'detail'      => $k->rtm?->judul ?? null,
                        'url'         => $k->rtm ? route('pengendalian.rtm.show', $k->rtm) : route('pengendalian.rtm.index'),
                    ],
                ];
            })->all();
    }

    protected function akreditasiExpiredEvents(CarbonInterface $from, CarbonInterface $to): array
    {
        return AkreditasiProdiAktif::with(['programStudi', 'instrument'])
            ->whereNotNull('masa_berlaku_akhir')
            ->whereBetween('masa_berlaku_akhir', [$from, $to])
            ->get()
            ->map(function ($a) {
                $color = self::SOURCES['akreditasi_expired']['color'];
                return [
                    'id'              => 'akrexp-' . $a->id,
                    'title'           => '📋 Akhir Akreditasi: ' . ($a->programStudi?->nama ?? '-'),
                    'start'           => $a->masa_berlaku_akhir->format('Y-m-d'),
                    'allDay'          => true,
                    'backgroundColor' => $color,
                    'borderColor'     => $color,
                    'extendedProps'   => [
                        'source'      => 'akreditasi_expired',
                        'sourceLabel' => 'Berakhirnya Akreditasi',
                        'detail'      => $a->peringkat . ' • ' . ($a->instrument?->nama ?? '-'),
                        'url'         => route('akreditasi.master.index'),
                    ],
                ];
            })->all();
    }

    protected function akreditasiTargetEvents(CarbonInterface $from, CarbonInterface $to): array
    {
        return AkreditasiProses::with('programStudi')
            ->whereNotNull('target_selesai')
            ->whereBetween('target_selesai', [$from, $to])
            ->get()
            ->map(function ($p) {
                $color = self::SOURCES['akreditasi_target']['color'];
                return [
                    'id'              => 'akrtarget-' . $p->id,
                    'title'           => '🎯 Target Akreditasi: ' . ($p->programStudi?->nama ?? '-'),
                    'start'           => $p->target_selesai->format('Y-m-d'),
                    'allDay'          => true,
                    'backgroundColor' => $color,
                    'borderColor'     => $color,
                    'extendedProps'   => [
                        'source'      => 'akreditasi_target',
                        'sourceLabel' => 'Target Penyelesaian Akreditasi',
                        'detail'      => $p->tahapLabel(),
                        'url'         => route('akreditasi.proses.show', $p),
                    ],
                ];
            })->all();
    }
}
