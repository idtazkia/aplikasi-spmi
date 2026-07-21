<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class ManualSpmi extends Model
{
    use LogsActivity, SoftDeletes;
    use \App\Models\Concerns\LogsDeletionSnapshot;

    protected $table = 'manual_spmis';

    protected $fillable = [
        'unit_kerja_id', 'judul', 'no_dokumen', 'ruang_lingkup', 'tujuan',
        'tahapan_penetapan', 'tahapan_pelaksanaan', 'tahapan_evaluasi',
        'tahapan_pengendalian', 'tahapan_peningkatan', 'pihak_terlibat',
        'document_id', 'tanggal_terbit', 'tanggal_berlaku',
        'status', 'versi', 'is_publik', 'created_by', 'approved_by', 'approved_at',
    ];

    protected $casts = [
        'tanggal_terbit'  => 'date',
        'tanggal_berlaku' => 'date',
        'approved_at'     => 'datetime',
        'pihak_terlibat'  => 'array',
        'is_publik'       => 'boolean',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['judul', 'no_dokumen', 'versi', 'status'])
            ->logOnlyDirty();
    }

    public function unitKerja()
    {
        return $this->belongsTo(UnitKerja::class);
    }

    public function document()
    {
        return $this->belongsTo(Document::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Hitung berapa tahapan yang sudah diisi (untuk progress indicator).
     */
    public function progressTahapan(): array
    {
        $tahapan = ['penetapan', 'pelaksanaan', 'evaluasi', 'pengendalian', 'peningkatan'];
        $filled = 0;
        foreach ($tahapan as $t) {
            if (!empty(trim(strip_tags($this->{'tahapan_' . $t} ?? '')))) {
                $filled++;
            }
        }
        return ['filled' => $filled, 'total' => count($tahapan), 'percent' => round($filled / count($tahapan) * 100)];
    }
}
