<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AkreditasiBuktiEvidence extends Model
{
    use SoftDeletes;

    protected $table = 'akreditasi_bukti_evidences';

    protected $fillable = [
        'akreditasi_proses_id', 'instrument_indicator_id', 'document_id',
        'deskripsi_bukti', 'status_verifikasi', 'verifikator_id',
        'catatan_verifikator', 'verifikasi_at', 'uploaded_by',
    ];

    protected $casts = [
        'verifikasi_at' => 'datetime',
    ];

    public function proses() { return $this->belongsTo(AkreditasiProses::class, 'akreditasi_proses_id'); }
    public function indicator() { return $this->belongsTo(InstrumentIndicator::class, 'instrument_indicator_id'); }
    public function document() { return $this->belongsTo(Document::class); }
    public function verifikator() { return $this->belongsTo(User::class, 'verifikator_id'); }
    public function uploader() { return $this->belongsTo(User::class, 'uploaded_by'); }

    public function statusLabel(): string
    {
        return match($this->status_verifikasi) {
            'belum_diverifikasi' => 'Belum Diverifikasi',
            'valid'              => 'Valid',
            'tidak_valid'        => 'Tidak Valid',
            'perlu_revisi'       => 'Perlu Revisi',
            default              => '-',
        };
    }

    public function statusColor(): array
    {
        return match($this->status_verifikasi) {
            'valid'              => ['#16a34a', '#dcfce7', '#15803d'],
            'tidak_valid'        => ['#dc2626', '#fee2e2', '#dc2626'],
            'perlu_revisi'       => ['#f07820', '#fff4ec', '#c2410c'],
            'belum_diverifikasi' => ['#94a3b8', '#f1f5f9', '#64748b'],
            default              => ['#94a3b8', '#f1f5f9', '#64748b'],
        };
    }
}
