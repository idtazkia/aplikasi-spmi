<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StandarIndikatorBuktiDokumen extends Model
{
    protected $fillable = [
        'standar_indikator_id', 'bukti_dokumen_katalog_id', 'catatan',
    ];

    public function indikator()
    {
        return $this->belongsTo(StandarIndikator::class, 'standar_indikator_id');
    }

    public function katalog()
    {
        return $this->belongsTo(BuktiDokumenKatalog::class, 'bukti_dokumen_katalog_id');
    }
}
