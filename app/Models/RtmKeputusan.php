<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class RtmKeputusan extends Model
{
    use LogsActivity;
    use \App\Models\Concerns\LogsDeletionSnapshot;

    protected $table = 'rtm_keputusans';

    protected $fillable = [
        'rtm_id', 'nomor', 'topik', 'keputusan', 'latar_belakang',
        'pic_unit_id', 'pic_user_id', 'target_selesai',
        'status_tindak_lanjut', 'hasil_realisasi', 'tanggal_realisasi',
        'bukti_document_id',
    ];

    protected $casts = [
        'target_selesai'    => 'date',
        'tanggal_realisasi' => 'date',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['topik', 'status_tindak_lanjut'])->logOnlyDirty();
    }

    public function rtm()
    {
        return $this->belongsTo(Rtm::class);
    }

    public function picUnit()
    {
        return $this->belongsTo(UnitKerja::class, 'pic_unit_id');
    }

    public function picUser()
    {
        return $this->belongsTo(User::class, 'pic_user_id');
    }

    public function buktiDokumen()
    {
        return $this->belongsTo(Document::class, 'bukti_document_id');
    }

    /** Status yang ditampilkan: 'overdue' murni terhitung dari target_selesai yang lewat, bukan nilai tersimpan manual. */
    public function effectiveStatus(): string
    {
        return $this->isOverdue() ? 'overdue' : $this->status_tindak_lanjut;
    }

    public function statusLabel(): string
    {
        return match($this->effectiveStatus()) {
            'open'        => 'Open',
            'in_progress' => 'Sedang Berjalan',
            'closed'      => 'Closed',
            'overdue'     => 'Overdue',
            default       => '-',
        };
    }

    public function statusColor(): array
    {
        return match($this->effectiveStatus()) {
            'open'        => ['#94a3b8', '#f1f5f9', '#64748b'],
            'in_progress' => ['#2451a8', '#edf2fb', '#1d4ed8'],
            'closed'      => ['#16a34a', '#dcfce7', '#15803d'],
            'overdue'     => ['#dc2626', '#fee2e2', '#dc2626'],
            default       => ['#94a3b8', '#f1f5f9', '#64748b'],
        };
    }

    public function isOverdue(): bool
    {
        return $this->status_tindak_lanjut !== 'closed' && $this->target_selesai?->isPast();
    }
}
