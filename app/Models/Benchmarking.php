<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Benchmarking extends Model
{
    use LogsActivity, SoftDeletes;
    use \App\Models\Concerns\LogsDeletionSnapshot;

    protected $fillable = [
        'judul', 'nama_pt_pembanding', 'lokasi_pt', 'jenis_pt',
        'tanggal_pelaksanaan', 'aspek_dibandingkan', 'standar_mutu_id',
        'hasil_observasi', 'rekomendasi', 'catatan_pelaksanaan',
        'laporan_document_id', 'status', 'created_by',
    ];

    protected $casts = [
        'tanggal_pelaksanaan' => 'date',
        'hasil_observasi'     => 'array',
        'rekomendasi'         => 'array',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['judul', 'nama_pt_pembanding', 'status'])->logOnlyDirty();
    }

    public function standarMutu() { return $this->belongsTo(StandarMutu::class); }
    public function laporanDokumen() { return $this->belongsTo(Document::class, 'laporan_document_id'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }

    public function statusLabel(): string
    {
        return match($this->status) {
            'rencana'       => 'Rencana',
            'terlaksana'    => 'Terlaksana',
            'tindak_lanjut' => 'Tindak Lanjut',
            'selesai'       => 'Selesai',
            default         => '-',
        };
    }

    public function statusColor(): array
    {
        return match($this->status) {
            'rencana'       => ['#94a3b8', '#f1f5f9', '#64748b'],
            'terlaksana'    => ['#2451a8', '#edf2fb', '#1d4ed8'],
            'tindak_lanjut' => ['#f07820', '#fff4ec', '#c2410c'],
            'selesai'       => ['#16a34a', '#dcfce7', '#15803d'],
            default         => ['#94a3b8', '#f1f5f9', '#64748b'],
        };
    }
}
