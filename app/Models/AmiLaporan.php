<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class AmiLaporan extends Model
{
    use LogsActivity, SoftDeletes;
    use \App\Models\Concerns\LogsDeletionSnapshot;

    protected $table = 'ami_laporans';

    protected $fillable = [
        'ami_periode_id', 'nama', 'tipe',
        'ringkasan_eksekutif', 'statistik', 'rekomendasi',
        'pdf_document_id', 'excel_document_id',
        'disahkan_oleh', 'tanggal_pengesahan', 'created_by',
    ];

    protected $casts = [
        'statistik'          => 'array',
        'tanggal_pengesahan' => 'date',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['nama', 'tipe', 'tanggal_pengesahan'])->logOnlyDirty();
    }

    public function periode()
    {
        return $this->belongsTo(AmiPeriode::class, 'ami_periode_id');
    }

    public function pdfDocument()
    {
        return $this->belongsTo(Document::class, 'pdf_document_id');
    }

    public function excelDocument()
    {
        return $this->belongsTo(Document::class, 'excel_document_id');
    }

    public function pengesah()
    {
        return $this->belongsTo(User::class, 'disahkan_oleh');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
