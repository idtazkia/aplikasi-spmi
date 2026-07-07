<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AmiVisitLog extends Model
{
    protected $table = 'ami_visit_logs';

    protected $fillable = [
        'ami_jadwal_id', 'jenis', 'tanggal_jam',
        'peserta', 'notulen', 'notulen_document_id', 'dicatat_oleh',
    ];

    protected $casts = [
        'tanggal_jam' => 'datetime',
        'peserta'     => 'array',
    ];

    public function jadwal()
    {
        return $this->belongsTo(AmiJadwal::class, 'ami_jadwal_id');
    }

    public function notulenDokumen()
    {
        return $this->belongsTo(Document::class, 'notulen_document_id');
    }

    public function pencatat()
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }

    public function jenisLabel(): string
    {
        return match($this->jenis) {
            'opening'     => 'Opening Meeting',
            'audit_visit' => 'Pelaksanaan Audit',
            'closing'     => 'Closing Meeting',
            default       => '-',
        };
    }
}
