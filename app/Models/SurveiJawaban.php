<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SurveiJawaban extends Model
{
    protected $fillable = [
        'survei_respons_id', 'survei_pertanyaan_id',
        'nilai_skala', 'teks_jawaban', 'pilihan_jawaban',
    ];

    protected $casts = [
        'nilai_skala'     => 'decimal:2',
        'pilihan_jawaban' => 'array',
    ];

    public function respons() { return $this->belongsTo(SurveiRespons::class, 'survei_respons_id'); }
    public function pertanyaan() { return $this->belongsTo(SurveiPertanyaan::class, 'survei_pertanyaan_id'); }
}
