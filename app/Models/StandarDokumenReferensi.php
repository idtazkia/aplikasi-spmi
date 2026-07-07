<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StandarDokumenReferensi extends Model
{
    protected $fillable = [
        'standar_mutu_id', 'document_id', 'peran', 'catatan',
    ];

    public function standarMutu()
    {
        return $this->belongsTo(StandarMutu::class);
    }

    public function document()
    {
        return $this->belongsTo(Document::class);
    }

    public function peranLabel(): string
    {
        return match($this->peran) {
            'rujukan_hukum' => 'Rujukan Hukum',
            'pendukung'     => 'Dokumen Pendukung',
            'turunan'       => 'Dokumen Turunan',
            default         => 'Lainnya',
        };
    }
}
