<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class AmiCarRtl extends Model
{
    use LogsActivity;
    use \App\Models\Concerns\LogsDeletionSnapshot;

    protected $table = 'ami_car_rtls';

    protected $fillable = [
        'ami_temuan_id', 'rencana_tindak_lanjut', 'pic_user_id', 'target_selesai',
        'status', 'tanggal_realisasi', 'hasil_realisasi', 'bukti_penyelesaian_document_id',
        'verifikasi_auditor_id', 'verifikasi_status', 'catatan_verifikasi', 'verifikasi_at',
    ];

    protected $casts = [
        'target_selesai'    => 'date',
        'tanggal_realisasi' => 'date',
        'verifikasi_at'     => 'datetime',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['status', 'verifikasi_status'])->logOnlyDirty();
    }

    public function temuan()
    {
        return $this->belongsTo(AmiTemuan::class, 'ami_temuan_id');
    }

    public function pic()
    {
        return $this->belongsTo(User::class, 'pic_user_id');
    }

    public function buktiPenyelesaian()
    {
        return $this->belongsTo(Document::class, 'bukti_penyelesaian_document_id');
    }

    /** Dokumen pendukung rencana tindak lanjut (bisa lebih dari satu). */
    public function dokumens()
    {
        return $this->morphMany(Document::class, 'kategori')->where('tipe', 'dokumen_rtl')->latest('id');
    }

    /** Bukti perbaikan saat realisasi/penyelesaian (bisa lebih dari satu). */
    public function buktis()
    {
        return $this->morphMany(Document::class, 'kategori')->where('tipe', 'bukti')->latest('id');
    }

    /** Dokumen pendukung verifikasi oleh auditor (bisa lebih dari satu). */
    public function dokumenVerifikasi()
    {
        return $this->morphMany(Document::class, 'kategori')->where('tipe', 'verifikasi_rtl')->latest('id');
    }

    public function verifikasiAuditor()
    {
        return $this->belongsTo(Auditor::class, 'verifikasi_auditor_id');
    }

    /**
     * Status yang ditampilkan ke pengguna: 'overdue' murni terhitung dari target_selesai
     * yang sudah lewat (dan RTL belum closed) — bukan nilai yang tersimpan manual di kolom status.
     */
    public function effectiveStatus(): string
    {
        return $this->isOverdue() ? 'overdue' : $this->status;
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
        return $this->status !== 'closed' && $this->target_selesai?->isPast();
    }

    public function daysUntilDeadline(): int
    {
        return (int) round(now()->diffInDays($this->target_selesai, false));
    }
}
