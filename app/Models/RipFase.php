<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RipFase extends Model
{
    protected $table = 'rip_fases';

    protected $fillable = [
        'rip_id',
        'nomor_fase',
        'nama',
        'tema',
        'deskripsi',
        'tahun_awal',
        'tahun_akhir',
        'arah_strategis',
        'indikator',
    ];

    protected $casts = [
        'arah_strategis' => 'array',
        'indikator'      => 'array',
    ];

    public function rip(): BelongsTo
    {
        return $this->belongsTo(Rip::class);
    }

    public function isAktif(): bool
    {
        $year = now()->year;
        return $year >= (int) $this->tahun_awal && $year <= (int) $this->tahun_akhir;
    }

    public function isSelesai(): bool
    {
        return now()->year > (int) $this->tahun_akhir;
    }

    public function statusLabel(): string
    {
        if ($this->isAktif()) return 'BERJALAN';
        if ($this->isSelesai()) return 'SELESAI';
        return 'AKAN DATANG';
    }
}
