<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StandarBuktiDokumen extends Model
{
    protected $fillable = [
        'standar_mutu_id', 'bukti_dokumen_katalog_id', 'catatan',
    ];

    public function standarMutu()
    {
        return $this->belongsTo(StandarMutu::class);
    }

    public function katalog()
    {
        return $this->belongsTo(BuktiDokumenKatalog::class, 'bukti_dokumen_katalog_id');
    }
}
