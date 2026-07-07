<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class AmiJadwal extends Model
{
    use LogsActivity, SoftDeletes;
    use \App\Models\Concerns\LogsDeletionSnapshot;

    protected $table = 'ami_jadwals';

    protected $fillable = [
        'ami_periode_id', 'tahap', 'auditi_unit_id', 'lead_auditor_id',
        'tanggal_pelaksanaan', 'jam_mulai', 'jam_selesai', 'ruangan',
        'scope_standar_ids', 'status', 'catatan',
    ];

    protected $casts = [
        'tanggal_pelaksanaan' => 'date',
        'scope_standar_ids'   => 'array',
    ];

    /** Tahap AMI sesuai Panduan AMI Tazkia: kecukupan (desk) → kepatuhan (visitasi). */
    public function tahapLabel(): string
    {
        return match ($this->tahap) {
            'kepatuhan' => 'Audit Kepatuhan (Visitasi)',
            default     => 'Audit Kecukupan (Desk Evaluation)',
        };
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['status', 'tanggal_pelaksanaan'])->logOnlyDirty();
    }

    public function periode()
    {
        return $this->belongsTo(AmiPeriode::class, 'ami_periode_id');
    }

    public function auditiUnit()
    {
        return $this->belongsTo(UnitKerja::class, 'auditi_unit_id');
    }

    public function leadAuditor()
    {
        return $this->belongsTo(Auditor::class, 'lead_auditor_id');
    }

    public function timAuditors()
    {
        return $this->hasMany(AmiTimAuditor::class);
    }

    public function auditors()
    {
        return $this->belongsToMany(Auditor::class, 'ami_tim_auditors')
                    ->withPivot('role')
                    ->withTimestamps();
    }

    public function checklists()
    {
        return $this->hasMany(AmiChecklist::class)->orderBy('urutan');
    }

    public function visitLogs()
    {
        return $this->hasMany(AmiVisitLog::class)->orderBy('tanggal_jam');
    }

    /** Catatan absensi tunggal pelaksanaan audit (jenis audit_visit). */
    public function attendanceLog()
    {
        return $this->hasOne(AmiVisitLog::class)->where('jenis', 'audit_visit');
    }

    /** Foto dokumentasi pelaksanaan audit (bisa lebih dari satu). */
    public function dokumentasiFotos()
    {
        return $this->morphMany(\App\Models\Document::class, 'kategori')
            ->where('tipe', 'dokumentasi_ami')
            ->latest('id');
    }

    public function temuans()
    {
        return $this->hasMany(AmiTemuan::class);
    }

    public function statusLabel(): string
    {
        return match($this->status) {
            'terjadwal'   => 'Terjadwal',
            'berlangsung' => 'Berlangsung',
            'selesai'     => 'Selesai',
            'ditunda'     => 'Ditunda',
            'dibatalkan'  => 'Dibatalkan',
            default       => '-',
        };
    }

    public function scopeStandars()
    {
        if (empty($this->scope_standar_ids)) {
            return collect();
        }
        return StandarMutu::whereIn('id', $this->scope_standar_ids)->get();
    }
}
