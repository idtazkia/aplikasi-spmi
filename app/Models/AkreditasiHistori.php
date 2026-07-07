<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AkreditasiHistori extends Model
{
    protected $table = 'akreditasi_historis';

    protected $fillable = [
        'program_studi_id', 'akreditasi_instrument_id',
        'peringkat', 'no_sk', 'tanggal_sk',
        'periode_mulai', 'periode_akhir',
        'sk_document_id', 'lembaga', 'catatan', 'created_by',
    ];

    protected $casts = [
        'tanggal_sk'     => 'date',
        'periode_mulai'  => 'date',
        'periode_akhir'  => 'date',
    ];

    public function programStudi() { return $this->belongsTo(ProgramStudi::class); }
    public function instrument() { return $this->belongsTo(AkreditasiInstrument::class, 'akreditasi_instrument_id'); }
    public function skDocument() { return $this->belongsTo(Document::class, 'sk_document_id'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
}
