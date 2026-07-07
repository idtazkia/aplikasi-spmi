<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class StandarRevisiRequest extends Model
{
    use LogsActivity, SoftDeletes;
    use \App\Models\Concerns\LogsDeletionSnapshot;

    protected $table = 'standar_revisi_requests';

    protected $fillable = [
        'standar_mutu_id', 'pemohon_id', 'judul', 'alasan_revisi',
        'usulan_perubahan', 'sumber_referensi', 'status',
        'reviewer_id', 'catatan_reviewer', 'reviewed_at',
        'approver_id', 'catatan_approver', 'approved_at',
        'diterapkan_at', 'snapshot_versi_id',
    ];

    protected $casts = [
        'usulan_perubahan' => 'array',
        'sumber_referensi' => 'array',
        'reviewed_at'      => 'datetime',
        'approved_at'      => 'datetime',
        'diterapkan_at'    => 'datetime',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['judul', 'status'])->logOnlyDirty();
    }

    public function standarMutu() { return $this->belongsTo(StandarMutu::class); }
    public function pemohon() { return $this->belongsTo(User::class, 'pemohon_id'); }
    public function reviewer() { return $this->belongsTo(User::class, 'reviewer_id'); }
    public function approver() { return $this->belongsTo(User::class, 'approver_id'); }
    public function snapshotVersi() { return $this->belongsTo(StandarVersiHistory::class, 'snapshot_versi_id'); }

    public function statusLabel(): string
    {
        return match($this->status) {
            'diajukan'    => 'Diajukan',
            'review'      => 'Sedang Direview',
            'revisi_lagi' => 'Perlu Revisi Lagi',
            'approved'    => 'Disetujui',
            'rejected'    => 'Ditolak',
            'diterapkan'  => 'Diterapkan',
            default       => '-',
        };
    }

    public function statusColor(): array
    {
        return match($this->status) {
            'diajukan'    => ['#94a3b8', '#f1f5f9', '#64748b'],
            'review'      => ['#f07820', '#fff4ec', '#c2410c'],
            'revisi_lagi' => ['#a16207', '#fef9c3', '#a16207'],
            'approved'    => ['#2451a8', '#edf2fb', '#1d4ed8'],
            'rejected'    => ['#dc2626', '#fee2e2', '#dc2626'],
            'diterapkan'  => ['#16a34a', '#dcfce7', '#15803d'],
            default       => ['#94a3b8', '#f1f5f9', '#64748b'],
        };
    }
}
