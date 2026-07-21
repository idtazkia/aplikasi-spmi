<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class KebijakanSpmi extends Model
{
    use LogsActivity, SoftDeletes;
    use \App\Models\Concerns\LogsDeletionSnapshot;

    protected $table = 'kebijakan_spmis';

    protected $fillable = [
        'unit_kerja_id', 'judul', 'no_dokumen', 'tanggal_terbit', 'tanggal_berlaku',
        'isi', 'rujukan_hukum', 'istilah_definisi', 'document_id',
        'status', 'versi', 'is_publik', 'created_by', 'approved_by', 'approved_at',
    ];

    protected $casts = [
        'tanggal_terbit'   => 'date',
        'tanggal_berlaku'  => 'date',
        'approved_at'      => 'datetime',
        'rujukan_hukum'    => 'array',
        'istilah_definisi' => 'array',
        'is_publik'        => 'boolean',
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
}
