<?php

namespace App\Services;

use App\Models\AkreditasiProdiAktif;
use App\Models\AmiCarRtl;
use App\Models\AmiJadwal;
use App\Models\AppNotification;
use App\Models\MonevPeriode;
use App\Models\RtmKeputusan;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class NotificationService
{
    public function notify(User $user, string $tipe, string $judul, string $pesan, ?string $level = 'info', ?string $aksiUrl = null, ?string $aksiLabel = null, ?Model $related = null): AppNotification
    {
        // Idempotent: jangan kirim duplikat untuk related yang sama dalam 7 hari terakhir
        if ($related) {
            $existing = AppNotification::where('user_id', $user->id)
                ->where('tipe', $tipe)
                ->where('related_type', get_class($related))
                ->where('related_id', $related->id)
                ->where('created_at', '>=', now()->subDays(7))
                ->first();
            if ($existing) {
                return $existing;
            }
        }

        return AppNotification::create([
            'user_id'      => $user->id,
            'tipe'         => $tipe,
            'judul'        => $judul,
            'pesan'        => $pesan,
            'level'        => $level,
            'aksi_url'     => $aksiUrl,
            'aksi_label'   => $aksiLabel,
            'related_type' => $related ? get_class($related) : null,
            'related_id'   => $related?->id,
        ]);
    }

    public function broadcastToAdmins(string $tipe, string $judul, string $pesan, ?string $level = 'info', ?string $aksiUrl = null, ?string $aksiLabel = null, ?Model $related = null): int
    {
        $admins = User::role(['admin', 'lpm'])->get();
        $count = 0;
        foreach ($admins as $admin) {
            $this->notify($admin, $tipe, $judul, $pesan, $level, $aksiUrl, $aksiLabel, $related);
            $count++;
        }
        return $count;
    }

    /**
     * Generate notifikasi RTL overdue.
     */
    public function generateRtlOverdueNotifications(): int
    {
        $count = 0;
        $rtls = AmiCarRtl::with('temuan.jadwal.periode.tahunAkademik', 'temuan.jadwal.auditiUnit', 'pic')
            ->where('status', '!=', 'closed')
            ->where('target_selesai', '<', now())
            ->get();

        foreach ($rtls as $rtl) {
            if (! $rtl->pic) continue;
            $days = (int) round(now()->diffInDays($rtl->target_selesai, false));
            $this->notify(
                $rtl->pic,
                'rtl_overdue',
                'RTL Overdue: ' . ($rtl->temuan?->nomorPtk() ?? '-'),
                "Rencana tindak lanjut Anda sudah lewat " . abs($days) . " hari dari target ({$rtl->target_selesai->format('d M Y')}). Segera selesaikan.",
                'critical',
                route('ami.temuan.index'),
                'Buka Temuan',
                $rtl,
            );
            $count++;
        }
        return $count;
    }

    /**
     * Akreditasi prodi akan kadaluarsa (12/6/3 bulan).
     */
    public function generateAkreditasiExpiringNotifications(): int
    {
        $count = 0;
        $akreds = AkreditasiProdiAktif::with('programStudi')
            ->where('status', 'aktif')
            ->where('masa_berlaku_akhir', '<=', now()->addYear())
            ->where('masa_berlaku_akhir', '>=', now()->subDays(30))
            ->get();

        foreach ($akreds as $a) {
            $days = (int) round(now()->diffInDays($a->masa_berlaku_akhir, false));
            $level = match(true) {
                $days <= 0   => 'critical',
                $days <= 90  => 'critical',
                $days <= 180 => 'warning',
                default      => 'info',
            };
            $statusStr = $days <= 0 ? 'sudah kadaluarsa' : "akan kadaluarsa dalam {$days} hari";

            $this->broadcastToAdmins(
                'akreditasi_expired',
                "Akreditasi {$a->programStudi?->nama} {$statusStr}",
                "Peringkat {$a->peringkat} berlaku hingga {$a->masa_berlaku_akhir->format('d M Y')}. Siapkan proses reakreditasi.",
                $level,
                route('akreditasi.master.index'),
                'Lihat Master Akreditasi',
                $a,
            );
            $count++;
        }
        return $count;
    }

    /**
     * Jadwal AMI mendatang dalam 7 hari.
     */
    public function generateAuditUpcomingNotifications(): int
    {
        $count = 0;
        $jadwals = AmiJadwal::with('auditiUnit', 'auditors.user', 'leadAuditor.user')
            ->whereBetween('tanggal_pelaksanaan', [now(), now()->addDays(7)])
            ->where('status', 'terjadwal')
            ->get();

        foreach ($jadwals as $j) {
            $auditiName = $j->auditiUnit?->nama_unit ?? '-';
            $tanggal = $j->tanggal_pelaksanaan->format('d M Y');
            $message = "Audit Mutu Internal di {$auditiName} dijadwalkan pada {$tanggal}.";

            // Kirim ke lead + semua anggota tim
            $recipients = collect();
            if ($j->leadAuditor?->user) $recipients->push($j->leadAuditor->user);
            foreach ($j->auditors as $a) {
                if ($a->user) $recipients->push($a->user);
            }
            foreach ($recipients->unique('id') as $user) {
                $this->notify(
                    $user,
                    'audit_upcoming',
                    "Audit Mendatang: {$auditiName}",
                    $message,
                    'warning',
                    route('ami.jadwal.index'),
                    'Lihat Jadwal',
                    $j,
                );
                $count++;
            }
        }
        return $count;
    }

    /**
     * Monev periode aktif dengan deadline pengisian mendekat.
     */
    public function generateMonevDueNotifications(): int
    {
        $count = 0;
        $periodes = MonevPeriode::where('status', 'aktif')
            ->whereNotNull('deadline_pengisian')
            ->whereBetween('deadline_pengisian', [now(), now()->addDays(7)])
            ->get();

        foreach ($periodes as $p) {
            $days = (int) round(now()->diffInDays($p->deadline_pengisian, false));
            $this->broadcastToAdmins(
                'monev_due',
                "Deadline Monev: {$p->nama}",
                "Pengisian monev untuk periode ini akan berakhir dalam {$days} hari ({$p->deadline_pengisian->format('d M Y')}).",
                $days <= 3 ? 'critical' : 'warning',
                route('monev.pelaksanaan.index', ['periode' => $p->id]),
                'Isi Monev',
                $p,
            );
            $count++;
        }
        return $count;
    }

    /**
     * Keputusan RTM yang overdue.
     */
    public function generateRtmKeputusanOverdueNotifications(): int
    {
        $count = 0;
        $keputusans = RtmKeputusan::with('picUser')
            ->where('status_tindak_lanjut', '!=', 'closed')
            ->where('target_selesai', '<', now())
            ->whereNotNull('target_selesai')
            ->get();

        foreach ($keputusans as $k) {
            if (! $k->picUser) continue;
            $days = (int) round(now()->diffInDays($k->target_selesai, false));
            $this->notify(
                $k->picUser,
                'rtl_overdue',
                'Keputusan RTM Overdue: ' . $k->topik,
                "Tindak lanjut keputusan RTM #{$k->nomor} sudah lewat " . abs($days) . " hari dari target.",
                'critical',
                route('pengendalian.rtm.show', $k->rtm_id),
                'Buka RTM',
                $k,
            );
            $count++;
        }
        return $count;
    }

    /**
     * Aggregate: jalankan semua trigger.
     */
    public function generateAll(): array
    {
        return [
            'rtl_overdue'        => $this->generateRtlOverdueNotifications(),
            'akreditasi_expired' => $this->generateAkreditasiExpiringNotifications(),
            'audit_upcoming'     => $this->generateAuditUpcomingNotifications(),
            'monev_due'          => $this->generateMonevDueNotifications(),
            'rtm_overdue'        => $this->generateRtmKeputusanOverdueNotifications(),
        ];
    }
}
