<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SasaranMutuRealization extends Model
{
    protected $fillable = [
        'sasaran_mutu_id',
        'tanggal_realisasi',
        'nilai_aktual',
        'keterangan',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_realisasi' => 'date',
            'nilai_aktual'      => 'decimal:2',
        ];
    }

    public function sasaranMutu()
    {
        return $this->belongsTo(SasaranMutu::class);
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }
}
