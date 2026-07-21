<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class MonevPeriode extends Model
{
    use LogsActivity, SoftDeletes;
    use \App\Models\Concerns\LogsDeletionSnapshot;

    protected $table = 'monev_periodes';

    protected $fillable = [
        'tahun_akademik_id', 'frekuensi', 'jenis', 'periode_ke', 'nama',
        'tanggal_mulai', 'tanggal_selesai', 'deadline_pengisian',
        'status', 'scope_unit_ids', 'catatan', 'created_by',
    ];

    /** Ragam jenis evaluasi (Permen 39/2025) — Audit dilakukan lewat modul AMI terpisah. */
    public const JENIS = [
        'pemantauan'    => 'Pemantauan',
        'evaluasi_diri' => 'Evaluasi Diri',
        'asesmen'       => 'Asesmen',
    ];

    protected $casts = [
        'tanggal_mulai'      => 'date',
        'tanggal_selesai'    => 'date',
        'deadline_pengisian' => 'date',
        'scope_unit_ids'     => 'array',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['nama', 'status'])->logOnlyDirty();
    }

    public function tahunAkademik() { return $this->belongsTo(TahunAkademik::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
    public function pelaksanaans() { return $this->hasMany(MonevPelaksanaan::class); }

    public function frekuensiLabel(): string
    {
        return match($this->frekuensi) {
            'bulanan'  => 'Bulanan',
            'triwulan' => 'Triwulan',
            'semester' => 'Semester',
            'tahunan'  => 'Tahunan',
            default    => '-',
        };
    }

    public function jenisLabel(): string
    {
        return self::JENIS[$this->jenis] ?? 'Pemantauan';
    }

    /** [bg, teks] warna badge per jenis evaluasi. */
    public function jenisColor(): array
    {
        return match($this->jenis) {
            'evaluasi_diri' => ['#eff4ff', '#2451a8'],
            'asesmen'       => ['#f5f3ff', '#6d28d9'],
            default         => ['#ecfdf5', '#047857'], // pemantauan
        };
    }

    public function statusLabel(): string
    {
        return match($this->status) {
            'rencana'    => 'Rencana',
            'aktif'      => 'Aktif (Pengisian)',
            'tutup'      => 'Tutup',
            'finalisasi' => 'Finalisasi',
            default      => '-',
        };
    }

    public function statusColor(): array
    {
        return match($this->status) {
            'rencana'    => ['#94a3b8', '#f1f5f9', '#64748b'],
            'aktif'      => ['#f07820', '#fff4ec', '#c2410c'],
            'tutup'      => ['#2451a8', '#edf2fb', '#1d4ed8'],
            'finalisasi' => ['#16a34a', '#dcfce7', '#15803d'],
            default      => ['#94a3b8', '#f1f5f9', '#64748b'],
        };
    }

    public function deadlineApproaching(): bool
    {
        return $this->status === 'aktif' && $this->deadline_pengisian
            && now()->diffInDays($this->deadline_pengisian, false) <= 7
            && !$this->deadline_pengisian->isPast();
    }
}
