<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Auditor extends Model
{
    use LogsActivity, SoftDeletes;
    use \App\Models\Concerns\LogsDeletionSnapshot;

    protected $fillable = [
        'user_id', 'nip', 'status', 'kualifikasi',
        'tanggal_sertifikasi', 'masa_berlaku_sertifikat',
        'bidang_kompetensi', 'catatan', 'aktif',
    ];

    protected $casts = [
        'tanggal_sertifikasi'     => 'date',
        'masa_berlaku_sertifikat' => 'date',
        'bidang_kompetensi'       => 'array',
        'aktif'                   => 'boolean',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['status', 'aktif', 'kualifikasi'])->logOnlyDirty();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function pelatihans()
    {
        return $this->hasMany(AuditorPelatihan::class)->orderByDesc('tanggal_mulai');
    }

    /** Berkas sertifikat auditor (bisa lebih dari satu). */
    public function sertifikatDokumens()
    {
        return $this->morphMany(Document::class, 'kategori')->where('tipe', 'sertifikat_auditor')->latest('id');
    }

    public function tugasAudit()
    {
        return $this->hasMany(AmiTimAuditor::class);
    }

    public function jadwalsAsLead()
    {
        return $this->hasMany(AmiJadwal::class, 'lead_auditor_id');
    }

    /** Periode-periode AMI tempat auditor ini menjadi anggota tim (dengan peran di pivot). */
    public function periodes()
    {
        return $this->belongsToMany(AmiPeriode::class, 'ami_periode_auditors', 'auditor_id', 'ami_periode_id')
            ->withPivot('peran')->withTimestamps();
    }

    public function statusLabel(): string
    {
        return match($this->status) {
            'lead'    => 'Lead Auditor',
            'member'  => 'Anggota',
            'trainee' => 'Trainee',
            default   => '-',
        };
    }

    public function sertifikatExpiringSoon(): bool
    {
        return $this->masa_berlaku_sertifikat
            && $this->masa_berlaku_sertifikat->isBefore(now()->addMonths(3))
            && !$this->masa_berlaku_sertifikat->isPast();
    }

    public function sertifikatExpired(): bool
    {
        return $this->masa_berlaku_sertifikat?->isPast() ?? false;
    }

    public function scopeAktif($q)
    {
        return $q->where('aktif', true);
    }
}
