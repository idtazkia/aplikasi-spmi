<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditorPelatihan extends Model
{
    protected $fillable = [
        'auditor_id', 'nama_pelatihan', 'penyelenggara',
        'tanggal_mulai', 'tanggal_selesai', 'no_sertifikat',
        'sertifikat_document_id', 'catatan',
    ];

    protected $casts = [
        'tanggal_mulai'   => 'date',
        'tanggal_selesai' => 'date',
    ];

    public function auditor()
    {
        return $this->belongsTo(Auditor::class);
    }

    public function sertifikat()
    {
        return $this->belongsTo(Document::class, 'sertifikat_document_id');
    }
}
