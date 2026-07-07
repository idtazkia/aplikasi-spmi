<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SurveiPertanyaan extends Model
{
    protected $fillable = [
        'survei_template_id', 'urutan', 'tipe', 'pertanyaan', 'petunjuk',
        'opsi', 'kategori_dimensi', 'wajib', 'skala_min', 'skala_max',
    ];

    protected $casts = [
        'opsi'  => 'array',
        'wajib' => 'boolean',
    ];

    public function template() { return $this->belongsTo(SurveiTemplate::class, 'survei_template_id'); }
    public function jawabans() { return $this->hasMany(SurveiJawaban::class); }

    public function tipeLabel(): string
    {
        return match($this->tipe) {
            'likert'          => 'Skala Likert',
            'rating'          => 'Rating',
            'pilihan_ganda'   => 'Pilihan Ganda',
            'multiple_choice' => 'Multi Pilihan',
            'essay'           => 'Essay',
            'nps'             => 'NPS (0-10)',
            default           => '-',
        };
    }
}
