<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IkuRealization extends Model
{
    protected $fillable = [
        'iku_id',
        'tahun_akademik_id',
        'periode',
        'nilai_aktual',
        'keterangan',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'nilai_aktual' => 'decimal:2',
        ];
    }

    public function iku()
    {
        return $this->belongsTo(Iku::class);
    }

    public function tahunAkademik()
    {
        return $this->belongsTo(TahunAkademik::class);
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }
}
