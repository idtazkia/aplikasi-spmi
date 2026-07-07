<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StandarMutuPemenuhan extends Model
{
    protected $fillable = [
        'standar_mutu_id',
        'renop_id',
        'status',
        'catatan',
        'dievaluasi_oleh',
        'waktu_evaluasi',
    ];

    protected function casts(): array
    {
        return [
            'waktu_evaluasi' => 'datetime',
        ];
    }

    public function standarMutu()
    {
        return $this->belongsTo(StandarMutu::class);
    }

    public function renop()
    {
        return $this->belongsTo(Renop::class);
    }

    public function evaluator()
    {
        return $this->belongsTo(\App\Models\User::class, 'dievaluasi_oleh');
    }
}
